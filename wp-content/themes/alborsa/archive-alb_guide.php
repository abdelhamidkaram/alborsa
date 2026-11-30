<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT archive hierarchy requires the alb_guide slug.
/**
 * Education & guides archive (/taleem/) — Coming Soon state.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$markets_url = section_url( 'aswaq' );
$brokers_url = section_url( 'brokers' );
$news_url    = section_url( 'news' );

get_header();
?>
<div class="alb-ct-page">
	<div class="site-container alb-ct-top">
		<nav class="alb-ct-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<strong><?php esc_html_e( 'التعليم', 'alborsa' ); ?></strong>
		</nav>

		<section class="alb-ct-coming-soon" aria-labelledby="alb-edu-soon-title">
			<div class="alb-ct-coming-soon__head">
				<span class="alb-ct-code-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="28" height="28" fill="none"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H12v16H6.5A2.5 2.5 0 0 0 4 22V6.5ZM20 6.5A2.5 2.5 0 0 0 17.5 4H12v16h5.5a2.5 2.5 0 0 1 2.5 2V6.5Z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/></svg>
				</span>
				<div>
					<span class="alb-ct-soon-pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
					<h1 id="alb-edu-soon-title"><?php esc_html_e( 'التعليم وأدلة الاستثمار', 'alborsa' ); ?></h1>
				</div>
			</div>

			<p class="alb-ct-coming-soon__copy">
				<?php esc_html_e( 'نعمل حالياً على إعداد مسارات التعلّم وأدلة التداول والاستثمار المبسّطة خطوة بخطوة للمبتدئين والمستثمرين في الأسواق الخليجية والعالمية، وستتوفر قريباً.', 'alborsa' ); ?>
			</p>

			<div class="alb-ct-coming-soon__actions">
				<a class="alb-ct-btn alb-ct-btn--primary" href="<?php echo esc_url( $markets_url ); ?>"><?php esc_html_e( 'تصفّح أسعار الأسواق', 'alborsa' ); ?></a>
				<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'مقارنة الوسطاء', 'alborsa' ); ?></a>
				<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'أخبار السوق', 'alborsa' ); ?></a>
			</div>
		</section>
	</div>
</div>
<?php
get_footer();
