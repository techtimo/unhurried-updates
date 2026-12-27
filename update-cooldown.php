<?php
/**
 * Plugin Name:       Update Cooldown
 * Plugin URI:        https://github.com/techtimo/WP-automatic-update-delay
 * Description:       Lets automatic plugin updates wait a few days before WordPress installs them.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Timo Giese
 * Author URI:        https://github.com/techtimo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       update-cooldown
 *
 * @package Update_Cooldown
 */

defined( 'ABSPATH' ) || exit;

const UPDATE_COOLDOWN_DEFAULT = 3;
const UPDATE_COOLDOWN_MAX     = 30;

/**
 * Turns "update now" into "not yet" until a version has been known long enough.
 *
 * @param bool|null $update Whether to update. Null when WordPress only probes for filters.
 * @param object    $item   The update offer.
 * @return bool|null
 */
function update_cooldown_filter( $update, $item ) {
	// Never switch updates on, and let releases forced by WordPress.org through.
	if ( ! $update || ! empty( $item->autoupdate ) || empty( $item->plugin ) || empty( $item->new_version ) ) {
		return $update;
	}

	$days = (int) get_option( 'update_cooldown_days', UPDATE_COOLDOWN_DEFAULT );
	// Site Health tests this filter with a plugin that does not exist.
	if ( $days < 1 || ! is_file( WP_PLUGIN_DIR . '/' . $item->plugin ) ) {
		return $update;
	}

	$seen  = (array) get_option( 'update_cooldown_seen', array() );
	$entry = $seen[ $item->plugin ] ?? null;

	// A timestamp in the future means the server clock was wrong; start over instead of waiting for it.
	if ( ! isset( $entry['version'], $entry['time'] ) || $entry['version'] !== $item->new_version || $entry['time'] > time() ) {
		$seen[ $item->plugin ] = array(
			'version' => $item->new_version,
			'time'    => time(),
		);
		update_option( 'update_cooldown_seen', $seen, false );
		return false;
	}

	return time() - $entry['time'] >= $days * DAY_IN_SECONDS ? $update : false;
}
// Not limited to cron requests: some hosts trigger the updater in other ways.
add_filter( 'auto_update_plugin', 'update_cooldown_filter', 100, 2 );

/**
 * Limits the setting to whole days within the allowed range.
 *
 * @param mixed $value Submitted value.
 * @return int
 */
function update_cooldown_sanitize_days( $value ) {
	return max( 0, min( UPDATE_COOLDOWN_MAX, (int) $value ) );
}

/**
 * Registers the setting.
 */
function update_cooldown_register_setting() {
	register_setting(
		'update_cooldown',
		'update_cooldown_days',
		array(
			'type'              => 'integer',
			'default'           => UPDATE_COOLDOWN_DEFAULT,
			'sanitize_callback' => 'update_cooldown_sanitize_days',
		)
	);
}

/**
 * Adds the page below Settings.
 */
function update_cooldown_add_page() {
	add_options_page( 'Update Cooldown', 'Update Cooldown', 'manage_options', 'update-cooldown', 'update_cooldown_render_page' );
}

/**
 * Renders the settings page.
 */
function update_cooldown_render_page() {
	?>
	<div class="wrap">
		<h1>Update Cooldown</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'update_cooldown' ); ?>
			<table class="form-table" role="presentation"><tr>
				<th scope="row"><label for="update_cooldown_days"><?php esc_html_e( 'Days', 'update-cooldown' ); ?></label></th>
				<td>
					<input type="number" class="small-text" id="update_cooldown_days" name="update_cooldown_days" min="0" max="<?php echo esc_attr( UPDATE_COOLDOWN_MAX ); ?>" required aria-describedby="update_cooldown_help" value="<?php echo esc_attr( get_option( 'update_cooldown_days', UPDATE_COOLDOWN_DEFAULT ) ); ?>">
					<p class="description" id="update_cooldown_help"><?php esc_html_e( 'How long automatic plugin updates wait after this site first sees a new version. 0 = off. Security fixes wait too, so install urgent ones by hand: manual updates always run immediately.', 'update-cooldown' ); ?></p>
				</td>
			</tr></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

if ( is_admin() ) {
	add_action( 'admin_init', 'update_cooldown_register_setting' );
	add_action( 'admin_menu', 'update_cooldown_add_page' );
}
