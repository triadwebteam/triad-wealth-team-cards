<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Site-level settings, stored in one option so a future central dashboard
 * can read and write them through the /twtc/v1/config REST route.
 */
final class Settings {

	const OPTION = 'twtc_settings';

	const DEFAULT_INTRO = 'To help you with investment management and financial planning, we have partnered with Triad Wealth Partners, LLC, a Registered Investment Advisor registered with the U.S. Securities and Exchange Commission (www.triadwealthpartners.com). Triad Wealth works with financial advisors across the country and specializes in investment management research and strategies, advanced planning, and back-office operations. By partnering with Triad Wealth, we’re able to leverage industry leading experience and deliver more value to our clients. Triad Wealth Partners and {firm_name} are independent of each other and maintain separate offices.';

	const DEFAULT_DISCLAIMER = 'Our firm may or may not be selected to manage your investment assets. We provide asset management services for certain account types, as determined by your specific financial situation and objectives. In some cases, your assets may be managed by another investment advisory firm or through internal resources. The use of our services as a solution is not guaranteed and is subject to the discretion of your financial advisor.';

	/** Keys a remote dashboard may change. */
	const REMOTE_KEYS = array( 'selection', 'members', 'show_photo', 'show_title', 'show_bio', 'show_groups', 'show_intro', 'show_disclaimer', 'firm_name' );

	public static function defaults(): array {
		return array(
			'mode'            => 'client',      // client | source
			'source_url'      => 'https://triadwealthpartners.com',
			'selection'       => 'all',         // all | selected
			'members'         => array(),       // ordered remote ids when selection = selected
			'show_photo'      => 1,
			'show_title'      => 1,
			'show_bio'        => 1,
			'show_groups'     => 0,
			'show_intro'      => 1,
			'show_disclaimer' => 1,
			'firm_name'       => '',
			'github_token'    => '',
			// Source mode only: the central disclosure copy served to every site.
			'intro_text'      => self::DEFAULT_INTRO,
			'disclaimer_text' => self::DEFAULT_DISCLAIMER,
		);
	}

	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function get( string $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	public static function is_source(): bool {
		return 'source' === self::get( 'mode' );
	}

	public static function firm_name(): string {
		$name = trim( (string) self::get( 'firm_name' ) );
		return '' !== $name ? $name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	public static function github_token(): string {
		if ( defined( 'TWTC_GITHUB_TOKEN' ) && TWTC_GITHUB_TOKEN ) {
			return (string) TWTC_GITHUB_TOKEN;
		}
		return (string) self::get( 'github_token' );
	}

	/**
	 * Merge a partial update into the stored settings and sanitize the result.
	 */
	public static function update( array $changes ): array {
		$merged = self::sanitize( array_merge( self::all(), $changes ) );
		update_option( self::OPTION, $merged, false );
		return $merged;
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$d     = self::defaults();
		$out   = array();

		$out['mode']       = in_array( $input['mode'] ?? '', array( 'client', 'source' ), true ) ? $input['mode'] : $d['mode'];
		$out['source_url'] = untrailingslashit( esc_url_raw( $input['source_url'] ?? $d['source_url'] ) ) ?: $d['source_url'];
		$out['selection']  = in_array( $input['selection'] ?? '', array( 'all', 'selected' ), true ) ? $input['selection'] : 'all';

		$members = $input['members'] ?? array();
		if ( is_string( $members ) ) {
			$members = explode( ',', $members );
		}
		$out['members'] = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $members ) ) ) );

		foreach ( array( 'show_photo', 'show_title', 'show_bio', 'show_groups', 'show_intro', 'show_disclaimer' ) as $flag ) {
			$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}

		$out['firm_name']       = sanitize_text_field( $input['firm_name'] ?? '' );
		$out['github_token']    = sanitize_text_field( $input['github_token'] ?? '' );
		$out['intro_text']      = wp_kses_post( $input['intro_text'] ?? $d['intro_text'] );
		$out['disclaimer_text'] = wp_kses_post( $input['disclaimer_text'] ?? $d['disclaimer_text'] );

		return $out;
	}
}
