<?php
/**
 * Updates from GitHub releases.
 *
 * The plugin isn't on WordPress.org. Its "Update URI" header points at the GitHub repository, so WordPress asks this
 * file (through the update_plugins_github.com filter) whether a newer version exists. A newer version is the latest
 * GitHub release whose tag (v1.2.3) is above the installed version and which has intercardinal-websites.zip attached.
 * Auto-updates are switched on for this plugin, so sites install a new release on WordPress's next update run
 * (about twice a day). To check GitHub straight away, use "Check for updates" on the plugin's settings page or
 * Dashboard > Updates > "Check again"; both clear the cache below before asking.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ICW_REPO', 'DevThomasF/intercardinal-websites-plugin');
define('ICW_ZIP', 'intercardinal-websites.zip');

/** The latest release as ['version', 'package', 'url', 'notes', 'published'], or null. Cached for 6 hours. */
function icw_latest_release() {
    $cached = get_site_transient('icw_latest_release');
    if (is_array($cached)) {
        return $cached['version'] ? $cached : null;
    }

    $res = wp_remote_get('https://api.github.com/repos/' . ICW_REPO . '/releases/latest', [
        'timeout' => 10,
        'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'Intercardinal-Websites/' . ICW_VERSION],
    ]);
    $release = null;
    if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200) {
        $data = json_decode(wp_remote_retrieve_body($res), true);
        foreach ((array) ($data['assets'] ?? []) as $asset) {
            if (($asset['name'] ?? '') === ICW_ZIP && !empty($asset['browser_download_url'])) {
                $release = [
                    'version'   => ltrim((string) $data['tag_name'], 'vV'),
                    'package'   => $asset['browser_download_url'],
                    'url'       => (string) ($data['html_url'] ?? 'https://github.com/' . ICW_REPO),
                    'notes'     => (string) ($data['body'] ?? ''),
                    'published' => (string) ($data['published_at'] ?? ''),
                ];
                break;
            }
        }
    }
    // A failed check is remembered for an hour so an outage doesn't slow down every admin page
    set_site_transient('icw_latest_release', $release ?: ['version' => ''], $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS);
    return $release;
}

add_filter('update_plugins_github.com', function ($update, $plugin_data, $plugin_file) {
    if ($plugin_file !== plugin_basename(ICW_FILE)) {
        return $update;
    }
    $release = icw_latest_release();
    if (!$release) {
        return $update;
    }
    return [
        'id'      => 'github.com/' . ICW_REPO,
        'slug'    => 'intercardinal-websites',
        'plugin'  => $plugin_file,
        'version' => $release['version'],
        'url'     => $release['url'],
        'package' => $release['package'],
        'icons'   => ['1x' => ICW_URL . 'assets/compass-copper.png'],
    ];
}, 10, 3);

// "View details" in the Plugins list and on Dashboard > Updates
add_filter('plugins_api', function ($result, $action, $args) {
    if ($action !== 'plugin_information' || ($args->slug ?? '') !== 'intercardinal-websites') {
        return $result;
    }
    $release = icw_latest_release();
    $version = $release ? $release['version'] : ICW_VERSION;
    $notes   = $release && $release['notes'] !== '' ? wpautop(esc_html($release['notes'])) : '<p>' . esc_html__('No release notes.', 'intercardinal-websites') . '</p>';
    return (object) [
        'name'          => 'Intercardinal Websites',
        'slug'          => 'intercardinal-websites',
        'version'       => $version,
        'author'        => '<a href="https://intercardinal.ca">Intercardinal Web Design</a>',
        'homepage'      => 'https://github.com/' . ICW_REPO,
        'last_updated'  => $release['published'] ?? '',
        'download_link' => $release['package'] ?? '',
        'sections'      => ['changelog' => $notes],
    ];
}, 10, 3);

// Install new releases automatically
add_filter('auto_update_plugin', function ($update, $item) {
    return (isset($item->plugin) && $item->plugin === plugin_basename(ICW_FILE)) ? true : $update;
}, 10, 2);

// Dashboard > Updates > "Check again" also asks GitHub again
add_action('load-update-core.php', function () {
    if (!empty($_GET['force-check'])) {
        delete_site_transient('icw_latest_release');
    }
});

/**
 * Asks GitHub for the latest release now, ignoring the cache, and has WordPress rebuild its own plugin update
 * list so the answer shows everywhere at once (this page, the Plugins list, Dashboard > Updates).
 * Returns the release as icw_latest_release() does, or null when GitHub couldn't be reached.
 */
function icw_force_update_check() {
    delete_site_transient('icw_latest_release');
    delete_site_transient('update_plugins');
    wp_update_plugins();
    return icw_latest_release();
}

// The "Check for updates" button on the settings page
add_action('admin_post_icw_check_updates', function () {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You don’t have permission to check for updates.', 'intercardinal-websites'), '', ['response' => 403]);
    }
    check_admin_referer('icw_check_updates');

    $release = icw_force_update_check();
    if (!$release) {
        $result = 'failed';
    } elseif (version_compare($release['version'], ICW_VERSION, '>')) {
        $result = 'update';
    } else {
        $result = 'current';
    }

    wp_safe_redirect(add_query_arg([
        'icw_checked' => $result,
        'icw_latest'  => $release ? $release['version'] : '',
    ], icw_settings_url()));
    exit;
});

/** Shows what the last press of "Check for updates" found. */
function icw_update_check_notice() {
    $result = isset($_GET['icw_checked']) ? sanitize_key(wp_unslash($_GET['icw_checked'])) : '';
    if (!in_array($result, ['update', 'current', 'failed'], true)) {
        return;
    }

    if ($result === 'update') {
        $latest = isset($_GET['icw_latest']) ? preg_replace('/[^0-9.]/', '', (string) wp_unslash($_GET['icw_latest'])) : '';
        $class   = 'notice-warning';
        $message = sprintf(
            /* translators: 1: version number, 2: link to Dashboard > Updates */
            esc_html__('Intercardinal Websites %1$s is available. It installs by itself within about half a day, or you can install it now from %2$s.', 'intercardinal-websites'),
            '<strong>' . esc_html($latest) . '</strong>',
            '<a href="' . esc_url(admin_url('update-core.php')) . '">'
                . esc_html__('Dashboard > Updates', 'intercardinal-websites') . '</a>'
        );
    } elseif ($result === 'current') {
        $class   = 'notice-success';
        $message = sprintf(
            /* translators: %s: version number */
            esc_html__('Intercardinal Websites %s is the newest release, so this site is up to date.', 'intercardinal-websites'),
            '<strong>' . esc_html(ICW_VERSION) . '</strong>'
        );
    } else {
        $class   = 'notice-error';
        $message = esc_html__('Couldn’t reach GitHub to check for updates. Try again in a minute.', 'intercardinal-websites');
    }

    printf('<div class="notice %s is-dismissible"><p>%s</p></div>', esc_attr($class), wp_kses_post($message));
}

/** The Updates part of the settings page: the installed version, how updates arrive, and a button to check now. */
function icw_render_update_section() {
    ?>
    <h2><?php esc_html_e('Updates', 'intercardinal-websites'); ?></h2>
    <p>
        <?php printf(
            /* translators: %s: version number */
            esc_html__('This site is running version %s. New releases install on their own: WordPress asks GitHub about twice a day and installs anything newer.', 'intercardinal-websites'),
            '<strong>' . esc_html(ICW_VERSION) . '</strong>'
        ); ?>
    </p>
    <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
        <input type="hidden" name="action" value="icw_check_updates">
        <?php
        wp_nonce_field('icw_check_updates');
        submit_button(__('Check for updates', 'intercardinal-websites'), 'secondary', 'icw_check', false);
        ?>
    </form>
    <?php
}
