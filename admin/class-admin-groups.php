<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestion des groupes de catégories.
 */
final class smart_ai_category_classifier_Admin_Groups {
	/**
	 * Initialisation.
	 */
	public static function init(): void {
		// Configuration stockée dans smart_ai_category_classifier_Config.
	}

	/**
	 * Affichage de la page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Vous n’avez pas la permission de gérer les groupes.', 'smartaicategory-ai-classifier' ), '', array( 'response' => 403 ) );
		}

		if (
    isset(
        $_POST['smart_ai_category_classifier_save_groups']
    )
) {

    check_admin_referer(
        'smart_ai_category_classifier_groups'
    );

    self::save();
}

		$groups     = smart_ai_category_classifier_Config::get_groups();
		$categories = smart_ai_category_classifier_Config::get_all_categories();

		if ( empty( $groups ) ) {
			$groups[] = array(
				'name'       => '',
				'categories' => array(),
				'strategy'   => 'weight',
			);
		}
		?>
		<div class="wrap">
			<?php settings_errors( 'smart_ai_category_classifier_groups' ); ?>
			<h1><?php esc_html_e( 'Groupes de catégories', 'smartaicategory-ai-classifier' ); ?></h1>
			<p><?php esc_html_e( 'Les catégories appartenant à un même groupe sont considérées comme équivalentes.', 'smartaicategory-ai-classifier' ); ?></p>
			<p><?php esc_html_e( 'Une seule catégorie sera conservée selon la stratégie définie.', 'smartaicategory-ai-classifier' ); ?></p>

			<form method="post">
				<?php wp_nonce_field( 'smart_ai_category_classifier_groups' ); ?>
				<table class="widefat striped smart_ai_category_classifier-groups-table">
					<thead>
						<tr>
							<th width="220"><?php esc_html_e( 'Nom du groupe', 'smartaicategory-ai-classifier' ); ?></th>
							<th><?php esc_html_e( 'Catégories', 'smartaicategory-ai-classifier' ); ?></th>
							<th width="180"><?php esc_html_e( 'Stratégie', 'smartaicategory-ai-classifier' ); ?></th>
							<th width="120"><?php esc_html_e( 'Action', 'smartaicategory-ai-classifier' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $groups as $index => $group ) : ?>
							<?php
							$group_categories = isset( $group['categories'] ) && is_array( $group['categories'] ) ? $group['categories'] : array();
							$category_count   = count( $group_categories );
							?>
							<tr>
								<td>
									<input type="text" class="regular-text"
										name="smart_ai_category_classifier_groups[<?php echo esc_attr( (string) $index ); ?>][name]"
										value="<?php echo esc_attr( $group['name'] ?? '' ); ?>"
										placeholder="<?php esc_attr_e( 'Archives presse', 'smartaicategory-ai-classifier' ); ?>">
								</td>
								<td>
									<input type="search" class="smart_ai_category_classifier-group-search regular-text"
										placeholder="<?php esc_attr_e( 'Rechercher une catégorie...', 'smartaicategory-ai-classifier' ); ?>" autocomplete="off">
									<div class="smart_ai_category_classifier-group-search-count"></div>
									<div class="smart_ai_category_classifier-group-actions">
										<button type="button" class="button smart_ai_category_classifier-select-all"><?php esc_html_e( 'Tout sélectionner', 'smartaicategory-ai-classifier' ); ?></button>
										<button type="button" class="button smart_ai_category_classifier-unselect-all"><?php esc_html_e( 'Tout désélectionner', 'smartaicategory-ai-classifier' ); ?></button>
										<button type="button" class="button smart_ai_category_classifier-select-visible"><?php esc_html_e( 'Sélectionner les catégories trouvées', 'smartaicategory-ai-classifier' ); ?></button>
										<button type="button" class="button smart_ai_category_classifier-unselect-visible"><?php esc_html_e( 'Désélectionner les catégories trouvées', 'smartaicategory-ai-classifier' ); ?></button>
									</div>
									<select multiple size="12" style="width:100%;min-width:450px;"
										name="smart_ai_category_classifier_groups[<?php echo esc_attr( (string) $index ); ?>][categories][]">
										<?php foreach ( $categories as $category ) : ?>
											<option value="<?php echo esc_attr( $category['name'] ); ?>" <?php selected( in_array( $category['name'], $group_categories, true ) ); ?>><?php echo esc_html( $category['name'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<div class="smart_ai_category_classifier-selected-count"></div>
									<div class="smart_ai_category_classifier-group-summary">✔ <?php
										printf(
											/* translators: %s: nombre de catégories dans le groupe. */
											esc_html( _n( '%s catégorie dans ce groupe', '%s catégories dans ce groupe', $category_count, 'smartaicategory-ai-classifier' ) ),
											esc_html( number_format_i18n( $category_count ) )
										);
									?></div>
									<p class="description"><?php esc_html_e( 'Maintenez CTRL ou CMD pour sélectionner plusieurs catégories.', 'smartaicategory-ai-classifier' ); ?></p>
								</td>
								<td>
									<select name="smart_ai_category_classifier_groups[<?php echo esc_attr( (string) $index ); ?>][strategy]">
										<option value="weight" <?php selected( $group['strategy'] ?? 'weight', 'weight' ); ?>><?php esc_html_e( 'Meilleur poids', 'smartaicategory-ai-classifier' ); ?></option>
										<option value="first" <?php selected( $group['strategy'] ?? '', 'first' ); ?>><?php esc_html_e( 'Premier trouvé', 'smartaicategory-ai-classifier' ); ?></option>
									</select>
								</td>
								<td><button type="button" class="button-link-delete smart_ai_category_classifier-delete-group"><?php esc_html_e( 'Supprimer', 'smartaicategory-ai-classifier' ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="button" class="button" id="smart_ai_category_classifier-add-group"><?php esc_html_e( 'Ajouter un groupe', 'smartaicategory-ai-classifier' ); ?></button></p>
				<input type="hidden" name="smart_ai_category_classifier_save_groups" value="1">
				<?php submit_button( __( 'Enregistrer les groupes', 'smartaicategory-ai-classifier' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Sauvegarde des groupes soumis par le formulaire.
	 */
	private static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'smart_ai_category_classifier_groups' );

		// L’absence de lignes est normale après suppression du dernier groupe.
		if ( isset( $_POST['smart_ai_category_classifier_groups'] ) && ! is_array( $_POST['smart_ai_category_classifier_groups'] ) ) {
			add_settings_error( 'smart_ai_category_classifier_groups', 'invalid_groups', __( 'Format de groupes invalide.', 'smartaicategory-ai-classifier' ) );
			return;
		}

		$groups = array();

if (
    isset(
        $_POST['smart_ai_category_classifier_groups']
    )
) {

$groups = map_deep(
    wp_unslash(
    $_POST[
        'smart_ai_category_classifier_groups'
    ]
    ),
    'sanitize_text_field'
);
}
		$clean  = array();

		// Utiliser les noms proposés par le formulaire sans altérer leurs caractères.
		$allowed_categories = array();
		foreach ( smart_ai_category_classifier_Config::get_all_categories() as $category ) {
			$allowed_categories[ $category['name'] ] = $category['name'];
		}

	foreach ( (array) $groups as $group ) {
			if ( ! is_array( $group ) || ! isset( $group['name'] ) || ! is_string( $group['name'] ) ) {
				continue;
			}

		$name = sanitize_text_field(
    wp_unslash(
        (string) $group['name']
    )
);
			if ( '' === $name ) {
				continue;
			}

			$categories = array();

if (
    isset( $group['categories'] )
    && is_array( $group['categories'] )
) {

    foreach (
        (array) $group['categories'] as $value
    ) {

        $value = sanitize_text_field(
            (string) $value
        );

        if (
            isset(
                $allowed_categories[ $value ]
            )
        ) {

            $categories[] =
                $allowed_categories[ $value ];
        }
    }
}

$strategy = isset(
    $group['strategy']
)
    ? sanitize_text_field(
        (string) $group['strategy']
    )
    : 'weight';

			$strategy = isset(
    $group['strategy']
)
    ? sanitize_text_field(
        (string) $group['strategy']
    )
    : 'weight';

			$clean[]  = array(
				'name'       => $name,
				'categories' => $categories,
				'strategy'   => in_array( $strategy, array( 'weight', 'first' ), true ) ? $strategy : 'weight',
			);
		}

		$config           = smart_ai_category_classifier_Config::get();
		$config['groups'] = $clean;
		smart_ai_category_classifier_Config::save( $config );

		add_settings_error( 'smart_ai_category_classifier_groups', 'groups_saved', __( 'Groupes enregistrés avec succès.', 'smartaicategory-ai-classifier' ), 'success' );
	}

	/**
	 * Retourne tous les groupes.
	 */
	public static function get_groups(): array {
		return smart_ai_category_classifier_Config::get_groups();
	}
}
