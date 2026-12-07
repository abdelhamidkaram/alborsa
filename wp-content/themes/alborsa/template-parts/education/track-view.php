<?php
/**
 * Education Track / Level listing view matching the Figma Track frame.
 *
 * Expects $args['track'] payload from track_payload(), level_payload(), or preview_track_override().
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\EducationContent\format_lesson_count;
use function Alborsa\Theme\EducationContent\format_minutes;
use function Alborsa\Theme\EducationContent\level_bars_markup;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track         = is_array( $args['track'] ?? null ) ? $args['track'] : array();
$archive_url   = post_type_archive_url( 'alb_guide', 'taleem' );
$track_title   = (string) ( $track['title'] ?? __( 'أساسيات الأسهم', 'alborsa' ) );
$track_desc    = (string) ( $track['description'] ?? '' );
$total_lessons = (int) ( $track['total_lessons'] ?? 0 );
$stages        = is_array( $track['stages'] ?? null ) ? $track['stages'] : array();
$lesson_ids    = is_array( $track['lesson_ids'] ?? null ) ? array_map( 'intval', $track['lesson_ids'] ) : array();
$is_preview    = ! empty( $track['is_preview'] );

$first_lesson_url = $archive_url;
foreach ( $stages as $stage_item ) {
	if ( ! empty( $stage_item['lessons'][0]['url'] ) ) {
		$first_lesson_url = (string) $stage_item['lessons'][0]['url'];
		break;
	}
}

$login_url = wp_login_url( home_url( add_query_arg( array(), isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '' ) ) );
?>
<div class="alb-edu-page alb-edu-page--track" data-alb-edu-root="track" data-alb-edu-track-ids="<?php echo esc_attr( (string) wp_json_encode( $lesson_ids ) ); ?>">
	<div class="site-container alb-edu-shell alb-edu-shell--track">
		<nav class="alb-edu-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'التعليم', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<span aria-current="page"><?php echo esc_html( $track_title ); ?></span>
		</nav>

		<header class="alb-edu-track-head">
			<h1 class="alb-edu-track-head__title"><?php echo esc_html( $track_title ); ?></h1>
			<?php if ( '' !== $track_desc ) : ?>
				<p class="alb-edu-track-head__desc"><?php echo esc_html( $track_desc ); ?></p>
			<?php endif; ?>
			<?php if ( $is_preview ) : ?>
				<p class="alb-edu-preview-note"><?php esc_html_e( 'بيانات معاينة من التصميم — تُستبدل تلقائياً فور نشر الدروس من لوحة التحكم.', 'alborsa' ); ?></p>
			<?php endif; ?>
		</header>

		<section class="alb-edu-progress-card" aria-labelledby="alb-edu-progress-heading">
			<div class="alb-edu-progress-card__top">
				<div class="alb-edu-progress-card__metric">
					<span id="alb-edu-progress-heading" class="alb-edu-progress-card__label"><?php esc_html_e( 'تقدمك في المسار', 'alborsa' ); ?></span>
					<div class="alb-edu-progress-card__count">
						<strong dir="ltr" data-alb-edu-progress-ratio>0/<?php echo esc_html( (string) $total_lessons ); ?></strong>
						<span><?php esc_html_e( 'دروس مكتملة', 'alborsa' ); ?></span>
					</div>
				</div>

				<div class="alb-edu-progress-card__cta">
					<a class="alb-edu-btn alb-edu-btn--light" href="<?php echo esc_url( $first_lesson_url ); ?>" data-alb-edu-continue-btn>
						<?php esc_html_e( 'ابدأ من الدرس 1', 'alborsa' ); ?>
					</a>
				</div>
			</div>

			<div class="alb-edu-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?php echo esc_attr( (string) max( 1, $total_lessons ) ); ?>" aria-valuenow="0" data-alb-edu-progress-bar>
				<span class="alb-edu-progress-bar__fill" style="width:0%;" data-alb-edu-progress-fill></span>
			</div>

			<div class="alb-edu-progress-card__foot">
				<button type="button" class="alb-edu-btn alb-edu-btn--dark-outline" data-alb-edu-save-progress>
					<?php esc_html_e( 'احفظ تقدمك', 'alborsa' ); ?>
				</button>
				<p class="alb-edu-progress-status" role="status" aria-live="polite" data-alb-edu-progress-status hidden></p>
			</div>

			<div class="alb-edu-sync-panel" data-alb-edu-sync-panel hidden>
				<p class="alb-edu-sync-panel__text" data-alb-edu-sync-text></p>
				<div class="alb-edu-sync-panel__actions">
					<a class="alb-edu-btn alb-edu-btn--primary" href="<?php echo esc_url( $login_url ); ?>" data-alb-edu-login-link>
						<?php esc_html_e( 'تسجيل الدخول وحفظ التقدم', 'alborsa' ); ?>
					</a>
					<button type="button" class="alb-edu-btn alb-edu-btn--dark-outline" data-alb-edu-sync-dismiss>
						<?php esc_html_e( 'لاحقاً', 'alborsa' ); ?>
					</button>
				</div>
			</div>
		</section>

		<?php if ( array() === $stages ) : ?>
			<div class="alb-edu-empty">
				<p><?php esc_html_e( 'لم تُنشر دروس في هذا المسار بعد.', 'alborsa' ); ?></p>
				<a class="alb-edu-btn alb-edu-btn--outline" href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'العودة إلى صفحة التعليم', 'alborsa' ); ?></a>
			</div>
		<?php else : ?>
			<div class="alb-edu-stages">
				<?php foreach ( $stages as $stage ) : ?>
					<?php
					$stage_title   = (string) ( $stage['title'] ?? '' );
					$stage_bars    = (int) ( $stage['bars'] ?? 1 );
					$stage_count   = (int) ( $stage['lesson_count'] ?? 0 );
					$stage_minutes = (int) ( $stage['total_minutes'] ?? 0 );
					$stage_lessons = is_array( $stage['lessons'] ?? null ) ? $stage['lessons'] : array();
					?>
					<section class="alb-edu-stage" aria-label="<?php echo esc_attr( $stage_title ); ?>">
						<div class="alb-edu-stage__bar">
							<h2 class="alb-edu-stage__title">
								<?php echo level_bars_markup( $stage_bars, 'alb-edu-bars--on-dark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed escaped SVG/span markup. ?>
								<span style="color: white;"><?php echo esc_html( $stage_title ); ?></span>
							</h2>
							<span class="alb-edu-stage__meta">
								<?php
								echo esc_html(
									sprintf(
										'%1$s · %2$s',
										format_lesson_count( $stage_count ),
										format_minutes( $stage_minutes )
									)
								);
								?>
							</span>
						</div>

						<ol class="alb-edu-stepper">
							<?php foreach ( $stage_lessons as $lesson_item ) : ?>
								<?php
								$lid     = (int) ( $lesson_item['id'] ?? 0 );
								$lnum    = (int) ( $lesson_item['number'] ?? 1 );
								$ltitle  = (string) ( $lesson_item['title'] ?? '' );
								$lsum    = (string) ( $lesson_item['summary'] ?? '' );
								$lmin    = (int) ( $lesson_item['read_minutes'] ?? 5 );
								$lurl    = (string) ( $lesson_item['url'] ?? '' );
								?>
								<li class="alb-edu-step" data-alb-edu-step data-lesson-id="<?php echo esc_attr( (string) $lid ); ?>" data-lesson-number="<?php echo esc_attr( (string) $lnum ); ?>" data-lesson-url="<?php echo esc_url( $lurl ); ?>">
									<div class="alb-edu-step__rail" aria-hidden="true">
										<span class="alb-edu-step__node" data-alb-edu-step-node>
											<span class="alb-edu-step__num"><?php echo esc_html( (string) $lnum ); ?></span>
											<svg class="alb-edu-step__check" viewBox="0 0 16 16" width="14" height="14" fill="none"><path d="M3.5 8.2 6.6 11.3 12.6 4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
										</span>
									</div>

									<a class="alb-edu-step__card" href="<?php echo esc_url( $lurl ); ?>">
										<div class="alb-edu-step__head">
											<h3 class="alb-edu-step__title"><?php echo esc_html( $ltitle ); ?></h3>
											<span class="alb-edu-step__badge alb-edu-step__badge--done" data-alb-edu-badge-done hidden><?php esc_html_e( 'مكتمل', 'alborsa' ); ?></span>
											<span class="alb-edu-step__badge alb-edu-step__badge--current" data-alb-edu-badge-current hidden><?php esc_html_e( 'الحالي', 'alborsa' ); ?></span>
										</div>
										<?php if ( '' !== $lsum ) : ?>
											<p class="alb-edu-step__summary"><?php echo esc_html( $lsum ); ?></p>
										<?php endif; ?>
										<span class="alb-edu-step__time"><?php echo esc_html( format_minutes( $lmin ) ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ol>
					</section>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p class="alb-edu-disclaimer"><?php esc_html_e( 'المحتوى للتعليم وليس نصيحة مالية.', 'alborsa' ); ?></p>
	</div>
</div>
