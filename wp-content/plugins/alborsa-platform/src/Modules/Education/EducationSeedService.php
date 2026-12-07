<?php
/**
 * Idempotent seed service populating realistic Arabic Education tracks, levels,
 * glossary terms, and complete structured lessons into WordPress.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Education;

use Alborsa\Platform\Modules\Editorial\EditorialMeta;
use Alborsa\Platform\Modules\Editorial\EditorialModule;

defined( 'ABSPATH' ) || exit;

final class EducationSeedService {
	/**
	 * Seed levels, tracks, glossary terms, and lessons idempotently by slug.
	 *
	 * @param bool $force_update Update existing records when true; skip existing when false.
	 * @return array{levels: int, tracks: int, glossary: int, lessons: int}
	 */
	public function seed( bool $force_update = true ): array {
		$level_ids    = $this->seed_levels( $force_update );
		$track_ids    = $this->seed_tracks( $force_update );
		$glossary_ids = $this->seed_glossary( $force_update );
		$lesson_count = $this->seed_lessons( $level_ids, $track_ids, $glossary_ids, $force_update );

		return array(
			'levels'   => count( $level_ids ),
			'tracks'   => count( $track_ids ),
			'glossary' => count( $glossary_ids ),
			'lessons'  => $lesson_count,
		);
	}

	/**
	 * @return array<string, int>
	 */
	private function seed_levels( bool $force_update ): array {
		$levels = array(
			'beginner'     => array(
				'name'        => 'مبتدئ',
				'description' => 'السهم، وفتح الحساب، وأول صفقة.',
				'order'       => 1,
				'bars'        => 1,
			),
			'intermediate' => array(
				'name'        => 'متوسط',
				'description' => 'قراءة الرسوم، وإدارة المخاطر ووقف الخسارة.',
				'order'       => 2,
				'bars'        => 2,
			),
			'advanced'     => array(
				'name'        => 'متقدم',
				'description' => 'التحليل الأساسي والمحفظة والرافعة.',
				'order'       => 3,
				'bars'        => 3,
			),
		);

		$ids = array();
		foreach ( $levels as $slug => $data ) {
			$term_id = $this->upsert_term(
				EditorialModule::GUIDE_LEVEL_TAXONOMY,
				$slug,
				$data['name'],
				$data['description'],
				$force_update
			);
			if ( $term_id > 0 ) {
				update_term_meta( $term_id, GuideTaxonomyMeta::ORDER, $data['order'] );
				update_term_meta( $term_id, GuideTaxonomyMeta::BARS, $data['bars'] );
				update_term_meta( $term_id, GuideTaxonomyMeta::SHORT_DESC, $data['description'] );
				$ids[ $slug ] = $term_id;
			}
		}

		return $ids;
	}

	/**
	 * @return array<string, int>
	 */
	private function seed_tracks( bool $force_update ): array {
		$tracks = array(
			'stocks-basics'         => array(
				'name'        => 'أساسيات الأسهم',
				'description' => 'الأسهم والتوزيعات والمؤشرات وكيف تسعّر الشركات.',
				'order'       => 1,
				'icon'        => 'stocks',
			),
			'forex-trading'         => array(
				'name'        => 'تداول الفوركس',
				'description' => 'الأزواج والنقطة والرافعة وإدارة المخاطر.',
				'order'       => 2,
				'icon'        => 'forex',
			),
			'technical-fundamental' => array(
				'name'        => 'التحليل الفني والأساسي',
				'description' => 'قراءة الرسوم والمؤشرات وفهم القوائم المالية.',
				'order'       => 3,
				'icon'        => 'analysis',
			),
			'crypto'                => array(
				'name'        => 'الكريبتو',
				'description' => 'العملات الرقمية والمحافظ والمخاطر وما تحتاجه قبل الشراء.',
				'order'       => 4,
				'icon'        => 'crypto',
			),
			'islamic-finance'       => array(
				'name'        => 'التمويل الإسلامي',
				'description' => 'الأسهم المتوافقة مع الشريعة وزكاة الأسهم والصكوك.',
				'order'       => 5,
				'icon'        => 'islamic',
			),
		);

		$ids = array();
		foreach ( $tracks as $slug => $data ) {
			$term_id = $this->upsert_term(
				EditorialModule::GUIDE_TRACK_TAXONOMY,
				$slug,
				$data['name'],
				$data['description'],
				$force_update
			);
			if ( $term_id > 0 ) {
				update_term_meta( $term_id, GuideTaxonomyMeta::ORDER, $data['order'] );
				update_term_meta( $term_id, GuideTaxonomyMeta::ICON, $data['icon'] );
				update_term_meta( $term_id, GuideTaxonomyMeta::SHORT_DESC, $data['description'] );
				$ids[ $slug ] = $term_id;
			}
		}

		return $ids;
	}

	/**
	 * @return array<string, int>
	 */
	private function seed_glossary( bool $force_update ): array {
		$terms = array(
			'buy-order'       => array(
				'title'   => 'أمر شراء',
				'en_term' => 'Buy Order',
				'letter'  => 'أ',
				'def'     => 'طلب لشراء كمية من سهم بسعر السوق أو بسعر تحدده.',
			),
			'stop-loss-order' => array(
				'title'   => 'أمر وقف الخسارة',
				'en_term' => 'Stop-Loss Order',
				'letter'  => 'أ',
				'def'     => 'أمر يبيع الأصل تلقائياً إذا وصل السعر إلى مستوى تحدده للحد من الخسارة.',
			),
			'ipo'             => array(
				'title'   => 'اكتتاب',
				'en_term' => 'IPO',
				'letter'  => 'أ',
				'def'     => 'طرح أسهم شركة للجمهور لأول مرة قبل إدراجها في السوق.',
			),
			'dividends'       => array(
				'title'   => 'توزيعات أرباح',
				'en_term' => 'Dividends',
				'letter'  => 'ت',
				'def'     => 'جزء من أرباح الشركة يُدفع للمساهمين نقداً أو أسهماً.',
			),
			'diversification' => array(
				'title'   => 'تنويع',
				'en_term' => 'Diversification',
				'letter'  => 'ت',
				'def'     => 'توزيع الاستثمار على أصول وقطاعات مختلفة لتقليل أثر خسارة أحدها.',
			),
			'leverage'        => array(
				'title'   => 'رافعة مالية',
				'en_term' => 'Leverage',
				'letter'  => 'ر',
				'def'     => 'تداول بمبلغ أكبر من رأس مالك بالاقتراض من الوسيط. تضاعف الربح والخسارة معاً.',
			),
			'stock'           => array(
				'title'   => 'سهم',
				'en_term' => 'Stock',
				'letter'  => 'س',
				'def'     => 'حصة من ملكية شركة تعطي صاحبها حق نصيب من الأرباح الموزعة.',
			),
			'liquidity'       => array(
				'title'   => 'سيولة',
				'en_term' => 'Liquidity',
				'letter'  => 'س',
				'def'     => 'سهولة بيع الأصل بسعره العادل دون أن يتحرك السعر بشدة.',
			),
			'sukuk'           => array(
				'title'   => 'صكوك',
				'en_term' => 'Sukuk',
				'letter'  => 'ص',
				'def'     => 'أدوات مالية متوافقة مع الشريعة تمثل حصة شائعة في ملكية أصول أو منافع.',
			),
			'spread'          => array(
				'title'   => 'فارق السعر',
				'en_term' => 'Spread',
				'letter'  => 'ف',
				'def'     => 'الفرق بين أعلى سعر يطلبه المشتري وأقل سعر يعرضه البائع في السوق.',
			),
			'market-cap'      => array(
				'title'   => 'قيمة سوقية',
				'en_term' => 'Market Cap',
				'letter'  => 'ق',
				'def'     => 'سعر السهم مضروباً في عدد أسهم الشركة، وتعبر عن حجمها في السوق.',
			),
			'market-index'    => array(
				'title'   => 'مؤشر السوق',
				'en_term' => 'Market Index',
				'letter'  => 'م',
				'def'     => 'مقياس رقمي يتتبع أداء مجموعة مختارة من الأسهم ليعكس اتجاه السوق.',
			),
			'pip'             => array(
				'title'   => 'نقطة الفوركس',
				'en_term' => 'Pip',
				'letter'  => 'ن',
				'def'     => 'أصغر وحدة قياس قياسية لتغير سعر زوج العملات في سوق الصرف الأجنبي.',
			),
			'margin'          => array(
				'title'   => 'هامش التداول',
				'en_term' => 'Margin',
				'letter'  => 'ه',
				'def'     => 'الضمان المالي المطلوب في حسابك لفتح صفقة بالرافعة المالية والإبقاء عليها.',
			),
		);

		$ids = array();
		foreach ( $terms as $slug => $item ) {
			$post_id = $this->upsert_post(
				EducationModule::GLOSSARY_POST_TYPE,
				$slug,
				$item['title'],
				$item['def'],
				$item['def'],
				$force_update
			);
			if ( $post_id > 0 ) {
				update_post_meta( $post_id, GlossaryMeta::EN_TERM, $item['en_term'] );
				update_post_meta( $post_id, GlossaryMeta::LETTER, $item['letter'] );
				$this->assign_arabic_language( $post_id );
				$ids[ $slug ] = $post_id;
			}
		}

		return $ids;
	}

	/**
	 * @param array<string, int> $level_ids    Seeded level term IDs.
	 * @param array<string, int> $track_ids    Seeded track term IDs.
	 * @param array<string, int> $glossary_ids Seeded glossary post IDs.
	 */
	private function seed_lessons( array $level_ids, array $track_ids, array $glossary_ids, bool $force_update ): int {
		$lessons = $this->lesson_definitions();
		$count   = 0;

		foreach ( $lessons as $lesson ) {
			$post_id = $this->upsert_post(
				EditorialModule::GUIDE_POST_TYPE,
				$lesson['slug'],
				$lesson['title'],
				$lesson['content'],
				$lesson['dek'],
				$force_update
			);

			if ( $post_id <= 0 ) {
				continue;
			}

			++$count;
			$this->assign_arabic_language( $post_id );

			if ( isset( $track_ids[ $lesson['track'] ] ) ) {
				wp_set_object_terms( $post_id, array( $track_ids[ $lesson['track'] ] ), EditorialModule::GUIDE_TRACK_TAXONOMY, false );
			}
			if ( isset( $level_ids[ $lesson['level'] ] ) ) {
				wp_set_object_terms( $post_id, array( $level_ids[ $lesson['level'] ] ), EditorialModule::GUIDE_LEVEL_TAXONOMY, false );
			}

			update_post_meta( $post_id, GuideMeta::ORDER, $lesson['order'] );
			update_post_meta( $post_id, GuideMeta::READ_MINUTES, $lesson['read_minutes'] );
			update_post_meta( $post_id, GuideMeta::SUMMARY, $lesson['summary'] );
			update_post_meta( $post_id, GuideMeta::OUTCOMES, $lesson['outcomes'] );
			update_post_meta( $post_id, EditorialMeta::LAST_REVIEWED_AT, '2025-10-15' );

			if ( ! empty( $lesson['example'] ) ) {
				update_post_meta( $post_id, GuideMeta::EXAMPLE, $lesson['example'] );
			} else {
				delete_post_meta( $post_id, GuideMeta::EXAMPLE );
			}

			$linked_glossary = array();
			foreach ( $lesson['glossary'] as $g_slug ) {
				if ( isset( $glossary_ids[ $g_slug ] ) ) {
					$linked_glossary[] = $glossary_ids[ $g_slug ];
				}
			}
			if ( array() !== $linked_glossary ) {
				update_post_meta( $post_id, GuideMeta::GLOSSARY_IDS, $linked_glossary );
			}

			if ( ! empty( $lesson['video'] ) ) {
				update_post_meta( $post_id, GuideMeta::VIDEO_URL, $lesson['video']['url'] );
				update_post_meta( $post_id, GuideMeta::VIDEO_TITLE, $lesson['video']['title'] );
				update_post_meta( $post_id, GuideMeta::VIDEO_DURATION, $lesson['video']['duration'] );
				update_post_meta( $post_id, GuideMeta::VIDEO_MINUTES, $lesson['video']['minutes'] );
				update_post_meta( $post_id, GuideMeta::VIDEO_CAPTION, $lesson['video']['caption'] );
			} else {
				delete_post_meta( $post_id, GuideMeta::VIDEO_URL );
				delete_post_meta( $post_id, GuideMeta::VIDEO_TITLE );
				delete_post_meta( $post_id, GuideMeta::VIDEO_DURATION );
				delete_post_meta( $post_id, GuideMeta::VIDEO_MINUTES );
				delete_post_meta( $post_id, GuideMeta::VIDEO_CAPTION );
			}
		}

		return $count;
	}

	private function upsert_term( string $taxonomy, string $slug, string $name, string $description, bool $force_update ): int {
		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing instanceof \WP_Term ) {
			if ( $force_update ) {
				wp_update_term(
					$existing->term_id,
					$taxonomy,
					array(
						'name'        => $name,
						'description' => $description,
					)
				);
			}
			if ( function_exists( 'pll_set_term_language' ) ) {
				pll_set_term_language( $existing->term_id, 'ar' );
			}

			return (int) $existing->term_id;
		}

		$created = wp_insert_term(
			$name,
			$taxonomy,
			array(
				'slug'        => $slug,
				'description' => $description,
			)
		);

		if ( is_wp_error( $created ) || ! is_array( $created ) ) {
			return 0;
		}

		$term_id = (int) ( $created['term_id'] ?? 0 );
		if ( $term_id > 0 && function_exists( 'pll_set_term_language' ) ) {
			pll_set_term_language( $term_id, 'ar' );
		}

		return $term_id;
	}

	private function upsert_post(
		string $post_type,
		string $slug,
		string $title,
		string $content,
		string $excerpt,
		bool $force_update
	): int {
		$existing = get_page_by_path( $slug, OBJECT, $post_type );
		$args     = array(
			'post_type'    => $post_type,
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => $content,
			'post_excerpt' => $excerpt,
			'post_status'  => 'publish',
		);

		if ( $existing instanceof \WP_Post ) {
			if ( $force_update ) {
				$args['ID'] = $existing->ID;
				wp_update_post( $args );
			}

			return (int) $existing->ID;
		}

		$inserted = wp_insert_post( $args, true );

		return is_int( $inserted ) ? $inserted : 0;
	}

	private function assign_arabic_language( int $post_id ): void {
		if ( $post_id > 0 && function_exists( 'pll_set_post_language' ) ) {
			pll_set_post_language( $post_id, 'ar' );
		}
	}

	/**
	 * Complete curriculum of 26 realistic Arabic lessons across all 5 tracks and 3 levels.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function lesson_definitions(): array {
		return array(
			// ================================================================
			// TRACK 1: أساسيات الأسهم (12 lessons — Stage 1 Beginner 1..6, Stage 2 Intermediate 7..12)
			// ================================================================
			array(
				'slug'         => 'what-is-the-stock-market',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 1,
				'read_minutes' => 6,
				'title'        => 'ما هي البورصة وكيف تعمل؟',
				'summary'      => 'من يبيع ومن يشتري، ومن ينظم السوق.',
				'dek'          => 'البورصة ليست مكاناً للمضاربة العشوائية، بل سوق منظمة تربط الشركات التي تحتاج تمويلاً بالمستثمرين الباحثين عن نمو مدخراتهم.',
				'outcomes'     => array(
					'كيف تلتقي أوامر الشراء والبيع داخل السوق المالية',
					'الفرق بين السوق الأولية (الاكتتاب) والسوق الثانوية (التداول اليومي)',
					'دور الجهات التنظيمية مثل هيئة السوق المالية في حماية المستثمر',
				),
				'glossary'     => array( 'stock', 'ipo', 'liquidity', 'market-index' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=p7HKvqRI_Bo',
					'title'    => 'كيف تعمل البورصة في 5 دقائق',
					'duration' => '4:50',
					'minutes'  => 5,
					'caption'  => 'شرح مبسط لدور السوق المالية وكيفية تسعير الأسهم وفق العرض والطلب.',
				),
				'example'      => array(),
				'content'      => '<h2>ما هي البورصة؟</h2>'
					. '<p>البورصة أو السوق المالية هي منصة منظمة تُباع فيها وتُشترى حصص ملكية في الشركات المدرجة (الأسهم) وأدوات مالية أخرى مثل الصكوك وصناديق المؤشرات. بدلاً من أن يبحث البائع عن مشترٍ بنفسه، تجمع البورصة آلاف الطلبات والعروض إلكترونياً وتنفذها بشفافية كاملة.</p>'
					. '<h2>من يشارك في السوق؟</h2>'
					. '<ul><li><strong>الشركات المدرجة:</strong> تطرح جزءاً من أسهمها لجمع تمويل يساعدها على التوسع والمشاريع الجديدة.</li>'
					. '<li><strong>المستثمرون الأفراد والمؤسسات:</strong> يشترون الأسهم للاستفادة من نمو الشركات وتوزيعات أرباحها.</li>'
					. '<li><strong>الوسطاء الماليون:</strong> شركات مرخصة تنفذ أوامرك داخل السوق عبر تطبيقات ومنصات التداول.</li>'
					. '<li><strong>الجهة المنظمة:</strong> مثل هيئة السوق المالية في السعودية، وتراقب الإفصاحات وتمنع التلاعب.</li></ul>'
					. '<h2>كيف يتحدد السعر؟</h2>'
					. '<p>لا تحدد البورصة سعر السهم بنفسها؛ بل يتحدد السعر لحظياً بناءً على العرض والطلب. إذا زاد عدد الراغبين في شراء سهم شركة تحقق أرباحاً متنامية ارتفع السعر، وإذا زاد البيع انخفض السعر.</p>',
			),
			array(
				'slug'         => 'what-is-a-stock',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 2,
				'read_minutes' => 7,
				'title'        => 'ما هو السهم وكيف تربح منه؟',
				'summary'      => 'الحصة والتوزيعات، ومثال بالأرقام من السوق السعودي.',
				'dek'          => 'السهم حصة صغيرة من ملكية شركة. في هذا الدرس تتعلم كيف تتحرك قيمته، ومن أين يأتي الربح وما الذي قد تخسره.',
				'outcomes'     => array(
					'ماذا تملك حين تشتري سهماً',
					'من أين يأتي الربح ومن أين تأتي الخسارة',
					'كيف تحسب ربح صفقة بسيطة',
				),
				'glossary'     => array( 'stock', 'dividends', 'liquidity', 'market-cap' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=ZCFkWDdmXG8',
					'title'    => 'ما هو السهم في 4 دقائق',
					'duration' => '4:12',
					'minutes'  => 4,
					'caption'  => 'فيديو عربي يشرح فكرة ملكية السهم ومصادر الربح بالرسم والأمثلة.',
				),
				'example'      => array(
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
				'content'      => '<h2>ما هو السهم؟</h2>'
					. '<p>حين تشتري سهماً في شركة، تصبح مالكاً لجزء صغير منها. قيمة هذا الجزء تتبع أداء الشركة، وتتبع أيضاً ما يتوقعه المستثمرون عن مستقبلها. ولذلك يتحرك السعر كل يوم.</p>'
					. '<p>الشركات المدرجة تباع أسهمها في السوق المالية، مثل <strong>تداول</strong> في السعودية. يحدد السعر ما يتفق عليه المشتري والبائع في تلك اللحظة.</p>'
					. '<h2>كيف تربح منه؟</h2>'
					. '<p>هناك مصدران للربح:</p>'
					. '<ul><li><strong>ارتفاع السعر:</strong> تشتري بسعر وتبيع بسعر أعلى، والفرق هو ربحك.</li>'
					. '<li><strong>التوزيعات:</strong> بعض الشركات توزع جزءاً من أرباحها على المساهمين، عادة كل ربع أو نصف سنة.</li></ul>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>ما الذي قد تخسره؟</h2>'
					. '<p>السعر لا يتحرك في اتجاه واحد. لو انخفض السهم في المثال السابق إلى 17 ريالاً، تصبح قيمة استثمارك 1,700 ريال، أي خسارة 300 ريال إن بعت. وقد لا تدفع الشركة توزيعات في سنة ضعيفة.</p>'
					. '<ul><li>لا تستثمر مالاً تحتاجه خلال الأشهر القادمة.</li>'
					. '<li>وزّع استثمارك على أكثر من شركة وأكثر من قطاع.</li>'
					. '<li>حدد قبل الشراء أقصى خسارة تتحملها.</li></ul>',
			),
			array(
				'slug'         => 'how-to-open-account-and-buy-first-stock',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 3,
				'read_minutes' => 8,
				'title'        => 'كيف تفتح حسابك وتشتري أول سهم؟',
				'summary'      => 'اختيار الوسيط، وخطوات التحقق والإيداع.',
				'dek'          => 'خطوات عملية واضحة من اختيار شركة الوساطة المرخصة وتوثيق الهوية وحتى تنفيذ أول أمر شراء بطريقة آمنة.',
				'outcomes'     => array(
					'كيف تتحقق من ترخيص الوسيط المالي قبل الإيداع',
					'المستندات والخطوات المطلوبة لفتح محفظة استثمارية',
					'كيف تنفذ أول صفقة بمبلغ تجريبي صغير بدون تسرع',
				),
				'glossary'     => array( 'buy-order', 'stock', 'spread' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>الخطوة الأولى: اختيار وسيط مرخص</h2>'
					. '<p>قبل تحويل أي مبلغ، تأكد أن شركة الوساطة مرخصة من الجهة التنظيمية في السوق التي تريد الاستثمار فيها. تحقق من رقم الترخيص مباشرة على الموقع الرسمي للهيئة التنظيمية وقارن العمولات والحد الأدنى للإيداع.</p>'
					. '<h2>الخطوة الثانية: توثيق الحساب والإيداع</h2>'
					. '<p>يطلب الوسيط المرخص التحقق من الهوية الوطنية أو الإقامة، وربط حساب بنكي باسمك الشخصي. لا تحوّل أموالاً أبداً لحساب شخصي أو لجهة غير مرخصة.</p>'
					. '<h2>الخطوة الثالثة: تنفيذ أول أمر شراء</h2>'
					. '<p>ابحث عن رمز السهم داخل منصة التداول، اختر نوع الأمر (محدد السعر أو بسعر السوق)، حدد عدد الأسهم، ثم راجع إجمالي التكلفة والعمولة قبل التأكيد.</p>',
			),
			array(
				'slug'         => 'how-to-read-trading-screen',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 4,
				'read_minutes' => 8,
				'title'        => 'كيف تقرأ شاشة التداول؟',
				'summary'      => 'السعر، والكمية، والطلب، وعرض السوق.',
				'dek'          => 'تبدو شاشة الأرقام والطلبات معقدة في البداية، لكنها تختصر أربعة مفاهيم بسيطة تكشف لك نشاط السهم وسيولته في ثوانٍ.',
				'outcomes'     => array(
					'الفرق بين سعر الطلب (Bid) وسعر العرض (Ask)',
					'كيف تقرأ عمق السوق وفارق السعر',
					'ماذا يعني حجم التداول في تقييم قوة الحركة',
				),
				'glossary'     => array( 'spread', 'liquidity', 'buy-order' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=Xn7KWR9EOGQ',
					'title'    => 'كيف تقرأ شاشة التداول',
					'duration' => '6:30',
					'minutes'  => 7,
					'caption'  => 'جولة عملية على عناصر شاشة الأوامر: الطلب والعرض وحجم التداول.',
				),
				'example'      => array(
					'title'              => 'مثال: دفتر أوامر سهم افتراضي',
					'headline_label'     => 'فارق السعر (Spread)',
					'headline_value'     => '0.05',
					'headline_unit'      => 'ر.س',
					'headline_pct'       => '0.16%',
					'headline_direction' => 'flat',
					'rows'               => array(
						array(
							'label'     => 'أعلى طلب شراء (Bid)',
							'value'     => '31.40 ر.س',
							'badge'     => '12,500 سهم',
							'direction' => 'up',
						),
						array(
							'label'     => 'أقل عرض بيع (Ask)',
							'value'     => '31.45 ر.س',
							'badge'     => '9,800 سهم',
							'direction' => 'down',
						),
						array(
							'label'     => 'آخر صفقة منفذة',
							'value'     => '31.45 ر.س',
							'badge'     => '+1.12%',
							'direction' => 'up',
						),
					),
					'note'               => 'كلما ضاق فارق السعر زادت سيولة السهم وسهولة التنفيذ.',
				),
				'content'      => '<h2>الطلب (Bid) والعرض (Ask)</h2>'
					. '<p>سعر الطلب هو أعلى سعر يستعد المشتري لدفعه الآن، بينما سعر العرض هو أقل سعر يقبل به البائع. الفرق بينهما يسمى <strong>فارق السعر (Spread)</strong>.</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>حجم التداول والسيولة</h2>'
					. '<p>الكمية المتداولة تعبر عن عدد الأسهم التي انتقلت من بائعين إلى مشترين خلال الجلسة. الأسهم ذات الحجم المرتفع تكون أكثر سيولة وأقل عرضة للقفزات السعرية المفاجئة عند التنفيذ.</p>',
			),
			array(
				'slug'         => 'market-order-vs-limit-order',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 5,
				'read_minutes' => 8,
				'title'        => 'الأمر السوقي والأمر المحدد',
				'summary'      => 'متى تشتري فوراً ومتى تنتظر سعرك.',
				'dek'          => 'اختيار نوع الأمر المناسب يحميك من الشراء بسعر أعلى مما تتوقع ويمنحك تحكماً أدق في صفقاتك.',
				'outcomes'     => array(
					'كيف يعمل الأمر السوقي ومخاطره في الأسهم قليلة السيولة',
					'متى تستخدم الأمر المحدد لضبط سعر الدخول أو الخروج',
					'فكرة أمر وقف الخسارة لحماية رأس المال',
				),
				'glossary'     => array( 'buy-order', 'stop-loss-order', 'spread', 'liquidity' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=9x9sS6kF5yU',
					'title'    => 'الفرق بين الأمر السوقي والمحدد',
					'duration' => '5:05',
					'minutes'  => 5,
					'caption'  => 'مقارنة سريعة بين تنفيذ الأمر بسعر السوق وتحديد السعر مسبقاً.',
				),
				'example'      => array(),
				'content'      => '<h2>الأمر السوقي (Market Order)</h2>'
					. '<p>يُنفذ الأمر السوقي فوراً بأفضل سعر متاح حالياً في السوق. ميزته السرعة وضمان التنفيذ، لكنه قد يُنفذ بسعر مختلف قليلاً عما تراه على الشاشة إذا كان السهم متقلباً أو قليل السيولة.</p>'
					. '<h2>الأمر المحدد (Limit Order)</h2>'
					. '<p>في الأمر المحدد تكتب الحد الأقصى للسعر الذي تقبل الشراء به (أو الحد الأدنى للبيع). لن تُنفذ الصفقة إلا بسعرك أو بسعر أفضل منه، لكن قد لا تُنفذ أبداً إذا لم يصل السوق إلى ذلك السعر.</p>'
					. '<h2>متى تستخدم كلاً منهما؟</h2>'
					. '<ul><li>استخدم <strong>الأمر المحدد</strong> في معظم صفقاتك اليومية، خصوصاً عند افتتاح السوق أو في الأسهم متوسطة السيولة.</li>'
					. '<li>استخدم <strong>أمر وقف الخسارة</strong> لتحديد نقطة خروج تلقائية تمنع تفاقم الخسائر.</li></ul>',
			),
			array(
				'slug'         => 'dividends-dates-and-yield',
				'track'        => 'stocks-basics',
				'level'        => 'beginner',
				'order'        => 6,
				'read_minutes' => 8,
				'title'        => 'التوزيعات: متى تصرف وكيف تحسب؟',
				'summary'      => 'تاريخ الأحقية وتاريخ الصرف، والعائد على السهم.',
				'dek'          => 'تعرف على التواريخ الأربعة المهمة لتوزيعات الأرباح وكيف تحسب العائد النقدي السنوي بدقة قبل الاستثمار.',
				'outcomes'     => array(
					'الفرق بين تاريخ الإعلان وتاريخ الأحقية وتاريخ التوزيع',
					'طريقة حساب عائد التوزيعات السنوي (Dividend Yield)',
					'لماذا ينخفض سعر السهم عادةً في اليوم التالي للأحقية',
				),
				'glossary'     => array( 'dividends', 'stock' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=gFQNPmLKj1k',
					'title'    => 'كيف تعمل توزيعات الأرباح النقدية',
					'duration' => '5:40',
					'minutes'  => 6,
					'caption'  => 'شرح عملي لتاريخ الأحقية وكيفية حساب العائد النقدي على محفظتك.',
				),
				'example'      => array(
					'title'              => 'مثال: حساب عائد التوزيعات السنوي',
					'headline_label'     => 'العائد السنوي للتوزيعات',
					'headline_value'     => '4.50%',
					'headline_unit'      => 'سنوياً',
					'headline_pct'       => '1,800 ر.س',
					'headline_direction' => 'up',
					'rows'               => array(
						array(
							'label'     => 'سعر السهم عند الشراء',
							'value'     => '40.00 ر.س',
							'badge'     => '',
							'direction' => 'flat',
						),
						array(
							'label'     => 'التوزيع السنوي للسهم',
							'value'     => '1.80 ر.س',
							'badge'     => '0.45 ر.س ربعياً',
							'direction' => 'up',
						),
						array(
							'label'     => 'عدد الأسهم المملوكة',
							'value'     => '1,000 سهم',
							'badge'     => 'بقيمة 40,000 ر.س',
							'direction' => 'flat',
						),
					),
					'note'               => 'التوزيعات غير مضمونة وتعتمد على أرباح الشركة وقرار مجلس الإدارة.',
				),
				'content'      => '<h2>تاريخ الأحقية وتاريخ الصرف</h2>'
					. '<p>لكي تستحق توزيع الأرباح النقدية، يجب أن تكون مالكاً للسهم بنهاية جلسة التداول في <strong>تاريخ الأحقية</strong>. أما الأموال فتصل إلى محفظتك الاستثمارية لاحقاً في <strong>تاريخ الصرف</strong>.</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>كيف تحسب عائد التوزيعات؟</h2>'
					. '<p>اقسم إجمالي التوزيعات السنوية للسهم الواحد على سعر السهم الحالي ثم اضرب الناتج في 100. انتبه إلى أن العائد المرتفع جداً قد يكون إشارة خطر إذا كان ناتجاً عن هبوط حاد في سعر السهم.</p>',
			),
			array(
				'slug'         => 'market-indices-and-tasi',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 7,
				'read_minutes' => 9,
				'title'        => 'المؤشرات ومؤشر تداول',
				'summary'      => 'ماذا يقيس المؤشر ولماذا لا يمثل كل الأسهم.',
				'dek'          => 'المؤشر العام يعطيك نظرة سريعة على مزاج السوق، لكن فهم أوزان الشركات داخله يمنعك من قراءته بشكل مضلل.',
				'outcomes'     => array(
					'كيف يُحسب مؤشر السوق العام مثل تاسي (TASI)',
					'لماذا تؤثر الشركات القيادية الكبرى في حركة المؤشر أكثر من غيرها',
					'كيف تستخدم المؤشر كمرجع لقياس أداء محفظتك',
				),
				'glossary'     => array( 'market-index', 'market-cap', 'diversification' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=fwe-PjrX23o',
					'title'    => 'قراءة مؤشر تاسي في 5 دقائق',
					'duration' => '5:18',
					'minutes'  => 5,
					'caption'  => 'فهم أوزان القطاعات وتأثير الأسهم القيادية على المؤشر العام.',
				),
				'example'      => array(),
				'content'      => '<h2>ماذا يقيس المؤشر؟</h2>'
					. '<p>المؤشر عبارة عن سلة مرجّحة من الأسهم تقيس متوسط أداء السوق أو قطاع معين. في معظم الأسواق، يُوزن كل سهم وفق قيمته السوقية للأسهم الحرة المتاحة للتداول.</p>'
					. '<h2>لماذا قد يرتفع المؤشر بينما تنخفض معظم الأسهم؟</h2>'
					. '<p>لأن 5 أو 10 شركات كبرى في قطاعي البنوك والطاقة قد تمثل وزناً كبيراً من المؤشر، فإذا ارتفعت هذه الشركات بنسبة 2% قد يُغلق المؤشر باللون الأخضر حتى لو تراجعت أغلب الشركات الصغيرة.</p>',
			),
			array(
				'slug'         => 'market-cap-and-company-size',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 8,
				'read_minutes' => 9,
				'title'        => 'القيمة السوقية وحجم الشركة',
				'summary'      => 'كبيرة ومتوسطة وصغيرة، وأثر ذلك على المخاطر.',
				'dek'          => 'سعر السهم وحده لا يخبرك إن كانت الشركة كبيرة أم رخيصة؛ القيمة السوقية هي المقياس الحقيقي لحجم الشركة.',
				'outcomes'     => array(
					'الفرق بين سعر السهم والقيمة السوقية الكلية',
					'تصنيف الشركات: قيادية كبيرة، متوسطة، وصغيرة النمو',
					'كيف تختار مزيجاً يناسب درجة تحملك للمخاطر',
				),
				'glossary'     => array( 'market-cap', 'stock', 'liquidity' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>سعر السهم ليس مقياساً للحجم</h2>'
					. '<p>شركة سعر سهمها 25 ريالاً ولديها مليار سهم قيمتها السوقية 25 مليار ريال، بينما شركة سعر سهمها 100 ريال ولديها 20 مليون سهم قيمتها السوقية ملياران فقط. الأولى أكبر بأكثر من 12 ضعفاً رغم أن سعر سهمها أقل!</p>'
					. '<h2>أثر الحجم على التذبذب</h2>'
					. '<p>الشركات الكبرى عادةً أكثر استقراراً وسيولة، بينما قد تحقق الشركات الصغيرة والمتوسطة نمواً أسرع لكنها تتعرض لتقلبات سعرية أشد عند الأزمات.</p>',
			),
			array(
				'slug'         => 'reading-daily-ohlc-and-volume',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 9,
				'read_minutes' => 10,
				'title'        => 'الأعلى والأدنى والحجم: قراءة يوم التداول',
				'summary'      => 'ما تقوله الأرقام الأربعة عن حركة السهم.',
				'dek'          => 'سعر الافتتاح والأعلى والأدنى والإغلاق مع حجم التداول تحكي لك قصة المعركة اليومية بين المشترين والبائعين.',
				'outcomes'     => array(
					'قراءة ملخص الجلسة اليومية (OHLC) بسرعة',
					'الفرق بين إغلاق قريب من القمة وإغلاق قريب من القاع',
					'ربط تغير السعر بارتفاع أو انخفاض حجم التداول',
				),
				'glossary'     => array( 'liquidity', 'spread' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>الأرقام الأربعة لكل جلسة</h2>'
					. '<p>يُسجّل السوق لكل سهم أربعة أسعار رئيسية في اليوم: سعر الافتتاح، أعلى سعر، أدنى سعر، وسعر الإغلاق. إغلاق السهم قرب أعلى مستوى يومي مع حجم تداول مرتفع يشير عادةً إلى قوة شرائية واضحة خلال الجلسة.</p>'
					. '<h2>تحقق دائماً من الحجم</h2>'
					. '<p>ارتفاع السعر بنسبة 4% بحجم تداول هزيل لا يحمل نفس دلالة ارتفاعه بنفس النسبة مع سيولة تعادل ضعف المتوسط اليومي.</p>',
			),
			array(
				'slug'         => 'ipo-how-to-participate',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 10,
				'read_minutes' => 10,
				'title'        => 'الاكتتاب: كيف تشارك وكيف تخطط له؟',
				'summary'      => 'مراحل الطرح ونطاق السعر والتخصيص.',
				'dek'          => 'كل ما تحتاج معرفته قبل المشاركة في الطروحات الأولية: قراءة نشرة الإصدار، آلية التخصيص، وما يحدث في أول يوم إدراج.',
				'outcomes'     => array(
					'الفرق بين شريحة المؤسسات وبناء سجل الأوامر وشريحة الأفراد',
					'كيف تقرأ النقاط الجوهرية في نشرة الإصدار خلال 15 دقيقة',
					'كيف تتعامل مع فائض الاكتتاب والتخصيص الجزئي',
				),
				'glossary'     => array( 'ipo', 'market-cap', 'stock' ),
				'video'        => array(),
				'example'      => array(
					'title'              => 'مثال: تخصيص اكتتاب أفراد',
					'headline_label'     => 'الأسهم المخصصة فعلياً',
					'headline_value'     => '10',
					'headline_unit'      => 'أسهم',
					'headline_pct'       => '1,000 ر.س',
					'headline_direction' => 'flat',
					'rows'               => array(
						array(
							'label'     => 'الطلب المقدم (50 سهماً × 100 ر.س)',
							'value'     => '5,000 ر.س',
							'badge'     => '',
							'direction' => 'flat',
						),
						array(
							'label'     => 'قيمة الأسهم المخصصة',
							'value'     => '1,000 ر.س',
							'badge'     => '20% تخصيص',
							'direction' => 'up',
						),
						array(
							'label'     => 'الفائض المسترد للمحفظة',
							'value'     => '4,000 ر.س',
							'badge'     => '',
							'direction' => 'flat',
						),
					),
					'note'               => 'يختلف التخصيص من طرح لآخر حسب نسبة تغطية الأفراد وعدد المكتتبين.',
				),
				'content'      => '<h2>مراحل الاكتتاب العام</h2>'
					. '<p>يمر الطرح الأولي عادة بمرحلة بناء سجل الأوامر للمؤسسات لتحديد السعر النهائي، تليها فترة اكتتاب الأفراد، ثم إعلان التخصيص ورد الفائض، وأخيراً بدء التداول في السوق.</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>ماذا تراجع في نشرة الإصدار؟</h2>'
					. '<ul><li>استخدام متحصلات الطرح: هل تذهب لنمو الشركة أم لتخارج الملاك فقط؟</li>'
					. '<li>نمو الإيرادات والأرباح في آخر ثلاث سنوات ومستوى الديون.</li></ul>',
			),
			array(
				'slug'         => 'portfolio-diversification-across-sectors',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 11,
				'read_minutes' => 9,
				'title'        => 'تنويع المحفظة بين القطاعات',
				'summary'      => 'كيف توزع استثمارك لتقليل أثر خسارة واحدة.',
				'dek'          => 'التنويع هو خط الدفاع الأول لأي مستثمر طويل الأمد: كيف تبني محفظة متوازنة بدون تشتيت مبالغ فيه.',
				'outcomes'     => array(
					'الفرق بين التنويع الحقيقي وشراء أسهم متعددة في نفس القطاع',
					'عدد الشركات والقطاعات المناسب للمحفظة المبتدئة',
					'إعادة التوازن الدورية للحفاظ على مستوى المخاطر المستهدف',
				),
				'glossary'     => array( 'diversification', 'market-index', 'stock' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=jg_M8rY22wM',
					'title'    => 'توزيع المحفظة بين القطاعات',
					'duration' => '6:05',
					'minutes'  => 6,
					'caption'  => 'أمثلة عملية لتوزيع الأوزان بين البنوك والطاقة والاتصالات والصحة.',
				),
				'example'      => array(),
				'content'      => '<h2>لماذا لا يكفي امتلاك 5 أسهم بنوك؟</h2>'
					. '<p>امتلاك خمس شركات في نفس القطاع يعرّض محفظتك لنفس المخاطر (مثل تغير أسعار الفائدة). التنويع الحقيقي يوزع رأس المال بين قطاعات ذات دورات اقتصادية مختلفة مثل البنوك، الطاقة، الاتصالات، الأغذية، والرعاية الصحية.</p>'
					. '<h2>الاعتدال في عدد الأسهم</h2>'
					. '<p>لا تضع كل رأس مالك في سهم واحد، وفي المقابل لا توزع مبلغاً صغيراً على 30 سهماً يصعب متابعة أخبارها. غالباً ما يكفي 6 إلى 12 سهماً أو استخدام صناديق المؤشرات المتداولة.</p>',
			),
			array(
				'slug'         => 'common-beginner-mistakes',
				'track'        => 'stocks-basics',
				'level'        => 'intermediate',
				'order'        => 12,
				'read_minutes' => 8,
				'title'        => 'أخطاء المبتدئين الشائعة',
				'summary'      => 'ستة أخطاء تتكرر وكيف تتجنبها.',
				'dek'          => 'تجنب الخسائر الفادحة أهم من مطاردة الأرباح السريعة. إليك أكثر الأخطاء السلوكية شيوعاً وكيف تحمي نفسك منها.',
				'outcomes'     => array(
					'التعرف على أثر العاطفة والخوف من فوات الفرصة (FOMO)',
					'مخاطر الشراء بناءً على التوصيات العشوائية بدون خطة',
					'بناء قائمة تحقق بسيطة قبل تنفيذ أي صفقة جديدة',
				),
				'glossary'     => array( 'stop-loss-order', 'diversification', 'leverage' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=WEDIj9JBTC8',
					'title'    => 'أخطاء المبتدئين الشائعة في البورصة',
					'duration' => '8:35',
					'minutes'  => 9,
					'caption'  => 'مراجعة لأشهر 6 أخطاء سلوكية يقع فيها المستثمر الجديد.',
				),
				'example'      => array(),
				'content'      => '<h2>الأخطاء الستة الأكثر تكراراً</h2>'
					. '<ul><li><strong>الشراء بدافع الشائعات:</strong> الدخول في سهم لمجرد ارتفاعه في منصات التواصل.</li>'
					. '<li><strong>تجاهل التنويع:</strong> وضع كامل المدخرات في سهم واحد.</li>'
					. '<li><strong>الاستثمار بأموال قريبة الأجل:</strong> استخدام مصروفات الإيجار أو الالتزامات العاجلة.</li>'
					. '<li><strong>البيع بذعر عند أول هبوط:</strong> دون تغير جوهري في أساسيات الشركة.</li>'
					. '<li><strong>الإفراط في التداول:</strong> كثرة البيع والشراء ترفع العمولات وتزيد الأخطاء.</li>'
					. '<li><strong>عدم تحديد خطة خروج:</strong> الدخول بدون معرفة متى تجني الربح أو توقف الخسارة.</li></ul>',
			),

			// ================================================================
			// TRACK 2: تداول الفوركس (4 lessons across Beginner / Intermediate / Advanced)
			// ================================================================
			array(
				'slug'         => 'how-forex-currency-pairs-work',
				'track'        => 'forex-trading',
				'level'        => 'beginner',
				'order'        => 1,
				'read_minutes' => 7,
				'title'        => 'كيف تعمل أزواج العملات في الفوركس؟',
				'summary'      => 'عملة الأساس وعملة التسعير، والأزواج الرئيسية والفرعية.',
				'dek'          => 'في سوق الصرف الأجنبي أنت دائماً تشتري عملة وتبيع أخرى في الوقت نفسه. افهم بنية الزوج قبل فتح أي صفقة.',
				'outcomes'     => array(
					'التمييز بين عملة الأساس وعملة التسعير في أي زوج عملات',
					'الفرق بين الأزواج الرئيسية والثانوية والغريبة من حيث السيولة',
					'ساعات عمل سوق الفوركس العالمي وجلسات التداول',
				),
				'glossary'     => array( 'pip', 'spread', 'liquidity' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>ما معنى زوج العملات؟</h2>'
					. '<p>عندما ترى زوج <strong>EUR/USD = 1.0850</strong>، فهذا يعني أن اليورو هو عملة الأساس والدولار هو عملة التسعير، وأن كل 1 يورو يعادل 1.0850 دولار. إذا اشتريت الزوج فأنت تتوقع صعود اليورو مقابل الدولار.</p>'
					. '<h2>الأزواج الرئيسية والسيولة</h2>'
					. '<p>الأزواج المرتبطة بالدولار الأمريكي مثل EUR/USD وGBP/USD وUSD/JPY تتمتع بأعلى سيولة وأقل فارق سعري مقارنة بالأزواج الغريبة.</p>',
			),
			array(
				'slug'         => 'pip-and-spread-explained',
				'track'        => 'forex-trading',
				'level'        => 'beginner',
				'order'        => 2,
				'read_minutes' => 8,
				'title'        => 'النقطة (Pip) وفارق السعر وحساب التكلفة',
				'summary'      => 'كيف تقيس حركة العملة وتعرف قيمة كل نقطة بدقة.',
				'dek'          => 'قبل الدخول في أي صفقة فوركس، يجب أن تعرف كم تساوي النقطة الواحدة بعملة حسابك وكم تكلفة فارق السعر.',
				'outcomes'     => array(
					'تعريف النقطة (Pip) في الأزواج العادية وأزواج الين الياباني',
					'حساب قيمة النقطة لعقود الميكرو والميني والقياسي',
					'تأثير فارق السعر (Spread) على ربحية الصفقات قصيرة الأجل',
				),
				'glossary'     => array( 'pip', 'spread' ),
				'video'        => array(),
				'example'      => array(
					'title'              => 'مثال: حركة 35 نقطة على زوج EUR/USD',
					'headline_label'     => 'صافي نتيجة الصفقة',
					'headline_value'     => '+33',
					'headline_unit'      => 'دولار',
					'headline_pct'       => 'عقد ميني 0.10',
					'headline_direction' => 'up',
					'rows'               => array(
						array(
							'label'     => 'قيمة النقطة لعقد ميني (0.10 لوت)',
							'value'     => '1.00 دولار',
							'badge'     => '',
							'direction' => 'flat',
						),
						array(
							'label'     => 'الحركة الإيجابية (35 نقطة)',
							'value'     => '+35.00 دولار',
							'badge'     => '',
							'direction' => 'up',
						),
						array(
							'label'     => 'تكلفة فارق السعر (نقطتان)',
							'value'     => '-2.00 دولار',
							'badge'     => '',
							'direction' => 'down',
						),
					),
					'note'               => 'الأرقام للتوضيح فقط ولا تشمل رسوم التبييت (Swap) إن وُجدت.',
				),
				'content'      => '<h2>ما هي النقطة (Pip)؟</h2>'
					. '<p>في معظم أزواج العملات تمثل النقطة الرقم العشري الرابع (0.0001). فإذا تحرك زوج EUR/USD من 1.0800 إلى 1.0835 فقد صعد 35 نقطة. أما في أزواج الين الياباني فتمثل الرقم العشري الثاني (0.01).</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>أثر فارق السعر على المتداول</h2>'
					. '<p>يبدأ أي مركز تداول بخسارة أولية تساوي فارق السعر (Spread). لذلك فإن مقارنة فروق الأسعار بين الوسطاء وتجنب أوقات الأخبار شديدة التذبذب يوفر عليك جزءاً كبيراً من التكاليف.</p>',
			),
			array(
				'slug'         => 'leverage-and-margin-risks',
				'track'        => 'forex-trading',
				'level'        => 'intermediate',
				'order'        => 3,
				'read_minutes' => 9,
				'title'        => 'الرافعة المالية والهامش: كيف تحمي حسابك؟',
				'summary'      => 'لماذا تضاعف الرافعة الخسائر كما تضاعف الأرباح.',
				'dek'          => 'الرافعة المالية سلاح ذو حدين؛ فهم الهامش المحجوز ونداء الهامش هو ما يفصل بين إدارة المخاطر وخسارة الحساب.',
				'outcomes'     => array(
					'الفرق بين الرافعة المعلنة والرافعة الفعلية المستخدمة في الصفقة',
					'معنى الهامش المحجوز والهامش المتاح ومستوى الإغلاق التلقائي',
					'قواعد عملية لتقليل المخاطر عند التداول بالهامش',
				),
				'glossary'     => array( 'leverage', 'margin', 'stop-loss-order' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=rM2V2wW5zT4',
					'title'    => 'إدارة المخاطر وتحديد وقف الخسارة',
					'duration' => '7:15',
					'minutes'  => 7,
					'caption'  => 'شرح مبسط لتأثير الرافعة المالية وكيفية ضبط وقف الخسارة.',
				),
				'example'      => array(),
				'content'      => '<h2>الرافعة سلاح ذو حدين</h2>'
					. '<p>تتيح لك رافعة 1:30 فتح صفقة بقيمة 30,000 دولار باستخدام هامش 1,000 دولار فقط. لكن أي حركة معاكسة بنسبة 3.3% فقط كافية لمحو كامل رأس المال المخصص للصفقة.</p>'
					. '<h2>كيف تحمي حسابك؟</h2>'
					. '<ul><li>لا تخاطر بأكثر من 1% إلى 2% من إجمالي حسابك في صفقة واحدة.</li>'
					. '<li>ضع أمر وقف الخسارة قبل تنفيذ الصفقة ولا تحرّكه لتوسيع الخسارة.</li></ul>',
			),
			array(
				'slug'         => 'forex-position-sizing-and-risk',
				'track'        => 'forex-trading',
				'level'        => 'advanced',
				'order'        => 4,
				'read_minutes' => 10,
				'title'        => 'إدارة المخاطر وتحديد حجم الصفقة في الفوركس',
				'summary'      => 'ربط مسافة وقف الخسارة بنسبة المخاطرة الثابتة.',
				'dek'          => 'المحترفون لا يختارون حجم العقد عشوائياً؛ بل يحسبونه رياضياً من حجم الحساب ومسافة وقف الخسارة.',
				'outcomes'     => array(
					'معادلة حساب حجم الصفقة المثالي بناءً على نسبة المخاطرة',
					'نسبة العائد إلى المخاطرة (Risk/Reward Ratio) وأثرها على المدى الطويل',
					'كيفية تجنب تراكم المخاطر في الأزواج المترابطة',
				),
				'glossary'     => array( 'stop-loss-order', 'pip', 'margin', 'leverage' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>معادلة حجم الصفقة</h2>'
					. '<p>حجم المخاطرة بالدولار = رصيد الحساب × نسبة المخاطرة المسموحة. ثم يُقسم المبلغ على (مسافة وقف الخسارة بالنقاط × قيمة النقطة) لتحديد حجم العقد الدقيق.</p>'
					. '<h2>الانتباه للارتباط بين الأزواج</h2>'
					. '<p>فتح صفقات شراء متزامنة على EUR/USD وGBP/USD يضاعف تعرضك لنفس اتجاه الدولار الأمريكي حتى لو بدا لك أنك تفتح صفقتين منفصلتين.</p>',
			),

			// ================================================================
			// TRACK 3: التحليل الفني والأساسي (4 lessons)
			// ================================================================
			array(
				'slug'         => 'japanese-candlesticks-for-beginners',
				'track'        => 'technical-fundamental',
				'level'        => 'beginner',
				'order'        => 1,
				'read_minutes' => 8,
				'title'        => 'الشموع اليابانية للمبتدئين',
				'summary'      => 'قراءة جسم الشمعة والظلال وفهم دلالة الصعود والهبوط.',
				'dek'          => 'الشموع اليابانية هي اللغة البصرية الأشهر للرسوم البيانية؛ تعلم كيف تقرأها ببساطة دون حفظ عشرات الأسماء.',
				'outcomes'     => array(
					'مكونات الشمعة اليابانية: الجسم الحقيقي والظل العلوي والسفلي',
					'ماذا يعني الظل الطويل في مناطق الدعم أو المقاومة',
					'لماذا لا يُعتمد على شمعة منفردة خارج سياق الاتجاه العام',
				),
				'glossary'     => array( 'liquidity', 'market-index' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=C3KRwfj9F8Q',
					'title'    => 'الشموع اليابانية للمبتدئين',
					'duration' => '8:10',
					'minutes'  => 8,
					'caption'  => 'دليل عملي لفهم الشموع الصاعدة والهابطة وسلوك السعر.',
				),
				'example'      => array(),
				'content'      => '<h2>تشريح الشمعة اليابانية</h2>'
					. '<p>تُظهر كل شمعة أربعة أسعار لفترة زمنية محددة (دقيقة، ساعة، أو يوم). يربط الجسم بين الافتتاح والإغلاق، بينما تُظهر الظلال أعلى وأدنى سعر وصلت إليه التداولات قبل الإغلاق.</p>'
					. '<h2>السياق أهم من الشكل</h2>'
					. '<p>الشمعة ذات الظل السفلي الطويل عند منطقة دعم تاريخية تحمل إشارة مختلفة تماماً عن ظهور نفس الشكل في منتصف حركة عرضية بلا سيولة.</p>',
			),
			array(
				'slug'         => 'support-resistance-and-trends',
				'track'        => 'technical-fundamental',
				'level'        => 'intermediate',
				'order'        => 2,
				'read_minutes' => 9,
				'title'        => 'الدعوم والمقاومات والاتجاه العام للسوق',
				'summary'      => 'تحديد مناطق الاهتمام السعري وتبادل الأدوار.',
				'dek'          => 'بدلاً من تعقيد الرسم البياني بعشرات المؤشرات، ابدأ بالأساس الأقوى: الاتجاه العام ومناطق الدعم والمقاومة.',
				'outcomes'     => array(
					'رسم مناطق الدعم والمقاومة كـ«نطاقات» لا كخطوط دقيقة جامدة',
					'تعريف الاتجاه الصاعد والهابط والعرضي من القمم والقيعان',
					'مفهوم تبادل الأدوار بعد الاختراق المؤكد',
				),
				'glossary'     => array( 'liquidity', 'stop-loss-order' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>الدعم والمقاومة كمناطق طلب وعرض</h2>'
					. '<p>الدعم هو منطقة سعرية سبق أن دخل عندها المشترون بقوة وأوقفوا الهبوط، والمقاومة منطقة تغلّب فيها البائعون وأوقفوا الصعود. عندما تُخترق المقاومة بقوة، تتحول غالباً إلى دعم جديد.</p>'
					. '<h2>التداول مع الاتجاه</h2>'
					. '<p>تحديد القمم والقيعان الصاعدة على الإطار الزمني اليومي والأسبوعي يمنحك صورة أوضح ويقلل الوقوع في الإشارات الكاذبة على الأطر القصيرة.</p>',
			),
			array(
				'slug'         => 'reading-financial-statements',
				'track'        => 'technical-fundamental',
				'level'        => 'advanced',
				'order'        => 3,
				'read_minutes' => 11,
				'title'        => 'قراءة قائمة الدخل والميزانية العمومية للشركات',
				'summary'      => 'الإيرادات، هامش الربح، الديون، والتدفقات النقدية.',
				'dek'          => 'التحليل الأساسي يبدأ من القوائم المالية؛ تعلم كيف تقرأ صحة أي شركة مدرجة في ثلاث خطوات منظمة.',
				'outcomes'     => array(
					'التفريق بين نمو الإيرادات ونمو صافي الربح التشغيلي',
					'فحص المديونية والسيولة النقدية في الميزانية العمومية',
					'أهمية التدفقات النقدية التشغيلية في التحقق من جودة الأرباح',
				),
				'glossary'     => array( 'market-cap', 'dividends', 'liquidity' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=Fi1wkUczUYk',
					'title'    => 'فهم القوائم المالية للشركات',
					'duration' => '9:20',
					'minutes'  => 9,
					'caption'  => 'قراءة عملية لأهم بنود قائمة الدخل والميزانية والتدفقات النقدية.',
				),
				'example'      => array(),
				'content'      => '<h2>القوائم الثلاث الأساسية</h2>'
					. '<ul><li><strong>قائمة الدخل:</strong> توضح المبيعات والتكاليف وصافي الربح خلال ربع أو سنة مالية.</li>'
					. '<li><strong>الميزانية العمومية:</strong> لقطة لما تملكه الشركة (الأصول) وما عليها من التزامات وديون.</li>'
					. '<li><strong>التدفقات النقدية:</strong> تكشف النقد الفعلي الداخل والخارج من النشاط التشغيلي.</li></ul>'
					. '<h2>جودة الأرباح</h2>'
					. '<p>قارن دائماً بين صافي الربح والتدفق النقدي التشغيلي؛ فالشركة التي تحقق أرباحاً محاسبية مدعومة بتدفق نقدي حقيقي تكون أكثر قدرة على الاستمرار وتوزيع الأرباح.</p>',
			),
			array(
				'slug'         => 'pe-ratio-and-valuation-basics',
				'track'        => 'technical-fundamental',
				'level'        => 'advanced',
				'order'        => 4,
				'read_minutes' => 10,
				'title'        => 'مكرر الربحية (P/E) وتقييم السهم العادل',
				'summary'      => 'كيف تقارن سعر السهم بأرباح الشركة ومنافسيها.',
				'dek'          => 'مكرر الربحية من أشهر أدوات التقييم السريع، لكن استخدامه بشكل صحيح يتطلب مقارنته بالقطاع ومعدل النمو.',
				'outcomes'     => array(
					'طريقة حساب مكرر الربحية (سعر السهم ÷ ربحية السهم)',
					'لماذا يختلف المكرر الطبيعي بين قطاع البنوك وقطاع التقنية',
					'الفرق بين السهم الرخيص بحق وفخ القيمة (Value Trap)',
				),
				'glossary'     => array( 'market-cap', 'stock', 'dividends' ),
				'video'        => array(),
				'example'      => array(
					'title'              => 'مثال: مقارنة مكرر الربحية لشركتين في نفس القطاع',
					'headline_label'     => 'مكرر ربحية الشركة (أ)',
					'headline_value'     => '12.5x',
					'headline_unit'      => 'مرة',
					'headline_pct'       => 'أقل من متوسط القطاع (16x)',
					'headline_direction' => 'up',
					'rows'               => array(
						array(
							'label'     => 'سعر السهم الحالي',
							'value'     => '50.00 ر.س',
							'badge'     => '',
							'direction' => 'flat',
						),
						array(
							'label'     => 'ربحية السهم السنوية (EPS)',
							'value'     => '4.00 ر.س',
							'badge'     => '+14% نمو سنوي',
							'direction' => 'up',
						),
						array(
							'label'     => 'متوسط مكرر القطاع',
							'value'     => '16.0x',
							'badge'     => '',
							'direction' => 'flat',
						),
					),
					'note'               => 'لا يُستخدم مكرر الربحية منفرداً؛ راجع النمو والديون وجودة الأرباح معه.',
				),
				'content'      => '<h2>ما معنى مكرر الربحية؟</h2>'
					. '<p>يقيس مكرر الربحية عدد الريالات التي يدفعها المستثمر مقابل كل ريال واحد من أرباح الشركة السنوية. فمكرر 12.5 يعني أن السهم يتداول عند 12.5 ضعف ربحيته السنوية.</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>احذر فخ القيمة</h2>'
					. '<p>انخفاض المكرر لا يعني دائماً أن السهم فرصة؛ أحياناً يكون منخفضاً لأن أرباح الشركة في طريقها للتراجع. قارن دائماً بنمو الأرباح المتوقع وبمتوسط الشركات المماثلة في نفس القطاع.</p>',
			),

			// ================================================================
			// TRACK 4: الكريبتو (3 lessons)
			// ================================================================
			array(
				'slug'         => 'crypto-and-blockchain-basics',
				'track'        => 'crypto',
				'level'        => 'beginner',
				'order'        => 1,
				'read_minutes' => 7,
				'title'        => 'ما هي العملات الرقمية والبلوكشين ببساطة؟',
				'summary'      => 'الفكرة الأساسية للدفتر الموزع والفرق بين العملات المستقرة والمتقلبة.',
				'dek'          => 'مقدمة موضوعية تشرح كيف تعمل شبكات العملات الرقمية وما الذي يميز هذا السوق عن الأسواق التقليدية.',
				'outcomes'     => array(
					'فهم مفهوم البلوكشين كدفتر معاملات موزع وشفاف',
					'الفرق بين بيتكوين والعملات البديلة والعملات المستقرة',
					'طبيعة التداول على مدار 24 ساعة والمخاطر المصاحبة لها',
				),
				'glossary'     => array( 'liquidity', 'market-cap', 'diversification' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=SSo_EIwHSd4',
					'title'    => 'مخاطر العملات الرقمية وحفظ المحفظة',
					'duration' => '7:50',
					'minutes'  => 8,
					'caption'  => 'نظرة تمهيدية على تقنية البلوكشين وضوابط الأمان الأساسية.',
				),
				'example'      => array(),
				'content'      => '<h2>كيف تعمل تقنية البلوكشين؟</h2>'
					. '<p>البلوكشين سجل رقمي مشترك تُحفظ فيه المعاملات داخل كتل مترابطة تتحقق منها شبكة موزعة من الأجهزة بدلاً من جهة مركزية واحدة.</p>'
					. '<h2>فئات الأصول الرقمية</h2>'
					. '<ul><li><strong>العملات الكبرى:</strong> مثل بيتكوين وإيثيريوم وتستحوذ على النسبة الأكبر من السيولة والقيمة السوقية.</li>'
					. '<li><strong>العملات المستقرة (Stablecoins):</strong> ترتبط قيمتها عادةً بعملة نقدية مثل الدولار لتسهيل التسوية.</li></ul>',
			),
			array(
				'slug'         => 'crypto-wallets-and-security',
				'track'        => 'crypto',
				'level'        => 'intermediate',
				'order'        => 2,
				'read_minutes' => 8,
				'title'        => 'المحافظ الرقمية: الساخنة مقابل الباردة وحماية المفاتيح',
				'summary'      => 'عبارة الاسترداد، والفرق بين الحفظ الذاتي والمنصات.',
				'dek'          => 'أمن الأصول الرقمية مسؤولية مباشرة؛ تعلم الفروق الجوهرية بين أنواع المحافظ وكيف تتفادى أخطاء الفقدان والاحتيال.',
				'outcomes'     => array(
					'الفرق بين المحفظة الساخنة المتصلة بالإنترنت والمحفظة الباردة',
					'قاعدة حماية عبارة الاسترداد (Seed Phrase) وعدم مشاركتها أبداً',
					'التحقق من عناوين الشبكات قبل إرسال أي تحويل',
				),
				'glossary'     => array( 'liquidity' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>الحفظ لدى المنصة مقابل الحفظ الذاتي</h2>'
					. '<p>ترك الأصول على منصة تداول يسهّل البيع والشراء لكنه يربطك بمخاطر المنصة. أما المحفظة الذاتية فتمنحك السيطرة الكاملة على المفاتيح الخاصة، لكن فقدان عبارة الاسترداد يعني فقدان الوصول نهائياً.</p>'
					. '<h2>إجراءات أمان أساسية</h2>'
					. '<ul><li>فعّل المصادقة الثنائية عبر تطبيق مصادقة وليس الرسائل النصية فقط.</li>'
					. '<li>جرّب دائماً إرسال مبلغ صغير أولاً للتأكد من صحة العنوان والشبكة.</li></ul>',
			),
			array(
				'slug'         => 'managing-crypto-volatility',
				'track'        => 'crypto',
				'level'        => 'advanced',
				'order'        => 3,
				'read_minutes' => 9,
				'title'        => 'إدارة تقلبات الكريبتو ومخاطر السيولة',
				'summary'      => 'تحديد الوزن المناسب في المحفظة وتجنب المشاريع الضعيفة.',
				'dek'          => 'التقلبات الحادة سمة أساسية في الأصول الرقمية؛ كيف تبني قواعد واضحة لإدارة التعرض دون اندفاع.',
				'outcomes'     => array(
					'تحديد سقف واضح لنسبة الأصول عالية المخاطر من إجمالي المحفظة',
					'مخاطر السيولة المنخفضة والانزلاق السعري في العملات الصغيرة',
					'تقييم المخاطر التنظيمية والتقنية قبل اتخاذ أي قرار',
				),
				'glossary'     => array( 'diversification', 'liquidity', 'market-cap' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>لماذا التقلب أعلى من الأسهم؟</h2>'
					. '<p>يعمل سوق العملات الرقمية بلا توقف وتغيب عنه حدود التذبذب اليومية المعتمدة في كثير من البورصات التقليدية، ما يجعل التغيرات السعرية اليومية أوسع بكثير.</p>'
					. '<h2>قواعد الحذر العملي</h2>'
					. '<p>تعامل مع الأصول عالية المخاطر كجزء محدود فقط من المحفظة، وتجنب الرافعة المالية العالية والعملات ضعيفة السيولة التي يصعب بيعها عند الهبوط.</p>',
			),

			// ================================================================
			// TRACK 5: التمويل الإسلامي (3 lessons)
			// ================================================================
			array(
				'slug'         => 'sharia-compliant-stocks-criteria',
				'track'        => 'islamic-finance',
				'level'        => 'beginner',
				'order'        => 1,
				'read_minutes' => 7,
				'title'        => 'ضوابط الأسهم المتوافقة مع الشريعة الإسلامية',
				'summary'      => 'فحص نشاط الشركة والنسب المالية والتطهير.',
				'dek'          => 'تعرف على المعايير التي تعتمدها الهيئات الشرعية لتصنيف الأسهم المختلطة والنقية، وكيف تتحقق من القائمة المعتمدة.',
				'outcomes'     => array(
					'المعيار الأول: طبيعة النشاط الأساسي للشركة',
					'المعيار الثاني: النسب المالية للديون والإيرادات غير التشغيلية',
					'مفهوم التطهير ومتى يلتزم به المستثمر وفق الضوابط الشرعية',
				),
				'glossary'     => array( 'stock', 'dividends', 'sukuk' ),
				'video'        => array(
					'url'      => 'https://www.youtube.com/watch?v=9bZkp7q19f0',
					'title'    => 'كيف تتحقق من شرعية الأسهم',
					'duration' => '6:45',
					'minutes'  => 7,
					'caption'  => 'عرض مبسط لضوابط فحص النشاط والنسب المالية للأسهم المتوافقة مع الشريعة.',
				),
				'example'      => array(),
				'content'      => '<h2>معيار النشاط الأساسي</h2>'
					. '<p>الخطوة الأولى أن يكون أصل نشاط الشركة مباحاً، وألا تعمل في أنشطة محرمة شرعاً مثل البنوك الربوية أو التأمين التقليدي.</p>'
					. '<h2>الضوابط المالية الدورية</h2>'
					. '<p>تراجع الهيئات الشرعية القوائم المالية بشكل ربع سنوي أو سنوي للتأكد من بقاء نسبة القروض والإيداعات والإيرادات غير المتوافقة ضمن الحدود المعتمدة لديها، مع نشر نسبة التطهير إن وُجدت.</p>',
			),
			array(
				'slug'         => 'islamic-sukuk-explained',
				'track'        => 'islamic-finance',
				'level'        => 'intermediate',
				'order'        => 2,
				'read_minutes' => 8,
				'title'        => 'الصكوك الإسلامية: كيف تعمل وما الفرق بينها وبين السندات؟',
				'summary'      => 'ملكية الأصول والعائد الدوري ودور الصكوك في توازن المحفظة.',
				'dek'          => 'الصكوك أداة دخل ثابت متوافقة مع الشريعة تمثل حصة في أصل حقيقي؛ افهم هيكلها ومخاطرها ومكانها في محفظتك.',
				'outcomes'     => array(
					'الفارق الجوهري بين الصك المربوط بأصل والسند القائم على الفائدة',
					'أشهر هياكل الصكوك مثل الإجارة والمرابحة والوكالة',
					'مخاطر السيولة والائتمان وتغير أسعار العائد في الصكوك',
				),
				'glossary'     => array( 'sukuk', 'diversification', 'liquidity' ),
				'video'        => array(),
				'example'      => array(),
				'content'      => '<h2>كيف تختلف الصكوك عن السندات؟</h2>'
					. '<p>السند التقليدي عقد قرض بفائدة، بينما يمثل الصك حصة شائعة في ملكية أصول أو منافع أو مشاريع حقيقية، ويأتي العائد من استغلال تلك الأصول وفق صيغ شرعية معتمدة.</p>'
					. '<h2>دور الصكوك في التنويع</h2>'
					. '<p>تساعد الصكوك على تقليل التذبذب الإجمالي للمحفظة الاستثمارية مقارنة بمحفظة أسهم خالصة، مع ضرورة مراجعة التصنيف الائتماني للجهة المصدرة ومدة الاستحقاق.</p>',
			),
			array(
				'slug'         => 'stock-zakat-basics',
				'track'        => 'islamic-finance',
				'level'        => 'advanced',
				'order'        => 3,
				'read_minutes' => 9,
				'title'        => 'أساسيات زكاة الأسهم للمستثمر والمضارب',
				'summary'      => 'الفرق بين نية المتاجرة ونية الاستثمار طويل الأجل.',
				'dek'          => 'مبادئ عامة لفهم كيفية تعامل المجامع الفقهية مع زكاة الأسهم بحسب غرض التملك، مع ضرورة الرجوع للجهة الشرعية المعتمدة.',
				'outcomes'     => array(
					'التفريق بين سهم المضاربة (عروض التجارة) وسهم الاستثمار طويل الأجل',
					'الانتباه لحولان الحول وبلوغ النصاب قبل الحساب',
					'متى تتولى الشركة إخراج الزكاة عن المساهمين (مثل الشركات السعودية)',
				),
				'glossary'     => array( 'stock', 'dividends', 'sukuk' ),
				'video'        => array(),
				'example'      => array(
					'title'              => 'مثال توضيحي: زكاة محفظة مضاربة بلغت النصاب وحال عليها الحول',
					'headline_label'     => 'مقدار الزكاة التقديري (2.5%)',
					'headline_value'     => '2,500',
					'headline_unit'      => 'ر.س',
					'headline_pct'       => '2.50%',
					'headline_direction' => 'flat',
					'rows'               => array(
						array(
							'label'     => 'القيمة السوقية للأسهم يوم الحول',
							'value'     => '100,000 ر.س',
							'badge'     => '',
							'direction' => 'flat',
						),
						array(
							'label'     => 'نسبة زكاة عروض التجارة',
							'value'     => '2.5%',
							'badge'     => '',
							'direction' => 'flat',
						),
					),
					'note'               => 'المثال تعليمي مبسط؛ تختلف التفاصيل إذا كانت الشركة تزكي عن مساهميها أو عند تملك الأسهم بغرض العائد فقط، ويُنصح بمراجعة مختص شرعي.',
				),
				'content'      => '<h2>الفرق حسب غرض التملك</h2>'
					. '<p>يميز الفقهاء عادة بين من يشتري الأسهم بغرض البيع والشراء المتكرر (المضاربة)، فتُعامل معاملة عروض التجارة وتُزكّى قيمتها السوقية يوم تمام الحول، وبين من يقتنيها للاستثمار الطويل والعائد، فتُراعى فيه الموجودات الزكوية للشركة أو التزكية التي تؤديها الشركة نفسها.</p>'
					. '<!-- ALBORSA_EXAMPLE_SLOT -->'
					. '<h2>ملاحظة مهمة للمستثمر في السوق السعودية</h2>'
					. '<p>تخضع كثير من الشركات المساهمة في السعودية لنظام جباية الزكاة مباشرة عبر هيئة الزكاة والضريبة والجمارك؛ لذا راجع إفصاح الشركة والضوابط المعتمدة لدى المجمع الفقهي أو الهيئة الشرعية التي تعتمدها.</p>',
			),
		);
	}
}
