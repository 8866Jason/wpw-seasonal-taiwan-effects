<?php
/**
 * Uninstall handler for WPW Seasonal Taiwan Effects.
 *
 * @package WPW_Seasonal_Taiwan_Effects
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wpw_seasonal_taiwan_effects_options' );
