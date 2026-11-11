<?php
namespace TWTC;

defined( 'ABSPATH' ) || exit;

/**
 * Settings → Triad Wealth Team.
 */
final class Admin {

	const PAGE = 'twtc';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_twtc_sync', array( __CLASS__, 'handle_sync' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TWTC_FILE ), array( __CLASS__, 'action_link' ) );
	}

	public static function menu(): void {
		$hook = add_options_page(
			__( 'Triad Wealth Team', 'triad-wealth-team-cards' ),
			__( 'Triad Wealth Team', 'triad-wealth-team-cards' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
		add_action( 'admin_print_scripts-' . $hook, array( __CLASS__, 'assets' ) );
	}

	public static function action_link( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'triad-wealth-team-cards' ) . '</a>' );
		return $links;
	}

	public static function register(): void {
		register_setting(
			'twtc',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_form' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * The form only posts the fields shown for the current mode; keep the rest.
	 * Checkboxes are absent when unticked, so a missing flag means "off".
	 */
	public static function sanitize_form( $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$current = Settings::all();
		$flags   = array( 'show_photo', 'show_title', 'show_bio', 'show_groups', 'show_intro', 'show_disclaimer' );

		if ( ! empty( $input['_form'] ) ) {
			foreach ( $current as $key => $value ) {
				if ( in_array( $key, $flags, true ) ) {
					continue;
				}
				if ( ! array_key_exists( $key, $input ) ) {
					$input[ $key ] = $value;
				}
			}
			if ( ! isset( $input['members'] ) ) {
				$input['members'] = array();
			}
			// Leaving the token field blank keeps the saved token.
			if ( '' === ( $input['github_token'] ?? '' ) && empty( $input['github_token_clear'] ) ) {
				$input['github_token'] = $current['github_token'];
			}
		}

		$before = $current['mode'];
		$clean  = Settings::sanitize( $input );

		if ( $before !== $clean['mode'] ) {
			// Mode changed: reschedule on the next request.
			wp_clear_scheduled_hook( Sync::CRON_HOOK );
		}
		return $clean;
	}

	public static function assets(): void {
		wp_enqueue_script( 'jquery-ui-sortable' );
	}

	public static function handle_sync(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'triad-wealth-team-cards' ) );
		}
		check_admin_referer( 'twtc_sync' );
		$result = Sync::run();
		set_transient( 'twtc_notice_' . get_current_user_id(), $result, 60 );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = Settings::all();
		$source = Settings::is_source();
		$name   = Settings::OPTION;
		$notice = get_transient( 'twtc_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'twtc_notice_' . get_current_user_id() );
		}
		?>
		<div class="wrap twtc-admin">
			<h1><?php esc_html_e( 'Triad Wealth Team', 'triad-wealth-team-cards' ); ?></h1>

			<?php if ( $notice ) : ?>
				<div class="notice notice-<?php echo $notice['ok'] ? 'success' : 'error'; ?> is-dismissible"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
			<?php endif; ?>

			<?php $source ? self::source_status() : self::client_status(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'twtc' ); ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[_form]" value="1">

				<?php if ( ! $source ) : ?>
					<h2><?php esc_html_e( 'Who appears on this site', 'triad-wealth-team-cards' ); ?></h2>
					<?php self::members_field( $s ); ?>

					<h2><?php esc_html_e( 'Display defaults', 'triad-wealth-team-cards' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Each Elementor widget can override these.', 'triad-wealth-team-cards' ); ?></p>
				<?php else : ?>
					<h2><?php esc_html_e( 'Display defaults (this site)', 'triad-wealth-team-cards' ); ?></h2>
				<?php endif; ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Show', 'triad-wealth-team-cards' ); ?></th>
						<td><fieldset>
							<?php
							foreach ( array(
								'show_photo'  => __( 'Photo', 'triad-wealth-team-cards' ),
								'show_title'  => __( 'Job title', 'triad-wealth-team-cards' ),
								'show_bio'    => __( 'Bio (opens in a popup)', 'triad-wealth-team-cards' ),
								'show_groups' => __( 'Group headings (Planning, Investments, …)', 'triad-wealth-team-cards' ),
							) as $key => $label ) {
								self::checkbox( $key, $label, $s );
							}
							?>
						</fieldset></td>
					</tr>
					<?php if ( ! $source ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Disclosures', 'triad-wealth-team-cards' ); ?></th>
						<td><fieldset>
							<?php
							self::checkbox( 'show_intro', __( 'Partnership disclosure above the cards', 'triad-wealth-team-cards' ), $s );
							self::checkbox( 'show_disclaimer', __( 'Disclaimer below the cards', 'triad-wealth-team-cards' ), $s );
							?>
							<p class="description"><?php esc_html_e( 'The wording is managed centrally by Triad Wealth and updates on every sync.', 'triad-wealth-team-cards' ); ?></p>
						</fieldset></td>
					</tr>
					<tr>
						<th scope="row"><label for="twtc-firm"><?php esc_html_e( 'Firm name', 'triad-wealth-team-cards' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="twtc-firm" name="<?php echo esc_attr( $name ); ?>[firm_name]" value="<?php echo esc_attr( $s['firm_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Replaces {firm_name} in the disclosure. Leave blank to use the site title.', 'triad-wealth-team-cards' ); ?></p>
						</td>
					</tr>
					<?php endif; ?>
				</table>

				<?php if ( $source ) : ?>
					<h2><?php esc_html_e( 'Central disclosure text', 'triad-wealth-team-cards' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Sent to every advisor site on its next sync. Use {firm_name} for the advisor firm’s name.', 'triad-wealth-team-cards' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="twtc-intro"><?php esc_html_e( 'Partnership disclosure', 'triad-wealth-team-cards' ); ?></label></th>
							<td><textarea id="twtc-intro" class="large-text" rows="6" name="<?php echo esc_attr( $name ); ?>[intro_text]"><?php echo esc_textarea( $s['intro_text'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="twtc-disc"><?php esc_html_e( 'Disclaimer', 'triad-wealth-team-cards' ); ?></label></th>
							<td><textarea id="twtc-disc" class="large-text" rows="5" name="<?php echo esc_attr( $name ); ?>[disclaimer_text]"><?php echo esc_textarea( $s['disclaimer_text'] ); ?></textarea></td>
						</tr>
					</table>
				<?php endif; ?>

				<details class="twtc-advanced" <?php echo $source ? 'open' : ''; ?>>
					<summary><strong><?php esc_html_e( 'Advanced', 'triad-wealth-team-cards' ); ?></strong></summary>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Mode', 'triad-wealth-team-cards' ); ?></th>
							<td><fieldset>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="client" <?php checked( 'client', $s['mode'] ); ?>> <?php esc_html_e( 'Advisor site – sync the team from Triad Wealth', 'triad-wealth-team-cards' ); ?></label><br>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[mode]" value="source" <?php checked( 'source', $s['mode'] ); ?>> <?php esc_html_e( 'Source – this is triadwealthpartners.com (publishes the team)', 'triad-wealth-team-cards' ); ?></label>
							</fieldset></td>
						</tr>
						<?php if ( ! $source ) : ?>
						<tr>
							<th scope="row"><label for="twtc-src"><?php esc_html_e( 'Source site', 'triad-wealth-team-cards' ); ?></label></th>
							<td><input type="url" class="regular-text code" id="twtc-src" name="<?php echo esc_attr( $name ); ?>[source_url]" value="<?php echo esc_attr( $s['source_url'] ); ?>"></td>
						</tr>
						<?php endif; ?>
						<tr>
							<th scope="row"><label for="twtc-token"><?php esc_html_e( 'GitHub token (updates)', 'triad-wealth-team-cards' ); ?></label></th>
							<td>
								<?php if ( defined( 'TWTC_GITHUB_TOKEN' ) && TWTC_GITHUB_TOKEN ) : ?>
									<p><?php esc_html_e( 'Set in wp-config.php (TWTC_GITHUB_TOKEN).', 'triad-wealth-team-cards' ); ?></p>
								<?php else : ?>
									<input type="password" class="regular-text code" id="twtc-token" autocomplete="off" name="<?php echo esc_attr( $name ); ?>[github_token]" value="" placeholder="<?php echo $s['github_token'] ? esc_attr__( 'Saved – leave blank to keep', 'triad-wealth-team-cards' ) : ''; ?>">
									<?php if ( $s['github_token'] ) : ?>
										<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[github_token_clear]" value="1"> <?php esc_html_e( 'Remove saved token', 'triad-wealth-team-cards' ); ?></label>
									<?php endif; ?>
									<p class="description"><?php esc_html_e( 'Read-only token for the private plugin repository, so this site can install plugin updates.', 'triad-wealth-team-cards' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					</table>
				</details>

				<?php submit_button(); ?>
			</form>
		</div>
		<style>
			.twtc-admin .twtc-status{background:#fff;border:1px solid #c3c4c7;padding:12px 16px;max-width:860px}
			.twtc-admin .twtc-status p{margin:.4em 0}
			.twtc-members{max-width:860px;margin:0;padding:0;list-style:none;border:1px solid #c3c4c7;background:#fff}
			.twtc-members li{display:flex;align-items:center;gap:12px;margin:0;padding:8px 12px;border-bottom:1px solid #f0f0f1}
			.twtc-members li:last-child{border-bottom:0}
			.twtc-members .twtc-handle{cursor:grab;color:#8c8f94}
			.twtc-members img,.twtc-members .twtc-noimg{width:40px;height:40px;object-fit:cover;object-position:top;border-radius:50%;background:#f0f0f1;flex:none}
			.twtc-members .twtc-meta{color:#646970}
			.twtc-members .twtc-group{margin-left:auto;color:#646970;font-size:12px}
			.twtc-members.is-all .twtc-handle,.twtc-members.is-all input{visibility:hidden}
			.twtc-members .ui-sortable-placeholder{visibility:visible!important;background:#f6f7f7;height:56px}
			.twtc-advanced{margin-top:24px}
			.twtc-advanced summary{cursor:pointer}
		</style>
		<?php
	}

	private static function checkbox( string $key, string $label, array $s ): void {
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label><br>',
			esc_attr( Settings::OPTION ),
			esc_attr( $key ),
			checked( 1, (int) $s[ $key ], false ),
			esc_html( $label )
		);
	}

	private static function client_status(): void {
		$status = Sync::status();
		$cache  = Sync::cache();
		$count  = count( $cache['members'] ?? array() );
		$next   = wp_next_scheduled( Sync::CRON_HOOK );
		?>
		<div class="twtc-status">
			<p>
				<strong><?php esc_html_e( 'Source:', 'triad-wealth-team-cards' ); ?></strong>
				<code><?php echo esc_html( Settings::get( 'source_url' ) ); ?></code>
			</p>
			<p>
				<strong><?php esc_html_e( 'Last sync:', 'triad-wealth-team-cards' ); ?></strong>
				<?php
				if ( ! empty( $status['time'] ) ) {
					echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $status['time'] ) . ' – ' . $status['message'] );
					if ( empty( $status['ok'] ) ) {
						echo ' <span style="color:#b32d2e">●</span>';
					}
				} else {
					esc_html_e( 'Never', 'triad-wealth-team-cards' );
				}
				?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Team members available:', 'triad-wealth-team-cards' ); ?></strong> <?php echo (int) $count; ?>
				<?php if ( $next ) : ?>
					&nbsp;·&nbsp; <strong><?php esc_html_e( 'Next automatic sync:', 'triad-wealth-team-cards' ); ?></strong>
					<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ); ?>
				<?php endif; ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="twtc_sync">
				<?php wp_nonce_field( 'twtc_sync' ); ?>
				<?php submit_button( __( 'Sync now', 'triad-wealth-team-cards' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	private static function source_status(): void {
		$members = Source::members();
		?>
		<div class="twtc-status">
			<p><strong><?php esc_html_e( 'This site is the source.', 'triad-wealth-team-cards' ); ?></strong>
				<?php
				/* translators: %d: number of team members */
				printf( esc_html( _n( '%d published team member.', '%d published team members.', count( $members ), 'triad-wealth-team-cards' ) ), count( $members ) );
				?>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Source::post_type() ) ); ?>"><?php esc_html_e( 'Edit team members', 'triad-wealth-team-cards' ); ?></a>
			</p>
			<p><strong><?php esc_html_e( 'Feed:', 'triad-wealth-team-cards' ); ?></strong> <a href="<?php echo esc_url( rest_url( 'twtc/v1/team' ) ); ?>" target="_blank" rel="noopener"><code><?php echo esc_html( rest_url( 'twtc/v1/team' ) ); ?></code></a></p>
			<p class="description"><?php esc_html_e( 'Name = post title (include credentials, e.g. “Jane Doe, CFP®”). Bio = post content. Photo = featured image. Order = the Order field; group = Team Group.', 'triad-wealth-team-cards' ); ?></p>
		</div>
		<?php
	}

	private static function members_field( array $s ): void {
		$all      = Repository::members();
		$groups   = array_column( Repository::groups(), 'name', 'id' );
		$selected = array_values( array_filter( (array) $s['members'], static fn( $id ) => isset( $all[ $id ] ) ) );
		$is_all   = 'all' === $s['selection'];
		$name     = Settings::OPTION;

		// Selected first (in this site's order), then the rest in source order.
		$ordered = array();
		foreach ( $selected as $id ) {
			$ordered[ $id ] = $all[ $id ];
		}
		$ordered += $all;
		?>
		<fieldset style="margin-bottom:12px">
			<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[selection]" value="all" <?php checked( $is_all ); ?> data-twtc-selection> <?php esc_html_e( 'Everyone, in Triad Wealth’s order (new hires appear automatically)', 'triad-wealth-team-cards' ); ?></label><br>
			<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[selection]" value="selected" <?php checked( ! $is_all ); ?> data-twtc-selection> <?php esc_html_e( 'Only the people ticked below, in the order shown (drag to reorder)', 'triad-wealth-team-cards' ); ?></label>
		</fieldset>

		<?php if ( ! $all ) : ?>
			<p><em><?php esc_html_e( 'No team data yet. Click “Sync now” above.', 'triad-wealth-team-cards' ); ?></em></p>
			<?php return; ?>
		<?php endif; ?>

		<ul class="twtc-members<?php echo $is_all ? ' is-all' : ''; ?>" id="twtc-members">
			<?php foreach ( $ordered as $id => $m ) : ?>
				<li>
					<span class="twtc-handle dashicons dashicons-menu" aria-hidden="true"></span>
					<input type="checkbox" id="twtc-m-<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[members][]" value="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $id, $selected, true ) ); ?>>
					<?php
					if ( ! empty( $m['photo_id'] ) ) {
						echo wp_get_attachment_image( (int) $m['photo_id'], 'thumbnail', false, array( 'alt' => '' ) );
					} else {
						echo '<span class="twtc-noimg"></span>';
					}
					?>
					<label for="twtc-m-<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $m['name'] ); ?></strong><br><span class="twtc-meta"><?php echo esc_html( $m['title'] ); ?><?php echo '' === trim( wp_strip_all_tags( $m['bio'] ) ) ? ' · ' . esc_html__( 'no bio yet', 'triad-wealth-team-cards' ) : ''; ?></span></label>
					<span class="twtc-group"><?php echo esc_html( $groups[ $m['group'] ] ?? '' ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<script>
		jQuery( function ( $ ) {
			var $list = $( '#twtc-members' );
			$list.sortable( { handle: '.twtc-handle', axis: 'y', placeholder: 'ui-sortable-placeholder' } );
			$( '[data-twtc-selection]' ).on( 'change', function () {
				var all = this.value === 'all' && this.checked;
				$list.toggleClass( 'is-all', all ).sortable( all ? 'disable' : 'enable' );
			} );
			if ( $list.hasClass( 'is-all' ) ) { $list.sortable( 'disable' ); }
		} );
		</script>
		<?php
	}
}
