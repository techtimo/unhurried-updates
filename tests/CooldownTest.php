<?php

/**
 * Runs every decision through the real WP_Automatic_Updater, not just the filter.
 */
class CooldownTest extends WP_UnitTestCase {

	const PLUGIN = 'cooldown-sample/cooldown-sample.php';

	public static function set_up_before_class() {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
	}

	public function set_up() {
		parent::set_up();
		add_filter( 'automatic_updater_disabled', '__return_false' );
		add_filter( 'automatic_updates_is_vcs_checkout', '__return_false' );
		add_filter(
			'filesystem_method',
			function () {
				return 'direct';
			}
		);
		wp_mkdir_p( WP_PLUGIN_DIR . '/cooldown-sample' );
		file_put_contents( WP_PLUGIN_DIR . '/' . self::PLUGIN, "<?php\n// Plugin Name: Sample\n" );
		update_site_option( 'auto_update_plugins', array( self::PLUGIN ) );
	}

	public function tear_down() {
		unlink( WP_PLUGIN_DIR . '/' . self::PLUGIN );
		rmdir( WP_PLUGIN_DIR . '/cooldown-sample' );
		parent::tear_down();
	}

	private function offer( $version = '2.0', array $extra = array() ) {
		return (object) array_merge(
			array(
				'plugin'      => self::PLUGIN,
				'new_version' => $version,
			),
			$extra
		);
	}

	private function updates( $item, $type = 'plugin' ) {
		return ( new WP_Automatic_Updater() )->should_update( $type, $item, WP_PLUGIN_DIR );
	}

	private function seen_ago( $seconds, $version = '2.0' ) {
		update_option(
			'unhurried_updates_seen',
			array(
				self::PLUGIN => array(
					'version' => $version,
					'time'    => time() - $seconds,
				),
			),
			false
		);
	}

	private function entry() {
		return get_option( 'unhurried_updates_seen' )[ self::PLUGIN ];
	}

	public function test_first_sight_starts_the_wait() {
		$this->assertFalse( $this->updates( $this->offer() ) );
		$this->assertSame( '2.0', $this->entry()['version'] );
		$this->assertEqualsWithDelta( time(), $this->entry()['time'], 5 );
	}

	public function test_seen_option_is_not_autoloaded() {
		$this->updates( $this->offer() );
		$this->assertArrayNotHasKey( 'unhurried_updates_seen', wp_load_alloptions( true ) );
	}

	public function test_waits_for_the_default_of_three_days() {
		$this->seen_ago( 3 * DAY_IN_SECONDS - MINUTE_IN_SECONDS );
		$this->assertFalse( $this->updates( $this->offer() ) );
		$this->seen_ago( 3 * DAY_IN_SECONDS );
		$this->assertTrue( $this->updates( $this->offer() ) );
	}

	public function test_waiting_does_not_write_again() {
		$this->seen_ago( DAY_IN_SECONDS );
		$before = $this->entry();
		$this->updates( $this->offer() );
		$this->assertSame( $before, $this->entry() );
	}

	public function test_newer_version_restarts_the_wait() {
		$this->seen_ago( 10 * DAY_IN_SECONDS );
		$this->assertFalse( $this->updates( $this->offer( '2.1' ) ) );
		$this->assertSame( '2.1', $this->entry()['version'] );
		$this->assertCount( 1, get_option( 'unhurried_updates_seen' ) );
	}

	public function test_timestamp_in_the_future_restarts_the_wait() {
		$this->seen_ago( -YEAR_IN_SECONDS );
		$this->assertFalse( $this->updates( $this->offer() ) );
		$this->assertLessThanOrEqual( time(), $this->entry()['time'] );
	}

	public function test_corrupt_option_restarts_the_wait() {
		update_option( 'unhurried_updates_seen', 'garbage' );
		$this->assertFalse( $this->updates( $this->offer() ) );
		$this->assertSame( '2.0', $this->entry()['version'] );
	}

	public function test_zero_days_switches_the_wait_off() {
		update_option( 'unhurried_updates_days', 0 );
		$this->assertTrue( $this->updates( $this->offer() ) );
		$this->assertFalse( get_option( 'unhurried_updates_seen' ) );
	}

	public function test_forced_update_passes() {
		$this->assertTrue( $this->updates( $this->offer( '2.0', array( 'autoupdate' => true ) ) ) );
	}

	/** WordPress.org's own hold turns the decision to false before this plugin is asked. */
	public function test_wordpress_org_hold_comes_first() {
		$this->seen_ago( 10 * DAY_IN_SECONDS );
		$this->assertFalse( $this->updates( $this->offer( '2.1', array( 'disable_autoupdate' => true ) ) ) );
		$this->assertSame( '2.0', $this->entry()['version'] );
	}

	public function test_never_switches_updates_on() {
		update_site_option( 'auto_update_plugins', array() );
		$this->seen_ago( 10 * DAY_IN_SECONDS );
		$this->assertFalse( $this->updates( $this->offer() ) );
		$this->assertFalse( apply_filters( 'auto_update_plugin', false, $this->offer() ) );
		$this->assertNull( apply_filters( 'auto_update_plugin', null, $this->offer() ) );
	}

	public function test_truthy_value_from_another_filter_waits_too() {
		$this->assertFalse( apply_filters( 'auto_update_plugin', 1, $this->offer() ) );
	}

	public function test_themes_and_translations_pass() {
		update_site_option( 'auto_update_themes', array( 'sample' ) );
		$theme = (object) array(
			'theme'       => 'sample',
			'new_version' => '2.0',
		);
		$this->assertTrue( $this->updates( $theme, 'theme' ) );
		$this->assertFalse( has_filter( 'auto_update_core', 'unhurried_updates_filter' ) );
		$this->assertFalse( has_filter( 'auto_update_translation', 'unhurried_updates_filter' ) );
		$this->assertFalse( get_option( 'unhurried_updates_seen' ) );
	}

	public function test_empty_update_transient_keeps_the_wait() {
		$this->seen_ago( 2 * DAY_IN_SECONDS );
		$before = $this->entry();
		delete_site_transient( 'update_plugins' );
		set_site_transient( 'update_plugins', new stdClass() );
		$this->assertSame( $before, $this->entry() );
	}

	public function test_site_health_reports_no_problem() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
		$result = WP_Site_Health::get_instance()->detect_plugin_theme_auto_update_issues();
		$this->assertSame( 'good', $result->status );
		$this->assertFalse( get_option( 'unhurried_updates_seen' ) );
	}

	/** @dataProvider days */
	public function test_setting_is_limited( $input, $expected ) {
		unhurried_updates_register_setting();
		update_option( 'unhurried_updates_days', $input );
		$this->assertEquals( $expected, get_option( 'unhurried_updates_days' ) );
	}

	public function days() {
		return array(
			array( '-5', 0 ),
			array( '99', 30 ),
			array( 'abc', 0 ),
			array( '7', 7 ),
			array( '2.9', 2 ),
		);
	}

	public function test_uninstall_removes_both_options() {
		update_option( 'unhurried_updates_days', 5 );
		$this->seen_ago( 0 );
		define( 'WP_UNINSTALL_PLUGIN', 'unhurried-updates/unhurried-updates.php' );
		require dirname( __DIR__ ) . '/uninstall.php';
		// Read the table, because a registered setting falls back to its default.
		global $wpdb;
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE 'unhurried\_updates\_%'" ) );
	}
}
