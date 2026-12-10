=== TalkLiveChat ===
Contributors: archangelxris, Richard Xris
Tags: live chat, ai chat, customer support, chatbot, woocommerce chat
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add real-time live chat, 24/7 Google Gemini AI replies, and offline email-to-chat continuity to WordPress, WooCommerce, Elementor, and Divi.

== Description ==

**TalkLiveChat** connects your WordPress website to a lightweight, real-time live chat and AI customer support widget in under 3 minutes—no coding required.

Designed for speed and clean site-builder workflows, TalkLiveChat lazy-loads its chat iframe only when a visitor opens the chat, keeping your Core Web Vitals fast.

### Key Features

* **Instant Lazy-Loaded Live Chat Widget**: Lightweight asynchronous embed with cached widget configuration so passive visitors experience zero page slowdown.
* **Works With Every Page Builder**: Seamlessly compatible with Gutenberg, Elementor, Divi, Beaver Builder, WooCommerce, and Classic Themes (automatically hidden inside builder preview canvases).
* **Smart Display Rules**: Show the widget site-wide, on the homepage only, exclude specific page/post IDs, or target specific pages only—plus an option to hide the widget for logged-in WordPress Administrators.
* **Click-to-Chat Shortcode**: Place a styled chat trigger button anywhere inside Elementor, Divi, or Gutenberg using `[talklivechat_button text="Chat with us" style="peach"]`.
* **24/7 Google Gemini AI Assistant** *(TalkLiveChat Pro)*: Answer visitor questions automatically from your private Knowledge Base with seamless human handover.
* **Automatic Offline Email-to-Chat Continuity**: When a visitor leaves your site, replies are automatically emailed to them—and their email replies appear straight back inside your live chat inbox.
* **One-Click Site Key Verification**: Paste your Site Key (or full embed snippet) and verify your connection right inside WordPress Admin.

### External Service Disclosure

This plugin connects your WordPress site to the **TalkLiveChat** cloud messaging service (`https://talklivechat.com`, or your custom self-hosted TalkLiveChat server URL if configured in Advanced Settings) in order to render the live chat widget and sync customer conversations:

* **Widget Loader & Configuration**: When enabled on frontend pages, the plugin loads `https://talklivechat.com/widget/embed.js` and fetches public launcher styling from `https://talklivechat.com/api/widget_config.php?site=<your-site-key>`.
* **Admin Connection Verification**: When an administrator manually clicks "Verify Site Key" in WordPress Admin, WordPress sends a single GET request to `https://talklivechat.com/api/widget_config.php` to confirm the Site Key and retrieve the connected site name and brand color.
* **Visitor Chat Data**: When a visitor opens the chat widget and sends a message, their chat messages (and any name/email they voluntarily enter) are transmitted to and stored by TalkLiveChat on behalf of the website owner.

Please review TalkLiveChat's policies before enabling this service:
* Terms of Service: [https://talklivechat.com/terms](https://talklivechat.com/terms)
* Privacy Policy: [https://talklivechat.com/privacy](https://talklivechat.com/privacy)
* GDPR Compliance: [https://talklivechat.com/gdpr](https://talklivechat.com/gdpr)

== Installation ==

1. Upload the `talklivechat` folder to `/wp-content/plugins/`, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **TalkLiveChat** in your WordPress Admin sidebar.
4. Create a free 30-day trial account at [https://talklivechat.com/register](https://talklivechat.com/register) if you do not have one yet.
5. Copy your **Site Key** (or full embed snippet) from **TalkLiveChat → Websites**, paste it into the **Site Key** field, click **Verify Site Key**, and click **Save Changes**.

== Frequently Asked Questions ==

= Do I need a TalkLiveChat account to use this plugin? =

Yes. TalkLiveChat offers a 30-day free trial with no credit card required at [https://talklivechat.com/register](https://talklivechat.com/register), followed by flexible Basic and Pro plans.

= Will the chat widget slow down my WordPress site? =

No. The plugin loads a tiny asynchronous script (`embed.js`) and lazy-loads the chat iframe only when a visitor actually clicks the launcher or an auto-popup triggers.

= Does it work with Elementor, Divi, Gutenberg, and WooCommerce? =

Yes. The widget automatically detects and hides itself inside Elementor, Divi, Beaver Builder, and WordPress Customizer preview canvases so your editing experience stays uncluttered. You can also place click-to-chat CTA buttons anywhere using `[talklivechat_button text="Chat with us" style="peach"]`.

= Can I hide the chat widget on specific pages or for admins? =

Yes. Inside **TalkLiveChat Settings**, you can hide the widget for logged-in WordPress Administrators and configure display rules (Entire Website, Homepage Only, Exclude Page IDs, or Include Only Page IDs).

= Does uninstalling the plugin clean up my WordPress database? =

Yes. When you uninstall TalkLiveChat from the Plugins screen, `uninstall.php` cleanly removes all saved `talklivechat_options` from `wp_options`.

== Screenshots ==

1. TalkLiveChat WordPress Admin settings page with one-click Site Key verification and display rules.
2. Brand-matched live chat widget running on a WordPress site.
3. Unified TalkLiveChat live inbox with real-time chat, Gemini AI replies, and offline email continuity.

== Changelog ==

= 1.0.0 =
* Initial public release for WordPress.org.
* Lightweight async widget embed via `wp_enqueue_script` and `script_loader_tag`.
* Smart Site Key / embed snippet paste extraction and live AJAX connection verification.
* Display targeting rules (entire site, homepage only, include/exclude page IDs, hide for admins).
* Elementor, Divi, Beaver Builder, and Customizer editor preview exclusion.
* Click-to-chat CTA shortcode `[talklivechat_button]` in `peach`, `teal`, and `outline` styles.

== Upgrade Notice ==

= 1.0.0 =
Initial release of the official TalkLiveChat plugin for WordPress.
