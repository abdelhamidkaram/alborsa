<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress single template hierarchy requires the alb_guide slug.
/**
 * Single Education Lesson template (/taleem/{slug}/).
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\EducationContent\lesson_payload;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$lesson_post = get_post();
	if ( ! $lesson_post instanceof WP_Post ) {
		continue;
	}

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress content filter.
	$rendered_html = (string) apply_filters( 'the_content', (string) get_the_content() );

	get_template_part(
		'template-parts/education/lesson-view',
		null,
		array(
			'lesson'   => lesson_payload( $lesson_post ),
			'raw_html' => $rendered_html,
		)
	);
endwhile;

get_footer();
