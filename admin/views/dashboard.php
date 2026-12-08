<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are local to this admin view.

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.

$has_history = class_exists( 'smart_ai_category_classifier_History' );
$defaults    = array(
	'total'          => 0,
	'success'        => 0,
	'rejected'       => 0,
	'error'          => 0,
	'avg_confidence' => 0,
	'avg_duration'   => 0,
);
$smaraica_stats          = $has_history ? smart_ai_category_classifier_History::get_stats() : array();
$smaraica_stats          = array_merge( $defaults, is_array( $smaraica_stats ) ? $smaraica_stats : array() );
$smaraica_daily_stats    = $has_history ? smart_ai_category_classifier_History::get_daily_status_stats( 30 ) : array();
$smaraica_daily_stats    = is_array( $smaraica_daily_stats ) ? $smaraica_daily_stats : array();
$recent_entries = $has_history ? smart_ai_category_classifier_History::get_all( 1, 5 ) : array();

$provider = get_option( 'smart_ai_category_classifier_provider', 'openai' );
$model    = get_option( 'smart_ai_category_classifier_model', 'gpt-4o-mini' );
$mode     = get_option( 'smart_ai_category_classifier_classification_mode', 'hybrid' );

$status_labels = array(
	'success'  => __( 'Succès', 'smartaicategory-ai-classifier' ),
	'rejected' => __( 'Rejetés', 'smartaicategory-ai-classifier' ),
	'error'    => __( 'Erreurs', 'smartaicategory-ai-classifier' ),
);
$count_labels = array( 'total' => __( 'Classifications', 'smartaicategory-ai-classifier' ) ) + $status_labels;
$chart_labels = array( 'total' => __( 'Total', 'smartaicategory-ai-classifier' ) ) + $status_labels;
$chart_data   = array(
	'days'   => array_values( array_column( $smaraica_daily_stats, 'day' ) ),
	'labels' => $chart_labels,
	'counts' => array(),
);
foreach ( array_keys( $chart_labels ) as $status ) {
	$chart_data['counts'][ $status ] = array_map( 'intval', array_column( $smaraica_daily_stats, $status ) );
}


wp_enqueue_script( 'chartjs' );
wp_add_inline_script(
    'chartjs',
	<<<'JS'
(function () {
    function drawChart() {
        const canvas = document.getElementById('smart_ai_category_classifier-dashboard-chart');
        if (!canvas || !canvas.dataset.chart || typeof window.Chart !== 'function') {
            return;
        }
        const data = JSON.parse(canvas.dataset.chart);
        const colors = {
            total: ['#2271b1', 'rgba(34,113,177,.08)'],
            success: ['#46b450', 'rgba(70,180,80,.15)'],
            rejected: ['#dba617', 'rgba(219,166,23,.15)'],
            error: ['#d63638', 'rgba(214,54,56,.15)']
        };
        const datasets = Object.keys(colors).map(function (key) {
            const total = key === 'total';
            const series = {
                label: data.labels[key],
                data: data.counts[key],
                borderColor: colors[key][0],
                backgroundColor: colors[key][1],
                borderWidth: total ? 4 : 3,
                pointRadius: total ? 4 : 3,
                tension: 0.35,
                fill: total
            };
            if (total) {
                series.pointHoverRadius = 6;
            }
            return series;
        });
        new window.Chart(canvas, {
            type: 'line',
            data: { labels: data.days, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: true, position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', drawChart);
    } else {
        drawChart();
    }
})();
JS
);
?>
<div class="wrap smart-ai-admin smart_ai_category_classifier-wrap">
	<div class="smart_ai_category_classifier-hero">
		<h1><?php esc_html_e( 'Classification IA', 'smartaicategory-ai-classifier' ); ?></h1>
		<p><?php esc_html_e( 'Tableau de bord de supervision du moteur de classification automatique.', 'smartaicategory-ai-classifier' ); ?></p>
	</div>

	<div class="smart_ai_category_classifier-stats">
		<?php foreach ( $count_labels as $status => $label ) : ?>
			<?php
			$card_class = 'total' === $status ? '' : $status;
			if ( 'error' === $status && (int) $smaraica_stats['error'] <= 0 ) {
				$card_class = 'success';
				$label      = __( 'Aucune erreur', 'smartaicategory-ai-classifier' );
			}
			?>
			<div class="smart_ai_category_classifier-stat-card <?php echo esc_attr( $card_class ); ?>">
				<span class="dashicons smart-ai-metric-icon <?php echo esc_attr( 'error' === $status && (int) $smaraica_stats['error'] > 0 ? 'dashicons-dismiss is-error' : ( 'rejected' === $status ? 'dashicons-warning is-warning' : 'dashicons-chart-bar' ) ); ?>" aria-hidden="true"></span>
				<span class="smart_ai_category_classifier-stat-value"><?php echo esc_html( number_format_i18n( (int) $smaraica_stats[ $status ] ) ); ?></span>
				<span class="smart_ai_category_classifier-stat-label"><?php echo esc_html( $label ); ?></span>
			</div>
		<?php endforeach; ?>
		<div class="smart_ai_category_classifier-stat-card">
			<span class="dashicons dashicons-chart-line smart-ai-metric-icon" aria-hidden="true"></span>
			<span class="smart_ai_category_classifier-stat-value"><?php echo esc_html( (string) $smaraica_stats['avg_confidence'] ); ?> %</span>
			<span class="smart_ai_category_classifier-stat-label"><?php esc_html_e( 'Confiance moyenne', 'smartaicategory-ai-classifier' ); ?></span>
		</div>
		<div class="smart_ai_category_classifier-stat-card">
			<span class="dashicons dashicons-clock smart-ai-metric-icon" aria-hidden="true"></span>
			<span class="smart_ai_category_classifier-stat-value"><?php echo esc_html( (string) $smaraica_stats['avg_duration'] ); ?> s</span>
			<span class="smart_ai_category_classifier-stat-label"><?php esc_html_e( 'Durée moyenne', 'smartaicategory-ai-classifier' ); ?></span>
		</div>
	</div>

	<div class="smart_ai_category_classifier-dashboard-layout">
		<div class="smart_ai_category_classifier-main">
			<div class="smart_ai_category_classifier-dashboard-chart">
				<h2><?php esc_html_e( 'Évolution des classifications (30 derniers jours)', 'smartaicategory-ai-classifier' ); ?></h2>
				<canvas id="smart_ai_category_classifier-dashboard-chart" height="110" data-chart="<?php echo esc_attr( (string) wp_json_encode( $chart_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ); ?>"></canvas>
			</div>
		</div>

		<div class="smart_ai_category_classifier-sidebar">
			<div class="smart_ai_category_classifier-dashboard-card">
				<h2><?php esc_html_e( 'État du système', 'smartaicategory-ai-classifier' ); ?></h2>
				<div class="smart_ai_category_classifier-health-list">
					<div class="smart_ai_category_classifier-health-item">
						<span><?php esc_html_e( 'Fournisseur', 'smartaicategory-ai-classifier' ); ?></span>
						<strong><?php echo esc_html( is_string( $provider ) ? $provider : '' ); ?></strong>
					</div>
					<div class="smart_ai_category_classifier-health-item">
						<span><?php esc_html_e( 'Modèle', 'smartaicategory-ai-classifier' ); ?></span>
						<strong><?php echo esc_html( is_string( $model ) ? $model : '' ); ?></strong>
					</div>
					<div class="smart_ai_category_classifier-health-item">
						<span><?php esc_html_e( 'Mode', 'smartaicategory-ai-classifier' ); ?></span>
						<strong><?php echo esc_html( is_string( $mode ) ? ucfirst( $mode ) : '' ); ?></strong>
					</div>
					<div class="smart_ai_category_classifier-health-item">
						<span><?php esc_html_e( 'Historique', 'smartaicategory-ai-classifier' ); ?></span>
						<strong><?php echo $has_history ? esc_html__( 'Actif', 'smartaicategory-ai-classifier' ) : esc_html__( 'Indisponible', 'smartaicategory-ai-classifier' ); ?></strong>
					</div>
				</div>
			</div>

			<div class="smart_ai_category_classifier-dashboard-card">
				<h2><?php esc_html_e( 'Répartition', 'smartaicategory-ai-classifier' ); ?></h2>
				<div class="smart_ai_category_classifier-health-list">
					<?php foreach ( $status_labels as $status => $label ) : ?>
						<div class="smart_ai_category_classifier-health-item">
							<span><?php echo esc_html( $label ); ?></span>
							<strong><?php echo esc_html( number_format_i18n( (int) $smaraica_stats[ $status ] ) ); ?></strong>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="smart_ai_category_classifier-card">
				<h2><?php esc_html_e( 'Dernières classifications', 'smartaicategory-ai-classifier' ); ?></h2>
				<?php if ( ! empty( $recent_entries ) && is_array( $recent_entries ) ) : ?>
					<div class="smart_ai_category_classifier-recent">
						<?php foreach ( $recent_entries as $entry ) : ?>
							<?php
							$confidence       = (int) ( $entry['confidence'] ?? 0 );
							$confidence_class = $confidence >= 90 ? 'high' : ( $confidence < 70 ? 'low' : 'medium' );
							$entry_post_id    = (int) ( $entry['post_id'] ?? 0 );
							$entry_post       = $entry_post_id > 0 ? get_post( $entry_post_id ) : null;
							$edit_url         = $entry_post ? get_edit_post_link( $entry_post->ID, 'raw' ) : null;
							$categories       = isset( $entry['categories'] ) && is_string( $entry['categories'] ) ? json_decode( $entry['categories'], true ) : array();
							$category_names   = array_filter( (array) $categories, 'is_scalar' );
							?>
							<div class="smart_ai_category_classifier-recent-item">
								<div class="smart_ai_category_classifier-recent-title">
									✅
									<?php if ( $edit_url ) : ?>
										<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $entry_post->post_title ); ?></a>
									<?php elseif ( $entry_post && current_user_can( 'read_post', $entry_post->ID ) ) : ?>
										<?php echo esc_html( $entry_post->post_title ); ?>
									<?php endif; ?>
								</div>
								<div class="smart_ai_category_classifier-recent-categories"><?php echo esc_html( implode( ' • ', $category_names ) ); ?></div>
								<small><span class="sacc-confidence <?php echo esc_attr( $confidence_class ); ?>"><?php echo esc_html( (string) $confidence ); ?>%</span> • <?php echo esc_html( (string) ( $entry['duration'] ?? '' ) ); ?> s</small>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

</div>
