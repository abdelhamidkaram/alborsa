<?php
/**
 * Financial tools landing page — Coming Soon state.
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
			<strong><?php esc_html_e( 'الأدوات', 'alborsa' ); ?></strong>
		</nav>

		<section class="alb-ct-coming-soon" aria-labelledby="alb-tools-soon-title">
			<div class="alb-ct-coming-soon__head">
				<span class="alb-ct-code-mark" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="28" height="28" fill="none"><rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.75"/><path d="M8 7h8M8 12h2M14 12h2M8 16h2M14 16h2" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
				</span>
				<div>
					<span class="alb-ct-soon-pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
					<h1 id="alb-tools-soon-title"><?php esc_html_e( 'أدوات وحاسبات التداول', 'alborsa' ); ?></h1>
				</div>
			</div>

			<p class="alb-ct-coming-soon__copy">
				<?php esc_html_e( 'نعمل حالياً على تجهيز صفحة أدوات وحاسبات التداول (حاسبة حجم الصفقة، الربح والخسارة، قيمة النقطة، النمو المركب، ومحول العملات) بتجربة دقيقة ومتكاملة قريباً.', 'alborsa' ); ?>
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
