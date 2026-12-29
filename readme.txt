=== Broken Image Checker (Find Internal or External Broken Images) ===
Contributors: wpeasytools, mukesh27
Tags: broken images, broken image checker, find broken image, broken image finder, check broken images
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Detect broken internal images and list external images across your WordPress site.

== Description ==
The **Broken Image Checker** plugin by [WPEasyTools](https://wpeasytools.com/) is one of the [best SEO plugin](https://www.wpressblog.com/best-seo-plugins-for-wordpress-websites/) that scans your WordPress site for broken images and provides a detailed report with the associated post or page URLs.

### Features:
- Scans posts and pages for broken images.
- Displays a list of broken images along with their URLs and associated content.
- Checks internal images.
- Lists external images separately. The plugin does not check if external images work.
- Lightweight and easy to use.
- Export report in csv format.

== Installation ==
1. Upload the `broken-image-checker-by-sp` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to "Broken Image Checker" in the admin menu to start scanning for broken images.

== Frequently Asked Questions ==
= Does this plugin fix broken images? =
No, this plugin only detects broken images and reports them. You will need to fix the images manually.

= Does the plugin check external images? =
No. The plugin lists images on other websites as "External (not checked)".

= Does the plugin scan custom post types? =
Currently, the plugin only scans standard posts and pages.

= How can I clean up the plugin data after uninstalling? =
There is nothing to clean up. The plugin does not save any data.

== Screenshots ==
1. Report with broken images and external images.

== Changelog ==

= 1.3 =
* Images with and without "www." in the address now belong to the same site. Missing images are reported as broken and not as external.
* Images on another port are now listed as external.
* If the uploads folder has a CDN address, images with an existing local file are no longer listed as external.
* The CSV export now has a UTF-8 marker, which helps Excel show accented letters.
* The plugin author is now mukesh27.

= 1.2 =
* Requires WordPress 7.0 or later.
* External images are now listed separately as "External (not checked)" and not as broken.
* Working local images are no longer reported as broken because of a different scheme, a relative address, a query string or encoded characters.
* The scan now finds images with single quotes around the address, and always checks the `src` address.
* The scan now always uses current content.
* The scan uses less memory on large sites.
* The CSV export has a new "Status" column.
* Security: the scan only checks files inside the WordPress folders.
* Security: the CSV export escapes spreadsheet formulas and needs a valid nonce.
* All text can now be translated.
* Fixed a possible conflict with other plugins that use the same class name.

= 1.1 =
* Added export report functionality.

= 1.0 =
* Initial release with functionality to detect broken images.

== Upgrade Notice ==

= 1.3 =
Corrects results for "www" addresses and CDN images. The scan can now report more broken images, because some were listed as external before.

= 1.2 =
Fixes many wrong results and improves security. Requires WordPress 7.0 or later.

== License ==
This plugin is licensed under the GPLv2 or later. See the included LICENSE file for more details.
