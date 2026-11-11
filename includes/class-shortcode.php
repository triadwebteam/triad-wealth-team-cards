<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * [triad_wealth_team] for pages not built with Elementor.
 *
 * Attributes: layout (grid|overlay|list), columns, columns_tablet, columns_mobile,
 * groups (comma-separated slugs), show_groups|show_photo|show_title|show_bio|
 * show_intro|show_disclaimer (yes|no; omit for the site default),
 * cue (text_arrow|text|arrow|none), cue_text, name_tag, group_tag.
 */
final class Shortcode {

	public static function init(): void {
		add_shortcode( 'triad_wealth_team', array( __CLASS__, 'render' ) );
	}

	public static function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'layout'          => 'grid',
				'columns'         => '',
				'columns_tablet'  => '',
				'columns_mobile'  => '',
				'groups'          => '',
				'show_groups'     => '',
				'show_photo'      => '',
				'show_title'      => '',
				'show_bio'        => '',
				'show_intro'      => '',
				'show_disclaimer' => '',
				'cue'             => 'text_arrow',
				'cue_text'        => '',
				'name_tag'        => 'h3',
				'group_tag'       => 'h2',
			),
			$atts,
			'triad_wealth_team'
		);

		$style = '';
		foreach ( array( 'columns' => '--twtc-cols', 'columns_tablet' => '--twtc-cols-tablet', 'columns_mobile' => '--twtc-cols-mobile' ) as $key => $var ) {
			$n = absint( $atts[ $key ] );
			if ( $n >= 1 && $n <= 6 ) {
				$style .= $var . ':' . $n . ';';
			}
		}

		$opts = array(
			'layout'    => sanitize_key( $atts['layout'] ),
			'groups'    => array_filter( array_map( 'sanitize_key', explode( ',', $atts['groups'] ) ) ),
			'cue'       => in_array( $atts['cue'], array( 'text_arrow', 'text', 'arrow', 'none' ), true ) ? $atts['cue'] : 'text_arrow',
			'name_tag'  => sanitize_key( $atts['name_tag'] ),
			'group_tag' => sanitize_key( $atts['group_tag'] ),
			'style'     => $style,
		);
		if ( '' !== $atts['cue_text'] ) {
			$opts['cue_text'] = sanitize_text_field( $atts['cue_text'] );
		}
		foreach ( array( 'show_groups', 'show_photo', 'show_title', 'show_bio', 'show_intro', 'show_disclaimer' ) as $flag ) {
			$opts[ $flag ] = self::tri( $atts[ $flag ] );
		}

		return Renderer::render( $opts );
	}

	/** yes/no → bool, anything else → null (site default). */
	public static function tri( $value ): ?bool {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', 'true', '1', 'on' ), true ) ) {
			return true;
		}
		if ( in_array( $value, array( 'no', 'false', '0', 'off' ), true ) ) {
			return false;
		}
		return null;
	}
}
