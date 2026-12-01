<?php
/**
 * Analysis presenter tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Editorial;

use Alborsa\Platform\Modules\Editorial\AnalysisMeta;
use Alborsa\Platform\Modules\Editorial\AnalysisPresenter;
use Alborsa\Platform\Modules\Editorial\EditorialModule;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class AnalysisPresenterTest extends UnitTestCase {
	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( '__' )->returnArg();
	}

	public function test_presents_faqs_author_and_default_delay_note(): void {
		$meta_map = array(
			AnalysisMeta::ASSETS_NOTE => '',
			AnalysisMeta::AUTHOR_BIO  => '',
			AnalysisMeta::FAQS        => array(
				array(
					'question' => 'ما المقصود بمؤشر تداول؟',
					'answer'   => 'مؤشر يعكس أداء الأسهم المدرجة في السوق المالية السعودية.',
				),
			),
		);

		Functions\when( 'get_post_meta' )->alias(
			static fn( int $post_id, string $key ): mixed => $meta_map[ $key ] ?? ''
		);
		Functions\when( 'get_the_author_meta' )->alias(
			static function ( string $field ): string {
				if ( 'display_name' === $field ) {
					return 'نورة العتيبي';
				}
				if ( 'description' === $field ) {
					return 'محللة أسواق تتابع السوق السعودية والنفط.';
				}

				return '';
			}
		);
		Functions\when( 'get_author_posts_url' )->justReturn( 'https://alborsa.net/author/noura/' );

		$post = new \WP_Post(
			(object) array(
				'ID'          => 42,
				'post_type'   => EditorialModule::ANALYSIS_POST_TYPE,
				'post_author' => 5,
				'post_name'   => 'tasi-weekly',
			)
		);

		$payload = ( new AnalysisPresenter( null, null, new AnalysisMeta() ) )->present( $post );

		self::assertSame( array(), $payload['mentioned_assets'] );
		self::assertCount( 1, $payload['faqs'] );
		self::assertStringContainsString( '15 دقيقة', $payload['assets_note'] );
		self::assertSame( 'نورة العتيبي', $payload['author']['name'] );
		self::assertSame( 'ن', $payload['author']['initial'] );
		self::assertSame( 'محللة أسواق تتابع السوق السعودية والنفط.', $payload['author']['bio'] );
		self::assertSame( 'https://alborsa.net/author/noura/', $payload['author']['url'] );
	}
}
