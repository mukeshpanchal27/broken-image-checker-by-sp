<?php
/**
 * Tests for the scan.
 *
 * @package Broken_Image_Checker_By_SP
 */

/**
 * Checks which images the scan reports.
 */
class Test_Scan extends Broken_Image_Checker_By_SP_TestCase {

	/**
	 * Checks the status of one image address.
	 *
	 * {uploads} is replaced with the address of the uploads folder, and {host} with the host of the site.
	 *
	 * @dataProvider data_image_addresses
	 *
	 * @param string      $address  Image address.
	 * @param string|null $expected Expected status, or null if the scan must not report the image.
	 */
	public function test_image_address( $address, $expected ) {
		$host    = preg_replace( '#^https?://#', '', home_url() );
		$address = str_replace(
			array( '{uploads}', '{host}', '{HOST}' ),
			array( wp_get_upload_dir()['baseurl'], $host, strtoupper( $host ) ),
			$address
		);
		$images  = $this->scan_content( '<img src="' . $address . '">' );

		$this->assertSame( null === $expected ? array() : array( $expected ), wp_list_pluck( $images, 'status' ) );
	}

	/**
	 * Image addresses and their expected status.
	 *
	 * @return array[]
	 */
	public function data_image_addresses() {
		return array(
			'existing image'              => array( '{uploads}/bic-ok.png', null ),
			'missing image'               => array( '{uploads}/bic-missing.png', 'broken' ),
			'other scheme'                => array( 'https://{host}/wp-content/uploads/bic-ok.png', null ),
			'uppercase host'              => array( 'http://{HOST}/wp-content/uploads/bic-ok.png', null ),
			'no scheme'                   => array( '//{host}/wp-content/uploads/bic-ok.png', null ),
			'no host'                     => array( '/wp-content/uploads/bic-ok.png', null ),
			'no host, missing image'      => array( '/wp-content/uploads/bic-missing.png', 'broken' ),
			'query string'                => array( '{uploads}/bic-ok.png?ver=1&amp;w=300', null ),
			'encoded space'               => array( '{uploads}/bic%20my%20pic.png', null ),
			'encoded percent sign'        => array( '{uploads}/bic-100%25.png', null ),
			'spaces around the address'   => array( ' {uploads}/bic-ok.png ', null ),
			'image in the core folder'    => array( '/wp-admin/images/wordpress-logo.png', null ),
			'data image'                  => array( 'data:image/gif;base64,R0lGODlhAQABAAAAACw=', null ),
			'external image'              => array( 'https://cdn.example.com/image.png', 'external' ),
			'external image, no scheme'   => array( '//cdn.example.com/image.png', 'external' ),
			'www'                         => array( 'http://www.{host}/wp-content/uploads/bic-ok.png', null ),
			'www, missing image'          => array( 'http://www.{host}/wp-content/uploads/bic-missing.png', 'broken' ),
			'other subdomain'             => array( 'http://images.{host}/wp-content/uploads/bic-ok.png', 'external' ),
			'other port'                  => array( 'http://localhost:9999/wp-content/uploads/bic-ok.png', 'external' ),
			'folder'                      => array( '{uploads}/', 'broken' ),
			'path outside the site'       => array( '/../../../../../../../../etc/hosts', 'broken' ),
			'encoded dots'                => array( '{uploads}/%2e%2e/%2e%2e/%2e%2e/%2e%2e/%2e%2e/%2e%2e/etc/hosts', 'broken' ),
			'encoded slashes'             => array( '{uploads}/..%2f..%2f..%2f..%2f..%2f..%2fetc/hosts', 'broken' ),
			'parent folder, real file'    => array( '{uploads}/%2e%2e/index.php', 'broken' ),
			'null byte'                   => array( '{uploads}/bic-ok.png%00.jpg', 'broken' ),
			'file scheme'                 => array( 'file:///etc/hosts', 'broken' ),
			'phar scheme'                 => array( 'phar:///tmp/test.phar/image.png', 'broken' ),
			'ftp scheme on the same host' => array( 'ftp://{host}/wp-content/uploads/bic-ok.png', 'broken' ),
		);
	}

	/**
	 * Checks which hosts and ports belong to the site.
	 *
	 * @dataProvider data_site_addresses
	 *
	 * @param string      $site_url Address of the site.
	 * @param string      $host     Scheme, host and port of an existing image.
	 * @param string|null $expected Expected status, or null if the scan must not report the image.
	 */
	public function test_site_address( $site_url, $host, $expected ) {
		$set_address = function ( $url, $path ) use ( $site_url ) {
			return $site_url . '/' . ltrim( (string) $path, '/' );
		};

		add_filter( 'site_url', $set_address, 10, 2 );
		add_filter( 'home_url', $set_address, 10, 2 );

		$images = $this->scan_content( '<img src="' . $host . '/wp-content/uploads/bic-ok.png">' );

		$this->assertSame( null === $expected ? array() : array( $expected ), wp_list_pluck( $images, 'status' ) );
	}

	/**
	 * Site addresses, image hosts and the expected status.
	 *
	 * @return array[]
	 */
	public function data_site_addresses() {
		return array(
			'site without www, image with www' => array( 'https://example.org', 'https://www.example.org', null ),
			'site with www, image without www' => array( 'https://www.example.org', 'https://example.org', null ),
			'uppercase www'                    => array( 'https://example.org', 'https://WWW.example.org', null ),
			'port 443'                         => array( 'https://example.org', 'https://example.org:443', null ),
			'port 80'                          => array( 'https://example.org', 'http://example.org:80', null ),
			'image on another port'            => array( 'https://example.org', 'https://example.org:8080', 'external' ),
			'site on another port'             => array( 'http://example.org:8080', 'http://example.org', 'external' ),
			'same port with www'               => array( 'http://example.org:8080', 'http://www.example.org:8080', null ),
			'host that ends with the site'     => array( 'https://example.org', 'https://notexample.org', 'external' ),
			'host that starts with www only'   => array( 'https://example.org', 'https://wwwexample.org', 'external' ),
		);
	}

	/**
	 * Checks images on a site that has its uploads folder on a CDN.
	 *
	 * @dataProvider data_cdn_addresses
	 *
	 * @param string      $address  Image address.
	 * @param string|null $expected Expected status, or null if the scan must not report the image.
	 */
	public function test_cdn_address( $address, $expected ) {
		add_filter(
			'upload_dir',
			function ( $uploads ) {
				$uploads['baseurl'] = 'https://cdn.example.com/files';

				return $uploads;
			}
		);

		$images = $this->scan_content( '<img src="' . $address . '">' );

		$this->assertSame( null === $expected ? array() : array( $expected ), wp_list_pluck( $images, 'status' ) );
	}

	/**
	 * Image addresses on a site with the uploads address https://cdn.example.com/files.
	 *
	 * @return array[]
	 */
	public function data_cdn_addresses() {
		return array(
			'existing image on the CDN'        => array( 'https://cdn.example.com/files/bic-ok.png', null ),
			'other scheme and a query string'  => array( 'http://cdn.example.com/files/bic-ok.png?w=300', null ),
			'encoded space on the CDN'         => array( 'https://cdn.example.com/files/bic%20my%20pic.png', null ),
			'missing local file'               => array( 'https://cdn.example.com/files/bic-missing.png', 'external' ),
			'other folder on the CDN'          => array( 'https://cdn.example.com/other/bic-ok.png', 'external' ),
			'local folder path on the CDN'     => array( 'https://cdn.example.com/wp-content/uploads/bic-ok.png', 'external' ),
			'same path on another host'        => array( 'https://other.example.net/files/bic-ok.png', 'external' ),
			'path outside the uploads folder'  => array( 'https://cdn.example.com/files/%2e%2e/index.php', 'external' ),
			'ftp scheme on the CDN'            => array( 'ftp://cdn.example.com/files/bic-ok.png', 'external' ),
			'existing image, local address'    => array( '/wp-content/uploads/bic-ok.png', null ),
			'missing image, local address'     => array( '/wp-content/uploads/bic-missing.png', 'broken' ),
			'CDN path on the site, not a file' => array( '/files/bic-ok.png', 'broken' ),
		);
	}

	/**
	 * Checks how the scan reads image tags.
	 *
	 * @dataProvider data_image_tags
	 *
	 * @param string $content  Post content.
	 * @param int    $expected Expected number of broken images.
	 */
	public function test_image_tag( $content, $expected ) {
		$this->assertCount( $expected, $this->scan_content( $content ) );
	}

	/**
	 * Post content and the expected number of broken images.
	 *
	 * @return array[]
	 */
	public function data_image_tags() {
		return array(
			'single quotes'             => array( "<img src='/bic-missing.png'>", 1 ),
			'no quotes'                 => array( '<img src=/bic-missing.png>', 1 ),
			'uppercase tag'             => array( '<IMG SRC="/bic-missing.png">', 1 ),
			'data-src after src'        => array( '<img src="/bic-missing.png" data-src="/wp-content/uploads/bic-ok.png">', 1 ),
			'data-src before src'       => array( '<img data-src="/bic-missing.png" src="/wp-content/uploads/bic-ok.png">', 0 ),
			'two images'                => array( '<img src="/bic-missing-1.png"><p>Text</p><img src="/bic-missing-2.png">', 2 ),
			'greater-than sign in alt'  => array( '<img alt="a > b" src="/bic-missing.png">', 1 ),
			'no src'                    => array( '<img alt="Text">', 0 ),
			'empty src'                 => array( '<img src="">', 0 ),
			'image in an HTML comment'  => array( '<!-- <img src="/bic-missing.png"> -->', 0 ),
			'image in a code example'   => array( '<pre>&lt;img src="/bic-missing.png"&gt;</pre>', 0 ),
			'content without any image' => array( '<p>Text</p>', 0 ),
		);
	}

	/**
	 * Checks the details of a reported image.
	 */
	public function test_image_details() {
		$images  = $this->scan_content( '<img src="/bic-missing.png">', array( 'post_title' => 'Test title' ) );
		$post_id = get_posts( array( 'fields' => 'ids' ) )[0];

		$this->assertSame(
			array(
				array(
					'post_id'    => $post_id,
					'post_title' => 'Test title',
					'post_url'   => get_permalink( $post_id ),
					'image_url'  => '/bic-missing.png',
					'status'     => 'broken',
				),
			),
			$images
		);
	}

	/**
	 * Checks that the scan includes published pages, but not drafts.
	 */
	public function test_only_published_posts_and_pages() {
		$content = '<img src="/bic-missing.png">';

		self::factory()->post->create(
			array(
				'post_content' => $content,
				'post_status'  => 'draft',
			)
		);

		$images = $this->scan_content(
			$content,
			array(
				'post_type'  => 'page',
				'post_title' => 'Test page',
			)
		);

		$this->assertSame( array( 'Test page' ), wp_list_pluck( $images, 'post_title' ) );
	}

	/**
	 * Checks that the scan finds each image once when it needs more than one batch.
	 */
	public function test_more_than_one_batch() {
		$expected = array();

		for ( $i = 0; $i < Broken_Image_Checker_By_SP::BATCH_SIZE + 5; $i++ ) {
			$expected[] = "/bic-missing-$i.png";
			self::factory()->post->create( array( 'post_content' => "<img src=\"/bic-missing-$i.png\">" ) );
		}

		$this->assertSame( $expected, wp_list_pluck( $this->call_private_method( 'scan_images' ), 'image_url' ) );
	}

	/**
	 * Checks that a new scan uses the current content.
	 */
	public function test_scan_uses_current_content() {
		$this->assertCount( 1, $this->scan_content( '<img src="/bic-missing.png">' ) );

		wp_update_post(
			array(
				'ID'           => get_posts( array( 'fields' => 'ids' ) )[0],
				'post_content' => '<img src="/wp-content/uploads/bic-ok.png">',
			)
		);

		$this->assertSame( array(), $this->call_private_method( 'scan_images' ) );
	}
}
