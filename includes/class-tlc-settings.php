<?php
/**
 * Admin settings page, WordPress Settings API registration, and live Site Key verification.
 *
 * @package TalkLiveChat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TalkLiveChat_Settings {

	/**
	 * Register WordPress admin hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_talklivechat_verify_key', array( $this, 'ajax_verify_site_key' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TALKLIVECHAT_PLUGIN_FILE ), array( $this, 'add_action_links' ) );
		add_action( 'admin_notices', array( $this, 'maybe_render_setup_notice' ) );
	}

	/**
	 * Add Settings link to the Plugins list row.
	 *
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public function add_action_links( $links ) {
		$settings_url  = admin_url( 'admin.php?page=talklivechat' );
		$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'talklivechat' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Add top-level TalkLiveChat menu in WordPress Admin.
	 */
	public function add_menu_page() {
		add_menu_page(
			__( 'TalkLiveChat Settings', 'talklivechat' ),
			__( 'TalkLiveChat', 'talklivechat' ),
			'manage_options',
			'talklivechat',
			array( $this, 'render_settings_page' ),
			'dashicons-format-chat',
			81
		);
	}

	/**
	 * Register plugin settings with strict sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'talklivechat_settings_group',
			TALKLIVECHAT_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => talklivechat_get_options(),
			)
		);
	}

	/**
	 * Sanitize and normalize saved plugin options.
	 * Also extracts data-site & data-color automatically if a user pastes the full <script> snippet.
	 *
	 * @param mixed $input Raw POST input.
	 * @return array<string, mixed>
	 */
	public function sanitize_options( $input ) {
		$current = talklivechat_get_options();
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$raw_key = isset( $input['site_key'] ) ? trim( (string) wp_unslash( $input['site_key'] ) ) : '';
		$extracted_color = '';

		// Support pasting full <script src="..." data-site="mlc_..." data-color="#1F5B3A" async></script>
		if ( preg_match( '/data-site\s*=\s*["\']([a-zA-Z0-9_-]{6,80})["\']/i', $raw_key, $m ) ) {
			$raw_key = $m[1];
		}
		if ( isset( $input['site_key'] ) && preg_match( '/data-color\s*=\s*["\'](#[0-9a-fA-F]{3,8})["\']/i', (string) wp_unslash( $input['site_key'] ), $cm ) ) {
			$extracted_color = $cm[1];
		}

		$site_key = preg_replace( '/[^a-zA-Z0-9_-]/', '', sanitize_text_field( $raw_key ) );
		if ( strlen( $site_key ) > 80 ) {
			$site_key = substr( $site_key, 0, 80 );
		}

		$raw_url = isset( $input['app_url'] ) ? trim( (string) wp_unslash( $input['app_url'] ) ) : TALKLIVECHAT_DEFAULT_APP_URL;
		$app_url = esc_url_raw( rtrim( $raw_url, '/' ), array( 'https', 'http' ) );
		if ( empty( $app_url ) ) {
			$app_url = TALKLIVECHAT_DEFAULT_APP_URL;
		}

		$raw_color = $extracted_color !== '' ? $extracted_color : ( isset( $input['primary_color'] ) ? (string) wp_unslash( $input['primary_color'] ) : '#1F5B3A' );
		$color     = sanitize_hex_color( $raw_color );
		if ( empty( $color ) ) {
			$color = '#1F5B3A';
		}

		$allowed_modes = array( 'all', 'front_only', 'exclude_ids', 'include_ids' );
		$display_mode  = isset( $input['display_mode'] ) ? sanitize_key( (string) $input['display_mode'] ) : 'all';
		if ( ! in_array( $display_mode, $allowed_modes, true ) ) {
			$display_mode = 'all';
		}

		// Clean comma-separated numeric page/post IDs
		$raw_ids   = isset( $input['page_ids'] ) ? sanitize_text_field( (string) wp_unslash( $input['page_ids'] ) ) : '';
		$id_parts  = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
		$clean_ids = implode( ', ', array_unique( $id_parts ) );

		$clean = array(
			'enabled'          => ! empty( $input['enabled'] ) ? 1 : 0,
			'site_key'         => $site_key,
			'app_url'          => $app_url,
			'primary_color'    => $color,
			'hide_for_admins'  => ! empty( $input['hide_for_admins'] ) ? 1 : 0,
			'display_mode'     => $display_mode,
			'page_ids'         => $clean_ids,
			'connected_name'   => isset( $input['connected_name'] ) ? sanitize_text_field( (string) wp_unslash( $input['connected_name'] ) ) : '',
			'connected_domain' => isset( $input['connected_domain'] ) ? sanitize_text_field( (string) wp_unslash( $input['connected_domain'] ) ) : '',
		);

		if ( $site_key !== $current['site_key'] && empty( $clean['connected_name'] ) ) {
			$clean['connected_name']   = '';
			$clean['connected_domain'] = '';
		}

		return $clean;
	}

	/**
	 * Enqueue admin CSS & JS only on our settings page.
	 *
	 * @param string $hook_suffix Current WP admin page hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_talklivechat' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'talklivechat-admin',
			TALKLIVECHAT_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			TALKLIVECHAT_VERSION
		);

		wp_enqueue_script(
			'talklivechat-admin',
			TALKLIVECHAT_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			TALKLIVECHAT_VERSION,
			true
		);

		wp_localize_script(
			'talklivechat-admin',
			'talklivechatAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'talklivechat_verify_nonce' ),
				'i18n'    => array(
					'verifying'  => __( 'Verifying connection...', 'talklivechat' ),
					'verifyBtn'  => __( 'Verify Site Key', 'talklivechat' ),
					'missingKey' => __( 'Please enter your TalkLiveChat Site Key first.', 'talklivechat' ),
					'netError'   => __( 'Could not reach the TalkLiveChat server. Please check the URL and try again.', 'talklivechat' ),
					'extracted'  => __( 'Site Key automatically extracted from your embed snippet!', 'talklivechat' ),
				),
			)
		);
	}

	/**
	 * Gentle onboarding notice when plugin is active without a Site Key yet.
	 */
	public function maybe_render_setup_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( $screen && 'toplevel_page_talklivechat' === $screen->id ) {
			return;
		}

		$opts = talklivechat_get_options();
		if ( ! empty( $opts['site_key'] ) ) {
			return;
		}

		$settings_url = admin_url( 'admin.php?page=talklivechat' );
		echo '<div class="notice notice-info is-dismissible"><p>';
		printf(
			wp_kses(
				/* translators: %s: link to TalkLiveChat settings page */
				__( '<strong>TalkLiveChat</strong> is installed! Enter your Site Key in <a href="%s">TalkLiveChat Settings</a> to activate your live chat &amp; AI support widget.', 'talklivechat' ),
				array(
					'strong' => array(),
					'a'      => array( 'href' => array() ),
				)
			),
			esc_url( $settings_url )
		);
		echo '</p></div>';
	}

	/**
	 * AJAX handler: Verify Site Key live against TalkLiveChat's existing /api/widget_config.php endpoint.
	 */
	public function ajax_verify_site_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'talklivechat' ) ), 403 );
		}

		check_ajax_referer( 'talklivechat_verify_nonce', 'nonce' );

		$raw_key = isset( $_POST['site_key'] ) ? trim( (string) wp_unslash( $_POST['site_key'] ) ) : '';
		if ( preg_match( '/data-site\s*=\s*["\']([a-zA-Z0-9_-]{6,80})["\']/i', $raw_key, $m ) ) {
			$raw_key = $m[1];
		}
		$site_key = preg_replace( '/[^a-zA-Z0-9_-]/', '', sanitize_text_field( $raw_key ) );

		$raw_url = isset( $_POST['app_url'] ) ? trim( (string) wp_unslash( $_POST['app_url'] ) ) : TALKLIVECHAT_DEFAULT_APP_URL;
		$app_url = esc_url_raw( rtrim( $raw_url, '/' ), array( 'https', 'http' ) );
		if ( empty( $app_url ) ) {
			$app_url = TALKLIVECHAT_DEFAULT_APP_URL;
		}

		if ( '' === $site_key ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid Site Key.', 'talklivechat' ) ), 400 );
		}

		$endpoint = add_query_arg(
			array( 'site' => $site_key ),
			$app_url . '/api/widget_config.php'
		);

		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %s: error message */
						__( 'Connection error: %s', 'talklivechat' ),
						$response->get_error_message()
					),
				),
				502
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( 200 !== $code || ! is_array( $data ) || empty( $data['ok'] ) ) {
			$err_msg = ( is_array( $data ) && ! empty( $data['error'] ) && 'site_not_found' === $data['error'] )
				? __( 'Site Key not found. Copy the exact Site Key from your TalkLiveChat Websites dashboard.', 'talklivechat' )
				: __( 'Could not verify Site Key. Please check your key and server URL.', 'talklivechat' );

			wp_send_json_error( array( 'message' => $err_msg ), 404 );
		}

		$site_name   = isset( $data['site']['name'] ) ? sanitize_text_field( (string) $data['site']['name'] ) : '';
		$site_domain = isset( $data['site']['domain'] ) ? sanitize_text_field( (string) $data['site']['domain'] ) : '';
		$color       = isset( $data['config']['primary_color'] ) ? sanitize_hex_color( (string) $data['config']['primary_color'] ) : '';

		wp_send_json_success(
			array(
				'site_key' => $site_key,
				'name'     => $site_name,
				'domain'   => $site_domain,
				'color'    => $color ? $color : '#1F5B3A',
				'message'  => sprintf(
					/* translators: 1: site name, 2: site domain */
					__( 'Connected to %1$s (%2$s). Click "Save Changes" to activate on your site.', 'talklivechat' ),
					$site_name ? $site_name : __( 'your workspace', 'talklivechat' ),
					$site_domain ? $site_domain : $site_key
				),
			)
		);
	}

	/**
	 * Render the TalkLiveChat WordPress Admin settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts        = talklivechat_get_options();
		$is_active   = ! empty( $opts['enabled'] ) && ! empty( $opts['site_key'] );
		$app_url     = rtrim( (string) $opts['app_url'], '/' );
		$sites_url   = $app_url . '/sites';
		$inbox_url   = $app_url . '/inbox';
		$signup_url  = $app_url . '/register';
		?>
		<div class="wrap tlc-wp-wrap">
			<div class="tlc-wp-hero">
				<div class="tlc-wp-hero-left">
					<span class="tlc-wp-badge"><?php esc_html_e( 'LIVE CHAT & AI SUPPORT', 'talklivechat' ); ?></span>
					<h1><?php esc_html_e( 'TalkLiveChat for WordPress', 'talklivechat' ); ?></h1>
					<p><?php esc_html_e( 'Connect your WordPress site to real-time live chat, 24/7 Google Gemini AI replies, and automatic offline email-to-chat ticketing—with zero page slowdown.', 'talklivechat' ); ?></p>
				</div>
				<div class="tlc-wp-hero-actions">
					<?php if ( $is_active ) : ?>
						<span class="tlc-wp-status is-live"><span class="tlc-wp-dot"></span><?php esc_html_e( 'Widget Active', 'talklivechat' ); ?></span>
						<a href="<?php echo esc_url( $inbox_url ); ?>" target="_blank" rel="noopener noreferrer" class="tlc-wp-btn tlc-wp-btn-peach">
							<?php esc_html_e( 'Open Live Inbox', 'talklivechat' ); ?> &rarr;
						</a>
					<?php else : ?>
						<span class="tlc-wp-status is-idle"><span class="tlc-wp-dot"></span><?php esc_html_e( 'Setup Needed', 'talklivechat' ); ?></span>
						<a href="<?php echo esc_url( $signup_url ); ?>" target="_blank" rel="noopener noreferrer" class="tlc-wp-btn tlc-wp-btn-peach">
							<?php esc_html_e( 'Create Free Account', 'talklivechat' ); ?> &rarr;
						</a>
					<?php endif; ?>
				</div>
			</div>

			<?php settings_errors( TALKLIVECHAT_OPTION_KEY ); ?>

			<div class="tlc-wp-grid">
				<div class="tlc-wp-card">
					<h2><?php esc_html_e( 'Widget Connection & Display Rules', 'talklivechat' ); ?></h2>
					<p class="tlc-wp-muted"><?php esc_html_e( 'Paste your Site Key (or your entire TalkLiveChat embed snippet—we will extract the key automatically).', 'talklivechat' ); ?></p>

					<form method="post" action="options.php" id="tlcWpSettingsForm">
						<?php settings_fields( 'talklivechat_settings_group' ); ?>
						<input type="hidden" id="tlcConnectedName" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[connected_name]" value="<?php echo esc_attr( $opts['connected_name'] ); ?>">
						<input type="hidden" id="tlcConnectedDomain" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[connected_domain]" value="<?php echo esc_attr( $opts['connected_domain'] ); ?>">

						<div class="tlc-wp-field">
							<label class="tlc-wp-toggle-row" for="tlcEnabled">
								<input type="checkbox" id="tlcEnabled" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[enabled]" value="1" <?php checked( 1, (int) $opts['enabled'] ); ?>>
								<span><strong><?php esc_html_e( 'Enable Live Chat Widget on Website', 'talklivechat' ); ?></strong></span>
							</label>
						</div>

						<div class="tlc-wp-field">
							<label for="tlcSiteKey"><?php esc_html_e( 'TalkLiveChat Site Key', 'talklivechat' ); ?> <span class="tlc-req">*</span></label>
							<div class="tlc-wp-input-row">
								<input type="text" id="tlcSiteKey" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[site_key]" value="<?php echo esc_attr( $opts['site_key'] ); ?>" placeholder="e.g. mlc_a91f3e2c8b" class="regular-text" autocomplete="off">
								<button type="button" id="tlcVerifyBtn" class="tlc-wp-btn tlc-wp-btn-outline">
									<?php esc_html_e( 'Verify Site Key', 'talklivechat' ); ?>
								</button>
							</div>
							<p class="description">
								<?php
								printf(
									wp_kses(
										/* translators: %s: link to TalkLiveChat Websites page */
										__( 'Find your Site Key in <a href="%s" target="_blank" rel="noopener noreferrer">TalkLiveChat &rarr; Websites</a>.', 'talklivechat' ),
										array(
											'a' => array(
												'href'   => array(),
												'target' => array(),
												'rel'    => array(),
											),
										)
									),
									esc_url( $sites_url )
								);
								?>
							</p>
							<div id="tlcVerifyFeedback" class="tlc-wp-feedback" style="display:none;"></div>
							<?php if ( ! empty( $opts['connected_name'] ) ) : ?>
								<div class="tlc-wp-connected-pill">
									&#10003; <?php echo esc_html( $opts['connected_name'] ); ?>
									<?php if ( ! empty( $opts['connected_domain'] ) ) : ?>
										<span>(<?php echo esc_html( $opts['connected_domain'] ); ?>)</span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="tlc-wp-field-row">
							<div class="tlc-wp-field">
								<label for="tlcPrimaryColor"><?php esc_html_e( 'Initial Launcher Color', 'talklivechat' ); ?></label>
								<div class="tlc-wp-color-row">
									<input type="color" id="tlcColorPicker" value="<?php echo esc_attr( $opts['primary_color'] ); ?>" aria-label="<?php esc_attr_e( 'Choose launcher color', 'talklivechat' ); ?>">
									<input type="text" id="tlcPrimaryColor" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[primary_color]" value="<?php echo esc_attr( $opts['primary_color'] ); ?>" maxlength="9" style="width:110px;">
								</div>
								<p class="description"><?php esc_html_e( 'Used for instant first paint; automatically syncs with your TalkLiveChat dashboard branding.', 'talklivechat' ); ?></p>
							</div>

							<div class="tlc-wp-field">
								<label for="tlcDisplayMode"><?php esc_html_e( 'Where to Show Widget', 'talklivechat' ); ?></label>
								<select id="tlcDisplayMode" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[display_mode]">
									<option value="all" <?php selected( $opts['display_mode'], 'all' ); ?>><?php esc_html_e( 'Entire Website (Recommended)', 'talklivechat' ); ?></option>
									<option value="front_only" <?php selected( $opts['display_mode'], 'front_only' ); ?>><?php esc_html_e( 'Homepage Only', 'talklivechat' ); ?></option>
									<option value="exclude_ids" <?php selected( $opts['display_mode'], 'exclude_ids' ); ?>><?php esc_html_e( 'All Pages Except Specific IDs', 'talklivechat' ); ?></option>
									<option value="include_ids" <?php selected( $opts['display_mode'], 'include_ids' ); ?>><?php esc_html_e( 'Only Specific Page/Post IDs', 'talklivechat' ); ?></option>
								</select>
							</div>
						</div>

						<div class="tlc-wp-field" id="tlcPageIdsWrap" style="<?php echo in_array( $opts['display_mode'], array( 'exclude_ids', 'include_ids' ), true ) ? '' : 'display:none;'; ?>">
							<label for="tlcPageIds"><?php esc_html_e( 'Page / Post IDs (comma-separated)', 'talklivechat' ); ?></label>
							<input type="text" id="tlcPageIds" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[page_ids]" value="<?php echo esc_attr( $opts['page_ids'] ); ?>" placeholder="e.g. 12, 45, 108" class="regular-text">
							<p class="description"><?php esc_html_e( 'Enter WordPress page or post IDs separated by commas.', 'talklivechat' ); ?></p>
						</div>

						<div class="tlc-wp-field">
							<label class="tlc-wp-toggle-row" for="tlcHideAdmins">
								<input type="checkbox" id="tlcHideAdmins" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[hide_for_admins]" value="1" <?php checked( 1, (int) $opts['hide_for_admins'] ); ?>>
								<span><?php esc_html_e( 'Hide widget for logged-in WordPress Administrators', 'talklivechat' ); ?></span>
							</label>
						</div>

						<details class="tlc-wp-advanced">
							<summary><?php esc_html_e( 'Advanced: Custom TalkLiveChat Server URL', 'talklivechat' ); ?></summary>
							<div class="tlc-wp-field" style="margin-top:12px; margin-bottom:0;">
								<label for="tlcAppUrl"><?php esc_html_e( 'TalkLiveChat Base URL', 'talklivechat' ); ?></label>
								<input type="url" id="tlcAppUrl" name="<?php echo esc_attr( TALKLIVECHAT_OPTION_KEY ); ?>[app_url]" value="<?php echo esc_attr( $opts['app_url'] ); ?>" placeholder="https://talklivechat.com" class="regular-text">
								<p class="description"><?php esc_html_e( 'Leave as https://talklivechat.com unless connecting to a self-hosted TalkLiveChat server.', 'talklivechat' ); ?></p>
							</div>
						</details>

						<div class="tlc-wp-submit-row">
							<button type="submit" class="tlc-wp-btn tlc-wp-btn-primary">
								<?php esc_html_e( 'Save Changes', 'talklivechat' ); ?>
							</button>
						</div>
					</form>
				</div>

				<div class="tlc-wp-side">
					<div class="tlc-wp-card">
						<h3><?php esc_html_e( 'Quick 3-Step Setup', 'talklivechat' ); ?></h3>
						<ol class="tlc-wp-steps">
							<li>
								<strong><?php esc_html_e( 'Create your free account', 'talklivechat' ); ?></strong>
								<span><?php esc_html_e( 'Start a 30-day free trial at talklivechat.com (no credit card needed).', 'talklivechat' ); ?></span>
							</li>
							<li>
								<strong><?php esc_html_e( 'Copy your Site Key', 'talklivechat' ); ?></strong>
								<span><?php esc_html_e( 'Open Websites in your TalkLiveChat dashboard and copy your Site Key or embed snippet.', 'talklivechat' ); ?></span>
							</li>
							<li>
								<strong><?php esc_html_e( 'Verify & Save', 'talklivechat' ); ?></strong>
								<span><?php esc_html_e( 'Paste it on the left, click Verify Site Key, and save. Your lazy-loaded widget goes live instantly.', 'talklivechat' ); ?></span>
							</li>
						</ol>
					</div>

					<div class="tlc-wp-card">
						<h3><?php esc_html_e( 'Page Builder Shortcode', 'talklivechat' ); ?></h3>
						<p class="tlc-wp-muted" style="margin-bottom:10px;"><?php esc_html_e( 'Drop a click-to-chat CTA button inside Elementor, Divi, Gutenberg, or WooCommerce pages:', 'talklivechat' ); ?></p>
						<code class="tlc-wp-code">[talklivechat_button text="Chat with us" style="peach"]</code>
						<p class="description" style="margin-top:8px;"><?php esc_html_e( 'Supported styles: peach (default), teal, or outline.', 'talklivechat' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
