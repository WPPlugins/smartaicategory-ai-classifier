<?php
/**
 * Plugin Name: Smartaicategory AI Classifier
 * Description: Classez automatiquement vos contenus WordPress grâce à l'intelligence artificielle.
 * Version: 1.8.8
 * Requires at least: 6.0
 * Requires PHP: 8.2
 * Author: smartaicategory
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smartaicategory-ai-classifier
 * Domain Path: /languages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- The local cache path variable is used only in this bootstrap file.

// Constantes utilisées par les autres fichiers du plugin.
define( 'smart_ai_category_classifier_VERSION', '1.8.8' );
define( 'smart_ai_category_classifier_PLUGIN_FILE', __FILE__ );
define( 'smart_ai_category_classifier_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'smart_ai_category_classifier_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Chargement des classes métier.
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-logger.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-ui-components.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-provider.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-local-rules.php';

$smaraica_cache_file =
	smart_ai_category_classifier_PLUGIN_PATH .
	'includes/class-cache.php';

if ( file_exists( $smaraica_cache_file ) ) {
	require_once $smaraica_cache_file;
} else {

    smart_ai_category_classifier_Logger::log(
        sprintf(
            'Cache file missing: %s',
            $smaraica_cache_file
        ),
        'error'
    );

}


require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-bulk.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-classifier.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'includes/class-history.php';
require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-config.php';

// Chargement des classes d'administration.
if ( is_admin() ) {
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin.php';
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin-settings.php';
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin-weights.php';
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin-groups.php';
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin-rules.php';
	require_once smart_ai_category_classifier_PLUGIN_PATH . 'admin/class-admin-diagnostics.php';
}

register_activation_hook(
	__FILE__,
	static function (): void {
		smart_ai_category_classifier_Config::install();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		flush_rewrite_rules();
	}
);

// Initialisation du moteur.
add_action(
	'init',
	static function (): void {
		if ( class_exists( 'smart_ai_category_classifier_Classifier' ) ) {
			smart_ai_category_classifier_Classifier::init();
		}
	}
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
);

// Initialisation de l'administration.
if ( is_admin() ) {
	smart_ai_category_classifier_Config::init();
	smart_ai_category_classifier_Logger::init();
	smart_ai_category_classifier_Admin::init();
	smart_ai_category_classifier_Admin_Settings::init();
	smart_ai_category_classifier_Admin_Weights::init();
	smart_ai_category_classifier_Admin_Groups::init();
	smart_ai_category_classifier_Admin_Rules::init();
	smart_ai_category_classifier_Bulk::init();
	smart_ai_category_classifier_History::init();

	if ( class_exists( 'smart_ai_category_classifier_Admin_Diagnostics' ) ) {
		smart_ai_category_classifier_Admin_Diagnostics::init();
	}
}
