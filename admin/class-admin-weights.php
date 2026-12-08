<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestion des pondérations.
 */
final class smart_ai_category_classifier_Admin_Weights {
	/**
	 * Initialisation.
	 */
	public static function init(): void {
		// Les pondérations sont stockées dans smart_ai_category_classifier_Config.
	}

	/**
	 * Affichage de la page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Vous n’avez pas les droits nécessaires pour accéder à cette page.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
		}

		if (
    isset(
        $_POST['smart_ai_category_classifier_save_weights']
    )
) {

    check_admin_referer(
        'smart_ai_category_classifier_weights'
    );

    self::save();
}

		$weights    = smart_ai_category_classifier_Config::get_weights();
		$categories = smart_ai_category_classifier_Config::get_all_categories();
		?>
		<div class="wrap">
			<?php settings_errors( 'smart_ai_category_classifier_weights' ); ?>
			<h1><?php esc_html_e( 'Pondération des catégories', 'smartaicategory-ai-classifier' ); ?></h1>
			<p><?php esc_html_e( 'Définissez l’importance relative de chaque catégorie. Les catégories ayant un poids plus élevé seront favorisées lors du classement.', 'smartaicategory-ai-classifier' ); ?></p>

			<form method="post">
				<?php wp_nonce_field( 'smart_ai_category_classifier_weights' ); ?>

				<div class="smart_ai_category_classifier-weights-toolbar">
					<input type="text" id="smart_ai_category_classifier-weight-search" class="regular-text" placeholder="<?php esc_attr_e( 'Rechercher une catégorie...', 'smartaicategory-ai-classifier' ); ?>" aria-label="<?php esc_attr_e( 'Rechercher une catégorie', 'smartaicategory-ai-classifier' ); ?>">
					<button type="button" id="smart_ai_category_classifier-weight-reset-btn" class="button"><?php esc_html_e( 'Réinitialiser', 'smartaicategory-ai-classifier' ); ?></button>

					<select id="smart_ai_category_classifier-weight-filter" aria-label="<?php esc_attr_e( 'Filtrer les catégories', 'smartaicategory-ai-classifier' ); ?>">
						<option value="all"><?php esc_html_e( 'Toutes les catégories', 'smartaicategory-ai-classifier' ); ?></option>
						<option value="weighted"><?php esc_html_e( 'Pondérations actives', 'smartaicategory-ai-classifier' ); ?></option>
						<option value="used"><?php esc_html_e( 'Poids > 0', 'smartaicategory-ai-classifier' ); ?></option>
						<option value="important"><?php esc_html_e( 'Poids ≥ 50', 'smartaicategory-ai-classifier' ); ?></option>
						<option value="empty"><?php esc_html_e( 'Poids = 0', 'smartaicategory-ai-classifier' ); ?></option>
					</select>

					<select id="smart_ai_category_classifier-page-size" aria-label="<?php esc_attr_e( 'Catégories par page', 'smartaicategory-ai-classifier' ); ?>">
						<option value="25">25</option>
						<option value="50">50</option>
						<option value="100">100</option>
					</select>

					<label><input type="checkbox" id="smart_ai_category_classifier-hide-zero"> <?php esc_html_e( 'Masquer les catégories à 0', 'smartaicategory-ai-classifier' ); ?></label>
					<span id="smart_ai_category_classifier-weight-count"><?php esc_html_e( '0 catégorie affichée', 'smartaicategory-ai-classifier' ); ?></span>
				</div>

				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Catégorie', 'smartaicategory-ai-classifier' ); ?></th>
							<th scope="col" width="160"><?php esc_html_e( 'Poids', 'smartaicategory-ai-classifier' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $categories as $category ) : ?>
							<?php
							$name   = $category['name'];
							$weight = (int) ( $weights[ $name ] ?? 0 );
							?>
							<tr class="smart_ai_category_classifier-weight-row<?php echo $weight > 0 ? ' smart_ai_category_classifier-has-weight' : ''; ?>" data-weight="<?php echo esc_attr( (string) $weight ); ?>">
								<td>
									<strong><?php echo esc_html( $name ); ?></strong>
									<?php if ( $weight > 0 ) : ?>
										<span class="smart_ai_category_classifier-weight-badge"><?php echo esc_html( (string) $weight ); ?></span>
									<?php endif; ?>
									<br><small><?php echo esc_html( $category['slug'] ?? '' ); ?></small>
								</td>
								<td>
									<input type="number" min="0" max="100" name="smart_ai_category_classifier_category_weights[<?php echo esc_attr( $name ); ?>]" value="<?php echo esc_attr( (string) $weight ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="smart_ai_category_classifier-pagination">
					<button type="button" id="smart_ai_category_classifier-prev-page" class="button"><?php esc_html_e( '← Précédent', 'smartaicategory-ai-classifier' ); ?></button>
					<span id="smart_ai_category_classifier-page-info"><?php esc_html_e( 'Page 1 / 1', 'smartaicategory-ai-classifier' ); ?></span>
					<button type="button" id="smart_ai_category_classifier-next-page" class="button"><?php esc_html_e( 'Suivant →', 'smartaicategory-ai-classifier' ); ?></button>
				</div>

				<input type="hidden" name="smart_ai_category_classifier_save_weights" value="1">
				<?php submit_button( __( 'Enregistrer les pondérations', 'smartaicategory-ai-classifier' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Sauvegarde des pondérations envoyées par le formulaire.
	 */
	private static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'smart_ai_category_classifier_weights' );

		$clean = array();
		if ( isset( $_POST['smart_ai_category_classifier_category_weights'] ) ) {
$weights = map_deep(
    wp_unslash(
    $_POST[
        'smart_ai_category_classifier_category_weights'
    ]
    ),
    'sanitize_text_field'
);

    if ( ! is_array( $weights ) ) {

        add_settings_error(
            'smart_ai_category_classifier_weights',
            'weights_invalid',
            esc_html__(
                'Format de pondération invalide.',
                'smartaicategory-ai-classifier'
            )
        );

        return;
    }

    $clean = self::sanitize_weights(
        $weights
    );
}

		$config            = smart_ai_category_classifier_Config::get();
		$config['weights'] = $clean;
		smart_ai_category_classifier_Config::save( $config );

		add_settings_error( 'smart_ai_category_classifier_weights', 'weights_saved', esc_html__( 'Pondérations enregistrées.', 'smartaicategory-ai-classifier' ), 'success' );
	}

	/**
	 * Nettoie les noms des catégories et borne les poids entre 0 et 100.
	 */
	public static function sanitize_weights( $weights ): array {
		$clean = array();
		if ( ! is_array( $weights ) ) {
			return $clean;
		}

	foreach ( (array) $weights as $category => $weight ) {
			if ( ! is_scalar( $weight ) ) {
				continue;
			}

			$name = sanitize_text_field(
    wp_unslash(
        (string) $category
    )
);
			if ( '' === $name ) {
				continue;
			}

			$value = is_scalar( $weight )
    ? wp_unslash(
        (string) $weight
    )
    : 0;

$clean[ $name ] =
    is_numeric( $value )
        ? max(
            0,
            min(
                100,
                (int) $value
            )
        )
        : 0;
		}

		return $clean;
	}

	/**
	 * Retourne le poids d'une catégorie.
	 */
	public static function get_weight( string $category ): int {
		$weights = smart_ai_category_classifier_Config::get_weights();
		return (int) ( $weights[ $category ] ?? 0 );
	}

	/**
	 * Retourne tous les poids.
	 */
	public static function get_weights(): array {
		return smart_ai_category_classifier_Config::get_weights();
	}
}
