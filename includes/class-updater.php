<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Updates from GitHub releases (triadwebteam/triad-wealth-team-cards, public).
 *
 * Uses the core `update_plugins_{hostname}` filter enabled by the plugin's
 * "Update URI" header. Each release must carry a triad-wealth-team-cards.zip
 * asset (built by .github/workflows/release.yml on a v* tag).
 *
 * No token and no GitHub API: the latest version is read from where
 * github.com/<repo>/releases/latest redirects, and the zip comes from the
 * public download URL. The API allows only 60 anonymous calls an hour per
 * IP, which sites sharing a host's IP would use up.
 */
final class Updater {

	const SLUG      = 'triad-wealth-team-cards';
	const ASSET     = 'triad-wealth-team-cards.zip';
	const TRANSIENT = 'twtc_latest_release';

	public static function init(): void {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_flush' ) );
		add_action( 'upgrader_process_complete', static fn() => delete_site_transient( self::TRANSIENT ) );
	}

	public static function maybe_flush(): void {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_site_transient( self::TRANSIENT );
		}
	}

	/**
	 * @return array|null { version, package, url }
	 */
	public static function latest(): ?array {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached['version'] ? $cached : null;
		}

		$base     = 'https://github.com/' . TWTC_REPO . '/releases/';
		$response = wp_remote_head(
			$base . 'latest',
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'user-agent'  => 'TriadWealthTeamCards/' . TWTC_VERSION,
			)
		);

		$release  = null;
		$location = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_header( $response, 'location' );
		if ( preg_match( '#/releases/tag/(v?(\d+\.\d+\.\d+[0-9A-Za-z.\-]*))$#', $location, $m ) ) {
			$release = array(
				'version' => $m[2],
				'package' => $base . 'download/' . rawurlencode( $m[1] ) . '/' . self::ASSET,
				'url'     => $location,
			);
		}

		// Cache misses too, briefly, so a GitHub outage doesn't slow wp-admin.
		set_site_transient( self::TRANSIENT, $release ?: array( 'version' => '' ), $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $release;
	}

	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( TWTC_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = self::latest();
		if ( ! $release ) {
			return $update;
		}
		return array(
			'slug'         => self::SLUG,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires_php' => '8.0',
		);
	}

	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || self::SLUG !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = self::latest();
		$notes   = $release['url'] ?? 'https://github.com/' . TWTC_REPO . '/releases';
		return (object) array(
			'name'          => 'Triad Wealth Team Cards',
			'slug'          => self::SLUG,
			'version'       => $release['version'] ?? TWTC_VERSION,
			'author'        => 'Triad Partners',
			'homepage'      => 'https://github.com/' . TWTC_REPO,
			'requires_php'  => '8.0',
			'download_link' => $release['package'] ?? '',
			'sections'      => array(
				'changelog' => '<p><a href="' . esc_url( $notes ) . '" target="_blank" rel="noopener">' . esc_html__( 'Release notes on GitHub', 'triad-wealth-team-cards' ) . '</a></p>',
			),
		);
	}
}
