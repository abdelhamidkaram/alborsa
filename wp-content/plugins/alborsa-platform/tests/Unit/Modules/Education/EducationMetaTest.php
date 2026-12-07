<?php
/**
 * Unit tests for GuideMeta, GlossaryMeta, and video embed sanitization.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Education;

use Alborsa\Platform\Modules\Education\GlossaryMeta;
use Alborsa\Platform\Modules\Education\GuideMeta;
use Alborsa\Platform\Tests\UnitTestCase;

final class EducationMetaTest extends UnitTestCase {
	public function test_glossary_letter_normalizes_arabic_alef_variants(): void {
		self::assertSame( 'أ', GlossaryMeta::normalize_letter( 'اكتتاب' ) );
		self::assertSame( 'أ', GlossaryMeta::normalize_letter( 'أمر شراء' ) );
		self::assertSame( 'أ', GlossaryMeta::normalize_letter( 'إغلاق' ) );
		self::assertSame( 'س', GlossaryMeta::normalize_letter( 'سهم' ) );
	}

	public function test_guide_meta_sanitizes_video_urls_and_builds_safe_embeds(): void {
		$meta = new GuideMeta();

		self::assertSame(
			'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
			$meta->sanitize_video_url( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' )
		);
		self::assertSame(
			'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
			GuideMeta::embed_url_from_video_url( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' )
		);
		self::assertSame(
			'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
			GuideMeta::embed_url_from_video_url( 'https://youtu.be/dQw4w9WgXcQ' )
		);
		self::assertSame(
			'https://player.vimeo.com/video/123456789?dnt=1',
			GuideMeta::embed_url_from_video_url( 'https://vimeo.com/123456789' )
		);
		self::assertSame( '', $meta->sanitize_video_url( 'https://evil.example.com/embed' ) );
		self::assertSame( '', $meta->sanitize_video_url( 'javascript:alert(1)' ) );
	}

	public function test_guide_meta_sanitizes_outcomes_example_and_glossary_ids(): void {
		$meta = new GuideMeta();

		$outcomes = $meta->sanitize_outcomes( "ماذا تملك حين تشتري سهماً\n\nكيف تحسب ربح صفقة بسيطة" );
		self::assertSame(
			array( 'ماذا تملك حين تشتري سهماً', 'كيف تحسب ربح صفقة بسيطة' ),
			$outcomes
		);

		$example = $meta->sanitize_example(
			array(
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
						'direction' => 'invalid',
					),
				),
				'note'               => 'الأرقام للتوضيح فقط.',
			)
		);

		self::assertSame( 'up', $example['headline_direction'] );
		self::assertCount( 1, $example['rows'] );
		self::assertSame( 'flat', $example['rows'][0]['direction'] );
		self::assertSame( array( 10, 22 ), $meta->sanitize_glossary_ids( array( '10', -5, 0, '22', 10 ) ) );
		self::assertSame( '4:12', $meta->sanitize_duration( '4:12' ) );
		self::assertSame( '', $meta->sanitize_duration( 'invalid' ) );
	}
}
