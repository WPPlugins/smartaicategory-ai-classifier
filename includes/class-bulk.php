<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class smart_ai_category_classifier_Bulk {

	public static function init(): void {

		add_action(
			'wp_ajax_smart_ai_category_classifier_bulk_prepare',
			array( self::class, 'prepare' )
		);

		add_action(
			'wp_ajax_smart_ai_category_classifier_bulk_process',
			array( self::class, 'process' )
		);
	}

	private static function check_request(): void {

		check_ajax_referer(
			'smart_ai_category_classifier-admin',
			'nonce'
		);

		$category = get_taxonomy( 'category' );

		if (
			! current_user_can( 'edit_posts' )
			|| ! $category
			|| ! current_user_can(
				$category->cap->assign_terms
			)
		) {
			self::deny_access();
		}
	}

	private static function deny_access(): void {

		wp_send_json_error(
			array(
				'message' => __(
					'Vous n’avez pas les droits nécessaires pour classer cet article.',
					'smartaicategory-ai-classifier'
				),
			),
			403
		);
	}

	public static function prepare(): void {

	self::check_request();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- check_request() verifies the AJAX nonce above.

	$limit = 0;

	if ( isset( $_POST['limit'] ) ) {

		$raw_limit = sanitize_text_field( wp_unslash( $_POST['limit'] ) );

		if (
			! is_string( $raw_limit )
			|| ! preg_match(
				'/\A-?[0-9]+\z/',
				$raw_limit
			)
		) {

			wp_send_json_error(
				array(
					'message' => __(
						'Limite invalide.',
						'smartaicategory-ai-classifier'
					),
				),
				400
			);
		}

		$limit = absint( $raw_limit );
	}

if (
    isset( $_POST['mode'] )
    && ! is_string(
        $_POST['mode']
    )
){

			wp_send_json_error(
				array(
					'message' => __(
						'Mode invalide.',
						'smartaicategory-ai-classifier'
					),
				),
				400
			);
		}

$mode = isset( $_POST['mode'] )
			? sanitize_text_field(
				wp_unslash(
					$_POST['mode']
				)
			)
			: '';

		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'fields'         => 'ids',
		);

		switch ( $mode ) {

			case 'unclassified':

				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded admin-only batch selection.
				$args['meta_query'] = array(
					array(
						'key'     => '_smart_ai_category_classifier_last_run',
						'compare' => 'NOT EXISTS',
					),
				);

				break;

			case 'low_confidence':

				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded admin-only batch selection.
				$args['meta_query'] = array(
					array(
						'key'     => '_smart_ai_category_classifier_confidence',
						'value'   => (int) get_option(
							'smart_ai_category_classifier_min_confidence',
							70
						),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				);

				break;

			case 'failed':

				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded admin-only batch selection.
				$args['meta_query'] = array(
					array(
						'key'   => '_smart_ai_category_classifier_status',
						'value' => 'error',
					),
				);

				break;
		}

		$ids = array();

		foreach ( get_posts( $args ) as $post_id ) {

			if (
				current_user_can(
					'edit_post',
					$post_id
				)
			) {

				$ids[] = (int) $post_id;
			}
		}

		wp_send_json_success(
			array(
				'ids'   => $ids,
				'count' => count( $ids ),
			)
		);
		// phpcs:enable
	}

	public static function process(): void {

		self::check_request();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- check_request() verifies the AJAX nonce above.

$post_id =
    isset( $_POST['post_id'] )
			&& is_string(
				$_POST['post_id']
			)
				? filter_var(
					sanitize_text_field( wp_unslash( $_POST['post_id'] ) ),
					FILTER_VALIDATE_INT,
					array(
						'options' => array(
							'min_range' => 1,
						),
					)
				)
				: false;

		if (
			false === $post_id
			|| 'post' !== get_post_type( $post_id )
			|| 'publish' !== get_post_status( $post_id )
		) {

			wp_send_json_error(
				array(
					'message' => __(
						'Article invalide',
						'smartaicategory-ai-classifier'
					),
				)
			);
		}

		if (
			! current_user_can(
				'edit_post',
				$post_id
			)
		) {

			self::deny_access();
		}

		try {

			$result =
				smart_ai_category_classifier_Classifier::reclassify(
					$post_id
				);

			wp_send_json_success(
				array(
					'post_id'  => $post_id,
					'result'   => $result,
					'provider' => get_option(
						'smart_ai_category_classifier_provider'
					),
					'duration' => (float) get_post_meta(
						$post_id,
						'_smart_ai_category_classifier_duration',
						true
					),
				)
			);

		} catch ( Throwable $e ) {

			wp_send_json_error(
				array(
					'post_id' => $post_id,
					'message' => __(
						'Le classement de cet article a échoué.',
						'smartaicategory-ai-classifier'
					),
				)
			);
			// phpcs:enable
		}
	}
}