<?php

/**
 * Built-in PSR-4 fallback autoloader tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Foundation;

use Alborsa\Platform\Foundation\Autoloader;
use Alborsa\Platform\Tests\UnitTestCase;

final class AutoloaderTest extends UnitTestCase
{
	public function test_resolves_plugin_classes_within_src_directory(): void
	{
		$autoloader = new Autoloader(ALBORSA_PLATFORM_PATH . 'src/');

		self::assertSame(
			rtrim(ALBORSA_PLATFORM_PATH . 'src', '/\\') . DIRECTORY_SEPARATOR . 'Plugin.php',
			$autoloader->resolve_file('Alborsa\\Platform\\Plugin')
		);
		self::assertSame(
			rtrim(ALBORSA_PLATFORM_PATH . 'src', '/\\') . DIRECTORY_SEPARATOR . 'Modules' . DIRECTORY_SEPARATOR . 'Editorial' . DIRECTORY_SEPARATOR . 'StaticPageMeta.php',
			$autoloader->resolve_file('\\Alborsa\\Platform\\Modules\\Editorial\\StaticPageMeta')
		);
	}

	public function test_ignores_unrelated_empty_or_traversal_class_names(): void
	{
		$autoloader = new Autoloader(ALBORSA_PLATFORM_PATH . 'src');

		self::assertNull($autoloader->resolve_file('WP_Query'));
		self::assertNull($autoloader->resolve_file('Alborsa\\Other\\Plugin'));
		self::assertNull($autoloader->resolve_file('Alborsa\\Platform\\'));
		self::assertNull($autoloader->resolve_file('Alborsa\\Platform\\..\\config\\modules'));
	}

	public function test_load_returns_true_for_readable_class_file_and_false_for_missing_class(): void
	{
		$autoloader = new Autoloader(ALBORSA_PLATFORM_PATH . 'src');

		self::assertTrue($autoloader->load('Alborsa\\Platform\\Plugin'));
		self::assertFalse($autoloader->load('Alborsa\\Platform\\Foundation\\NonExistentFixtureClass'));
		self::assertFalse($autoloader->load('Other\\Vendor\\ClassName'));
	}
}
