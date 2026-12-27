<?php
/**
 * Removes everything the plugin stored.
 *
 * @package Update_Cooldown
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'update_cooldown_days' );
delete_option( 'update_cooldown_seen' );
