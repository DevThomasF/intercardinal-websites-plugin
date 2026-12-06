<?php
/**
 * Intercardinal (top-level admin menu) > Intercardinal Websites settings page
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    // Its own menu in the top section, right under Bricks (Bricks uses position 2; without Bricks it sits under
    // Dashboard), with the white Intercardinal compass as the icon (styled in icw_admin_css)
    add_menu_page(
        __('Intercardinal Websites', 'intercardinal-websites'),
        __('Intercardinal', 'intercardinal-websites'),
        'manage_options',
        'intercardinal-websites',
        'icw_render_settings_page',
        'none',
        '2.1'
    );
});

/** URL of the plugin's settings page. */
function icw_settings_url() {
    return admin_url('admin.php?page=intercardinal-websites');
}

// Menu icon on every admin page; header styles on the plugin's own page. WordPress only recolours single-colour
// icons, so the compass is a background image. It stays at full opacity: WordPress dims image icons to .6, which
// left the compass looking faded next to the dashicons.
add_action('admin_head', 'icw_admin_css');
function icw_admin_css() {
    $white = esc_url(ICW_URL . 'assets/compass-white-flat.png');
    echo '<style>
#adminmenu .toplevel_page_intercardinal-websites div.wp-menu-image{background:url(' . $white . ') center/20px 20px no-repeat;opacity:1}
#adminmenu .toplevel_page_intercardinal-websites div.wp-menu-image:before{display:none}
.icw-header{display:flex;align-items:center;gap:14px;margin:18px 0 6px}
.icw-header img{width:52px;height:52px}
.icw-header h1{margin:0;padding:0;font-size:23px;line-height:1.2}
.icw-header p{margin:2px 0 0;color:#646970}
.icw-status{display:inline-block;padding:8px 12px;border-radius:6px;background:#fff;border:1px solid #dcdcde;margin:10px 0 4px}
.icw-status strong{color:#9a4724}
.icw-row-off th,.icw-row-off td{opacity:.5}
</style>';
}

add_action('admin_init', function () {
    register_setting('icw_settings_group', ICW_OPTION, [
        'type'              => 'array',
        'sanitize_callback' => 'icw_sanitize_settings',
        'default'           => [],
    ]);

    add_settings_section('icw_visibility', __('Staging search visibility', 'intercardinal-websites'), function () {
        echo '<p>' . esc_html__('The staging URL is always hidden from search engines and the live URL is always visible, whatever Settings > Reading says. This keeps both correct after a push copies the database from one to the other.', 'intercardinal-websites') . '</p>';
    }, 'intercardinal-websites');

    add_settings_field('enabled', __('Staging search visibility', 'intercardinal-websites'), function () {
        $s = icw_settings();
        printf(
            '<label><input type="checkbox" name="%1$s[enabled]" id="icw_enabled" value="1"%2$s> %3$s</label>',
            esc_attr(ICW_OPTION),
            checked(!empty($s['enabled']), true, false),
            esc_html__('Decide search visibility from the address the site is running on', 'intercardinal-websites')
        );
        echo '<p class="description">' . esc_html__('Switched off, the two URLs below are ignored and Settings > Reading applies everywhere, as on any other site.', 'intercardinal-websites') . '</p>';
    }, 'intercardinal-websites', 'icw_visibility');

    // The URL rows follow the toggle: switched off they are disabled and dimmed, here and again in the browser
    $off = empty(icw_settings()['enabled']);
    foreach (['live_url' => __('Live site URL', 'intercardinal-websites'),
              'staging_url' => __('Staging site URL', 'intercardinal-websites')] as $key => $label) {
        add_settings_field($key, $label, function () use ($key, $off) {
            $s = icw_settings();
            printf('<input type="url" class="regular-text code" name="%1$s[%2$s]" id="icw_%2$s" value="%3$s" placeholder="https://"%4$s>',
                esc_attr(ICW_OPTION), esc_attr($key), esc_attr($s[$key]), $off ? ' disabled' : '');
        }, 'intercardinal-websites', 'icw_visibility', [
            'label_for' => 'icw_' . $key,
            'class'     => 'icw-url-row' . ($off ? ' icw-row-off' : ''),
        ]);
    }
});

function icw_sanitize_settings($input) {
    $input = is_array($input) ? $input : [];
    $out   = icw_settings();
    $out['enabled'] = empty($input['enabled']) ? 0 : 1;
    foreach (['live_url', 'staging_url'] as $key) {
        // A disabled input posts nothing, so only a field that was actually sent replaces what's saved.
        // Otherwise saving with the toggle off would wipe both URLs.
        if (!array_key_exists($key, $input)) {
            continue;
        }
        $url = esc_url_raw(trim((string) $input[$key]), ['http', 'https']);
        $out[$key] = untrailingslashit($url);
    }
    if ($out['live_url'] !== '' && icw_host($out['live_url']) === icw_host($out['staging_url'])) {
        add_settings_error(ICW_OPTION, 'icw_same_host',
            __('The live and staging URLs can’t be the same site. The staging URL was cleared.', 'intercardinal-websites'));
        $out['staging_url'] = '';
    }
    // Saved beside the URLs, and matched on in place of them: a database push rewrites the text, not the hash.
    $out['live_fp']    = icw_fingerprint(icw_host($out['live_url']));
    $out['staging_fp'] = icw_fingerprint(icw_host($out['staging_url']));
    return $out;
}

/**
 * Settings saved before fingerprints existed get them once.
 *
 * Not when the two hosts already match: that means a push has rewritten one into the other, and baking
 * that in would leave the live site looking like staging for good. Those are left for the notice below
 * to report, so the staging URL is typed in again.
 */
add_action('admin_init', function () {
    $s = icw_settings();
    if ($s['live_fp'] !== '' || $s['staging_fp'] !== '') {
        return;
    }
    if ($s['live_url'] === '' && $s['staging_url'] === '') {
        return;
    }
    $live  = icw_host($s['live_url']);
    $stage = icw_host($s['staging_url']);
    if ($stage !== '' && $stage === $live) {
        return;
    }
    $s['live_fp']    = icw_fingerprint($live);
    $s['staging_fp'] = icw_fingerprint($stage);
    update_option(ICW_OPTION, $s);
});

/** Says so, loudly, when a database push has rewritten the saved staging URL. */
add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    $s     = icw_settings();
    $live  = icw_host($s['live_url']);
    $stage = icw_host($s['staging_url']);
    if ($stage === '') {
        return;
    }
    $rewritten = ($stage === $live)
        || ($s['staging_fp'] !== '' && !hash_equals($s['staging_fp'], icw_fingerprint($stage)));
    if (!$rewritten) {
        return;
    }
    printf(
        '<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
        esc_html__('Intercardinal Websites: the saved staging URL looks like it was rewritten by a database push, so it no longer names the staging site. Search visibility is still being decided correctly, but type the staging URL in again to clear this.', 'intercardinal-websites'),
        esc_url(icw_settings_url()),
        esc_html__('Intercardinal Websites settings', 'intercardinal-websites')
    );
});

function icw_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $env     = icw_environment();
    $enabled = !empty(icw_settings()['enabled']);
    ?>
    <div class="wrap">
        <div class="icw-header">
            <img src="<?php echo esc_url(ICW_URL . 'assets/compass-copper.png'); ?>" alt="">
            <div>
                <h1><?php esc_html_e('Intercardinal Websites', 'intercardinal-websites'); ?></h1>
                <p><?php esc_html_e('Site tools from Intercardinal Web Design', 'intercardinal-websites'); ?></p>
            </div>
        </div>
        <hr class="wp-header-end">
        <?php
        // This is a top-level menu page, so neither the save errors nor the update-check result print themselves
        settings_errors(ICW_OPTION);
        icw_update_check_notice();
        ?>
        <p class="icw-status">
            <?php esc_html_e('This site is running at', 'intercardinal-websites'); ?>
            <code><?php echo esc_html(home_url()); ?></code>.
            <strong><?php
                if (!$enabled) {
                    esc_html_e('Staging search visibility is switched off, so Settings > Reading applies.', 'intercardinal-websites');
                } elseif ($env === 'staging') {
                    esc_html_e('It matches the staging URL, so it is hidden from search engines.', 'intercardinal-websites');
                } elseif ($env === 'live') {
                    esc_html_e('It matches the live URL, so it is visible to search engines.', 'intercardinal-websites');
                } else {
                    esc_html_e('It matches neither URL, so Settings > Reading applies.', 'intercardinal-websites');
                }
            ?></strong>
        </p>
        <form action="options.php" method="post">
            <?php
            settings_fields('icw_settings_group');
            do_settings_sections('intercardinal-websites');
            submit_button();
            ?>
        </form>
        <hr>
        <?php
        icw_render_update_section();
        // Follow the toggle without a reload. The fields are disabled server-side too, so this is only the
        // live version of what the page already renders.
        wp_print_inline_script_tag(
            '(function(){' .
            'var t=document.getElementById("icw_enabled");if(!t)return;' .
            'var rows=[].slice.call(document.querySelectorAll("tr.icw-url-row"));' .
            'function sync(){rows.forEach(function(r){' .
            'var i=r.querySelector("input");if(i){i.disabled=!t.checked;}' .
            'r.classList.toggle("icw-row-off",!t.checked);' .
            '});}' .
            't.addEventListener("change",sync);sync();' .
            '})();'
        );
        ?>
    </div>
    <?php
}
