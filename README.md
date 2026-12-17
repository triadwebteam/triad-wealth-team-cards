# Triad Wealth Team Cards

Shows Triad Wealth Partners team members on advisor websites. Team data is managed once, on triadwealthpartners.com, and synced to every site running the plugin.

## How it works

One plugin, two modes (Settings → Triad Wealth Team → Advanced):

| Mode | Where | What it does |
|---|---|---|
| **Source** | triadwealthpartners.com | Reads the Pods `team_member` post type and publishes it at `/wp-json/twtc/v1/team`. Also holds the central disclosure text. |
| **Advisor site** (default) | every advisor site | Syncs from the source twice a day (plus **Sync now**), copies photos into the local media library, and renders the cards. |

### Source data (triadwealthpartners.com)

Managed in **Team Members** (Pods):

| Card field | Where it lives |
|---|---|
| Name (with credentials) | Post title, e.g. `Jane Doe, CFP®` |
| Job title | `job_title` field |
| Bio | Post content |
| Photo | Featured image |
| Group | `team_group` taxonomy (Planning, Investments, …); its `sort_order` field orders the groups |
| Order | The post's **Order** field (Page Attributes) |

Unpublishing or deleting a member removes them from every advisor site on the next sync, including their copied photo.

### Advisor sites

- **Settings → Triad Wealth Team**: choose everyone or only selected people (drag to reorder), set the default fields shown, turn the disclosures on or off, and set the firm name used in the disclosure.
- **Elementor**: add the **Triad Wealth Team** widget. It has three layout presets (grid, overlay, list) and full Style-tab controls, and can override the site defaults per widget.
- **Shortcode** for non-Elementor pages:

```
[triad_wealth_team layout="grid" columns="4" columns_tablet="2" columns_mobile="1"
  groups="planning,investments" show_groups="yes" show_bio="yes" cue="text_arrow" cue_text="View bio"]
```

Content can't be edited on advisor sites. It always matches Triad Wealth.

### Remote management (for the planned central dashboard)

All three routes require `manage_options`, e.g. an Application Password:

- `GET /wp-json/twtc/v1/config`: returns the site's settings, sync status, and available members.
- `POST /wp-json/twtc/v1/config`: accepts `selection`, `members`, `show_*`, and `firm_name`.
- `POST /wp-json/twtc/v1/sync`: syncs now.

## Releases and updates

1. Bump `Version:` and `TWTC_VERSION` in `triad-wealth-team-cards.php`.
2. Commit, then tag and push: `git tag v0.2.0 && git push --tags`.
3. GitHub Actions builds `triad-wealth-team-cards.zip` and attaches it to the release.

Sites then see the update in **Plugins** (checked every 6 hours, or at once with *Check again* on Dashboard → Updates). The repo is public, so no token is needed: the plugin reads the latest version from the `releases/latest` redirect and downloads the release zip directly, without the rate-limited GitHub API.
