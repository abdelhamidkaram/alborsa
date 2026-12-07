<?php
/**
 * Product module configuration tests.
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules;

use Alborsa\Platform\Foundation\FoundationModule;
use Alborsa\Platform\Modules\Assets\AssetsModule;
use Alborsa\Platform\Modules\Brokers\BrokersModule;
use Alborsa\Platform\Modules\Contact\ContactModule;
use Alborsa\Platform\Modules\Countries\CountriesModule;
use Alborsa\Platform\Modules\Editorial\EditorialModule;
use Alborsa\Platform\Modules\Education\EducationModule;
use Alborsa\Platform\Modules\FinancialTools\FinancialToolsModule;
use Alborsa\Platform\Modules\MarketData\MarketDataModule;
use Alborsa\Platform\Modules\Seo\SeoIntegrationModule;
use Alborsa\Platform\Tests\UnitTestCase;

final class ModuleConfigurationTest extends UnitTestCase {
	public function test_configuration_wires_product_modules_after_foundation(): void {
		$modules = require ALBORSA_PLATFORM_PATH . 'config/modules.php';

		self::assertCount( 10, $modules );
		self::assertInstanceOf( FoundationModule::class, $modules[0] );
		self::assertInstanceOf( EditorialModule::class, $modules[1] );
		self::assertInstanceOf( EducationModule::class, $modules[2] );
		self::assertInstanceOf( AssetsModule::class, $modules[3] );
		self::assertInstanceOf( MarketDataModule::class, $modules[4] );
		self::assertInstanceOf( BrokersModule::class, $modules[5] );
		self::assertInstanceOf( CountriesModule::class, $modules[6] );
		self::assertInstanceOf( ContactModule::class, $modules[7] );
		self::assertInstanceOf( FinancialToolsModule::class, $modules[8] );
		self::assertInstanceOf( SeoIntegrationModule::class, $modules[9] );
	}
}
