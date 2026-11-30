<?php
/**
 * Template Name: تواصل معنا (Contact)
 *
 * Contact Us page matching Figma frame 243:50278.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use Alborsa\Platform\Modules\Contact\ContactModule;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$contact_context = class_exists( ContactModule::class )
	? ContactModule::page_context()
	: array(
		'channels' => array(
			'contact_email'      => 'contact@alborsa.net',
			'x_url'              => 'https://x.com/alborsanet',
			'linkedin_url'       => 'https://www.linkedin.com/company/alborsanet',
			'corrections_url'    => '',
			'turnstile_enabled'  => false,
			'turnstile_site_key' => '',
		),
		'schedule' => array(
			'today' => array(
				'label'   => __( 'اليوم', 'alborsa' ),
				'day'     => wp_date( 'j' ),
				'weekday' => wp_date( 'l' ),
				'date'    => wp_date( 'Y-m-d' ),
			),
			'next'  => array(
				'label'   => __( 'غداً', 'alborsa' ),
				'day'     => wp_date( 'j', time() + DAY_IN_SECONDS ),
				'weekday' => wp_date( 'l', time() + DAY_IN_SECONDS ),
				'date'    => wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ),
			),
			'reply' => array(
				'label'   => __( 'موعد الرد', 'alborsa' ),
				'day'     => wp_date( 'j', time() + ( 2 * DAY_IN_SECONDS ) ),
				'weekday' => wp_date( 'l', time() + ( 2 * DAY_IN_SECONDS ) ),
				'date'    => wp_date( 'Y-m-d', time() + ( 2 * DAY_IN_SECONDS ) ),
			),
		),
		'topics'   => array(
			'general'     => __( 'سؤال عام', 'alborsa' ),
			'account'     => __( 'مشكلة في حسابي', 'alborsa' ),
			'partnership' => __( 'إعلان أو شراكة', 'alborsa' ),
		),
	);

$channels        = $contact_context['channels'];
$schedule        = $contact_context['schedule'];
$contact_email   = (string) ( $channels['contact_email'] ?? 'contact@alborsa.net' );
$x_url           = (string) ( $channels['x_url'] ?? 'https://x.com/alborsanet' );
$linkedin_url    = (string) ( $channels['linkedin_url'] ?? 'https://www.linkedin.com/company/alborsanet' );
$corrections_url = (string) ( $channels['corrections_url'] ?? '' );
if ( '' === $corrections_url ) {
	$corrections_url = section_url( 'editorial-policy' );
}
$turnstile_enabled  = ! empty( $channels['turnstile_enabled'] );
$turnstile_site_key = (string) ( $channels['turnstile_site_key'] ?? '' );
$current_language   = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'ar';
$current_page_url   = get_permalink();
$source_url         = is_string( $current_page_url ) ? $current_page_url : home_url( '/contact/' );

$topic_cards = array(
	'general'     => array(
		'label' => __( 'سؤال عام', 'alborsa' ),
		'icon'  => 'info',
	),
	'account'     => array(
		'label' => __( 'مشكلة في حسابي', 'alborsa' ),
		'icon'  => 'user',
	),
	'partnership' => array(
		'label' => __( 'إعلان أو شراكة', 'alborsa' ),
		'icon'  => 'card',
	),
);

get_header();
?>
<div class="alb-contact-page">
	<div class="site-container alb-contact-container">
		<nav class="alb-contact-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<span aria-current="page"><?php esc_html_e( 'تواصل معنا', 'alborsa' ); ?></span>
		</nav>

		<header class="alb-contact-header">
			<h1 class="alb-contact-header__title"><?php esc_html_e( 'تواصل معنا', 'alborsa' ); ?></h1>
			<p class="alb-contact-header__subtitle">
				<?php esc_html_e( 'اختر موضوع رسالتك أولاً. نطلب منك ما يلزم فقط. لا نقدم نصيحة استثمارية شخصية.', 'alborsa' ); ?>
			</p>
		</header>

		<div class="alb-contact-grid">
			<section class="alb-contact-form-card" aria-labelledby="alb-contact-topic-heading">
				<form
					class="alb-contact-form"
					method="post"
					novalidate
					data-alb-contact-form
					data-turnstile-enabled="<?php echo $turnstile_enabled ? '1' : '0'; ?>"
				>
					<input type="hidden" name="language" value="<?php echo esc_attr( $current_language ); ?>">
					<input type="hidden" name="source_url" value="<?php echo esc_url( $source_url ); ?>">

					<div class="alb-contact-honeypot" aria-hidden="true">
						<label for="alb-contact-website"><?php esc_html_e( 'الموقع الإلكتروني', 'alborsa' ); ?></label>
						<input id="alb-contact-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
					</div>

					<fieldset class="alb-contact-topics">
						<legend id="alb-contact-topic-heading" class="alb-contact-topics__legend">
							<?php esc_html_e( 'ما موضوع رسالتك؟', 'alborsa' ); ?>
						</legend>
						<div class="alb-contact-topics__grid" role="radiogroup" aria-labelledby="alb-contact-topic-heading">
							<?php $topic_index = 0; ?>
							<?php foreach ( $topic_cards as $topic_key => $topic_card ) : ?>
								<?php $is_default = 0 === $topic_index; ?>
								<label class="alb-contact-topic<?php echo $is_default ? ' is-selected' : ''; ?>" data-alb-topic-card>
									<input
										class="alb-contact-topic__input"
										type="radio"
										name="topic"
										value="<?php echo esc_attr( $topic_key ); ?>"
										<?php checked( $is_default ); ?>
									>
									<span class="alb-contact-topic__icon" aria-hidden="true">
										<?php if ( 'info' === $topic_card['icon'] ) : ?>
											<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
												<circle cx="9" cy="9" r="6.75" stroke="currentColor" stroke-width="1.5" />
												<path d="M9 8.25v3.75M9 5.75h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
											</svg>
										<?php elseif ( 'user' === $topic_card['icon'] ) : ?>
											<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
												<circle cx="9" cy="6.25" r="2.75" stroke="currentColor" stroke-width="1.5" />
												<path d="M3.75 14.75a5.25 5.25 0 0 1 10.5 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
											</svg>
										<?php else : ?>
											<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
												<rect x="2.25" y="4" width="13.5" height="10" rx="1.75" stroke="currentColor" stroke-width="1.5" />
												<path d="M2.25 7.5h13.5" stroke="currentColor" stroke-width="1.5" />
											</svg>
										<?php endif; ?>
									</span>
									<span class="alb-contact-topic__label"><?php echo esc_html( $topic_card['label'] ); ?></span>
								</label>
								<?php ++$topic_index; ?>
							<?php endforeach; ?>
						</div>
					</fieldset>

					<div class="alb-contact-row alb-contact-row--two">
						<div class="field alb-contact-field" data-field="name">
							<label for="alb-contact-name"><?php esc_html_e( 'الاسم', 'alborsa' ); ?></label>
							<input
								id="alb-contact-name"
								type="text"
								name="name"
								maxlength="120"
								required
								autocomplete="name"
								placeholder="<?php esc_attr_e( 'اسمك الكريم', 'alborsa' ); ?>"
							>
							<p class="field__message" data-field-error="name" hidden></p>
						</div>

						<div class="field alb-contact-field" data-field="email">
							<label for="alb-contact-email"><?php esc_html_e( 'البريد الإلكتروني', 'alborsa' ); ?></label>
							<input
								id="alb-contact-email"
								type="email"
								name="email"
								dir="ltr"
								maxlength="190"
								required
								autocomplete="email"
								placeholder="name@example.com"
							>
							<p class="field__message" data-field-error="email" hidden></p>
						</div>
					</div>

					<div class="field alb-contact-field" data-field="message">
						<label for="alb-contact-message"><?php esc_html_e( 'الرسالة', 'alborsa' ); ?></label>
						<textarea
							id="alb-contact-message"
							name="message"
							rows="6"
							maxlength="5000"
							required
							placeholder="<?php esc_attr_e( 'اكتب تفاصيل رسالتك هنا...', 'alborsa' ); ?>"
						></textarea>
						<p class="field__message" data-field-error="message" hidden></p>
					</div>

					<div class="alb-contact-verify" data-field="verification">
						<?php if ( $turnstile_enabled && '' !== $turnstile_site_key ) : ?>
							<div class="alb-contact-verify__widget">
								<div
									class="cf-turnstile"
									data-sitekey="<?php echo esc_attr( $turnstile_site_key ); ?>"
									data-language="ar"
									data-theme="auto"
								></div>
							</div>
							<span class="alb-contact-verify__brand" dir="ltr">Cloudflare Turnstile</span>
						<?php else : ?>
							<label class="alb-contact-verify__check" for="alb-contact-human">
								<input id="alb-contact-human" type="checkbox" name="human_check" value="1" required>
								<span><?php esc_html_e( 'تحقق أنك لست برنامجاً آلياً', 'alborsa' ); ?></span>
							</label>
							<span class="alb-contact-verify__brand" dir="ltr">Cloudflare Turnstile</span>
						<?php endif; ?>
					</div>
					<p class="field__message alb-contact-verify__error" data-field-error="verification" hidden></p>

					<div class="alb-contact-actions">
						<button type="submit" class="button button--primary alb-contact-submit" data-alb-contact-submit>
							<?php esc_html_e( 'أرسل الرسالة', 'alborsa' ); ?>
						</button>
						<p class="alb-contact-sla-note">
							<?php
							echo wp_kses(
								__( 'الرد على بريدك قبل <strong>نهاية يومي العمل.</strong>', 'alborsa' ),
								array( 'strong' => array() )
							);
							?>
						</p>
					</div>

					<div class="alb-contact-feedback" role="status" aria-live="polite" data-alb-contact-feedback hidden></div>
				</form>

				<div class="alb-contact-success" data-alb-contact-success hidden>
					<div class="alb-contact-success__icon" aria-hidden="true">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none">
							<circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-width="1.8" />
							<path d="m8.25 12.25 2.5 2.5 5-5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
						</svg>
					</div>
					<h2 class="alb-contact-success__title"><?php esc_html_e( 'وصلتنا رسالتك بنجاح', 'alborsa' ); ?></h2>
					<p class="alb-contact-success__message" data-alb-success-message></p>
					<p class="alb-contact-success__ref">
						<span><?php esc_html_e( 'الرقم المرجعي:', 'alborsa' ); ?></span>
						<strong dir="ltr" data-alb-success-ref></strong>
					</p>
					<button type="button" class="button button--secondary" data-alb-contact-reset>
						<?php esc_html_e( 'إرسال رسالة أخرى', 'alborsa' ); ?>
					</button>
				</div>
			</section>

			<aside class="alb-contact-sidebar" aria-label="<?php esc_attr_e( 'موعد الرد وقنوات التواصل الأخرى', 'alborsa' ); ?>">
				<section class="alb-contact-sla-card" aria-labelledby="alb-contact-sla-title">
					<p class="alb-contact-sla-card__eyebrow"><?php esc_html_e( 'موعد ردنا', 'alborsa' ); ?></p>
					<h2 id="alb-contact-sla-title" class="alb-contact-sla-card__title">
						<?php esc_html_e( 'يومان من أيام العمل', 'alborsa' ); ?>
					</h2>
					<p class="alb-contact-sla-card__desc">
						<?php esc_html_e( 'لو أرسلت اليوم. نعمل من الأحد إلى الخميس، ولا نحسب الجمعة والسبت.', 'alborsa' ); ?>
					</p>

					<div class="alb-contact-days" aria-label="<?php esc_attr_e( 'جدول أيام العمل للرد', 'alborsa' ); ?>">
						<div class="alb-contact-day alb-contact-day--today">
							<span class="alb-contact-day__label"><?php echo esc_html( $schedule['today']['label'] ); ?></span>
							<strong class="alb-contact-day__num numeric"><?php echo esc_html( $schedule['today']['day'] ); ?></strong>
							<span class="alb-contact-day__weekday"><?php echo esc_html( $schedule['today']['weekday'] ); ?></span>
						</div>

						<div class="alb-contact-day alb-contact-day--next">
							<span class="alb-contact-day__label"><?php echo esc_html( $schedule['next']['label'] ); ?></span>
							<strong class="alb-contact-day__num numeric"><?php echo esc_html( $schedule['next']['day'] ); ?></strong>
							<span class="alb-contact-day__weekday"><?php echo esc_html( $schedule['next']['weekday'] ); ?></span>
						</div>

						<div class="alb-contact-day alb-contact-day--reply">
							<span class="alb-contact-day__label"><?php echo esc_html( $schedule['reply']['label'] ); ?></span>
							<strong class="alb-contact-day__num numeric"><?php echo esc_html( $schedule['reply']['day'] ); ?></strong>
							<span class="alb-contact-day__weekday"><?php echo esc_html( $schedule['reply']['weekday'] ); ?></span>
						</div>
					</div>
				</section>

				<section class="alb-contact-channels" aria-labelledby="alb-contact-channels-title">
					<h2 id="alb-contact-channels-title" class="alb-contact-channels__title">
						<?php esc_html_e( 'طرق أخرى', 'alborsa' ); ?>
					</h2>
					<div class="alb-contact-ruler" aria-hidden="true"></div>

					<ul class="alb-contact-channel-list">
						<li>
							<a class="alb-contact-channel" href="<?php echo esc_url( 'mailto:' . $contact_email ); ?>">
								<span class="alb-contact-channel__icon" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
										<rect x="2.25" y="3.75" width="13.5" height="10.5" rx="1.75" stroke="currentColor" stroke-width="1.5" />
										<path d="m3 4.75 6 4.75 6-4.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
									</svg>
								</span>
								<span class="alb-contact-channel__body">
									<strong class="alb-contact-channel__title" dir="ltr"><?php echo esc_html( $contact_email ); ?></strong>
									<span class="alb-contact-channel__desc"><?php esc_html_e( 'بريد الفريق لكل الرسائل', 'alborsa' ); ?></span>
								</span>
							</a>
						</li>

						<li>
							<a class="alb-contact-channel" href="<?php echo esc_url( $x_url ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="alb-contact-channel__icon" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
										<rect x="2.25" y="3.25" width="13.5" height="9.25" rx="1.5" stroke="currentColor" stroke-width="1.5" />
										<path d="M6.25 15h5.5M9 12.5V15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
									</svg>
								</span>
								<span class="alb-contact-channel__body">
									<strong class="alb-contact-channel__title"><?php esc_html_e( 'إكس', 'alborsa' ); ?></strong>
									<span class="alb-contact-channel__desc"><?php esc_html_e( 'الأخبار العاجلة والتحديثات', 'alborsa' ); ?></span>
								</span>
							</a>
						</li>

						<li>
							<a class="alb-contact-channel" href="<?php echo esc_url( $linkedin_url ); ?>" target="_blank" rel="noopener noreferrer">
								<span class="alb-contact-channel__icon" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
										<rect x="2.25" y="3.25" width="13.5" height="9.25" rx="1.5" stroke="currentColor" stroke-width="1.5" />
										<path d="M6.25 15h5.5M9 12.5V15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
									</svg>
								</span>
								<span class="alb-contact-channel__body">
									<strong class="alb-contact-channel__title"><?php esc_html_e( 'لينكدإن', 'alborsa' ); ?></strong>
									<span class="alb-contact-channel__desc"><?php esc_html_e( 'أخبار الشركة والوظائف', 'alborsa' ); ?></span>
								</span>
							</a>
						</li>

						<li>
							<a class="alb-contact-channel" href="<?php echo esc_url( $corrections_url ); ?>">
								<span class="alb-contact-channel__icon" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 18 18" fill="none">
										<circle cx="9" cy="9" r="6.75" stroke="currentColor" stroke-width="1.5" />
										<path d="M9 8.25v3.75M9 5.75h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
									</svg>
								</span>
								<span class="alb-contact-channel__body">
									<strong class="alb-contact-channel__title"><?php esc_html_e( 'كيف نصحح الأخطاء؟', 'alborsa' ); ?></strong>
									<span class="alb-contact-channel__desc"><?php esc_html_e( 'الخطوات التي نتبعها بعد وصول تصحيحك', 'alborsa' ); ?></span>
								</span>
							</a>
						</li>
					</ul>
				</section>
			</aside>
		</div>
	</div>
</div>
<?php
get_footer();
