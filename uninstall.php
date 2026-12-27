<?php
/**
 * Removes everything the plugin stored.
 *
 * @package Unhurried_Updates
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'unhurried_updates_days' );
delete_option( 'unhurried_updates_seen' );
