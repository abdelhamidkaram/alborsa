<?php // phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress CPT archive hierarchy requires the alb_country slug.
/**
 * Countries archive page (/countries/) listing available countries and upcoming GCC coverage.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use Alborsa\Platform\Modules\Countries\CountryPresenter;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$presenter   = class_exists( CountryPresenter::class ) ? CountryPresenter::from_wordpress() : null;
$groups      = null !== $presenter ? $presenter->archive_groups() : array(
	'available'   => array(),
	'coming_soon' => array(),
);
$available   = $groups['available'];
$coming_soon = $groups['coming_soon'];
$markets_url = section_url( 'aswaq' );
?>
<div class="alb-ct-page alb-ct-archive">
	<div class="site-container alb-ct-top">
		<nav class="alb-ct-breadcrumbs" aria-label="<?php esc_attr_e( 'مسار التصفح', 'alborsa' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'الرئيسية', 'alborsa' ); ?></a>
			<span aria-hidden="true">‹</span>
			<strong><?php esc_html_e( 'كل الدول', 'alborsa' ); ?></strong>
		</nav>

		<header class="alb-ct-archive-header">
			<h1><?php esc_html_e( 'الأسواق المالية حسب الدولة', 'alborsa' ); ?></h1>
			<p><?php esc_html_e( 'تعرّف على البورصات والجهات الرقابية والوسطاء المرخّصين وأسعار الصرف لكل دولة متاحة في البورصة.', 'alborsa' ); ?></p>
		</header>

		<section class="alb-ct-section" aria-labelledby="alb-ct-available-title">
			<div class="alb-ct-section__head">
				<h2 id="alb-ct-available-title"><?php esc_html_e( 'الدول المتاحة حالياً', 'alborsa' ); ?></h2>
				<span class="alb-ct-section__meta">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of available countries. */
							__( '%d متاحة الآن', 'alborsa' ),
							count( $available )
						)
					);
					?>
				</span>
			</div>
			<div class="alb-ct-ruler" aria-hidden="true"></div>

			<?php if ( array() === $available ) : ?>
				<p class="alb-ct-section__intro"><?php esc_html_e( 'نعمل حالياً على تجهيز بيانات الدول، يمكنك تصفح أسعار الأسواق مباشرة.', 'alborsa' ); ?></p>
			<?php else : ?>
				<div class="alb-ct-archive-featured-grid">
					<?php foreach ( $available as $country ) : ?>
						<?php $idx = is_array( $country['primary_index'] ?? null ) ? $country['primary_index'] : array(); ?>
						<article class="alb-ct-archive-card">
							<div class="alb-ct-archive-card__head">
								<span class="alb-ct-code-mark" dir="ltr" aria-hidden="true"><?php echo esc_html( (string) $country['code'] ); ?></span>
								<div>
									<span class="alb-ct-live-pill"><?php esc_html_e( 'متاحة الآن', 'alborsa' ); ?></span>
									<h3>
										<a href="<?php echo esc_url( (string) $country['url'] ); ?>">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %s: country name. */
													__( 'الأسواق المالية في %s', 'alborsa' ),
													(string) $country['name']
												)
											);
											?>
										</a>
									</h3>
								</div>
							</div>

							<?php if ( ! empty( $country['subtitle'] ) ) : ?>
								<p class="alb-ct-archive-card__desc"><?php echo esc_html( (string) $country['subtitle'] ); ?></p>
							<?php endif; ?>

							<dl class="alb-ct-archive-card__meta">
								<?php if ( ! empty( $idx['price'] ) ) : ?>
									<div>
										<dt><?php echo esc_html( (string) ( $idx['name'] ?? __( 'المؤشر الرئيسي', 'alborsa' ) ) ); ?></dt>
										<dd dir="ltr"><?php echo esc_html( (string) $idx['price'] ); ?></dd>
									</div>
								<?php endif; ?>
								<?php if ( ! empty( $country['primary_regulator'] ) ) : ?>
									<div>
										<dt><?php esc_html_e( 'الجهة الرقابية', 'alborsa' ); ?></dt>
										<dd><?php echo esc_html( (string) $country['primary_regulator'] ); ?></dd>
									</div>
								<?php endif; ?>
								<?php if ( ! empty( $country['currency_name'] ) ) : ?>
									<div>
										<dt><?php esc_html_e( 'العملة', 'alborsa' ); ?></dt>
										<dd><?php echo esc_html( (string) $country['currency_name'] ); ?></dd>
									</div>
								<?php endif; ?>
							</dl>

							<div class="alb-ct-archive-card__actions">
								<a class="alb-ct-btn alb-ct-btn--primary" href="<?php echo esc_url( (string) $country['url'] ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: country name. */
											__( 'استكشف أسواق %s', 'alborsa' ),
											(string) $country['name']
										)
									);
									?>
								</a>
								<a class="alb-ct-btn alb-ct-btn--outline" href="<?php echo esc_url( $markets_url ); ?>"><?php esc_html_e( 'أسعار الأسواق', 'alborsa' ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( array() !== $coming_soon ) : ?>
			<section class="alb-ct-section" aria-labelledby="alb-ct-upcoming-title">
				<div class="alb-ct-section__head">
					<h2 id="alb-ct-upcoming-title"><?php esc_html_e( 'دول نعمل على تجهيز بياناتها قريباً', 'alborsa' ); ?></h2>
					<span class="alb-ct-section__meta">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of upcoming countries. */
								__( '%d دول قريباً', 'alborsa' ),
								count( $coming_soon )
							)
						);
						?>
					</span>
				</div>
				<div class="alb-ct-ruler" aria-hidden="true"></div>

				<div class="alb-ct-countries-grid">
					<?php foreach ( $coming_soon as $ct ) : ?>
						<a class="alb-ct-country-tile" href="<?php echo esc_url( (string) $ct['url'] ); ?>">
							<span class="alb-ct-country-tile__code" dir="ltr" aria-hidden="true"><?php echo esc_html( (string) $ct['code'] ); ?></span>
							<span class="alb-ct-country-tile__text">
								<strong><?php echo esc_html( (string) $ct['name'] ); ?></strong>
								<?php if ( ! empty( $ct['short_markets'] ) ) : ?>
									<small><?php echo esc_html( (string) $ct['short_markets'] ); ?></small>
								<?php endif; ?>
							</span>
							<span class="alb-ct-country-tile__pill"><?php esc_html_e( 'قريباً', 'alborsa' ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
