<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Accès refusé.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
}

$providers = array(
	'all'        => __( 'Tous', 'smartaicategory-ai-classifier' ),
	'openai'     => 'OpenAI',
	'openrouter' => 'OpenRouter',
	'anthropic'  => 'Anthropic',
	'gemini'     => 'Gemini',
	'mistral'    => 'Mistral',
	'ollama'     => 'Ollama',
);

$provider = 'all';
if ( isset( $_GET['provider'] ) ) {
	$provider = is_string( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
	if ( ! isset( $providers[ $provider ] ) ) {
		wp_die( esc_html__( 'Fournisseur inconnu.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 400 ) );
	}
}

$log_page = isset( $_GET['paged'] ) && is_string( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
$per_page = 200;
$page_slug = 'smart_ai_category_classifier-logs';
$view_url = add_query_arg( array( 'page' => $page_slug, 'provider' => $provider ), admin_url( 'admin.php' ) );
$clear_action = 'smart_ai_category_classifier_clear_logs_' . $provider;
$export_action = 'smart_ai_category_classifier_export_' . $provider . '_';
$export = '';
if ( isset( $_GET['download'] ) && '1' === $_GET['download'] ) {
	$export = 'txt';
} elseif ( isset( $_GET['download_zip'] ) && '1' === $_GET['download_zip'] ) {
	$export = 'zip';
}
$clear = isset( $_POST['smart_ai_category_classifier_clear_logs'] );
if ( '' !== $export ) {
	$nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, $export_action . $export ) ) {
		wp_die( esc_html__( 'Lien de téléchargement invalide ou expiré.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
	}
} elseif ( $clear ) {
	$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, $clear_action ) ) {
		wp_die( esc_html__( 'Demande de suppression invalide ou expirée.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
	}
}

$uploads = wp_upload_dir( null, false );
if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
	wp_die( esc_html__( 'Répertoire des téléversements indisponible.', 'smartaicategory-ai-classifier' ) );
}
// Keep the subdirectory used by the existing log writer. Never create it from the viewer.
$plugin_log_root = trailingslashit( $uploads['basedir'] ) . 'smart_ai_category_classifier';
$log_dir = $plugin_log_root . '/logs';
$files = array();
if ( is_link( $plugin_log_root ) || is_link( $log_dir ) ) {
	wp_die( esc_html__( 'Répertoire de journaux non autorisé.', 'smartaicategory-ai-classifier' ) );
}
if ( is_dir( $log_dir ) ) {
	if ( ! is_readable( $log_dir ) ) {
		wp_die( esc_html__( 'Répertoire de journaux illisible.', 'smartaicategory-ai-classifier' ) );
	}
	$names = 'all' === $provider ? scandir( $log_dir ) : array( $provider . '.log' );
	if ( false === $names ) {
		wp_die( esc_html__( 'Impossible de lister les journaux.', 'smartaicategory-ai-classifier' ) );
	}
	foreach ( $names as $name ) {
		if ( '.' === $name[0] || '.log' !== substr( $name, -4 ) || false !== strpos( $name, '\\' ) || preg_match( '/[[:cntrl:]]/', $name ) ) {
			continue;
		}
		$file = $log_dir . '/' . $name;
		if ( ! is_link( $file ) && is_file( $file ) ) {
			$files[ $name ] = $file;
		}
	}
}

if ( '' !== $export ) {
	if ( headers_sent() ) {
		wp_die( esc_html__( 'Le téléchargement ne peut pas commencer après un affichage HTML.', 'smartaicategory-ai-classifier' ) );
	}
	if ( ! $files && ( 'all' !== $provider || 'zip' === $export ) ) {
		wp_die( esc_html__( 'Aucun fichier journal à télécharger.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 404 ) );
	}
	foreach ( $files as $file ) {
		if ( ! is_readable( $file ) ) {
			wp_die( esc_html__( 'Impossible de lire un fichier journal.', 'smartaicategory-ai-classifier' ) );
		}
	}
	nocache_headers();
	send_nosniff_header();
	if ( 'txt' === $export ) {
		$filename = 'all' === $provider ? 'smart_ai_category_classifier-all-logs.txt' : $provider . '.log';
		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		foreach ( $files as $name => $file ) {
			if ( 'all' === $provider ) {
				// Plain-text attachment, not HTML.
				printf( "\n=================================================\n%s\n=================================================\n\n", strtoupper( $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Stream the attachment without altering its contents.
			if ( 'all' === $provider ) {
				echo "\n\n";
			}
		}
		exit;
	}

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( esc_html__( 'ZipArchive non disponible.', 'smartaicategory-ai-classifier' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$zip_file = wp_tempnam( 'smart_ai_category_classifier-logs' );
	if ( ! $zip_file ) {
		wp_die( esc_html__( 'Impossible de créer le fichier temporaire.', 'smartaicategory-ai-classifier' ) );
	}
	$zip = new ZipArchive();
	$ok = true === $zip->open( $zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	if ( $ok ) {
		foreach ( $files as $name => $file ) {
			if ( ! $zip->addFile( $file, $name ) ) {
				$ok = false;
				break;
			}
		}
		$ok = $zip->close() && $ok;
	}
	if ( ! $ok ) {
		wp_delete_file( $zip_file );
		wp_die( esc_html__( 'Impossible de créer le ZIP.', 'smartaicategory-ai-classifier' ) );
	}
	// Also clean up if the client disconnects during the transfer.
	register_shutdown_function( 'wp_delete_file', $zip_file );
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="smart_ai_category_classifier-logs-' . wp_date( 'Y-m-d-His' ) . '.zip"' );
	readfile( $zip_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Binary ZIP attachment.
	exit;
}

if ( $clear ) {
	global $wp_filesystem;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( ! WP_Filesystem() ) {
		wp_die( esc_html__( 'Impossible d’accéder au système de fichiers WordPress.', 'smartaicategory-ai-classifier' ) );
	}
	foreach ( $files as $file ) {
		if ( ! $wp_filesystem->put_contents( $file, '', FS_CHMOD_FILE ) ) {
			wp_die( esc_html__( 'Impossible de vider un fichier journal.', 'smartaicategory-ai-classifier' ) );
		}
	}
	if ( ! headers_sent() ) {
		wp_safe_redirect( $view_url );
		exit;
	}
}

$ignored_patterns = array( 'Loco.debug', '_load_textdomain_just_in_time', 'premature text domain', 'domain `hueman`', 'domain `csf`', 'domain "hueman"', 'domain "csf"' );
$lines = array();
foreach ( $files as $name => $file ) {
	if ( 'all' === $provider ) {
		$lines[] = '=================================================';
		$lines[] = strtoupper( $name );
		$lines[] = '=================================================';
	}
	$entries = is_readable( $file ) ? file( $file, FILE_IGNORE_NEW_LINES ) : false;
	if ( false === $entries ) {
		wp_die( esc_html__( 'Impossible de lire un fichier journal.', 'smartaicategory-ai-classifier' ) );
	}
	foreach ( $entries as $line ) {
		foreach ( $ignored_patterns as $pattern ) {
			if ( false !== stripos( $line, $pattern ) ) {
				continue 2;
			}
		}
		$lines[] = $line;
	}
	if ( 'all' === $provider ) {
		$lines[] = '';
	}
}
$total_lines = count( $lines );
$total_pages = max( 1, (int) ceil( $total_lines / $per_page ) );
$log_page = min( $log_page, $total_pages );
$content = implode( PHP_EOL, array_slice( array_reverse( $lines ), ( $log_page - 1 ) * $per_page, $per_page ) );
// admin.php skips its HTML header for these requests; downloads must start with file bytes.
$action_url = add_query_arg( 'noheader', '1', $view_url );
$txt_url = add_query_arg( array( 'download' => '1', '_wpnonce' => wp_create_nonce( $export_action . 'txt' ) ), $action_url );
$zip_url = add_query_arg( array( 'download_zip' => '1', '_wpnonce' => wp_create_nonce( $export_action . 'zip' ) ), $action_url );
$refresh_url = add_query_arg( 'paged', $log_page, $view_url );
?>
<div class="wrap smart_ai_category_classifier-wrap">
	<div class="smart_ai_category_classifier-hero">
		<h1><?php esc_html_e( 'Logs IA', 'smartaicategory-ai-classifier' ); ?></h1>
		<p><?php esc_html_e( 'Surveillance et diagnostic des fournisseurs IA.', 'smartaicategory-ai-classifier' ); ?></p>
	</div>
	<div class="smart_ai_category_classifier-card">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( $page_slug ); ?>">
			<label for="smaraica-log-provider"><?php esc_html_e( 'Fournisseur', 'smartaicategory-ai-classifier' ); ?></label>
			<select id="smaraica-log-provider" name="provider">
				<?php foreach ( $providers as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $provider, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Filtrer', 'smartaicategory-ai-classifier' ); ?></button>
			<a href="<?php echo esc_url( $txt_url ); ?>" class="button"><?php esc_html_e( 'Télécharger TXT', 'smartaicategory-ai-classifier' ); ?></a>
			<a href="<?php echo esc_url( $zip_url ); ?>" class="button button-secondary"><?php esc_html_e( 'Télécharger ZIP', 'smartaicategory-ai-classifier' ); ?></a>
			<a href="<?php echo esc_url( $refresh_url ); ?>" class="button"><?php esc_html_e( 'Actualiser', 'smartaicategory-ai-classifier' ); ?></a>
		</form>
		<details>
			<summary><?php esc_html_e( 'Vider les logs', 'smartaicategory-ai-classifier' ); ?></summary>
			<form method="post" action="<?php echo esc_url( $action_url ); ?>">
				<?php wp_nonce_field( $clear_action ); ?>
				<p><?php esc_html_e( 'Vider les logs du fournisseur sélectionné ?', 'smartaicategory-ai-classifier' ); ?></p>
				<button type="submit" name="smart_ai_category_classifier_clear_logs" value="1" class="button button-secondary"><?php esc_html_e( 'Confirmer', 'smartaicategory-ai-classifier' ); ?></button>
			</form>
		</details>
		<div class="notice notice-info"><p>
			<strong><?php echo esc_html( number_format_i18n( $total_lines ) ); ?></strong> <?php esc_html_e( 'lignes', 'smartaicategory-ai-classifier' ); ?> |
			<?php esc_html_e( 'Page', 'smartaicategory-ai-classifier' ); ?> <strong><?php echo esc_html( (string) $log_page ); ?></strong> / <strong><?php echo esc_html( (string) $total_pages ); ?></strong>
		</p></div>
		<pre class="smart_ai_category_classifier-log-viewer"><?php echo esc_html( $content ); ?></pre>
		<div class="smart_ai_category_classifier-pagination">
			<?php if ( $log_page > 1 ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $log_page - 1, $view_url ) ); ?>"><?php esc_html_e( '← Précédent', 'smartaicategory-ai-classifier' ); ?></a>
			<?php endif; ?>
			<span><?php esc_html_e( 'Page', 'smartaicategory-ai-classifier' ); ?> <?php echo esc_html( (string) $log_page ); ?> / <?php echo esc_html( (string) $total_pages ); ?></span>
			<?php if ( $log_page < $total_pages ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $log_page + 1, $view_url ) ); ?>"><?php esc_html_e( 'Suivant →', 'smartaicategory-ai-classifier' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</div>
