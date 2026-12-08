<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Diagnostic et maintenance.
 */
final class smart_ai_category_classifier_Admin_Diagnostics {
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'handle_actions' ) );
	}

	/**
	 * Traitement des actions réservées aux administrateurs.
	 */
	public static function handle_actions(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_GET['smart_ai_category_classifier_export'] ) ) {
			check_admin_referer( 'smart_ai_category_classifier_export' );
			$json = smart_ai_category_classifier_Config::export();

			if ( ! is_string( $json ) || null === json_decode( $json ) && JSON_ERROR_NONE !== json_last_error() ) {
				wp_die( esc_html__( 'Impossible d’exporter la configuration au format JSON.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 500 ) );
			}

			nocache_headers();
			header( 'Content-Type: application/json; charset=UTF-8' );
			header( 'Content-Disposition: attachment; filename="smart_ai_category_classifier-config.json"' );
			header( 'X-Content-Type-Options: nosniff' );
			// Fichier JSON validé, non HTML : un échappement HTML altérerait les données exportées.
			echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		if ( ! isset( $_POST['smart_ai_category_classifier_reset'] ) && ! isset( $_POST['smart_ai_category_classifier_import'] ) && ! isset( $_POST['smart_ai_category_classifier_clear_cache'] ) ) {
			return;
		}

		check_admin_referer( 'smart_ai_category_classifier_diagnostics' );

		if ( isset( $_POST['smart_ai_category_classifier_reset'] ) ) {
			smart_ai_category_classifier_Config::reset();
			add_settings_error( 'smart_ai_category_classifier_diagnostics', 'reset', __( 'Configuration réinitialisée.', 'smartaicategory-ai-classifier' ), 'success' );
			return;
		}

		if ( isset( $_POST['smart_ai_category_classifier_import'] ) ) {
			$imported = false;
			if ( isset( $_POST['smart_ai_category_classifier_import_json'] ) && is_string( $_POST['smart_ai_category_classifier_import_json'] ) ) {
				$json = sanitize_textarea_field( wp_unslash( $_POST['smart_ai_category_classifier_import_json'] ) );
				if ( strlen( $json ) > 1048576 ) {
					add_settings_error( 'smart_ai_category_classifier_diagnostics', 'import_error', __( 'Import trop volumineux.', 'smartaicategory-ai-classifier' ), 'error' );
					return;
				}
				json_decode( $json );
				if ( JSON_ERROR_NONE === json_last_error() ) {
					$imported = smart_ai_category_classifier_Config::import( $json );
				}
			}

			if ( $imported ) {
				add_settings_error( 'smart_ai_category_classifier_diagnostics', 'import_success', __( 'Configuration importée.', 'smartaicategory-ai-classifier' ), 'success' );
			} else {
				add_settings_error( 'smart_ai_category_classifier_diagnostics', 'import_error', __( 'Import invalide.', 'smartaicategory-ai-classifier' ), 'error' );
			}
			return;
		}

		global $wpdb;
		$prefix = 'smart_ai_category_classifier_';
		// Les préfixes sont littéraux : seul le dernier caractère % est un joker.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$option_names = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_' . $prefix ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
	)
);
		$cleared = '' === $wpdb->last_error;
		foreach ( $option_names as $option_name ) {
			// Passer par l’API pour invalider également le cache des options du site.
			if ( ! delete_option( $option_name ) && '' !== $wpdb->last_error ) {
				$cleared = false;
			}
		}

		if ( $cleared ) {
			add_settings_error( 'smart_ai_category_classifier_diagnostics', 'cache_cleared', __( 'Cache vidé.', 'smartaicategory-ai-classifier' ), 'success' );
		} else {
			add_settings_error( 'smart_ai_category_classifier_diagnostics', 'cache_error', __( 'Impossible de vider entièrement le cache.', 'smartaicategory-ai-classifier' ), 'error' );
		}
	}

	/**
	 * Affichage.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Accès refusé.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
		}

		$statistics = array(
			__( 'Catégories WordPress', 'smartaicategory-ai-classifier' ) => count( smart_ai_category_classifier_Config::get_all_categories() ),
			__( 'Pondérations', 'smartaicategory-ai-classifier' )         => count( smart_ai_category_classifier_Config::get_weights() ),
			__( 'Groupes', 'smartaicategory-ai-classifier' )              => count( smart_ai_category_classifier_Config::get_groups() ),
			__( 'Règles automatiques', 'smartaicategory-ai-classifier' )  => count( smart_ai_category_classifier_Config::get_rules() ),
			__( 'Articles classés', 'smartaicategory-ai-classifier' )     => self::get_classified_posts_count(),
		);

		$export_url = add_query_arg(
			array(
				'page'                                => 'smart_ai_category_classifier-diagnostics',
				'smart_ai_category_classifier_export' => 1,
				'_wpnonce'                            => wp_create_nonce( 'smart_ai_category_classifier_export' ),
			),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Diagnostic', 'smartaicategory-ai-classifier' ); ?></h1>
			<?php settings_errors( 'smart_ai_category_classifier_diagnostics' ); ?>
			<h2><?php esc_html_e( 'Statistiques', 'smartaicategory-ai-classifier' ); ?></h2>
			<table class="widefat striped">
				<tbody>
				<?php foreach ( $statistics as $label => $value ) : ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( number_format_i18n( $value ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<hr>
			<h2><?php esc_html_e( 'Export', 'smartaicategory-ai-classifier' ); ?></h2>
			<p><a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Exporter la configuration', 'smartaicategory-ai-classifier' ); ?></a></p>
			<hr>
			<h2><?php esc_html_e( 'Import', 'smartaicategory-ai-classifier' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'smart_ai_category_classifier_diagnostics' ); ?>
				<label class="screen-reader-text" for="smart_ai_category_classifier-import-json"><?php esc_html_e( 'Configuration JSON à importer', 'smartaicategory-ai-classifier' ); ?></label>
				<textarea id="smart_ai_category_classifier-import-json" name="smart_ai_category_classifier_import_json" rows="14" class="widefat"></textarea>
				<p>
					<label class="screen-reader-text" for="smart_ai_category_classifier-import-file"><?php esc_html_e( 'Fichier de configuration', 'smartaicategory-ai-classifier' ); ?></label>
					<input type="file" id="smart_ai_category_classifier-import-file">
				</p>
				<p><button type="submit" name="smart_ai_category_classifier_import" class="button button-primary"><?php esc_html_e( 'Importer', 'smartaicategory-ai-classifier' ); ?></button></p>
			</form>
			<hr>
			<h2><?php esc_html_e( 'Maintenance', 'smartaicategory-ai-classifier' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'smart_ai_category_classifier_diagnostics' ); ?>
				<p><button type="submit" name="smart_ai_category_classifier_clear_cache" class="button smart_ai_category_classifier-confirm" data-confirm="<?php esc_attr_e( 'Vider le cache ?', 'smartaicategory-ai-classifier' ); ?>"><?php esc_html_e( 'Vider le cache', 'smartaicategory-ai-classifier' ); ?></button></p>
				<p><button type="submit" name="smart_ai_category_classifier_reset" class="button button-secondary smart_ai_category_classifier-confirm" data-confirm="<?php esc_attr_e( 'Réinitialiser toute la configuration ?', 'smartaicategory-ai-classifier' ); ?>"><?php esc_html_e( 'Réinitialiser', 'smartaicategory-ai-classifier' ); ?></button></p>
			</form>
			<hr>
			<h2><?php esc_html_e( 'Système', 'smartaicategory-ai-classifier' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr><th scope="row"><?php esc_html_e( 'Plugin', 'smartaicategory-ai-classifier' ); ?></th><td><?php echo esc_html( smart_ai_category_classifier_VERSION ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'PHP', 'smartaicategory-ai-classifier' ); ?></th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'WordPress', 'smartaicategory-ai-classifier' ); ?></th><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Nombre d’articles classés.
	 */
	private static function get_classified_posts_count(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
return (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s",
		'_smart_ai_category_classifier_confidence'
	)
);
	}
}
