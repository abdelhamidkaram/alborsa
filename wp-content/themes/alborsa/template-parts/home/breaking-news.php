<?php
/**
 * Homepage top-news section.
 *
 * Renders published WordPress posts when available, and falls back to
 * preview sample headlines only while preview mode is active.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\TemplateTags\news_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$latest_news  = isset( $args['news'] ) && is_array( $args['news'] ) ? array_slice( $args['news'], 0, 5 ) : array();
$is_preview   = ! empty( $args['is_preview'] );
$preview_news = isset( $args['preview_news'] ) && is_array( $args['preview_news'] ) ? $args['preview_news'] : array();
$all_news_url = news_url();
?>
<section class="home-section home-news" aria-labelledby="home-news-title">
	<div class="site-container">
		<?php
		section_header(
			'home-news-title',
			__( 'أهم الأخبار', 'alborsa' ),
			__( 'كل الأخبار', 'alborsa' ),
			$all_news_url
		);
		?>

		<?php if ( array() !== $latest_news ) : ?>
			<ol class="home-news-list" aria-label="<?php esc_attr_e( 'أهم الأخبار المنشورة', 'alborsa' ); ?>">
				<?php foreach ( $latest_news as $news_post ) : ?>
					<?php if ( $news_post instanceof WP_Post ) : ?>
						<li class="home-news-list__item">
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $news_post ) ); ?>"><?php echo esc_html( get_the_time( 'H:i', $news_post ) ); ?></time>
							<a href="<?php echo esc_url( get_permalink( $news_post ) ); ?>"><?php echo esc_html( get_the_title( $news_post ) ); ?></a>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ol>
		<?php elseif ( $is_preview && array() !== $preview_news ) : ?>
			<ol class="home-news-list" aria-label="<?php esc_attr_e( 'عينة معاينة لأهم الأخبار', 'alborsa' ); ?>">
				<?php foreach ( $preview_news as $sample_news ) : ?>
					<li class="home-news-list__item">
						<time><?php echo esc_html( (string) ( $sample_news['time'] ?? '' ) ); ?></time>
						<a href="<?php echo esc_url( $all_news_url ); ?>"><?php echo esc_html( (string) ( $sample_news['title'] ?? '' ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php else : ?>
			<p class="home-empty-notice"><?php esc_html_e( 'لا توجد أخبار منشورة بعد. ستظهر هنا أحدث التغطيات بعد مراجعتها.', 'alborsa' ); ?></p>
		<?php endif; ?>
	</div>
</section>
