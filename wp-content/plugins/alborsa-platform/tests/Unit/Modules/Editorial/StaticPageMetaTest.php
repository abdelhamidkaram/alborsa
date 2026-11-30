<?php
/**
 * Static page metadata tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Editorial;

use Alborsa\Platform\Modules\Editorial\StaticPageMeta;
use Alborsa\Platform\Tests\UnitTestCase;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;

final class StaticPageMetaTest extends UnitTestCase {
	public function test_registers_boolean_and_section_page_fields_for_authorized_editors(): void {
		$registrations = array();
		Functions\when( 'register_post_meta' )->alias(
			static function ( string $post_type, string $meta_key, array $arguments ) use ( &$registrations ): bool {
				$registrations[ $meta_key ] = array(
					'post_type' => $post_type,
					'arguments' => $arguments,
				);

				return true;
			}
		);

		$meta = new StaticPageMeta();
		$meta->register();

		self::assertArrayHasKey( StaticPageMeta::ENABLED, $registrations );
		self::assertSame( 'page', $registrations[ StaticPageMeta::ENABLED ]['post_type'] );
		self::assertSame( 'boolean', $registrations[ StaticPageMeta::ENABLED ]['arguments']['type'] );
		self::assertTrue( $registrations[ StaticPageMeta::ENABLED ]['arguments']['single'] );
		self::assertTrue( $registrations[ StaticPageMeta::ENABLED ]['arguments']['show_in_rest'] );
		self::assertFalse( $registrations[ StaticPageMeta::ENABLED ]['arguments']['default'] );

		self::assertArrayHasKey( StaticPageMeta::SECTION, $registrations );
		self::assertSame( 'page', $registrations[ StaticPageMeta::SECTION ]['post_type'] );
		self::assertSame( 'string', $registrations[ StaticPageMeta::SECTION ]['arguments']['type'] );
		self::assertTrue( $registrations[ StaticPageMeta::SECTION ]['arguments']['single'] );
		self::assertSame( StaticPageMeta::DEFAULT_SECTION, $registrations[ StaticPageMeta::SECTION ]['arguments']['default'] );
		self::assertSame(
			array(
				StaticPageMeta::SECTION_ABOUT,
				StaticPageMeta::SECTION_POLICIES,
				StaticPageMeta::SECTION_DISCLOSURES,
			),
			$registrations[ StaticPageMeta::SECTION ]['arguments']['show_in_rest']['schema']['enum']
		);
	}

	#[DataProvider( 'boolean_cases' )]
	public function test_boolean_sanitizer_accepts_only_explicit_enabled_values( mixed $raw_value, bool $expected ): void {
		self::assertSame( $expected, ( new StaticPageMeta() )->sanitize_boolean( $raw_value ) );
	}

	/** @return iterable<string, array{mixed, bool}> */
	public static function boolean_cases(): iterable {
		yield 'boolean true' => array( true, true );
		yield 'integer one' => array( 1, true );
		yield 'string one' => array( '1', true );
		yield 'checkbox on' => array( 'on', true );
		yield 'boolean false' => array( false, false );
		yield 'unsupported yes' => array( 'yes', false );
		yield 'non-scalar array' => array( array( '1' ), false );
	}

	#[DataProvider( 'section_cases' )]
	public function test_section_sanitizer_restricts_values_to_approved_sections( mixed $raw_value, string $expected ): void {
		self::assertSame( $expected, ( new StaticPageMeta() )->sanitize_section( $raw_value ) );
	}

	/** @return iterable<string, array{mixed, string}> */
	public static function section_cases(): iterable {
		yield 'about' => array( 'about', StaticPageMeta::SECTION_ABOUT );
		yield 'policies' => array( 'policies', StaticPageMeta::SECTION_POLICIES );
		yield 'disclosures uppercase trimmed' => array( '  DISCLOSURES  ', StaticPageMeta::SECTION_DISCLOSURES );
		yield 'empty string defaults to about' => array( '', StaticPageMeta::DEFAULT_SECTION );
		yield 'unknown section defaults to about' => array( 'footer', StaticPageMeta::DEFAULT_SECTION );
		yield 'non-string defaults to about' => array( array( 'policies' ), StaticPageMeta::DEFAULT_SECTION );
	}

	public function test_edit_authorization_uses_the_page_capability(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'edit_post', 42 )->andReturn( true );

		self::assertTrue( ( new StaticPageMeta() )->can_edit( false, StaticPageMeta::ENABLED, 42 ) );
	}
}
