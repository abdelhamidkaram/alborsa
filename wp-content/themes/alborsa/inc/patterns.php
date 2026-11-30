<?php
/**
 * Theme block pattern categories.
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\Patterns;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register pattern hooks.
 */
function register_hooks(): void {
	add_action( 'init', __NAMESPACE__ . '\\register_categories' );
}

/**
 * Register custom block pattern categories for Alborsa templates.
 */
function register_categories(): void {
	if ( ! function_exists( 'register_block_pattern_category' ) ) {
		return;
	}

	register_block_pattern_category(
		'alborsa-static-pages',
		array(
			'label'       => __( 'الصفحات الثابتة — البورصة', 'alborsa' ),
			'description' => __( 'أنماط جاهزة لصفحات عن البورصة والسياسات والإفصاحات مطابقة لنظام التصميم.', 'alborsa' ),
		)
	);

	register_block_pattern_category(
		'alborsa-brokers',
		array(
			'label'       => __( 'صفحات الوسطاء — البورصة', 'alborsa' ),
			'description' => __( 'أنماط جاهزة لدليل الوسطاء وبطاقات التقييم والأسئلة الشائعة مطابقة لنظام التصميم.', 'alborsa' ),
		)
	);
}
