# Changelog

## 1.0.1
- Fixed: a push to live rewrote the saved staging URL to the live domain (the host search-replaces the staging
  domain across the whole database, this plugin's settings included), after which the live site matched "staging"
  and hid itself from search engines - the very thing the plugin is meant to prevent. The environment is now
  matched on a hash of each host, which a search-replace cannot rewrite, and two identical hosts are never read
  as staging. A warning appears when a push has rewritten the field.
- WP_ENVIRONMENT_TYPE set to staging, development or local now marks the site as staging on its own. It is only
  read when it says non-production, so a host that sets it to production everywhere can't expose a staging site.

## 1.0.0
- Intercardinal admin menu (under Bricks) with the white compass icon, and a settings page with the copper compass.
- Staging search visibility: the staging URL is always hidden from search engines and the live URL always visible,
  whatever Settings > Reading says, so a database push can't hide the live site. A toggle switches the whole
  feature off, and disables the two URL fields when it is off.
- Staging badge in the admin bar.
- "Check for updates" button on the settings page, so a new release can be picked up without waiting for
  WordPress's twice-daily check.
- Updates itself automatically from GitHub releases.
