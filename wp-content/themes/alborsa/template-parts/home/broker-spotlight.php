<?php
/**
 * Homepage broker spotlight section.
 *
 * Preview mode renders a clearly labelled sample card from the Figma layout.
 * Outside preview mode, an honest unavailable state is shown while broker
 * scoring methodology (D-004) and affiliate policy (D-005) remain open.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\TemplateTags\section_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_preview  = ! empty( $args['is_preview'] );
$broker      = isset( $args['broker'] ) && is_array( $args['broker'] ) ? $args['broker'] : array();
$brokers_url = section_url( 'brokers' );
?>
<section class="home-section home-broker" aria-labelledby="home-broker-title">
	<div class="site-container">
		<?php
		section_header(
			'home-broker-title',
			__( 'وسيط الشهر', 'alborsa' ),
			__( 'كل الوسطاء', 'alborsa' ),
			$brokers_url
		);
		?>

		<?php if ( $is_preview && array() !== $broker ) : ?>
			<article class="home-broker-card">
				<div class="home-broker-card__identity">
					<div class="home-broker-card__head">
						<span class="home-broker-card__mark" aria-hidden="true"><?php echo esc_html( (string) ( $broker['monogram'] ?? 'ن' ) ); ?></span>
						<div class="home-broker-card__titles">
							<span class="badge badge--featured home-broker-card__badge"><?php echo esc_html( (string) ( $broker['badge'] ?? '' ) ); ?></span>
							<h3><?php echo esc_html( (string) ( $broker['name'] ?? '' ) ); ?></h3>
						</div>
					</div>
					<p class="home-broker-card__summary"><?php echo esc_html( (string) ( $broker['summary'] ?? '' ) ); ?></p>
					<dl class="home-broker-card__specs">
						<div>
							<dt><?php esc_html_e( 'حد أدنى للإيداع', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( (string) ( $broker['min_deposit'] ?? '' ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'العمولة', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( (string) ( $broker['commission'] ?? '' ) ); ?></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'الترخيص', 'alborsa' ); ?></dt>
							<dd><?php echo esc_html( (string) ( $broker['regulator'] ?? '' ) ); ?></dd>
						</div>
					</dl>
				</div>

				<div class="home-broker-card__score">
					<div class="home-broker-card__score-pill" dir="ltr">
						<strong><?php echo esc_html( (string) ( $broker['score'] ?? '' ) ); ?></strong>
						<span>/ <?php echo esc_html( (string) ( $broker['score_scale'] ?? '10' ) ); ?></span>
					</div>
					<p><?php echo esc_html( (string) ( $broker['score_label'] ?? '' ) ); ?></p>
				</div>

				<div class="home-broker-card__actions">
					<a class="button button--primary" href="<?php echo esc_url( $brokers_url ); ?>" aria-describedby="home-broker-disclosure"><?php echo esc_html( (string) ( $broker['cta_label'] ?? '' ) ); ?></a>
					<a class="home-broker-card__review-link" href="<?php echo esc_url( $brokers_url ); ?>"><?php echo esc_html( (string) ( $broker['review_label'] ?? '' ) ); ?></a>
				</div>
			</article>
			<p id="home-broker-disclosure" class="home-broker__disclosure"><?php echo esc_html( (string) ( $broker['disclosure'] ?? '' ) ); ?></p>
		<?php else : ?>
			<div class="home-broker-empty">
				<div>
					<h3><?php esc_html_e( 'الوسيط المميز يبدأ من منهجية معلنة', 'alborsa' ); ?></h3>
					<p><?php esc_html_e( 'لن نعرض توصية أو رابط فتح حساب قبل توثيق التراخيص، أوزان التقييم، الإفصاح التجاري، وسياسة التحقق من المراجعات.', 'alborsa' ); ?></p>
				</div>
				<div class="home-broker-empty__state">
					<span class="status-dot status-dot--unavailable" aria-hidden="true"></span>
					<strong><?php esc_html_e( 'لا يوجد وسيط معتمد حالياً', 'alborsa' ); ?></strong>
					<a href="<?php echo esc_url( $brokers_url ); ?>"><?php esc_html_e( 'تعرف على قسم الوسطاء', 'alborsa' ); ?></a>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
