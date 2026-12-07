<?php
/**
 * Presentation helpers for Education Hub, Track, Level, and Lesson views.
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\EducationContent;

use Alborsa\Platform\Modules\Education\EducationPresenter;
use function Alborsa\Theme\Fixtures\education_hub_preview;
use function Alborsa\Theme\Fixtures\education_lesson_preview;
use function Alborsa\Theme\Fixtures\education_track_preview;
use function Alborsa\Theme\MarketStatus\preview_enabled;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve Education Hub context (live WordPress data with preview fallback).
 *
 * @return array<string, mixed>
 */
function hub_payload(): array {
	$archive_url = post_type_archive_url( 'alb_guide', 'taleem' );

	if ( class_exists( EducationPresenter::class ) ) {
		$live = EducationPresenter::from_wordpress()->hub_context();
		if ( ! empty( $live['has_content'] ) ) {
			$live['is_preview'] = false;

			return $live;
		}
	}

	if ( preview_enabled() ) {
		require_once ALBORSA_THEME_PATH . '/inc/fixtures/education-preview.php';

		return education_hub_preview( $archive_url );
	}

	return array(
		'is_preview'       => false,
		'has_content'      => false,
		'start_url'        => $archive_url,
		'levels'           => array(),
		'tracks'           => array(),
		'glossary'         => array(),
		'glossary_letters' => array(),
		'videos'           => array(),
	);
}

/**
 * Resolve Track archive context.
 *
 * @return array<string, mixed>
 */
function track_payload( \WP_Term $track ): array {
	if ( class_exists( EducationPresenter::class ) ) {
		$live               = EducationPresenter::from_wordpress()->track_context( $track );
		$live['is_preview'] = false;

		return $live;
	}

	return array(
		'is_preview'    => false,
		'term_id'       => $track->term_id,
		'slug'          => $track->slug,
		'title'         => $track->name,
		'description'   => $track->description,
		'total_lessons' => 0,
		'total_minutes' => 0,
		'lesson_ids'    => array(),
		'stages'        => array(),
	);
}

/**
 * Resolve Level archive context.
 *
 * @return array<string, mixed>
 */
function level_payload( \WP_Term $level ): array {
	if ( class_exists( EducationPresenter::class ) ) {
		$live               = EducationPresenter::from_wordpress()->level_context( $level );
		$live['is_preview'] = false;

		return $live;
	}

	return array(
		'is_preview'    => false,
		'term_id'       => $level->term_id,
		'slug'          => $level->slug,
		'title'         => $level->name,
		'description'   => $level->description,
		'total_lessons' => 0,
		'total_minutes' => 0,
		'lesson_ids'    => array(),
		'stages'        => array(),
	);
}

/**
 * Resolve single lesson context.
 *
 * @return array<string, mixed>
 */
function lesson_payload( \WP_Post $post ): array {
	if ( class_exists( EducationPresenter::class ) ) {
		$live               = EducationPresenter::from_wordpress()->lesson_context( $post );
		$live['is_preview'] = false;

		return $live;
	}

	return array(
		'is_preview'       => false,
		'id'               => $post->ID,
		'title'            => get_the_title( $post ),
		'dek'              => get_the_excerpt( $post ),
		'level'            => array(
			'name' => __( 'مبتدئ', 'alborsa' ),
			'slug' => '',
			'bars' => 1,
			'url'  => '',
		),
		'track'            => array(
			'name' => __( 'التعليم', 'alborsa' ),
			'slug' => '',
			'url'  => post_type_archive_url( 'alb_guide', 'taleem' ),
		),
		'author'           => array(
			'name'    => __( 'فريق تحرير البورصة', 'alborsa' ),
			'initial' => 'ب',
		),
		'reviewed_date'    => (string) get_the_modified_date( 'j F Y', $post ),
		'read_minutes'     => 6,
		'video_minutes'    => 0,
		'stage'            => array(
			'position' => 1,
			'total'    => 1,
			'label'    => __( 'الدرس 1 من 1', 'alborsa' ),
			'steps'    => array(),
		),
		'outcomes'         => array(),
		'example'          => array(
			'title'              => '',
			'headline_label'     => '',
			'headline_value'     => '',
			'headline_unit'      => '',
			'headline_pct'       => '',
			'headline_direction' => 'flat',
			'rows'               => array(),
			'note'               => '',
		),
		'glossary'         => array(),
		'video'            => array(
			'url'           => '',
			'embed_url'     => '',
			'duration'      => '',
			'caption'       => '',
			'thumbnail_url' => '',
		),
		'prev_lesson'      => null,
		'next_lesson'      => null,
		'quiz_coming_soon' => true,
	);
}

/**
 * Preview-mode track payload (used only when ?preview_track=... is opened in preview mode).
 *
 * @return ?array<string, mixed>
 */
function preview_track_override(): ?array {
	if ( ! preview_enabled() ) {
		return null;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview query parameter.
	$preview_track = isset( $_GET['preview_track'] ) ? sanitize_key( wp_unslash( (string) $_GET['preview_track'] ) ) : '';
	if ( '' === $preview_track ) {
		return null;
	}

	require_once ALBORSA_THEME_PATH . '/inc/fixtures/education-preview.php';

	return education_track_preview( post_type_archive_url( 'alb_guide', 'taleem' ) );
}

/**
 * Preview-mode lesson payload (used only when ?preview_lesson=... is opened in preview mode).
 *
 * @return ?array<string, mixed>
 */
function preview_lesson_override(): ?array {
	if ( ! preview_enabled() ) {
		return null;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview query parameter.
	$preview_lesson = isset( $_GET['preview_lesson'] ) ? sanitize_key( wp_unslash( (string) $_GET['preview_lesson'] ) ) : '';
	if ( '' === $preview_lesson ) {
		return null;
	}

	require_once ALBORSA_THEME_PATH . '/inc/fixtures/education-preview.php';

	return education_lesson_preview( post_type_archive_url( 'alb_guide', 'taleem' ) );
}

/**
 * Inject deterministic IDs and ruler-tick heading classes into lesson H2 tags
 * and collect TOC entries for the sticky «في هذا الدرس» card.
 *
 * @param string $content Rendered HTML body.
 * @return array{content: string, headings: list<array{id: string, label: string}>}
 */
function prepare_lesson_content( string $content ): array {
	$html     = new \WP_HTML_Tag_Processor( $content );
	$headings = array();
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
		$html->add_class( 'alb-edu-heading' );

		$text = read_heading_text( $html );
		if ( '' !== $text ) {
			$headings[] = array(
				'id'    => $heading_id,
				'label' => $text,
			);
		}
	}

	return array(
		'content'  => $html->get_updated_html(),
		'headings' => $headings,
	);
}

/**
 * Read plain text inside an opening H2 tag.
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
 * Preserve safe author-provided anchor or build a deterministic fallback.
 *
 * @param array<string, true> $used_ids Previously used IDs.
 */
function unique_anchor_id( string $candidate, int $sequence, array $used_ids ): string {
	$candidate = trim( $candidate );
	$is_valid  = '' !== $candidate && 1 === preg_match( '/\A[^\s"\'<>`#%]+\z/u', $candidate );
	$base      = $is_valid ? $candidate : 'alb-edu-sec-' . $sequence;
	$anchor    = $base;
	$suffix    = 2;

	while ( isset( $used_ids[ $anchor ] ) ) {
		$anchor = $base . '-' . $suffix;
		++$suffix;
	}

	return $anchor;
}

/**
 * Format Arabic lesson count concisely (1 درس / 2 درسان / 3–10 دروس / 11+ درساً).
 */
function format_lesson_count( int $count ): string {
	if ( 1 === $count ) {
		return __( 'درس واحد', 'alborsa' );
	}
	if ( 2 === $count ) {
		return __( 'درسان', 'alborsa' );
	}
	if ( $count >= 3 && $count <= 10 ) {
		/* translators: %d: lesson count (3-10). */
		return sprintf( __( '%d دروس', 'alborsa' ), $count );
	}

	/* translators: %d: lesson count. */
	return sprintf( __( '%d درساً', 'alborsa' ), $count );
}

/**
 * Format Arabic minutes concisely (1 دقيقة / 2 دقيقتان / 3–10 دقائق / 11+ دقيقة).
 */
function format_minutes( int $minutes ): string {
	if ( 1 === $minutes ) {
		return __( 'دقيقة واحدة', 'alborsa' );
	}
	if ( 2 === $minutes ) {
		return __( 'دقيقتان', 'alborsa' );
	}
	if ( $minutes >= 3 && $minutes <= 10 ) {
		/* translators: %d: minutes (3-10). */
		return sprintf( __( '%d دقائق', 'alborsa' ), $minutes );
	}

	/* translators: %d: minutes. */
	return sprintf( __( '%d دقيقة', 'alborsa' ), $minutes );
}

/**
 * Render the 3-bar level indicator SVG matching Figma.
 */
function level_bars_markup( int $bars, string $extra_class = '' ): string {
	$active = max( 1, min( 3, $bars ) );
	$class  = trim( 'alb-edu-bars ' . $extra_class );

	return sprintf(
		'<span class="%1$s" aria-hidden="true">'
		. '<span class="alb-edu-bars__b alb-edu-bars__b--1 is-active"></span>'
		. '<span class="alb-edu-bars__b alb-edu-bars__b--2%2$s"></span>'
		. '<span class="alb-edu-bars__b alb-edu-bars__b--3%3$s"></span>'
		. '</span>',
		esc_attr( $class ),
		$active >= 2 ? ' is-active' : '',
		$active >= 3 ? ' is-active' : ''
	);
}

/**
 * Render a topic icon SVG matching the Figma topic cards.
 */
function topic_icon_svg( string $icon ): string {
	switch ( $icon ) {
		case 'forex':
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><path d="M4 7h12m0 0-3-3m3 3-3 3M16 13H4m0 0 3-3m-3 3 3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		case 'analysis':
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><path d="M4 15V9m4 6V5m4 10v-4m4 4V7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';
		case 'crypto':
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><path d="M4 14.5 8.5 10l3 2.5L16 6.5m0 0h-3.5M16 6.5V10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		case 'islamic':
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="6.5" stroke="currentColor" stroke-width="1.6"/><path d="M10 6.5v7M7.8 9.2h4.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
		case 'book':
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><path d="M3.5 5.5A2 2 0 0 1 5.5 3.5H10v13H5.5a2 2 0 0 0-2 1.5V5.5Zm13 0a2 2 0 0 0-2-2H10v13h4.5a2 2 0 0 1 2 1.5V5.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
		case 'stocks':
		default:
			return '<svg viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><path d="M3.5 14.5 7.5 10l3 2.5 6-7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="16.5" cy="5.5" r="1.5" fill="currentColor"/></svg>';
	}
}

/**
 * Render the decorative chart poster SVG used on video cards when no custom thumbnail is set.
 */
function video_poster_svg( string $style = 'line' ): string {
	if ( 'bars' === $style ) {
		return '<svg class="alb-edu-video-art" viewBox="0 0 320 180" preserveAspectRatio="none" aria-hidden="true">'
			. '<line x1="0" y1="152" x2="320" y2="152" stroke="rgba(255,255,255,0.16)" stroke-dasharray="4 4"/>'
			. '<rect x="38" y="102" width="44" height="50" rx="2" fill="rgba(227,221,209,0.85)"/>'
			. '<rect x="102" y="72" width="44" height="80" rx="2" fill="rgba(227,221,209,0.5)"/>'
			. '<rect x="166" y="114" width="44" height="38" rx="2" fill="rgba(227,221,209,0.28)"/>'
			. '<rect x="230" y="54" width="44" height="98" rx="2" fill="rgba(227,221,209,0.88)"/>'
			. '</svg>';
	}

	return '<svg class="alb-edu-video-art" viewBox="0 0 320 180" preserveAspectRatio="none" aria-hidden="true">'
		. '<line x1="0" y1="42" x2="320" y2="42" stroke="rgba(255,255,255,0.24)" stroke-dasharray="4 5"/>'
		. '<polyline points="14,158 68,142 112,118 148,130 202,88 242,96 284,42" fill="none" stroke="rgba(255,255,255,0.88)" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>'
		. '<circle cx="284" cy="42" r="4.5" fill="#ffffff"/>'
		. '</svg>';
}

/**
 * Render the Figma numerical example dark card for a lesson.
 *
 * @param array<string, mixed> $example Sanitized example payload.
 */
function render_example_card( array $example ): string {
	$title          = (string) ( $example['title'] ?? '' );
	$headline_label = (string) ( $example['headline_label'] ?? '' );
	$headline_value = (string) ( $example['headline_value'] ?? '' );
	$headline_unit  = (string) ( $example['headline_unit'] ?? '' );
	$headline_pct   = (string) ( $example['headline_pct'] ?? '' );
	$headline_dir   = (string) ( $example['headline_direction'] ?? 'up' );
	$rows           = is_array( $example['rows'] ?? null ) ? $example['rows'] : array();
	$note           = (string) ( $example['note'] ?? '' );

	if ( '' === $title && '' === $headline_value && array() === $rows ) {
		return '';
	}

	ob_start();
	?>
	<section id="alb-edu-example" class="alb-edu-example" aria-labelledby="alb-edu-example-title">
		<?php if ( '' !== $title ) : ?>
			<p id="alb-edu-example-title" class="alb-edu-example__eyebrow"><?php echo esc_html( $title ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $headline_label || '' !== $headline_value ) : ?>
			<div class="alb-edu-example__hero">
				<?php if ( '' !== $headline_label ) : ?>
					<span class="alb-edu-example__hero-label"><?php echo esc_html( $headline_label ); ?></span>
				<?php endif; ?>
				<div class="alb-edu-example__hero-figure">
					<?php if ( '' !== $headline_value ) : ?>
						<strong class="alb-edu-example__hero-val" dir="ltr"><?php echo esc_html( $headline_value ); ?></strong>
					<?php endif; ?>
					<?php if ( '' !== $headline_unit ) : ?>
						<span class="alb-edu-example__hero-unit"><?php echo esc_html( $headline_unit ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $headline_pct ) : ?>
						<span class="alb-edu-example__delta alb-edu-example__delta--<?php echo esc_attr( $headline_dir ); ?>" dir="ltr">
							<?php echo 'down' === $headline_dir ? '▼ ' : ( 'up' === $headline_dir ? '▲ ' : '' ); ?>
							<?php echo esc_html( $headline_pct ); ?>
						</span>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( array() !== $rows ) : ?>
			<dl class="alb-edu-example__rows">
				<?php foreach ( $rows as $row ) : ?>
					<?php
					if ( ! is_array( $row ) ) {
						continue;
					}
					$row_label = (string) ( $row['label'] ?? '' );
					$row_value = (string) ( $row['value'] ?? '' );
					$row_badge = (string) ( $row['badge'] ?? '' );
					$row_dir   = (string) ( $row['direction'] ?? 'flat' );
					?>
					<div class="alb-edu-example__row">
						<dt><?php echo esc_html( $row_label ); ?></dt>
						<dd>
							<span class="alb-edu-example__row-val"><?php echo esc_html( $row_value ); ?></span>
							<?php if ( '' !== $row_badge ) : ?>
								<span class="alb-edu-example__delta alb-edu-example__delta--<?php echo esc_attr( $row_dir ); ?>" dir="ltr">
									<?php echo 'down' === $row_dir ? '▼ ' : ( 'up' === $row_dir ? '▲ ' : '' ); ?>
									<?php echo esc_html( $row_badge ); ?>
								</span>
							<?php endif; ?>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
		<?php endif; ?>

		<?php if ( '' !== $note ) : ?>
			<p class="alb-edu-example__note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>
	</section>
	<?php

	return (string) ob_get_clean();
}
