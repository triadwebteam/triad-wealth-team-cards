<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Source mode (triadwealthpartners.com): reads the Pods-managed team_member
 * post type and publishes it at /wp-json/twtc/v1/team for advisor sites.
 */
final class Source {

	const SCHEMA = 1;

	public static function post_type(): string {
		return (string) apply_filters( 'twtc_source_post_type', 'team_member' );
	}

	public static function taxonomy(): string {
		return (string) apply_filters( 'twtc_source_taxonomy', 'team_group' );
	}

	public static function title_meta(): string {
		return (string) apply_filters( 'twtc_source_title_meta', 'job_title' );
	}

	public static function init(): void {
		if ( ! Settings::is_source() ) {
			return;
		}
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'no_cache' ), 10, 3 );
	}

	public static function routes(): void {
		register_rest_route(
			'twtc/v1',
			'/team',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static fn() => rest_ensure_response( self::payload() ),
			)
		);
	}

	/**
	 * SiteGround's NGINX caches /wp-json responses; advisor sites must see
	 * edits immediately, so opt this route out.
	 */
	public static function no_cache( $response, $server, $request ) {
		if ( $response instanceof \WP_REST_Response && str_starts_with( $request->get_route(), '/twtc/v1/team' ) ) {
			$response->header( 'X-Cache-Enabled', 'False' );
			$response->header( 'Cache-Control', 'no-cache, must-revalidate, max-age=0' );
		}
		return $response;
	}

	/**
	 * Groups in display order.
	 */
	public static function groups(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => self::taxonomy(),
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$groups = array();
		foreach ( $terms as $term ) {
			$groups[] = array(
				'id'    => $term->slug,
				'name'  => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				'order' => (int) get_term_meta( $term->term_id, 'sort_order', true ),
			);
		}
		usort( $groups, static fn( $a, $b ) => array( $a['order'], $a['name'] ) <=> array( $b['order'], $b['name'] ) );
		return $groups;
	}

	/**
	 * Members in display order, normalized. Includes the local photo id so the
	 * source site itself can render without a sync.
	 */
	public static function members(): array {
		$posts = get_posts(
			array(
				'post_type'        => self::post_type(),
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'suppress_filters' => true,
			)
		);

		$members = array();
		foreach ( $posts as $post ) {
			$terms    = get_the_terms( $post, self::taxonomy() );
			$group    = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->slug : '';
			$photo_id = (int) get_post_thumbnail_id( $post );
			$photo    = null;
			if ( $photo_id ) {
				$src = wp_get_attachment_image_src( $photo_id, 'large' );
				if ( $src ) {
					$photo = array(
						'url'     => $src[0],
						'width'   => (int) $src[1],
						'height'  => (int) $src[2],
						'version' => md5( $src[0] . '|' . get_post_modified_time( 'U', true, $photo_id ) ),
					);
				}
			}

			$members[] = array(
				'id'       => (string) $post->ID,
				'name'     => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				'title'    => sanitize_text_field( (string) get_post_meta( $post->ID, self::title_meta(), true ) ),
				'group'    => $group,
				'order'    => (int) $post->menu_order,
				'bio'      => self::bio_html( $post->post_content ),
				'photo'    => $photo,
				'photo_id' => $photo_id,
				'modified' => get_post_modified_time( 'c', true, $post ),
			);
		}
		return $members;
	}

	/**
	 * Bio HTML without running the_content (avoids builder/SEO filters).
	 */
	public static function bio_html( string $content ): string {
		$content = trim( strip_shortcodes( $content ) );
		return '' === $content ? '' : wp_kses_post( wpautop( $content ) );
	}

	public static function payload(): array {
		$members = array_map(
			static function ( $m ) {
				unset( $m['photo_id'] );
				return $m;
			},
			self::members()
		);

		return array(
			'schema'     => self::SCHEMA,
			'generated'  => gmdate( 'c' ),
			'source'     => home_url(),
			'disclosure' => array(
				'intro'      => (string) Settings::get( 'intro_text' ),
				'disclaimer' => (string) Settings::get( 'disclaimer_text' ),
			),
			'groups'     => self::groups(),
			'members'    => $members,
		);
	}
}
