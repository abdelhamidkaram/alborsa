<?php
/**
 * Broker directory page fallback when the broker archive is unavailable.
 *
 * @package Alborsa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( have_posts() ) {
	$current_page = get_queried_object();

	if ( $current_page instanceof WP_Post && str_contains( (string) $current_page->post_content, 'alb-bp-page' ) ) {
		get_header();
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'standard-page standard-page--brokers-pattern' ); ?>>
				<div class="site-container standard-page__content entry-content">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endwhile;
		get_footer();
		return;
	}
}

$broker_query = new WP_Query(
	array(
		'post_type'              => 'alb_broker',
		'post_status'            => 'publish',
		'posts_per_page'         => 60,
		'orderby'                => 'title',
		'order'                  => 'ASC',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'suppress_filters'       => false,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => true,
	)
);

get_header();
get_template_part(
	'template-parts/content/broker-directory',
	null,
	array( 'brokers' => array_values( $broker_query->posts ) )
);
get_footer();
