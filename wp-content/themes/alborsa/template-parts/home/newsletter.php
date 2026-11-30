<?php
/**
 * Homepage newsletter card.
 *
 * Preview mode renders the full two-column Figma layout with client-side
 * preview feedback (no email storage). Outside preview mode, displays an
 * honest unavailable state while D-010 (email provider) remains open.
 *
 * @package Alborsa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_preview = ! empty( $args['is_preview'] );
$newsletter = isset( $args['newsletter'] ) && is_array( $args['newsletter'] ) ? $args['newsletter'] : array();
$bullets    = isset( $newsletter['bullets'] ) && is_array( $newsletter['bullets'] ) ? $newsletter['bullets'] : array();
?>
<section class="home-section home-newsletter" aria-labelledby="home-newsletter-title">
	<div class="site-container">
		<?php if ( $is_preview && array() !== $newsletter ) : ?>
			<div class="home-newsletter-card">
				<div class="home-newsletter-card__main">
					<h2 id="home-newsletter-title"><?php echo esc_html( (string) ( $newsletter['title'] ?? __( 'نشرة البورصة', 'alborsa' ) ) ); ?></h2>
					<p class="home-newsletter-card__desc"><?php echo esc_html( (string) ( $newsletter['description'] ?? '' ) ); ?></p>

					<form class="home-newsletter-form" data-home-newsletter-form novalidate>
						<label class="screen-reader-text" for="home-newsletter-email"><?php esc_html_e( 'البريد الإلكتروني', 'alborsa' ); ?></label>
						<input
							id="home-newsletter-email"
							type="email"
							name="email"
							placeholder="<?php echo esc_attr( (string) ( $newsletter['placeholder'] ?? 'name@example.com' ) ); ?>"
							autocomplete="email"
							dir="ltr"
							required
						>
						<button type="submit" class="button button--primary"><?php echo esc_html( (string) ( $newsletter['cta'] ?? __( 'اشترك في النشرة', 'alborsa' ) ) ); ?></button>
					</form>
					<p class="home-newsletter-form__status" data-newsletter-status aria-live="polite" hidden></p>
				</div>

				<div class="home-newsletter-card__details">
					<p class="home-newsletter-card__kicker"><?php echo esc_html( (string) ( $newsletter['kicker'] ?? '' ) ); ?></p>
					<h3><?php echo esc_html( (string) ( $newsletter['list_title'] ?? '' ) ); ?></h3>
					<?php if ( array() !== $bullets ) : ?>
						<ul>
							<?php foreach ( $bullets as $bullet ) : ?>
								<li><?php echo esc_html( (string) $bullet ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		<?php else : ?>
			<div class="home-newsletter-card home-newsletter-card--unavailable">
				<div class="home-newsletter-card__main">
					<h2 id="home-newsletter-title"><?php esc_html_e( 'نشرة البورصة', 'alborsa' ); ?></h2>
					<p class="home-newsletter-card__desc"><?php esc_html_e( 'قريباً: أهم الأخبار والتحليلات والمصطلحات المالية، في رسالة عربية واحدة قبل الافتتاح.', 'alborsa' ); ?></p>
				</div>
				<p class="home-newsletter-card__state">
					<span class="status-dot status-dot--unavailable" aria-hidden="true"></span>
					<strong><?php esc_html_e( 'الاشتراك غير متاح حتى اعتماد مزود البريد وسياسة الموافقة.', 'alborsa' ); ?></strong>
				</p>
			</div>
		<?php endif; ?>
	</div>
</section>
