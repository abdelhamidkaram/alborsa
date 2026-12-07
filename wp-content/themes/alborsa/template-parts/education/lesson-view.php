<?php
/**
 * Single Education Lesson view matching the Figma Lesson frame.
 *
 * Expects $args['lesson'] payload and $args['raw_html'] rendered lesson content.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\EducationContent\format_minutes;
use function Alborsa\Theme\EducationContent\level_bars_markup;
use function Alborsa\Theme\EducationContent\prepare_lesson_content;
use function Alborsa\Theme\EducationContent\render_example_card;
use function Alborsa\Theme\EducationContent\video_poster_svg;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lesson       = is_array( $args['lesson'] ?? null ) ? $args['lesson'] : array();
$raw_html     = (string) ( $args['raw_html'] ?? '' );
$archive_url  = post_type_archive_url( 'alb_guide', 'taleem' );
$lesson_id    = (int) ( $lesson['id'] ?? 0 );
$title        = (string) ( $lesson['title'] ?? '' );
$dek          = (string) ( $lesson['dek'] ?? '' );
$level        = is_array( $lesson['level'] ?? null ) ? $lesson['level'] : array();
$track        = is_array( $lesson['track'] ?? null ) ? $lesson['track'] : array();
$author       = is_array( $lesson['author'] ?? null ) ? $lesson['author'] : array();
$reviewed     = (string) ( $lesson['reviewed_date'] ?? '' );
$read_mins    = (int) ( $lesson['read_minutes'] ?? 6 );
$video_mins   = (int) ( $lesson['video_minutes'] ?? 0 );
$stage        = is_array( $lesson['stage'] ?? null ) ? $lesson['stage'] : array();
$stage_steps  = is_array( $stage['steps'] ?? null ) ? $stage['steps'] : array();
$outcomes     = is_array( $lesson['outcomes'] ?? null ) ? $lesson['outcomes'] : array();
$example      = is_array( $lesson['example'] ?? null ) ? $lesson['example'] : array();
$glossary     = is_array( $lesson['glossary'] ?? null ) ? $lesson['glossary'] : array();
$video        = is_array( $lesson['video'] ?? null ) ? $lesson['video'] : array();
$prev_lesson  = is_array( $lesson['prev_lesson'] ?? null ) ? $lesson['prev_lesson'] : null;
$next_lesson  = is_array( $lesson['next_lesson'] ?? null ) ? $lesson['next_lesson'] : null;
$is_preview   = ! empty( $lesson['is_preview'] );

$prepared      = prepare_lesson_content( $raw_html );
$content_html  = $prepared['content'];
$example_html  = render_example_card( $example );
$has_example   = '' !== $example_html;
$example_slot  = '<!-- ALBORSA_EXAMPLE_SLOT -->';
$example_in_body = $has_example && str_contains( $content_html, $example_slot );

if ( $example_in_body ) {
	$content_html = str_replace( $example_slot, $example_html, $content_html );
}

$has_video = '' !== (string) ( $video['embed_url'] ?? '' ) || '' !== (string) ( $video['duration'] ?? '' );

// Build the «في هذا الدرس» sticky TOC entries matching Figma order.
$toc_items = array();
$h_count   = count( $prepared['headings'] );
foreach ( $prepared['headings'] as $idx => $heading ) {
	$toc_items[] = $heading;
	if ( $has_example && $example_in_body && 1 === $idx ) {
		$toc_items[] = array(
			'id'    => 'alb-edu-example',
			'label' => __( 'مثال بالأرقام', 'alborsa' ),
		);
	}
}
if ( $has_example && ( ! $example_in_body || $h_count < 2 ) ) {
	$toc_items[] = array(
		'id'    => 'alb-edu-example',
		'label' => __( 'مثال بالأرقام', 'alborsa' ),
	);
}
if ( array() !== $glossary ) {
	$toc_items[] = array(
		'id'    => 'alb-edu-glossary',
		'label' => __( 'مصطلحات الدرس', 'alborsa' ),
	);
}
if ( $has_video ) {
	$toc_items[] = array(
		'id'    => 'alb-edu-video',
		'label' => __( 'شاهد الشرح', 'alborsa' ),
	);
}
$toc_items[] = array(
	'id'    => 'alb-edu-quiz',
	'label' => __( 'اختبر فهمك', 'alborsa' ),
);

$time_summary = $video_mins > 0
	? sprintf(
		/* translators: 1: read minutes label, 2: video minutes label. */
		__( 'قراءة %1$s وفيديو %2$s', 'alborsa' ),
		format_minutes( $read_mins ),
		format_minutes( $video_mins )
	)
	: sprintf(
		/* translators: %s: read minutes label. */
		__( 'قراءة %s', 'alborsa' ),
		format_minutes( $read_mins )
	);

$track_url  = '' !== (string) ( $track['url'] ?? '' ) ? (string) $track['url'] : $archive_url;
$track_name = (string) ( $track['name'] ?? __( 'التعليم', 'alborsa' ) );
?>
<div class="alb-edu-page alb-edu-page--lesson" data-alb-edu-root="lesson" data-lesson-id="<?php echo esc_attr( (string) $lesson_id ); ?>">
	<div class="site-container alb-edu-shell">
		<nav class="alb-edu-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'التعليم', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<a href="<?php echo esc_url( $track_url ); ?>"><?php echo esc_html( $track_name ); ?></a>
			<span aria-hidden="true">‹</span>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>

		<header class="alb-edu-lesson-hero">
			<div class="alb-edu-lesson-hero__main">
				<div class="alb-edu-lesson-kicker">
					<span class="alb-edu-lesson-kicker__level">
						<?php echo level_bars_markup( (int) ( $level['bars'] ?? 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed escaped span markup. ?>
						<span><?php echo esc_html( (string) ( $level['name'] ?? '' ) ); ?></span>
					</span>
					<span class="alb-edu-lesson-kicker__sep" aria-hidden="true">|</span>
					<a class="alb-edu-lesson-kicker__track" href="<?php echo esc_url( $track_url ); ?>"><?php echo esc_html( $track_name ); ?></a>
				</div>

				<h1 class="alb-edu-lesson-hero__title"><?php echo esc_html( $title ); ?></h1>

				<?php if ( '' !== $dek ) : ?>
					<p class="alb-edu-lesson-hero__dek"><?php echo esc_html( $dek ); ?></p>
				<?php endif; ?>

				<div class="alb-edu-lesson-author">
					<span class="alb-edu-avatar" aria-hidden="true"><?php echo esc_html( (string) ( $author['initial'] ?? 'ب' ) ); ?></span>
					<strong class="alb-edu-lesson-author__name"><?php echo esc_html( (string) ( $author['name'] ?? '' ) ); ?></strong>
					<?php if ( '' !== $reviewed ) : ?>
						<span class="alb-edu-lesson-author__sep" aria-hidden="true">|</span>
						<span class="alb-edu-lesson-author__date">
							<?php
							/* translators: %s: last reviewed date. */
							echo esc_html( sprintf( __( 'آخر مراجعة: %s', 'alborsa' ), $reviewed ) );
							?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( $is_preview ) : ?>
					<p class="alb-edu-preview-note"><?php esc_html_e( 'بيانات معاينة من التصميم — تُستبدل تلقائياً فور نشر الدروس من لوحة التحكم.', 'alborsa' ); ?></p>
				<?php endif; ?>
			</div>

			<aside class="alb-edu-stage-card" aria-label="<?php esc_attr_e( 'تقدمك في المرحلة', 'alborsa' ); ?>">
				<p class="alb-edu-stage-card__label"><?php echo esc_html( (string) ( $stage['label'] ?? '' ) ); ?></p>

				<?php if ( array() !== $stage_steps ) : ?>
					<ol class="alb-edu-stage-dots">
						<?php foreach ( $stage_steps as $step ) : ?>
							<?php
							$sid         = (int) ( $step['id'] ?? 0 );
							$snum        = (int) ( $step['number'] ?? 1 );
							$stitle      = (string) ( $step['title'] ?? '' );
							$surl        = (string) ( $step['url'] ?? '' );
							$is_cur      = ! empty( $step['is_current'] );
							$dot_classes = 'alb-edu-stage-dot' . ( $is_cur ? ' is-current' : '' );
							?>
							<li>
								<a class="<?php echo esc_attr( $dot_classes ); ?>"
									href="<?php echo esc_url( $surl ); ?>"
									title="<?php echo esc_attr( $stitle ); ?>"
									<?php echo $is_cur ? 'aria-current="step"' : ''; ?>
									data-alb-edu-stage-dot
									data-lesson-id="<?php echo esc_attr( (string) $sid ); ?>">
									<span class="alb-edu-stage-dot__num"><?php echo esc_html( (string) $snum ); ?></span>
									<svg class="alb-edu-stage-dot__check" viewBox="0 0 16 16" width="13" height="13" fill="none" aria-hidden="true"><path d="M3.5 8.2 6.6 11.3 12.6 4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
								</a>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>

				<p class="alb-edu-stage-card__time">
					<svg viewBox="0 0 16 16" width="14" height="14" fill="none" aria-hidden="true"><circle cx="8" cy="8" r="6.25" stroke="currentColor" stroke-width="1.4"/><path d="M8 4.8v3.4l2.2 1.4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
					<span><?php echo esc_html( $time_summary ); ?></span>
				</p>

				<div class="alb-edu-stage-card__actions">
					<button type="button" class="alb-edu-btn alb-edu-btn--light" data-alb-edu-save-lesson data-lesson-id="<?php echo esc_attr( (string) $lesson_id ); ?>" aria-pressed="false">
						<svg viewBox="0 0 16 16" width="14" height="14" fill="none" aria-hidden="true"><path d="M4 2.5h8a.5.5 0 0 1 .5.5v10.5L8 10.7 3.5 13.5V3a.5.5 0 0 1 .5-.5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
						<span data-alb-edu-save-lesson-label><?php esc_html_e( 'احفظ الدرس', 'alborsa' ); ?></span>
					</button>

					<button type="button" class="alb-edu-btn alb-edu-btn--dark-outline" data-alb-edu-share data-share-title="<?php echo esc_attr( $title ); ?>">
						<svg viewBox="0 0 16 16" width="14" height="14" fill="none" aria-hidden="true"><circle cx="12" cy="3.5" r="1.75" stroke="currentColor" stroke-width="1.4"/><circle cx="4" cy="8" r="1.75" stroke="currentColor" stroke-width="1.4"/><circle cx="12" cy="12.5" r="1.75" stroke="currentColor" stroke-width="1.4"/><path d="M5.6 7.1 10.4 4.4M5.6 8.9l4.8 2.7" stroke="currentColor" stroke-width="1.4"/></svg>
						<span><?php esc_html_e( 'شارك', 'alborsa' ); ?></span>
					</button>
				</div>

				<p class="alb-edu-stage-card__feedback" role="status" aria-live="polite" data-alb-edu-lesson-feedback hidden></p>
			</aside>
		</header>

		<div class="alb-edu-lesson-layout">
			<aside class="alb-edu-toc" aria-label="<?php esc_attr_e( 'في هذا الدرس', 'alborsa' ); ?>">
				<div class="alb-edu-toc__card">
					<h2 class="alb-edu-toc__title"><?php esc_html_e( 'في هذا الدرس', 'alborsa' ); ?></h2>
					<nav class="alb-edu-toc__nav">
						<ul>
							<?php foreach ( $toc_items as $idx => $toc_item ) : ?>
								<li>
									<a class="alb-edu-toc__link<?php echo 0 === $idx ? ' is-active' : ''; ?>"
										href="#<?php echo esc_attr( $toc_item['id'] ); ?>"
										data-alb-edu-toc-link="<?php echo esc_attr( $toc_item['id'] ); ?>">
										<?php echo esc_html( $toc_item['label'] ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</nav>
					<a class="alb-edu-toc__all" href="<?php echo esc_url( $track_url ); ?>">
						<?php
						/* translators: %s: track title. */
						echo esc_html( sprintf( __( 'كل دروس %s', 'alborsa' ), $track_name ) );
						?>
					</a>
				</div>
			</aside>

			<article class="alb-edu-lesson-body">
				<?php if ( array() !== $outcomes ) : ?>
					<section class="alb-edu-outcomes" aria-labelledby="alb-edu-outcomes-title">
						<h2 id="alb-edu-outcomes-title" class="alb-edu-outcomes__title"><?php esc_html_e( 'بعد هذا الدرس ستعرف', 'alborsa' ); ?></h2>
						<ul class="alb-edu-outcomes__list">
							<?php foreach ( $outcomes as $outcome ) : ?>
								<li>
									<span class="alb-edu-outcomes__check" aria-hidden="true">✓</span>
									<span><?php echo esc_html( $outcome ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<div class="alb-edu-prose">
					<?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered WordPress post content filtered through the_content. ?>
				</div>

				<?php if ( $has_example && ! $example_in_body ) : ?>
					<?php echo $example_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside render_example_card(). ?>
				<?php endif; ?>

				<?php if ( array() !== $glossary ) : ?>
					<section id="alb-edu-glossary" class="alb-edu-lesson-section" aria-labelledby="alb-edu-glossary-title">
						<div class="alb-edu-section-head alb-edu-section-head--compact">
							<h2 id="alb-edu-glossary-title" class="alb-edu-section-head__title"><?php esc_html_e( 'مصطلحات الدرس', 'alborsa' ); ?></h2>
							<p class="alb-edu-section-head__sub"><?php esc_html_e( 'كل مصطلح بالعربية ومقابله بالإنجليزية كما يظهر في السوق.', 'alborsa' ); ?></p>
						</div>

						<div class="alb-edu-lesson-glossary">
							<?php foreach ( $glossary as $term ) : ?>
								<article class="alb-edu-term-card">
									<header class="alb-edu-term-card__head">
										<h3><?php echo esc_html( (string) ( $term['title'] ?? '' ) ); ?></h3>
										<?php if ( '' !== (string) ( $term['en_term'] ?? '' ) ) : ?>
											<span class="alb-edu-term-card__en" dir="ltr"><?php echo esc_html( (string) $term['en_term'] ); ?></span>
										<?php endif; ?>
									</header>
									<?php if ( '' !== (string) ( $term['definition'] ?? '' ) ) : ?>
										<p class="alb-edu-term-card__def"><?php echo esc_html( (string) $term['definition'] ); ?></p>
									<?php endif; ?>
								</article>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( $has_video ) : ?>
					<section id="alb-edu-video" class="alb-edu-lesson-section" aria-labelledby="alb-edu-video-title">
						<h2 id="alb-edu-video-title" class="alb-edu-section-head__title"><?php esc_html_e( 'شاهد الشرح', 'alborsa' ); ?></h2>

						<div class="alb-edu-video-box" data-alb-edu-video-box data-embed-url="<?php echo esc_url( (string) ( $video['embed_url'] ?? '' ) ); ?>">
							<?php if ( '' !== (string) ( $video['thumbnail_url'] ?? '' ) ) : ?>
								<img class="alb-edu-video-box__img" src="<?php echo esc_url( (string) $video['thumbnail_url'] ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
							<?php else : ?>
								<?php echo video_poster_svg( 'line' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static decorative SVG. ?>
							<?php endif; ?>

							<button type="button" class="alb-edu-play-btn" data-alb-edu-video-play aria-label="<?php esc_attr_e( 'تشغيل فيديو الشرح', 'alborsa' ); ?>">
								<svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M8.5 6.3 18 12l-9.5 5.7V6.3Z"/></svg>
							</button>

							<?php if ( '' !== (string) ( $video['duration'] ?? '' ) ) : ?>
								<span class="alb-edu-video-duration" dir="ltr"><?php echo esc_html( (string) $video['duration'] ); ?></span>
							<?php endif; ?>
						</div>

						<?php if ( '' !== (string) ( $video['caption'] ?? '' ) ) : ?>
							<p class="alb-edu-video-caption"><?php echo esc_html( (string) $video['caption'] ); ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<section id="alb-edu-quiz" class="alb-edu-lesson-section" aria-labelledby="alb-edu-quiz-title">
					<div class="alb-edu-quiz-soon">
						<div class="alb-edu-quiz-soon__head">
							<h2 id="alb-edu-quiz-title" class="alb-edu-section-head__title"><?php esc_html_e( 'اختبر فهمك', 'alborsa' ); ?></h2>
							<span class="alb-edu-soon-pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
						</div>
						<p class="alb-edu-quiz-soon__copy">
							<?php esc_html_e( 'نعمل حالياً على تجهيز أسئلة التقييم التفاعلية القصيرة في نهاية كل درس لمراجعة فهمك خطوة بخطوة، وستتوفر قريباً.', 'alborsa' ); ?>
						</p>
					</div>
				</section>

				<section class="alb-edu-complete-bar" aria-label="<?php esc_attr_e( 'حفظ إتمام الدرس والتنقل', 'alborsa' ); ?>">
					<button type="button" class="alb-edu-btn alb-edu-btn--primary" data-alb-edu-complete-btn data-lesson-id="<?php echo esc_attr( (string) $lesson_id ); ?>" aria-pressed="false">
						<svg viewBox="0 0 16 16" width="16" height="16" fill="none" aria-hidden="true"><path d="M3.5 8.2 6.6 11.3 12.6 4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<span data-alb-edu-complete-label><?php esc_html_e( 'أتممت هذا الدرس', 'alborsa' ); ?></span>
					</button>

					<div class="alb-edu-lesson-nav">
						<?php if ( is_array( $prev_lesson ) && '' !== (string) ( $prev_lesson['url'] ?? '' ) ) : ?>
							<a class="alb-edu-btn alb-edu-btn--outline" href="<?php echo esc_url( (string) $prev_lesson['url'] ); ?>">
								<span>→ <?php esc_html_e( 'الدرس السابق', 'alborsa' ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( is_array( $next_lesson ) && '' !== (string) ( $next_lesson['url'] ?? '' ) ) : ?>
							<a class="alb-edu-btn alb-edu-btn--outline" href="<?php echo esc_url( (string) $next_lesson['url'] ); ?>">
								<span><?php esc_html_e( 'الدرس التالي', 'alborsa' ); ?> ←</span>
							</a>
						<?php endif; ?>
					</div>
				</section>

				<p class="alb-edu-disclaimer"><?php esc_html_e( 'المحتوى للتعليم وليس نصيحة مالية. الأرقام في الأمثلة افتراضية.', 'alborsa' ); ?></p>
			</article>
		</div>
	</div>
</div>
