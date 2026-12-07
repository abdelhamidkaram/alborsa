<?php
/**
 * Figma-matched Education preview fixtures (used only in preview mode when
 * no published alb_guide / alb_glossary content exists yet).
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\Fixtures;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preview Hub (/taleem/) data matching the Figma Education home frame.
 *
 * @param string $archive_url Base /taleem/ URL.
 * @return array<string, mixed>
 */
function education_hub_preview( string $archive_url ): array {
	$track_url  = add_query_arg( 'preview_track', 'stocks-basics', $archive_url );
	$lesson_url = add_query_arg( 'preview_lesson', 'what-is-a-stock', $archive_url );

	$glossary = array(
		array(
			'id'         => 9001,
			'title'      => 'أمر شراء',
			'en_term'    => 'Buy Order',
			'definition' => 'طلب لشراء كمية من سهم بسعر السوق أو بسعر تحدده.',
			'letter'     => 'أ',
		),
		array(
			'id'         => 9002,
			'title'      => 'أمر وقف الخسارة',
			'en_term'    => 'Stop-Loss Order',
			'definition' => 'أمر يبيع الأصل تلقائياً إذا وصل السعر إلى مستوى تحدده للحد من الخسارة.',
			'letter'     => 'أ',
		),
		array(
			'id'         => 9003,
			'title'      => 'اكتتاب',
			'en_term'    => 'IPO',
			'definition' => 'طرح أسهم شركة للجمهور لأول مرة قبل إدراجها في السوق.',
			'letter'     => 'أ',
		),
		array(
			'id'         => 9004,
			'title'      => 'توزيعات أرباح',
			'en_term'    => 'Dividends',
			'definition' => 'جزء من أرباح الشركة يُدفع للمساهمين نقداً أو أسهماً.',
			'letter'     => 'ت',
		),
		array(
			'id'         => 9005,
			'title'      => 'تنويع',
			'en_term'    => 'Diversification',
			'definition' => 'توزيع الاستثمار على أصول وقطاعات مختلفة لتقليل أثر خسارة أحدها.',
			'letter'     => 'ت',
		),
		array(
			'id'         => 9006,
			'title'      => 'رافعة مالية',
			'en_term'    => 'Leverage',
			'definition' => 'تداول بمبلغ أكبر من رأس مالك بالاقتراض من الوسيط. تضاعف الربح والخسارة معاً.',
			'letter'     => 'ر',
		),
		array(
			'id'         => 9007,
			'title'      => 'سهم',
			'en_term'    => 'Stock',
			'definition' => 'حصة من ملكية شركة تعطي صاحبها حق نصيب من الأرباح الموزعة.',
			'letter'     => 'س',
		),
		array(
			'id'         => 9008,
			'title'      => 'سيولة',
			'en_term'    => 'Liquidity',
			'definition' => 'سهولة بيع الأصل بسعره العادل دون أن يتحرك السعر بشدة.',
			'letter'     => 'س',
		),
		array(
			'id'         => 9009,
			'title'      => 'صكوك',
			'en_term'    => 'Sukuk',
			'definition' => 'أدوات مالية متوافقة مع الشريعة تمثل حصة شائعة في ملكية أصول أو منافع.',
			'letter'     => 'ص',
		),
		array(
			'id'         => 9010,
			'title'      => 'فارق السعر',
			'en_term'    => 'Spread',
			'definition' => 'الفرق بين أعلى سعر يطلبه المشتري وأقل سعر يعرضه البائع في السوق.',
			'letter'     => 'ف',
		),
		array(
			'id'         => 9011,
			'title'      => 'قيمة سوقية',
			'en_term'    => 'Market Cap',
			'definition' => 'سعر السهم مضروباً في عدد أسهم الشركة، وتعبر عن حجمها في السوق.',
			'letter'     => 'ق',
		),
		array(
			'id'         => 9012,
			'title'      => 'مؤشر السوق',
			'en_term'    => 'Market Index',
			'definition' => 'مقياس رقمي يتتبع أداء مجموعة مختارة من الأسهم ليعكس اتجاه السوق.',
			'letter'     => 'م',
		),
		array(
			'id'         => 9013,
			'title'      => 'نقطة الفوركس',
			'en_term'    => 'Pip',
			'definition' => 'أصغر وحدة قياس قياسية لتغير سعر زوج العملات في سوق الصرف الأجنبي.',
			'letter'     => 'ن',
		),
		array(
			'id'         => 9014,
			'title'      => 'هامش التداول',
			'en_term'    => 'Margin',
			'definition' => 'الضمان المالي المطلوب في حسابك لفتح صفقة بالرافعة المالية والإبقاء عليها.',
			'letter'     => 'ه',
		),
	);

	$letters = array( 'أ', 'ت', 'ر', 'س', 'ص', 'ف', 'ق', 'م', 'ن', 'ه' );

	$videos = array(
		array(
			'id'            => 8101,
			'title'         => 'ما هو السهم في 4 دقائق',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '4:12',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $lesson_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8102,
			'title'         => 'كيف تقرأ شاشة التداول',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '6:30',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
		array(
			'id'            => 8103,
			'title'         => 'الفرق بين الأمر السوقي والمحدد',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '5:05',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8104,
			'title'         => 'الشموع اليابانية للمبتدئين',
			'track_name'    => 'التحليل الفني',
			'duration'      => '8:10',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
		array(
			'id'            => 8105,
			'title'         => 'كيف تعمل توزيعات الأرباح النقدية',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '5:40',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8106,
			'title'         => 'قراءة مؤشر تاسي في 5 دقائق',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '5:18',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
		array(
			'id'            => 8107,
			'title'         => 'إدارة المخاطر وتحديد وقف الخسارة',
			'track_name'    => 'تداول الفوركس',
			'duration'      => '7:15',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8108,
			'title'         => 'توزيع المحفظة بين القطاعات',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '6:05',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
		array(
			'id'            => 8109,
			'title'         => 'فهم القوائم المالية للشركات',
			'track_name'    => 'التحليل الفني والأساسي',
			'duration'      => '9:20',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8110,
			'title'         => 'كيف تتحقق من شرعية الأسهم',
			'track_name'    => 'التمويل الإسلامي',
			'duration'      => '6:45',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
		array(
			'id'            => 8111,
			'title'         => 'مخاطر العملات الرقمية وحفظ المحفظة',
			'track_name'    => 'الكريبتو',
			'duration'      => '7:50',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'line',
		),
		array(
			'id'            => 8112,
			'title'         => 'أخطاء المبتدئين الشائعة في البورصة',
			'track_name'    => 'أساسيات الأسهم',
			'duration'      => '8:35',
			'video_url'     => '',
			'embed_url'     => '',
			'lesson_url'    => $track_url,
			'thumbnail_url' => '',
			'chart_style'   => 'bars',
		),
	);

	return array(
		'is_preview'       => true,
		'has_content'      => true,
		'start_url'        => $track_url,
		'levels'           => array(
			array(
				'id'            => 1,
				'slug'          => 'beginner',
				'name'          => 'مبتدئ',
				'description'   => 'السهم، وفتح الحساب، وأول صفقة.',
				'bars'          => 1,
				'lesson_count'  => 6,
				'total_minutes' => 45,
				'url'           => $track_url,
			),
			array(
				'id'            => 2,
				'slug'          => 'intermediate',
				'name'          => 'متوسط',
				'description'   => 'قراءة الرسوم، وإدارة المخاطر ووقف الخسارة.',
				'bars'          => 2,
				'lesson_count'  => 8,
				'total_minutes' => 70,
				'url'           => $track_url,
			),
			array(
				'id'            => 3,
				'slug'          => 'advanced',
				'name'          => 'متقدم',
				'description'   => 'التحليل الأساسي والمحفظة والرافعة.',
				'bars'          => 3,
				'lesson_count'  => 7,
				'total_minutes' => 65,
				'url'           => $track_url,
			),
		),
		'tracks'           => array(
			array(
				'id'            => 11,
				'slug'          => 'stocks-basics',
				'name'          => 'أساسيات الأسهم',
				'description'   => 'الأسهم والتوزيعات والمؤشرات وكيف تسعّر الشركات.',
				'icon'          => 'stocks',
				'lesson_count'  => 12,
				'total_minutes' => 100,
				'url'           => $track_url,
			),
			array(
				'id'            => 12,
				'slug'          => 'forex-trading',
				'name'          => 'تداول الفوركس',
				'description'   => 'الأزواج والنقطة والرافعة وإدارة المخاطر.',
				'icon'          => 'forex',
				'lesson_count'  => 9,
				'total_minutes' => 78,
				'url'           => $track_url,
			),
			array(
				'id'            => 13,
				'slug'          => 'technical-fundamental',
				'name'          => 'التحليل الفني والأساسي',
				'description'   => 'قراءة الرسوم والمؤشرات وفهم القوائم المالية.',
				'icon'          => 'analysis',
				'lesson_count'  => 14,
				'total_minutes' => 125,
				'url'           => $track_url,
			),
			array(
				'id'            => 14,
				'slug'          => 'crypto',
				'name'          => 'الكريبتو',
				'description'   => 'العملات الرقمية والمحافظ والمخاطر وما تحتاجه قبل الشراء.',
				'icon'          => 'crypto',
				'lesson_count'  => 7,
				'total_minutes' => 58,
				'url'           => $track_url,
			),
			array(
				'id'            => 15,
				'slug'          => 'islamic-finance',
				'name'          => 'التمويل الإسلامي',
				'description'   => 'الأسهم المتوافقة مع الشريعة وزكاة الأسهم والصكوك.',
				'icon'          => 'islamic',
				'lesson_count'  => 6,
				'total_minutes' => 52,
				'url'           => $track_url,
			),
		),
		'glossary'         => $glossary,
		'glossary_letters' => $letters,
		'videos'           => $videos,
	);
}

/**
 * Preview Track (/taleem/?preview_track=stocks-basics) matching Figma track frame.
 *
 * @param string $archive_url Base /taleem/ URL.
 * @return array<string, mixed>
 */
function education_track_preview( string $archive_url ): array {
	$lesson_url = add_query_arg( 'preview_lesson', 'what-is-a-stock', $archive_url );

	return array(
		'is_preview'    => true,
		'term_id'       => 11,
		'slug'          => 'stocks-basics',
		'title'         => 'أساسيات الأسهم',
		'description'   => '12 درساً بالترتيب. كل درس يبني على ما قبله، فابدأ من الأول.',
		'total_lessons' => 12,
		'total_minutes' => 100,
		'lesson_ids'    => array( 8001, 8002, 8003, 8004, 8005, 8006, 8007, 8008, 8009, 8010, 8011, 8012 ),
		'stages'        => array(
			array(
				'key'           => 'beginner',
				'title'         => 'المرحلة الأولى: مبتدئ',
				'bars'          => 1,
				'lesson_count'  => 6,
				'total_minutes' => 45,
				'lessons'       => array(
					array(
						'id'           => 8001,
						'number'       => 1,
						'title'        => 'ما هي البورصة وكيف تعمل؟',
						'summary'      => 'من يبيع ومن يشتري، ومن ينظم السوق.',
						'read_minutes' => 6,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8002,
						'number'       => 2,
						'title'        => 'ما هو السهم وكيف تربح منه؟',
						'summary'      => 'الحصة والتوزيعات، ومثال بالأرقام من السوق السعودي.',
						'read_minutes' => 7,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8003,
						'number'       => 3,
						'title'        => 'كيف تفتح حسابك وتشتري أول سهم؟',
						'summary'      => 'اختيار الوسيط، وخطوات التحقق والإيداع.',
						'read_minutes' => 8,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8004,
						'number'       => 4,
						'title'        => 'كيف تقرأ شاشة التداول؟',
						'summary'      => 'السعر، والكمية، والطلب، وعرض السوق.',
						'read_minutes' => 8,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8005,
						'number'       => 5,
						'title'        => 'الأمر السوقي والأمر المحدد',
						'summary'      => 'متى تشتري فوراً ومتى تنتظر سعرك.',
						'read_minutes' => 8,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8006,
						'number'       => 6,
						'title'        => 'التوزيعات: متى تصرف وكيف تحسب؟',
						'summary'      => 'تاريخ الأحقية وتاريخ الصرف، والعائد على السهم.',
						'read_minutes' => 8,
						'url'          => $lesson_url,
					),
				),
			),
			array(
				'key'           => 'intermediate',
				'title'         => 'المرحلة الثانية: متوسط',
				'bars'          => 2,
				'lesson_count'  => 6,
				'total_minutes' => 55,
				'lessons'       => array(
					array(
						'id'           => 8007,
						'number'       => 7,
						'title'        => 'المؤشرات ومؤشر تداول',
						'summary'      => 'ماذا يقيس المؤشر ولماذا لا يمثل كل الأسهم.',
						'read_minutes' => 9,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8008,
						'number'       => 8,
						'title'        => 'القيمة السوقية وحجم الشركة',
						'summary'      => 'كبيرة ومتوسطة وصغيرة، وأثر ذلك على المخاطر.',
						'read_minutes' => 9,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8009,
						'number'       => 9,
						'title'        => 'الأعلى والأدنى والحجم: قراءة يوم التداول',
						'summary'      => 'ما تقوله الأرقام الأربعة عن حركة السهم.',
						'read_minutes' => 10,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8010,
						'number'       => 10,
						'title'        => 'الاكتتاب: كيف تشارك وكيف تخطط له؟',
						'summary'      => 'مراحل الطرح ونطاق السعر والتخصيص.',
						'read_minutes' => 10,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8011,
						'number'       => 11,
						'title'        => 'تنويع المحفظة بين القطاعات',
						'summary'      => 'كيف توزع استثمارك لتقليل أثر خسارة واحدة.',
						'read_minutes' => 9,
						'url'          => $lesson_url,
					),
					array(
						'id'           => 8012,
						'number'       => 12,
						'title'        => 'أخطاء المبتدئين الشائعة',
						'summary'      => 'ستة أخطاء تتكرر وكيف تتجنبها.',
						'read_minutes' => 8,
						'url'          => $lesson_url,
					),
				),
			),
		),
	);
}

/**
 * Preview Lesson (/taleem/?preview_lesson=what-is-a-stock) matching Figma lesson frame.
 *
 * @param string $archive_url Base /taleem/ URL.
 * @return array<string, mixed>
 */
function education_lesson_preview( string $archive_url ): array {
	$track_url  = add_query_arg( 'preview_track', 'stocks-basics', $archive_url );
	$lesson_url = add_query_arg( 'preview_lesson', 'what-is-a-stock', $archive_url );

	$body_html = '
		<h2>ما هو السهم؟</h2>
		<p>حين تشتري سهماً في شركة، تصبح مالكاً لجزء صغير منها. قيمة هذا الجزء تتبع أداء الشركة، وتتبع أيضاً ما يتوقعه المستثمرون عن مستقبلها. ولذلك يتحرك السعر كل يوم.</p>
		<p>الشركات المدرجة تباع أسهمها في السوق المالية، مثل <strong>تداول</strong> في السعودية. يحدد السعر ما يتفق عليه المشتري والبائع في تلك اللحظة.</p>

		<h2>كيف تربح منه؟</h2>
		<p>هناك مصدران للربح:</p>
		<ul>
			<li><strong>ارتفاع السعر:</strong> تشتري بسعر وتبيع بسعر أعلى، والفرق هو ربحك.</li>
			<li><strong>التوزيعات:</strong> بعض الشركات توزع جزءاً من أرباحها على المساهمين، عادة كل ربع أو نصف سنة.</li>
		</ul>

		<!-- ALBORSA_EXAMPLE_SLOT -->

		<h2>ما الذي قد تخسره؟</h2>
		<p>السعر لا يتحرك في اتجاه واحد. لو انخفض السهم في المثال السابق إلى 17 ريالاً، تصبح قيمة استثمارك 1,700 ريال، أي خسارة 300 ريال إن بعت. وقد لا تدفع الشركة توزيعات في سنة ضعيفة.</p>
		<ul>
			<li>لا تستثمر مالاً تحتاجه خلال الأشهر القادمة.</li>
			<li>وزّع استثمارك على أكثر من شركة وأكثر من قطاع.</li>
			<li>حدد قبل الشراء أقصى خسارة تتحملها.</li>
		</ul>
	';

	return array(
		'is_preview'       => true,
		'id'               => 8002,
		'title'            => 'ما هو السهم وكيف تربح منه؟',
		'dek'              => 'السهم حصة صغيرة من ملكية شركة. في هذا الدرس تتعلم كيف تتحرك قيمته، ومن أين يأتي الربح وما الذي قد تخسره.',
		'level'            => array(
			'name' => 'مبتدئ',
			'slug' => 'beginner',
			'bars' => 1,
			'url'  => $track_url,
		),
		'track'            => array(
			'name' => 'أساسيات الأسهم',
			'slug' => 'stocks-basics',
			'url'  => $track_url,
		),
		'author'           => array(
			'name'    => 'فهد القحطاني',
			'initial' => 'ف',
		),
		'reviewed_date'    => '15 أكتوبر 2025',
		'read_minutes'     => 7,
		'video_minutes'    => 4,
		'stage'            => array(
			'position' => 2,
			'total'    => 6,
			'label'    => 'الدرس 2 من 6 في مسار المبتدئ',
			'steps'    => array(
				array(
					'id'         => 8001,
					'number'     => 1,
					'title'      => 'ما هي البورصة وكيف تعمل؟',
					'url'        => $lesson_url,
					'is_current' => false,
				),
				array(
					'id'         => 8002,
					'number'     => 2,
					'title'      => 'ما هو السهم وكيف تربح منه؟',
					'url'        => $lesson_url,
					'is_current' => true,
				),
				array(
					'id'         => 8003,
					'number'     => 3,
					'title'      => 'كيف تفتح حسابك وتشتري أول سهم؟',
					'url'        => $lesson_url,
					'is_current' => false,
				),
				array(
					'id'         => 8004,
					'number'     => 4,
					'title'      => 'كيف تقرأ شاشة التداول؟',
					'url'        => $lesson_url,
					'is_current' => false,
				),
				array(
					'id'         => 8005,
					'number'     => 5,
					'title'      => 'الأمر السوقي والأمر المحدد',
					'url'        => $lesson_url,
					'is_current' => false,
				),
				array(
					'id'         => 8006,
					'number'     => 6,
					'title'      => 'التوزيعات: متى تصرف وكيف تحسب؟',
					'url'        => $lesson_url,
					'is_current' => false,
				),
			),
		),
		'outcomes'         => array(
			'ماذا تملك حين تشتري سهماً',
			'من أين يأتي الربح ومن أين تأتي الخسارة',
			'كيف تحسب ربح صفقة بسيطة',
		),
		'body_html'        => $body_html,
		'example'          => array(
			'title'              => 'مثال: 100 سهم بسعر 20 ريالاً',
			'headline_label'     => 'إجمالي الربح بعد شهر',
			'headline_value'     => '+250',
			'headline_unit'      => 'ر.س',
			'headline_pct'       => '+12.50%',
			'headline_direction' => 'up',
			'rows'               => array(
				array(
					'label'     => 'تكلفة الشراء',
					'value'     => '2,000 ر.س',
					'badge'     => '',
					'direction' => 'flat',
				),
				array(
					'label'     => 'السعر بعد شهر: 22 ريالاً',
					'value'     => '2,200 ر.س',
					'badge'     => '+10.00%',
					'direction' => 'up',
				),
				array(
					'label'     => 'توزيعات 0.50 ريال للسهم',
					'value'     => '+50 ر.س',
					'badge'     => '',
					'direction' => 'flat',
				),
			),
			'note'               => 'الأرقام للتوضيح فقط ولا تشمل عمولة الوسيط.',
		),
		'glossary'         => array(
			array(
				'id'         => 9007,
				'title'      => 'سهم',
				'en_term'    => 'Stock',
				'definition' => 'حصة من ملكية شركة تعطي صاحبها حق نصيب من الأرباح الموزعة.',
				'letter'     => 'س',
			),
			array(
				'id'         => 9004,
				'title'      => 'توزيعات أرباح',
				'en_term'    => 'Dividends',
				'definition' => 'جزء من أرباح الشركة يُدفع للمساهمين نقداً أو أسهماً.',
				'letter'     => 'ت',
			),
			array(
				'id'         => 9008,
				'title'      => 'سيولة',
				'en_term'    => 'Liquidity',
				'definition' => 'سهولة بيع السهم بسعره العادل، دون أن يتحرك السعر بشدة.',
				'letter'     => 'س',
			),
			array(
				'id'         => 9011,
				'title'      => 'قيمة سوقية',
				'en_term'    => 'Market Cap',
				'definition' => 'سعر السهم مضروباً في عدد أسهم الشركة وتعبر عن حجمها في السوق.',
				'letter'     => 'ق',
			),
		),
		'video'            => array(
			'url'           => '',
			'embed_url'     => '',
			'duration'      => '4:12',
			'caption'       => 'فيديو عربي من قناة البورصة على يوتيوب. يشرح الفكرة نفسها بالرسم والأمثلة.',
			'thumbnail_url' => '',
		),
		'prev_lesson'      => array(
			'id'    => 8001,
			'title' => 'ما هي البورصة وكيف تعمل؟',
			'url'   => $lesson_url,
		),
		'next_lesson'      => array(
			'id'    => 8003,
			'title' => 'كيف تفتح حسابك وتشتري أول سهم؟',
			'url'   => $lesson_url,
		),
		'quiz_coming_soon' => true,
	);
}
