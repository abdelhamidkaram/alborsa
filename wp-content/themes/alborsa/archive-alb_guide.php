<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT archive hierarchy requires the alb_guide slug.
/**
 * Education Hub (/taleem/) matching the Figma Education Home frame.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\EducationContent\format_lesson_count;
use function Alborsa\Theme\EducationContent\format_minutes;
use function Alborsa\Theme\EducationContent\hub_payload;
use function Alborsa\Theme\EducationContent\level_bars_markup;
use function Alborsa\Theme\EducationContent\preview_lesson_override;
use function Alborsa\Theme\EducationContent\preview_track_override;
use function Alborsa\Theme\EducationContent\topic_icon_svg;
use function Alborsa\Theme\EducationContent\video_poster_svg;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$preview_lesson = preview_lesson_override();
if ( is_array( $preview_lesson ) ) {
	get_template_part(
		'template-parts/education/lesson-view',
		null,
		array(
			'lesson'   => $preview_lesson,
			'raw_html' => (string) ( $preview_lesson['body_html'] ?? '' ),
		)
	);
	get_footer();
	return;
}

$preview_track = preview_track_override();
if ( is_array( $preview_track ) ) {
	get_template_part(
		'template-parts/education/track-view',
		null,
		array(
			'track' => $preview_track,
		)
	);
	get_footer();
	return;
}

$hub        = hub_payload();
$is_preview = ! empty( $hub['is_preview'] );
$start_url  = (string) ( $hub['start_url'] ?? '#' );
$levels     = is_array( $hub['levels'] ?? null ) ? $hub['levels'] : array();
$tracks     = is_array( $hub['tracks'] ?? null ) ? $hub['tracks'] : array();
$glossary   = is_array( $hub['glossary'] ?? null ) ? $hub['glossary'] : array();
$letters    = is_array( $hub['glossary_letters'] ?? null ) ? $hub['glossary_letters'] : array();
$videos     = is_array( $hub['videos'] ?? null ) ? $hub['videos'] : array();

$glossary_total   = count( $glossary );
$glossary_initial = min( 8, $glossary_total );
$videos_per_page  = 4;
$video_pages      = max( 1, (int) ceil( count( $videos ) / $videos_per_page ) );
?>
<div class="alb-edu-page alb-edu-page--hub" data-alb-edu-root="hub">
	<div class="site-container alb-edu-shell">
		<nav class="alb-edu-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<span aria-current="page"><?php esc_html_e( 'التعليم', 'alborsa' ); ?></span>
		</nav>

		<section class="alb-edu-hero" aria-labelledby="alb-edu-hub-title">
			<div class="alb-edu-hero__content">
				<h1 id="alb-edu-hub-title" class="alb-edu-hero__title"><?php esc_html_e( 'التعليم', 'alborsa' ); ?></h1>
				<p class="alb-edu-hero__desc">
					<?php esc_html_e( 'تعلم الاستثمار والتداول بالعربية، خطوة بخطوة. من أول سهم إلى بناء محفظة.', 'alborsa' ); ?>
				</p>
				<div class="alb-edu-hero__actions">
					<a class="alb-edu-btn alb-edu-btn--primary" href="<?php echo esc_url( $start_url ); ?>">
						<?php esc_html_e( 'ابدأ من هنا', 'alborsa' ); ?>
					</a>
					<a class="alb-edu-btn alb-edu-btn--outline" href="#alb-edu-glossary-section" data-alb-edu-focus-glossary>
						<?php esc_html_e( 'ابحث في المسرد', 'alborsa' ); ?>
					</a>
				</div>
				<?php if ( $is_preview ) : ?>
					<p class="alb-edu-preview-note"><?php esc_html_e( 'بيانات معاينة من التصميم — تُستبدل تلقائياً فور نشر الدروس والمصطلحات من لوحة التحكم.', 'alborsa' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( array() !== $levels ) : ?>
				<aside class="alb-edu-tracks-panel" aria-labelledby="alb-edu-paths-title">
					<div class="alb-edu-tracks-panel__head">
						<h2 id="alb-edu-paths-title"><?php esc_html_e( 'مسارات التعلم', 'alborsa' ); ?></h2>
						<span><?php esc_html_e( 'اختر مستواك', 'alborsa' ); ?></span>
					</div>

					<ul class="alb-edu-paths-list">
						<?php foreach ( $levels as $level ) : ?>
							<?php
							$lv_name  = (string) ( $level['name'] ?? '' );
							$lv_desc  = (string) ( $level['description'] ?? '' );
							$lv_bars  = (int) ( $level['bars'] ?? 1 );
							$lv_count = (int) ( $level['lesson_count'] ?? 0 );
							$lv_mins  = (int) ( $level['total_minutes'] ?? 0 );
							$lv_url   = (string) ( $level['url'] ?? '#' );
							?>
							<li>
								<a class="alb-edu-path-row" href="<?php echo esc_url( $lv_url ); ?>">
									<div class="alb-edu-path-row__lead">
										<?php echo level_bars_markup( $lv_bars, 'alb-edu-bars--on-dark alb-edu-bars--lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed escaped span markup. ?>
										<div class="alb-edu-path-row__text">
											<strong><?php echo esc_html( $lv_name ); ?></strong>
											<?php if ( '' !== $lv_desc ) : ?>
												<span><?php echo esc_html( $lv_desc ); ?></span>
											<?php endif; ?>
										</div>
									</div>
									<div class="alb-edu-path-row__meta">
										<span>
											<?php
											echo esc_html(
												sprintf(
													'%1$s · %2$s',
													format_lesson_count( $lv_count ),
													format_minutes( $lv_mins )
												)
											);
											?>
										</span>
										<span class="alb-edu-chevron" aria-hidden="true">‹</span>
									</div>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</aside>
			<?php endif; ?>
		</section>

		<?php if ( array() !== $tracks ) : ?>
			<section class="alb-edu-section" aria-labelledby="alb-edu-topics-title">
				<div class="alb-edu-section-head">
					<h2 id="alb-edu-topics-title" class="alb-edu-section-head__title"><?php esc_html_e( 'المواضيع', 'alborsa' ); ?></h2>
					<span class="alb-edu-section-head__count">
						<?php
						/* translators: %d: number of education topics. */
						echo esc_html( sprintf( __( '%d مواضيع', 'alborsa' ), count( $tracks ) ) );
						?>
					</span>
				</div>
				<div class="alb-edu-ruler" aria-hidden="true"></div>

				<div class="alb-edu-topics-grid">
					<?php foreach ( $tracks as $track ) : ?>
						<?php
						$t_name  = (string) ( $track['name'] ?? '' );
						$t_desc  = (string) ( $track['description'] ?? '' );
						$t_icon  = (string) ( $track['icon'] ?? 'stocks' );
						$t_count = (int) ( $track['lesson_count'] ?? 0 );
						$t_url   = (string) ( $track['url'] ?? '#' );
						?>
						<a class="alb-edu-topic-card" href="<?php echo esc_url( $t_url ); ?>">
							<span class="alb-edu-topic-card__icon" aria-hidden="true">
								<?php echo topic_icon_svg( $t_icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed static SVG icon. ?>
							</span>
							<h3 class="alb-edu-topic-card__title"><?php echo esc_html( $t_name ); ?></h3>
							<?php if ( '' !== $t_desc ) : ?>
								<p class="alb-edu-topic-card__desc"><?php echo esc_html( $t_desc ); ?></p>
							<?php endif; ?>
							<div class="alb-edu-topic-card__foot">
								<span><?php echo esc_html( format_lesson_count( $t_count ) ); ?></span>
								<span class="alb-edu-chevron" aria-hidden="true">‹</span>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( array() !== $glossary ) : ?>
			<section id="alb-edu-glossary-section" class="alb-edu-section" aria-labelledby="alb-edu-glossary-heading" data-alb-edu-glossary data-initial-limit="8">
				<div class="alb-edu-section-head">
					<h2 id="alb-edu-glossary-heading" class="alb-edu-section-head__title"><?php esc_html_e( 'مسرد المصطلحات', 'alborsa' ); ?></h2>
					<span class="alb-edu-section-head__count"><?php esc_html_e( 'كل مصطلح بمقابله الإنجليزي', 'alborsa' ); ?></span>
				</div>
				<div class="alb-edu-ruler" aria-hidden="true"></div>

				<div class="alb-edu-glossary-controls">
					<label class="alb-edu-search">
						<span class="screen-reader-text"><?php esc_html_e( 'ابحث في مسرد المصطلحات', 'alborsa' ); ?></span>
						<svg class="alb-edu-search__icon" viewBox="0 0 20 20" width="16" height="16" fill="none" aria-hidden="true"><circle cx="9" cy="9" r="5.75" stroke="currentColor" stroke-width="1.6"/><path d="m13.5 13.5 3.25 3.25" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
						<input type="search" class="alb-edu-search__input" placeholder="<?php esc_attr_e( 'ابحث بالعربية أو الإنجليزية', 'alborsa' ); ?>" data-alb-edu-glossary-search>
					</label>

					<div class="alb-edu-letters" role="group" aria-label="<?php esc_attr_e( 'تصفية حسب الحرف', 'alborsa' ); ?>">
						<button type="button" class="alb-edu-letter is-active" data-alb-edu-letter="all" aria-pressed="true">
							<?php esc_html_e( 'الكل', 'alborsa' ); ?>
						</button>
						<?php foreach ( $letters as $letter ) : ?>
							<button type="button" class="alb-edu-letter" data-alb-edu-letter="<?php echo esc_attr( $letter ); ?>" aria-pressed="false">
								<?php echo esc_html( $letter ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="alb-edu-glossary-grid" data-alb-edu-glossary-list>
					<?php foreach ( $glossary as $idx => $item ) : ?>
						<?php
						$g_title = (string) ( $item['title'] ?? '' );
						$g_en    = (string) ( $item['en_term'] ?? '' );
						$g_def   = (string) ( $item['definition'] ?? '' );
						$g_let   = (string) ( $item['letter'] ?? '' );
						$hidden  = $idx >= 8;
						?>
						<article class="alb-edu-glossary-item"
							data-alb-edu-glossary-item
							data-letter="<?php echo esc_attr( $g_let ); ?>"
							data-search="<?php echo esc_attr( mb_strtolower( $g_title . ' ' . $g_en . ' ' . $g_def, 'UTF-8' ) ); ?>"
							<?php echo $hidden ? 'hidden' : ''; ?>>
							<header class="alb-edu-glossary-item__head">
								<h3><?php echo esc_html( $g_title ); ?></h3>
								<?php if ( '' !== $g_en ) : ?>
									<span class="alb-edu-glossary-item__en" dir="ltr"><?php echo esc_html( $g_en ); ?></span>
								<?php endif; ?>
							</header>
							<?php if ( '' !== $g_def ) : ?>
								<p class="alb-edu-glossary-item__def"><?php echo esc_html( $g_def ); ?></p>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>

				<p class="alb-edu-empty-inline" data-alb-edu-glossary-empty hidden>
					<?php esc_html_e( 'لا توجد مصطلحات مطابقة للبحث الحالي.', 'alborsa' ); ?>
				</p>

				<div class="alb-edu-glossary-foot">
					<span class="alb-edu-glossary-foot__count" data-alb-edu-glossary-count>
						<?php
						/* translators: 1: visible count, 2: total count. */
						echo esc_html( sprintf( __( 'عرض %1$d من %2$d مصطلحاً', 'alborsa' ), $glossary_initial, $glossary_total ) );
						?>
					</span>
					<?php if ( $glossary_total > 8 ) : ?>
						<button type="button" class="alb-edu-btn alb-edu-btn--outline alb-edu-btn--sm" data-alb-edu-glossary-toggle aria-expanded="false">
							<?php esc_html_e( 'اعرض كل المصطلحات', 'alborsa' ); ?>
						</button>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( array() !== $videos ) : ?>
			<section class="alb-edu-section" aria-labelledby="alb-edu-videos-heading" data-alb-edu-videos data-per-page="<?php echo esc_attr( (string) $videos_per_page ); ?>">
				<div class="alb-edu-section-head">
					<h2 id="alb-edu-videos-heading" class="alb-edu-section-head__title"><?php esc_html_e( 'الفيديوهات', 'alborsa' ); ?></h2>
					<span class="alb-edu-section-head__count"><?php esc_html_e( 'مقاطع عربية قصيرة', 'alborsa' ); ?></span>
				</div>
				<div class="alb-edu-ruler" aria-hidden="true"></div>

				<div class="alb-edu-videos-grid">
					<?php foreach ( $videos as $v_idx => $video ) : ?>
						<?php
						$v_title = (string) ( $video['title'] ?? '' );
						$v_track = (string) ( $video['track_name'] ?? '' );
						$v_dur   = (string) ( $video['duration'] ?? '' );
						$v_embed = (string) ( $video['embed_url'] ?? '' );
						$v_lurl  = (string) ( $video['lesson_url'] ?? '#' );
						$v_thumb = (string) ( $video['thumbnail_url'] ?? '' );
						$v_style = (string) ( $video['chart_style'] ?? ( 0 === $v_idx % 2 ? 'line' : 'bars' ) );
						$v_page  = (int) floor( $v_idx / $videos_per_page ) + 1;
						?>
						<article class="alb-edu-video-card" data-alb-edu-video-card data-page="<?php echo esc_attr( (string) $v_page ); ?>"<?php echo $v_page > 1 ? ' hidden' : ''; ?>>
							<?php if ( '' !== $v_embed ) : ?>
								<button type="button" class="alb-edu-video-thumb" data-alb-edu-open-video data-embed-url="<?php echo esc_url( $v_embed ); ?>" data-video-title="<?php echo esc_attr( $v_title ); ?>" data-lesson-url="<?php echo esc_url( $v_lurl ); ?>">
							<?php else : ?>
								<a class="alb-edu-video-thumb" href="<?php echo esc_url( $v_lurl ); ?>">
							<?php endif; ?>
									<?php if ( '' !== $v_thumb ) : ?>
										<img class="alb-edu-video-thumb__img" src="<?php echo esc_url( $v_thumb ); ?>" alt="<?php echo esc_attr( $v_title ); ?>" loading="lazy">
									<?php else : ?>
										<?php echo video_poster_svg( $v_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static decorative SVG. ?>
									<?php endif; ?>
									<span class="alb-edu-play-btn alb-edu-play-btn--sm" aria-hidden="true">
										<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M8.5 6.3 18 12l-9.5 5.7V6.3Z"/></svg>
									</span>
									<?php if ( '' !== $v_dur ) : ?>
										<span class="alb-edu-video-duration" dir="ltr"><?php echo esc_html( $v_dur ); ?></span>
									<?php endif; ?>
							<?php if ( '' !== $v_embed ) : ?>
								</button>
							<?php else : ?>
								</a>
							<?php endif; ?>

							<h3 class="alb-edu-video-card__title">
								<a href="<?php echo esc_url( $v_lurl ); ?>"><?php echo esc_html( $v_title ); ?></a>
							</h3>
							<?php if ( '' !== $v_track ) : ?>
								<span class="alb-edu-video-card__track"><?php echo esc_html( $v_track ); ?></span>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>

				<?php if ( $video_pages > 1 ) : ?>
					<nav class="alb-edu-pagination" aria-label="<?php esc_attr_e( 'صفحات الفيديوهات', 'alborsa' ); ?>" data-alb-edu-video-pager data-total-pages="<?php echo esc_attr( (string) $video_pages ); ?>">
						<button type="button" class="alb-edu-page-btn" data-alb-edu-page-prev aria-label="<?php esc_attr_e( 'الصفحة السابقة', 'alborsa' ); ?>" disabled>›</button>
						<?php for ( $p = 1; $p <= $video_pages; $p++ ) : ?>
							<button type="button" class="alb-edu-page-btn<?php echo 1 === $p ? ' is-active' : ''; ?>" data-alb-edu-page="<?php echo esc_attr( (string) $p ); ?>" aria-current="<?php echo 1 === $p ? 'page' : 'false'; ?>">
								<?php echo esc_html( (string) $p ); ?>
							</button>
						<?php endfor; ?>
						<button type="button" class="alb-edu-page-btn" data-alb-edu-page-next aria-label="<?php esc_attr_e( 'الصفحة التالية', 'alborsa' ); ?>">‹</button>
					</nav>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( array() === $levels && array() === $tracks && array() === $glossary ) : ?>
			<div class="alb-edu-empty">
				<p><?php esc_html_e( 'لم تُنشر دروس تعليمية بعد. أضف المسارات والدروس من لوحة التحكم لتظهر هنا تلقائياً.', 'alborsa' ); ?></p>
			</div>
		<?php endif; ?>

		<p class="alb-edu-disclaimer"><?php esc_html_e( 'المحتوى للتعليم وليس نصيحة مالية. الأرقام في الأمثلة افتراضية.', 'alborsa' ); ?></p>
	</div>
</div>

<dialog class="alb-edu-video-dialog" data-alb-edu-video-dialog aria-labelledby="alb-edu-video-dialog-title">
	<div class="alb-edu-video-dialog__head">
		<h3 id="alb-edu-video-dialog-title" data-alb-edu-video-dialog-title></h3>
		<button type="button" class="alb-edu-video-dialog__close" data-alb-edu-video-dialog-close aria-label="<?php esc_attr_e( 'إغلاق', 'alborsa' ); ?>">✕</button>
	</div>
	<div class="alb-edu-video-dialog__frame" data-alb-edu-video-dialog-frame></div>
	<div class="alb-edu-video-dialog__foot">
		<a class="alb-edu-btn alb-edu-btn--outline alb-edu-btn--sm" href="#" data-alb-edu-video-dialog-link><?php esc_html_e( 'اقرأ الدرس الكامل', 'alborsa' ); ?></a>
	</div>
</dialog>
<?php
get_footer();
