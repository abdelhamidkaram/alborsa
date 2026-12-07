<?php
/**
 * Frontend asset registration.
 *
 * @package Alborsa
 */

declare(strict_types=1);

namespace Alborsa\Theme\Assets;

if ( ! \defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register asset hooks.
 */
function register_hooks(): void {
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );
}

/**
 * Enqueue the Figma design-system foundation and frontend behavior.
 */
function enqueue_assets(): void {
	wp_enqueue_style(
		'alborsa-theme',
		get_stylesheet_uri(),
		array(),
		ALBORSA_THEME_VERSION
	);

	wp_enqueue_style(
		'alborsa-theme-tokens',
		ALBORSA_THEME_URL . '/assets/css/tokens.css',
		array( 'alborsa-theme' ),
		asset_version( '/assets/css/tokens.css' )
	);

	wp_enqueue_style(
		'alborsa-theme-main',
		ALBORSA_THEME_URL . '/assets/css/main.css',
		array( 'alborsa-theme-tokens' ),
		asset_version( '/assets/css/main.css' )
	);

	wp_enqueue_style(
		'alborsa-theme-mobile-system',
		ALBORSA_THEME_URL . '/assets/css/mobile-system.css',
		array( 'alborsa-theme-main' ),
		asset_version( '/assets/css/mobile-system.css' )
	);

	if ( is_front_page() ) {
		wp_enqueue_style(
			'alborsa-theme-home',
			ALBORSA_THEME_URL . '/assets/css/home.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/home.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-home',
			ALBORSA_THEME_URL . '/assets/js/home.js',
			array(),
			asset_version( '/assets/js/home.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-home',
			'alborsaHome',
			array(
				'calcInvalid'       => __( 'أدخل قيماً موجبة مع اختلاف سعر الدخول عن وقف الخسارة.', 'alborsa' ),
				'calcStopEqual'     => __( 'يجب أن يختلف سعر وقف الخسارة عن سعر الدخول.', 'alborsa' ),
				'newsletterInvalid' => __( 'أدخل بريداً إلكترونياً صحيحاً للمتابعة.', 'alborsa' ),
				'newsletterPreview' => __( 'وضع المعاينة: لم يُحفظ البريد الإلكتروني. يُفعّل الاشتراك الفعلي بعد ربط مزود النشرة المعتمد.', 'alborsa' ),
				'fromPrefix'        => __( 'عن', 'alborsa' ),
			)
		);
	}

	if ( is_page( 'aswaq' ) ) {
		wp_enqueue_style(
			'alborsa-theme-markets',
			ALBORSA_THEME_URL . '/assets/css/markets.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/markets.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-markets',
			ALBORSA_THEME_URL . '/assets/js/markets.js',
			array(),
			asset_version( '/assets/js/markets.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-markets',
			'alborsaMarkets',
			array(
				'allLabel'           => __( 'الكل', 'alborsa' ),
				'assetCountSuffix'   => __( 'أصلاً', 'alborsa' ),
				'emptyState'         => __( 'لا توجد أصول مطابقة للبحث.', 'alborsa' ),
				'addWatch'           => __( '+ أضف للمراقبة', 'alborsa' ),
				'inWatch'            => __( '✓ في المراقبة', 'alborsa' ),
				'aboutPrefix'        => __( 'نبذة عن', 'alborsa' ),
				'allNewsPrefix'      => __( 'كل أخبار', 'alborsa' ),
				'baselineDay'        => __( 'إغلاق أمس', 'alborsa' ),
				'baselineWeek'       => __( 'بداية الأسبوع', 'alborsa' ),
				'baselineMonth'      => __( 'قبل شهر', 'alborsa' ),
				'baselineYear'       => __( 'بداية العام', 'alborsa' ),
				'baselineCopyPrefix' => __( 'عن', 'alborsa' ),
				'defaultStat4'       => __( 'الكمية', 'alborsa' ),
				'defaultMeta3'       => __( 'القطاع', 'alborsa' ),
				'defaultMeta4'       => __( 'العملة', 'alborsa' ),
			)
		);
	}

	if ( is_page( 'contact' ) || is_page_template( 'page-contact.php' ) ) {
		wp_enqueue_style(
			'alborsa-theme-contact',
			ALBORSA_THEME_URL . '/assets/css/contact.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/contact.css' )
		);

		$contact_settings = class_exists( \Alborsa\Platform\Modules\Contact\ContactModule::class )
			? \Alborsa\Platform\Modules\Contact\ContactModule::page_context()['channels']
			: array();

		if ( ! empty( $contact_settings['turnstile_enabled'] ) ) {
			wp_enqueue_script(
				'cloudflare-turnstile',
				'https://challenges.cloudflare.com/turnstile/v0/api.js',
				array(),
				null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External Turnstile script.
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}

		wp_enqueue_script(
			'alborsa-theme-contact',
			ALBORSA_THEME_URL . '/assets/js/contact.js',
			array(),
			asset_version( '/assets/js/contact.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-contact',
			'alborsaContact',
			array(
				'endpoint' => esc_url_raw( rest_url( 'alborsa/v1/contact' ) ),
				'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'strings'  => array(
					'invalidName'      => __( 'يرجى إدخال اسمك (حرفان على الأقل).', 'alborsa' ),
					'invalidEmail'     => __( 'يرجى إدخال بريد إلكتروني صحيح.', 'alborsa' ),
					'invalidMessage'   => __( 'يرجى كتابة تفاصيل رسالتك (10 أحرف على الأقل).', 'alborsa' ),
					'invalidHuman'     => __( 'يرجى تأكيد أنك لست برنامجاً آلياً.', 'alborsa' ),
					'invalidTurnstile' => __( 'يرجى إكمال التحقق الأمني قبل الإرسال.', 'alborsa' ),
					'requestError'     => __( 'تعذر إرسال الرسالة حالياً. يرجى المحاولة مرة أخرى.', 'alborsa' ),
					'sentFallback'     => __( 'تم استلام رسالتك بنجاح.', 'alborsa' ),
				),
			)
		);
	}

	if ( is_singular( 'alb_country' ) || is_post_type_archive( 'alb_country' ) || is_page( 'adawat' ) ) {
		wp_enqueue_style(
			'alborsa-theme-country',
			ALBORSA_THEME_URL . '/assets/css/country.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/country.css' )
		);
	}

	if ( is_post_type_archive( 'alb_guide' ) || is_singular( 'alb_guide' ) || is_tax( array( 'alb_guide_track', 'alb_guide_level' ) ) ) {
		wp_enqueue_style(
			'alborsa-theme-education',
			ALBORSA_THEME_URL . '/assets/css/education.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/education.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-education',
			ALBORSA_THEME_URL . '/assets/js/education.js',
			array(),
			asset_version( '/assets/js/education.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		$is_logged_in = is_user_logged_in();
		$current_uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '/taleem/';

		wp_localize_script(
			'alborsa-theme-education',
			'alborsaEducation',
			array(
				'restBase'   => esc_url_raw( rest_url( 'alborsa/v1/education/progress' ) ),
				'isLoggedIn' => $is_logged_in,
				'nonce'      => $is_logged_in ? wp_create_nonce( 'wp_rest' ) : '',
				'loginUrl'   => esc_url_raw( wp_login_url( home_url( $current_uri ) ) ),
				'strings'    => array(
					'startLesson'      => __( 'ابدأ من الدرس 1', 'alborsa' ),
					'continuePrefix'   => __( 'تابع من الدرس', 'alborsa' ),
					'reviewTrack'      => __( 'مراجعة المسار', 'alborsa' ),
					'saveLesson'       => __( 'احفظ الدرس', 'alborsa' ),
					'savedLesson'      => __( 'تم حفظ الدرس', 'alborsa' ),
					'markComplete'     => __( 'أتممت هذا الدرس', 'alborsa' ),
					'markedComplete'   => __( 'تم إتمام الدرس ✓', 'alborsa' ),
					'showAllTerms'     => __( 'اعرض كل المصطلحات', 'alborsa' ),
					'showLessTerms'    => __( 'اعرض أقل', 'alborsa' ),
					'countPrefix'      => __( 'عرض', 'alborsa' ),
					'countOf'          => __( 'من', 'alborsa' ),
					'countSuffix'      => __( 'مصطلحاً', 'alborsa' ),
					'shared'           => __( 'تمت مشاركة الدرس.', 'alborsa' ),
					'copied'           => __( 'تم نسخ رابط الدرس.', 'alborsa' ),
					'copyFailed'       => __( 'تعذر نسخ الرابط. انسخه من شريط العنوان.', 'alborsa' ),
					'localSavedPrompt' => __( 'تقدمك محفوظ حالياً على هذا المتصفح. سجّل الدخول لحفظه في حسابك ومزامنته تلقائياً فور العودة.', 'alborsa' ),
					'syncedSuccess'    => __( 'تمت مزامنة تقدمك وحفظه في حسابك بنجاح.', 'alborsa' ),
					'syncPending'      => __( 'جارٍ حفظ تقدمك في حسابك…', 'alborsa' ),
					'syncError'        => __( 'تم الحفظ على هذا المتصفح، وتعذرت المزامنة مع الحساب حالياً.', 'alborsa' ),
					'lessonSavedMsg'   => __( 'تم حفظ الدرس في قائمتك.', 'alborsa' ),
					'lessonRemovedMsg' => __( 'تمت إزالة الدرس من المحفوظات.', 'alborsa' ),
				),
			)
		);
	}

	if ( is_singular( 'alb_analysis' ) ) {
		wp_enqueue_style(
			'alborsa-theme-analysis',
			ALBORSA_THEME_URL . '/assets/css/analysis.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/analysis.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-analysis',
			ALBORSA_THEME_URL . '/assets/js/analysis.js',
			array(),
			asset_version( '/assets/js/analysis.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-analysis',
			'alborsaAnalysis',
			array(
				'restBase'   => esc_url_raw( rest_url( 'alborsa/v1/' ) ),
				'saveLabel'  => __( 'احفظ المقال', 'alborsa' ),
				'savedLabel' => __( 'تم الحفظ', 'alborsa' ),
				'savedMsg'   => __( 'تم حفظ التحليل في متصفحك.', 'alborsa' ),
				'removedMsg' => __( 'تمت إزالة التحليل من المحفوظات.', 'alborsa' ),
				'shared'     => __( 'تمت مشاركة التحليل.', 'alborsa' ),
				'copied'     => __( 'تم نسخ رابط التحليل.', 'alborsa' ),
				'copyFailed' => __( 'تعذر نسخ الرابط. انسخه من شريط العنوان.', 'alborsa' ),
			)
		);
	}

	if ( is_home() || is_page( 'news' ) || is_singular( 'post' ) ) {
		wp_enqueue_style(
			'alborsa-theme-news',
			ALBORSA_THEME_URL . '/assets/css/news.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/news.css' )
		);
	}

	if ( should_load_brokers_assets() ) {
		wp_enqueue_style(
			'alborsa-theme-brokers-pattern',
			ALBORSA_THEME_URL . '/assets/css/brokers-pattern.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/brokers-pattern.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-brokers-pattern',
			ALBORSA_THEME_URL . '/assets/js/brokers-pattern.js',
			array(),
			asset_version( '/assets/js/brokers-pattern.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-brokers-pattern',
			'alborsaBrokersPattern',
			array(
				'resetFilters'   => __( 'مسح الفلاتر', 'alborsa' ),
				'emptyState'     => __( 'لا يوجد وسطاء يطابقون معايير التصفية الحالية.', 'alborsa' ),
				'addCompare'     => __( '+ قارن', 'alborsa' ),
				'inCompare'      => __( 'مُختار', 'alborsa' ),
				'compareNow'     => __( 'قارن الآن', 'alborsa' ),
				'clearCompare'   => __( 'مسح', 'alborsa' ),
				'removeItem'     => __( 'إزالة من المقارنة', 'alborsa' ),
				'selectMore'     => __( 'اختر وسيطين على الأقل للمقارنة.', 'alborsa' ),
				'maxCompare'     => __( 'يمكن مقارنة 3 وسطاء كحد أقصى.', 'alborsa' ),
				'compareTitle'   => __( 'مقارنة الوسطاء المختارين', 'alborsa' ),
				'close'          => __( 'إغلاق', 'alborsa' ),
				'sortLabel'      => __( 'ترتيب الوسطاء', 'alborsa' ),
				'sortRating'     => __( 'الأعلى تقييماً', 'alborsa' ),
				'sortCommission' => __( 'أقل عمولة', 'alborsa' ),
				'sortDeposit'    => __( 'أقل إيداع', 'alborsa' ),
				'colField'       => __( 'المعيار', 'alborsa' ),
				'colType'        => __( 'نوع الوسيط', 'alborsa' ),
				'colScore'       => __( 'التقييم', 'alborsa' ),
				'colDeposit'     => __( 'الحد الأدنى', 'alborsa' ),
				'colCommission'  => __( 'العمولة', 'alborsa' ),
				'colPlatforms'   => __( 'المنصات', 'alborsa' ),
				'colFeatures'    => __( 'المزايا', 'alborsa' ),
			)
		);
	}

	if ( is_singular( 'alb_broker' ) ) {
		wp_enqueue_style(
			'alborsa-theme-brokers-pattern',
			ALBORSA_THEME_URL . '/assets/css/brokers-pattern.css',
			array( 'alborsa-theme-mobile-system' ),
			asset_version( '/assets/css/brokers-pattern.css' )
		);

		wp_enqueue_style(
			'alborsa-theme-broker-review',
			ALBORSA_THEME_URL . '/assets/css/broker-review.css',
			array( 'alborsa-theme-brokers-pattern' ),
			asset_version( '/assets/css/broker-review.css' )
		);

		wp_enqueue_script(
			'alborsa-theme-broker-review',
			ALBORSA_THEME_URL . '/assets/js/broker-review.js',
			array(),
			asset_version( '/assets/js/broker-review.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-broker-review',
			'alborsaBrokerReview',
			array(
				'copied'     => __( 'تم نسخ رابط مراجعة الوسيط.', 'alborsa' ),
				'copyFailed' => __( 'تعذر نسخ الرابط، يمكنك نسخه من شريط العنوان.', 'alborsa' ),
			)
		);
	}

	wp_enqueue_script(
		'alborsa-theme-preferences',
		ALBORSA_THEME_URL . '/assets/js/theme.js',
		array(),
		asset_version( '/assets/js/theme.js' ),
		array(
			'in_footer' => false,
		)
	);

	wp_localize_script(
		'alborsa-theme-preferences',
		'alborsaTheme',
		array(
			'darkMode'  => __( 'تفعيل الوضع الداكن', 'alborsa' ),
			'lightMode' => __( 'تفعيل الوضع الفاتح', 'alborsa' ),
		)
	);

	if ( is_singular( 'post' ) ) {
		wp_enqueue_script(
			'alborsa-theme-news',
			ALBORSA_THEME_URL . '/assets/js/news.js',
			array(),
			asset_version( '/assets/js/news.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'alborsa-theme-news',
			'alborsaNews',
			array(
				'shared'     => __( 'تمت مشاركة المقال', 'alborsa' ),
				'copied'     => __( 'تم نسخ رابط المقال', 'alborsa' ),
				'copyFailed' => __( 'تعذر نسخ الرابط. انسخه من شريط العنوان.', 'alborsa' ),
			)
		);
	}

	wp_enqueue_script(
		'alborsa-theme-navigation',
		ALBORSA_THEME_URL . '/assets/js/navigation.js',
		array( 'alborsa-theme-preferences' ),
		asset_version( '/assets/js/navigation.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'alborsa-theme-navigation',
		'alborsaNavigation',
		array(
			'closeMenu'   => __( 'إغلاق القائمة الرئيسية', 'alborsa' ),
			'openMenu'    => __( 'فتح القائمة الرئيسية', 'alborsa' ),
			'pauseTicker' => __( 'إيقاف حركة شريط الأسعار', 'alborsa' ),
			'playTicker'  => __( 'تشغيل حركة شريط الأسعار', 'alborsa' ),
		)
	);

	wp_enqueue_script(
		'alborsa-theme-platform',
		ALBORSA_THEME_URL . '/assets/js/platform.js',
		array(),
		asset_version( '/assets/js/platform.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_localize_script(
		'alborsa-theme-platform',
		'alborsaPlatform',
		array(
			'restBase' => esc_url_raw( rest_url( 'alborsa/v1/' ) ),
			'strings'  => array(
				'anonymousUser'     => __( 'مستخدم', 'alborsa' ),
				'unavailable'       => __( 'غير متاح', 'alborsa' ),
				'fresh'             => __( 'محدّث من المصدر', 'alborsa' ),
				'delayed'           => __( 'بيانات متأخرة', 'alborsa' ),
				'stale'             => __( 'بيانات قديمة', 'alborsa' ),
				'loading'           => __( 'جارٍ التحميل…', 'alborsa' ),
				'minuteShort'       => __( 'د', 'alborsa' ),
				'noReviews'         => __( 'لا توجد تقييمات منشورة', 'alborsa' ),
				'ratingScale'       => __( '/ 5', 'alborsa' ),
				'requestError'      => __( 'تعذر إكمال الطلب الآن. حاول مرة أخرى.', 'alborsa' ),
				'invalidCalculator' => __( 'راجع القيم المدخلة ثم أعد المحاولة.', 'alborsa' ),
				'chooseBrokers'     => __( 'اختر وسيطين أو ثلاثة للمقارنة.', 'alborsa' ),
				'maximumBrokers'    => __( 'يمكن مقارنة ثلاثة وسطاء كحد أقصى.', 'alborsa' ),
				'noData'            => __( 'لم تُنشر بيانات كافية بعد.', 'alborsa' ),
			),
		)
	);
}

/**
 * Check whether the current view needs the Brokers directory CSS/JS assets.
 */
function should_load_brokers_assets(): bool {
	if ( is_post_type_archive( 'alb_broker' ) || is_page( 'brokers' ) ) {
		return true;
	}

	return has_brokers_pattern_content();
}

/**
 * Check whether the current singular view uses any Brokers Gutenberg block pattern.
 */
function has_brokers_pattern_content(): bool {
	if ( ! is_singular() ) {
		return false;
	}

	$post_id = get_queried_object_id();
	if ( $post_id <= 0 ) {
		return false;
	}

	$content = (string) get_post_field( 'post_content', $post_id );

	return str_contains( $content, 'alb-bp-' );
}

/**
 * Return a cache-safe version for a theme asset.
 *
 * @param string $relative_path Root-relative path below the theme directory.
 */
function asset_version( string $relative_path ): string {
	$absolute_path = ALBORSA_THEME_PATH . $relative_path;
	$modified      = file_exists( $absolute_path ) ? filemtime( $absolute_path ) : false;

	return false === $modified ? ALBORSA_THEME_VERSION : (string) $modified;
}
