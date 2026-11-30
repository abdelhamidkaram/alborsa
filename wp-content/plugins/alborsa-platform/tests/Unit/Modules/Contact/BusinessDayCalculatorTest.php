<?php
/**
 * Business day calculator tests (Sunday–Thursday workweek).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Tests\Unit\Modules\Contact;

use Alborsa\Platform\Modules\Contact\BusinessDayCalculator;
use Alborsa\Platform\Tests\UnitTestCase;
use DateTimeImmutable;
use DateTimeZone;

final class BusinessDayCalculatorTest extends UnitTestCase {
	public function test_sunday_schedule_matches_consecutive_business_days(): void {
		$calculator = new BusinessDayCalculator();
		$sunday     = new DateTimeImmutable( '2026-05-24 10:00:00', new DateTimeZone( 'Asia/Riyadh' ) );

		$schedule = $calculator->schedule( $sunday );

		self::assertSame( '24', $schedule['today']['day'] );
		self::assertSame( 'الأحد', $schedule['today']['weekday'] );
		self::assertSame( 'غداً', $schedule['next']['label'] );
		self::assertSame( '25', $schedule['next']['day'] );
		self::assertSame( 'الإثنين', $schedule['next']['weekday'] );
		self::assertSame( '26', $schedule['reply']['day'] );
		self::assertSame( 'الثلاثاء', $schedule['reply']['weekday'] );
		self::assertSame( '2026-05-26 20:59:59', $schedule['reply_due_at_utc'] );
	}

	public function test_wednesday_skips_friday_and_saturday_for_reply_date(): void {
		$calculator = new BusinessDayCalculator();
		$wednesday  = new DateTimeImmutable( '2026-05-27 11:00:00', new DateTimeZone( 'Asia/Riyadh' ) );

		$schedule = $calculator->schedule( $wednesday );

		self::assertSame( '27', $schedule['today']['day'] );
		self::assertSame( 'الأربعاء', $schedule['today']['weekday'] );
		self::assertSame( 'غداً', $schedule['next']['label'] );
		self::assertSame( '28', $schedule['next']['day'] );
		self::assertSame( 'الخميس', $schedule['next']['weekday'] );
		self::assertSame( '31', $schedule['reply']['day'] );
		self::assertSame( 'الأحد', $schedule['reply']['weekday'] );
	}

	public function test_thursday_skips_weekend_for_first_business_day(): void {
		$calculator = new BusinessDayCalculator();
		$thursday   = new DateTimeImmutable( '2026-05-28 14:00:00', new DateTimeZone( 'Asia/Riyadh' ) );

		$schedule = $calculator->schedule( $thursday );

		self::assertSame( 'يوم العمل ١', $schedule['next']['label'] );
		self::assertSame( '31', $schedule['next']['day'] );
		self::assertSame( 'الأحد', $schedule['next']['weekday'] );
		self::assertSame( '1', $schedule['reply']['day'] );
		self::assertSame( 'الإثنين', $schedule['reply']['weekday'] );
	}
}
