<?php
/**
 * Taiwan festival scheduler (Solar + Official Taiwan Lunar Calendar lookup 2025-2038).
 *
 * @package Seasonal_Taiwan_Effects
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Seasonal_Taiwan_Effects_Schedule' ) ) {

	class Seasonal_Taiwan_Effects_Schedule {

		/**
		 * Official Taiwan Lunar New Year Day (Lunar Jan 1) Gregorian dates (2025-2038).
		 *
		 * @var array<int, string>
		 */
		private static $lunar_new_year_dates = array(
			2025 => '2025-01-29',
			2026 => '2026-02-17',
			2027 => '2027-02-06',
			2028 => '2028-01-26',
			2029 => '2029-02-13',
			2030 => '2030-02-03',
			2031 => '2031-01-23',
			2032 => '2032-02-11',
			2033 => '2033-01-31',
			2034 => '2034-02-19',
			2035 => '2035-02-08',
			2036 => '2036-01-28',
			2037 => '2037-02-15',
			2038 => '2038-02-04',
		);

		/**
		 * Official Taiwan Mid-Autumn Festival (Lunar Aug 15) Gregorian dates (2025-2038).
		 *
		 * @var array<int, string>
		 */
		private static $mid_autumn_dates = array(
			2025 => '2025-10-06',
			2026 => '2026-09-25',
			2027 => '2027-09-15',
			2028 => '2028-10-03',
			2029 => '2029-09-22',
			2030 => '2030-09-12',
			2031 => '2031-10-01',
			2032 => '2032-09-19',
			2033 => '2033-09-08',
			2034 => '2034-09-27',
			2035 => '2035-09-16',
			2036 => '2036-10-04',
			2037 => '2037-09-24',
			2038 => '2038-09-13',
		);

		/**
		 * Get metadata for all four supported Taiwan festivals.
		 *
		 * @return array<string, array<string, string>>
		 */
		public function get_festivals_meta() {
			return array(
				'christmas'      => array(
					'id'          => 'christmas',
					'label'       => __( 'Christmas', 'seasonal-taiwan-effects' ),
					'effect_name' => __( 'Falling Snow', 'seasonal-taiwan-effects' ),
					'rule_note'   => __( 'Fixed annually: Dec 1 – Dec 26', 'seasonal-taiwan-effects' ),
				),
				'new_year'       => array(
					'id'          => 'new_year',
					'label'       => __( 'New Year', 'seasonal-taiwan-effects' ),
					'effect_name' => __( 'Festive Ribbons & Confetti', 'seasonal-taiwan-effects' ),
					'rule_note'   => __( 'Fixed annually: Dec 27 – Jan 4', 'seasonal-taiwan-effects' ),
				),
				'lunar_new_year' => array(
					'id'          => 'lunar_new_year',
					'label'       => __( 'Lunar New Year', 'seasonal-taiwan-effects' ),
					'effect_name' => __( 'Red Envelopes & Plum Blossoms', 'seasonal-taiwan-effects' ),
					'rule_note'   => __( 'Auto Taiwan Lunar Calendar: 6 days before Lunar Jan 1 through Lantern Festival', 'seasonal-taiwan-effects' ),
				),
				'mid_autumn'     => array(
					'id'          => 'mid_autumn',
					'label'       => __( 'Mid-Autumn Festival', 'seasonal-taiwan-effects' ),
					'effect_name' => __( 'Falling Osmanthus Blossoms', 'seasonal-taiwan-effects' ),
					'rule_note'   => __( 'Auto Taiwan Lunar Calendar: 7 days before through 2 days after Mid-Autumn Day', 'seasonal-taiwan-effects' ),
				),
			);
		}

		/**
		 * Get current date string (YYYY-MM-DD) in WordPress site timezone.
		 *
		 * @return string
		 */
		public function get_today_date() {
			return wp_date( 'Y-m-d' );
		}

		/**
		 * Shift a YYYY-MM-DD date string by $days days safely.
		 *
		 * @param string $date_ymd Base date in YYYY-MM-DD.
		 * @param int    $days     Offset in days.
		 * @return string
		 */
		private function shift_date( $date_ymd, $days ) {
			$dt = date_create_immutable( $date_ymd . ' 00:00:00', new DateTimeZone( 'UTC' ) );
			if ( ! $dt ) {
				return $date_ymd;
			}
			$modifier = ( $days >= 0 ? '+' : '' ) . (int) $days . ' days';
			return $dt->modify( $modifier )->format( 'Y-m-d' );
		}

		/**
		 * Resolve date range for a given festival and reference year (or custom MM-DD override).
		 *
		 * @param string $festival_id Festival key.
		 * @param int    $year        4-digit Gregorian year.
		 * @param array  $options     Plugin options.
		 * @return array{start_date:string,end_date:string}|null
		 */
		public function get_festival_range_for_year( $festival_id, $year, array $options = array() ) {
			$year         = (int) $year;
			$custom_start = isset( $options['festivals'][ $festival_id ]['start'] ) ? trim( (string) $options['festivals'][ $festival_id ]['start'] ) : '';
			$custom_end   = isset( $options['festivals'][ $festival_id ]['end'] ) ? trim( (string) $options['festivals'][ $festival_id ]['end'] ) : '';

			if ( $this->is_valid_mmdd( $custom_start ) && $this->is_valid_mmdd( $custom_end ) ) {
				return $this->resolve_mmdd_range( $custom_start, $custom_end, $year );
			}

			switch ( $festival_id ) {
				case 'christmas':
					return array(
						'start_date' => sprintf( '%04d-12-01', $year ),
						'end_date'   => sprintf( '%04d-12-26', $year ),
					);

				case 'new_year':
					return array(
						'start_date' => sprintf( '%04d-12-27', $year ),
						'end_date'   => sprintf( '%04d-01-04', $year + 1 ),
					);

				case 'lunar_new_year':
					$cny_dates = apply_filters( 'seasonal_taiwan_effects_lunar_new_year_dates', self::$lunar_new_year_dates );
					if ( ! isset( $cny_dates[ $year ] ) ) {
						return null;
					}
					return array(
						'start_date' => $this->shift_date( $cny_dates[ $year ], -6 ),
						'end_date'   => $this->shift_date( $cny_dates[ $year ], 14 ),
					);

				case 'mid_autumn':
					$ma_dates = apply_filters( 'seasonal_taiwan_effects_mid_autumn_dates', self::$mid_autumn_dates );
					if ( ! isset( $ma_dates[ $year ] ) ) {
						return null;
					}
					return array(
						'start_date' => $this->shift_date( $ma_dates[ $year ], -7 ),
						'end_date'   => $this->shift_date( $ma_dates[ $year ], 2 ),
					);

				default:
					return null;
			}
		}

		/**
		 * Validate MM-DD string.
		 *
		 * @param string $mmdd Month-day string.
		 * @return bool
		 */
		public function is_valid_mmdd( $mmdd ) {
			if ( ! preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', $mmdd ) ) {
				return false;
			}
			list( $m, $d ) = array_map( 'intval', explode( '-', $mmdd ) );
			return checkdate( $m, $d, 2028 );
		}

		/**
		 * Convert MM-DD start/end pair into concrete YYYY-MM-DD range (supports year-wrap like 12-27 to 01-04).
		 *
		 * @param string $start_mmdd Start MM-DD.
		 * @param string $end_mmdd   End MM-DD.
		 * @param int    $year       Base year.
		 * @return array{start_date:string,end_date:string}
		 */
		private function resolve_mmdd_range( $start_mmdd, $end_mmdd, $year ) {
			$end_year = ( $end_mmdd < $start_mmdd ) ? ( $year + 1 ) : $year;
			return array(
				'start_date' => sprintf( '%04d-%s', $year, $start_mmdd ),
				'end_date'   => sprintf( '%04d-%s', $end_year, $end_mmdd ),
			);
		}

		/**
		 * Determine which festival (if any) is active for a given YYYY-MM-DD date.
		 * Checks both previous and current year windows so year-wrapping ranges (e.g. 12/27-01/04) work accurately.
		 *
		 * @param array       $options  Plugin options.
		 * @param string|null $date_ymd Optional date override (YYYY-MM-DD).
		 * @return array{id:string,label:string,effect_name:string,start_date:string,end_date:string}|null
		 */
		public function get_active_festival( array $options, $date_ymd = null ) {
			$today = $date_ymd ? (string) $date_ymd : $this->get_today_date();
			$year  = (int) substr( $today, 0, 4 );
			$meta  = $this->get_festivals_meta();

			foreach ( $meta as $festival_id => $info ) {
				$enabled = isset( $options['festivals'][ $festival_id ]['enabled'] )
					? (bool) $options['festivals'][ $festival_id ]['enabled']
					: true;

				if ( ! $enabled ) {
					continue;
				}

				foreach ( array( $year - 1, $year ) as $check_year ) {
					$range = $this->get_festival_range_for_year( $festival_id, $check_year, $options );
					if ( empty( $range ) ) {
						continue;
					}

					if ( $today >= $range['start_date'] && $today <= $range['end_date'] ) {
						$result = array(
							'id'          => $festival_id,
							'label'       => $info['label'],
							'effect_name' => $info['effect_name'],
							'start_date'  => $range['start_date'],
							'end_date'    => $range['end_date'],
						);

						return apply_filters( 'seasonal_taiwan_effects_active_festival', $result, $today, $options );
					}
				}
			}

			return apply_filters( 'seasonal_taiwan_effects_active_festival', null, $today, $options );
		}

		/**
		 * Return full schedule overview for a given year (used in WP Admin status table).
		 *
		 * @param int   $year    4-digit year.
		 * @param array $options Plugin options.
		 * @return array<int, array<string, mixed>>
		 */
		public function get_year_schedule_summary( $year, array $options ) {
			$meta = $this->get_festivals_meta();
			$rows = array();

			foreach ( $meta as $festival_id => $info ) {
				$range   = $this->get_festival_range_for_year( $festival_id, $year, $options );
				$enabled = isset( $options['festivals'][ $festival_id ]['enabled'] )
					? (bool) $options['festivals'][ $festival_id ]['enabled']
					: true;

				$rows[] = array(
					'id'          => $festival_id,
					'label'       => $info['label'],
					'effect_name' => $info['effect_name'],
					'enabled'     => $enabled,
					'start_date'  => $range ? $range['start_date'] : '—',
					'end_date'    => $range ? $range['end_date'] : '—',
					'rule_note'   => $info['rule_note'],
				);
			}

			return $rows;
		}
	}
}
