<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
	exit;
}

final class SMART_AI_UI_Components {
	public static function render_top_navigation(): void {
		$page = self::current_page();
		if ('' === $page) {
			return;
		}
		?>
		<div class="wrap smart-ai-admin smart-ai-top-navigation-wrap">
			<div class="smart-ai-nav-shell">
				<nav class="smart-ai-page-nav" aria-label="<?php esc_attr_e('Navigation Smartaicategory AI Classifier', 'smartaicategory-ai-classifier'); ?>">
					<div class="smart-ai-nav-buttons">
						<?php foreach (self::pages() as $slug => $item) : ?>
							<a class="smart-ai-nav-btn <?php echo $page === $slug ? 'smart-ai-nav-btn-active' : ''; ?>" href="<?php echo esc_url($item['url']); ?>"<?php echo $page === $slug ? ' aria-current="page"' : ''; ?>>
								<span class="smart-ai-nav-icon dashicons <?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></span>
								<span class="smart-ai-nav-label"><?php echo esc_html($item['label']); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</nav>
				<button type="button" class="smart-ai-help-toggle" data-target="smart-ai-page-help" aria-expanded="false">
					<span class="dashicons dashicons-editor-help" aria-hidden="true"></span>
					<span><?php esc_html_e('Aide', 'smartaicategory-ai-classifier'); ?></span>
				</button>
			</div>
			<div id="smart-ai-page-help" class="smart-ai-help-container smart-ai-global-help" hidden>
				<button type="button" class="smart-ai-help-close" aria-label="<?php esc_attr_e('Fermer l’aide', 'smartaicategory-ai-classifier'); ?>">×</button>
				<h3><?php esc_html_e('Comment utiliser cette page', 'smartaicategory-ai-classifier'); ?></h3>
				<p><?php echo esc_html(self::help($page)); ?></p>
			</div>
		</div>
		<?php
	}

	public static function render_bottom_navigation(): void {
		$page = self::current_page();
		if ('' === $page) {
			return;
		}
		?>
		<div class="smart-ai-page-footer smart-ai-bottom-navigation">
			<span class="smart-ai-bottom-navigation-title"><?php esc_html_e('Accès rapide aux pages', 'smartaicategory-ai-classifier'); ?></span>
			<nav class="smart-ai-bottom-navigation-buttons">
				<?php foreach (self::pages() as $slug => $item) : ?>
					<a class="button <?php echo $page === $slug ? 'button-primary' : 'button-secondary'; ?>" href="<?php echo esc_url($item['url']); ?>">
						<span class="dashicons <?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></span>
						<span><?php echo esc_html($item['label']); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
		</div>
		<?php
	}

	private static function current_page(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Recommended -- Read-only page routing; sanitized immediately below.
		$page_parameter = isset($_GET['page']) && is_string($_GET['page']) ? wp_unslash($_GET['page']) : '';
		$raw = sanitize_key($page_parameter);
		$map = [
			'smart_ai_category_classifier-dashboard' => 'dashboard',
			'smart_ai_category_classifier-history' => 'history',
			'smart_ai_category_classifier-rules' => 'rules',
			'smart_ai_category_classifier-weights' => 'weights',
			'smart_ai_category_classifier-groups' => 'groups',
			'smart_ai_category_classifier-settings' => 'settings',
			'smart_ai_category_classifier-logs' => 'logs',
			'smart_ai_category_classifier-diagnostics' => 'diagnostics',
			'smart_ai_category_classifier-bulk' => 'bulk',
		];
		return $map[$raw] ?? '';
	}

	private static function pages(): array {
		return [
			'dashboard' => ['label' => __('Tableau de bord', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-chart-area', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-dashboard')],
			'history' => ['label' => __('Historique', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-list-view', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-history')],
			'bulk' => ['label' => __('Traitement en masse', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-update', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-bulk')],
			'rules' => ['label' => __('Règles', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-filter', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-rules')],
			'weights' => ['label' => __('Pondérations', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-chart-bar', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-weights')],
			'groups' => ['label' => __('Groupes', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-category', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-groups')],
			'settings' => ['label' => __('Paramètres', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-admin-settings', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-settings')],
			'logs' => ['label' => __('Journaux', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-media-text', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-logs')],
			'diagnostics' => ['label' => __('Diagnostic', 'smartaicategory-ai-classifier'), 'icon' => 'dashicons-admin-tools', 'url' => admin_url('admin.php?page=smart_ai_category_classifier-diagnostics')],
		];
	}

	private static function help(string $page): string {
		$help = [
			'dashboard' => 'Consultez les indicateurs, l’état du fournisseur et les dernières classifications.',
			'history' => 'Filtrez les classifications et consultez les performances des fournisseurs.',
			'rules' => 'Définissez les règles locales prioritaires pour orienter la classification.',
			'weights' => 'Ajustez les pondérations de catégories selon vos priorités éditoriales.',
			'groups' => 'Regroupez les catégories qui doivent être traitées de manière cohérente.',
			'settings' => 'Configurez le fournisseur, le modèle et les limites de classification.',
			'logs' => 'Consultez et téléchargez les journaux techniques du fournisseur.',
			'diagnostics' => 'Vérifiez le système, exportez la configuration et effectuez la maintenance.',
			'bulk' => 'Traitez plusieurs articles avec le fournisseur IA actuellement configuré, sans limite intégrée.',
		];
		return $help[$page] ?? 'Utilisez cette page pour configurer ou contrôler le plugin.';
	}
}
