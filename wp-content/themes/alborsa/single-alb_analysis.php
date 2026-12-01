<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT single hierarchy requires the alb_analysis slug.
/**
 * Figma-matched single analysis page (/tahleel/{slug}/).
 *
 * Implements Figma node 243:21096 (desktop + mobile, light + dark) with
 * featured image, dynamic plugin-backed mentioned assets, quotes, FAQs,
 * author profile, mobile section jump bar, and related articles.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\AnalysisContent\analysis_payload;
use function Alborsa\Theme\AnalysisContent\prepare_content_with_anchors;
use function Alborsa\Theme\AnalysisContent\related_analyses;
use function Alborsa\Theme\AnalysisContent\related_badge_label;
use function Alborsa\Theme\NewsContent\provenance;
use function Alborsa\Theme\NewsContent\reading_label;
use function Alborsa\Theme\NewsContent\reading_minutes;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$article = get_post();
	if ( ! $article instanceof WP_Post ) {
		continue;
	}

	$is_protected     = post_password_required( $article );
	$tahleel_url      = post_type_archive_url( 'alb_analysis', 'tahleel' );
	$payload          = analysis_payload( $article );
	$mentioned_assets = $is_protected ? array() : $payload['mentioned_assets'];
	$assets_note      = $payload['assets_note'];
	$faqs             = $is_protected ? array() : $payload['faqs'];
	$author           = $payload['author'];
	$reading_time     = reading_minutes( $article );
	$provenance_data  = provenance( $article );
	$related_posts    = related_analyses( $article, 3 );
	$raw_excerpt      = ! $is_protected && has_excerpt( $article ) ? trim( (string) get_the_excerpt( $article ) ) : '';

	$rendered_body = $is_protected
		? ''
		: apply_filters( 'the_content', (string) $article->post_content );
	$body_model    = prepare_content_with_anchors( is_string( $rendered_body ) ? $rendered_body : '' );

	// Build mobile quick-jump anchor tabs from H2 headings + Mentioned Assets + FAQs.
	$jump_tabs = $body_model['sections'];
	if ( array() !== $mentioned_assets ) {
		$jump_tabs[] = array(
			'id'          => 'alb-an-assets',
			'label'       => __( 'الأصول المذكورة', 'alborsa' ),
			'short_label' => __( 'الأصول', 'alborsa' ),
		);
	}
	if ( array() !== $faqs ) {
		$jump_tabs[] = array(
			'id'          => 'alb-an-faq',
			'label'       => __( 'أسئلة شائعة', 'alborsa' ),
			'short_label' => __( 'أسئلة', 'alborsa' ),
		);
	}

	$disclaimer_text = '' !== $provenance_data['disclosure']
		? $provenance_data['disclosure']
		: __( 'هذا المحتوى للمعلومات والتعليم وليس نصيحة مالية. الأداء السابق لا يضمن النتائج المستقبلية، وقرار الاستثمار ومسؤوليته يعودان إليك.', 'alborsa' );

	$has_provenance = '' !== $provenance_data['source_name']
		|| $provenance_data['reviewer'] instanceof WP_User
		|| '' !== $provenance_data['last_reviewed'];
	?>
	<article <?php post_class( 'alb-an-page' ); ?>>
		<div class="site-container alb-an-shell">
			<nav class="alb-an-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
				<span aria-hidden="true">‹</span>
				<a href="<?php echo esc_url( $tahleel_url ); ?>"><?php esc_html_e( 'التحليل', 'alborsa' ); ?></a>
				<span aria-hidden="true">‹</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<header class="alb-an-header">
				<h1 class="alb-an-title"><?php the_title(); ?></h1>

				<?php if ( '' !== $raw_excerpt ) : ?>
					<p class="alb-an-dek"><?php echo esc_html( $raw_excerpt ); ?></p>
				<?php endif; ?>

				<div class="alb-an-meta">
					<div class="alb-an-meta__author">
						<span class="alb-an-avatar alb-an-avatar--sm" aria-hidden="true"><?php echo esc_html( $author['initial'] ); ?></span>
						<strong class="alb-an-meta__name"><?php echo esc_html( $author['name'] ); ?></strong>
					</div>
					<time class="alb-an-meta__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $article ) ); ?>">
						<?php echo esc_html( get_the_date( '', $article ) ); ?>
					</time>
					<span class="alb-an-meta__sep" aria-hidden="true">|</span>
					<span class="alb-an-meta__reading"><?php echo esc_html( reading_label( $reading_time ) ); ?></span>
				</div>

				<div class="alb-an-actions">
					<button
						class="alb-an-action"
						type="button"
						data-analysis-save
						data-post-id="<?php echo esc_attr( (string) $article->ID ); ?>"
						aria-pressed="false"
					>
						<svg class="alb-an-action__icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none">
							<path d="M6.75 4.75h10.5v14.5L12 16l-5.25 3.25V4.75Z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" />
						</svg>
						<span data-save-label><?php esc_html_e( 'احفظ المقال', 'alborsa' ); ?></span>
					</button>

					<button
						class="alb-an-action"
						type="button"
						data-analysis-share
						data-share-url="<?php echo esc_url( (string) get_permalink( $article ) ); ?>"
						data-share-title="<?php echo esc_attr( wp_strip_all_tags( (string) get_the_title( $article ) ) ); ?>"
					>
						<svg class="alb-an-action__icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none">
							<circle cx="18" cy="5" r="2.25" stroke="currentColor" stroke-width="1.75" />
							<circle cx="6" cy="12" r="2.25" stroke="currentColor" stroke-width="1.75" />
							<circle cx="18" cy="19" r="2.25" stroke="currentColor" stroke-width="1.75" />
							<path d="m8 11 7.8-4.6M8 13l7.8 4.6" stroke="currentColor" stroke-width="1.75" />
						</svg>
						<span><?php esc_html_e( 'شارك', 'alborsa' ); ?></span>
					</button>

					<p class="alb-an-action-status" aria-live="polite" data-analysis-status></p>
				</div>
			</header>

			<?php if ( ! $is_protected && has_post_thumbnail( $article ) ) : ?>
				<figure class="alb-an-hero">
					<?php echo wp_kses_post( get_the_post_thumbnail( $article, 'alborsa-feature', array( 'loading' => 'eager' ) ) ); ?>
					<?php
					$thumb_caption = wp_get_attachment_caption( (int) get_post_thumbnail_id( $article ) );
					if ( is_string( $thumb_caption ) && '' !== trim( $thumb_caption ) ) :
						?>
						<figcaption class="alb-an-hero__caption"><?php echo esc_html( $thumb_caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>

			<?php if ( count( $jump_tabs ) >= 2 ) : ?>
				<nav class="alb-an-jump" aria-label="<?php esc_attr_e( 'التنقل السريع داخل التحليل', 'alborsa' ); ?>" data-analysis-jump>
					<ul class="alb-an-jump__list">
						<?php foreach ( $jump_tabs as $tab_index => $tab ) : ?>
							<li>
								<a
									class="alb-an-jump__link<?php echo 0 === $tab_index ? ' is-active' : ''; ?>"
									href="#<?php echo esc_attr( $tab['id'] ); ?>"
									data-jump-target="<?php echo esc_attr( $tab['id'] ); ?>"
								>
									<?php echo esc_html( $tab['short_label'] ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<div class="entry-content alb-an-body">
				<?php
				if ( $is_protected ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML.
					echo get_the_password_form( $article );
				} else {
					echo wp_kses_post( $body_model['content'] );
				}

				wp_link_pages(
					array(
						'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'صفحات التحليل', 'alborsa' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php if ( array() !== $mentioned_assets ) : ?>
				<section class="alb-an-assets" id="alb-an-assets" aria-labelledby="alb-an-assets-title">
					<header class="alb-an-section-head">
						<h2 id="alb-an-assets-title"><?php esc_html_e( 'الأصول المذكورة', 'alborsa' ); ?></h2>
						<p class="alb-an-assets__note"><?php echo esc_html( $assets_note ); ?></p>
					</header>

					<div class="alb-an-assets__grid">
						<?php foreach ( $mentioned_assets as $asset_item ) : ?>
							<?php
							$direction_class = 'up' === $asset_item['direction']
								? 'is-up'
								: ( 'down' === $asset_item['direction'] ? 'is-down' : 'is-flat' );
							$arrow_glyph     = 'up' === $asset_item['direction']
								? '▲'
								: ( 'down' === $asset_item['direction'] ? '▼' : '' );
							$has_link        = '' !== $asset_item['url'];
							$tag_name        = $has_link ? 'a' : 'article';
							?>
							<<?php echo esc_html( $tag_name ); ?>
								class="alb-an-asset-card"
								<?php if ( $has_link ) : ?>
									href="<?php echo esc_url( $asset_item['url'] ); ?>"
								<?php endif; ?>
								data-analysis-quote-id="<?php echo esc_attr( (string) $asset_item['id'] ); ?>"
							>
								<div class="alb-an-asset-card__id">
									<span class="alb-an-asset-card__symbol" dir="ltr"><?php echo esc_html( $asset_item['symbol'] ); ?></span>
									<span class="alb-an-asset-card__name"><?php echo esc_html( $asset_item['name'] ); ?></span>
								</div>
								<div class="alb-an-asset-card__quote">
									<strong class="alb-an-asset-card__price" dir="ltr" data-quote-price><?php echo esc_html( $asset_item['price_fmt'] ); ?></strong>
									<span class="alb-an-asset-card__change <?php echo esc_attr( $direction_class ); ?>" dir="ltr" data-quote-change>
										<?php if ( '' !== $arrow_glyph ) : ?>
											<span class="alb-an-asset-card__arrow" aria-hidden="true"><?php echo esc_html( $arrow_glyph ); ?></span>
										<?php endif; ?>
										<span data-quote-pct><?php echo esc_html( $asset_item['pct_fmt'] ); ?></span>
									</span>
								</div>
							</<?php echo esc_html( $tag_name ); ?>>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( array() !== $faqs ) : ?>
				<section class="alb-an-faq" id="alb-an-faq" aria-labelledby="alb-an-faq-title">
					<h2 class="alb-an-faq__heading" id="alb-an-faq-title"><?php esc_html_e( 'أسئلة شائعة', 'alborsa' ); ?></h2>

					<div class="alb-an-faq__list">
						<?php foreach ( $faqs as $faq_index => $faq ) : ?>
							<details class="alb-an-faq__item"<?php echo 0 === $faq_index ? ' open' : ''; ?>>
								<summary class="alb-an-faq__question">
									<span><?php echo esc_html( $faq['question'] ); ?></span>
									<svg class="alb-an-faq__chevron" aria-hidden="true" width="18" height="18" viewBox="0 0 20 20" fill="none">
										<path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
									</svg>
								</summary>
								<div class="alb-an-faq__answer">
									<?php echo wp_kses_post( wpautop( esc_html( $faq['answer'] ) ) ); ?>
								</div>
							</details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<aside class="alb-an-author-card" aria-label="<?php esc_attr_e( 'عن كاتب التحليل', 'alborsa' ); ?>">
				<span class="alb-an-avatar alb-an-avatar--lg" aria-hidden="true"><?php echo esc_html( $author['initial'] ); ?></span>
				<div class="alb-an-author-card__body">
					<h2 class="alb-an-author-card__name"><?php echo esc_html( $author['name'] ); ?></h2>
					<?php if ( '' !== $author['bio'] ) : ?>
						<p class="alb-an-author-card__bio"><?php echo esc_html( $author['bio'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $author['url'] ) : ?>
						<a class="alb-an-author-card__link" href="<?php echo esc_url( $author['url'] ); ?>">
							<?php esc_html_e( 'كل مقالات الكاتب', 'alborsa' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</aside>

			<?php if ( $has_provenance ) : ?>
				<aside class="alb-an-provenance" aria-labelledby="alb-an-provenance-title">
					<h2 id="alb-an-provenance-title"><?php esc_html_e( 'المصدر والمراجعة', 'alborsa' ); ?></h2>
					<div class="alb-an-provenance__items">
						<?php if ( '' !== $provenance_data['source_name'] ) : ?>
							<p>
								<strong><?php esc_html_e( 'المصدر:', 'alborsa' ); ?></strong>
								<?php if ( '' !== $provenance_data['source_url'] ) : ?>
									<a href="<?php echo esc_url( $provenance_data['source_url'] ); ?>" rel="noopener noreferrer"><?php echo esc_html( $provenance_data['source_name'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $provenance_data['source_name'] ); ?>
								<?php endif; ?>
							</p>
						<?php endif; ?>
						<?php if ( $provenance_data['reviewer'] instanceof WP_User ) : ?>
							<p><strong><?php esc_html_e( 'راجع المحتوى:', 'alborsa' ); ?></strong> <?php echo esc_html( $provenance_data['reviewer']->display_name ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $provenance_data['last_reviewed'] ) : ?>
							<p><strong><?php esc_html_e( 'آخر مراجعة:', 'alborsa' ); ?></strong> <time datetime="<?php echo esc_attr( $provenance_data['last_reviewed'] ); ?>"><?php echo esc_html( $provenance_data['last_reviewed'] ); ?></time></p>
						<?php endif; ?>
					</div>
				</aside>
			<?php endif; ?>

			<?php if ( array() !== $related_posts ) : ?>
				<section class="alb-an-related" aria-labelledby="alb-an-related-title">
					<h2 class="alb-an-related__heading" id="alb-an-related-title"><?php esc_html_e( 'مقالات ذات صلة', 'alborsa' ); ?></h2>

					<div class="alb-an-related__grid">
						<?php foreach ( $related_posts as $rel_post ) : ?>
							<?php
							$rel_permalink = (string) get_permalink( $rel_post );
							$rel_badge     = related_badge_label( $rel_post );
							?>
							<article class="alb-an-related-card">
								<?php if ( has_post_thumbnail( $rel_post ) ) : ?>
									<a class="alb-an-related-card__media" href="<?php echo esc_url( $rel_permalink ); ?>" tabindex="-1" aria-hidden="true">
										<?php echo wp_kses_post( get_the_post_thumbnail( $rel_post, 'alborsa-card', array( 'loading' => 'lazy' ) ) ); ?>
									</a>
								<?php endif; ?>
								<div class="alb-an-related-card__body">
									<span class="alb-an-related-card__badge"><?php echo esc_html( $rel_badge ); ?></span>
									<h3 class="alb-an-related-card__title">
										<a href="<?php echo esc_url( $rel_permalink ); ?>"><?php echo esc_html( get_the_title( $rel_post ) ); ?></a>
									</h3>
									<time class="alb-an-related-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $rel_post ) ); ?>">
										<?php echo esc_html( get_the_date( '', $rel_post ) ); ?>
									</time>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<aside class="alb-an-disclaimer" aria-label="<?php esc_attr_e( 'إخلاء مسؤولية مالية', 'alborsa' ); ?>">
				<svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" fill="none">
					<circle cx="9" cy="9" r="6.75" stroke="currentColor" stroke-width="1.5" />
					<path d="M9 8.25v4M9 5.75h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
				</svg>
				<p><?php echo esc_html( $disclaimer_text ); ?></p>
			</aside>
		</div>
	</article>
	<?php
endwhile;

get_footer();
