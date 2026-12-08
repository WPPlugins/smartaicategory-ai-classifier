<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Paramètres du plugin. */
final class smart_ai_category_classifier_Admin_Settings {
    private const OPTION_GROUP = 'smart_ai_category_classifier_settings_group';
    private const PAGE = 'smart_ai_category_classifier-settings';
    private const PREFIX = 'smart_ai_category_classifier_';
    private const PROVIDERS = [ 'openai', 'openrouter', 'anthropic', 'gemini', 'mistral', 'ollama' ];

    public static function init(): void {
        add_action( 'admin_init', [ self::class, 'register_settings' ] );
        add_action( 'wp_ajax_smart_ai_category_classifier_test_providers', [ self::class, 'ajax_test_providers' ] );
    }

    public static function ajax_test_providers(): void {
        check_ajax_referer( 'smart_ai_category_classifier-admin', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Permissions insuffisantes.', 'smartaicategory-ai-classifier' ), 403 );
        }

        $results = [];
        foreach ( self::PROVIDERS as $provider ) {
            $start = microtime( true );
            try {
                $test = smart_ai_category_classifier_Provider::test_connection( $provider );
                $results[ $provider ] = [
                    'success' => is_array( $test ) ? (bool) ( $test['success'] ?? false ) : (bool) $test,
                    'message' => is_array( $test ) ? sanitize_text_field( $test['message'] ?? '' ) : '',
                    'skipped' => is_array( $test ) ? (bool) ( $test['skipped'] ?? false ) : false,
                    'latency' => round( microtime( true ) - $start, 2 ),
                ];
            } catch ( \Throwable $e ) {
                $results[ $provider ] = [
                    'success' => false,
                    'message' => __( 'Le test de connexion a échoué.', 'smartaicategory-ai-classifier' ),
                    'latency' => 0,
                ];
            }
        }

        wp_send_json_success( $results );
    }

    public static function register_settings(): void {
        register_setting( self::OPTION_GROUP, self::PREFIX . 'provider', [
            'type' => 'string',
            'sanitize_callback' => [ self::class, 'sanitize_provider' ],
        ] );

        foreach ( [ 'model', 'openai_api_key', 'openrouter_api_key', 'mistral_api_key', 'anthropic_api_key', 'gemini_api_key' ] as $setting ) {
            register_setting( self::OPTION_GROUP, self::PREFIX . $setting, [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ] );
        }

        register_setting( self::OPTION_GROUP, self::PREFIX . 'ollama_endpoint', [
            'type' => 'string',
            'sanitize_callback' => [ self::class, 'sanitize_endpoint' ],
        ] );
        register_setting( self::OPTION_GROUP, self::PREFIX . 'classification_mode', [
            'type' => 'string',
            'sanitize_callback' => [ self::class, 'sanitize_mode' ],
            'default' => 'hybrid',
        ] );
        register_setting( self::OPTION_GROUP, self::PREFIX . 'enable_cache', [
            'type' => 'boolean',
            'sanitize_callback' => [ self::class, 'sanitize_checkbox' ],
            'default' => true,
        ] );

        $numbers = [
            'max_categories' => [ 5, 1, 20 ],
            'min_confidence' => [ 70, 0, 100 ],
            'max_content_length' => [ 10000, 500, PHP_INT_MAX ],
            'cache_duration' => [ DAY_IN_SECONDS, 60, PHP_INT_MAX ],
        ];
        foreach ( $numbers as $name => $limits ) {
            list( $default, $min, $max ) = $limits;
            register_setting( self::OPTION_GROUP, self::PREFIX . $name, [
                'type' => 'integer',
                'default' => $default,
                'sanitize_callback' => static function ( $value ) use ( $default, $min, $max ) {
                    $integer = filter_var( $value, FILTER_VALIDATE_INT );
                    return false === $integer ? $default : max( $min, min( $max, $integer ) );
                },
            ] );
        }

        $ai = self::PREFIX . 'ai_section';
        $general = self::PREFIX . 'general_section';
        add_settings_section( $ai, esc_html__( 'Configuration IA', 'smartaicategory-ai-classifier' ), '__return_false', self::PAGE );
        add_settings_section( $general, esc_html__( 'Paramètres généraux', 'smartaicategory-ai-classifier' ), '__return_false', self::PAGE );

        $fields = [
            'gemini_api_key' => [ esc_html__( 'Clé API Gemini', 'smartaicategory-ai-classifier' ), 'render_gemini_key_field', $ai ],
            'provider' => [ esc_html__( 'Fournisseur IA', 'smartaicategory-ai-classifier' ), 'render_provider_field', $ai ],
            'model' => [ esc_html__( 'Modèle IA', 'smartaicategory-ai-classifier' ), 'render_model_field', $ai ],
            'openai_api_key' => [ esc_html__( 'Clé API OpenAI', 'smartaicategory-ai-classifier' ), 'render_openai_key_field', $ai ],
            'openrouter_api_key' => [ esc_html__( 'Clé API OpenRouter', 'smartaicategory-ai-classifier' ), 'render_openrouter_key_field', $ai ],
            'mistral_api_key' => [ esc_html__( 'Clé API Mistral', 'smartaicategory-ai-classifier' ), 'render_mistral_key_field', $ai ],
            'anthropic_api_key' => [ esc_html__( 'Clé API Anthropic', 'smartaicategory-ai-classifier' ), 'render_anthropic_key_field', $ai ],
            'ollama_endpoint' => [ esc_html__( 'Endpoint Ollama', 'smartaicategory-ai-classifier' ), 'render_ollama_endpoint_field', $ai ],
            'classification_mode' => [ esc_html__( 'Mode de classification', 'smartaicategory-ai-classifier' ), 'render_mode_field', $general ],
            'max_categories' => [ esc_html__( 'Nombre maximal de catégories', 'smartaicategory-ai-classifier' ), 'render_max_categories_field', $general ],
            'min_confidence' => [ esc_html__( 'Confiance minimale (%)', 'smartaicategory-ai-classifier' ), 'render_min_confidence_field', $general ],
            'max_content_length' => [ esc_html__( 'Longueur maximale du contenu', 'smartaicategory-ai-classifier' ), 'render_max_content_length_field', $general ],
            'enable_cache' => [ esc_html__( 'Activer le cache', 'smartaicategory-ai-classifier' ), 'render_cache_field', $general ],
            'cache_duration' => [ esc_html__( 'Durée du cache (secondes)', 'smartaicategory-ai-classifier' ), 'render_cache_duration_field', $general ],
        ];
        foreach ( $fields as $name => $field ) {
            add_settings_field( self::PREFIX . $name, $field[0], [ self::class, $field[1] ], self::PAGE, $field[2] );
        }
    }

    public static function render_provider_field(): void {
        $value = get_option( self::PREFIX . 'provider', 'openai' );
        $labels = [
            'openai' => 'OpenAI',
            'openrouter' => 'OpenRouter',
            'anthropic' => 'Anthropic Claude',
            'gemini' => 'Gemini',
            'mistral' => 'Mistral AI',
            'ollama' => __( 'Ollama (local)', 'smartaicategory-ai-classifier' ),
        ];
        ?>
        <select name="smart_ai_category_classifier_provider">
            <?php foreach ( $labels as $id => $label ) : ?>
                <option value="<?php echo esc_attr( $id ); ?>" <?php selected( $value, $id ); ?>><?php echo esc_html( $label ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public static function render_ollama_endpoint_field(): void {
        ?>
        <input type="url" class="regular-text" name="smart_ai_category_classifier_ollama_endpoint" value="<?php echo esc_attr( get_option( self::PREFIX . 'ollama_endpoint', 'http://localhost:11434/api/generate' ) ); ?>">
        <?php
    }

    public static function render_model_field(): void {
        ?>
        <input type="text" class="regular-text" name="smart_ai_category_classifier_model" value="<?php echo esc_attr( get_option( self::PREFIX . 'model', 'gpt-4o-mini' ) ); ?>">
        <p class="description"><?php esc_html_e( 'Exemple :', 'smartaicategory-ai-classifier' ); ?> gpt-4o-mini, gpt-4.1, claude-sonnet-4, mistral-large-latest, gemini-3.8-flash</p>
        <?php
    }

    private static function render_api_key( string $option ): void {
        ?>
        <input type="password" class="regular-text" autocomplete="off" name="<?php echo esc_attr( $option ); ?>" value="<?php echo esc_attr( get_option( $option, '' ) ); ?>">
        <?php
    }

    public static function render_gemini_key_field(): void {
        self::render_api_key( self::PREFIX . 'gemini_api_key' );
    }

    public static function render_openai_key_field(): void {
        self::render_api_key( self::PREFIX . 'openai_api_key' );
    }

    public static function render_openrouter_key_field(): void {
        self::render_api_key( self::PREFIX . 'openrouter_api_key' );
    }

    public static function render_mistral_key_field(): void {
        self::render_api_key( self::PREFIX . 'mistral_api_key' );
    }

    public static function render_anthropic_key_field(): void {
        self::render_api_key( self::PREFIX . 'anthropic_api_key' );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Permissions insuffisantes.', 'smartaicategory-ai-classifier' ), '', [ 'response' => 403 ] );
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Classification IA', 'smartaicategory-ai-classifier' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( self::OPTION_GROUP );
                do_settings_sections( self::PAGE );
                ?>
                <div class="smart_ai_category_classifier-card">
                    <h2><?php esc_html_e( 'État des fournisseurs IA', 'smartaicategory-ai-classifier' ); ?></h2>
                    <button type="button" class="button button-secondary" id="smart_ai_category_classifier-test-ai"><?php esc_html_e( 'Tester les connexions', 'smartaicategory-ai-classifier' ); ?></button>
                    <p id="smart_ai_category_classifier-provider-status" aria-live="polite"><?php esc_html_e( 'Aucun test exécuté.', 'smartaicategory-ai-classifier' ); ?></p>
                </div>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function render_mode_field(): void {
        $value = get_option( self::PREFIX . 'classification_mode', 'hybrid' );
        $labels = [
            'manual' => __( 'Manuel', 'smartaicategory-ai-classifier' ),
            'hybrid' => __( 'Hybride', 'smartaicategory-ai-classifier' ),
            'ai' => __( 'IA uniquement', 'smartaicategory-ai-classifier' ),
        ];
        ?>
        <fieldset>
            <?php foreach ( $labels as $mode => $label ) : ?>
                <label><input type="radio" name="smart_ai_category_classifier_classification_mode" value="<?php echo esc_attr( $mode ); ?>" <?php checked( $value, $mode ); ?>> <?php echo esc_html( $label ); ?></label><br>
            <?php endforeach; ?>
        </fieldset>
        <?php
    }

    public static function render_max_categories_field(): void {
        ?>
        <input type="number" min="1" max="20" name="smart_ai_category_classifier_max_categories" value="<?php echo esc_attr( (string) get_option( self::PREFIX . 'max_categories', 5 ) ); ?>">
        <?php
    }

    public static function render_min_confidence_field(): void {
        ?>
        <input type="number" min="0" max="100" name="smart_ai_category_classifier_min_confidence" value="<?php echo esc_attr( (string) get_option( self::PREFIX . 'min_confidence', 70 ) ); ?>">
        <?php
    }

    public static function render_max_content_length_field(): void {
        ?>
        <input type="number" min="500" step="500" name="smart_ai_category_classifier_max_content_length" value="<?php echo esc_attr( (string) get_option( self::PREFIX . 'max_content_length', 10000 ) ); ?>">
        <?php
    }

    public static function render_cache_field(): void {
        ?>
        <label><input type="checkbox" name="smart_ai_category_classifier_enable_cache" value="1" <?php checked( get_option( self::PREFIX . 'enable_cache', true ) ); ?>> <?php esc_html_e( 'Mettre en cache les réponses IA', 'smartaicategory-ai-classifier' ); ?></label>
        <?php
    }

    public static function render_cache_duration_field(): void {
        ?>
        <input type="number" min="60" step="60" name="smart_ai_category_classifier_cache_duration" value="<?php echo esc_attr( (string) get_option( self::PREFIX . 'cache_duration', DAY_IN_SECONDS ) ); ?>">
        <?php
    }

    public static function sanitize_provider( $value ): string {
        return in_array( $value, self::PROVIDERS, true ) ? $value : 'openai';
    }

    public static function sanitize_mode( $value ): string {
        return in_array( $value, [ 'manual', 'hybrid', 'ai' ], true ) ? $value : 'hybrid';
    }

    public static function sanitize_checkbox( $value ): bool {
        return in_array( $value, [ true, 1, '1', 'on' ], true );
    }

    public static function sanitize_endpoint( $value ): string {
        if ( null === $value || ( is_string( $value ) && '' === trim( $value ) ) ) {
            return '';
        }

        if ( is_string( $value ) ) {
            $value = trim( $value );
            $parts = wp_parse_url( $value );
            if ( ! empty( $parts['host'] ) && in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true ) ) {
                $url = esc_url_raw( $value, [ 'http', 'https' ] );
                if ( '' !== $url ) {
                    return $url;
                }
            }
        }

        add_settings_error( self::PREFIX . 'ollama_endpoint', self::PREFIX . 'invalid_endpoint', __( 'Saisissez une URL Ollama commençant par http:// ou https://. Le réglage précédent est conservé.', 'smartaicategory-ai-classifier' ) );
        return (string) get_option( self::PREFIX . 'ollama_endpoint', 'http://localhost:11434/api/generate' );
    }
}
