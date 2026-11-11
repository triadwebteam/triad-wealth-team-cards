<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Updates from GitHub releases (triadwebteam/triad-wealth-team-cards).
 *
 * Uses the core `update_plugins_{hostname}` filter enabled by the plugin's
 * "Update URI" header. Each release must carry a triad-wealth-team-cards.zip
 * asset (built by .github/workflows/release.yml on a v* tag).
 *
 * The repository is private, so each site needs a read-only token: define
 * TWTC_GITHUB_TOKEN in wp-config.php or paste it under Settings → Triad Wealth Team.
 */
final class Updater {

	const SLUG      = 'triad-wealth-team-cards';
	const ASSET     = 'triad-wealth-team-cards.zip';
	const TRANSIENT = 'twtc_latest_release';

	public static function init(): void {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
		add_filter( 'upgrader_pre_download', array( __CLASS__, 'download' ), 10, 3 );
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_flush' ) );
		add_action( 'upgrader_process_complete', static fn() => delete_site_transient( self::TRANSIENT ) );
	}

	public static function maybe_flush(): void {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_site_transient( self::TRANSIENT );
		}
	}

	private static function api_headers(): array {
		$headers = array(
			'Accept'               => 'application/vnd.github+json',
			'X-GitHub-Api-Version' => '2022-11-28',
		);
		$token = Settings::github_token();
		if ( $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		return $headers;
	}

	/**
	 * @return array|null { version, package, url, notes, published }
	 */
	public static function latest(): ?array {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached['version'] ? $cached : null;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . TWTC_REPO . '/releases/latest',
			array(
				'timeout'    => 10,
				'headers'    => self::api_headers(),
				'user-agent' => 'TriadWealthTeamCards/' . TWTC_VERSION,
			)
		);

		$release = null;
		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
				if ( self::ASSET === ( $asset['name'] ?? '' ) ) {
					$release = array(
						'version'   => ltrim( (string) $data['tag_name'], 'vV' ),
						// Private repo: the API asset URL (needs the token). Public: direct link.
						'package'   => Settings::github_token() ? $asset['url'] : $asset['browser_download_url'],
						'url'       => $data['html_url'] ?? '',
						'notes'     => (string) ( $data['body'] ?? '' ),
						'published' => (string) ( $data['published_at'] ?? '' ),
					);
					break;
				}
			}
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
		return (object) array(
			'name'          => 'Triad Wealth Team Cards',
			'slug'          => self::SLUG,
			'version'       => $release['version'] ?? TWTC_VERSION,
			'author'        => 'Triad Partners',
			'homepage'      => 'https://github.com/' . TWTC_REPO,
			'requires_php'  => '8.0',
			'last_updated'  => $release['published'] ?? '',
			'download_link' => $release['package'] ?? '',
			'sections'      => array(
				'changelog' => $release ? wpautop( esc_html( $release['notes'] ) ) : '',
			),
		);
	}

	/**
	 * Private release assets: request with the token, don't follow the redirect
	 * (the signed S3 URL rejects a second auth header), then download from it.
	 */
	public static function download( $reply, $package, $upgrader ) {
		$prefix = 'https://api.github.com/repos/' . TWTC_REPO . '/releases/assets/';
		if ( false !== $reply || ! is_string( $package ) || ! str_starts_with( $package, $prefix ) ) {
			return $reply;
		}

		$headers           = self::api_headers();
		$headers['Accept'] = 'application/octet-stream';

		$response = wp_remote_get(
			$package,
			array(
				'timeout'     => 30,
				'redirection' => 0,
				'headers'     => $headers,
				'user-agent'  => 'TriadWealthTeamCards/' . TWTC_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( $location ) {
			return download_url( $location, 60 );
		}

		if ( 200 === wp_remote_retrieve_response_code( $response ) ) {
			$tmp = wp_tempnam( self::ASSET );
			file_put_contents( $tmp, wp_remote_retrieve_body( $response ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			return $tmp;
		}

		return new \WP_Error( 'twtc_download', __( 'Could not download the update from GitHub. Check the token under Settings → Triad Wealth Team.', 'triad-wealth-team-cards' ) );
	}
}
