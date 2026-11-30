<?php
/**
 * Homepage trading tools section with live position-size calculator and quick links.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tools_url   = section_url( 'adawat' );
$brokers_url = section_url( 'brokers' );

$quick_tools = array(
	array(
		'title'       => __( 'التقويم الاقتصادي', 'alborsa' ),
		'description' => __( 'مواعيد نتائج الشركات والقرارات النقدية', 'alborsa' ),
		'url'         => section_url( 'aswaq' ),
		'icon'        => 'calendar',
	),
	array(
		'title'       => __( 'قارن الوسطاء', 'alborsa' ),
		'description' => __( 'مقارنة التراخيص والرسوم والمنصات', 'alborsa' ),
		'url'         => $brokers_url,
		'icon'        => 'compare',
	),
	array(
		'title'       => __( 'حاسبة الربح والخسارة', 'alborsa' ),
		'description' => __( 'قدّر صافي الصفقة بعد العمولات', 'alborsa' ),
		'url'         => $tools_url . '#calculators-title',
		'icon'        => 'chart',
	),
	array(
		'title'       => __( 'حاسبة الزكاة', 'alborsa' ),
		'description' => __( 'تقدير زكاة الأسهم والمدخرات (قريباً)', 'alborsa' ),
		'url'         => $tools_url . '#pending-tools-title',
		'icon'        => 'zakat',
	),
);
?>
<section class="home-section home-tools" aria-labelledby="home-tools-title">
	<div class="site-container">
		<?php
		section_header(
			'home-tools-title',
			__( 'أدوات التداول', 'alborsa' ),
			__( 'كل الأدوات', 'alborsa' ),
			$tools_url
		);
		?>

		<div class="home-tools__grid">
			<div class="home-tools__primary">
				<article class="home-calc-card" data-home-position-calc>
					<header class="home-calc-card__header">
						<h3><?php esc_html_e( 'حاسبة حجم الصفقة', 'alborsa' ); ?></h3>
						<p><?php esc_html_e( 'كم سهماً تشتري حتى لا تتجاوز خسارتك نسبة تختارها من رأس المال.', 'alborsa' ); ?></p>
					</header>

					<form class="home-calc-card__body" novalidate>
						<div class="home-calc-result" aria-live="polite">
							<div class="home-calc-result__primary">
								<span><?php esc_html_e( 'عدد الأسهم', 'alborsa' ); ?></span>
								<strong dir="ltr" data-calc-shares>1,666</strong>
							</div>
							<dl class="home-calc-result__metrics">
								<div>
									<dt><?php esc_html_e( 'قيمة المخاطرة', 'alborsa' ); ?></dt>
									<dd><span dir="ltr" data-calc-risk-amount>1,000</span> <?php esc_html_e( 'ريال', 'alborsa' ); ?></dd>
								</div>
								<div>
									<dt><?php esc_html_e( 'قيمة الصفقة', 'alborsa' ); ?></dt>
									<dd><span dir="ltr" data-calc-position-value>47,314</span> <?php esc_html_e( 'ريال', 'alborsa' ); ?></dd>
								</div>
							</dl>
							<p class="home-calc-result__error" data-calc-error hidden></p>
						</div>

						<div class="home-calc-card__inputs">
							<div class="home-calc-field">
								<label for="home-calc-capital"><?php esc_html_e( 'رأس المال', 'alborsa' ); ?></label>
								<div class="home-calc-input">
									<input
										id="home-calc-capital"
										type="text"
										inputmode="decimal"
										name="capital"
										value="100,000"
										dir="ltr"
										data-default="100,000"
										autocomplete="off"
									>
									<span class="home-calc-input__unit" aria-hidden="true"><?php esc_html_e( 'ريال', 'alborsa' ); ?></span>
								</div>
							</div>

							<div class="home-calc-field">
								<label for="home-calc-risk"><?php esc_html_e( 'المخاطرة من رأس المال', 'alborsa' ); ?></label>
								<div class="home-calc-input">
									<input
										id="home-calc-risk"
										type="text"
										inputmode="decimal"
										name="risk"
										value="1"
										dir="ltr"
										data-default="1"
										autocomplete="off"
									>
									<span class="home-calc-input__unit" aria-hidden="true">%</span>
								</div>
							</div>

							<div class="home-calc-field">
								<label for="home-calc-entry"><?php esc_html_e( 'سعر الدخول', 'alborsa' ); ?></label>
								<div class="home-calc-input">
									<input
										id="home-calc-entry"
										type="text"
										inputmode="decimal"
										name="entry"
										value="28.40"
										dir="ltr"
										data-default="28.40"
										autocomplete="off"
									>
									<span class="home-calc-input__unit" aria-hidden="true"><?php esc_html_e( 'ريال', 'alborsa' ); ?></span>
								</div>
							</div>

							<div class="home-calc-field">
								<label for="home-calc-stop"><?php esc_html_e( 'سعر وقف الخسارة', 'alborsa' ); ?></label>
								<div class="home-calc-input">
									<input
										id="home-calc-stop"
										type="text"
										inputmode="decimal"
										name="stop"
										value="27.80"
										dir="ltr"
										data-default="27.80"
										autocomplete="off"
									>
									<span class="home-calc-input__unit" aria-hidden="true"><?php esc_html_e( 'ريال', 'alborsa' ); ?></span>
								</div>
							</div>
						</div>
					</form>

					<footer class="home-calc-card__footer">
						<button type="button" class="home-calc-reset" data-calc-reset><?php esc_html_e( 'إعادة ضبط', 'alborsa' ); ?></button>
						<a class="home-calc-open" href="<?php echo esc_url( $tools_url . '#calculators-title' ); ?>"><?php esc_html_e( 'افتح الحاسبة مع الشرح', 'alborsa' ); ?></a>
					</footer>
				</article>
				<p class="home-tools__footnote"><?php esc_html_e( 'الأرقام ناتجة من مدخلاتك وليست توصية استثمارية.', 'alborsa' ); ?></p>
			</div>

			<nav class="home-tools__rail" aria-label="<?php esc_attr_e( 'أدوات تداول إضافية', 'alborsa' ); ?>">
				<ul class="home-tools-list">
					<?php foreach ( $quick_tools as $tool_item ) : ?>
						<li>
							<a class="home-tools-list__item" href="<?php echo esc_url( $tool_item['url'] ); ?>">
								<span class="home-tools-list__icon" aria-hidden="true">
									<?php if ( 'calendar' === $tool_item['icon'] ) : ?>
										<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
											<rect x="3.25" y="4.5" width="13.5" height="12.25" rx="2.25" stroke="currentColor" stroke-width="1.75" />
											<path d="M6.75 2.5v3.5M13.25 2.5v3.5M3.25 8.5h13.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
										</svg>
									<?php elseif ( 'compare' === $tool_item['icon'] ) : ?>
										<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
											<rect x="2.75" y="3.5" width="5.75" height="13" rx="1.5" stroke="currentColor" stroke-width="1.75" />
											<path d="M4.75 7.5h1.75M4.75 11.5h1.75" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
											<rect x="11.5" y="3.5" width="5.75" height="13" rx="1.5" stroke="currentColor" stroke-width="1.75" />
											<path d="M13.5 7.5h1.75M13.5 11.5h1.75" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
										</svg>
									<?php elseif ( 'chart' === $tool_item['icon'] ) : ?>
										<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
											<path d="M3.5 12.25 7.25 8.5l2.75 2.5 5.75-5.75" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M12 5.25h3.75V9" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
											<path d="M2.5 16h15" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
										</svg>
									<?php else : ?>
										<svg width="20" height="20" viewBox="0 0 20 20" fill="none">
											<circle cx="10" cy="10" r="6.75" stroke="currentColor" stroke-width="1.75" />
											<path d="M10 6.75v6.5M6.75 10h6.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
										</svg>
									<?php endif; ?>
								</span>
								<span class="home-tools-list__text">
									<strong><?php echo esc_html( $tool_item['title'] ); ?></strong>
									<small><?php echo esc_html( $tool_item['description'] ); ?></small>
								</span>
								<svg class="home-tools-list__chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
									<path d="M10 3.5 5.5 8 10 12.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
								</svg>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</div>
	</div>
</section>