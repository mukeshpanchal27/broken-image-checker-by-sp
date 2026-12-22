<?php
/*
Plugin Name: Broken Image Checker (Find Internal or External Broken Images)
Description: Detects broken images across your WordPress site and provides a report with post/page URLs.
Version: 1.1
Author: WPEasyTools
Author URI: https://wpeasytools.com/
License: GPLv2 or later
Text Domain: broken-image-checker-by-sp
*/

if (!defined('ABSPATH')) exit; // Exit if accessed directly

class BrokenImageChecker {

    public function __construct() {
        // Add admin menu
        add_action('admin_menu', [$this, 'add_admin_menu']);
		add_action('admin_post_export_broken_images', [$this, 'export_broken_images']);
    }

    public function add_admin_menu() {
        add_menu_page(
            'Broken Image Checker',
            'Broken Image Checker',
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
        echo '<h1>Broken Image Checker</h1>';
        echo '<p>Click the button below to scan your site for broken images.</p>';
        echo '<form method="post" action="">';
        wp_nonce_field('check_broken_images_action', 'check_broken_images_nonce');
        echo '<input type="submit" name="check_broken_images" class="button-primary" value="Scan for Broken Images">';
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

		header('Content-Type: text/csv');
		header('Content-Disposition: attachment; filename="broken-images.csv"');
		$output = fopen('php://output', 'w');

		fputcsv($output, ['Post Title', 'Post URL', 'Broken Image URL']);

		// Retrieve posts from cache
		$cache_key = 'broken_image_checker_posts';
		$posts = wp_cache_get($cache_key);

		if ($posts === false) {
			$posts = get_posts([
				'post_type'      => ['post', 'page'],
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			]);
		}

		foreach ($posts as $post) {
			preg_match_all('/<img[^>]+src="([^">]+)"/', $post->post_content, $matches);
			if (!empty($matches[1])) {
				foreach ($matches[1] as $image_url) {
					$file_path = str_replace(site_url(), ABSPATH, $image_url);
					if (!file_exists($file_path)) {
						fputcsv($output, [$post->post_title, get_permalink($post->ID), $image_url]);
					}
				}
			}
		}
		fclose($output); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}


    public function check_broken_images() {
        // Attempt to retrieve cached data
        $cache_key = 'broken_image_checker_posts';
        $posts = wp_cache_get($cache_key);

        if ($posts === false) {
            // Use get_posts() to retrieve all published posts and pages
            $posts = get_posts([
                'post_type'      => ['post', 'page'],
                'post_status'    => 'publish',
                'posts_per_page' => -1, // Get all posts
            ]);

            // Cache the results
            wp_cache_set($cache_key, $posts, '', 3600); // Cache for 1 hour
        }

        $broken_images = [];

        foreach ($posts as $post) {
            // Find all images in the content
            preg_match_all('/<img[^>]+src="([^">]+)"/', $post->post_content, $matches);

            if (!empty($matches[1])) {
                foreach ($matches[1] as $image_url) {
                    $file_path = str_replace(site_url(), ABSPATH, $image_url);

                    // Check if the file exists
                    if (!file_exists($file_path)) {
                        $broken_images[] = [
                            'post_id' => $post->ID,
                            'post_title' => $post->post_title,
                            'image_url' => $image_url,
                            'post_url' => get_permalink($post->ID)
                        ];
                    }
                }
            }
        }

        if (!empty($broken_images)) {
			
			// Export Button
			echo '<div style="text-align: right; margin-bottom: 10px;">';
			echo '<a href="' . esc_url(admin_url('admin-post.php?action=export_broken_images')) . '" class="button button-secondary">Export to CSV</a>';
			echo '</div>';
            echo '<h2>Broken Images Found:</h2>';
            echo '<table class="widefat fixed">';
            echo '<thead><tr><th>Post Title</th><th>Post URL</th><th>Broken Image URL</th></tr></thead>';
            echo '<tbody>';

            foreach ($broken_images as $image) {
                echo '<tr>';
                echo '<td>' . esc_html($image['post_title']) . '</td>';
                echo '<td><a href="' . esc_url($image['post_url']) . '" target="_blank">' . esc_url($image['post_url']) . '</a></td>';
                echo '<td>' . esc_url($image['image_url']) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        } else {
            echo '<p>No broken images found!</p>';
        }
    }
}

// Initialize the plugin
new BrokenImageChecker();
