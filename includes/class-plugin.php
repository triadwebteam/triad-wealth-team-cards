<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin together.
 */
final class Plugin {

	public static function boot(): void {
		Source::init();
		Sync::init();
		Shortcode::init();
		Admin::init();
		Rest_Config::init();
		Updater::init();

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( __CLASS__, 'register_assets' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
		add_filter( 'wp_content_img_tag', array( Renderer::class, 'keep_sizes' ), 20 );
	}

	public static function register_assets(): void {
		if ( wp_style_is( 'twtc', 'registered' ) ) {
			return;
		}
		wp_register_style( 'twtc', TWTC_URL . 'assets/css/twtc.css', array(), TWTC_VERSION );
		wp_register_script( 'twtc', TWTC_URL . 'assets/js/twtc.js', array(), TWTC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	public static function register_widget( $widgets_manager ): void {
		require_once TWTC_DIR . 'includes/class-elementor-widget.php';
		$widgets_manager->register( new Elementor_Widget() );
	}
}
