<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class smart_ai_category_classifier_Cache {
	private const GROUP = 'smartaicategory-ai-classifier';
	private const GENERATION_OPTION = 'smart_ai_category_classifier_cache_generation';

	private static function get_group(): string {
		$generation = get_option( self::GENERATION_OPTION, '' );

		// Keep existing cache entries accessible until the first invalidation.
		if ( ! is_string( $generation ) || '' === $generation ) {
			return self::GROUP;
		}

		return self::GROUP . ':' . $generation;
	}

	public static function get( string $key, $default = null ) {
		$found = false;
		$value = wp_cache_get( $key, self::get_group(), false, $found );

		return $found ? $value : $default;
	}

	public static function set( string $key, $value, int $expiration = 3600 ): bool {
		return wp_cache_set( $key, $value, self::get_group(), $expiration );
	}

	public static function delete( string $key ): bool {
		return wp_cache_delete( $key, self::get_group() );
	}

	public static function flush(): bool {

    return update_option(
        self::GENERATION_OPTION,
        wp_generate_uuid4()
    );

}

}
