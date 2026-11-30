<?php
/**
 * Built-in PSR-4 fallback autoloader for plugin classes.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Foundation;

defined( 'ABSPATH' ) || exit;

final class Autoloader {
	private const PREFIX = 'Alborsa\\Platform\\';

	private string $base_dir;

	public function __construct( string $base_dir ) {
		$this->base_dir = rtrim( $base_dir, '/\\' );
	}

	public static function register( string $base_dir ): self {
		$autoloader = new self( $base_dir );
		spl_autoload_register(
			static function ( string $class_name ) use ( $autoloader ): void {
				$autoloader->load( $class_name );
			}
		);

		return $autoloader;
	}

	public function resolve_file( string $class_name ): ?string {
		$normalized_class = ltrim( $class_name, '\\' );

		if ( ! str_starts_with( $normalized_class, self::PREFIX ) ) {
			return null;
		}

		$relative_class = substr( $normalized_class, strlen( self::PREFIX ) );

		if ( '' === $relative_class || str_contains( $relative_class, '..' ) ) {
			return null;
		}

		return $this->base_dir . DIRECTORY_SEPARATOR . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';
	}

	public function load( string $class_name ): bool {
		$file = $this->resolve_file( $class_name );

		if ( null === $file || ! is_readable( $file ) ) {
			return false;
		}

		require_once $file;

		return true;
	}
}
