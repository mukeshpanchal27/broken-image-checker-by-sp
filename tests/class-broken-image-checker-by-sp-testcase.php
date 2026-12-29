<?php
/**
 * Base class for the tests.
 *
 * @package Broken_Image_Checker_By_SP
 */

/**
 * Creates test images and gives access to the private methods of the plugin.
 */
abstract class Broken_Image_Checker_By_SP_TestCase extends WP_UnitTestCase {

	/**
	 * Names of the images that exist in the uploads folder during a test.
	 */
	const IMAGES = array( 'bic-ok.png', 'bic my pic.png', 'bic-100%.png' );

	/**
	 * Creates the test images.
	 */
	public function set_up() {
		parent::set_up();

		// The plugin uses get_home_path(), which WordPress only loads in the admin.
		require_once ABSPATH . 'wp-admin/includes/file.php';

		wp_mkdir_p( wp_get_upload_dir()['basedir'] );

		foreach ( self::IMAGES as $image ) {
			copy( ABSPATH . 'wp-admin/images/wordpress-logo.png', $this->get_image_path( $image ) );
		}
	}

	/**
	 * Deletes the test images.
	 */
	public function tear_down() {
		foreach ( self::IMAGES as $image ) {
			wp_delete_file( $this->get_image_path( $image ) );
		}

		parent::tear_down();
	}

	/**
	 * Returns the path of a test image.
	 *
	 * @param string $image File name.
	 * @return string File path.
	 */
	protected function get_image_path( $image ) {
		return wp_get_upload_dir()['basedir'] . '/' . $image;
	}

	/**
	 * Calls a private method of the plugin.
	 *
	 * @param string $name Method name.
	 * @param mixed  ...$args Arguments for the method.
	 * @return mixed Return value of the method.
	 */
	protected function call_private_method( $name, ...$args ) {
		$method = new ReflectionMethod( Broken_Image_Checker_By_SP::class, $name );

		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true );
		}

		return $method->invoke( new Broken_Image_Checker_By_SP(), ...$args );
	}

	/**
	 * Creates a post with the given content and scans the site.
	 *
	 * @param string $content Post content.
	 * @param array  $args    Optional. More post fields.
	 * @return array Images from the scan.
	 */
	protected function scan_content( $content, $args = array() ) {
		// Keep the content exactly as it is. KSES removes some of the unsafe addresses.
		kses_remove_filters();

		self::factory()->post->create( array_merge( array( 'post_content' => wp_slash( $content ) ), $args ) );

		return $this->call_private_method( 'scan_images' );
	}
}
