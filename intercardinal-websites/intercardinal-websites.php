<?php
/**
 * Plugin Name:       Intercardinal Websites
 * Description:       Site tools from Intercardinal Web Design: keeps the staging copy of a site hidden from search engines while the live site stays visible, even after a database push. Updates itself from GitHub releases.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Intercardinal Web Design
 * Author URI:        https://intercardinal.ca
 * License:           GPL-2.0-or-later
 * Text Domain:       intercardinal-websites
 * Update URI:        https://github.com/DevThomasF/intercardinal-websites-plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ICW_VERSION', '1.0.1');
define('ICW_FILE', __FILE__);
define('ICW_DIR', plugin_dir_path(__FILE__));
define('ICW_URL', plugin_dir_url(__FILE__));
define('ICW_OPTION', 'icw_settings');

require_once ICW_DIR . 'includes/settings.php';
require_once ICW_DIR . 'includes/staging-noindex.php';
require_once ICW_DIR . 'includes/updater.php';

/** The plugin's saved settings, with defaults for anything not saved yet. */
function icw_settings() {
    $saved = get_option(ICW_OPTION, []);
    return wp_parse_args(is_array($saved) ? $saved : [], [
        'enabled'     => 1, // sites saved before the toggle existed keep the behaviour they had
        'live_url'    => '',
        'staging_url' => '',
        'live_fp'     => '',
        'staging_fp'  => '',
    ]);
}

/**
 * A fingerprint of a host name.
 *
 * A host's "push to live" search-replaces the staging domain for the live one everywhere in the database,
 * this plugin's own settings included. That left the live site's saved staging URL pointing at the live
 * domain, so the live site matched "staging" and hid itself from search engines - the exact failure this
 * plugin exists to prevent. A hash of the host survives that rewrite untouched, so it, not the URL text,
 * is what the environment is matched on.
 */
function icw_fingerprint($host) {
    $host = (string) $host;
    return $host === '' ? '' : hash('sha256', 'intercardinal-websites|' . $host);
}

/** Host name of a URL in lower case, without a leading "www." (empty string if there is none). */
function icw_host($url) {
    $host = strtolower((string) wp_parse_url((string) $url, PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(icw_settings_url()) . '">'
        . esc_html__('Settings', 'intercardinal-websites') . '</a>');
    return $links;
});
