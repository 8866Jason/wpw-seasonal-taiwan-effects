<?php
/**
 * Admin Settings Page (Settings -> Seasonal Taiwan Effects).
 *
 * @package Seasonal_Taiwan_Effects
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Seasonal_Taiwan_Effects_Settings' ) ) {

	class Seasonal_Taiwan_Effects_Settings {

		const PAGE_SLUG    = 'seasonal-taiwan-effects';
		const OPTION_GROUP = 'seasonal_taiwan_effects_settings_group';

		/**
		 * Schedule helper.
		 *
		 * @var Seasonal_Taiwan_Effects_Schedule
		 */
		private $schedule;

		/**
		 * Constructor.
		 *
		 * @param Seasonal_Taiwan_Effects_Schedule $schedule Scheduler instance.
		 */
		public function __construct( Seasonal_Taiwan_Effects_Schedule $schedule ) {
			$this->schedule = $schedule;

			add_action( 'admin_menu', array( $this, 'register_menu' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'update_option_' . SEASONAL_TAIWAN_EFFECTS_OPTION_KEY, array( $this, 'purge_page_caches' ), 10, 0 );
			add_action( 'add_option_' . SEASONAL_TAIWAN_EFFECTS_OPTION_KEY, array( $this, 'purge_page_caches' ), 10, 0 );
		}

		/**
		 * Default plugin options.
		 *
		 * @return array<string, mixed>
		 */
		public function get_defaults() {
			return array(
				'enabled'             => 1,
				'desktop_count'       => 60,
				'mobile_count'        => 24,
				'speed_scale'         => 1.0,
				'follow_mouse'        => 1,
				'exclude_woocommerce' => 1,
				'z_index'             => 9999,
				'preview_effect'      => '',
				'preview_admin_only'  => 1,
				'festivals'           => array(
					'christmas'      => array( 'enabled' => 1, 'start' => '', 'end' => '' ),
					'new_year'       => array( 'enabled' => 1, 'start' => '', 'end' => '' ),
					'lunar_new_year' => array( 'enabled' => 1, 'start' => '', 'end' => '' ),
					'mid_autumn'     => array( 'enabled' => 1, 'start' => '', 'end' => '' ),
				),
			);
		}

		/**
		 * Retrieve merged plugin options.
		 *
		 * @return array<string, mixed>
		 */
		public function get_options() {
			$defaults = $this->get_defaults();
			$saved    = get_option( SEASONAL_TAIWAN_EFFECTS_OPTION_KEY, array() );

			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			$merged = wp_parse_args( $saved, $defaults );

			if ( ! isset( $merged['festivals'] ) || ! is_array( $merged['festivals'] ) ) {
				$merged['festivals'] = $defaults['festivals'];
			} else {
				foreach ( $defaults['festivals'] as $id => $f_default ) {
					$f_saved                    = isset( $merged['festivals'][ $id ] ) && is_array( $merged['festivals'][ $id ] )
						? $merged['festivals'][ $id ]
						: array();
					$merged['festivals'][ $id ] = wp_parse_args( $f_saved, $f_default );
				}
			}

			return $merged;
		}

		/**
		 * Add settings page under Settings menu.
		 */
		public function register_menu() {
			add_options_page(
				__( 'Seasonal Taiwan Effects', 'seasonal-taiwan-effects' ),
				__( 'Seasonal Taiwan Effects', 'seasonal-taiwan-effects' ),
				'manage_options',
				self::PAGE_SLUG,
				array( $this, 'render_page' )
			);
		}

		/**
		 * Register Settings API option.
		 */
		public function register_settings() {
			register_setting(
				self::OPTION_GROUP,
				SEASONAL_TAIWAN_EFFECTS_OPTION_KEY,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'sanitize_options' ),
					'default'           => $this->get_defaults(),
				)
			);
		}

		/**
		 * Sanitize submitted settings securely.
		 *
		 * @param mixed $input Raw option payload.
		 * @return array<string, mixed>
		 */
		public function sanitize_options( $input ) {
			$defaults = $this->get_defaults();
			$input    = is_array( $input ) ? $input : array();
			$output   = array();

			$output['enabled']             = ! empty( $input['enabled'] ) ? 1 : 0;
			$output['follow_mouse']        = ! empty( $input['follow_mouse'] ) ? 1 : 0;
			$output['exclude_woocommerce'] = ! empty( $input['exclude_woocommerce'] ) ? 1 : 0;
			$output['preview_admin_only']  = ! empty( $input['preview_admin_only'] ) ? 1 : 0;

			$desktop_count           = isset( $input['desktop_count'] ) ? (int) $input['desktop_count'] : $defaults['desktop_count'];
			$output['desktop_count'] = max( 10, min( 160, $desktop_count ) );

			$mobile_count           = isset( $input['mobile_count'] ) ? (int) $input['mobile_count'] : $defaults['mobile_count'];
			$output['mobile_count'] = max( 5, min( 80, $mobile_count ) );

			$speed_scale           = isset( $input['speed_scale'] ) ? (float) $input['speed_scale'] : $defaults['speed_scale'];
			$output['speed_scale'] = round( max( 0.3, min( 2.0, $speed_scale ) ), 2 );

			$z_index           = isset( $input['z_index'] ) ? (int) $input['z_index'] : $defaults['z_index'];
			$output['z_index'] = max( 1, min( 2147483647, $z_index ) );

			$valid_effects            = array_keys( $this->schedule->get_festivals_meta() );
			$preview_effect           = isset( $input['preview_effect'] ) ? sanitize_key( (string) $input['preview_effect'] ) : '';
			$output['preview_effect'] = in_array( $preview_effect, $valid_effects, true ) ? $preview_effect : '';

			$output['festivals'] = array();
			foreach ( $valid_effects as $festival_id ) {
				$raw_festival = isset( $input['festivals'][ $festival_id ] ) && is_array( $input['festivals'][ $festival_id ] )
					? $input['festivals'][ $festival_id ]
					: array();

				$start = isset( $raw_festival['start'] ) ? sanitize_text_field( trim( (string) $raw_festival['start'] ) ) : '';
				$end   = isset( $raw_festival['end'] ) ? sanitize_text_field( trim( (string) $raw_festival['end'] ) ) : '';

				if ( ! $this->schedule->is_valid_mmdd( $start ) || ! $this->schedule->is_valid_mmdd( $end ) ) {
					$start = '';
					$end   = '';
				}

				$output['festivals'][ $festival_id ] = array(
					'enabled' => ! empty( $raw_festival['enabled'] ) ? 1 : 0,
					'start'   => $start,
					'end'     => $end,
				);
			}

			return $output;
		}

		/**
		 * Purge common WordPress page caches after settings update.
		 */
		public function purge_page_caches() {
			if ( has_action( 'litespeed_purge_all' ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official LiteSpeed Cache purge hook.
				do_action( 'litespeed_purge_all' );
			}
			if ( function_exists( 'rocket_clean_domain' ) ) {
				rocket_clean_domain();
			}
			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				wp_cache_clear_cache();
			}
		}

		/**
		 * Render Settings Page HTML.
		 */
		public function render_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to access this settings page.', 'seasonal-taiwan-effects' ) );
			}

			$options  = $this->get_options();
			$today    = $this->schedule->get_today_date();
			$year     = (int) substr( $today, 0, 4 );
			$active   = ! empty( $options['enabled'] ) ? $this->schedule->get_active_festival( $options, $today ) : null;
			$meta     = $this->schedule->get_festivals_meta();
			$summary  = $this->schedule->get_year_schedule_summary( $year, $options );
			$opt_name = SEASONAL_TAIWAN_EFFECTS_OPTION_KEY;
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'Seasonal Taiwan Effects', 'seasonal-taiwan-effects' ); ?></h1>
				<p><?php esc_html_e( 'Lightweight Taiwan seasonal Canvas animation plugin (HTML5 Canvas + Vanilla JS). Loads zero frontend assets outside scheduled festival dates and never modifies your existing theme DOM.', 'seasonal-taiwan-effects' ); ?></p>

				<div class="notice notice-info inline" style="margin: 16px 0; padding: 12px 16px;">
					<p style="margin: 0;">
						<strong><?php esc_html_e( 'Site Date:', 'seasonal-taiwan-effects' ); ?></strong>
						<code><?php echo esc_html( $today ); ?></code>
						&nbsp;|&nbsp;
						<strong><?php esc_html_e( 'Schedule Status:', 'seasonal-taiwan-effects' ); ?></strong>
						<?php if ( ! empty( $options['preview_effect'] ) && isset( $meta[ $options['preview_effect'] ] ) ) : ?>
							<span style="color:#b45309;font-weight:600;">
								<?php
								printf(
									/* translators: 1: festival label, 2: effect name */
									esc_html__( 'Preview Mode Active — %1$s (%2$s)', 'seasonal-taiwan-effects' ),
									esc_html( $meta[ $options['preview_effect'] ]['label'] ),
									esc_html( $meta[ $options['preview_effect'] ]['effect_name'] )
								);
								?>
							</span>
						<?php elseif ( $active ) : ?>
							<span style="color:#047857;font-weight:600;">
								<?php
								printf(
									/* translators: 1: festival label, 2: effect name, 3: start date, 4: end date */
									esc_html__( 'Active Festival — %1$s (%2$s, %3$s to %4$s)', 'seasonal-taiwan-effects' ),
									esc_html( $active['label'] ),
									esc_html( $active['effect_name'] ),
									esc_html( $active['start_date'] ),
									esc_html( $active['end_date'] )
								);
								?>
							</span>
						<?php else : ?>
							<span><?php esc_html_e( 'Outside festival dates (0 KB frontend footprint, no scripts loaded)', 'seasonal-taiwan-effects' ); ?></span>
						<?php endif; ?>
					</p>
				</div>

				<form method="post" action="options.php">
					<?php settings_fields( self::OPTION_GROUP ); ?>

					<h2 class="title"><?php esc_html_e( 'General & Performance Controls', 'seasonal-taiwan-effects' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Auto-Scheduling', 'seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[enabled]" value="1" <?php checked( 1, (int) $options['enabled'] ); ?> />
									<?php esc_html_e( 'Automatically enable seasonal animations during scheduled Taiwan festival dates', 'seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ste_desktop_count"><?php esc_html_e( 'Desktop Particle Count', 'seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="ste_desktop_count" type="number" min="10" max="160" name="<?php echo esc_attr( $opt_name ); ?>[desktop_count]" value="<?php echo esc_attr( (string) $options['desktop_count'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( 'Recommended 40–80. Default: 60.', 'seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ste_mobile_count"><?php esc_html_e( 'Mobile Particle Count (< 768px)', 'seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="ste_mobile_count" type="number" min="5" max="80" name="<?php echo esc_attr( $opt_name ); ?>[mobile_count]" value="<?php echo esc_attr( (string) $options['mobile_count'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( 'Automatically reduces particles on mobile devices for smooth rendering and battery life. Default: 24.', 'seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ste_speed_scale"><?php esc_html_e( 'Animation Speed Multiplier', 'seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="ste_speed_scale" type="number" step="0.1" min="0.3" max="2.0" name="<?php echo esc_attr( $opt_name ); ?>[speed_scale]" value="<?php echo esc_attr( (string) $options['speed_scale'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( 'Default: 1.0 (delta-time normalized across 60Hz / 120Hz / 144Hz displays; 0.7 slower, 1.3 faster).', 'seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mouse Breeze Interaction', 'seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[follow_mouse]" value="1" <?php checked( 1, (int) $options['follow_mouse'] ); ?> />
									<?php esc_html_e( 'Gently drift particles according to horizontal mouse movement', 'seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'WooCommerce Protection', 'seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[exclude_woocommerce]" value="1" <?php checked( 1, (int) $options['exclude_woocommerce'] ); ?> />
									<?php esc_html_e( 'Automatically exclude WooCommerce Cart and Checkout pages (zero scripts loaded)', 'seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ste_z_index"><?php esc_html_e( 'Canvas z-index', 'seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="ste_z_index" type="number" min="1" max="2147483647" name="<?php echo esc_attr( $opt_name ); ?>[z_index]" value="<?php echo esc_attr( (string) $options['z_index'] ); ?>" class="small-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="ste_preview_effect"><?php esc_html_e( 'Live Preview Mode (Testing)', 'seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<select id="ste_preview_effect" name="<?php echo esc_attr( $opt_name ); ?>[preview_effect]">
									<option value=""><?php esc_html_e( 'Off (follow automatic schedule)', 'seasonal-taiwan-effects' ); ?></option>
									<?php foreach ( $meta as $id => $info ) : ?>
										<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $id, (string) $options['preview_effect'] ); ?>>
											<?php echo esc_html( $info['label'] . ' — ' . $info['effect_name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<br />
								<label style="display:inline-block;margin-top:6px;">
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[preview_admin_only]" value="1" <?php checked( 1, (int) $options['preview_admin_only'] ); ?> />
									<?php esc_html_e( 'Restrict preview mode to logged-in administrators only', 'seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<h2 class="title">
						<?php
						printf(
							/* translators: %d: 4-digit current year */
							esc_html__( '%d Taiwan Festival Auto-Schedule', 'seasonal-taiwan-effects' ),
							(int) $year
						);
						?>
					</h2>
					<p class="description"><?php esc_html_e( 'Leave custom dates blank to use the built-in Taiwan solar/lunar calendar calculation. To override with fixed dates, enter MM-DD (e.g. 12-01 and 12-26).', 'seasonal-taiwan-effects' ); ?></p>

					<table class="widefat striped" style="max-width: 960px; margin-top: 10px;">
						<thead>
							<tr>
								<th style="width:70px;"><?php esc_html_e( 'Enable', 'seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( 'Festival', 'seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( 'Animation Effect', 'seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( 'Scheduled Range This Year', 'seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( 'Custom Start (MM-DD)', 'seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( 'Custom End (MM-DD)', 'seasonal-taiwan-effects' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $summary as $row ) : ?>
								<?php
								$fid     = $row['id'];
								$f_saved = isset( $options['festivals'][ $fid ] ) ? $options['festivals'][ $fid ] : array();
								$f_start = isset( $f_saved['start'] ) ? (string) $f_saved['start'] : '';
								$f_end   = isset( $f_saved['end'] ) ? (string) $f_saved['end'] : '';
								?>
								<tr>
									<td>
										<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][enabled]" value="1" <?php checked( true, (bool) $row['enabled'] ); ?> />
									</td>
									<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
									<td><?php echo esc_html( $row['effect_name'] ); ?></td>
									<td>
										<code><?php echo esc_html( $row['start_date'] . ' – ' . $row['end_date'] ); ?></code>
										<br />
										<small style="color:#64748b;"><?php echo esc_html( $row['rule_note'] ); ?></small>
									</td>
									<td>
										<input type="text" placeholder="<?php esc_attr_e( 'Auto', 'seasonal-taiwan-effects' ); ?>" pattern="(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][start]" value="<?php echo esc_attr( $f_start ); ?>" class="small-text" />
									</td>
									<td>
										<input type="text" placeholder="<?php esc_attr_e( 'Auto', 'seasonal-taiwan-effects' ); ?>" pattern="(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][end]" value="<?php echo esc_attr( $f_end ); ?>" class="small-text" />
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<?php submit_button( __( 'Save Settings', 'seasonal-taiwan-effects' ) ); ?>
				</form>
			</div>
			<?php
		}
	}
}
