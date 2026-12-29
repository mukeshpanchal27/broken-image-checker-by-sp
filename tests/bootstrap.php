<?php
/**
 * PHPUnit bootstrap file.
 *
 * @package Broken_Image_Checker_By_SP
 */

$broken_image_checker_by_sp_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $broken_image_checker_by_sp_tests_dir || ! file_exists( "{$broken_image_checker_by_sp_tests_dir}/includes/functions.php" ) ) {
	echo 'Could not find the WordPress test library. Set WP_TESTS_DIR, or run the tests with "npm run test:php".' . PHP_EOL;
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once "{$broken_image_checker_by_sp_tests_dir}/includes/functions.php";

tests_add_filter(
	'muplugins_loaded',
	function () {
		require dirname( __DIR__ ) . '/broken-image-checker-by-sp.php';
	}
);

require "{$broken_image_checker_by_sp_tests_dir}/includes/bootstrap.php";
require __DIR__ . '/class-broken-image-checker-by-sp-testcase.php';
