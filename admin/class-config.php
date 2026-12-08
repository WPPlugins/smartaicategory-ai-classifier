<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestion centralisée de la configuration.
 */
final class smart_ai_category_classifier_Config {
	private const OPTION_NAME = 'smart_ai_category_classifier_rules';

	private const DEFAULT_CONFIG = [
		'priority_categories' => [],
		'weights'             => [],
		'groups'              => [],
		'weak_categories'     => [],
		'rules'               => [],
	];

	/**
	 * Installation.
	 */
	public static function install(): void {
		self::maybe_create_defaults();
	}

	/**
	 * Initialisation.
	 */
	public static function init(): void {
		self::maybe_create_defaults();
	}

	/**
	 * Création de la configuration par défaut.
	 */
	public static function maybe_create_defaults(): void {
		if ( false === get_option( self::OPTION_NAME ) ) {
			add_option( self::OPTION_NAME, self::DEFAULT_CONFIG );
		}
	}

	/**
	 * Retourne toute la configuration sans modifier l'option stockée.
	 */
	public static function get(): array {
		$config = get_option( self::OPTION_NAME, [] );
		if ( ! is_array( $config ) ) {
			return self::DEFAULT_CONFIG;
		}

		foreach ( self::DEFAULT_CONFIG as $key => $default ) {
			if ( ! isset( $config[ $key ] ) || ! is_array( $config[ $key ] ) ) {
				$config[ $key ] = $default;
			}
		}

		return $config;
	}

	/**
	 * Sauvegarde complète. Refuse une section mal formée avant toute écriture.
	 */
	public static function save( array $config ): bool {
		$allowed_keys = array_keys( self::DEFAULT_CONFIG );
		foreach ( array_keys( $config ) as $key ) {
			if ( ! in_array( $key, $allowed_keys, true ) ) {
				return false;
			}
		}

		$clean = self::DEFAULT_CONFIG;
		foreach ( $allowed_keys as $key ) {
			$value = $config[ $key ] ?? self::DEFAULT_CONFIG[ $key ];
			if ( ! is_array( $value ) ) {
				return false;
			}
			$clean[ $key ] = self::sanitize_section( $key, $value );
		}

		return update_option( self::OPTION_NAME, $clean, false );
	}

	/**
	 * Priorités.
	 */
	public static function get_priorities(): array {
		return array_values( self::get()['priority_categories'] );
	}

	/**
	 * Pondérations.
	 */
	public static function get_weights(): array {
		return self::get()['weights'];
	}

	/**
	 * Poids d'une catégorie.
	 */
	public static function get_weight( string $category ): int {
		$weights = self::get_weights();
		return (int) ( $weights[ $category ] ?? 0 );
	}

	/**
	 * Groupes.
	 */
	public static function get_groups(): array {
		return self::get()['groups'];
	}

	/**
	 * Catégories faibles.
	 */
	public static function get_weak_categories(): array {
		return array_values( self::get()['weak_categories'] );
	}

	/**
	 * Règles automatiques.
	 */
	public static function get_rules(): array {
		return self::get()['rules'];
	}

	/**
	 * Export JSON. Une chaîne vide indique un échec d'encodage.
	 */
	public static function export(): string {
		$json = wp_json_encode( self::get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		return false === $json ? '' : $json;
	}

	/**
	 * Import d'un objet JSON de configuration.
	 */
	public static function import( string $json ): bool {
		if ( strlen( $json ) > 1048576 ) {
			return false;
		}

		// En mode associatif, json_decode() transforme objets et listes en tableaux.
		$json = ltrim( $json, " \t\r\n" );
		if ( '' === $json || '{' !== $json[0] ) {
			return false;
		}

		$config = json_decode( $json, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $config ) ) {
			return false;
		}

		return self::save( $config );
	}

	private static function sanitize_section( string $section, array $value ): array {
		if ( in_array( $section, array( 'priority_categories', 'weak_categories' ), true ) ) {
			$clean = array();
			foreach ( $value as $item ) {
				if ( is_scalar( $item ) ) {
					$item = sanitize_text_field( (string) $item );
					if ( '' !== $item ) {
						$clean[] = $item;
					}
				}
			}
			return array_values( array_unique( $clean ) );
		}

		if ( 'weights' === $section ) {
			$clean = array();
			foreach ( $value as $category => $weight ) {
				$category = sanitize_text_field( (string) $category );
				if ( '' !== $category && is_numeric( $weight ) ) {
					$clean[ $category ] = max( 0, min( 100, (int) $weight ) );
				}
			}
			return $clean;
		}

		if ( 'groups' === $section ) {
			$clean = array();
			foreach ( $value as $group ) {
				if ( ! is_array( $group ) ) {
					continue;
				}
				$categories = array();
				foreach ( (array) ( $group['categories'] ?? array() ) as $category ) {
					$category = sanitize_text_field( (string) $category );
					if ( '' !== $category ) {
						$categories[] = $category;
					}
				}
				$clean[] = array(
					'name'       => sanitize_text_field( (string) ( $group['name'] ?? '' ) ),
					'categories' => array_values( array_unique( $categories ) ),
					'strategy'   => 'first' === ( $group['strategy'] ?? '' ) ? 'first' : 'weight',
				);
			}
			return $clean;
		}

		if ( 'rules' === $section ) {
			$clean = array();
			foreach ( $value as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}
				$pattern = sanitize_text_field( (string) ( $rule['pattern'] ?? '' ) );
				if ( '' === $pattern ) {
					continue;
				}
				$clean[] = array(
					'type'     => 'regex' === ( $rule['type'] ?? '' ) ? 'regex' : 'contains',
					'pattern'  => $pattern,
					'category' => sanitize_text_field( (string) ( $rule['category'] ?? '' ) ),
					'enabled'  => ! empty( $rule['enabled'] ),
				);
			}
			return $clean;
		}

		return array();
	}

	/**
	 * Réinitialisation.
	 */
	public static function reset(): bool {
		return update_option( self::OPTION_NAME, self::DEFAULT_CONFIG, false );
	}

	/**
	 * Toutes les catégories WordPress sauf la catégorie par défaut.
	 */
	public static function get_all_categories(): array {
		$terms = get_categories( [ 'hide_empty' => false ] );
		$default_category = (int) get_option( 'default_category' );
		$categories = [];

		foreach ( $terms as $term ) {
			if ( (int) $term->term_id === $default_category ) {
				continue;
			}

			$categories[] = [
				'id'   => (int) $term->term_id,
				'name' => trim( (string) $term->name ),
				'slug' => (string) $term->slug,
			];
		}

		usort(
			$categories,
			static function ( array $a, array $b ): int {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return $categories;
	}
}
