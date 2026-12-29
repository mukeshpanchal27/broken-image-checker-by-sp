<?php
/**
 * Tests for the CSV export.
 *
 * @package Broken_Image_Checker_By_SP
 */

/**
 * Checks the CSV values and who can export.
 */
class Test_Export extends Broken_Image_Checker_By_SP_TestCase {

	/**
	 * Checks that values stay unchanged, except values that can run as a formula.
	 *
	 * @dataProvider data_csv_values
	 *
	 * @param string $value    Value to write.
	 * @param string $expected Value in the CSV file.
	 */
	public function test_csv_value( $value, $expected ) {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- The export writes to a stream.
		$stream = fopen( 'php://memory', 'w+' );
		$this->call_private_method( 'write_csv_row', $stream, array( $value, 'second value' ) );
		rewind( $stream );
		$row = fgetcsv( $stream, 0, ',', '"', '' );
		fclose( $stream );
		// phpcs:enable

		$this->assertSame( array( $expected, 'second value' ), $row );
	}

	/**
	 * Values and how they must appear in the CSV file.
	 *
	 * @return array[]
	 */
	public function data_csv_values() {
		return array(
			'text'                     => array( 'Test title', 'Test title' ),
			'address'                  => array( 'https://example.org/a.png?b=1', 'https://example.org/a.png?b=1' ),
			'quote, backslash, comma'  => array( 'a "b" \\" c, d', 'a "b" \\" c, d' ),
			'accented letters'         => array( 'Café', 'Café' ),
			'equals sign'              => array( '=1+1', "'=1+1" ),
			'plus sign'                => array( '+1', "'+1" ),
			'minus sign'               => array( '-1', "'-1" ),
			'at sign'                  => array( '@SUM(1)', "'@SUM(1)" ),
			'space before the formula' => array( ' =1+1', "' =1+1" ),
			'tab before the formula'   => array( "\t=1+1", "'\t=1+1" ),
			'formula sign inside text' => array( '1 + 1 = 2', '1 + 1 = 2' ),
		);
	}

	/**
	 * Checks that an editor cannot export, even with a valid nonce.
	 */
	public function test_export_needs_permission() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'export_broken_images' );

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'You do not have permission to access this page.' );

		( new Broken_Image_Checker_By_SP() )->export_broken_images();
	}

	/**
	 * Checks that an administrator cannot export without a valid nonce.
	 */
	public function test_export_needs_nonce() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_REQUEST['_wpnonce'] = 'wrong';

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'The link you followed has expired.' );

		( new Broken_Image_Checker_By_SP() )->export_broken_images();
	}
}
