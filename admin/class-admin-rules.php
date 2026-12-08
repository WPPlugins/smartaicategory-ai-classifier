<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gestion des règles automatiques.
 */
final class smart_ai_category_classifier_Admin_Rules {
    /**
     * Initialisation.
     */
    public static function init(): void {
        // Configuration centralisée dans smart_ai_category_classifier_Config.
    }

    /**
     * Affichage de la page.
     */
    public static function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Vous n’avez pas les droits nécessaires pour accéder à cette page.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
        }
if (
    isset(
        $_POST['smart_ai_category_classifier_save_rules']
    )
) {

    check_admin_referer(
        'smart_ai_category_classifier_rules'
    );

    self::save();
}


        $rules      = smart_ai_category_classifier_Config::get_rules();
        $categories = smart_ai_category_classifier_Config::get_all_categories();

        if ( empty( $rules ) ) {
            $rules[] = array(
                'type'     => 'contains',
                'pattern'  => '',
                'category' => '',
                'enabled'  => true,
            );
        }
        ?>
        <div class="wrap">
            <?php settings_errors( 'smart_ai_category_classifier_rules' ); ?>
            <h1><?php esc_html_e( 'Règles automatiques', 'smartaicategory-ai-classifier' ); ?></h1>
            <p><?php esc_html_e( 'Ajoutez automatiquement des catégories lorsqu’une condition est remplie.', 'smartaicategory-ai-classifier' ); ?></p>

            <form method="post">
                <?php wp_nonce_field( 'smart_ai_category_classifier_rules' ); ?>
                <table class="widefat striped smart_ai_category_classifier-rules-table">
                    <thead>
                        <tr>
                            <th width="160"><?php esc_html_e( 'Type', 'smartaicategory-ai-classifier' ); ?></th>
                            <th width="320"><?php esc_html_e( 'Expression', 'smartaicategory-ai-classifier' ); ?></th>
                            <th><?php esc_html_e( 'Catégorie', 'smartaicategory-ai-classifier' ); ?></th>
                            <th width="90"><?php esc_html_e( 'Actif', 'smartaicategory-ai-classifier' ); ?></th>
                            <th width="120"><?php esc_html_e( 'Action', 'smartaicategory-ai-classifier' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ( $rules as $index => $rule ) : ?>
                        <tr>
                            <td>
                                <select name="smart_ai_category_classifier_rules[<?php echo esc_attr( (string) $index ); ?>][type]">
                                    <option value="contains" <?php selected( $rule['type'] ?? '', 'contains' ); ?>><?php esc_html_e( 'Contient', 'smartaicategory-ai-classifier' ); ?></option>
                                    <option value="regex" <?php selected( $rule['type'] ?? '', 'regex' ); ?>><?php esc_html_e( 'Regex', 'smartaicategory-ai-classifier' ); ?></option>
                                </select>
                            </td>
                            <td>
                                <input type="text" class="regular-text large-text" name="smart_ai_category_classifier_rules[<?php echo esc_attr( (string) $index ); ?>][pattern]" value="<?php echo esc_attr( $rule['pattern'] ?? '' ); ?>">
                            </td>
                            <td>
                                <select name="smart_ai_category_classifier_rules[<?php echo esc_attr( (string) $index ); ?>][category]">
                                    <option value="">—</option>
                                    <?php foreach ( $categories as $category ) : ?>
                                        <option value="<?php echo esc_attr( $category['name'] ); ?>" <?php selected( $rule['category'] ?? '', $category['name'] ); ?>><?php echo esc_html( $category['name'] ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="column-posts">
                                <input type="checkbox" name="smart_ai_category_classifier_rules[<?php echo esc_attr( (string) $index ); ?>][enabled]" value="1" <?php checked( ! empty( $rule['enabled'] ) ); ?>>
                            </td>
                            <td>
                                <button type="button" class="button-link-delete smart_ai_category_classifier-delete-rule"><?php esc_html_e( 'Supprimer', 'smartaicategory-ai-classifier' ); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <p>
                    <button type="button" class="button" id="smart_ai_category_classifier-add-rule"><?php esc_html_e( 'Ajouter une règle', 'smartaicategory-ai-classifier' ); ?></button>
                </p>
                <input type="hidden" name="smart_ai_category_classifier_save_rules" value="1">
                <?php submit_button( __( 'Enregistrer les règles', 'smartaicategory-ai-classifier' ) ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Sauvegarde depuis le formulaire réservé aux administrateurs.
     */
    private static function save(): void {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    check_admin_referer(
        'smart_ai_category_classifier_rules'
    );

    $clean = array();

    if ( isset( $_POST['smart_ai_category_classifier_rules'] ) ) {

$rules = map_deep(
    wp_unslash(
    $_POST[
        'smart_ai_category_classifier_rules'
    ]
    ),
    'sanitize_text_field'
);

        if ( ! is_array( $rules ) ) {

            add_settings_error(
                'smart_ai_category_classifier_rules',
                'invalid_rules',
                __(
                    'Format de règles invalide. Aucune modification enregistrée.',
                    'smartaicategory-ai-classifier'
                )
            );

            return;
        }

        $allowed_categories = array_column(
            smart_ai_category_classifier_Config::get_all_categories(),
            'name'
        );

        foreach ( $rules as $rule ) {

            if (
                ! is_array( $rule )
                || ! isset(
                    $rule['pattern'],
                    $rule['category']
                )
                || ! is_string( $rule['pattern'] )
                || ! is_string( $rule['category'] )
            ) {

                add_settings_error(
                    'smart_ai_category_classifier_rules',
                    'invalid_rule',
                    __(
                        'Format de règle invalide. Aucune modification enregistrée.',
                        'smartaicategory-ai-classifier'
                    )
                );

                return;
            }

            $pattern = sanitize_text_field(
                wp_unslash(
                    $rule['pattern']
                )
            );

            $category = wp_unslash(
                $rule['category']
            );

            if (
                '' === $pattern
                || '' === $category
            ) {
                continue;
            }

            if (
                ! in_array(
                    $category,
                    $allowed_categories,
                    true
                )
            ) {

                add_settings_error(
                    'smart_ai_category_classifier_rules',
                    'invalid_category',
                    __(
                        'Une catégorie sélectionnée n’est plus disponible. Aucune modification enregistrée.',
                        'smartaicategory-ai-classifier'
                    )
                );

                return;
            }

            $clean[] = array(
                'type' => (
                    isset( $rule['type'] )
                    && 'regex' === sanitize_text_field(
                        (string) $rule['type']
                    )
                )
                    ? 'regex'
                    : 'contains',
                'pattern'  => $pattern,
                'category' => $category,
                'enabled'  => (
                    isset( $rule['enabled'] )
                    && '1' === (string) $rule['enabled']
                ),
            );
        }
    }

    $config = smart_ai_category_classifier_Config::get();

    $config['rules'] = $clean;

    smart_ai_category_classifier_Config::save(
        $config
    );

    add_settings_error(
        'smart_ai_category_classifier_rules',
        'rules_saved',
        __(
            'Règles enregistrées.',
            'smartaicategory-ai-classifier'
        ),
        'success'
    );
}

    /**
     * Retourne les règles.
     */
    public static function get_rules(): array {
        return smart_ai_category_classifier_Config::get_rules();
    }

    /**
     * Applique les règles automatiques.
     */
    public static function apply_rules( array $categories, string $title, string $content ): array {
        $text = mb_strtolower( $title . ' ' . $content );

        foreach ( self::get_rules() as $rule ) {
            if ( empty( $rule['enabled'] ) ) {
                continue;
            }

            $matched = false;
            if ( 'contains' === $rule['type'] ) {
                $matched = str_contains( $text, mb_strtolower( (string) $rule['pattern'] ) );
            }
            if ( 'regex' === $rule['type'] ) {
                $matched = 1 === @preg_match( (string) $rule['pattern'], $text );
            }
            if ( $matched ) {
                $categories[] = $rule['category'];
            }
        }

        return array_values( array_unique( $categories ) );
    }
}
