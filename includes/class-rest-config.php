<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Remote management, for the planned central dashboard.
 *
 *   GET  /wp-json/twtc/v1/config  – this site's settings, sync status, available members
 *   POST /wp-json/twtc/v1/config  – change selection / order / display flags / firm name
 *   POST /wp-json/twtc/v1/sync    – sync now
 *
 * Requires manage_options (e.g. an Application Password for a dedicated admin user).
 */
final class Rest_Config {

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function routes(): void {
		register_rest_route(
			'twtc/v1',
			'/config',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'callback'            => array( __CLASS__, 'get' ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => array( __CLASS__, 'can_manage' ),
					'callback'            => array( __CLASS__, 'update' ),
				),
			)
		);
		register_rest_route(
			'twtc/v1',
			'/sync',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'callback'            => static fn() => rest_ensure_response( Sync::run() + array( 'status' => Sync::status() ) ),
			)
		);
	}

	public static function get(): \WP_REST_Response {
		$s = Settings::all();
		unset( $s['github_token'], $s['intro_text'], $s['disclaimer_text'] );

		$members = array();
		foreach ( Repository::members() as $m ) {
			$members[] = array(
				'id'    => $m['id'],
				'name'  => $m['name'],
				'title' => $m['title'],
				'group' => $m['group'],
			);
		}

		return rest_ensure_response(
			array(
				'site'           => home_url(),
				'plugin_version' => TWTC_VERSION,
				'settings'       => $s,
				'firm_name'      => Settings::firm_name(),
				'sync'           => Sync::status(),
				'members'        => $members,
				'visible'        => array_column( Repository::visible_members(), 'id' ),
			)
		);
	}

	public static function update( \WP_REST_Request $request ): \WP_REST_Response {
		$changes = array_intersect_key( (array) $request->get_json_params(), array_flip( Settings::REMOTE_KEYS ) );
		Settings::update( $changes );
		Repository::flush();
		return self::get();
	}
}
