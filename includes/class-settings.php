<?php
/**
 * Admin Settings Page (Settings -> Seasonal 台灣 Effects).
 *
 * @package WPW_Seasonal_Taiwan_Effects
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPW_STE_Settings' ) ) {

	class WPW_STE_Settings {

		const PAGE_SLUG    = 'wpw-seasonal-taiwan-effects';
		const OPTION_GROUP = 'wpw_ste_settings_group';

		/**
		 * Schedule helper.
		 *
		 * @var WPW_STE_Schedule
		 */
		private $schedule;

		/**
		 * Constructor.
		 *
		 * @param WPW_STE_Schedule $schedule Scheduler instance.
		 */
		public function __construct( WPW_STE_Schedule $schedule ) {
			$this->schedule = $schedule;

			add_action( 'admin_menu', array( $this, 'register_menu' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'update_option_' . WPW_STE_OPTION_KEY, array( $this, 'purge_page_caches' ), 10, 0 );
			add_action( 'add_option_' . WPW_STE_OPTION_KEY, array( $this, 'purge_page_caches' ), 10, 0 );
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
			$saved    = get_option( WPW_STE_OPTION_KEY, array() );

			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			$merged = wp_parse_args( $saved, $defaults );

			if ( ! isset( $merged['festivals'] ) || ! is_array( $merged['festivals'] ) ) {
				$merged['festivals'] = $defaults['festivals'];
			} else {
				foreach ( $defaults['festivals'] as $id => $f_default ) {
					$f_saved                 = isset( $merged['festivals'][ $id ] ) && is_array( $merged['festivals'][ $id ] )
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
				__( 'WPW Seasonal 台灣 Effects', 'wpw-seasonal-taiwan-effects' ),
				__( 'Seasonal 台灣 Effects', 'wpw-seasonal-taiwan-effects' ),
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
				WPW_STE_OPTION_KEY,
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
				wp_die( esc_html__( '您沒有權限存取此設定頁面。', 'wpw-seasonal-taiwan-effects' ) );
			}

			$options  = $this->get_options();
			$today    = $this->schedule->get_today_date();
			$year     = (int) substr( $today, 0, 4 );
			$active   = ! empty( $options['enabled'] ) ? $this->schedule->get_active_festival( $options, $today ) : null;
			$meta     = $this->schedule->get_festivals_meta();
			$summary  = $this->schedule->get_year_schedule_summary( $year, $options );
			$opt_name = WPW_STE_OPTION_KEY;
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'WPW Seasonal 台灣 Effects', 'wpw-seasonal-taiwan-effects' ); ?></h1>
				<p><?php esc_html_e( '輕量化台灣節慶動畫外掛（HTML5 Canvas + Vanilla JS），非節慶期間完全不載入任何前端資源，不更動原有佈景 DOM 結構。', 'wpw-seasonal-taiwan-effects' ); ?></p>

				<div class="notice notice-info inline" style="margin: 16px 0; padding: 12px 16px;">
					<p style="margin: 0;">
						<strong><?php esc_html_e( '目前站台日期：', 'wpw-seasonal-taiwan-effects' ); ?></strong>
						<code><?php echo esc_html( $today ); ?></code>
						&nbsp;|&nbsp;
						<strong><?php esc_html_e( '自動排程狀態：', 'wpw-seasonal-taiwan-effects' ); ?></strong>
						<?php if ( ! empty( $options['preview_effect'] ) && isset( $meta[ $options['preview_effect'] ] ) ) : ?>
							<span style="color:#b45309;font-weight:600;">
								<?php
								printf(
									/* translators: 1: festival label, 2: effect name */
									esc_html__( '預覽模式啟用中 — %1$s（%2$s）', 'wpw-seasonal-taiwan-effects' ),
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
									esc_html__( '節慶生效中 — %1$s（%2$s，%3$s ～ %4$s）', 'wpw-seasonal-taiwan-effects' ),
									esc_html( $active['label'] ),
									esc_html( $active['effect_name'] ),
									esc_html( $active['start_date'] ),
									esc_html( $active['end_date'] )
								);
								?>
							</span>
						<?php else : ?>
							<span><?php esc_html_e( '非節慶期間（前台 0 KB，不載入任何動畫腳本）', 'wpw-seasonal-taiwan-effects' ); ?></span>
						<?php endif; ?>
					</p>
				</div>

				<form method="post" action="options.php">
					<?php settings_fields( self::OPTION_GROUP ); ?>

					<h2 class="title"><?php esc_html_e( '基本開關與效能控制', 'wpw-seasonal-taiwan-effects' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( '啟用自動節慶排程', 'wpw-seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[enabled]" value="1" <?php checked( 1, (int) $options['enabled'] ); ?> />
									<?php esc_html_e( '於設定的台灣節慶日期區間自動啟用前台特效', 'wpw-seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpw_ste_desktop_count"><?php esc_html_e( '桌面粒子數量', 'wpw-seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="wpw_ste_desktop_count" type="number" min="10" max="160" name="<?php echo esc_attr( $opt_name ); ?>[desktop_count]" value="<?php echo esc_attr( (string) $options['desktop_count'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( '建議 40–80，預設 60。', 'wpw-seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpw_ste_mobile_count"><?php esc_html_e( '手機粒子數量（< 768px）', 'wpw-seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="wpw_ste_mobile_count" type="number" min="5" max="80" name="<?php echo esc_attr( $opt_name ); ?>[mobile_count]" value="<?php echo esc_attr( (string) $options['mobile_count'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( '行動裝置自動降低粒子數以維持流暢與省電，預設 24。', 'wpw-seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpw_ste_speed_scale"><?php esc_html_e( '動畫速度倍率', 'wpw-seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="wpw_ste_speed_scale" type="number" step="0.1" min="0.3" max="2.0" name="<?php echo esc_attr( $opt_name ); ?>[speed_scale]" value="<?php echo esc_attr( (string) $options['speed_scale'] ); ?>" class="small-text" />
								<p class="description"><?php esc_html_e( '預設 1.0（已針對 60Hz / 120Hz / 144Hz 螢幕做等速補償；0.7 更慢，1.3 稍快）。', 'wpw-seasonal-taiwan-effects' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( '滑鼠微風跟隨', 'wpw-seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[follow_mouse]" value="1" <?php checked( 1, (int) $options['follow_mouse'] ); ?> />
									<?php esc_html_e( '粒子隨滑鼠左右移動輕微飄移', 'wpw-seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'WooCommerce 保護', 'wpw-seasonal-taiwan-effects' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[exclude_woocommerce]" value="1" <?php checked( 1, (int) $options['exclude_woocommerce'] ); ?> />
									<?php esc_html_e( '自動排除 WooCommerce 購物車與結帳頁（完全不載入腳本）', 'wpw-seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpw_ste_z_index"><?php esc_html_e( 'Canvas z-index', 'wpw-seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<input id="wpw_ste_z_index" type="number" min="1" max="2147483647" name="<?php echo esc_attr( $opt_name ); ?>[z_index]" value="<?php echo esc_attr( (string) $options['z_index'] ); ?>" class="small-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpw_ste_preview_effect"><?php esc_html_e( '即時預覽模式（測試用）', 'wpw-seasonal-taiwan-effects' ); ?></label></th>
							<td>
								<select id="wpw_ste_preview_effect" name="<?php echo esc_attr( $opt_name ); ?>[preview_effect]">
									<option value=""><?php esc_html_e( '關閉（依自動排程運作）', 'wpw-seasonal-taiwan-effects' ); ?></option>
									<?php foreach ( $meta as $id => $info ) : ?>
										<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $id, (string) $options['preview_effect'] ); ?>>
											<?php echo esc_html( $info['label'] . ' — ' . $info['effect_name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<br />
								<label style="display:inline-block;margin-top:6px;">
									<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[preview_admin_only]" value="1" <?php checked( 1, (int) $options['preview_admin_only'] ); ?> />
									<?php esc_html_e( '僅限登入之管理員可見預覽特效（不影響一般訪客）', 'wpw-seasonal-taiwan-effects' ); ?>
								</label>
							</td>
						</tr>
					</table>

					<h2 class="title">
						<?php
						printf(
							/* translators: %d: current year */
							esc_html__( '%d 年台灣節慶自動排程設定', 'wpw-seasonal-taiwan-effects' ),
							(int) $year
						);
						?>
					</h2>
					<p class="description"><?php esc_html_e( '開始／結束日期留空即套用內建台灣國／農曆自動計算；若需自訂固定日期，請填入 MM-DD（例如 12-01、12-26）。', 'wpw-seasonal-taiwan-effects' ); ?></p>

					<table class="widefat striped" style="max-width: 960px; margin-top: 10px;">
						<thead>
							<tr>
								<th style="width:70px;"><?php esc_html_e( '啟用', 'wpw-seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( '節慶', 'wpw-seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( '動畫特效', 'wpw-seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( '今年自動排程區間', 'wpw-seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( '自訂開始 (MM-DD)', 'wpw-seasonal-taiwan-effects' ); ?></th>
								<th><?php esc_html_e( '自訂結束 (MM-DD)', 'wpw-seasonal-taiwan-effects' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $summary as $row ) : ?>
								<?php
								$fid      = $row['id'];
								$f_saved  = isset( $options['festivals'][ $fid ] ) ? $options['festivals'][ $fid ] : array();
								$f_start  = isset( $f_saved['start'] ) ? (string) $f_saved['start'] : '';
								$f_end    = isset( $f_saved['end'] ) ? (string) $f_saved['end'] : '';
								?>
								<tr>
									<td>
										<input type="checkbox" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][enabled]" value="1" <?php checked( true, (bool) $row['enabled'] ); ?> />
									</td>
									<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
									<td><?php echo esc_html( $row['effect_name'] ); ?></td>
									<td>
										<code><?php echo esc_html( $row['start_date'] . ' ～ ' . $row['end_date'] ); ?></code>
										<br />
										<small style="color:#64748b;"><?php echo esc_html( $row['rule_note'] ); ?></small>
									</td>
									<td>
										<input type="text" placeholder="自動" pattern="(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][start]" value="<?php echo esc_attr( $f_start ); ?>" class="small-text" />
									</td>
									<td>
										<input type="text" placeholder="自動" pattern="(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])" name="<?php echo esc_attr( $opt_name ); ?>[festivals][<?php echo esc_attr( $fid ); ?>][end]" value="<?php echo esc_attr( $f_end ); ?>" class="small-text" />
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<?php submit_button( __( '儲存設定', 'wpw-seasonal-taiwan-effects' ) ); ?>
				</form>
			</div>
			<?php
		}
	}
}
