<?php
/**
 * Bounded content queries and presentation helpers for homepage templates.
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\HomeContent;

use function Alborsa\Theme\MarketStatus\preview_enabled;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the newest published entries for an available post type.
 *
 * @param string $post_type      Registered WordPress post type.
 * @param int    $posts_per_page Maximum entries to return.
 * @return list<\WP_Post>
 */
function published_posts( string $post_type, int $posts_per_page ): array {
	if ( ! post_type_exists( $post_type ) ) {
		return array();
	}

	$content_query = new \WP_Query(
		array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => $posts_per_page,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => false,
			'update_post_term_cache' => true,
		)
	);

	return array_values( $content_query->posts );
}

/**
 * Return a plain-text summary suitable for compact homepage modules.
 *
 * @param \WP_Post $content_post Published content entry.
 */
function post_summary( \WP_Post $content_post ): string {
	$summary = get_the_excerpt( $content_post );

	if ( '' === trim( $summary ) ) {
		$summary = wp_trim_words( wp_strip_all_tags( $content_post->post_content ), 28 );
	}

	return wp_strip_all_tags( $summary );
}

/**
 * Load homepage preview fixtures when preview mode is active.
 *
 * @return array<string, mixed>
 */
function preview_fixture(): array {
	if ( ! preview_enabled() ) {
		return array();
	}

	static $fixture = null;

	if ( null === $fixture ) {
		$fixture = require __DIR__ . '/fixtures/home-preview.php';
	}

	return $fixture;
}

/**
 * Render a consistent homepage section header with the signature caliper ruler.
 *
 * @param string $heading_id HTML id for aria-labelledby.
 * @param string $title      Section title.
 * @param string $link_label Optional action link label.
 * @param string $link_url   Optional action link URL.
 * @param string $meta       Optional muted metadata aligned opposite the title.
 */
function section_header(
	string $heading_id,
	string $title,
	string $link_label = '',
	string $link_url = '',
	string $meta = ''
): void {
	?>
	<header class="home-section__header">
		<div class="home-section__heading-row">
			<h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $title ); ?></h2>
			<?php if ( '' !== $link_label && '' !== $link_url ) : ?>
				<a class="home-section__action" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_label ); ?></a>
			<?php elseif ( '' !== $meta ) : ?>
				<p class="home-section__meta"><?php echo esc_html( $meta ); ?></p>
			<?php endif; ?>
		</div>
		<div class="home-ruler" aria-hidden="true"></div>
	</header>
	<?php
}
