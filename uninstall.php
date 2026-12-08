<?php
/**
 * Désinstallation de SMART AI Category Classifier.
 *
 * @package Smart_AI_Category_Classifier
 */

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Uninstall script variables are file scoped.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Réglages actuels et historiques, y compris les options réseau.
$smaraica_options = array(
	'smart_ai_category_classifier_rules',
	'smart_ai_category_classifier_classification_mode',
	'smart_ai_category_classifier_max_categories',
	'smart_ai_category_classifier_min_confidence',
	'smart_ai_category_classifier_max_content_length',
	'smart_ai_category_classifier_enable_cache',
	'smart_ai_category_classifier_cache_duration',
	'smart_ai_category_classifier_category_weights',
	'smart_ai_category_classifier_local_rules',
	'smart_ai_category_classifier_provider',
	'smart_ai_category_classifier_model',
	'smart_ai_category_classifier_endpoint',
	'smart_ai_category_classifier_api_key',
	'smart_ai_category_classifier_openai_api_key',
	'smart_ai_category_classifier_openrouter_api_key',
	'smart_ai_category_classifier_anthropic_api_key',
	'smart_ai_category_classifier_gemini_api_key',
	'smart_ai_category_classifier_mistral_api_key',
	'smart_ai_category_classifier_ollama_endpoint',
);

foreach ( $smaraica_options as $smaraica_option ) {
	delete_option( $smaraica_option );
	delete_site_option( $smaraica_option );
}

// Rechercher aussi les délais d’expiration orphelins. Seul le % final est un joker.
$smaraica_value_prefix   = '_transient_smart_ai_category_classifier_';
$smaraica_timeout_prefix = '_transient_timeout_smart_ai_category_classifier_';
$smaraica_provider_error_prefix = '_transient_smart_ai_provider_error_';
$smaraica_provider_error_timeout_prefix = '_transient_timeout_smart_ai_provider_error_';
$smaraica_value_like     = $wpdb->esc_like( $smaraica_value_prefix ) . '%';
$smaraica_timeout_like   = $wpdb->esc_like( $smaraica_timeout_prefix ) . '%';
$smaraica_cursor         = '';

do {
	// L’API des transients ne permet pas d’énumérer les clés par préfixe.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$smaraica_names = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options}
		WHERE option_name > %s
		AND ( option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s )
		ORDER BY option_name ASC
		LIMIT 200",
		$smaraica_cursor,
		$smaraica_value_like,
		$smaraica_timeout_like,
		$wpdb->esc_like( $smaraica_provider_error_prefix ) . '%',
		$wpdb->esc_like( $smaraica_provider_error_timeout_prefix ) . '%'
	)
);

	foreach ( $smaraica_names as $smaraica_name ) {
		$smaraica_cursor = $smaraica_name;

		if ( 0 === strpos( $smaraica_name, $smaraica_value_prefix ) ) {
			$smaraica_key = substr( $smaraica_name, strlen( '_transient_' ) );
		} elseif ( 0 === strpos( $smaraica_name, $smaraica_timeout_prefix ) ) {
			$smaraica_key = substr( $smaraica_name, strlen( '_transient_timeout_' ) );
		} elseif ( 0 === strpos( $smaraica_name, $smaraica_provider_error_prefix ) ||
			0 === strpos( $smaraica_name, $smaraica_provider_error_timeout_prefix ) ) {
			$smaraica_key = substr(
				$smaraica_name,
				strlen( 0 === strpos( $smaraica_name, '_transient_timeout_' ) ? '_transient_timeout_' : '_transient_' )
			);
		} else {
			continue;
		}

		// Supprimer la ligne même si un cache objet a été activé depuis sa création.
		delete_option( $smaraica_name );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_delete( $smaraica_key, 'transient' );
		}
	}
} while ( 200 === count( $smaraica_names ) );

// L’API de métadonnées invalide le cache des articles concernés.
$smaraica_meta_keys = array(
	'_smart_ai_category_classifier_confidence',
	'_smart_ai_category_classifier_provider',
	'_smart_ai_category_classifier_model',
	'_smart_ai_category_classifier_classified_at',
	'_smart_ai_category_classifier_categories',
);

foreach ( $smaraica_meta_keys as $smaraica_meta_key ) {
	delete_post_meta_by_key( $smaraica_meta_key );
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
