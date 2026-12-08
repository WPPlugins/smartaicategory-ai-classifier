<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Administration du plugin.
 */
final class smart_ai_category_classifier_Admin {
    private const MENU_SLUG = 'smart_ai_category_classifier-dashboard';

    /** @var array<string,string> Slugs indexés par les hooks renvoyés par WordPress. */
    private static $page_hooks = array();

    public static function init(): void {
        add_action( 'admin_menu', array( self::class, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
        add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue_editor_assets' ) );
        add_action( 'admin_notices', array( SMART_AI_UI_Components::class, 'render_top_navigation' ), 20 );
        add_action( 'admin_footer', array( SMART_AI_UI_Components::class, 'render_bottom_navigation' ) );
    }

    public static function register_menus(): void {
        $title = __( 'Classification IA', 'smartaicategory-ai-classifier' );
        $hook  = add_menu_page(
            $title,
            $title,
            'manage_options',
            self::MENU_SLUG,
            array( self::class, 'render_dashboard' ),
            'dashicons-category',
            58
        );
        self::$page_hooks[ $hook ] = self::MENU_SLUG;

        self::register_submenu( self::MENU_SLUG, __( 'Tableau de bord', 'smartaicategory-ai-classifier' ), 'render_dashboard' );
        self::register_submenu( 'smart_ai_category_classifier-history', __( 'Historique', 'smartaicategory-ai-classifier' ), 'render_history_page' );

        self::register_submenu( 'smart_ai_category_classifier-bulk', __( 'Traitement en masse', 'smartaicategory-ai-classifier' ), 'render_bulk' );

        self::register_submenu( 'smart_ai_category_classifier-settings', __( 'Paramètres', 'smartaicategory-ai-classifier' ), 'render_settings' );
        self::register_submenu( 'smart_ai_category_classifier-weights', __( 'Pondérations', 'smartaicategory-ai-classifier' ), 'render_weights' );
        self::register_submenu( 'smart_ai_category_classifier-groups', __( 'Groupes', 'smartaicategory-ai-classifier' ), 'render_groups' );
        self::register_submenu( 'smart_ai_category_classifier-rules', __( 'Règles automatiques', 'smartaicategory-ai-classifier' ), 'render_rules' );
        self::register_submenu( 'smart_ai_category_classifier-diagnostics', __( 'Diagnostic', 'smartaicategory-ai-classifier' ), 'render_diagnostics' );
        self::register_submenu( 'smart_ai_category_classifier-logs', __( 'Logs IA', 'smartaicategory-ai-classifier' ), 'render_logs' );
    }

    private static function register_submenu( string $slug, string $title, string $callback ): void {
        $hook = add_submenu_page(
            self::MENU_SLUG,
            $title,
            $title,
            'manage_options',
            $slug,
            array( self::class, $callback )
        );

        if ( false !== $hook ) {
            self::$page_hooks[ $hook ] = $slug;
        }
    }

    /** Version de cache du fichier livré, indépendante de la version déclarée par la bibliothèque. */
    private static function asset_version( string $relative_path ): ?string {
        $path = smart_ai_category_classifier_PLUGIN_PATH . $relative_path;
        if ( ! is_file( $path ) ) {
            return null;
        }

        $modified = filemtime( $path );
        return false === $modified ? null : (string) $modified;
    }

    /** Scripts partagés avec l'éditeur de blocs. */
    private static function enqueue_shared_scripts(): void {
        wp_enqueue_script(
            'chartjs',
            smart_ai_category_classifier_PLUGIN_URL . 'assets/vendor/chart.umd.js',
            array(),
            self::asset_version( 'assets/vendor/chart.umd.js' ),
            true
        );
        wp_enqueue_script(
            'smart_ai_category_classifier-admin',
            smart_ai_category_classifier_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            self::asset_version( 'assets/js/admin.js' ),
            true
        );
        wp_localize_script(
            'smart_ai_category_classifier-admin',
            'smart_ai_category_classifierAdmin',
            array(
                'nonce'   => wp_create_nonce( 'smart_ai_category_classifier-admin' ),
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'provider' => smart_ai_category_classifier_Provider::get_provider(),
            )
        );
    }

    public static function enqueue_assets( string $hook ): void {
        if ( ! isset( self::$page_hooks[ $hook ] ) ) {
            return;
        }

        wp_enqueue_style(
            'smart_ai_category_classifier-admin',
            smart_ai_category_classifier_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            self::asset_version( 'assets/css/admin.css' )
        );
        foreach ( [ 'ui-components', 'menu', 'bottom-buttons', 'help-system' ] as $stylesheet ) {
            wp_enqueue_style(
                'smart-ai-' . $stylesheet,
                smart_ai_category_classifier_PLUGIN_URL . 'admin/css/' . $stylesheet . '.css',
                [],
                self::asset_version( 'admin/css/' . $stylesheet . '.css' )
            );
        }
        self::enqueue_shared_scripts();
        wp_enqueue_script(
            'smart-ai-admin-ui',
            smart_ai_category_classifier_PLUGIN_URL . 'assets/js/admin-ui.js',
            [ 'jquery' ],
            self::asset_version( 'assets/js/admin-ui.js' ),
            true
        );

        if ( 'smart_ai_category_classifier-bulk' === self::$page_hooks[ $hook ] ) {
            wp_enqueue_script(
                'smart_ai_category_classifier-bulk',
                smart_ai_category_classifier_PLUGIN_URL . 'assets/js/bulk.js',
                array( 'jquery', 'smart_ai_category_classifier-admin' ),
                self::asset_version( 'assets/js/bulk.js' ),
                true
            );
        }
    }

    public static function enqueue_editor_assets(): void {
        $screen = get_current_screen();
        if ( ! $screen || 'post' !== $screen->base || 'post' !== $screen->post_type || ! $screen->is_block_editor() ) {
            return;
        }

        self::enqueue_shared_scripts();
        wp_enqueue_script(
            'smart_ai_category_classifier-editor',
            smart_ai_category_classifier_PLUGIN_URL . 'assets/js/editor.js',
            array( 'wp-data', 'smart_ai_category_classifier-admin' ),
            self::asset_version( 'assets/js/editor.js' ),
            true
        );

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only editor screen parameter.
        $post_id = isset( $_GET['post'] ) && is_scalar( $_GET['post'] )
            ? filter_var( wp_unslash( $_GET['post'] ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) )
            : false;
        // phpcs:enable
        $can_read_status = is_int( $post_id ) && current_user_can( 'edit_post', $post_id );
        $meta_keys = array(
            'confidence' => 'confidence',
            'categories' => 'last_categories',
            'lastRun'    => 'last_run',
            'provider'   => 'last_provider',
            'model'      => 'last_model',
            'source'     => 'source',
            'status'     => 'status',
            'engine'     => 'engine',
            'duration'   => 'duration',
        );
        $status = array();
        foreach ( $meta_keys as $key => $suffix ) {
            $status[ $key ] = $can_read_status ? get_post_meta( $post_id, '_smart_ai_category_classifier_' . $suffix, true ) : false;
        }

        wp_localize_script(
            'smart_ai_category_classifier-editor',
            'smart_ai_category_classifierEditor',
            array(
                'provider' => get_option( 'smart_ai_category_classifier_provider', 'openai' ),
                'model'    => get_option( 'smart_ai_category_classifier_model', 'gpt-4o-mini' ),
                'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'smart_ai_category_classifier-classify' ),
                'status'   => $status,
            )
        );
    }

    public static function render_bulk(): void {
        self::render_view( 'bulk' );
    }

    public static function render_logs(): void {
        self::render_view( 'logs' );
    }

    public static function render_history_page(): void {
        self::render_view( 'history' );
    }

    public static function render_dashboard(): void {
        self::render_view( 'dashboard' );
    }

    public static function render_settings(): void {
        self::render_view( 'settings' );
    }

    public static function render_weights(): void {
        self::render_view( 'weights' );
    }

    public static function render_groups(): void {
        self::render_view( 'groups' );
    }

    public static function render_rules(): void {
        self::render_view( 'rules' );
    }

    public static function render_diagnostics(): void {
        self::render_view( 'diagnostics' );
    }

    /** Charge une vue choisie par un callback interne. */
    private static function render_view( string $view ): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Accès refusé.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
        }

        $file = smart_ai_category_classifier_PLUGIN_PATH . 'admin/views/' . $view . '.php';
        if ( is_file( $file ) && is_readable( $file ) ) {
            require $file;
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Erreur', 'smartaicategory-ai-classifier' ); ?></h1>
            <div class="notice notice-error">
                <p>
                    <?php
                    printf(
                        /* translators: %s: nom de la vue d’administration introuvable. */
                        esc_html__( 'Vue introuvable : %s', 'smartaicategory-ai-classifier' ),
                        esc_html( $view )
                    );
                    ?>
                </p>
            </div>
        </div>
        <?php
    }
}
