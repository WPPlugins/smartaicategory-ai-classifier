<?php
declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are scoped to this view.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap smart_ai_category_classifier-wrap">
	<div class="smart_ai_category_classifier-hero">
		<h1><?php esc_html_e( 'Reclassification en masse', 'smartaicategory-ai-classifier' ); ?></h1>
		<p><?php esc_html_e( 'Relance la classification IA sur une sélection d’articles.', 'smartaicategory-ai-classifier' ); ?></p>
	</div>

	<div class="smart_ai_category_classifier-card smart_ai_category_classifier-bulk-form">
		<h2><?php esc_html_e( 'Paramètres', 'smartaicategory-ai-classifier' ); ?></h2>

		<div class="smart_ai_category_classifier-form-group">
			<label for="smart_ai_category_classifier-bulk-limit"><?php esc_html_e( 'Nombre d’articles', 'smartaicategory-ai-classifier' ); ?></label>
			<select id="smart_ai_category_classifier-bulk-limit">
				<option value="10" selected>10</option>
				<option value="25">25</option>
				<option value="50">50</option>
				<option value="100">100</option>
				<option value="250">250</option>
				<option value="500">500</option>
			</select>
		</div>

		<div class="smart_ai_category_classifier-form-group" role="group" aria-labelledby="smart_ai_category_classifier-bulk-target-label">
			<span id="smart_ai_category_classifier-bulk-target-label"><?php esc_html_e( 'Cible', 'smartaicategory-ai-classifier' ); ?></span>
			<label>
				<input type="radio" name="smart_ai_category_classifier_bulk_mode" value="all" checked>
				<?php esc_html_e( 'Tous les articles', 'smartaicategory-ai-classifier' ); ?>
			</label>
			<br>
			<label>
				<input type="radio" name="smart_ai_category_classifier_bulk_mode" value="unclassified">
				<?php esc_html_e( 'Articles non classifiés', 'smartaicategory-ai-classifier' ); ?>
			</label>
			<br>
			<label>
				<input type="radio" name="smart_ai_category_classifier_bulk_mode" value="low_confidence">
				<?php esc_html_e( 'Confiance faible', 'smartaicategory-ai-classifier' ); ?>
			</label>
			<br>
			<label>
				<input type="radio" name="smart_ai_category_classifier_bulk_mode" value="failed">
				<?php esc_html_e( 'Échecs uniquement', 'smartaicategory-ai-classifier' ); ?>
			</label>
		</div>

		<table class="widefat striped smart_ai_category_classifier-bulk-kpi">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Indicateur', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Valeur', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Progression', 'smartaicategory-ai-classifier' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td>✅ <?php esc_html_e( 'Succès', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-success">0</td>
					<td rowspan="8" style="width:35%">
						<div class="smart_ai_category_classifier-progress">
							<div id="bulk-progress-bar" class="smart_ai_category_classifier-progress-bar"></div>
						</div>
						<div id="bulk-progress-text" style="margin-top:8px;font-weight:600;">0 %</div>
					</td>
				</tr>
				<tr>
					<td>❌ <?php esc_html_e( 'Erreurs', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-errors">0</td>
				</tr>
				<tr>
					<td>📄 <?php esc_html_e( 'Traités', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-counter-value">0 / 0</td>
				</tr>
				<tr>
					<td>⚡ <?php esc_html_e( 'Débit', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-rate-value">0/s</td>
				</tr>
				<tr>
					<td>🤖 <?php esc_html_e( 'Latence IA', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-latency-value">-</td>
				</tr>
				<tr>
					<td>⏱ <?php esc_html_e( 'Temps restant', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-remaining-value">0 s</td>
				</tr>
				<tr>
					<td>🤖 <?php esc_html_e( 'Fournisseur utilisé', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-provider">-</td>
				</tr>
				<tr>
					<td>🎯 <?php esc_html_e( 'Taux de réussite', 'smartaicategory-ai-classifier' ); ?></td>
					<td id="bulk-success-rate">0 %</td>
				</tr>
			</tbody>
		</table>

		<div class="smart_ai_category_classifier-actions">
			<button type="button" class="button button-primary" id="smart_ai_category_classifier-start-bulk"><?php esc_html_e( 'Lancer', 'smartaicategory-ai-classifier' ); ?></button>
			<button type="button" class="button" id="smart_ai_category_classifier-pause-bulk" disabled><?php esc_html_e( 'Pause', 'smartaicategory-ai-classifier' ); ?></button>
			<button type="button" class="button button-secondary" id="smart_ai_category_classifier-stop-bulk"><?php esc_html_e( 'Arrêter', 'smartaicategory-ai-classifier' ); ?></button>
			<button type="button" class="button" id="smart_ai_category_classifier-reset-stats"><?php esc_html_e( 'Réinitialiser', 'smartaicategory-ai-classifier' ); ?></button>
		</div>
	</div>

	<div class="smart_ai_category_classifier-card">
		<h2><?php esc_html_e( 'Fournisseur IA actif', 'smartaicategory-ai-classifier' ); ?></h2>
		<p><?php esc_html_e( 'Le traitement en masse utilise uniquement le fournisseur sélectionné dans les réglages. Changez-le avant de lancer le traitement si nécessaire.', 'smartaicategory-ai-classifier' ); ?></p>
		<table class="smart_ai_category_classifier-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Fournisseur', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Articles', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Succès', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Erreurs', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Taux de réussite', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Latence moyenne', 'smartaicategory-ai-classifier' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><?php echo esc_html( ucfirst( smart_ai_category_classifier_Provider::get_provider() ) ); ?></td>
					<td id="<?php echo esc_attr( smart_ai_category_classifier_Provider::get_provider() ); ?>-total">0</td>
					<td id="<?php echo esc_attr( smart_ai_category_classifier_Provider::get_provider() ); ?>-success">0</td>
					<td id="<?php echo esc_attr( smart_ai_category_classifier_Provider::get_provider() ); ?>-error">0</td>
					<td id="<?php echo esc_attr( smart_ai_category_classifier_Provider::get_provider() ); ?>-rate">0%</td>
					<td id="<?php echo esc_attr( smart_ai_category_classifier_Provider::get_provider() ); ?>-latency">-</td>
				</tr>
			</tbody>
		</table>
	</div>

	<div id="smart_ai_category_classifier-bulk-progress-wrapper" class="smart_ai_category_classifier-card" style="display:none;">
		<h2><?php esc_html_e( 'Progression', 'smartaicategory-ai-classifier' ); ?></h2>
		<div class="smart_ai_category_classifier-progress">
			<div id="smart_ai_category_classifier-bulk-progress-bar" class="smart_ai_category_classifier-progress-bar" style="width:0%;"></div>
		</div>
		<p id="smart_ai_category_classifier-bulk-progress-text">0 / 0</p>
	</div>

	<div class="smart_ai_category_classifier-log-card">
		<div style="display:flex;justify-content:space-between;align-items:center;">
			<h2><?php esc_html_e( 'Journal d’exécution', 'smartaicategory-ai-classifier' ); ?></h2>
			<button type="button" class="button" id="smart_ai_category_classifier-clear-log"><?php esc_html_e( 'Vider le journal', 'smartaicategory-ai-classifier' ); ?></button>
		</div>
		<table class="smart_ai_category_classifier-table">
			<thead>
				<tr>
					<th scope="col">#</th>
					<th scope="col"><?php esc_html_e( 'Article', 'smartaicategory-ai-classifier' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Statut', 'smartaicategory-ai-classifier' ); ?></th>
				</tr>
			</thead>
			<tbody id="smart_ai_category_classifier-log-table-body"></tbody>
		</table>
		<div class="smart_ai_category_classifier-pagination">
			<button type="button" class="button" id="smart_ai_category_classifier-prev-page">← <?php esc_html_e( 'Précédent', 'smartaicategory-ai-classifier' ); ?></button>
			<span id="smart_ai_category_classifier-page-info"><?php esc_html_e( 'Page 1', 'smartaicategory-ai-classifier' ); ?></span>
			<button type="button" class="button" id="smart_ai_category_classifier-next-page"><?php esc_html_e( 'Suivant', 'smartaicategory-ai-classifier' ); ?> →</button>
		</div>
	</div>
</div>
