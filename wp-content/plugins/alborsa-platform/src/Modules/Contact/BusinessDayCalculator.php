<?php
/**
 * Calculates two-business-day response schedule (Sunday through Thursday).
 *
 * @package AlborsaPlatform
 */

declare(strict_types=1);

namespace Alborsa\Platform\Modules\Contact;

use DateTimeImmutable;
use DateTimeZone;

defined( 'ABSPATH' ) || exit;

final class BusinessDayCalculator {
	/**
	 * Arabic weekday labels indexed by PHP's `w` format (0 = Sunday .. 6 = Saturday).
	 *
	 * @var array<int, string>
	 */
	private const WEEKDAY_LABELS = array(
		0 => 'الأحد',
		1 => 'الإثنين',
		2 => 'الثلاثاء',
		3 => 'الأربعاء',
		4 => 'الخميس',
		5 => 'الجمعة',
		6 => 'السبت',
	);

	/**
	 * Build the 3-slot business-day response timeline shown on the Contact page.
	 *
	 * Working days are Sunday (0) through Thursday (4). Friday (5) and Saturday (6) are excluded.
	 *
	 * @param DateTimeImmutable|null $reference_time Site-local reference time; defaults to current_datetime().
	 * @return array{
	 *     today: array{label: string, day: string, weekday: string, date: string},
	 *     next: array{label: string, day: string, weekday: string, date: string},
	 *     reply: array{label: string, day: string, weekday: string, date: string},
	 *     reply_due_at_utc: string
	 * }
	 */
	public function schedule( ?DateTimeImmutable $reference_time = null ): array {
		$today = $reference_time ?? $this->site_now();

		$first_business_day  = $this->next_business_day( $today );
		$second_business_day = $this->next_business_day( $first_business_day );

		$is_calendar_tomorrow = $first_business_day->format( 'Y-m-d' ) === $today->modify( '+1 day' )->format( 'Y-m-d' );
		$next_label           = $is_calendar_tomorrow
			? __( 'غداً', 'alborsa-platform' )
			: __( 'يوم العمل ١', 'alborsa-platform' );

		$reply_end_local = $second_business_day->setTime( 23, 59, 59 );
		$reply_due_utc   = $reply_end_local->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );

		return array(
			'today'            => $this->slot( __( 'اليوم', 'alborsa-platform' ), $today ),
			'next'             => $this->slot( $next_label, $first_business_day ),
			'reply'            => $this->slot( __( 'موعد الرد', 'alborsa-platform' ), $second_business_day ),
			'reply_due_at_utc' => $reply_due_utc,
		);
	}

	private function next_business_day( DateTimeImmutable $from ): DateTimeImmutable {
		$cursor = $from->modify( '+1 day' );

		while ( $this->is_weekend( $cursor ) ) {
			$cursor = $cursor->modify( '+1 day' );
		}

		return $cursor;
	}

	private function is_weekend( DateTimeImmutable $date ): bool {
		$day_of_week = (int) $date->format( 'w' );

		return 5 === $day_of_week || 6 === $day_of_week;
	}

	/**
	 * @return array{label: string, day: string, weekday: string, date: string}
	 */
	private function slot( string $label, DateTimeImmutable $date ): array {
		$day_of_week = (int) $date->format( 'w' );

		return array(
			'label'   => $label,
			'day'     => $date->format( 'j' ),
			'weekday' => self::WEEKDAY_LABELS[ $day_of_week ],
			'date'    => $date->format( 'Y-m-d' ),
		);
	}

	private function site_now(): DateTimeImmutable {
		if ( function_exists( 'current_datetime' ) ) {
			return current_datetime();
		}

		return new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
	}
}
