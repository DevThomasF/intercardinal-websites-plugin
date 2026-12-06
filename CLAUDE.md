# Intercardinal Websites (WordPress plugin)

Thomas's own plugin for Intercardinal Web Design client sites. Not on WordPress.org.
Repo: https://github.com/DevThomasF/intercardinal-websites-plugin (push over SSH; `gh` is not installed here).

## What it does
- Top-level admin menu "Intercardinal" (right under Bricks, position 2.1) with the flat white compass icon.
- Staging search visibility: Live URL + Staging URL settings. On the staging host, `blog_public` is forced to 0
  (plus an X-Robots-Tag header); on the live host it's forced to 1; anywhere else Settings > Reading applies.
  Reason: Cloudways "push to live" copies the database, which once carried staging's noindex to live.
- Updates itself from GitHub releases (includes/updater.php) and has auto-updates switched on.

## Branding
- Copper compass only (assets/compass-copper.png); the white compass (assets/compass-white-flat.png) only on dark
  backgrounds (admin sidebar, admin bar). The teal compass is retired - never use it.
- Only websites@intercardinal.ca may appear as a contact email.

## Pushing and releasing (standing permission from Thomas, 2026-12-05)
- Commit freely and push to `main` in THIS repo when work is done. A push to main deploys nothing.
- A RELEASE goes out to every client site automatically within about 12 hours. Only release when Thomas asks.
  To release:
  1. Bump the version in BOTH the plugin header `Version:` and `ICW_VERSION` (semver), and add a CHANGELOG.md entry.
  2. `./bin/check-version.sh` and `./bin/build.sh` must pass.
  3. Commit, then `git tag -a vX.Y.Z -m "<release notes, plain sentences>"` and `git push origin main --follow-tags`.
  4. The Release workflow checks the tag matches the version, builds intercardinal-websites.zip and publishes the
     release (notes come from the tag message). Check it at https://github.com/DevThomasF/intercardinal-websites-plugin/releases
- Never move or delete a published tag; fix forward with a new version.

## Rules for the code
- The zip's top folder must stay `intercardinal-websites/` or updates install into a new folder.
- The `Update URI` header must stay https://github.com/DevThomasF/intercardinal-websites-plugin (the updater hooks
  `update_plugins_github.com` and checks the plugin file, so other GitHub-updated plugins aren't affected).
- Everything escaped and capability-checked (manage_options); settings through the Settings API.
- No PHP here locally: lint on a site with token_get_all(..., TOKEN_PARSE) via Novamira, or in CI.
- Avoid features other plugins on client sites already cover (Solid Security, WP Health, FluentSMTP, Breeze,
  UpdraftPlus, SEOPress).

## Ideas discussed, not built yet (2026-12-05)
1. Staging safety: stop or redirect outgoing email on staging; pause scheduled backups (UpdraftPlus) and cron jobs.
2. Post-push check on live: warn about leftover staging URLs in options, posts and Bricks data.
3. Client dashboard panel (logo, websites@intercardinal.ca, phone, care plan).
4. Branded login page and admin footer. 5. Simplified admin for non-admin client roles. 6. Coming-soon / maintenance mode.
