<?php
/**
 * Homepage start-learning column with three progressive tracks.
 *
 * @package Alborsa
 */

declare(strict_types=1);

use function Alborsa\Theme\HomeContent\section_header;
use function Alborsa\Theme\TemplateTags\post_type_archive_url;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$archive_url = post_type_archive_url( 'alb_guide', 'taleem' );
$levels      = isset( $args['education_levels'] ) && is_array( $args['education_levels'] ) && array() !== $args['education_levels']
	? $args['education_levels']
	: array(
		array(
			'slug'        => 'beginner',
			'bars'        => 1,
			'title'       => __( 'مبتدئ', 'alborsa' ),
			'description' => __( 'ما هو السهم وكيف تفتح محفظة وتشتري أول سهم.', 'alborsa' ),
		),
		array(
			'slug'        => 'intermediate',
			'bars'        => 2,
			'title'       => __( 'متوسط', 'alborsa' ),
			'description' => __( 'قراءة القوائم المالية وإدارة المخاطر وأوامر البيع والشراء.', 'alborsa' ),
		),
		array(
			'slug'        => 'advanced',
			'bars'        => 3,
			'title'       => __( 'متقدم', 'alborsa' ),
			'description' => __( 'التحليل الأساسي وبناء محفظة والتداول بالهامش.', 'alborsa' ),
		),
	);
?>
<div class="home-education" aria-labelledby="home-education-title">
	<?php
	section_header(
		'home-education-title',
		__( 'ابدأ التعلّم', 'alborsa' ),
		__( 'كل الدروس', 'alborsa' ),
		$archive_url
	);
	?>

	<ul class="home-education__list">
		<?php foreach ( $levels as $level ) : ?>
			<?php
			$active_bars = max( 1, min( 3, (int) ( $level['bars'] ?? 1 ) ) );
			$level_slug  = sanitize_title( (string) ( $level['slug'] ?? '' ) );
			$level_url   = $archive_url;
			if ( '' !== $level_slug && taxonomy_exists( 'alb_guide_level' ) ) {
				$level_term = get_term_by( 'slug', $level_slug, 'alb_guide_level' );
				if ( $level_term instanceof \WP_Term ) {
					$term_link = get_term_link( $level_term );
					if ( is_string( $term_link ) ) {
						$level_url = $term_link;
					}
				}
			}
			?>
			<li>
				<a class="home-education-card" href="<?php echo esc_url( $level_url ); ?>">
					<span class="home-level-bars" aria-hidden="true">
						<span class="home-level-bars__bar is-active"></span>
						<span class="<?php echo esc_attr( $active_bars >= 2 ? 'home-level-bars__bar is-active' : 'home-level-bars__bar' ); ?>"></span>
						<span class="<?php echo esc_attr( $active_bars >= 3 ? 'home-level-bars__bar is-active' : 'home-level-bars__bar' ); ?>"></span>
					</span>
					<span class="home-education-card__body">
						<strong><?php echo esc_html( (string) ( $level['title'] ?? '' ) ); ?></strong>
						<small><?php echo esc_html( (string) ( $level['description'] ?? '' ) ); ?></small>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
