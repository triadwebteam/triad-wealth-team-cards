<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the team markup shared by the Elementor widget and the shortcode.
 */
final class Renderer {

	const LAYOUTS = array( 'grid', 'overlay', 'list' );
	const TAGS    = array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' );

	/**
	 * Options; any show_* left null falls back to the site setting.
	 */
	public static function defaults(): array {
		return array(
			'layout'          => 'grid',
			'groups'          => array(),
			'show_groups'     => null,
			'show_photo'      => null,
			'show_title'      => null,
			'show_bio'        => null,
			'show_intro'      => null,
			'show_disclaimer' => null,
			'cue'             => 'text_arrow',
			'cue_text'        => __( 'View bio', 'triad-wealth-team-cards' ),
			'name_tag'        => 'h3',
			'group_tag'       => 'h2',
			'image_size'      => 'medium_large',
			'style'           => '',
			'empty_notice'    => false,
		);
	}

	public static function render( array $opts = array() ): string {
		$o = array_merge( self::defaults(), array_filter( $opts, static fn( $v ) => null !== $v ) );

		foreach ( array( 'show_groups', 'show_photo', 'show_title', 'show_bio', 'show_intro', 'show_disclaimer' ) as $flag ) {
			$o[ $flag ] = null === ( $opts[ $flag ] ?? null ) ? (bool) Settings::get( $flag ) : (bool) $opts[ $flag ];
		}
		$o['layout']    = in_array( $o['layout'], self::LAYOUTS, true ) ? $o['layout'] : 'grid';
		$o['name_tag']  = in_array( $o['name_tag'], self::TAGS, true ) ? $o['name_tag'] : 'h3';
		$o['group_tag'] = in_array( $o['group_tag'], self::TAGS, true ) ? $o['group_tag'] : 'h2';

		$members = Repository::visible_members( array_filter( (array) $o['groups'] ) );

		if ( ! $members ) {
			if ( $o['empty_notice'] ) {
				return '<div class="twtc-empty">' . esc_html__( 'No Triad Wealth team members to show yet. Check Settings → Triad Wealth Team (sync status and member selection).', 'triad-wealth-team-cards' ) . '</div>';
			}
			return '';
		}

		wp_enqueue_style( 'twtc' );
		wp_enqueue_script( 'twtc' );

		$uid   = 'twtc-' . wp_unique_id();
		$html  = '';
		$intro = $o['show_intro'] ? Repository::disclosure( 'intro' ) : '';
		$disc  = $o['show_disclaimer'] ? Repository::disclosure( 'disclaimer' ) : '';

		if ( $intro ) {
			$html .= '<div class="twtc__intro">' . $intro . '</div>';
		}

		if ( $o['show_groups'] ) {
			$by_group = array();
			foreach ( $members as $m ) {
				$by_group[ $m['group'] ][] = $m;
			}
			foreach ( Repository::groups() as $group ) {
				if ( empty( $by_group[ $group['id'] ] ) ) {
					continue;
				}
				$html .= '<section class="twtc__group twtc__group--' . esc_attr( $group['id'] ) . '">';
				$html .= sprintf( '<%1$s class="twtc__group-title">%2$s</%1$s>', $o['group_tag'], esc_html( $group['name'] ) );
				$html .= self::grid( $by_group[ $group['id'] ], $o, $uid );
				$html .= '</section>';
				unset( $by_group[ $group['id'] ] );
			}
			// Members whose group no longer exists still show, ungrouped.
			$rest = array_merge( ...array_values( $by_group ?: array( array() ) ) );
			if ( $rest ) {
				$html .= '<section class="twtc__group">' . self::grid( $rest, $o, $uid ) . '</section>';
			}
		} else {
			$html .= self::grid( $members, $o, $uid );
		}

		if ( $disc ) {
			$html .= '<div class="twtc__disclaimer">' . $disc . '</div>';
		}

		if ( $o['show_bio'] ) {
			$html .= self::modal( $members, $o, $uid );
		}

		$style = $o['style'] ? ' style="' . esc_attr( $o['style'] ) . '"' : '';

		return sprintf(
			'<div class="twtc twtc--%1$s%2$s" id="%3$s" data-twtc%4$s>%5$s</div>',
			esc_attr( $o['layout'] ),
			$o['show_photo'] ? '' : ' twtc--no-photo',
			esc_attr( $uid ),
			$style,
			$html
		);
	}

	private static function grid( array $members, array $o, string $uid ): string {
		$html = '<ul class="twtc__grid" role="list">';
		foreach ( $members as $m ) {
			$html .= '<li class="twtc__item">' . self::card( $m, $o, $uid ) . '</li>';
		}
		return $html . '</ul>';
	}

	private static function card( array $m, array $o, string $uid ): string {
		$has_bio = $o['show_bio'] && '' !== trim( wp_strip_all_tags( $m['bio'] ) );
		$classes = 'twtc__card' . ( $has_bio ? ' twtc__card--has-bio' : '' );

		$html = '<article class="' . esc_attr( $classes ) . '">';

		if ( $o['show_photo'] ) {
			// Cards crop the photo (object-fit: cover), so the file must cover the
			// box's height as well as its width. List photos stay small.
			$sizes = 'list' === $o['layout'] ? '240px' : '(max-width: 767px) 100vw, 600px';
			$html .= self::photo( $m, $o['image_size'], 'twtc__media', $sizes );
		}

		$html .= '<div class="twtc__body">';
		$html .= sprintf( '<%1$s class="twtc__name">%2$s</%1$s>', $o['name_tag'], self::name_html( $m['name'] ) );
		if ( $o['show_title'] && '' !== $m['title'] ) {
			$html .= '<p class="twtc__title">' . esc_html( $m['title'] ) . '</p>';
		}

		if ( $has_bio ) {
			$label     = '' !== trim( $o['cue_text'] ) ? $o['cue_text'] : __( 'View bio', 'triad-wealth-team-cards' );
			$show_text = in_array( $o['cue'], array( 'text', 'text_arrow' ), true );
			$show_icon = in_array( $o['cue'], array( 'arrow', 'text_arrow' ), true );

			$html .= sprintf(
				'<button type="button" class="twtc__cue twtc__cue--%1$s" data-twtc-open="%2$s" aria-haspopup="dialog"><span class="%3$s">%4$s</span><span class="screen-reader-text twtc-sr">: %5$s</span>%6$s</button>',
				esc_attr( $o['cue'] ),
				esc_attr( $uid . '-' . $m['id'] ),
				$show_text ? 'twtc__cue-text' : 'twtc-sr',
				esc_html( $label ),
				esc_html( $m['name'] ),
				$show_icon ? self::arrow() : ''
			);
		}

		$html .= '</div></article>';
		return $html;
	}

	private static function photo( array $m, string $size, string $class, string $sizes = '' ): string {
		$id = (int) ( $m['photo_id'] ?? 0 );
		if ( $id && wp_attachment_is_image( $id ) ) {
			// Decorative: the name sits right next to it.
			$attr = array(
				'class'    => 'twtc__img',
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			);
			if ( '' !== $sizes ) {
				$attr['sizes'] = $sizes;
				$attr['class'] .= ' twtc__img--cover';
			}
			$img = self::keep_sizes( wp_get_attachment_image( $id, $size, false, $attr ) );
			return '<div class="' . esc_attr( $class ) . '">' . $img . '</div>';
		}

		return '<div class="' . esc_attr( $class ) . ' twtc__media--placeholder" aria-hidden="true"><span class="twtc__initials">' . esc_html( self::initials( $m['name'] ) ) . '</span></div>';
	}

	private static function modal( array $members, array $o, string $uid ): string {
		$templates = '';
		foreach ( $members as $m ) {
			if ( '' === trim( wp_strip_all_tags( $m['bio'] ) ) ) {
				continue;
			}
			$name_id    = $uid . '-' . $m['id'] . '-name';
			$templates .= '<template id="' . esc_attr( $uid . '-' . $m['id'] ) . '">';
			$templates .= '<div class="twtc__modal-grid">';
			if ( $o['show_photo'] ) {
				$templates .= self::photo( $m, 'large', 'twtc__modal-media' );
			}
			$templates .= '<div class="twtc__modal-body">';
			$templates .= '<h2 class="twtc__modal-name" id="' . esc_attr( $name_id ) . '">' . self::name_html( $m['name'] ) . '</h2>';
			if ( '' !== $m['title'] ) {
				$templates .= '<p class="twtc__modal-title">' . esc_html( $m['title'] ) . '</p>';
			}
			$templates .= '<div class="twtc__modal-bio">' . wp_kses_post( $m['bio'] ) . '</div>';
			$templates .= '</div></div></template>';
		}

		return $templates . sprintf(
			'<dialog class="twtc__modal" aria-labelledby=""><button type="button" class="twtc__close" data-twtc-close aria-label="%1$s"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg></button><div class="twtc__modal-content"></div></dialog>',
			esc_attr__( 'Close', 'triad-wealth-team-cards' )
		);
	}

	/**
	 * WP 6.7+ prepends "auto" to a lazy image's sizes, here and again when the
	 * page content is filtered. The browser then picks a file by the box's width
	 * alone, which is too small once a portrait card crops a square photo and
	 * scales it up: soft photos on 1x screens. Card photos carry their own sizes.
	 */
	public static function keep_sizes( string $tag ): string {
		if ( ! str_contains( $tag, 'twtc__img--cover' ) ) {
			return $tag;
		}
		return str_replace( 'sizes="auto, ', 'sizes="', $tag );
	}

	/**
	 * Escaped name with ®/™/℠ set as superscripts (credentials like CFP®).
	 */
	public static function name_html( string $name ): string {
		return (string) preg_replace( '/(\x{00AE}|\x{2122}|\x{2120})/u', '<sup class="twtc__mark">$1</sup>', esc_html( $name ) );
	}

	private static function arrow(): string {
		return '<svg class="twtc__cue-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>';
	}

	public static function initials( string $name ): string {
		$name  = trim( preg_replace( '/,.*$/', '', $name ) );
		$parts = preg_split( '/\s+/', $name );
		$first = mb_substr( $parts[0] ?? '', 0, 1 );
		$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
		return mb_strtoupper( $first . $last );
	}
}
