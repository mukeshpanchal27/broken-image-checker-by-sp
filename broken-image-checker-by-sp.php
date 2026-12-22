<?php
/*
Plugin Name: Broken Image Checker (Find Internal or External Broken Images)
Description: Detects broken images across your WordPress site and provides a report with post/page URLs.
Version: 1.1
Requires at least: 6.2
Requires PHP: 7.4
Author: WPEasyTools
Author URI: https://wpeasytools.com/
License: GPLv2 or later
Text Domain: broken-image-checker-by-sp
*/

if (!defined('ABSPATH')) exit; // Exit if accessed directly

class Broken_Image_Checker_By_SP {

    /**
     * Number of posts to load at once.
     */
    const BATCH_SIZE = 100;

    public function __construct() {
        // Add admin menu
        add_action('admin_menu', [$this, 'add_admin_menu']);
		add_action('admin_post_export_broken_images', [$this, 'export_broken_images']);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Broken Image Checker', 'broken-image-checker-by-sp'),
            __('Broken Image Checker', 'broken-image-checker-by-sp'),
            'manage_options',
            'wp-broken-image-checker',
            [$this, 'render_admin_page'],
            'dashicons-image-filter'
        );
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Broken Image Checker', 'broken-image-checker-by-sp') . '</h1>';
        echo '<p>' . esc_html__('Click the button below to scan your site for broken images.', 'broken-image-checker-by-sp') . '</p>';
        echo '<form method="post" action="">';
        wp_nonce_field('check_broken_images_action', 'check_broken_images_nonce');
        echo '<input type="submit" name="check_broken_images" class="button-primary" value="' . esc_attr__('Scan for Broken Images', 'broken-image-checker-by-sp') . '">';
        echo '</form>';

        if (isset($_POST['check_broken_images']) && check_admin_referer('check_broken_images_action', 'check_broken_images_nonce')) {
            $this->check_broken_images();
        }

        echo '</div>';
    }
	
	public function export_broken_images() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'broken-image-checker-by-sp'));
		}

		check_admin_referer('export_broken_images');

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="broken-images.csv"');
		$output = fopen('php://output', 'w');

		$this->write_csv_row($output, [
			__('Post Title', 'broken-image-checker-by-sp'),
			__('Post URL', 'broken-image-checker-by-sp'),
			__('Image URL', 'broken-image-checker-by-sp'),
			__('Status', 'broken-image-checker-by-sp'),
		]);

		foreach ($this->scan_images() as $image) {
			$status = $image['status'] === 'external' ? __('External (not checked)', 'broken-image-checker-by-sp') : __('Broken', 'broken-image-checker-by-sp');
			$this->write_csv_row($output, [$image['post_title'], $image['post_url'], $image['image_url'], $status]);
		}

		fclose($output); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

    /**
     * Writes one CSV row. Spreadsheet apps show the values as text and do not run them as formulas.
     *
     * @param resource $output Output stream.
     * @param array    $values Row values.
     */
    private function write_csv_row($output, $values) {
        foreach ($values as $key => $value) {
            if (preg_match('/^\s*[=+\-@]|^[\t\r\n]/', $value)) {
                $values[$key] = "'" . $value;
            }
        }

        fputcsv($output, $values, ',', '"', '');
    }

    public function check_broken_images() {
        $images = $this->scan_images();

        if (empty($images)) {
            echo '<p>' . esc_html__('No broken images found!', 'broken-image-checker-by-sp') . '</p>';
            return;
        }

        $broken_images = wp_list_filter($images, ['status' => 'broken']);
        $external_images = wp_list_filter($images, ['status' => 'external']);

        // Export Button
        echo '<div style="text-align: right; margin-bottom: 10px;">';
        echo '<a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=export_broken_images'), 'export_broken_images')) . '" class="button button-secondary">' . esc_html__('Export to CSV', 'broken-image-checker-by-sp') . '</a>';
        echo '</div>';

        if (!empty($broken_images)) {
            echo '<h2>' . esc_html__('Broken Images Found:', 'broken-image-checker-by-sp') . '</h2>';
            $this->render_images_table($broken_images);
        } else {
            echo '<p>' . esc_html__('No broken images found!', 'broken-image-checker-by-sp') . '</p>';
        }

        if (!empty($external_images)) {
            echo '<h2>' . esc_html__('External Images (not checked):', 'broken-image-checker-by-sp') . '</h2>';
            echo '<p>' . esc_html__('These images are on other websites. The plugin does not check if they work.', 'broken-image-checker-by-sp') . '</p>';
            $this->render_images_table($external_images);
        }
    }

    /**
     * Outputs a table of images.
     *
     * @param array $images Images from scan_images().
     */
    private function render_images_table($images) {
        echo '<table class="widefat fixed">';
        echo '<thead><tr><th>' . esc_html__('Post Title', 'broken-image-checker-by-sp') . '</th><th>' . esc_html__('Post URL', 'broken-image-checker-by-sp') . '</th><th>' . esc_html__('Image URL', 'broken-image-checker-by-sp') . '</th></tr></thead>';
        echo '<tbody>';

        foreach ($images as $image) {
            echo '<tr>';
            echo '<td>' . esc_html($image['post_title']) . '</td>';
            echo '<td><a href="' . esc_url($image['post_url']) . '" target="_blank">' . esc_url($image['post_url']) . '</a></td>';
            echo '<td>' . esc_html($image['image_url']) . '</td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
    }

    /**
     * Finds broken and external images in all published posts and pages.
     *
     * @return array List of images. The status of each image is 'broken' or 'external'.
     */
    private function scan_images() {
        $images = [];
        $page = 1;

        do {
            // Load posts in batches, so that large sites do not run out of memory
            $posts = get_posts([
                'post_type'      => ['post', 'page'],
                'post_status'    => 'publish',
                'posts_per_page' => self::BATCH_SIZE,
                'paged'          => $page,
                'orderby'        => 'ID',
                'order'          => 'ASC',
            ]);

            foreach ($posts as $post) {
                $images = array_merge($images, $this->scan_post($post));
            }

            // WordPress keeps each loaded post in memory, so clear that memory after each batch
            if (wp_cache_supports('flush_runtime')) {
                wp_cache_flush_runtime();
            }

            $page++;
        } while (count($posts) === self::BATCH_SIZE);

        return $images;
    }

    /**
     * Finds broken and external images in one post.
     *
     * @param WP_Post $post Post to scan.
     * @return array List of images, in the same format as scan_images().
     */
    private function scan_post($post) {
        $images = [];
        $permalink = get_permalink($post);
        $tags = new WP_HTML_Tag_Processor($post->post_content);

        while ($tags->next_tag('img')) {
            $image_url = $tags->get_attribute('src');

            // Skip images with a missing or empty src
            if (!is_string($image_url) || trim($image_url) === '') {
                continue;
            }

            $status = $this->get_image_status($image_url, $permalink);

            if ($status !== 'ok') {
                $images[] = [
                    'post_id'    => $post->ID,
                    'post_title' => $post->post_title,
                    'post_url'   => $permalink,
                    'image_url'  => $image_url,
                    'status'     => $status,
                ];
            }
        }

        return $images;
    }

    /**
     * Checks one image.
     *
     * @param string $image_url Image URL from the post content.
     * @param string $base_url  URL of the post. Relative image URLs start from here.
     * @return string 'ok', 'broken' or 'external'.
     */
    private function get_image_status($image_url, $base_url) {
        $image_url = trim($image_url);

        // The image is inside the content, so there is no file to check
        if (stripos($image_url, 'data:') === 0) {
            return 'ok';
        }

        $image_url = WP_Http::make_absolute_url($image_url, $base_url);

        if ($this->is_external_url($image_url)) {
            return 'external';
        }

        // Browsers only load images from http and https URLs
        $scheme = strtolower((string) wp_parse_url($image_url, PHP_URL_SCHEME));

        if (!in_array($scheme, ['http', 'https'], true)) {
            return 'broken';
        }

        $file_path = $this->get_local_path($image_url);

        return $file_path !== '' && is_file($file_path) ? 'ok' : 'broken';
    }

    /**
     * Converts a URL on this site to a file path. The scheme and query string are ignored.
     *
     * @param string $url Absolute URL on this site.
     * @return string File path, or an empty string if the URL does not match a known folder or leaves it.
     */
    private function get_local_path($url) {
        $url_path = (string) wp_parse_url($url, PHP_URL_PATH);
        $uploads = wp_get_upload_dir();

        // The most specific folders come first
        $folders = [
            [$uploads['baseurl'], $uploads['basedir']],
            [content_url(), WP_CONTENT_DIR],
            [site_url(), ABSPATH],
            [home_url(), get_home_path()],
        ];

        foreach ($folders as list($folder_url, $folder_path)) {
            // A folder can be on another host, such as a CDN
            if ($this->is_external_url($folder_url)) {
                continue;
            }

            $prefix = trailingslashit((string) wp_parse_url($folder_url, PHP_URL_PATH));

            if (strpos($url_path, $prefix) === 0) {
                $relative_path = rawurldecode(substr($url_path, strlen($prefix)));

                // Never check files outside the folder
                if (strpos($relative_path, "\0") !== false || validate_file(wp_normalize_path($relative_path)) !== 0) {
                    return '';
                }

                return trailingslashit($folder_path) . $relative_path;
            }
        }

        return '';
    }

    /**
     * Checks if a URL is on another host. The scheme is ignored.
     *
     * @param string $url URL to check.
     * @return bool True if the URL has a host that is not a host of this site.
     */
    private function is_external_url($url) {
        $host = wp_parse_url($url, PHP_URL_HOST);

        if (empty($host)) {
            return false;
        }

        $site_hosts = [
            strtolower((string) wp_parse_url(site_url(), PHP_URL_HOST)),
            strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST)),
        ];

        return !in_array(strtolower($host), $site_hosts, true);
    }
}

// Initialize the plugin
new Broken_Image_Checker_By_SP();
