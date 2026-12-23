<?php
/**
 * Plugin Name: Seasonal Taiwan Effects
 * Plugin URI: https://github.com/8866Jason/wpw-seasonal-taiwan-effects
 * Description: Lightweight Taiwan seasonal Canvas effects (snow, Lunar New Year, New Year ribbons, Mid-Autumn osmanthus) with auto-scheduling.
 * Version: 1.0.0
 * Author: WPW Design
 * Author URI: https://wpw.design/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: seasonal-taiwan-effects
 * Domain Path: /languages
 * Requires at least: 5.3
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'SEASONAL_TAIWAN_EFFECTS_VERSION', '1.0.0' );
define( 'SEASONAL_TAIWAN_EFFECTS_FILE', __FILE__ );
define( 'SEASONAL_TAIWAN_EFFECTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'SEASONAL_TAIWAN_EFFECTS_URL', plugin_dir_url( __FILE__ ) );
define( 'SEASONAL_TAIWAN_EFFECTS_OPTION_KEY', 'seasonal_taiwan_effects_options' );

require_once SEASONAL_TAIWAN_EFFECTS_DIR . 'includes/class-schedule.php';
require_once SEASONAL_TAIWAN_EFFECTS_DIR . 'includes/class-settings.php';

if ( ! class_exists( 'Seasonal_Taiwan_Effects' ) ) {

	final class Seasonal_Taiwan_Effects {

		const SCRIPT_HANDLE = 'seasonal-taiwan-effects';

		/**
		 * Singleton instance.
		 *
		 * @var Seasonal_Taiwan_Effects|null
		 */
		private static $instance = null;

		/**
		 * Schedule helper instance.
		 *
		 * @var Seasonal_Taiwan_Effects_Schedule
		 */
		public $schedule;

		/**
		 * Settings controller instance.
		 *
		 * @var Seasonal_Taiwan_Effects_Settings
		 */
		public $settings;

		/**
		 * Get singleton instance.
		 *
		 * @return Seasonal_Taiwan_Effects
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Bootstrap plugin components and hooks.
		 */
		private function __construct() {
			$this->schedule = new Seasonal_Taiwan_Effects_Schedule();
			$this->settings = new Seasonal_Taiwan_Effects_Settings( $this->schedule );

			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 99 );
			add_filter(
				'plugin_action_links_' . plugin_basename( SEASONAL_TAIWAN_EFFECTS_FILE ),
				array( $this, 'add_plugin_action_links' )
			);
		}

		/**
		 * Add quick Settings link in WordPress Plugins table.
		 *
		 * @param array $links Existing plugin action links.
		 * @return array
		 */
		public function add_plugin_action_links( $links ) {
			$url  = admin_url( 'options-general.php?page=' . Seasonal_Taiwan_Effects_Settings::PAGE_SLUG );
			$link = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				esc_html__( 'Settings', 'seasonal-taiwan-effects' )
			);
			array_unshift( $links, $link );
			return $links;
		}

		/**
		 * Check if current request is WooCommerce cart or checkout page.
		 *
		 * @return bool
		 */
		private function is_excluded_woocommerce_page() {
			if ( function_exists( 'is_cart' ) && is_cart() ) {
				return true;
			}
			if ( function_exists( 'is_checkout' ) && is_checkout() ) {
				return true;
			}
			return false;
		}

		/**
		 * Conditionally enqueue Canvas animation asset ONLY when an effect is active.
		 * Outside festival periods, zero JS/CSS assets are loaded.
		 */
		public function enqueue_frontend_assets() {
			if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() ) {
				return;
			}

			if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
				return;
			}

			if ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) {
				return;
			}

			$options = $this->settings->get_options();

			if ( ! empty( $options['exclude_woocommerce'] ) && $this->is_excluded_woocommerce_page() ) {
				return;
			}

			$active = $this->resolve_active_effect( $options );
			if ( empty( $active ) || empty( $active['effect'] ) ) {
				return;
			}

			$config = apply_filters(
				'seasonal_taiwan_effects_frontend_config',
				array(
					'autoStart'    => true,
					'effect'       => $active['effect'],
					'startDate'    => $active['start_date'],
					'endDate'      => $active['end_date'],
					'forceActive'  => ! empty( $active['is_preview'] ),
					'desktopCount' => (int) $options['desktop_count'],
					'mobileCount'  => (int) $options['mobile_count'],
					'speedScale'   => (float) $options['speed_scale'],
					'followMouse'  => ! empty( $options['follow_mouse'] ),
					'zIndex'       => (int) $options['z_index'],
				),
				$active,
				$options
			);

			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				SEASONAL_TAIWAN_EFFECTS_URL . 'assets/js/seasonal-effects.js',
				array(),
				SEASONAL_TAIWAN_EFFECTS_VERSION,
				true
			);

			wp_add_inline_script(
				self::SCRIPT_HANDLE,
				'window.seasonalTaiwanEffectsConfig = ' . wp_json_encode( $config ) . ';',
				'before'
			);
		}

		/**
		 * Resolve which effect should run right now (preview mode takes priority when authorized).
		 *
		 * @param array $options Plugin options.
		 * @return array|null
		 */
		private function resolve_active_effect( array $options ) {
			$preview_effect = isset( $options['preview_effect'] ) ? (string) $options['preview_effect'] : '';
			$valid_effects  = array_keys( $this->schedule->get_festivals_meta() );

			if ( '' !== $preview_effect && in_array( $preview_effect, $valid_effects, true ) ) {
				$admin_only = ! empty( $options['preview_admin_only'] );
				if ( ! $admin_only || current_user_can( 'manage_options' ) ) {
					return array(
						'effect'     => $preview_effect,
						'start_date' => '',
						'end_date'   => '',
						'is_preview' => true,
					);
				}
			}

			if ( empty( $options['enabled'] ) ) {
				return null;
			}

			$scheduled = $this->schedule->get_active_festival( $options );
			if ( empty( $scheduled ) ) {
				return null;
			}

			return array(
				'effect'     => $scheduled['id'],
				'start_date' => $scheduled['start_date'],
				'end_date'   => $scheduled['end_date'],
				'is_preview' => false,
			);
		}
	}

	Seasonal_Taiwan_Effects::instance();
}
