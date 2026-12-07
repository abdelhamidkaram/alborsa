<?php
/**
 * WP-CLI command to seed realistic Education tracks, levels, glossary, and lessons.
 *
 * Usage: wp alborsa education seed [--no-update]
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

defined( 'ABSPATH' ) || exit;

final class EducationSeedCommand {
	public function __construct( private EducationSeedService $seeder ) {
	}

	/**
	 * Populate complete realistic Education curriculum in WordPress.
	 *
	 * @param list<string>         $args       Positional CLI arguments.
	 * @param array<string, mixed> $assoc_args Associative CLI flags.
	 */
	public function __invoke( array $args, array $assoc_args ): void {
		unset( $args );
		$force_update = ! isset( $assoc_args['no-update'] );
		$result       = $this->seeder->seed( $force_update );

		if ( class_exists( 'WP_CLI' ) ) {
			\WP_CLI::success(
				sprintf(
					'Education seeded: %d levels, %d tracks, %d glossary terms, %d lessons.',
					$result['levels'],
					$result['tracks'],
					$result['glossary'],
					$result['lessons']
				)
			);
		}
	}
}
