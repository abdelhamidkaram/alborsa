<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress taxonomy template hierarchy requires the alb_guide_track slug.
/**
 * Education Track / Topic archive (/taleem/track/{slug}/).
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\EducationContent\track_payload;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$queried = get_queried_object();
if ( $queried instanceof WP_Term ) {
	get_template_part(
		'template-parts/education/track-view',
		null,
		array(
			'track' => track_payload( $queried ),
		)
	);
}

get_footer();
