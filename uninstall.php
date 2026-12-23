<?php
/**
 * Uninstall handler for Seasonal Taiwan Effects.
 *
 * @package Seasonal_Taiwan_Effects
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'seasonal_taiwan_effects_options' );
