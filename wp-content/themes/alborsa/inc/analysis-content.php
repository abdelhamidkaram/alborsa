<?php
/**
 * Read-only presentation helpers for the single analysis page (/tahleel/{slug}/).
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\AnalysisContent;

use Alborsa\Platform\Modules\Editorial\AnalysisPresenter;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the structured plugin presenter payload for a single analysis post.
 *
 * @param \WP_Post $post Current analysis post.
 * @return array{
 *   mentioned_assets: list<array{
 *     id: int,
 *     symbol: string,
 *     name: string,
 *     url: string,
 *     price_fmt: string,
 *     pct_fmt: string,
 *     direction: 'up'|'down'|'flat',
 *     has_quote: bool,
 *     status: string
 *   }>,
 *   assets_note: string,
 *   faqs: list<array{question: string, answer: string}>,
 *   author: array{name: string, initial: string, bio: string, url: string}
 * }
 */
function analysis_payload( \WP_Post $post ): array {
	if ( class_exists( AnalysisPresenter::class ) ) {
		return AnalysisPresenter::from_wordpress()->present( $post );
	}

	$author_id   = (int) $post->post_author;
	$author_name = $author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
	if ( '' === $author_name ) {
		$author_name = __( 'فريق تحرير البورصة', 'alborsa' );
	}

	$initial = function_exists( 'mb_substr' ) ? (string) mb_substr( $author_name, 0, 1, 'UTF-8' ) : substr( $author_name, 0, 1 );

	return array(
		'mentioned_assets' => array(),
		'assets_note'      => __( 'الأسعار متأخرة 15 دقيقة، وموجودة هنا لتكملة التحليل وليس كنصيحة استثمار.', 'alborsa' ),
		'faqs'             => array(),
		'author'           => array(
			'name'    => $author_name,
			'initial' => '' !== $initial ? $initial : 'ب',
			'bio'     => $author_id > 0 ? trim( (string) get_the_author_meta( 'description', $author_id ) ) : '',
			'url'     => $author_id > 0 ? (string) get_author_posts_url( $author_id ) : '',
		),
	);
}

/**
 * Add deterministic anchor IDs to H2 headings in rendered analysis content
 * and collect section entries for the mobile quick-jump tab bar.
 *
 * @param string $content Rendered post HTML from `the_content`.
 * @return array{
 *   content: string,
 *   sections: list<array{id: string, label: string, short_label: string}>
 * }
 */
function prepare_content_with_anchors( string $content ): array {
	$html     = new \WP_HTML_Tag_Processor( $content );
	$sections = array();
	$used_ids = array();
	$sequence = 0;

	while ( $html->next_tag() ) {
		if ( 'H2' !== $html->get_tag() || $html->is_tag_closer() ) {
			continue;
		}

		++$sequence;
		$existing_id = $html->get_attribute( 'id' );
		$heading_id  = unique_anchor_id( is_string( $existing_id ) ? $existing_id : '', $sequence, $used_ids );

		$used_ids[ $heading_id ] = true;
		$html->set_attribute( 'id', $heading_id );
		$html->add_class( 'alb-an-heading' );

		$heading_text = read_heading_text( $html );
		if ( '' !== $heading_text ) {
			$sections[] = array(
				'id'          => $heading_id,
				'label'       => $heading_text,
				'short_label' => concise_tab_label( $heading_text ),
			);
		}
	}

	return array(
		'content'  => $html->get_updated_html(),
		'sections' => $sections,
	);
}

/**
 * Read visible text inside an H2 element without modifying it.
 *
 * @param \WP_HTML_Tag_Processor $html Processor positioned at an opening H2 tag.
 */
function read_heading_text( \WP_HTML_Tag_Processor $html ): string {
	$text = '';

	while ( $html->next_token() ) {
		if ( 'H2' === $html->get_tag() && $html->is_tag_closer() ) {
			break;
		}

		if ( '#text' === $html->get_token_type() ) {
			$text .= $html->get_modifiable_text();
		}
	}

	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '/[\s\p{Z}]+/u', ' ', wp_strip_all_tags( $text ) ) ?? '';

	return trim( $text );
}

/**
 * Preserve a valid author-provided anchor or build a deterministic fallback.
 *
 * @param string              $candidate Existing id attribute value.
 * @param int                 $sequence  One-based H2 index.
 * @param array<string, true> $used_ids  Previously assigned anchors.
 */
function unique_anchor_id( string $candidate, int $sequence, array $used_ids ): string {
	$candidate = trim( $candidate );
	$is_valid  = '' !== $candidate && 1 === preg_match( '/\A[^\s"\'<>`#%]+\z/u', $candidate );
	$base      = $is_valid ? $candidate : 'alb-an-sec-' . $sequence;
	$anchor    = $base;
	$suffix    = 2;

	while ( isset( $used_ids[ $anchor ] ) ) {
		$anchor = $base . '-' . $suffix;
		++$suffix;
	}

	return $anchor;
}

/**
 * Derive a concise label for mobile horizontal jump tabs (1–2 short words).
 *
 * @param string $heading Full heading text.
 */
function concise_tab_label( string $heading ): string {
	$clean = trim( preg_replace( '/[\s\p{Z}]+/u', ' ', $heading ) ?? '' );
	if ( '' === $clean ) {
		return '';
	}

	$words = explode( ' ', $clean );
	if ( count( $words ) <= 1 ) {
		return $clean;
	}

	$first = $words[0];
	$len   = function_exists( 'mb_strlen' ) ? mb_strlen( $clean, 'UTF-8' ) : strlen( $clean );
	if ( $len <= 14 ) {
		return $clean;
	}

	return $first;
}

/**
 * Return up to 3 related analyses (preferring shared topics, then recent analyses/news).
 *
 * @param \WP_Post $post  Current analysis post.
 * @param int      $limit Maximum number of cards (1..6).
 * @return list<\WP_Post>
 */
function related_analyses( \WP_Post $post, int $limit = 3 ): array {
	$limit      = min( 6, max( 1, $limit ) );
	$post_types = post_type_exists( 'alb_analysis' ) ? array( 'alb_analysis' ) : array( 'post' );
	$term_ids   = taxonomy_exists( 'alb_topic' )
		? wp_get_object_terms( $post->ID, 'alb_topic', array( 'fields' => 'ids' ) )
		: array();

	$collected = array();
	$exclude   = array( $post->ID );

	if ( is_array( $term_ids ) && array() !== $term_ids ) {
		$topic_query = new \WP_Query(
			array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'post__not_in'           => $exclude,
				'posts_per_page'         => $limit,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded related-posts lookup on shared editorial topic.
				'tax_query'              => array(
					array(
						'taxonomy' => 'alb_topic',
						'field'    => 'term_id',
						'terms'    => array_map( 'absint', $term_ids ),
					),
				),
			)
		);

		foreach ( $topic_query->posts as $candidate ) {
			if ( $candidate instanceof \WP_Post ) {
				$collected[] = $candidate;
				$exclude[]   = $candidate->ID;
			}
		}
	}

	if ( count( $collected ) < $limit ) {
		$fallback_types = post_type_exists( 'alb_analysis' ) ? array( 'alb_analysis', 'post' ) : array( 'post' );
		$fallback_query = new \WP_Query(
			array(
				'post_type'              => $fallback_types,
				'post_status'            => 'publish',
				'post__not_in'           => $exclude,
				'posts_per_page'         => $limit - count( $collected ),
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => true,
			)
		);

		foreach ( $fallback_query->posts as $candidate ) {
			if ( $candidate instanceof \WP_Post ) {
				$collected[] = $candidate;
			}
		}
	}

	return array_slice( $collected, 0, $limit );
}

/**
 * Return the primary topic badge label for a related card.
 *
 * @param \WP_Post $post Related post object.
 */
function related_badge_label( \WP_Post $post ): string {
	if ( taxonomy_exists( 'alb_topic' ) ) {
		$terms = get_the_terms( $post, 'alb_topic' );
		if ( is_array( $terms ) && isset( $terms[0] ) && $terms[0] instanceof \WP_Term ) {
			return $terms[0]->name;
		}
	}

	return 'alb_analysis' === $post->post_type
		? __( 'تحليل', 'alborsa' )
		: __( 'أخبار', 'alborsa' );
}
