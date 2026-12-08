<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class smart_ai_category_classifier_History {
	public static function init(): void {
		add_action( 'wp_ajax_smart_ai_category_classifier_purge_errors', array( self::class, 'purge_errors' ) );
		add_action( 'plugins_loaded', array( self::class, 'create_table' ) );
	}

	public static function create_table(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE {$wpdb->prefix}smart_ai_category_classifier_history (
			id bigint unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint unsigned NOT NULL,
			provider varchar(50) NOT NULL,
			model varchar(100) NOT NULL,
			confidence int NOT NULL DEFAULT 0,
			status varchar(50) NOT NULL,
			categories longtext NULL,
			duration decimal(10,2) DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY provider (provider),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	public static function purge_errors(): void {
		check_ajax_referer( 'smart_ai_category_classifier-admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permissions insuffisantes.', 'smartaicategory-ai-classifier' ) ), 403 );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$deleted = $wpdb->query(

			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}smart_ai_category_classifier_history
				WHERE status = %s AND confidence = %d AND duration = %d",
				'error',
				0,
				0
			)
		);

		if ( false === $deleted ) {
			wp_send_json_error( array( 'message' => __( 'La suppression des erreurs a échoué.', 'smartaicategory-ai-classifier' ) ), 500 );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %d: Number of old errors deleted. */
					__( '%d anciennes erreurs supprimées', 'smartaicategory-ai-classifier' ),
					(int) $deleted
				),
			)
		);
	}

	public static function add( int $post_id, array $data ): void {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$wpdb->prefix . 'smart_ai_category_classifier_history',
			array(
				'post_id'    => $post_id,
				'provider'   => $data['provider'] ?? '',
				'model'      => $data['model'] ?? '',
				'confidence' => (int) ( $data['confidence'] ?? 0 ),
				'status'     => $data['status'] ?? 'success',
				'categories' => wp_json_encode( $data['categories'] ?? array() ),
				'duration'   => (float) ( $data['duration'] ?? 0 ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%f', '%s' )
		);
	}

	public static function get_all( int $page = 1, int $per_page = 25, string $status = '', string $search = '' ): array {
		global $wpdb;

		$per_page = max( 0, $per_page );
		$offset   = ( max( 1, $page ) - 1 ) * $per_page;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT h.*
				FROM {$wpdb->prefix}smart_ai_category_classifier_history AS h
				LEFT JOIN {$wpdb->posts} AS p ON h.post_id = p.ID
				WHERE ( %d = 1 OR h.status = %s )
				AND ( %d = 1 OR p.post_title LIKE %s )
				ORDER BY h.id DESC
				LIMIT %d OFFSET %d",
				(int) ( '' === $status ),
				$status,
				(int) ( '' === $search ),
				'%' . $wpdb->esc_like( $search ) . '%',
				$per_page,
				$offset
			),
			ARRAY_A
		);
	}

	public static function count( string $status = '', string $search = '' ): int {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				FROM {$wpdb->prefix}smart_ai_category_classifier_history AS h
				LEFT JOIN {$wpdb->posts} AS p ON h.post_id = p.ID
				WHERE ( %d = 1 OR h.status = %s )
				AND ( %d = 1 OR p.post_title LIKE %s )",
				(int) ( '' === $status ),
				$status,
				(int) ( '' === $search ),
				'%' . $wpdb->esc_like( $search ) . '%'
			)
		);
	}

	public static function get_stats(): array {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			"SELECT COUNT(*) AS total,
			COUNT(CASE WHEN status = 'success' THEN 1 END) AS success,
			COUNT(CASE WHEN status = 'rejected' THEN 1 END) AS rejected,
			COUNT(CASE WHEN status = 'error' THEN 1 END) AS error,
			AVG(confidence) AS avg_confidence,
			AVG(duration) AS avg_duration
			FROM {$wpdb->prefix}smart_ai_category_classifier_history",
			ARRAY_A
		);

		return array(
			'total'          => (int) ( $row['total'] ?? 0 ),
			'success'        => (int) ( $row['success'] ?? 0 ),
			'rejected'       => (int) ( $row['rejected'] ?? 0 ),
			'error'          => (int) ( $row['error'] ?? 0 ),
			'avg_confidence' => round( (float) ( $row['avg_confidence'] ?? 0 ), 1 ),
			'avg_duration'   => round( (float) ( $row['avg_duration'] ?? 0 ), 2 ),
		);
	}

	public static function get_daily_status_stats( int $days = 30 ): array {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS day,
				COUNT(*) AS total,
				SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS success,
				SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
				SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS error
				FROM {$wpdb->prefix}smart_ai_category_classifier_history
				WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
				GROUP BY DATE(created_at)
				ORDER BY day ASC",
				$days
			),
			ARRAY_A
		);
	}

	public static function get_provider_stats(): array {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			"SELECT provider, COUNT(*) AS total
			FROM {$wpdb->prefix}smart_ai_category_classifier_history
			GROUP BY provider
			ORDER BY total DESC",
			ARRAY_A
		);
	}

	public static function get_provider_quality(): array {
		global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			"SELECT provider, COUNT(*) AS total,
			ROUND(AVG(confidence), 1) AS avg_confidence,
			ROUND(AVG(duration), 2) AS avg_duration
			FROM {$wpdb->prefix}smart_ai_category_classifier_history
			GROUP BY provider
			ORDER BY total DESC",
			ARRAY_A
		);
	}

	public static function truncate(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
return false !== $wpdb->query(
    "TRUNCATE TABLE {$wpdb->prefix}smart_ai_category_classifier_history"
);
	}
}
