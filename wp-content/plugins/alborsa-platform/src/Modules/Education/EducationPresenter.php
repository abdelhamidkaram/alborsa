<?php
/**
 * Read-only presentation builder for Education Hub, Track, Level, and Lesson views.
 *
 * Composes published alb_guide posts, alb_guide_track and alb_guide_level taxonomies,
 * and alb_glossary terms cleanly without exposing internal storage or executing
 * external requests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialMeta;
use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class EducationPresenter {
	private const MAX_LESSONS  = 200;
	private const MAX_GLOSSARY = 200;

	private GuideMeta $guide_meta;
	private GuideTaxonomyMeta $taxonomy_meta;
	private GlossaryMeta $glossary_meta;

	public function __construct(
		?GuideMeta $guide_meta = null,
		?GuideTaxonomyMeta $taxonomy_meta = null,
		?GlossaryMeta $glossary_meta = null
	) {
		$this->guide_meta    = $guide_meta ?? new GuideMeta();
		$this->taxonomy_meta = $taxonomy_meta ?? new GuideTaxonomyMeta();
		$this->glossary_meta = $glossary_meta ?? new GlossaryMeta();
	}

	public static function from_wordpress(): self {
		return new self( new GuideMeta(), new GuideTaxonomyMeta(), new GlossaryMeta() );
	}

	/**
	 * Build the Education Hub (/taleem/) context from published WordPress entities.
	 *
	 * @return array{
	 *   has_content: bool,
	 *   start_url: string,
	 *   levels: list<array{id: int, slug: string, name: string, description: string, bars: int, lesson_count: int, total_minutes: int, url: string}>,
	 *   tracks: list<array{id: int, slug: string, name: string, description: string, icon: string, lesson_count: int, total_minutes: int, url: string}>,
	 *   glossary: list<array{id: int, title: string, en_term: string, definition: string, letter: string}>,
	 *   glossary_letters: list<string>,
	 *   videos: list<array{id: int, title: string, track_name: string, duration: string, video_url: string, embed_url: string, lesson_url: string, thumbnail_url: string}>
	 * }
	 */
	public function hub_context(): array {
		$lessons  = $this->published_lessons();
		$levels   = $this->present_levels( $lessons );
		$tracks   = $this->present_tracks( $lessons );
		$glossary = $this->present_glossary();
		$videos   = $this->extract_videos( $lessons );

		$letters = array();
		foreach ( $glossary as $item ) {
			if ( '' !== $item['letter'] && ! in_array( $item['letter'], $letters, true ) ) {
				$letters[] = $item['letter'];
			}
		}

		$start_url = '';
		if ( array() !== $levels && '' !== $levels[0]['url'] ) {
			$start_url = $levels[0]['url'];
		} elseif ( array() !== $tracks && '' !== $tracks[0]['url'] ) {
			$start_url = $tracks[0]['url'];
		} elseif ( array() !== $lessons ) {
			$first_link = get_permalink( $lessons[0] );
			$start_url  = is_string( $first_link ) ? $first_link : '';
		}

		return array(
			'has_content'      => array() !== $lessons || array() !== $tracks || array() !== $glossary,
			'start_url'        => $start_url,
			'levels'           => $levels,
			'tracks'           => $tracks,
			'glossary'         => $glossary,
			'glossary_letters' => $letters,
			'videos'           => $videos,
		);
	}

	/**
	 * Build the Track / Topic archive (/taleem/track/{slug}/) context.
	 *
	 * @return array{
	 *   term_id: int,
	 *   slug: string,
	 *   title: string,
	 *   description: string,
	 *   total_lessons: int,
	 *   total_minutes: int,
	 *   lesson_ids: list<int>,
	 *   stages: list<array{
	 *     key: string,
	 *     title: string,
	 *     bars: int,
	 *     lesson_count: int,
	 *     total_minutes: int,
	 *     lessons: list<array{id: int, number: int, title: string, summary: string, read_minutes: int, url: string}>
	 *   }>
	 * }
	 */
	public function track_context( \WP_Term $track ): array {
		$lessons = $this->published_lessons(
			array(
				array(
					'taxonomy' => EditorialModule::GUIDE_TRACK_TAXONOMY,
					'field'    => 'term_id',
					'terms'    => array( $track->term_id ),
				),
			)
		);

		$ordered_levels = $this->ordered_terms( EditorialModule::GUIDE_LEVEL_TAXONOMY );
		$stage_buckets  = array();
		$assigned_ids   = array();

		$stage_ordinals = array(
			1 => __( 'المرحلة الأولى', 'alborsa-platform' ),
			2 => __( 'المرحلة الثانية', 'alborsa-platform' ),
			3 => __( 'المرحلة الثالثة', 'alborsa-platform' ),
			4 => __( 'المرحلة الرابعة', 'alborsa-platform' ),
		);

		$stage_index = 0;
		foreach ( $ordered_levels as $level ) {
			$level_lessons = array();
			foreach ( $lessons as $lesson ) {
				if ( $this->post_has_term( $lesson->ID, EditorialModule::GUIDE_LEVEL_TAXONOMY, $level->term_id ) ) {
					$level_lessons[]            = $lesson;
					$assigned_ids[ $lesson->ID ] = true;
				}
			}

			if ( array() === $level_lessons ) {
				continue;
			}

			++$stage_index;
			$ordinal = $stage_ordinals[ $stage_index ] ?? sprintf(
				/* translators: %d: stage number. */
				__( 'المرحلة %d', 'alborsa-platform' ),
				$stage_index
			);
			$stage_buckets[] = array(
				'key'     => $level->slug,
				'title'   => $ordinal . ': ' . $level->name,
				'bars'    => $this->level_bars( $level, $stage_index ),
				'lessons' => $level_lessons,
			);
		}

		$ungrouped = array();
		foreach ( $lessons as $lesson ) {
			if ( ! isset( $assigned_ids[ $lesson->ID ] ) ) {
				$ungrouped[] = $lesson;
			}
		}

		if ( array() !== $ungrouped ) {
			$stage_buckets[] = array(
				'key'     => 'general',
				'title'   => array() === $stage_buckets ? $track->name : __( 'دروس إضافية', 'alborsa-platform' ),
				'bars'    => 1,
				'lessons' => $ungrouped,
			);
		}

		return $this->finalize_stage_listing( $track, $stage_buckets );
	}

	/**
	 * Build the Level archive (/taleem/level/{slug}/) context.
	 *
	 * @return array{
	 *   term_id: int,
	 *   slug: string,
	 *   title: string,
	 *   description: string,
	 *   total_lessons: int,
	 *   total_minutes: int,
	 *   lesson_ids: list<int>,
	 *   stages: list<array{
	 *     key: string,
	 *     title: string,
	 *     bars: int,
	 *     lesson_count: int,
	 *     total_minutes: int,
	 *     lessons: list<array{id: int, number: int, title: string, summary: string, read_minutes: int, url: string}>
	 *   }>
	 * }
	 */
	public function level_context( \WP_Term $level ): array {
		$lessons = $this->published_lessons(
			array(
				array(
					'taxonomy' => EditorialModule::GUIDE_LEVEL_TAXONOMY,
					'field'    => 'term_id',
					'terms'    => array( $level->term_id ),
				),
			)
		);

		$ordered_tracks = $this->ordered_terms( EditorialModule::GUIDE_TRACK_TAXONOMY );
		$bars           = $this->level_bars( $level, 1 );
		$stage_buckets  = array();
		$assigned_ids   = array();

		foreach ( $ordered_tracks as $track ) {
			$track_lessons = array();
			foreach ( $lessons as $lesson ) {
				if ( $this->post_has_term( $lesson->ID, EditorialModule::GUIDE_TRACK_TAXONOMY, $track->term_id ) ) {
					$track_lessons[]             = $lesson;
					$assigned_ids[ $lesson->ID ] = true;
				}
			}

			if ( array() === $track_lessons ) {
				continue;
			}

			$stage_buckets[] = array(
				'key'     => $track->slug,
				'title'   => $track->name,
				'bars'    => $bars,
				'lessons' => $track_lessons,
			);
		}

		$ungrouped = array();
		foreach ( $lessons as $lesson ) {
			if ( ! isset( $assigned_ids[ $lesson->ID ] ) ) {
				$ungrouped[] = $lesson;
			}
		}

		if ( array() !== $ungrouped ) {
			$stage_buckets[] = array(
				'key'     => 'general',
				'title'   => $level->name,
				'bars'    => $bars,
				'lessons' => $ungrouped,
			);
		}

		return $this->finalize_stage_listing( $level, $stage_buckets );
	}

	/**
	 * Build the full presentation payload for a single lesson (/taleem/{slug}/).
	 *
	 * @return array{
	 *   id: int,
	 *   title: string,
	 *   dek: string,
	 *   level: array{name: string, slug: string, bars: int, url: string},
	 *   track: array{name: string, slug: string, url: string},
	 *   author: array{name: string, initial: string},
	 *   reviewed_date: string,
	 *   read_minutes: int,
	 *   video_minutes: int,
	 *   stage: array{
	 *     position: int,
	 *     total: int,
	 *     label: string,
	 *     steps: list<array{id: int, number: int, title: string, url: string, is_current: bool}>
	 *   },
	 *   outcomes: list<string>,
	 *   example: array{
	 *     title: string,
	 *     headline_label: string,
	 *     headline_value: string,
	 *     headline_unit: string,
	 *     headline_pct: string,
	 *     headline_direction: 'up'|'down'|'flat',
	 *     rows: list<array{label: string, value: string, badge: string, direction: 'up'|'down'|'flat'}>,
	 *     note: string
	 *   },
	 *   glossary: list<array{id: int, title: string, en_term: string, definition: string, letter: string}>,
	 *   video: array{url: string, embed_url: string, duration: string, caption: string, thumbnail_url: string},
	 *   prev_lesson: ?array{id: int, title: string, url: string},
	 *   next_lesson: ?array{id: int, title: string, url: string},
	 *   quiz_coming_soon: bool
	 * }
	 */
	public function lesson_context( \WP_Post $post ): array {
		$level_term = $this->first_term( $post->ID, EditorialModule::GUIDE_LEVEL_TAXONOMY );
		$track_term = $this->first_term( $post->ID, EditorialModule::GUIDE_TRACK_TAXONOMY );

		$level_url = $level_term instanceof \WP_Term ? get_term_link( $level_term ) : '';
		$track_url = $track_term instanceof \WP_Term ? get_term_link( $track_term ) : '';

		$level = array(
			'name' => $level_term instanceof \WP_Term ? $level_term->name : __( 'مبتدئ', 'alborsa-platform' ),
			'slug' => $level_term instanceof \WP_Term ? $level_term->slug : '',
			'bars' => $level_term instanceof \WP_Term ? $this->level_bars( $level_term, 1 ) : 1,
			'url'  => is_string( $level_url ) ? $level_url : '',
		);

		$track = array(
			'name' => $track_term instanceof \WP_Term ? $track_term->name : __( 'التعليم', 'alborsa-platform' ),
			'slug' => $track_term instanceof \WP_Term ? $track_term->slug : '',
			'url'  => is_string( $track_url ) ? $track_url : '',
		);

		$stage_tax_query = array();
		if ( $track_term instanceof \WP_Term ) {
			$stage_tax_query[] = array(
				'taxonomy' => EditorialModule::GUIDE_TRACK_TAXONOMY,
				'field'    => 'term_id',
				'terms'    => array( $track_term->term_id ),
			);
		}
		if ( $level_term instanceof \WP_Term ) {
			$stage_tax_query[] = array(
				'taxonomy' => EditorialModule::GUIDE_LEVEL_TAXONOMY,
				'field'    => 'term_id',
				'terms'    => array( $level_term->term_id ),
			);
		}

		$stage_lessons = $this->published_lessons( $stage_tax_query );
		if ( array() === $stage_lessons ) {
			$stage_lessons = array( $post );
		}

		$steps       = array();
		$position    = 1;
		$prev_lesson = null;
		$next_lesson = null;
		$total       = count( $stage_lessons );

		foreach ( $stage_lessons as $idx => $sibling ) {
			$num        = $idx + 1;
			$is_current = $sibling->ID === $post->ID;
			$sib_url    = get_permalink( $sibling );
			$sib_link   = is_string( $sib_url ) ? $sib_url : '';

			if ( $is_current ) {
				$position = $num;
				if ( $idx > 0 ) {
					$prev_post = $stage_lessons[ $idx - 1 ];
					$prev_url  = get_permalink( $prev_post );
					$prev_lesson = array(
						'id'    => $prev_post->ID,
						'title' => wp_strip_all_tags( (string) get_the_title( $prev_post ) ),
						'url'   => is_string( $prev_url ) ? $prev_url : '',
					);
				}
				if ( $idx + 1 < $total ) {
					$next_post = $stage_lessons[ $idx + 1 ];
					$next_url  = get_permalink( $next_post );
					$next_lesson = array(
						'id'    => $next_post->ID,
						'title' => wp_strip_all_tags( (string) get_the_title( $next_post ) ),
						'url'   => is_string( $next_url ) ? $next_url : '',
					);
				}
			}

			$steps[] = array(
				'id'         => $sibling->ID,
				'number'     => $num,
				'title'      => wp_strip_all_tags( (string) get_the_title( $sibling ) ),
				'url'        => $sib_link,
				'is_current' => $is_current,
			);
		}

		$stage_label = sprintf(
			/* translators: 1: current lesson number, 2: total lessons in stage, 3: level name. */
			__( 'الدرس %1$d من %2$d في مسار %3$s', 'alborsa-platform' ),
			$position,
			$total,
			$level['name']
		);

		$video_url      = $this->guide_meta->sanitize_video_url( get_post_meta( $post->ID, GuideMeta::VIDEO_URL, true ) );
		$video_embed    = GuideMeta::embed_url_from_video_url( $video_url );
		$video_duration = $this->guide_meta->sanitize_duration( get_post_meta( $post->ID, GuideMeta::VIDEO_DURATION, true ) );
		$video_minutes  = (int) get_post_meta( $post->ID, GuideMeta::VIDEO_MINUTES, true );
		$video_caption  = $this->guide_meta->sanitize_textarea( get_post_meta( $post->ID, GuideMeta::VIDEO_CAPTION, true ) );
		if ( 0 === $video_minutes && '' !== $video_duration ) {
			$parts         = explode( ':', $video_duration );
			$video_minutes = max( 1, (int) $parts[0] );
		}

		$thumbnail_url = (string) get_the_post_thumbnail_url( $post->ID, 'large' );

		$author_id   = (int) $post->post_author;
		$author_name = $author_id > 0 ? trim( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
		if ( '' === $author_name ) {
			$author_name = __( 'فريق تحرير البورصة', 'alborsa-platform' );
		}

		$reviewed_raw = (string) get_post_meta( $post->ID, EditorialMeta::LAST_REVIEWED_AT, true );
		$reviewed_ts  = '' !== $reviewed_raw ? strtotime( $reviewed_raw ) : false;
		$reviewed     = false !== $reviewed_ts
			? wp_date( 'j F Y', $reviewed_ts )
			: (string) get_the_modified_date( 'j F Y', $post );

		$dek = trim( (string) $post->post_excerpt );
		if ( '' === $dek ) {
			$dek = $this->guide_meta->sanitize_textarea( get_post_meta( $post->ID, GuideMeta::SUMMARY, true ) );
		}

		return array(
			'id'               => $post->ID,
			'title'            => wp_strip_all_tags( (string) get_the_title( $post ) ),
			'dek'              => $dek,
			'level'            => $level,
			'track'            => $track,
			'author'           => array(
				'name'    => $author_name,
				'initial' => $this->first_letter( $author_name ),
			),
			'reviewed_date'    => is_string( $reviewed ) ? $reviewed : '',
			'read_minutes'     => $this->lesson_read_minutes( $post ),
			'video_minutes'    => $video_minutes,
			'stage'            => array(
				'position' => $position,
				'total'    => $total,
				'label'    => $stage_label,
				'steps'    => $steps,
			),
			'outcomes'         => $this->guide_meta->sanitize_outcomes( get_post_meta( $post->ID, GuideMeta::OUTCOMES, true ) ),
			'example'          => $this->guide_meta->sanitize_example( get_post_meta( $post->ID, GuideMeta::EXAMPLE, true ) ),
			'glossary'         => $this->present_glossary_by_ids(
				$this->guide_meta->sanitize_glossary_ids( get_post_meta( $post->ID, GuideMeta::GLOSSARY_IDS, true ) )
			),
			'video'            => array(
				'url'           => $video_url,
				'embed_url'     => $video_embed,
				'duration'      => $video_duration,
				'caption'       => $video_caption,
				'thumbnail_url' => $thumbnail_url,
			),
			'prev_lesson'      => $prev_lesson,
			'next_lesson'      => $next_lesson,
			'quiz_coming_soon' => true,
		);
	}

	/**
	 * @param list<array<string, mixed>> $tax_query Optional taxonomy filter clauses.
	 * @return list<\WP_Post>
	 */
	private function published_lessons( array $tax_query = array() ): array {
		$args = array(
			'post_type'              => EditorialModule::GUIDE_POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => self::MAX_LESSONS,
			'orderby'                => 'date',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		if ( array() !== $tax_query ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded taxonomy filter for education tracks/levels.
			$args['tax_query'] = $tax_query;
		}

		$posts = get_posts( $args );
		$list  = array();
		foreach ( $posts as $item ) {
			if ( $item instanceof \WP_Post ) {
				$list[] = $item;
			}
		}

		usort(
			$list,
			static function ( \WP_Post $a, \WP_Post $b ): int {
				$order_a = (int) get_post_meta( $a->ID, GuideMeta::ORDER, true );
				$order_b = (int) get_post_meta( $b->ID, GuideMeta::ORDER, true );

				$effective_a = $order_a > 0 ? $order_a : 999999;
				$effective_b = $order_b > 0 ? $order_b : 999999;

				if ( $effective_a !== $effective_b ) {
					return $effective_a <=> $effective_b;
				}

				return $a->ID <=> $b->ID;
			}
		);

		return $list;
	}

	/**
	 * @return list<\WP_Term>
	 */
	private function ordered_terms( string $taxonomy ): array {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 50,
			)
		);

		if ( ! is_array( $terms ) ) {
			return array();
		}

		$valid = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$valid[] = $term;
			}
		}

		usort(
			$valid,
			static function ( \WP_Term $a, \WP_Term $b ): int {
				$order_a = (int) get_term_meta( $a->term_id, GuideTaxonomyMeta::ORDER, true );
				$order_b = (int) get_term_meta( $b->term_id, GuideTaxonomyMeta::ORDER, true );

				$effective_a = $order_a > 0 ? $order_a : 9999;
				$effective_b = $order_b > 0 ? $order_b : 9999;

				if ( $effective_a !== $effective_b ) {
					return $effective_a <=> $effective_b;
				}

				return $a->term_id <=> $b->term_id;
			}
		);

		return $valid;
	}

	/**
	 * @param list<\WP_Post> $lessons All published lessons.
	 * @return list<array{id: int, slug: string, name: string, description: string, bars: int, lesson_count: int, total_minutes: int, url: string}>
	 */
	private function present_levels( array $lessons ): array {
		$terms = $this->ordered_terms( EditorialModule::GUIDE_LEVEL_TAXONOMY );
		$items = array();

		foreach ( $terms as $idx => $term ) {
			$count   = 0;
			$minutes = 0;

			foreach ( $lessons as $lesson ) {
				if ( $this->post_has_term( $lesson->ID, EditorialModule::GUIDE_LEVEL_TAXONOMY, $term->term_id ) ) {
					++$count;
					$minutes += $this->lesson_read_minutes( $lesson );
				}
			}

			$link = get_term_link( $term );

			$items[] = array(
				'id'            => $term->term_id,
				'slug'          => $term->slug,
				'name'          => $term->name,
				'description'   => $this->term_description( $term ),
				'bars'          => $this->level_bars( $term, $idx + 1 ),
				'lesson_count'  => $count,
				'total_minutes' => $minutes,
				'url'           => is_string( $link ) ? $link : '',
			);
		}

		return $items;
	}

	/**
	 * @param list<\WP_Post> $lessons All published lessons.
	 * @return list<array{id: int, slug: string, name: string, description: string, icon: string, lesson_count: int, total_minutes: int, url: string}>
	 */
	private function present_tracks( array $lessons ): array {
		$terms = $this->ordered_terms( EditorialModule::GUIDE_TRACK_TAXONOMY );
		$items = array();

		foreach ( $terms as $term ) {
			$count   = 0;
			$minutes = 0;

			foreach ( $lessons as $lesson ) {
				if ( $this->post_has_term( $lesson->ID, EditorialModule::GUIDE_TRACK_TAXONOMY, $term->term_id ) ) {
					++$count;
					$minutes += $this->lesson_read_minutes( $lesson );
				}
			}

			$link = get_term_link( $term );

			$items[] = array(
				'id'            => $term->term_id,
				'slug'          => $term->slug,
				'name'          => $term->name,
				'description'   => $this->term_description( $term ),
				'icon'          => $this->taxonomy_meta->sanitize_icon( get_term_meta( $term->term_id, GuideTaxonomyMeta::ICON, true ) ),
				'lesson_count'  => $count,
				'total_minutes' => $minutes,
				'url'           => is_string( $link ) ? $link : '',
			);
		}

		return $items;
	}

	/**
	 * @return list<array{id: int, title: string, en_term: string, definition: string, letter: string}>
	 */
	private function present_glossary(): array {
		if ( ! post_type_exists( EducationModule::GLOSSARY_POST_TYPE ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => EducationModule::GLOSSARY_POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => self::MAX_GLOSSARY,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		return $this->format_glossary_posts( $posts );
	}

	/**
	 * @param list<int> $ids Selected glossary post IDs.
	 * @return list<array{id: int, title: string, en_term: string, definition: string, letter: string}>
	 */
	private function present_glossary_by_ids( array $ids ): array {
		if ( array() === $ids || ! post_type_exists( EducationModule::GLOSSARY_POST_TYPE ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'              => EducationModule::GLOSSARY_POST_TYPE,
				'post_status'            => 'publish',
				'post__in'               => $ids,
				'posts_per_page'         => count( $ids ),
				'orderby'                => 'post__in',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		return $this->format_glossary_posts( $posts );
	}

	/**
	 * @param array<int, mixed> $posts Raw post list.
	 * @return list<array{id: int, title: string, en_term: string, definition: string, letter: string}>
	 */
	private function format_glossary_posts( array $posts ): array {
		$items = array();
		foreach ( $posts as $item ) {
			if ( ! $item instanceof \WP_Post ) {
				continue;
			}
			$title   = wp_strip_all_tags( (string) get_the_title( $item ) );
			$en_term = $this->glossary_meta->sanitize_en_term( get_post_meta( $item->ID, GlossaryMeta::EN_TERM, true ) );
			$letter  = $this->glossary_meta->sanitize_letter( get_post_meta( $item->ID, GlossaryMeta::LETTER, true ) );
			if ( '' === $letter ) {
				$letter = GlossaryMeta::normalize_letter( $title );
			}

			$definition = trim( (string) $item->post_excerpt );
			if ( '' === $definition ) {
				$definition = trim( wp_strip_all_tags( (string) $item->post_content ) );
			}

			$items[] = array(
				'id'         => $item->ID,
				'title'      => $title,
				'en_term'    => $en_term,
				'definition' => $definition,
				'letter'     => $letter,
			);
		}

		return $items;
	}

	/**
	 * Extract video items from published lessons that have a validated video URL.
	 *
	 * @param list<\WP_Post> $lessons Published lessons.
	 * @return list<array{id: int, title: string, track_name: string, duration: string, video_url: string, embed_url: string, lesson_url: string, thumbnail_url: string}>
	 */
	private function extract_videos( array $lessons ): array {
		$videos = array();
		foreach ( $lessons as $lesson ) {
			$video_url = $this->guide_meta->sanitize_video_url( get_post_meta( $lesson->ID, GuideMeta::VIDEO_URL, true ) );
			if ( '' === $video_url ) {
				continue;
			}

			$embed_url = GuideMeta::embed_url_from_video_url( $video_url );
			if ( '' === $embed_url ) {
				continue;
			}

			$video_title = $this->guide_meta->sanitize_text( get_post_meta( $lesson->ID, GuideMeta::VIDEO_TITLE, true ) );
			$duration    = $this->guide_meta->sanitize_duration( get_post_meta( $lesson->ID, GuideMeta::VIDEO_DURATION, true ) );
			$track_term  = $this->first_term( $lesson->ID, EditorialModule::GUIDE_TRACK_TAXONOMY );
			$lesson_url  = get_permalink( $lesson );

			$videos[] = array(
				'id'            => $lesson->ID,
				'title'         => '' !== $video_title ? $video_title : wp_strip_all_tags( (string) get_the_title( $lesson ) ),
				'track_name'    => $track_term instanceof \WP_Term ? $track_term->name : __( 'التعليم', 'alborsa-platform' ),
				'duration'      => '' !== $duration ? $duration : '4:00',
				'video_url'     => $video_url,
				'embed_url'     => $embed_url,
				'lesson_url'    => is_string( $lesson_url ) ? $lesson_url : '',
				'thumbnail_url' => (string) get_the_post_thumbnail_url( $lesson->ID, 'medium_large' ),
			);
		}

		return $videos;
	}

	/**
	 * @param list<array{key: string, title: string, bars: int, lessons: list<\WP_Post>}> $stage_buckets Raw stage groups.
	 * @return array{
	 *   term_id: int,
	 *   slug: string,
	 *   title: string,
	 *   description: string,
	 *   total_lessons: int,
	 *   total_minutes: int,
	 *   lesson_ids: list<int>,
	 *   stages: list<array{
	 *     key: string,
	 *     title: string,
	 *     bars: int,
	 *     lesson_count: int,
	 *     total_minutes: int,
	 *     lessons: list<array{id: int, number: int, title: string, summary: string, read_minutes: int, url: string}>
	 *   }>
	 * }
	 */
	private function finalize_stage_listing( \WP_Term $term, array $stage_buckets ): array {
		$stages        = array();
		$lesson_ids    = array();
		$running_num   = 0;
		$total_minutes = 0;

		foreach ( $stage_buckets as $bucket ) {
			$stage_items   = array();
			$stage_minutes = 0;

			foreach ( $bucket['lessons'] as $lesson ) {
				++$running_num;
				$minutes        = $this->lesson_read_minutes( $lesson );
				$stage_minutes += $minutes;
				$total_minutes += $minutes;
				$lesson_ids[]   = $lesson->ID;

				$summary = $this->guide_meta->sanitize_textarea( get_post_meta( $lesson->ID, GuideMeta::SUMMARY, true ) );
				if ( '' === $summary ) {
					$summary = trim( (string) $lesson->post_excerpt );
				}
				if ( '' === $summary ) {
					$summary = wp_trim_words( wp_strip_all_tags( (string) $lesson->post_content ), 16, '…' );
				}

				$link          = get_permalink( $lesson );
				$stage_items[] = array(
					'id'           => $lesson->ID,
					'number'       => $running_num,
					'title'        => wp_strip_all_tags( (string) get_the_title( $lesson ) ),
					'summary'      => $summary,
					'read_minutes' => $minutes,
					'url'          => is_string( $link ) ? $link : '',
				);
			}

			$stages[] = array(
				'key'           => $bucket['key'],
				'title'         => $bucket['title'],
				'bars'          => $bucket['bars'],
				'lesson_count'  => count( $stage_items ),
				'total_minutes' => $stage_minutes,
				'lessons'       => $stage_items,
			);
		}

		return array(
			'term_id'       => $term->term_id,
			'slug'          => $term->slug,
			'title'         => $term->name,
			'description'   => $this->term_description( $term ),
			'total_lessons' => $running_num,
			'total_minutes' => $total_minutes,
			'lesson_ids'    => $lesson_ids,
			'stages'        => $stages,
		);
	}

	private function lesson_read_minutes( \WP_Post $post ): int {
		$stored = (int) get_post_meta( $post->ID, GuideMeta::READ_MINUTES, true );
		if ( $stored > 0 ) {
			return $stored;
		}

		$plain = trim( wp_strip_all_tags( (string) $post->post_content ) );
		if ( '' === $plain ) {
			return 5;
		}

		$words = preg_split( '/\s+/u', $plain );
		$count = is_array( $words ) ? count( $words ) : 0;

		return max( 3, (int) ceil( $count / 180 ) );
	}

	private function level_bars( \WP_Term $term, int $fallback ): int {
		$raw = get_term_meta( $term->term_id, GuideTaxonomyMeta::BARS, true );
		if ( is_scalar( $raw ) && (int) $raw > 0 ) {
			return $this->taxonomy_meta->sanitize_bars( $raw );
		}

		return max( 1, min( 3, $fallback ) );
	}

	private function term_description( \WP_Term $term ): string {
		$short = $this->taxonomy_meta->sanitize_short_desc( get_term_meta( $term->term_id, GuideTaxonomyMeta::SHORT_DESC, true ) );

		return '' !== $short ? $short : trim( $term->description );
	}

	private function post_has_term( int $post_id, string $taxonomy, int $term_id ): bool {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return false;
		}

		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term && $term->term_id === $term_id ) {
				return true;
			}
		}

		return false;
	}

	private function first_term( int $post_id, string $taxonomy ): ?\WP_Term {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return null;
		}

		$terms = get_the_terms( $post_id, $taxonomy );
		if ( is_array( $terms ) && isset( $terms[0] ) && $terms[0] instanceof \WP_Term ) {
			return $terms[0];
		}

		return null;
	}

	private function first_letter( string $name ): string {
		$trimmed = trim( $name );
		if ( '' === $trimmed ) {
			return 'ب';
		}

		return function_exists( 'mb_substr' ) ? (string) mb_substr( $trimmed, 0, 1, 'UTF-8' ) : substr( $trimmed, 0, 1 );
	}
}
