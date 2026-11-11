<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Client mode: pulls the team from the source site, copies photos into the
 * local media library, and keeps a local cache so pages never depend on the
 * source site being up.
 */
final class Sync {

	const CACHE_OPTION  = 'twtc_cache';
	const STATUS_OPTION = 'twtc_sync_status';
	const CRON_HOOK     = 'twtc_sync_event';
	const LOCK          = 'twtc_sync_lock';
	const PHOTO_META    = '_twtc_member_id';
	const VERSION_META  = '_twtc_photo_version';

	public static function init(): void {
		add_action( self::CRON_HOOK, array( __CLASS__, 'run' ) );
		add_action( 'init', array( __CLASS__, 'ensure_schedule' ) );
	}

	public static function activate(): void {
		self::ensure_schedule();
		if ( ! Settings::is_source() && ! get_option( self::CACHE_OPTION ) ) {
			wp_schedule_single_event( time() + 10, self::CRON_HOOK );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	public static function ensure_schedule(): void {
		$scheduled = wp_next_scheduled( self::CRON_HOOK );
		if ( Settings::is_source() ) {
			if ( $scheduled ) {
				wp_clear_scheduled_hook( self::CRON_HOOK );
			}
			return;
		}
		if ( ! $scheduled ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::CRON_HOOK );
		}
	}

	public static function cache(): array {
		$cache = get_option( self::CACHE_OPTION, array() );
		return is_array( $cache ) ? $cache : array();
	}

	public static function status(): array {
		$status = get_option( self::STATUS_OPTION, array() );
		return is_array( $status ) ? $status : array();
	}

	public static function endpoint(): string {
		return Settings::get( 'source_url' ) . '/wp-json/twtc/v1/team';
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	public static function run(): array {
		if ( Settings::is_source() ) {
			return array( 'ok' => true, 'message' => __( 'This site is the source; nothing to sync.', 'triad-wealth-team-cards' ) );
		}
		if ( get_transient( self::LOCK ) ) {
			return array( 'ok' => false, 'message' => __( 'A sync is already running.', 'triad-wealth-team-cards' ) );
		}
		set_transient( self::LOCK, 1, 5 * MINUTE_IN_SECONDS );

		try {
			$result = self::do_run();
		} catch ( \Throwable $e ) {
			$result = array( 'ok' => false, 'message' => $e->getMessage() );
		}

		delete_transient( self::LOCK );

		$prev = self::status();
		update_option(
			self::STATUS_OPTION,
			array(
				'time'         => time(),
				'ok'           => $result['ok'],
				'message'      => $result['message'],
				'last_success' => $result['ok'] ? time() : ( $prev['last_success'] ?? 0 ),
			),
			false
		);

		return $result;
	}

	private static function do_run(): array {
		$response = wp_remote_get(
			add_query_arg( 'ts', time(), self::endpoint() ),
			array(
				'timeout'    => 20,
				'user-agent' => 'TriadWealthTeamCards/' . TWTC_VERSION . '; ' . home_url(),
				'headers'    => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'message' => $response->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $data ) || ! isset( $data['members'] ) || ! is_array( $data['members'] ) ) {
			/* translators: %d: HTTP status code */
			return array( 'ok' => false, 'message' => sprintf( __( 'Source returned an unexpected response (HTTP %d).', 'triad-wealth-team-cards' ), $code ) );
		}
		if ( (int) ( $data['schema'] ?? 0 ) !== Source::SCHEMA ) {
			return array( 'ok' => false, 'message' => __( 'Source data format is newer than this plugin. Update the plugin.', 'triad-wealth-team-cards' ) );
		}

		$old     = self::cache();
		$old_mem = $old['members'] ?? array();
		$members = array();
		$photo_errors = 0;

		foreach ( $data['members'] as $raw ) {
			$id = sanitize_key( (string) ( $raw['id'] ?? '' ) );
			if ( '' === $id ) {
				continue;
			}
			$member = array(
				'id'       => $id,
				'name'     => sanitize_text_field( $raw['name'] ?? '' ),
				'title'    => sanitize_text_field( $raw['title'] ?? '' ),
				'group'    => sanitize_key( $raw['group'] ?? '' ),
				'order'    => (int) ( $raw['order'] ?? 0 ),
				'bio'      => wp_kses_post( $raw['bio'] ?? '' ),
				'modified' => sanitize_text_field( $raw['modified'] ?? '' ),
				'photo_id' => 0,
				'photo_version' => '',
			);

			$prev_photo   = (int) ( $old_mem[ $id ]['photo_id'] ?? 0 );
			$prev_version = (string) ( $old_mem[ $id ]['photo_version'] ?? '' );
			$photo        = $raw['photo'] ?? null;

			if ( is_array( $photo ) && ! empty( $photo['url'] ) ) {
				$version = sanitize_key( (string) ( $photo['version'] ?? md5( $photo['url'] ) ) );
				if ( $prev_photo && $version === $prev_version && get_post( $prev_photo ) ) {
					$member['photo_id']      = $prev_photo;
					$member['photo_version'] = $version;
				} else {
					$new = self::sideload( esc_url_raw( $photo['url'] ), $member );
					if ( $new ) {
						$member['photo_id']      = $new;
						$member['photo_version'] = $version;
						update_post_meta( $new, self::VERSION_META, $version );
						if ( $prev_photo && $prev_photo !== $new ) {
							self::delete_photo( $prev_photo );
						}
					} else {
						// Keep showing the old photo rather than none.
						++$photo_errors;
						$member['photo_id']      = $prev_photo;
						$member['photo_version'] = $prev_version;
					}
				}
			} elseif ( $prev_photo ) {
				self::delete_photo( $prev_photo );
			}

			$members[ $id ] = $member;
		}

		// People who left Triad Wealth: drop their copied photos too.
		foreach ( array_diff_key( $old_mem, $members ) as $gone ) {
			if ( ! empty( $gone['photo_id'] ) ) {
				self::delete_photo( (int) $gone['photo_id'] );
			}
		}

		$groups = array();
		foreach ( (array) ( $data['groups'] ?? array() ) as $g ) {
			$groups[] = array(
				'id'    => sanitize_key( $g['id'] ?? '' ),
				'name'  => sanitize_text_field( $g['name'] ?? '' ),
				'order' => (int) ( $g['order'] ?? 0 ),
			);
		}

		update_option(
			self::CACHE_OPTION,
			array(
				'synced'     => time(),
				'source'     => esc_url_raw( $data['source'] ?? '' ),
				'disclosure' => array(
					'intro'      => wp_kses_post( $data['disclosure']['intro'] ?? '' ),
					'disclaimer' => wp_kses_post( $data['disclosure']['disclaimer'] ?? '' ),
				),
				'groups'     => $groups,
				'members'    => $members,
			),
			false
		);
		Repository::flush();

		/* translators: %d: number of team members */
		$message = sprintf( _n( 'Synced %d team member.', 'Synced %d team members.', count( $members ), 'triad-wealth-team-cards' ), count( $members ) );
		if ( $photo_errors ) {
			/* translators: %d: number of photos */
			$message .= ' ' . sprintf( __( '%d photo(s) could not be downloaded; will retry next sync.', 'triad-wealth-team-cards' ), $photo_errors );
		}
		return array( 'ok' => true, 'message' => $message );
	}

	private static function sideload( string $url, array $member ): int {
		if ( ! $url ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url, 30 );
		if ( is_wp_error( $tmp ) ) {
			return 0;
		}

		$ext  = pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ?: 'jpg';
		$file = array(
			'name'     => 'triad-wealth-' . sanitize_title( $member['name'] ) . '.' . $ext,
			'tmp_name' => $tmp,
		);
		$id = media_handle_sideload(
			$file,
			0,
			/* translators: %s: team member name */
			sprintf( __( 'Triad Wealth – %s', 'triad-wealth-team-cards' ), $member['name'] )
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		update_post_meta( $id, self::PHOTO_META, $member['id'] );
		update_post_meta( $id, '_wp_attachment_image_alt', $member['name'] );
		return (int) $id;
	}

	/** Only deletes attachments this plugin created. */
	private static function delete_photo( int $attachment_id ): void {
		if ( $attachment_id && '' !== (string) get_post_meta( $attachment_id, self::PHOTO_META, true ) ) {
			wp_delete_attachment( $attachment_id, true );
		}
	}
}
