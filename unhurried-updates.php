<?php
/**
 * Plugin Name:       Unhurried Updates
 * Plugin URI:        https://github.com/techtimo/WP-automatic-update-delay
 * Description:       A cooldown for automatic plugin updates: new versions wait a few days before WordPress installs them.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Timo Giese
 * Author URI:        https://github.com/techtimo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       unhurried-updates
 *
 * @package Unhurried_Updates
 */

defined( 'ABSPATH' ) || exit;

const UNHURRIED_UPDATES_DEFAULT = 3;
const UNHURRIED_UPDATES_MAX     = 30;

/**
 * Turns "update now" into "not yet" until a version has been known long enough.
 *
 * @param bool|null $update Whether to update. Null when WordPress only probes for filters.
 * @param object    $item   The update offer.
 * @return bool|null
 */
function unhurried_updates_filter( $update, $item ) {
	// Never switch updates on, and let releases forced by WordPress.org through.
	if ( ! $update || ! empty( $item->autoupdate ) || empty( $item->plugin ) || empty( $item->new_version ) ) {
		return $update;
	}

	$days = (int) get_option( 'unhurried_updates_days', UNHURRIED_UPDATES_DEFAULT );
	// Site Health tests this filter with a plugin that does not exist.
	if ( $days < 1 || ! is_file( WP_PLUGIN_DIR . '/' . $item->plugin ) ) {
		return $update;
	}

	$seen  = (array) get_option( 'unhurried_updates_seen', array() );
	$entry = $seen[ $item->plugin ] ?? null;

	// A timestamp in the future means the server clock was wrong; start over instead of waiting for it.
	if ( ! isset( $entry['version'], $entry['time'] ) || $entry['version'] !== $item->new_version || $entry['time'] > time() ) {
		$seen[ $item->plugin ] = array(
			'version' => $item->new_version,
			'time'    => time(),
		);
		update_option( 'unhurried_updates_seen', $seen, false );
		return false;
	}

	return time() - $entry['time'] >= $days * DAY_IN_SECONDS ? $update : false;
}
// Not limited to cron requests: some hosts trigger the updater in other ways.
add_filter( 'auto_update_plugin', 'unhurried_updates_filter', 100, 2 );

/**
 * Limits the setting to whole days within the allowed range.
 *
 * @param mixed $value Submitted value.
 * @return int
 */
function unhurried_updates_sanitize_days( $value ) {
	return max( 0, min( UNHURRIED_UPDATES_MAX, (int) $value ) );
}

/**
 * Registers the setting.
 */
function unhurried_updates_register_setting() {
	register_setting(
		'unhurried_updates',
		'unhurried_updates_days',
		array(
			'type'              => 'integer',
			'default'           => UNHURRIED_UPDATES_DEFAULT,
			'sanitize_callback' => 'unhurried_updates_sanitize_days',
		)
	);
}

/**
 * Adds the page below Settings.
 */
function unhurried_updates_add_page() {
	add_options_page( 'Unhurried Updates', 'Unhurried Updates', 'manage_options', 'unhurried-updates', 'unhurried_updates_render_page' );
}

/**
 * Renders the settings page.
 */
function unhurried_updates_render_page() {
	?>
	<div class="wrap">
		<h1>Unhurried Updates</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'unhurried_updates' ); ?>
			<table class="form-table" role="presentation"><tr>
				<th scope="row"><label for="unhurried_updates_days"><?php esc_html_e( 'Days', 'unhurried-updates' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="unhurried_updates_days" name="unhurried_updates_days" min="0" max="<?php echo esc_attr( UNHURRIED_UPDATES_MAX ); ?>" required aria-describedby="unhurried_updates_help" value="<?php echo esc_attr( get_option( 'unhurried_updates_days', UNHURRIED_UPDATES_DEFAULT ) ); ?>">
					<p class="description" id="unhurried_updates_help"><?php esc_html_e( 'How long automatic plugin updates wait after this site first sees a new version. 0 = off. Security fixes wait too, so install urgent ones by hand: manual updates always run immediately.', 'unhurried-updates' ); ?></p>
				</td>
			</tr></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

if ( is_admin() ) {
	add_action( 'admin_init', 'unhurried_updates_register_setting' );
	add_action( 'admin_menu', 'unhurried_updates_add_page' );
}
