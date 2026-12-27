<?php

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills' );

$wp_phpunit = dirname( __DIR__ ) . '/vendor/wp-phpunit/wp-phpunit';
require_once $wp_phpunit . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__ ) . '/unhurried-updates.php';
	}
);

require $wp_phpunit . '/includes/bootstrap.php';
