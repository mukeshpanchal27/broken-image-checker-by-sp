<?php
// Exit if accessed directly
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Clean up cached data related to the plugin
wp_cache_delete('broken_image_checker_posts');
