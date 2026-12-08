<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Journalisation du plugin.
 */
final class smart_ai_category_classifier_Logger
{
	
    /**
     * Nom de l'option WordPress.
     */
    private const OPTION_NAME = 'smart_ai_category_classifier_logs';

    /**
     * Nombre maximal d'entrées.
     */
    private const MAX_LOGS = 1000;

    /**
     * Initialisation.
     *
     * @return void
     */
   public static function init()
{
    add_action(
        'smart_ai_category_classifier_daily_cleanup',
        [self::class, 'cleanup']
    );
}
public static function register_admin_page(): void
    {
        // Compatibilité ancienne version.
    }
    /**
     * Ajoute une entrée au journal.
     *
     * @param string $message
     * @param string $level
     *
     * @return void
     */
    public static function log(
        $message,
        $level = 'info'
    ) {
        $allowed_levels = [
            'info',
            'warning',
            'error',
        ];

        if (
            !in_array(
                $level,
                $allowed_levels,
                true
            )
        ) {
            $level = 'info';
        }

        $logs = get_option(
            self::OPTION_NAME,
            []
        );

        $logs[] = [
            'date' => current_time('mysql'),
            'level' => $level,
            'message' => sanitize_textarea_field(
    (string) $message
),
        ];

        if (
            count($logs) >
            self::MAX_LOGS
        ) {
            $logs = array_slice(
                $logs,
                -self::MAX_LOGS
            );
        }

        update_option(
            self::OPTION_NAME,
            $logs,
            false
        );

        if (
            defined('WP_DEBUG')
            &&
            WP_DEBUG
        ) {
            // Debug mode is intentionally silent here; records are kept in the plugin log.
        }
    }

    /**
     * Retourne les logs.
     *
     * @return array
     */
    public static function get_logs()
    {
        return get_option(
            self::OPTION_NAME,
            []
        );
    }

    /**
     * Vide le journal.
     *
     * @return void
     */
    public static function clear()
    {
        delete_option(
            self::OPTION_NAME
        );
    }

    /**
     * Nettoyage automatique.
     *
     * @return void
     */
    public static function cleanup()
    {
        $logs = self::get_logs();

        if (empty($logs)) {
            return;
        }

        $limit = strtotime(
            '-90 days'
        );

        $filtered = [];

        foreach ($logs as $log) {

            if (
                empty($log['date'])
            ) {
                continue;
            }

            $timestamp = strtotime(
                $log['date']
            );

            if (
                $timestamp !== false
                &&
                $timestamp >= $limit
            ) {
                $filtered[] = $log;
            }
        }

        update_option(
            self::OPTION_NAME,
            $filtered,
            false
        );
    }

   
    /**
     * Affichage des logs.
     *
     * @return void
     */
    public static function render_admin_page()
    {
        if (
            !current_user_can(
                'manage_options'
            )
        ) {
            wp_die(
                esc_html__(
    'Access denied.',
    'smartaicategory-ai-classifier'
)
            );
        }

        if (
            isset($_POST['smart_ai_category_classifier_clear_logs'])
        ) {

            check_admin_referer(
                'smart_ai_category_classifier_clear_logs'
            );

            self::clear();

            echo '<div class="notice notice-success"><p>';
            echo esc_html__(
                'Log cleared.',
                'smartaicategory-ai-classifier'
            );
            echo '</p></div>';
        }

        $logs = array_reverse(
            self::get_logs()
        );

        ?>
        <div class="wrap">

            <h1>
                <?php esc_html_e(
                    'AI Category Classifier Log',
                    'smartaicategory-ai-classifier'
                ); ?>
            </h1>

            <form method="post">

                <?php
                wp_nonce_field(
                    'smart_ai_category_classifier_clear_logs'
                );
                ?>

                <p>
                    <input
                        type="submit"
                        name="smart_ai_category_classifier_clear_logs"
                        class="button button-secondary"
                        value="<?php esc_attr_e(
                            'Clear log',
                            'smartaicategory-ai-classifier'
                        ); ?>"
                    />
                </p>

            </form>

            <table class="widefat striped">

                <thead>

                    <tr>

                        <th style="width:180px;">
                            <?php esc_html_e(
                                'Date',
                                'smartaicategory-ai-classifier'
                            ); ?>
                        </th>

                        <th style="width:120px;">
                            <?php esc_html_e(
                                'Level',
                                'smartaicategory-ai-classifier'
                            ); ?>
                        </th>

                        <th>
                            <?php esc_html_e(
                                'Message',
                                'smartaicategory-ai-classifier'
                            ); ?>
                        </th>

                    </tr>

                </thead>

                <tbody>

                <?php if (empty($logs)) : ?>

                    <tr>
                        <td colspan="3">
                            <?php esc_html_e(
                                'No events recorded.',
                                'smartaicategory-ai-classifier'
                            ); ?>
                        </td>
                    </tr>

                <?php else : ?>

                    <?php foreach ($logs as $log) : ?>

                        <?php
                       switch ($log['level']) {

    case 'error':
        $color = '#dc3232';
        break;

    case 'warning':
        $color = '#ffb900';
        break;

    default:
        $color = '#46b450';
}
                        ?>

                        <tr>

                            <td>
                                <?php echo esc_html(
                                    $log['date']
                                ); ?>
                            </td>

                            <td>
                                <strong
                                    style="color:<?php echo esc_attr($color); ?>"
                                >
                                    <?php echo esc_html(
                                        strtoupper(
                                            $log['level']
                                        )
                                    ); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo esc_html(
                                    $log['message']
                                ); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
        <?php
    }
}

/**
 * Compatibilité avec les anciennes fonctions.
 */

if (!function_exists('smart_ai_category_classifier_log')) {

    function smart_ai_category_classifier_log(
        $message,
        $level = 'info'
    ) {
        smart_ai_category_classifier_Logger::log(
            $message,
            $level
        );
    }
}

if (!function_exists('smart_ai_category_classifier_get_logs')) {

    function smart_ai_category_classifier_get_logs()
    {
        return smart_ai_category_classifier_Logger::get_logs();
    }
}

if (!function_exists('smart_ai_category_classifier_clear_logs')) {

    function smart_ai_category_classifier_clear_logs()
    {
        smart_ai_category_classifier_Logger::clear();
    }
}

/**
 * Initialisation.
 */
//smart_ai_category_classifier_Logger::init();