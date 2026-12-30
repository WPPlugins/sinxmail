=== SinxMail Email Marketing ===
Contributors: syntaxencode
Tags: email marketing, newsletter, woocommerce, contact form, smtp
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress email marketing, newsletter studio, Gutenberg block, forms, WooCommerce recovery & wp_mail() bridge.

== Description ==

**SinxMail Email Marketing** turns your WordPress dashboard into a complete email marketing & automation studio — built to be **effortless for beginners with zero CSS knowledge**, yet **powerful enough for web developers who want full Custom CSS and HTML control**.

Connect your workspace in 1 click, match any WordPress theme automatically, collect subscribers from every popular contact form, and send high-deliverability newsletters right from WP Admin.

### 1. Complete, Unlocked WordPress Email Studio

Every tool built inside this WordPress plugin is **100% unlocked and free to use** directly inside your WordPress admin — no locked plugin features, no license checks:

* **Zero-Code Visual Email Styler & 5 Presets:** Instantly style newsletters with *My Site DNA*, *Modern Clean*, *Luxury Dark*, *Magazine*, or *Shop Promo*, plus live visual pickers for colors, button radius (`4px`/`10px`/`24px`), header layout, typography, and width (`560–660px`).
* **Automatic Site CSS & Brand DNA Sync:** Extracts colors, fonts, button radius, and logos automatically across **Gutenberg Block Themes (`theme.json`), Elementor, Divi, Astra, Kadence, GeneratePress, Blocksy, Bricks, Avada**, and Customizer CSS.
* **1-Click Building Blocks & WooCommerce Product Cards:** Insert Gmail & Outlook-safe `+ CTA Button`, `+ Coupon Box`, `+ 2 Columns`, `+ Callout Box`, `+ Divider`, `+ Social Row`, WP Media Library images, published Posts/Pages/Events, and **WooCommerce Product Cards** directly inside WordPress.
* **Developer Custom CSS Studio, WP Templates & HTML Export:** Write custom `<style>` and `@media` responsive rules with instant **Live Inbox Preview**, 1-click *Import Site Starter Snippet*, **Save as WordPress Template**, and **Clean `.html` Export**.
* **Native Gutenberg Block (`SinxMail Subscribe Form`) & Shortcode:** Customize Dark/Light/Minimal/Brand themes and Vertical/Inline layouts visually.
* **Multi-List Selection, Campaign Scheduling & Test Email Sending:** All studio controls are fully enabled and pass through directly to your connected SinxMail Cloud workspace.

### 2. Universal Form & WordPress Content Integration

* **Works With Your Favorite Form Plugin:** Automatically sync consenting leads from **Contact Form 7, WPForms, Elementor Pro Forms, Fluent Forms, Gravity Forms, Ninja Forms, Forminator**, `[sinxmail_form]`, **Gutenberg Block**, and **WordPress User Registration** — with optional Strict Consent Mode (`sinxmail-subscribe`).
* **Post, Page & Event to Newsletter:** Filter and search published Posts, Pages, and Events right inside Email Studio, or click **"Open in WP Studio Composer ->"** from the WordPress Post Editor sidebar.
* **Interactive Desktop & Mobile Preview + Readiness Score:** Inspect 600px Desktop and 375px Mobile inbox rendering alongside a real-time 0–100% Campaign Readiness Score before hitting send.
* **Optional `wp_mail()` AWS SES Bridge:** Route transactional WordPress & WooCommerce emails reliably with automatic native fallback.
* **Multilingual Built-In Academy:** Step-by-step Quick-Start Tips and Manual in **English, German, and Hungarian (`EN / DE / HU`)**.

### Need Custom Features or Agency Integration?
Have a custom CRM, ERP, invoicing, or specialized WordPress workflow in mind? **Let us know!** Our engineering team builds custom integrations and tailored features on request — reach us anytime at **[info@sinxstudio.com](mailto:info@sinxstudio.com)** or via the **Cloud Automations** screen inside your plugin.

== External services ==

This plugin connects your WordPress site to the **SinxMail Cloud API** (`https://www.getdispatchy.com`, operated by **SYNTAX-ENCODE Kft.**) when you connect your workspace and enable features:

* **Service provider:** SYNTAX-ENCODE Kft. (SinxMail Cloud Infrastructure, official contact: info@sinxstudio.com) — [https://getdispatchy.com](https://getdispatchy.com)
* **Terms of Service:** [https://getdispatchy.com/en/legal/terms](https://getdispatchy.com/en/legal/terms)
* **Privacy Policy:** [https://getdispatchy.com/en/legal/privacy](https://getdispatchy.com/en/legal/privacy)
* **Data transmitted:**
  * **1-Click Workspace Connection & Status (`/wp-connect`, `/api/v1/workspaces/status`, `/api/v1/lists`):** API key authentication header and WordPress site URL/name during explicit admin connection.
  * **Subscriber Sign-Up & Form Sync (`/api/v1/subscribers/sync`):** Subscriber email, optional name, form source label, site locale, and chosen list ID when a visitor subscribes or submits an enabled consenting form.
  * **Newsletter Studio, Campaigns & Reports (`/api/v1/campaigns*`, `/api/v1/templates`, `/api/v1/ai/copywriter`):** Campaign subject, HTML body, optional brand theme tokens / developer custom CSS, target list IDs, optional schedule time, and user-initiated AI prompt/keywords when an admin sends, previews, generates copy, or opens campaign reports.
  * **WooCommerce Sync (`/api/v1/ecommerce/*`):** Product catalog metadata, cart items/total/recovery link, and order completion confirmation when WooCommerce sync is enabled.
  * **Transactional Email Bridge (`/api/v1/transactional/send`):** Recipient email, subject, and HTML message body only when the `wp_mail()` bridge option is explicitly enabled.
  * **Popup Widget Configuration (`/api/v1/widget/popup-config`):** Fetches cached JSON display/trigger settings (title, description, theme color, trigger rule) when the Popup Widget option is explicitly enabled; the popup script itself is bundled and executed locally from the plugin.

== Installation ==

1. Upload the `sinxmail` folder to `/wp-content/plugins/` or install directly from the WordPress Plugin Directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **SinxMail** in your WordPress admin sidebar and click **Connect with SinxMail (1-Click)** (takes 10 seconds, free up to 500 subscribers).
4. Pick your default list and embed the **SinxMail Subscribe Form** Gutenberg block (or `[sinxmail_form theme="light" layout="inline"]`), or enable automatic sync with your existing contact forms.
5. Open **SinxMail -> Send Newsletter**, choose a No-Code Style Preset (or write Custom CSS), check the Desktop/Mobile preview, and launch!

== Screenshots ==

1. 1-Click WordPress & WooCommerce Connection, Active Auto-Sync (CF7, WPForms, Elementor, Woo), and AWS SES wp_mail() Bridge.
2. SinxMail Newsletter Studio with 1-click blocks, Merge Tags, Readiness Score, and Live Inbox Preview.
3. 1-Click Visual Theme Presets (My Site DNA, Modern Clean, Luxury Dark, Magazine, Shop Promo) and Developer Custom CSS Studio.
4. Native Gutenberg Subscribe Form block and universal WordPress form integrations.

== Frequently Asked Questions ==

= Can non-technical users create great-looking newsletters without knowing CSS? =
Yes! Inside the plugin's Visual Styler, anyone can pick from 5 one-click visual themes or let SinxMail copy their website's colors and logo automatically, then tune colors, corners, headers, fonts, and drop pre-built 2-column, Coupon, CTA, Post, or WooCommerce cards with zero code.

= Can CSS developers fully customize the email design? =
Yes! The **Advanced Developer CSS** editor is available right inside the Email Studio, supporting `<style>` and `@media` queries with real-time live preview, a 1-click *Import Site Starter Snippet* helper, **Save as WordPress Template**, and **Clean HTML Export**.

= Which contact form plugins are supported? =
In addition to the native **SinxMail Subscribe Form** Gutenberg block and `[sinxmail_form]` shortcode, SinxMail natively integrates with **Contact Form 7**, **WPForms**, **Elementor Pro Forms**, **Fluent Forms**, **Gravity Forms**, **Ninja Forms**, and **Forminator**. Consent fields (`sinxmail-subscribe`, `newsletter`, or acceptance checkboxes) are respected automatically, and Strict Consent Mode is available in Settings.

= Does Automatic Site CSS Sync require Elementor? =
No! It detects design tokens natively across **Gutenberg Block Themes (`theme.json`), Elementor, Divi, Astra, Kadence, GeneratePress, Blocksy, Bricks, Avada, Customizer CSS**, plus a live homepage CSS variable scanner.

= Can we request custom features or specialized integrations? =
Yes! Contact **info@sinxstudio.com** anytime if your business needs custom CRM, ERP, billing, or bespoke WordPress automation logic.

= Does the plugin load third-party scripts automatically? =
No. All front-end and popup scripts are bundled locally inside the plugin, and the popup only initializes when you explicitly enable the Popup Widget toggle in settings (fetching JSON configuration via WordPress HTTP API).

== Changelog ==

= 1.3.1 =
* Compliance & internationalization update for WordPress.org Plugin Directory Guidelines 5 & 6:
* Unified plugin text domain strictly to `sinxmail` across all PHP files and plugin header.
* Unlocked all local WordPress plugin features for every user (Auto Site CSS Sync, No-Code Style Presets, extra layout blocks, Advanced Developer CSS, Save as WordPress Template, Clean HTML Export, and WooCommerce Product Cards), removing local plan gating and lock banners.
* Updated plugin guide and readme to clearly distinguish the free local WordPress tools from the external SinxMail Cloud API delivery/SaaS service (`https://www.getdispatchy.com`).

= 1.3.0 =
* Added native **Gutenberg Block (`sinxmail/subscribe-form`)** with visual Dark/Light/Minimal/Brand themes and Vertical/Inline layout modes (also supported via `[sinxmail_form theme="light" layout="inline"]`).
* Added **No-Code Visual Email Styler (`Starter+`)**: 5 1-click style presets (*My Site DNA*, *Modern Clean*, *Luxury Dark*, *Magazine*, *Shop Promo*) and instant color, header banner, button radius, typography, and width controls synced with live preview and server-side email rendering.
* Added **Developer Custom CSS Studio (`Pro+`)** supporting custom `<style>` and `@media` rules, 1-click Site Starter CSS Snippet import, **Save as WP Template**, and **Clean HTML Export**.
* Expanded 1-click Studio blocks (`+ 2 Columns`, `+ Callout Box`, `+ Divider`, `+ Social Row`), **1-click Merge Tags** (`{{first_name}}`, `{{email}}`, `{{unsubscribe_url}}`), **"Open in WP Studio Composer ->"** shortcut from Post/Page/Event editors, content type filter + search in the Posts/Events drawer, and a **Custom Development Request** section across Guide, Automations & WP.org documentation.
* Expanded Automatic Site CSS & Brand DNA Sync beyond Elementor & Block Themes to detect **Divi, Astra, Kadence, GeneratePress, Blocksy, Bricks, Avada, Customizer CSS**, plus a 5-minute cached Universal Homepage & Stylesheet CSS Variable Scanner using WordPress HTTP API (`wp_safe_remote_get`, zero direct `file_get_contents()`).
* Added **Universal Forms Sync** alongside `[sinxmail_form]` and Contact Form 7: native capture adapters for **WPForms, Elementor Pro Forms, Fluent Forms, Gravity Forms, Ninja Forms, and Forminator** with smart consent/acceptance checkbox detection and optional Strict Consent Mode.
* Hardened inline event handling in the Help & Guide language bar and updated WordPress.org Plugin Directory documentation (`readme.txt`).

= 1.2.3 =
* Fixed wide-screen preview overflow/horizontal scrollbar inside Live Inbox Preview, added dark contrast backing for white site logos, ordered guide language switchers as EN -> DE -> HU, and added 1-click "Insert Posts / Events", "+ CTA Button", "+ Coupon Box", live Readiness Score (0–100%), and a WordPress Dashboard snapshot widget.

= 1.2.2 =
* Added Premium Automatic Site CSS & Brand DNA Sync: extracts your active WordPress theme, Elementor Global Kit, colors, typography, button radius, and site logo to wrap outgoing newsletters in email-safe website-matched HTML (server-enforced on Starter+ plans).
* Added built-in multilingual Quick-Start Help Strips and dedicated Manual (`SinxMail -> Help & Guide`) in Hungarian, English, and German (`HU / EN / DE`).

= 1.2.1 =
* Upgraded the Newsletter Studio UI with a full-width two-column layout, real-time Desktop & Mobile Live Inbox Preview (`iframe`), native WordPress Media Library image inserter (`Insert WP Image`), visual template & WooCommerce product preview cards, Open/Click progress bars in Reports, and disabled external `s.w.org` twemoji image replacements on SinxMail admin screens.

= 1.2.0 =
* Added in-WordPress Newsletter Composer (`SinxMail -> Send Newsletter`), Campaign Reports (`SinxMail -> Campaigns & Reports`), and Automations Hub (`SinxMail -> Automations & Pro`).
* Implemented server-enforced Freemium (500-subscriber basic editor with mandatory branding) vs. Premium tiers (Starter templates, scheduling, test emails, WooCommerce product cards, recipient open/click logs, and Pro AI Copywriter).

= 1.1.1 =
* Enforced `sinxmail-subscribe` form tag verification via `WPCF7_ContactForm::scan_form_tags()` and added an explicit global consent-field requirement setting, aligning plugin behavior and documentation.

= 1.1.0 =
* Added 1-click OAuth-style **Connect with SinxMail** workflow (`/wp-connect`) with automatic API key and default list provisioning.

= 1.0.0 =
* Initial release: API key onboarding, workspace stats & list selector, `[sinxmail_form]` AJAX shortcode, Contact Form 7 hook, Post-to-Newsletter metabox, WooCommerce product/cart/order sync, and optional `wp_mail()` bridge.
