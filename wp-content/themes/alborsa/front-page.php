<?php
/**
 * Front page template.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\preview_fixture;
use function Alborsa\Theme\HomeContent\published_posts;
use function Alborsa\Theme\MarketStatus\display_assets;
use function Alborsa\Theme\MarketStatus\preview_enabled;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_preview    = preview_enabled();
$home_preview  = preview_fixture();
$latest_news   = published_posts( 'post', 5 );
$analyses      = published_posts( 'alb_analysis', 2 );
$guides        = published_posts( 'alb_guide', 3 );
$market_assets = display_assets();

get_header();

get_template_part(
	'template-parts/home/market-hero',
	null,
	array(
		'assets'     => $market_assets,
		'is_preview' => $is_preview,
	)
);

get_template_part(
	'template-parts/home/trading-tools',
	null,
	array(
		'is_preview' => $is_preview,
	)
);

get_template_part(
	'template-parts/home/broker-spotlight',
	null,
	array(
		'is_preview' => $is_preview,
		'broker'     => isset( $home_preview['broker'] ) && is_array( $home_preview['broker'] ) ? $home_preview['broker'] : array(),
	)
);

get_template_part(
	'template-parts/home/most-active',
	null,
	array(
		'is_preview'  => $is_preview,
		'assets'      => $market_assets,
		'most_active' => isset( $home_preview['most_active'] ) && is_array( $home_preview['most_active'] ) ? $home_preview['most_active'] : array(),
	)
);

get_template_part(
	'template-parts/home/breaking-news',
	null,
	array(
		'news'         => $latest_news,
		'is_preview'   => $is_preview,
		'preview_news' => isset( $home_preview['news'] ) && is_array( $home_preview['news'] ) ? $home_preview['news'] : array(),
	)
);
?>
<section class="home-section home-editorial-split" aria-label="<?php esc_attr_e( 'التحليل والتعلّم', 'alborsa' ); ?>">
	<div class="site-container home-editorial-split__grid">
		<?php
		get_template_part(
			'template-parts/home/analysis',
			null,
			array(
				'analyses'         => $analyses,
				'is_preview'       => $is_preview,
				'preview_analyses' => isset( $home_preview['analyses'] ) && is_array( $home_preview['analyses'] ) ? $home_preview['analyses'] : array(),
			)
		);

		get_template_part(
			'template-parts/home/education',
			null,
			array(
				'guides'           => $guides,
				'is_preview'       => $is_preview,
				'education_levels' => isset( $home_preview['education'] ) && is_array( $home_preview['education'] ) ? $home_preview['education'] : array(),
			)
		);
		?>
	</div>
</section>
<?php
get_template_part(
	'template-parts/home/newsletter',
	null,
	array(
		'is_preview' => $is_preview,
		'newsletter' => isset( $home_preview['newsletter'] ) && is_array( $home_preview['newsletter'] ) ? $home_preview['newsletter'] : array(),
	)
);

get_footer();
