<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are local to this admin view.

// Read-only filters. Submitting this GET form does not change history records.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only GET filters validated below.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.
$history_page = isset( $_GET['paged'] ) && is_string( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
$per_page     = isset( $_GET['per_page'] ) && is_string( $_GET['per_page'] ) ? absint( wp_unslash( $_GET['per_page'] ) ) : 25;
if ( ! in_array( $per_page, array( 25, 50, 100 ), true ) ) {
	$per_page = 25;
}
$status_filter = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
if ( ! in_array( $status_filter, array( 'success', 'rejected', 'error' ), true ) ) {
	$status_filter = '';
}
$search = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

$total            = smart_ai_category_classifier_History::count( $status_filter, $search );
$total_pages      = (int) ceil( $total / $per_page );
$history_page     = min( $history_page, max( 1, $total_pages ) );
$rows             = smart_ai_category_classifier_History::get_all( $history_page, $per_page, $status_filter, $search );
$smaraica_stats   = smart_ai_category_classifier_History::get_stats();
$estimated_cost   = number_format_i18n( $smaraica_stats['total'] * 0.00025, 4 );
$smaraica_daily_stats = smart_ai_category_classifier_History::get_daily_status_stats( 30 );
$provider_stats   = smart_ai_category_classifier_History::get_provider_stats();
$provider_quality = smart_ai_category_classifier_History::get_provider_quality();

$success_label  = __( 'Succès', 'smartaicategory-ai-classifier' );
$rejected_label = __( 'Rejetés', 'smartaicategory-ai-classifier' );
$errors_label   = __( 'Erreurs', 'smartaicategory-ai-classifier' );
$series         = array(
	'total'    => array( __( 'Total', 'smartaicategory-ai-classifier' ), '#2271b1' ),
	'success'  => array( $success_label, '#46b450' ),
	'rejected' => array( $rejected_label, '#dba617' ),
	'error'    => array( $errors_label, '#d63638' ),
);
$datasets = array();
foreach ( $series as $key => $definition ) {
	$dataset = array(
		'label'       => $definition[0],
		'data'        => array_map( 'intval', array_column( $smaraica_daily_stats, $key ) ),
		'borderColor' => $definition[1],
		'borderWidth' => 'total' === $key ? 4 : 3,
		'tension'     => 0.35,
		'fill'        => 'total' === $key,
	);
	if ( 'total' === $key ) {
		$dataset['backgroundColor'] = 'rgba(34,113,177,.08)';
	}
	$datasets[] = $dataset;
}
$chart_data = array(
	'activity'  => array( 'labels' => array_column( $smaraica_daily_stats, 'day' ), 'datasets' => $datasets ),
	'providers' => array(
		'labels'   => array_column( $provider_stats, 'provider' ),
		'datasets' => array(
			array(
				'data'            => array_map( 'intval', array_column( $provider_stats, 'total' ) ),
				'backgroundColor' => array( '#2271b1', '#46b450', '#dba617', '#d63638', '#8c8f94' ),
			),
		),
	),
);
$chart_json = wp_json_encode( $chart_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
if ( false !== $chart_json ) {

	wp_enqueue_script( 'chartjs' );
	wp_add_inline_script(
    'chartjs',
		'document.addEventListener("DOMContentLoaded", function () {
			if (typeof window.Chart === "undefined") { return; }
			const data = ' . $chart_json . ';
			function render(id, type, series) {
				const canvas = document.getElementById(id);
				if (canvas) {
					new window.Chart(canvas, { type: type, data: series, options: {
						responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "top" } }
					} });
				}
			}
			render("smart_ai_category_classifier-history-chart", "line", data.activity);
			render("smart_ai_category_classifier-provider-chart", "doughnut", data.providers);
		});'
	);
}

$history_url = add_query_arg( 'page', 'smart_ai_category_classifier-history', admin_url( 'admin.php' ) );
$base_url    = add_query_arg( array( 'per_page' => $per_page, 'status' => $status_filter, 's' => rawurlencode( $search ) ), $history_url );
$columns     = array(
	'date'       => __( 'Date', 'smartaicategory-ai-classifier' ),
	'post'       => __( 'Article', 'smartaicategory-ai-classifier' ),
	'provider'   => __( 'Fournisseur', 'smartaicategory-ai-classifier' ),
	'model'      => __( 'Modèle', 'smartaicategory-ai-classifier' ),
	'confidence' => __( 'Confiance', 'smartaicategory-ai-classifier' ),
	'duration'   => __( 'Durée', 'smartaicategory-ai-classifier' ),
	'status'     => __( 'Statut', 'smartaicategory-ai-classifier' ),
	'categories' => __( 'Catégories', 'smartaicategory-ai-classifier' ),
);
$avg_confidence_label = __( 'Confiance moyenne', 'smartaicategory-ai-classifier' );
$avg_duration_label   = __( 'Durée moyenne', 'smartaicategory-ai-classifier' );
$cards = array(
	array( 'cost', $estimated_cost . ' €', __( 'Coût estimé OpenAI', 'smartaicategory-ai-classifier' ) ),
	array( '', number_format_i18n( $smaraica_stats['total'] ), __( 'Classifications', 'smartaicategory-ai-classifier' ) ),
	array( 'success', number_format_i18n( $smaraica_stats['success'] ), $success_label ),
	array( 'rejected', number_format_i18n( $smaraica_stats['rejected'] ), $rejected_label ),
	array( (int) $smaraica_stats['error'] > 0 ? 'error' : 'success', number_format_i18n( $smaraica_stats['error'] ), (int) $smaraica_stats['error'] > 0 ? $errors_label : __( 'Aucune erreur', 'smartaicategory-ai-classifier' ) ),
	array( '', number_format_i18n( $smaraica_stats['avg_confidence'] ), $avg_confidence_label ),
	array( '', number_format_i18n( $smaraica_stats['avg_duration'] ) . 's', $avg_duration_label ),
);
$status_styles = array(
	'success'  => array( '#46b450', $success_label ),
	'rejected' => array( '#dba617', __( 'Rejeté', 'smartaicategory-ai-classifier' ) ),
	'error'    => array( '#d63638', __( 'Erreur', 'smartaicategory-ai-classifier' ) ),
);
?>
<div class="wrap smart-ai-admin smart_ai_category_classifier-wrap">
	<h1><?php esc_html_e( 'Historique des classifications', 'smartaicategory-ai-classifier' ); ?></h1>
	<div class="smart_ai_category_classifier-stats">
		<?php foreach ( $cards as $card ) : ?>
			<div class="smart_ai_category_classifier-stat-card <?php echo esc_attr( $card[0] ); ?>">
				<span class="dashicons smart-ai-metric-icon <?php echo esc_attr( $card[3] ); ?>" aria-hidden="true"></span>
				<span class="smart_ai_category_classifier-stat-value"><?php echo esc_html( $card[1] ); ?></span>
				<span class="smart_ai_category_classifier-stat-label"><?php echo esc_html( $card[2] ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="smart_ai_category_classifier-history-charts">
		<div class="smart_ai_category_classifier-card">
			<h2><?php esc_html_e( 'Activité des 30 derniers jours', 'smartaicategory-ai-classifier' ); ?></h2>
			<canvas id="smart_ai_category_classifier-history-chart"></canvas>
		</div>
		<div class="smart_ai_category_classifier-card">
			<h2><?php esc_html_e( 'Répartition par fournisseur', 'smartaicategory-ai-classifier' ); ?></h2>
			<canvas id="smart_ai_category_classifier-provider-chart"></canvas>
		</div>
	</div>
	<div class="smart_ai_category_classifier-performance-card">
		<h2><?php esc_html_e( 'Performance des fournisseurs IA', 'smartaicategory-ai-classifier' ); ?></h2>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php echo esc_html( $columns['provider'] ); ?></th>
				<th scope="col"><?php esc_html_e( 'Volume', 'smartaicategory-ai-classifier' ); ?></th>
				<th scope="col"><?php echo esc_html( $avg_confidence_label ); ?></th>
				<th scope="col"><?php echo esc_html( $avg_duration_label ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $provider_quality as $row ) : ?>
				<tr>
					<td><strong><?php echo esc_html( ucfirst( (string) $row['provider'] ) ); ?></strong></td>
					<td><?php echo esc_html( number_format_i18n( $row['total'] ) ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $row['avg_confidence'] ) ); ?>%</td>
					<td><?php echo esc_html( number_format_i18n( $row['avg_duration'] ) ); ?>s</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="smart_ai_category_classifier-history-filters">
		<input type="hidden" name="page" value="smart_ai_category_classifier-history">
		<div class="smart_ai_category_classifier-filters-bar">
			<div class="smart_ai_category_classifier-filter">
				<label for="smaraica-history-per-page"><?php esc_html_e( 'Lignes', 'smartaicategory-ai-classifier' ); ?></label>
				<select name="per_page" id="smaraica-history-per-page">
					<?php foreach ( array( 25, 50, 100 ) as $size ) : ?>
						<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $per_page, $size ); ?>><?php echo esc_html( $size ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="smart_ai_category_classifier-filter">
				<label for="smaraica-history-status"><?php echo esc_html( $columns['status'] ); ?></label>
				<select name="status" id="smaraica-history-status">
					<option value=""><?php esc_html_e( 'Tous', 'smartaicategory-ai-classifier' ); ?></option>
					<option value="success" <?php selected( $status_filter, 'success' ); ?>><?php echo esc_html( $success_label ); ?></option>
					<option value="rejected" <?php selected( $status_filter, 'rejected' ); ?>><?php echo esc_html( $rejected_label ); ?></option>
					<option value="error" <?php selected( $status_filter, 'error' ); ?>><?php esc_html_e( 'Erreurs techniques', 'smartaicategory-ai-classifier' ); ?></option>
				</select>
			</div>
			<div class="smart_ai_category_classifier-filter smart_ai_category_classifier-filter-search">
				<label for="smaraica-history-search"><?php esc_html_e( 'Recherche', 'smartaicategory-ai-classifier' ); ?></label>
				<input type="search" name="s" id="smaraica-history-search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( "Titre d'article...", 'smartaicategory-ai-classifier' ); ?>">
			</div>
			<div class="smart_ai_category_classifier-filter-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filtrer', 'smartaicategory-ai-classifier' ); ?></button>
				<button type="button" class="button button-secondary" id="smart_ai_category_classifier-purge-errors"><?php esc_html_e( 'Purger les anciennes erreurs', 'smartaicategory-ai-classifier' ); ?></button>
				<a href="<?php echo esc_url( $history_url ); ?>" class="button"><?php esc_html_e( 'Réinitialiser', 'smartaicategory-ai-classifier' ); ?></a>
			</div>
		</div>
	</form>
	<?php if ( empty( $rows ) ) : ?>
		<div class="notice notice-info"><p><?php esc_html_e( 'Aucun historique disponible.', 'smartaicategory-ai-classifier' ); ?></p></div>
	<?php else : ?>
		<div class="smart_ai_category_classifier-table-wrapper">
			<table class="widefat striped smart_ai_category_classifier-history-table">
				<thead><tr>
					<?php foreach ( $columns as $label ) : ?>
						<th scope="col"><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$post_id      = (int) $row['post_id'];
					$history_post = $post_id > 0 ? get_post( $post_id ) : null;
					$edit_link    = $history_post ? get_edit_post_link( $post_id, 'raw' ) : null;
					$status       = (string) $row['status'];
					$status_style = $status_styles[ $status ] ?? array( '#646970', ucfirst( $status ) );
					$confidence   = (int) $row['confidence'];
					$categories   = json_decode( (string) $row['categories'], true );
					?>
					<tr>
						<td data-label="<?php echo esc_attr( $columns['date'] ); ?>"><?php echo esc_html( $row['created_at'] ); ?></td>
						<td data-label="<?php echo esc_attr( $columns['post'] ); ?>">
							<?php if ( $edit_link ) : ?>
								<a href="<?php echo esc_url( $edit_link ); ?>"><?php echo esc_html( $history_post->post_title ); ?></a>
							<?php elseif ( $history_post ) : ?>
								<?php echo esc_html( $history_post->post_title ); ?>
							<?php endif; ?>
						</td>
						<td data-label="<?php echo esc_attr( $columns['provider'] ); ?>"><?php echo esc_html( $row['provider'] ); ?></td>
						<td data-label="<?php echo esc_attr( $columns['model'] ); ?>"><?php echo esc_html( $row['model'] ); ?></td>
						<td data-label="<?php echo esc_attr( $columns['confidence'] ); ?>">
							<strong><?php echo (int) $confidence; ?>%</strong>
							<div class="smart_ai_category_classifier-confidence-bar"><span style="width:<?php echo (int) min( 100, max( 0, $confidence ) ); ?>%"></span></div>
						</td>
						<td data-label="<?php echo esc_attr( $columns['duration'] ); ?>"><?php echo esc_html( $row['duration'] ); ?>s</td>
						<td data-label="<?php echo esc_attr( $columns['status'] ); ?>">
							<span style="background:<?php echo esc_attr( $status_style[0] ); ?>;color:#fff;padding:4px 8px;border-radius:4px"><?php echo esc_html( $status_style[1] ); ?></span>
						</td>
						<td data-label="<?php echo esc_attr( $columns['categories'] ); ?>">
							<?php
							$first_category = true;
							foreach ( (array) $categories as $category_name ) {
								if ( ! is_string( $category_name ) ) {
									continue;
								}
								if ( ! $first_category ) {
									echo ', ';
								}
								$first_category = false;
								$term = get_term_by( 'name', trim( $category_name ), 'category' );
								if ( $term instanceof WP_Term ) {
									$url = add_query_arg( 'category_name', $term->slug, admin_url( 'edit.php' ) );
									printf( '<a href="%s" class="smart-ai-category-link">%s (%d)</a>', esc_url( $url ), esc_html( $category_name ), (int) $term->count );
								} else {
									echo esc_html( $category_name );
								}
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<?php if ( $total_pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<?php if ( $history_page > 1 ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $history_page - 1, $base_url ) ); ?>"><?php esc_html_e( '← Précédent', 'smartaicategory-ai-classifier' ); ?></a>
			<?php endif; ?>
			<span style="margin:0 15px;font-weight:600"><?php
				/* translators: 1: current page number, 2: total number of pages. */
				printf( esc_html__( 'Page %1$d / %2$d', 'smartaicategory-ai-classifier' ), (int) $history_page, (int) $total_pages );
			?></span>
			<?php if ( $history_page < $total_pages ) : ?>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $history_page + 1, $base_url ) ); ?>"><?php esc_html_e( 'Suivant →', 'smartaicategory-ai-classifier' ); ?></a>
			<?php endif; ?>
		</div></div>
	<?php endif; ?>
</div>
