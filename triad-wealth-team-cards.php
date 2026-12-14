<?php
/**
 * Plugin Name:       Triad Wealth Team Cards
 * Plugin URI:        https://github.com/triadwebteam/triad-wealth-team-cards
 * Description:       Shows Triad Wealth Partners team members on advisor websites. Team data is managed centrally on triadwealthpartners.com and synced to each site.
 * Version:           0.1.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Triad Partners
 * License:           GPL-2.0-or-later
 * Text Domain:       triad-wealth-team-cards
 * Update URI:        https://github.com/triadwebteam/triad-wealth-team-cards
 */

defined( 'ABSPATH' ) || exit;

define( 'TWTC_VERSION', '0.1.1' );
define( 'TWTC_FILE', __FILE__ );
define( 'TWTC_DIR', plugin_dir_path( __FILE__ ) );
define( 'TWTC_URL', plugin_dir_url( __FILE__ ) );
define( 'TWTC_REPO', 'triadwebteam/triad-wealth-team-cards' );

require_once TWTC_DIR . 'includes/class-settings.php';
require_once TWTC_DIR . 'includes/class-repository.php';
require_once TWTC_DIR . 'includes/class-source.php';
require_once TWTC_DIR . 'includes/class-sync.php';
require_once TWTC_DIR . 'includes/class-renderer.php';
require_once TWTC_DIR . 'includes/class-shortcode.php';
require_once TWTC_DIR . 'includes/class-admin.php';
require_once TWTC_DIR . 'includes/class-rest-config.php';
require_once TWTC_DIR . 'includes/class-updater.php';
require_once TWTC_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'TWTC\\Sync', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TWTC\\Sync', 'deactivate' ) );

TWTC\Plugin::boot();
