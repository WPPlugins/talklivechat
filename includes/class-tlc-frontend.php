<?php
/**
 * Frontend widget loader (wp_enqueue_script + script_loader_tag) and CTA shortcode.
 *
 * @package TalkLiveChat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TalkLiveChat_Frontend {

	/**
	 * Script handle used for wp_enqueue_script.
	 *
	 * @var string
	 */
	const SCRIPT_HANDLE = 'talklivechat-widget';

	/**
	 * Cached active options for the current request.
	 *
	 * @var array<string, mixed>|null
	 */
	private $active_options = null;

	/**
	 * Register frontend hooks.
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_widget' ) );
		add_filter( 'script_loader_tag', array( $this, 'add_widget_script_attributes' ), 10, 3 );
		add_shortcode( 'talklivechat_button', array( $this, 'render_button_shortcode' ) );
	}

	/**
	 * Determine whether the widget should load on the current frontend page.
	 * Automatically skips admin, previews, Elementor/Divi builders, REST, and AJAX.
	 *
	 * @param array<string, mixed> $opts Plugin options.
	 * @return bool
	 */
	public function should_display_widget( $opts ) {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}

		// Skip inside popular WordPress page builder editors so builder canvases stay clean.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['et_fb'] ) || isset( $_GET['fl_builder'] ) || is_customize_preview() ) {
			return false;
		}

		if ( empty( $opts['enabled'] ) || empty( $opts['site_key'] ) ) {
			return false;
		}

		if ( ! empty( $opts['hide_for_admins'] ) && current_user_can( 'manage_options' ) ) {
			return false;
		}

		$mode = isset( $opts['display_mode'] ) ? (string) $opts['display_mode'] : 'all';

		if ( 'front_only' === $mode ) {
			return is_front_page();
		}

		if ( 'exclude_ids' === $mode || 'include_ids' === $mode ) {
			$ids = array_filter( array_map( 'absint', explode( ',', (string) $opts['page_ids'] ) ) );
			$current_id = get_queried_object_id();
			$in_list    = $current_id > 0 && in_array( $current_id, $ids, true );

			if ( 'exclude_ids' === $mode ) {
				return ! $in_list;
			}
			return $in_list;
		}

		return true;
	}

	/**
	 * Enqueue TalkLiveChat's lightweight async embed script via standard WordPress APIs.
	 */
	public function maybe_enqueue_widget() {
		$opts = talklivechat_get_options();
		if ( ! $this->should_display_widget( $opts ) ) {
			return;
		}

		$this->active_options = $opts;

		$app_url    = rtrim( (string) $opts['app_url'], '/' );
		$script_src = esc_url_raw( $app_url . '/widget/embed.js' );

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			$script_src,
			array(),
			TALKLIVECHAT_VERSION,
			true
		);
	}

	/**
	 * Attach data-site, data-color, and async attributes to the enqueued widget script tag.
	 *
	 * @param string $tag    HTML script tag.
	 * @param string $handle Enqueued script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public function add_widget_script_attributes( $tag, $handle, $src ) {
		if ( self::SCRIPT_HANDLE !== $handle || empty( $this->active_options ) ) {
			return $tag;
		}

		$site_key = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $this->active_options['site_key'] );
		$color    = sanitize_hex_color( (string) $this->active_options['primary_color'] );
		if ( empty( $color ) ) {
			$color = '#1F5B3A';
		}

		$attrs = sprintf(
			' data-site="%s" data-color="%s" async',
			esc_attr( $site_key ),
			esc_attr( $color )
		);

		return str_replace( ' src=', $attrs . ' src=', $tag );
	}

	/**
	 * Shortcode [talklivechat_button text="Chat with us" style="peach"]
	 * Lets site builders (Elementor, Divi, Gutenberg) place a click-to-chat CTA button anywhere.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_button_shortcode( $atts ) {
		$opts = talklivechat_get_options();
		if ( empty( $opts['enabled'] ) || empty( $opts['site_key'] ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'text'  => __( 'Chat with us', 'talklivechat' ),
				'style' => 'peach', // peach | teal | outline
			),
			$atts,
			'talklivechat_button'
		);

		$style = in_array( $atts['style'], array( 'peach', 'teal', 'outline' ), true ) ? $atts['style'] : 'peach';
		$label = sanitize_text_field( (string) $atts['text'] );

		// Enqueue tiny inline styles & click handler once when shortcode is used.
		wp_register_style( 'talklivechat-shortcode', false, array(), TALKLIVECHAT_VERSION );
		wp_enqueue_style( 'talklivechat-shortcode' );
		wp_add_inline_style(
			'talklivechat-shortcode',
			'.tlc-sc-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:999px;font-weight:700;font-size:14.5px;line-height:1.2;border:1.5px solid transparent;cursor:pointer;transition:transform .16s ease,box-shadow .16s ease,background .16s ease;text-decoration:none;}' .
			'.tlc-sc-btn:hover{transform:translateY(-1.5px);}' .
			'.tlc-sc-btn--peach{background:#F59E7B;color:#fff;box-shadow:0 8px 22px rgba(245,158,123,.36);}' .
			'.tlc-sc-btn--peach:hover{background:#E5825B;color:#fff;}' .
			'.tlc-sc-btn--teal{background:#1F5B3A;color:#fff;box-shadow:0 8px 20px rgba(31,91,58,.24);}' .
			'.tlc-sc-btn--teal:hover{background:#143D26;color:#fff;}' .
			'.tlc-sc-btn--outline{background:#fff;color:#1F5B3A;border-color:#1F5B3A;}' .
			'.tlc-sc-btn--outline:hover{background:#E4F2EA;color:#143D26;}'
		);

		wp_register_script( 'talklivechat-shortcode-js', false, array(), TALKLIVECHAT_VERSION, true );
		wp_enqueue_script( 'talklivechat-shortcode-js' );
		wp_add_inline_script(
			'talklivechat-shortcode-js',
			'document.addEventListener("click",function(e){var btn=e.target.closest(".tlc-sc-btn");if(!btn)return;var launcher=document.getElementById("mlc-launcher");if(launcher){launcher.click();}});'
		);

		return sprintf(
			'<button type="button" class="tlc-sc-btn tlc-sc-btn--%s">%s</button>',
			esc_attr( $style ),
			esc_html( $label )
		);
	}
}
