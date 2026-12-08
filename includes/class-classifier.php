<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Classification automatique des articles. */
final class smart_ai_category_classifier_Classifier {
    public static function init(): void {
        add_action( 'wp_ajax_smart_ai_category_classifier_classify_post', [ self::class, 'ajax_classify_post' ] );
        add_action( 'save_post', [ self::class, 'classify_post' ], 20, 3 );

    }

    public static function classify_post( int $post_id, \WP_Post $post, bool $update ): void {
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( 'post' !== $post->post_type || ! in_array( $post->post_status, [ 'draft', 'pending', 'future', 'publish' ], true ) ) {
            return;
        }
        if ( current_user_can( 'edit_post', $post_id ) ) {
            self::run( $post_id, $post );
        }
    }

    public static function run( int $post_id, \WP_Post $post ): void {
        $hash = hash( 'sha256', $post->post_title . $post->post_content );
        if ( get_post_meta( $post_id, '_smart_ai_category_classifier_hash', true ) === $hash ) {
            smart_ai_category_classifier_Logger::log( sprintf(
                /* translators: %d: Post ID. */
                __( 'Post %d unchanged', 'smartaicategory-ai-classifier' ),
                $post_id
            ) );
            return;
        }

        $title   = trim( wp_strip_all_tags( $post->post_title ) );
        $content = trim( wp_strip_all_tags( $post->post_content ) );
        if ( '' === $title && '' === $content ) {
            smart_ai_category_classifier_Logger::log( sprintf(
                /* translators: %d: Post ID. */
                __( 'Post %d is empty', 'smartaicategory-ai-classifier' ),
                $post_id
            ), 'warning' );
            return;
        }

        $mode           = get_option( 'smart_ai_category_classifier_classification_mode', 'hybrid' );
        $local_category = smart_ai_category_classifier_Local_Rules::classify( $title, $content );
        if ( 'manual' === $mode && null === $local_category ) {
            smart_ai_category_classifier_Logger::log( __( 'No local rule found', 'smartaicategory-ai-classifier' ), 'warning' );
            return;
        }
        if ( null !== $local_category && in_array( $mode, [ 'manual', 'hybrid' ], true ) ) {
            if ( self::assign_categories( $post_id, [ $local_category ] ) ) {
                self::save_classification_meta( $post_id, $hash, $local_category );
            } else {
                update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'error' );
            }
            return;
        }

        $allowed    = self::get_categories();
        $categories = self::filter_categories( $title, $content, $allowed );
        if ( empty( $categories ) ) {
            smart_ai_category_classifier_Logger::log( __( 'No categories available', 'smartaicategory-ai-classifier' ), 'warning' );
            return;
        }

        $prompt   = self::build_prompt( $title, $content, $categories, self::max_categories() );
        $provider = get_option( 'smart_ai_category_classifier_provider', 'openai' );
        $model    = get_option( 'smart_ai_category_classifier_model', '' );
        $ai_start = microtime( true );
        $key      = 'smart_ai_category_classifier_' . md5( wp_json_encode( [ $provider, $model ] ) . ':' . $prompt );
        $response = get_transient( $key );
        $cached   = is_string( $response ) && '' !== trim( $response );
        if ( ! $cached ) {
            $response = smart_ai_category_classifier_Provider::ask( $prompt );
        }

        $duration = $cached ? 0 : round( microtime( true ) - $ai_start, 2 );
        $history  = [
            'provider'   => $provider,
            'model'      => $model,
            'confidence' => 0,
            'status'     => 'error',
            'categories' => [],
            'duration'   => $duration,
        ];
        if ( ! is_string( $response ) || '' === trim( $response ) ) {
            update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'error' );
            smart_ai_category_classifier_Logger::log( __( 'Empty AI response', 'smartaicategory-ai-classifier' ), 'error' );
            smart_ai_category_classifier_History::add( $post_id, $history );
            return;
        }

        $classification = self::parse_classification( $response );
        if ( ! $cached && ! empty( $classification['categories'] ) ) {
            set_transient( $key, $response, DAY_IN_SECONDS );
        }
        $selected_categories = array_values( array_intersect( $classification['categories'], $allowed ) );
        $selected_categories = self::remove_weak_categories( $selected_categories );
        $selected_categories = self::remove_duplicate_groups( $selected_categories );
        $selected_categories = self::rank_categories( $selected_categories );
        if ( class_exists( 'smart_ai_category_classifier_Admin_Rules' ) ) {
            $selected_categories = smart_ai_category_classifier_Admin_Rules::apply_rules( $selected_categories, $title, $content );
        }

        $confidence            = $classification['confidence'];
        $history['confidence'] = $confidence;
        $history['categories'] = $selected_categories;
        $min_confidence        = (int) get_option( 'smart_ai_category_classifier_min_confidence', 60 );
        if ( $confidence < $min_confidence ) {
            $history['status'] = 'rejected';
            smart_ai_category_classifier_History::add( $post_id, $history );
            update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'rejected' );
            update_post_meta( $post_id, '_smart_ai_category_classifier_rejected_confidence', $confidence );
            smart_ai_category_classifier_Logger::log( sprintf(
                /* translators: 1: Confidence score, 2: Minimum confidence. */
                __( 'Confidence too low: %1$d%% (minimum %2$d%%)', 'smartaicategory-ai-classifier' ),
                $confidence,
                $min_confidence
            ), 'warning' );
            return;
        }
        if ( empty( $selected_categories ) ) {
            update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'error' );
            update_post_meta( $post_id, '_smart_ai_category_classifier_rejected_confidence', $confidence );
            smart_ai_category_classifier_Logger::log( __( 'Invalid AI response', 'smartaicategory-ai-classifier' ), 'warning' );
            smart_ai_category_classifier_History::add( $post_id, $history );
            return;
        }

        $category_ids = self::get_category_ids( $selected_categories );
        if ( ! self::assign_categories( $post_id, $category_ids ) ) {
            update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'error' );
            smart_ai_category_classifier_Logger::log( __( 'No valid category found', 'smartaicategory-ai-classifier' ), 'warning' );
            smart_ai_category_classifier_History::add( $post_id, $history );
            return;
        }

        update_post_meta( $post_id, '_smart_ai_category_classifier_hash', $hash );
        update_post_meta( $post_id, '_smart_ai_category_classifier_last_categories', implode( ', ', $selected_categories ) );
        delete_post_meta( $post_id, '_smart_ai_category_classifier_rejected_confidence' );
        update_post_meta( $post_id, '_smart_ai_category_classifier_confidence', $confidence );
        update_post_meta( $post_id, '_smart_ai_category_classifier_source', 'ai' );
        update_post_meta( $post_id, '_smart_ai_category_classifier_last_run', current_time( 'mysql' ) );
        update_post_meta( $post_id, '_smart_ai_category_classifier_last_provider', $provider );
        update_post_meta( $post_id, '_smart_ai_category_classifier_last_model', $model );
        update_post_meta( $post_id, '_smart_ai_category_classifier_status', 'success' );
        $history['duration'] = round( microtime( true ) - $ai_start, 2 );
        $history['status']   = 'success';
        update_post_meta( $post_id, '_smart_ai_category_classifier_duration', $history['duration'] );
        smart_ai_category_classifier_History::add( $post_id, $history );
    }

    private static function max_categories(): int {
        return max( 1, min( 5, (int) get_option( 'smart_ai_category_classifier_max_categories', 3 ) ) );
    }

    private static function filter_categories( string $title, string $content, array $categories ): array {
        $lower   = function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower';
        $text    = $lower( $title . ' ' . $content );
        $matches = [];
        foreach ( smart_ai_category_classifier_Config::get_priorities() as $priority ) {
            if ( in_array( $priority, $categories, true ) ) {
                $matches[] = $priority;
            }
        }
        foreach ( $categories as $category ) {
            if ( str_contains( $text, $lower( $category ) ) ) {
                $matches[] = $category;
            }
        }
        return array_slice( $matches ? array_unique( $matches ) : $categories, 0, 75 );
    }

    private static function rank_categories( array $categories ): array {
        $weights = smart_ai_category_classifier_Config::get_weights();
        usort( $categories, static function ( string $a, string $b ) use ( $weights ): int {
            return ( $weights[ $b ] ?? 0 ) <=> ( $weights[ $a ] ?? 0 );
        } );
        return $categories;
    }

    private static function remove_weak_categories( array $categories ): array {
        $weights = smart_ai_category_classifier_Config::get_weights();
        foreach ( $categories as $category ) {
            if ( ( $weights[ $category ] ?? 0 ) >= 80 ) {
                return array_values( array_diff( $categories, smart_ai_category_classifier_Config::get_weak_categories() ) );
            }
        }
        return array_values( $categories );
    }

    private static function save_classification_meta( int $post_id, string $hash, int $category_id ): void {
        update_post_meta( $post_id, '_smart_ai_category_classifier_hash', $hash );
        update_post_meta( $post_id, '_smart_ai_category_classifier_source', 'local' );
        update_post_meta( $post_id, '_smart_ai_category_classifier_last_run', current_time( 'mysql' ) );
        update_post_meta( $post_id, '_smart_ai_category_classifier_local_category', $category_id );
    }

    private static function remove_duplicate_groups( array $categories ): array {
        foreach ( smart_ai_category_classifier_Config::get_groups() as $group ) {
            $found = array_intersect( $group['categories'] ?? [], $categories );
            if ( count( $found ) > 1 ) {
                $found = self::rank_categories( $found );
                $best  = reset( $found );
                foreach ( $found as $category ) {
                    if ( $category !== $best ) {
                        $categories = array_diff( $categories, [ $category ] );
                    }
                }
            }
        }
        return array_values( $categories );
    }

    private static function get_categories(): array {
        $terms      = get_categories( [ 'hide_empty' => false ] );
        $default_id = (int) get_option( 'default_category' );
        $categories = [];
        foreach ( $terms as $term ) {
            if ( (int) $term->term_id !== $default_id ) {
                $categories[] = trim( (string) $term->name );
            }
        }
        return $categories;
    }

    private static function build_prompt( string $title, string $content, array $categories, int $max_categories ): string {
        $categories_list = '- ' . implode( "\n- ", $categories );
        return sprintf(
            "Tu es un expert WordPress spécialisé dans la classification d_articles.

CATÉGORIES DISPONIBLES :
%s

MISSION :
Analyse le titre et le contenu de l'article.

Sélectionne entre 1 et %d catégories parmi la liste ci-dessus.

RÈGLES :
- utilise uniquement des catégories présentes dans la liste
- respecte exactement les noms affichés
- n'invente jamais de catégorie
- retourne entre 1 et %d catégories

Privilégie les catégories les plus significatives et les plus spécifiques.

Titre :
%s

Contenu :
%s

Réponds UNIQUEMENT avec ce JSON :

{
  \"categories\": [
    \"Nom exact catégorie 1\",
    \"Nom exact catégorie 2\"
  ],
  \"confidence\": 95
}

La propriété categories doit toujours contenir au moins une catégorie.

RÈGLES JSON :
- categories doit être un tableau
- confidence doit être un entier de 0 à 100
- aucun champ supplémentaire
- ordre obligatoire : categories puis confidence
- aucun texte avant le JSON
- aucun texte après le JSON",
            $categories_list,
            $max_categories,
            $max_categories,
            $title,
            $content
        );
    }

    private static function parse_classification( string $response ): array {
        $invalid = [ 'categories' => [], 'confidence' => 0 ];
        $json    = json_decode( trim( (string) preg_replace( [ '/^```json\s*/i', '/```$/' ], '', trim( $response ) ) ), true );
        if ( JSON_ERROR_NONE !== json_last_error() ) {
            smart_ai_category_classifier_Logger::log( __( 'Invalid AI JSON', 'smartaicategory-ai-classifier' ), 'warning' );
            return $invalid;
        }
        if ( ! is_array( $json ) || ! isset( $json['categories'], $json['confidence'] ) || ! is_array( $json['categories'] ) ) {
            smart_ai_category_classifier_Logger::log( __( 'Invalid JSON structure', 'smartaicategory-ai-classifier' ), 'warning' );
            return $invalid;
        }
        $confidence = filter_var( $json['confidence'], FILTER_VALIDATE_INT );
        if ( is_bool( $json['confidence'] ) || false === $confidence || $confidence < 0 || $confidence > 100 ) {
            smart_ai_category_classifier_Logger::log( __( 'Invalid confidence score', 'smartaicategory-ai-classifier' ), 'warning' );
            return $invalid;
        }
        $categories = [];
        foreach ( $json['categories'] as $name ) {
            if ( ! is_string( $name ) ) {
                smart_ai_category_classifier_Logger::log( __( 'Invalid JSON structure', 'smartaicategory-ai-classifier' ), 'warning' );
                return $invalid;
            }
            $name = trim( $name );
            if ( '' !== $name ) {
                $categories[] = $name;
            }
        }
        return [
            'categories' => array_slice( array_unique( $categories ), 0, self::max_categories() ),
            'confidence' => $confidence,
        ];
    }

    private static function get_category_ids( array $categories ): array {
        $ids = [];
        foreach ( $categories as $category_name ) {
            $term = get_term_by( 'name', trim( $category_name ), 'category' );
            if ( ! $term ) {
                $term = get_term_by( 'slug', sanitize_title( $category_name ), 'category' );
            }
            if ( $term instanceof WP_Term ) {
                $ids[] = (int) $term->term_id;
            }
        }
        return array_unique( $ids );
    }

    private static function assign_categories( int $post_id, array $category_ids ): bool {
        if ( empty( $category_ids ) ) {
            return false;
        }
        $result = wp_set_post_categories( $post_id, $category_ids, false );
        return is_array( $result ) && ! empty( $result );
    }

    public static function reclassify( int $post_id ): bool {
        $post = get_post( $post_id );
        if ( ! $post || 'post' !== $post->post_type ) {
            return false;
        }
        delete_post_meta( $post_id, '_smart_ai_category_classifier_hash' );
        self::run( $post_id, $post );
        return hash( 'sha256', $post->post_title . $post->post_content ) === get_post_meta( $post_id, '_smart_ai_category_classifier_hash', true );
    }

    /** AJAX Gutenberg. */
    public static function ajax_classify_post(): void {
        check_ajax_referer( 'smart_ai_category_classifier-classify', 'nonce' );
        $post_id = isset( $_POST['post_id'] ) && is_string( $_POST['post_id'] )
            ? filter_var( wp_unslash( $_POST['post_id'] ), FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] )
            : false;
        if ( false === $post_id ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post ID', 'smartaicategory-ai-classifier' ) ] );
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied', 'smartaicategory-ai-classifier' ) ] );
        }
        $post = get_post( $post_id );
        if ( ! $post ) {
            wp_send_json_error( [ 'message' => __( 'Post not found', 'smartaicategory-ai-classifier' ) ] );
        }
        if ( 'post' !== $post->post_type ) {
            wp_send_json_error( [ 'message' => __( 'Invalid post type', 'smartaicategory-ai-classifier' ) ] );
        }

        $allowed_models = [
            'openai'     => [ 'gpt-4o', 'gpt-4o-mini', 'gpt-4.1', 'gpt-4.1-mini', 'o3', 'o4-mini' ],
            'openrouter' => [ 'openai/gpt-4o-mini', 'openai/gpt-4o', 'anthropic/claude-sonnet-4', 'google/gemini-2.5-flash' ],
            'anthropic'  => [ 'claude-sonnet-4', 'claude-opus-4' ],
            'mistral'    => [ 'mistral-large-latest', 'mistral-medium-latest', 'ministral-8b-latest', 'ministral-3b-latest' ],
            'gemini'     => [ 'gemini-2.5-pro', 'gemini-2.5-flash', 'gemini-1.5-pro' ],
            'ollama'     => [ 'llama3', 'llama3.1', 'mistral', 'phi3', 'qwen2.5' ],
        ];
        $defaults = [
            'openai'     => 'gpt-4o-mini',
            'openrouter' => 'openai/gpt-4o-mini',
            'anthropic'  => 'claude-sonnet-4',
            'mistral'    => 'mistral-large-latest',
            'gemini'     => 'gemini-2.5-flash',
            'ollama'     => 'llama3.1',
        ];
        $configured_provider = (string) get_option( 'smart_ai_category_classifier_provider', 'openai' );
        $configured_model    = (string) get_option( 'smart_ai_category_classifier_model', '' );
        if ( isset( $_POST['provider'] ) && ! is_string( $_POST['provider'] ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid provider', 'smartaicategory-ai-classifier' ) ] );
        }
        $provider = isset( $_POST['provider'] ) ? sanitize_text_field( wp_unslash( $_POST['provider'] ) ) : $configured_provider;
        if ( ! isset( $allowed_models[ $provider ] ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid provider', 'smartaicategory-ai-classifier' ) ] );
        }
        if ( isset( $_POST['model'] ) && ! is_string( $_POST['model'] ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid model', 'smartaicategory-ai-classifier' ) ] );
        }
        $effective_model = $provider === $configured_provider && '' !== $configured_model ? $configured_model : $defaults[ $provider ];
        $model = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
        if ( '' === $model ) {
            $model = $effective_model;
        }
        if ( ! in_array( $model, $allowed_models[ $provider ], true ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid model', 'smartaicategory-ai-classifier' ) ] );
        }

        // Editing a post does not grant permission to change site-wide AI settings.
        $can_manage = current_user_can( 'manage_options' );
        if ( ! $can_manage && ( $provider !== $configured_provider || $model !== $effective_model ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied', 'smartaicategory-ai-classifier' ) ] );
        }
        $lock_key = 'smart_ai_category_classifier_lock_' . $post_id;
        if ( get_transient( $lock_key ) ) {
            wp_send_json_error( [ 'message' => __( 'Classification already in progress', 'smartaicategory-ai-classifier' ) ] );
        }
        set_transient( $lock_key, 1, 300 );
        try {
            if ( $can_manage ) {
                update_option( 'smart_ai_category_classifier_provider', $provider );
                update_option( 'smart_ai_category_classifier_model', $model );
            }
            update_post_meta( $post_id, '_smart_ai_category_classifier_last_provider', $provider );
            update_post_meta( $post_id, '_smart_ai_category_classifier_last_model', $model );
            update_post_meta( $post_id, '_smart_ai_category_classifier_engine', $provider . ':' . $model );
            $success = self::reclassify( $post_id );
        } finally {
            delete_transient( $lock_key );
        }
        if ( ! $success ) {
            wp_send_json_error( [ 'message' => __( 'Classification failed', 'smartaicategory-ai-classifier' ) ] );
        }
        wp_send_json_success( [
            'message'    => __( 'Classification completed', 'smartaicategory-ai-classifier' ),
            'provider'   => $provider,
            'model'      => $model,
            'confidence' => get_post_meta( $post_id, '_smart_ai_category_classifier_confidence', true ),
            'categories' => get_post_meta( $post_id, '_smart_ai_category_classifier_last_categories', true ),
            'last_run'   => get_post_meta( $post_id, '_smart_ai_category_classifier_last_run', true ),
        ] );
    }
}
