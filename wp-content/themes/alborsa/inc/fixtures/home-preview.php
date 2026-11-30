<?php
/**
 * Synthetic preview fixtures for homepage content modules.
 *
 * Loaded only when preview mode is active so design reviews never
 * write sample rows into WordPress tables or market storage.
 *
 * @package Alborsa
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'most_active' => array(
		array(
			'name'         => __( 'أرامكو السعودية', 'alborsa' ),
			'symbol'       => '2222',
			'price'        => '28.40',
			'change'       => '+0.71%',
			'volume_label' => __( '18.6 مليون', 'alborsa' ),
			'volume_ratio' => 100,
		),
		array(
			'name'         => __( 'مصرف الراجحي', 'alborsa' ),
			'symbol'       => '1120',
			'price'        => '94.10',
			'change'       => '+1.52%',
			'volume_label' => __( '8.2 مليون', 'alborsa' ),
			'volume_ratio' => 44,
		),
		array(
			'name'         => __( 'سابك', 'alborsa' ),
			'symbol'       => '2010',
			'price'        => '81.80',
			'change'       => '-0.56%',
			'volume_label' => __( '7.1 مليون', 'alborsa' ),
			'volume_ratio' => 38,
		),
		array(
			'name'         => __( 'البنك الأهلي', 'alborsa' ),
			'symbol'       => '1180',
			'price'        => '39.20',
			'change'       => '+0.85%',
			'volume_label' => __( '5.8 مليون', 'alborsa' ),
			'volume_ratio' => 31,
		),
		array(
			'name'         => __( 'معادن', 'alborsa' ),
			'symbol'       => '1211',
			'price'        => '46.50',
			'change'       => '-1.12%',
			'volume_label' => __( '4.9 مليون', 'alborsa' ),
			'volume_ratio' => 26,
		),
	),
	'broker'      => array(
		'monogram'     => __( 'ن', 'alborsa' ),
		'badge'        => __( 'وسيط الشهر، أكتوبر · معاينة', 'alborsa' ),
		'name'         => __( 'نخيل كابيتال', 'alborsa' ),
		'summary'      => __( 'عمولة 0.12% على الأسهم السعودية، وهي أقل من متوسط من راجعناهم، ودعم يرد بالعربي خلال 3 دقائق.', 'alborsa' ),
		'min_deposit'  => __( '1,000 ريال', 'alborsa' ),
		'commission'   => '0.12%',
		'regulator'    => __( 'هيئة السوق المالية', 'alborsa' ),
		'score'        => '9.2',
		'score_scale'  => '10',
		'score_label'  => __( 'تقييم معاينة تجريبي', 'alborsa' ),
		'cta_label'    => __( 'افتح حساباً لدى نخيل', 'alborsa' ),
		'review_label' => __( 'اقرأ المراجعة', 'alborsa' ),
		'disclosure'   => __( 'عينة معاينة للتصميم · قد نحصل على عمولة إذا فتحت حساباً من هذا الرابط، ولا يؤثر ذلك في التقييم.', 'alborsa' ),
	),
	'news'        => array(
		array(
			'time'  => '15:24',
			'title' => __( 'تاسي يغلق مرتفعاً 1.2% بدعم من أسهم البنوك', 'alborsa' ),
		),
		array(
			'time'  => '14:02',
			'title' => __( 'برنت يستقر قرب 84 دولاراً قبل اجتماع أوبك+', 'alborsa' ),
		),
		array(
			'time'  => '11:18',
			'title' => __( 'موافقة على طرح جديد في السوق الرئيسية والاكتتاب يبدأ الأحد', 'alborsa' ),
		),
	),
	'analyses'    => array(
		array(
			'badge'   => __( 'تحليل فني', 'alborsa' ),
			'title'   => __( 'تاسي أمام مقاومة 12,500: ماذا يقول الحجم؟', 'alborsa' ),
			'byline'  => __( 'فهد القحطاني · قبل ساعتين', 'alborsa' ),
			'graphic' => 'line',
		),
		array(
			'badge'   => __( 'تحليل أساسي', 'alborsa' ),
			'title'   => __( 'كيف تقرأ نتائج البنوك السعودية للربع الثالث', 'alborsa' ),
			'byline'  => __( 'نورة الحربي · أمس', 'alborsa' ),
			'graphic' => 'bars',
		),
	),
	'education'   => array(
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
	),
	'newsletter'  => array(
		'title'       => __( 'نشرة البورصة', 'alborsa' ),
		'description' => __( 'ملخص السوق في بريدك 7:30 صباحاً بتوقيت الرياض، قبل افتتاح تداول كل يوم عمل.', 'alborsa' ),
		'placeholder' => 'name@example.com',
		'cta'         => __( 'اشترك في النشرة', 'alborsa' ),
		'kicker'      => __( 'ملخص صباحي مختصر', 'alborsa' ),
		'list_title'  => __( 'السوق تغيّر، وأهم ما يصلك قبل الافتتاح:', 'alborsa' ),
		'bullets'     => array(
			__( 'تاسي أغلق عند 12,450 نقطة، والبنوك أكبر الرابحين.', 'alborsa' ),
			__( 'قراءة رقمية لحركة المؤشر وأهم سهمين تحت المتابعة.', 'alborsa' ),
			__( 'مواعيد النتائج المالية والتوزيعات النقدية والاكتتابات.', 'alborsa' ),
		),
	),
);
