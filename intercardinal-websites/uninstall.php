<?php
// Deleting the plugin removes its settings.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
delete_option('icw_settings');
delete_site_transient('icw_latest_release');
