<?php
/**
 * Tests for the admin page.
 *
 * @package Broken_Image_Checker_By_SP
 */

/**
 * Checks the output of the admin page.
 */
class Test_Admin_Page extends Broken_Image_Checker_By_SP_TestCase {

	/**
	 * Returns the scan results as HTML.
	 *
	 * @return string HTML.
	 */
	private function get_results() {
		return get_echo( array( new Broken_Image_Checker_By_SP(), 'check_broken_images' ) );
	}

	/**
	 * Checks that editors see nothing and administrators see the scan button.
	 */
	public function test_page_needs_permission() {
		$plugin = new Broken_Image_Checker_By_SP();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( '', get_echo( array( $plugin, 'render_admin_page' ) ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringContainsString( 'name="check_broken_images"', get_echo( array( $plugin, 'render_admin_page' ) ) );
	}

	/**
	 * Checks that the menu icon is a valid SVG image that WordPress can recolor.
	 */
	public function test_menu_icon() {
		global $menu;

		$old_menu = $menu;
		$menu     = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		( new Broken_Image_Checker_By_SP() )->add_admin_menu();

		$item = reset( $menu );
		$menu = $old_menu; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$prefix = 'data:image/svg+xml;base64,';
		$this->assertStringStartsWith( $prefix, $item[6] );

		$svg = simplexml_load_string( base64_decode( substr( $item[6], strlen( $prefix ) ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$this->assertNotFalse( $svg );
		$this->assertSame( 'svg', $svg->getName() );
		$this->assertNotEmpty( (string) $svg['fill'] );
	}

	/**
	 * Checks the message when there is nothing to report.
	 */
	public function test_no_results() {
		$results = $this->get_results();

		$this->assertStringContainsString( 'No broken images found!', $results );
		$this->assertStringNotContainsString( 'export_broken_images', $results );
	}

	/**
	 * Checks that broken and external images are in separate tables.
	 */
	public function test_separate_tables() {
		$this->scan_content( '<img src="/bic-missing.png"><img src="https://cdn.example.com/external.png">' );

		$parts = explode( 'External Images (not checked):', $this->get_results() );

		$this->assertCount( 2, $parts );
		$this->assertStringContainsString( '/bic-missing.png', $parts[0] );
		$this->assertStringNotContainsString( 'external.png', $parts[0] );
		$this->assertStringContainsString( 'external.png', $parts[1] );
		$this->assertStringNotContainsString( '/bic-missing.png', $parts[1] );
	}

	/**
	 * Checks that the export link has a valid nonce.
	 */
	public function test_export_link_has_nonce() {
		$this->scan_content( '<img src="/bic-missing.png">' );

		$this->assertSame( 1, preg_match( '/action=export_broken_images[^"]*_wpnonce=(\w+)/', $this->get_results(), $matches ) );
		$this->assertSame( 1, wp_verify_nonce( $matches[1], 'export_broken_images' ) );
	}

	/**
	 * Checks that titles and image addresses are escaped.
	 */
	public function test_output_is_escaped() {
		$this->scan_content(
			'<img src="/bic-missing.png?&lt;script&gt;alert(1)&lt;/script&gt;">',
			array( 'post_title' => '<script>alert(2)</script>' )
		);

		$results = $this->get_results();

		$this->assertStringNotContainsString( '<script>', $results );
		$this->assertStringContainsString( '&lt;script&gt;alert(1)', $results );
		$this->assertStringContainsString( '&lt;script&gt;alert(2)', $results );
	}
}
