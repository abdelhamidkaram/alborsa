<?php
/**
 * Analysis admin meta box tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Editorial;

use Alborsa\Platform\Modules\Editorial\AnalysisAdminMetaBox;
use Alborsa\Platform\Modules\Editorial\AnalysisMeta;
use Alborsa\Platform\Modules\Editorial\EditorialModule;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;

final class AnalysisAdminMetaBoxTest extends UnitTestCase {
	/** @var array<string, mixed> */
	private array $original_post;

	protected function setUp(): void {
		parent::setUp();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Preserves isolated test state before exercising verification.
		$this->original_post = $_POST;
		Functions\when( 'sanitize_text_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'sanitize_textarea_field' )->alias( static fn( string $value ): string => trim( $value ) );
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'wp_slash' )->returnArg();
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'update_option' )->justReturn( true );
		Functions\when( 'get_current_user_id' )->justReturn( 1 );
		Functions\when( 'current_time' )->justReturn( '2026-12-01 12:00:00' );
	}

	protected function tearDown(): void {
		$_POST = $this->original_post;
		parent::tearDown();
	}

	public function test_valid_save_persists_bio_and_faqs(): void {
		$stored  = array();
		$deleted = array();

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
		Functions\when( 'update_post_meta' )->alias(
			static function ( int $post_id, string $meta_key, mixed $value ) use ( &$stored ): int {
				unset( $post_id );
				$stored[ $meta_key ] = $value;

				return 1;
			}
		);
		Functions\when( 'delete_post_meta' )->alias(
			static function ( int $post_id, string $meta_key ) use ( &$deleted ): bool {
				unset( $post_id );
				$deleted[] = $meta_key;

				return true;
			}
		);

		$_POST = array(
			'alborsa_platform_analysis_details_nonce' => 'valid',
			'alborsa_analysis_details'                => array(
				AnalysisMeta::ASSETS_NOTE => '',
				AnalysisMeta::AUTHOR_BIO  => ' محللة أسواق تتابع السوق السعودية ',
				AnalysisMeta::FAQS        => array(
					array(
						'question' => 'هل هذا التحليل توصية بالشراء؟',
						'answer'   => 'لا، هذا التحليل لأغراض تعليمية ومعلوماتية فقط.',
					),
				),
			),
		);

		$post = new \WP_Post(
			(object) array(
				'ID'        => 88,
				'post_type' => EditorialModule::ANALYSIS_POST_TYPE,
				'post_name' => 'tasi-weekly',
			)
		);

		( new AnalysisAdminMetaBox( new AnalysisMeta() ) )->save( 88, $post );

		self::assertSame( 'محللة أسواق تتابع السوق السعودية', $stored[ AnalysisMeta::AUTHOR_BIO ] );
		self::assertContains( AnalysisMeta::ASSETS_NOTE, $deleted );
		self::assertCount( 1, $stored[ AnalysisMeta::FAQS ] );
	}

	public function test_save_rejects_invalid_nonce(): void {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'wp_verify_nonce' )->justReturn( false );
		Functions\expect( 'update_post_meta' )->never();

		$_POST = array(
			'alborsa_platform_analysis_details_nonce' => 'bad',
			'alborsa_analysis_details'                => array(
				AnalysisMeta::AUTHOR_BIO => 'Should not save',
			),
		);

		$post = new \WP_Post(
			(object) array(
				'ID'        => 88,
				'post_type' => EditorialModule::ANALYSIS_POST_TYPE,
				'post_name' => 'tasi-weekly',
			)
		);

		( new AnalysisAdminMetaBox( new AnalysisMeta() ) )->save( 88, $post );
		self::assertTrue( true );
	}
}
