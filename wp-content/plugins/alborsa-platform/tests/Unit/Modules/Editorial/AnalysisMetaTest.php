<?php
/**
 * Analysis-specific metadata tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Editorial;

use Alborsa\Platform\Modules\Editorial\AnalysisMeta;
use Alborsa\Platform\Modules\Editorial\EditorialModule;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class AnalysisMetaTest extends UnitTestCase {
	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn( string $value ): string => trim( $value ) );
	}

	public function test_registers_analysis_meta_keys_on_analysis_post_type_only(): void {
		$registrations = array();
		Functions\when( 'register_post_meta' )->alias(
			static function ( string $post_type, string $meta_key, array $arguments ) use ( &$registrations ): bool {
				$registrations[ $post_type ][ $meta_key ] = $arguments;

				return true;
			}
		);

		( new AnalysisMeta() )->register();

		self::assertSame( array( EditorialModule::ANALYSIS_POST_TYPE ), array_keys( $registrations ) );
		self::assertCount( 3, $registrations[ EditorialModule::ANALYSIS_POST_TYPE ] );
		self::assertArrayHasKey( AnalysisMeta::FAQS, $registrations[ EditorialModule::ANALYSIS_POST_TYPE ] );
		self::assertArrayHasKey( AnalysisMeta::ASSETS_NOTE, $registrations[ EditorialModule::ANALYSIS_POST_TYPE ] );
		self::assertArrayHasKey( AnalysisMeta::AUTHOR_BIO, $registrations[ EditorialModule::ANALYSIS_POST_TYPE ] );
	}

	public function test_sanitizes_faqs_strictly(): void {
		$meta = new AnalysisMeta();

		$faqs = $meta->sanitize_faqs(
			array(
				array(
					'question' => ' ما المقصود بمؤشر تداول؟ ',
					'answer'   => ' مؤشر يعكس أداء الأسهم المدرجة. ',
				),
				array(
					'question' => 'سؤال بدون إجابة',
					'answer'   => '   ',
				),
				'invalid',
			)
		);

		self::assertCount( 1, $faqs );
		self::assertSame( 'ما المقصود بمؤشر تداول؟', $faqs[0]['question'] );
		self::assertSame( 'مؤشر يعكس أداء الأسهم المدرجة.', $faqs[0]['answer'] );
	}
}
