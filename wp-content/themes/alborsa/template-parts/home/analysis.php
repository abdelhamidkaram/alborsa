<?php
/**
 * Homepage latest analysis column.
 *
 * Uses published `alb_analysis` posts when present, and falls back to
 * preview sample cards only while preview mode is active.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$analyses         = isset( $args['analyses'] ) && is_array( $args['analyses'] ) ? array_slice( $args['analyses'], 0, 2 ) : array();
$is_preview       = ! empty( $args['is_preview'] );
$preview_analyses = isset( $args['preview_analyses'] ) && is_array( $args['preview_analyses'] ) ? $args['preview_analyses'] : array();
$archive_url      = post_type_archive_url( 'alb_analysis', 'tahleel' );

$render_chart_thumb = static function ( string $variant ): void {
	if ( 'bars' === $variant ) :
		?>
		<svg class="home-analysis-thumb__svg" viewBox="0 0 180 112" fill="none" aria-hidden="true" focusable="false">
			<path d="M16 28h148M16 56h148M16 84h148" stroke="currentColor" stroke-opacity="0.14" stroke-width="1" />
			<rect x="26" y="64" width="16" height="32" rx="2" fill="var(--color-data-up)" />
			<rect x="52" y="54" width="16" height="42" rx="2" fill="var(--color-data-up)" />
			<rect x="78" y="68" width="16" height="28" rx="2" fill="var(--color-data-down)" />
			<rect x="104" y="46" width="16" height="50" rx="2" fill="var(--color-data-up)" />
			<rect x="130" y="32" width="16" height="64" rx="2" fill="var(--color-data-up)" />
			<path d="M34 56 60 46 86 52 112 38 138 22" stroke="var(--color-data-text)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
			<circle cx="138" cy="22" r="3.2" fill="var(--color-data-text)" />
		</svg>
		<?php
	else :
		?>
		<svg class="home-analysis-thumb__svg" viewBox="0 0 180 112" fill="none" aria-hidden="true" focusable="false">
			<path d="M16 26h148M16 56h148M16 86h148" stroke="currentColor" stroke-opacity="0.14" stroke-width="1" />
			<path d="M16 36h148" stroke="var(--color-data-muted)" stroke-opacity="0.45" stroke-width="1" stroke-dasharray="4 4" />
			<path d="M18 92 42 84 62 88 86 68 106 74 130 48 148 52 162 28" stroke="var(--color-data-text)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
			<circle cx="162" cy="28" r="3.5" fill="var(--color-data-text)" />
		</svg>
		<?php
	endif;
};
?>
<div class="home-analysis" aria-labelledby="home-analysis-title">
	<?php
	section_header(
		'home-analysis-title',
		__( 'آخر التحليل', 'alborsa' ),
		__( 'كل التحليلات', 'alborsa' ),
		$archive_url
	);
	?>

	<?php if ( array() !== $analyses ) : ?>
		<div class="home-analysis__list">
			<?php foreach ( $analyses as $index => $analysis_post ) : ?>
				<?php if ( $analysis_post instanceof WP_Post ) : ?>
					<?php
					$terms      = get_the_terms( $analysis_post, 'alb_topic' );
					$badge_text = is_array( $terms ) && isset( $terms[0] ) && $terms[0] instanceof WP_Term
						? $terms[0]->name
						: __( 'تحليل', 'alborsa' );
					$author_str = get_the_author_meta( 'display_name', (int) $analysis_post->post_author );
					$date_str   = get_the_date( '', $analysis_post );
					$byline     = '' !== $author_str ? $author_str . ' · ' . $date_str : $date_str;
					?>
					<article class="home-analysis-card">
						<a class="home-analysis-card__media" href="<?php echo esc_url( get_permalink( $analysis_post ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( has_post_thumbnail( $analysis_post ) ) : ?>
								<?php echo wp_kses_post( get_the_post_thumbnail( $analysis_post, 'alborsa-card', array( 'loading' => 'lazy' ) ) ); ?>
							<?php else : ?>
								<?php $render_chart_thumb( 0 === $index ? 'line' : 'bars' ); ?>
							<?php endif; ?>
						</a>
						<div class="home-analysis-card__body">
							<span class="home-analysis-card__tag"><?php echo esc_html( $badge_text ); ?></span>
							<h3><a href="<?php echo esc_url( get_permalink( $analysis_post ) ); ?>"><?php echo esc_html( get_the_title( $analysis_post ) ); ?></a></h3>
							<p class="home-analysis-card__meta"><?php echo esc_html( $byline ); ?></p>
						</div>
					</article>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $is_preview && array() !== $preview_analyses ) : ?>
		<div class="home-analysis__list">
			<?php foreach ( $preview_analyses as $sample_analysis ) : ?>
				<article class="home-analysis-card">
					<a class="home-analysis-card__media" href="<?php echo esc_url( $archive_url ); ?>" tabindex="-1" aria-hidden="true">
						<?php $render_chart_thumb( (string) ( $sample_analysis['graphic'] ?? 'line' ) ); ?>
					</a>
					<div class="home-analysis-card__body">
						<span class="home-analysis-card__tag"><?php echo esc_html( (string) ( $sample_analysis['badge'] ?? '' ) ); ?></span>
						<h3><a href="<?php echo esc_url( $archive_url ); ?>"><?php echo esc_html( (string) ( $sample_analysis['title'] ?? '' ) ); ?></a></h3>
						<p class="home-analysis-card__meta"><?php echo esc_html( (string) ( $sample_analysis['byline'] ?? '' ) ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="home-empty-notice"><?php esc_html_e( 'لا توجد تحليلات منشورة بعد. ستظهر القراءة الأحدث هنا بعد المراجعة.', 'alborsa' ); ?></p>
	<?php endif; ?>
</div>
