<?php
/**
 * Staging search visibility.
 *
 * A host's "push to live" copies the whole database, including Settings > Reading > "Discourage search
 * engines", so the live site can end up hidden from Google (or staging visible). This decides it from the
 * address the site is running on instead:
 *   - on the staging URL: always hidden from search engines (noindex meta tag, X-Robots-Tag header, robots.txt)
 *   - on the live URL:    always visible
 *   - anywhere else, with no URLs saved, or with the toggle off: Settings > Reading applies as normal
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 'staging' from WP_ENVIRONMENT_TYPE, or '' when it doesn't say so.
 *
 * Only a declared non-production environment is acted on. The constant lives in wp-config.php or the server
 * environment, where a database copy can't reach it, but some hosts set it to "production" everywhere; acting
 * on that would expose a staging site, so production is left to the URL check below. This can only ever add
 * protection, never remove it.
 */
function icw_declared_staging() {
    $type = '';
    if (defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE) {
        $type = (string) WP_ENVIRONMENT_TYPE;
    } elseif (getenv('WP_ENVIRONMENT_TYPE')) {
        $type = (string) getenv('WP_ENVIRONMENT_TYPE');
    }
    return in_array(strtolower($type), ['staging', 'development', 'local'], true) ? 'staging' : '';
}

/** 'staging', 'live' or '' for the site this request is running on. */
function icw_environment() {
    static $env = null;
    if ($env !== null) {
        return $env;
    }
    $s   = icw_settings();
    $env = '';
    if (empty($s['enabled'])) {
        return $env; // switched off: Settings > Reading applies, as on any other site
    }

    if (icw_declared_staging() === 'staging') {
        $env = 'staging';
        return $env;
    }

    $here = icw_host(get_option('home'));
    if ($here === '') {
        return $env;
    }
    $here_fp = icw_fingerprint($here);

    // Fingerprints are authoritative: a search-replace rewrites the URL text but can't touch these.
    if ($s['staging_fp'] !== '' || $s['live_fp'] !== '') {
        if ($s['staging_fp'] !== '' && hash_equals($s['staging_fp'], $here_fp)) {
            $env = 'staging';
        } elseif ($s['live_fp'] !== '' && hash_equals($s['live_fp'], $here_fp)) {
            $env = 'live';
        }
        return $env;
    }

    // Settings saved before fingerprints existed. Two identical hosts is the signature of a push having
    // rewritten one into the other: never read that as staging, or a live site hides itself from search.
    $live_host  = icw_host($s['live_url']);
    $stage_host = icw_host($s['staging_url']);
    if ($stage_host !== '' && $stage_host === $live_host) {
        $env = ($here === $live_host) ? 'live' : '';
        return $env;
    }
    if ($stage_host !== '' && $here === $stage_host) {
        $env = 'staging';
    } elseif ($live_host !== '' && $here === $live_host) {
        $env = 'live';
    }
    return $env;
}

// WordPress, SEO plugins and robots.txt all read this setting, so overriding it covers them together.
add_filter('pre_option_blog_public', function ($value) {
    switch (icw_environment()) {
        case 'staging':
            return '0';
        case 'live':
            return '1';
        default:
            return $value; // false: use the saved setting
    }
});

// Also cover files that have no meta tag (PDFs, images) on staging.
add_action('send_headers', function () {
    if (icw_environment() === 'staging' && !headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow', true);
    }
});

// Explain on Settings > Reading why the checkbox can't be changed here.
add_action('admin_notices', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'options-reading' || icw_environment() === '') {
        return;
    }
    $msg = icw_environment() === 'staging'
        ? __('This is the staging site, so Intercardinal Websites keeps it hidden from search engines. The "Search engine visibility" setting below has no effect here.', 'intercardinal-websites')
        : __('This is the live site, so Intercardinal Websites keeps it visible to search engines. The "Search engine visibility" setting below has no effect here.', 'intercardinal-websites');
    $link = icw_settings_url();
    printf('<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
        esc_html($msg), esc_url($link), esc_html__('Intercardinal Websites settings', 'intercardinal-websites'));
});

// A clear marker in the admin bar so nobody mistakes staging for live.
add_action('admin_bar_menu', function ($bar) {
    if (icw_environment() !== 'staging' || !current_user_can('manage_options')) {
        return;
    }
    $bar->add_node([
        'id'    => 'icw-staging',
        'title' => esc_html__('Staging · hidden from search', 'intercardinal-websites'),
        'href'  => icw_settings_url(),
        'meta'  => ['title' => esc_attr__('Intercardinal Websites: this is the staging site', 'intercardinal-websites')],
    ]);
}, 100);

add_action('admin_head', 'icw_admin_bar_style');
add_action('wp_head', 'icw_admin_bar_style');
function icw_admin_bar_style() {
    if (icw_environment() === 'staging' && is_admin_bar_showing()) {
        $white = esc_url(ICW_URL . 'assets/compass-white-flat.png');
        echo '<style>#wpadminbar #wp-admin-bar-icw-staging > .ab-item{background:#9a4724;color:#fff;padding-left:32px;'
            . 'background-image:url(' . $white . ');background-repeat:no-repeat;background-position:8px center;background-size:18px}</style>';
    }
}
