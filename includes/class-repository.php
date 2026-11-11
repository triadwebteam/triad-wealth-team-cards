<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * One read path for rendering, whichever mode the site runs in.
 *
 * Member shape: id, name, title, group, order, bio (HTML), photo_id (local attachment, 0 if none).
 */
final class Repository {

	/** @var array|null */
	private static $dataset = null;

	public static function dataset(): array {
		if ( null !== self::$dataset ) {
			return self::$dataset;
		}

		if ( Settings::is_source() ) {
			$data = array(
				'disclosure' => array(
					'intro'      => (string) Settings::get( 'intro_text' ),
					'disclaimer' => (string) Settings::get( 'disclaimer_text' ),
				),
				'groups'     => Source::groups(),
				'members'    => Source::members(),
			);
		} else {
			$cache = Sync::cache();
			$data  = array(
				'disclosure' => $cache['disclosure'] ?? array( 'intro' => '', 'disclaimer' => '' ),
				'groups'     => $cache['groups'] ?? array(),
				'members'    => array_values( $cache['members'] ?? array() ),
			);
		}

		self::$dataset = $data;
		return $data;
	}

	public static function flush(): void {
		self::$dataset = null;
	}

	/** All members in source order, keyed by id. */
	public static function members(): array {
		$out = array();
		foreach ( self::dataset()['members'] as $m ) {
			$out[ $m['id'] ] = $m;
		}
		return $out;
	}

	public static function groups(): array {
		return self::dataset()['groups'];
	}

	/**
	 * Members this site shows, in this site's order.
	 *
	 * @param string[] $group_filter Group slugs; empty = all groups.
	 */
	public static function visible_members( array $group_filter = array() ): array {
		$all = self::members();

		if ( 'selected' === Settings::get( 'selection' ) ) {
			$list = array();
			foreach ( (array) Settings::get( 'members' ) as $id ) {
				if ( isset( $all[ $id ] ) ) {
					$list[] = $all[ $id ];
				}
			}
		} else {
			$list = array_values( $all );
		}

		if ( $group_filter ) {
			$list = array_values( array_filter( $list, static fn( $m ) => in_array( $m['group'], $group_filter, true ) ) );
		}

		return $list;
	}

	public static function disclosure( string $which ): string {
		$text = (string) ( self::dataset()['disclosure'][ $which ] ?? '' );
		if ( '' === trim( $text ) ) {
			return '';
		}
		$text = str_replace( '{firm_name}', esc_html( Settings::firm_name() ), $text );
		return wp_kses_post( wpautop( $text ) );
	}
}
