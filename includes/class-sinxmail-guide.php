<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Built-in Multilingual (HU / EN / DE) Beginner-Proof User Guide & Contextual Help.
 */
class SinxMail_Guide {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_guide_menu' ), 30 );
	}

	public function register_guide_menu() {
		add_submenu_page(
			'sinxmail-settings',
			__( 'Help & Guide (HU/EN/DE)', 'sinxmail' ),
			__( 'Help & Guide', 'sinxmail' ),
			'manage_options',
			'sinxmail-guide',
			array( $this, 'render_guide_page' )
		);
	}

	/**
	 * Detect active guide language from query override or WordPress locale.
	 *
	 * @return string 'hu'|'en'|'de'
	 */
	public static function get_active_lang() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- UI display language selector only.
		$override = isset( $_GET['dlang'] ) ? sanitize_key( wp_unslash( $_GET['dlang'] ) ) : '';
		if ( in_array( $override, array( 'hu', 'en', 'de' ), true ) ) {
			return $override;
		}
		$short = strtolower( substr( (string) get_locale(), 0, 2 ) );
		if ( in_array( $short, array( 'hu', 'de' ), true ) ) {
			return $short;
		}
		return 'en';
	}

	/**
	 * Render a compact, foolproof collapsible quick-start strip for any SinxMail screen.
	 *
	 * @param string $context 'settings'|'campaigns'|'reports'|'automations'
	 */
	public static function render_quick_help_box( $context = 'campaigns' ) {
		$lang = self::get_active_lang();
		$copy = self::get_translations( $lang );
		$tips = isset( $copy['quick'][ $context ] ) ? $copy['quick'][ $context ] : $copy['quick']['campaigns'];
		?>
		<details class="sinxmail-guide-strip wp-exclude-emoji">
			<summary>
				<span class="dashicons dashicons-editor-help"></span>
				<strong><?php echo esc_html( $copy['quickTitle'] ); ?></strong>
				<span class="sinxmail-guide-summary-hint"><?php echo esc_html( $copy['quickHint'] ); ?></span>
				<span class="sinxmail-guide-langs">
					<a href="<?php echo esc_url( add_query_arg( 'dlang', 'en' ) ); ?>" class="<?php echo 'en' === $lang ? 'is-active' : ''; ?>">EN</a>
					<a href="<?php echo esc_url( add_query_arg( 'dlang', 'de' ) ); ?>" class="<?php echo 'de' === $lang ? 'is-active' : ''; ?>">DE</a>
					<a href="<?php echo esc_url( add_query_arg( 'dlang', 'hu' ) ); ?>" class="<?php echo 'hu' === $lang ? 'is-active' : ''; ?>">HU</a>
				</span>
			</summary>
			<div class="sinxmail-guide-strip-body">
				<div class="sinxmail-quick-steps">
					<?php foreach ( $tips as $idx => $step ) : ?>
						<div class="sinxmail-quick-step">
							<span class="sinxmail-qnum"><?php echo absint( $idx + 1 ); ?></span>
							<div>
								<strong><?php echo esc_html( $step['title'] ); ?></strong>
								<p><?php echo esc_html( $step['desc'] ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<div style="margin-top:10px;text-align:right;">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=sinxmail-guide&dlang=' . $lang ) ); ?>" class="button button-small">
						<?php echo esc_html( $copy['openFullGuide'] ); ?> →
					</a>
				</div>
			</div>
		</details>
		<?php
	}

	public function render_guide_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$lang = self::get_active_lang();
		$t    = self::get_translations( $lang );
		?>
		<div class="wrap sinxmail-admin-wrap sinxmail-studio-wide wp-exclude-emoji">
			<div class="sinxmail-studio-hero">
				<div class="sinxmail-studio-hero-top">
					<div>
						<div class="sinxmail-studio-eyebrow">
							<span class="dashicons dashicons-book-alt"></span>
							<span>SINXMAIL ACADEMY · HU / EN / DE</span>
						</div>
						<h2><?php echo esc_html( $t['pageTitle'] ); ?></h2>
						<p><?php echo esc_html( $t['pageSubtitle'] ); ?></p>
					</div>
					<div class="sinxmail-lang-pills">
						<a href="<?php echo esc_url( add_query_arg( 'dlang', 'en' ) ); ?>" class="button <?php echo 'en' === $lang ? 'sinxmail-connect-btn' : 'button-secondary'; ?>">English</a>
						<a href="<?php echo esc_url( add_query_arg( 'dlang', 'de' ) ); ?>" class="button <?php echo 'de' === $lang ? 'sinxmail-connect-btn' : 'button-secondary'; ?>">Deutsch</a>
						<a href="<?php echo esc_url( add_query_arg( 'dlang', 'hu' ) ); ?>" class="button <?php echo 'hu' === $lang ? 'sinxmail-connect-btn' : 'button-secondary'; ?>">Magyar</a>
					</div>
				</div>
			</div>

			<div class="sinxmail-auto-grid">
				<?php foreach ( $t['sections'] as $sec ) : ?>
					<div class="sinxmail-card">
						<h3 style="margin-top:0;display:flex;align-items:center;gap:8px;color:#0f172a;">
							<span class="dashicons <?php echo esc_attr( $sec['icon'] ); ?>" style="color:#0284c7;"></span>
							<?php echo esc_html( $sec['title'] ); ?>
						</h3>
						<ol style="padding-left:18px;margin:10px 0 0;color:#334155;line-height:1.65;">
							<?php foreach ( $sec['items'] as $item ) : ?>
								<li style="margin-bottom:6px;"><?php echo esc_html( $item ); ?></li>
							<?php endforeach; ?>
						</ol>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="sinxmail-card" style="margin-top:16px;background:#f8fafc;">
				<h3 style="margin-top:0;"><?php echo esc_html( $t['tierTitle'] ); ?></h3>
				<p style="color:#475569;margin-bottom:12px;"><?php echo esc_html( $t['tierDesc'] ); ?></p>
				<div style="display:flex;gap:10px;flex-wrap:wrap;">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=sinxmail-campaigns&dlang=' . $lang ) ); ?>" class="button button-primary"><?php echo esc_html( $t['goComposer'] ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=sinxmail-settings&dlang=' . $lang ) ); ?>" class="button button-secondary"><?php echo esc_html( $t['goSettings'] ); ?></a>
				</div>
			</div>

			<div class="sinxmail-card" style="margin-top:14px;border-left:4px solid #0284c7;background:#eff6ff;">
				<h3 style="margin-top:0;display:flex;align-items:center;gap:8px;color:#0f172a;">
					<span class="dashicons dashicons-hammer" style="color:#0284c7;"></span>
					<?php echo esc_html( $t['customTitle'] ); ?>
				</h3>
				<p style="color:#334155;margin-bottom:10px;"><?php echo esc_html( $t['customDesc'] ); ?></p>
				<a href="mailto:info@sinxstudio.com?subject=SinxMail%20Custom%20Feature%20Request" class="button button-primary">
					<?php echo esc_html( $t['customBtn'] ); ?>
				</a>
			</div>
		</div>
		<?php
	}

	private static function get_translations( $lang ) {
		$data = array(
			'hu' => array(
				'quickTitle'    => 'Gyors Útmutató (Hülyebiztos Lépések)',
				'quickHint'     => 'Kattints a részletes magyar/angol/német magyarázatért',
				'openFullGuide' => 'Teljes Kézikönyv Megnyitása',
				'pageTitle'     => 'SinxMail WordPress Kézikönyv & Használati Útmutató',
				'pageSubtitle'  => 'Minden, amit a sikeres hírlevél-küldésről, a weboldal CSS átvételéről és a SinxMail Cloud integrációról tudnod kell.',
				'goComposer'    => 'Ugrás a Hírlevél Stúdióba',
				'goSettings'    => 'Ugrás a Beállításokhoz',
				'tierTitle'     => '100% Teljes WordPress Bővítmény + Külső SinxMail Felhőszolgáltatás',
				'tierDesc'      => 'A WordPress bővítmény minden funkciója — beleértve az Auto Weboldal CSS Szinkront, az 5 vizuális stílus-presetet, az extra blokkokat, az egyedi Custom CSS szerkesztőt, a WP sablon-mentést, a tiszta HTML exportot, a Gutenberg blokkot és a WooCommerce termékkártyákat — teljesen ingyenes és mindenki számára feloldott. A külső SinxMail Cloud API (getdispatchy.com) végzi a tömeges Amazon SES levélküldést, feliratkozó-tárolást, megnyitási analitikát, automatizmusokat és a felhő alapú AI szövegírást a SinxMail fiókod keretein belül.',
				'customTitle'   => 'Egyedi fejlesztésre, CRM vagy egyedi űrlap összekötésre van szükséged?',
				'customDesc'    => 'Ha vállalkozásodnak speciális integráció, egyedi hírlevél-szabály vagy számlázó/webshop automatizmus kell, jelezd bátran – mérnöki csapatunk gyorsan megvalósítja.',
				'customBtn'     => 'Egyedi fejlesztés kérése (info@sinxstudio.com)',
				'quick'         => array(
					'settings'    => array(
						array( 'title' => '1. Összekötés 1 kattintással', 'desc' => 'Kattints felül a kék "Connect with SinxMail" gombra — a kulcs és a lista automatikusan beállítódik.' ),
						array( 'title' => '2. Űrlap & CF7 szinkron', 'desc' => 'Használd a [sinxmail_form] rövidkódot, vagy pipáld be a Contact Form 7 / WooCommerce feliratkozást.' ),
						array( 'title' => '3. Küldj levelet WP-ből', 'desc' => 'Nyisd meg a bal menüben a "Send Newsletter" pontot, és teszteld az élő előnézetet!' ),
					),
					'campaigns'   => array(
						array( 'title' => '1. Válassz sablont, AI-t vagy saját HTML-t', 'desc' => 'Használd a beépített vizuális építőkockákat, webes sablonokat, vagy generáltass szöveget a külső SinxMail AI szolgáltatással.' ),
						array( 'title' => '2. Weboldal CSS átvétele + Képek', 'desc' => 'Kapcsold be az "Auto-CSS" gombot a saját márkád színeihez/logójához, és szúrj be képeket a Médiatárból.' ),
						array( 'title' => '3. Nézd meg mobilon & Küldd el', 'desc' => 'Jobbra valós időben látod a mobilos és asztali nézetet. Ha tetszik, válassz listát és indítsd el!' ),
					),
					'reports'     => array(
						array( 'title' => '1. Kézbesítési arány', 'desc' => 'Itt látod valós időben, hány e-mail ment ki sikeresen az Amazon SES motoron keresztül.' ),
						array( 'title' => '2. Megnyitás & Kattintás %', 'desc' => 'Kövesd kampányonként az olvasói megnyitásokat és átkattintásokat a SinxMail Cloud felhő-statisztikái alapján.' ),
						array( 'title' => '3. Részletes napló', 'desc' => 'A "Recipient Logs" gombra kattintva e-mail címenként látod, ki nyitotta meg és hányszor kattintott.' ),
					),
					'automations' => array(
						array( 'title' => '1. Automatikus bevétel', 'desc' => 'Az elhagyott kosár és az üdvözlő levélsorozat akkor is dolgozik helyetted, amikor alszol.' ),
						array( 'title' => '2. Saját márka (DKIM)', 'desc' => 'Kösd be a saját domainedet, így a vevők a céged nevéről kapják a leveleket, jobb kézbesítéssel.' ),
						array( 'title' => '3. Külső felhő ütemezés', 'desc' => 'A külső SinxMail Cloud szerverek optimális időzítést biztosítanak a fiókod beállításai szerint.' ),
					),
				),
				'sections'      => array(
					array(
						'icon'  => 'dashicons-admin-plugins',
						'title' => '1. Villámgyors Beüzemelés',
						'items' => array(
							'Nyisd meg a SinxMail → Beállítások menüt, és kattints a Connect with SinxMail gombra.',
							'Válaszd ki az alapértelmezett listát, ahová az új feliratkozók kerüljenek.',
							'Tedd ki a [sinxmail_form] rövidkódot az oldaladra, vagy kapcsold be a Contact Form 7 és WooCommerce pipákat.',
						),
					),
					array(
						'icon'  => 'dashicons-art',
						'title' => '2. Weboldal CSS & Arculat Automatikus Átvétele (Ingyenes)',
						'items' => array(
							'A plugin automatikusan kiolvassa a WordPress témád (és az Elementor Global Kit, Divi, Astra, Kadence, Blocksy, Bricks, Avada) színeit, gomb-lekerekítését, betűtípusát és a logódat.',
							'Kapcsold be az "Wrap email with Website CSS / Theme Preset" kapcsolót a Hírlevél Stúdióban.',
							'A rendszer e-mail-kompatibilis inline CSS burkolóba teszi a levelet — így Gmailben és Outlookban is pont úgy néz ki, mint a weboldalad!',
						),
					),
					array(
						'icon'  => 'dashicons-format-image',
						'title' => '3. Képek, Termékkártyák & Élő Előnézet',
						'items' => array(
							'Az "Insert WP Image" gombbal közvetlenül a WordPress Médiatárból tehetsz be képeket a hírlevélbe.',
							'WooCommerce webshopnál a "Woo Product Cards" gombbal képes, áras, gombos termékkártyákat szúrhatsz be 1 kattintással.',
							'Jobb oldalon az Élő Postafiók Előnézetben azonnal válthatsz Asztali (600px) és Mobil (375px) nézet között.',
						),
					),
					array(
						'icon'  => 'dashicons-chart-line',
						'title' => '4. Nem-CSS-tudóknak & CSS Fejlesztőknek egyaránt',
						'items' => array(
							'Kódolás nélkül: válassz az 5 kész stílus-presetből (Weboldalam, Letisztult, Luxus Sötét, Magazin, Webshop) és használd a 2 oszlopos / Kupon / Social blokkokat.',
							'Fejlesztőknek: írj saját CSS és @media szabályokat a Custom CSS mezőbe élő előnézettel, mentsd saját WordPress sablonként, vagy exportálj tiszta HTML-t.',
							'Minden oldalon működik a Gutenberg "SinxMail Subscribe Form" blokk (Dark/Light/Brand/Inline) és 7 népszerű űrlapkezelő bővítmény.',
						),
					),
				),
			),
			'en' => array(
				'quickTitle'    => 'Quick Start Guide (Step-by-Step)',
				'quickHint'     => 'Click for instant EN / HU / DE instructions',
				'openFullGuide' => 'Open Full Manual',
				'pageTitle'     => 'SinxMail WordPress Manual & User Guide',
				'pageSubtitle'  => 'Everything you need to launch newsletters, auto-sync your site CSS branding, and connect with the SinxMail Cloud API.',
				'goComposer'    => 'Go to Email Studio',
				'goSettings'    => 'Go to Settings',
				'tierTitle'     => '100% Unlocked WordPress Plugin + External SinxMail Cloud Service',
				'tierDesc'      => 'All plugin tools — including Auto Site CSS Sync, all 5 No-Code style presets, extra blocks, Developer Custom CSS, saved WordPress templates, clean HTML export, Gutenberg block, universal form sync, and WooCommerce product cards — are completely unlocked inside WordPress. Your external SinxMail Cloud workspace (getdispatchy.com) handles remote Amazon SES email delivery, cloud subscriber hosting, cloud open/click tracking, automations, and AI copywriting per your external SinxMail account.',
				'customTitle'   => 'Need Custom Integrations, CRM Sync, or Bespoke Features?',
				'customDesc'    => 'Missing a specific ERP/billing hook, custom automation rule, or bespoke WordPress form workflow? Reach out and our engineering team can build it for you.',
				'customBtn'     => 'Request Custom Feature (info@sinxstudio.com)',
				'quick'         => array(
					'settings'    => array(
						array( 'title' => '1. 1-Click Connect', 'desc' => 'Click the cyan "Connect with SinxMail" button to link your API key and subscriber lists automatically.' ),
						array( 'title' => '2. Capture Subscribers', 'desc' => 'Embed [sinxmail_form] anywhere or enable Contact Form 7, Popup, and WooCommerce checkout capture.' ),
						array( 'title' => '3. Launch Campaigns', 'desc' => 'Open "Send Newsletter" in the sidebar and watch your live Desktop & Mobile preview update as you type.' ),
					),
					'campaigns'   => array(
						array( 'title' => '1. Pick Template, AI or Own HTML', 'desc' => 'Use local visual blocks, cloud templates, or the external SinxMail Cloud AI Copywriter service.' ),
						array( 'title' => '2. Sync Site CSS & Media', 'desc' => 'Enable "Wrap email with Website CSS / Theme Preset" to mirror your theme colors/logo, and click "Insert WP Image" for photos.' ),
						array( 'title' => '3. Preview & Send', 'desc' => 'Check Desktop vs Mobile on the right, pick target lists, send a test email, and launch.' ),
					),
					'reports'     => array(
						array( 'title' => '1. Delivery Metrics', 'desc' => 'Monitor how many emails left via Amazon SES with instant status badges.' ),
						array( 'title' => '2. Open & Click Metrics', 'desc' => 'View open and click rates synced from your connected SinxMail Cloud campaigns.' ),
						array( 'title' => '3. Recipient Activity', 'desc' => 'Click "Recipient Logs" to inspect individual subscriber opens and clicks.' ),
					),
					'automations' => array(
						array( 'title' => '1. Automated Revenue', 'desc' => 'Turn on abandoned cart recovery and welcome drip series to convert visitors automatically.' ),
						array( 'title' => '2. Custom Domain DKIM', 'desc' => 'Verify your own domain so every email arrives from your brand address.' ),
						array( 'title' => '3. Cloud Send Optimization', 'desc' => 'Configure automated send-time rules directly inside your SinxMail Cloud workspace.' ),
					),
				),
				'sections'      => array(
					array(
						'icon'  => 'dashicons-admin-plugins',
						'title' => '1. 60-Second Setup',
						'items' => array(
							'Open SinxMail → Settings and click "Connect with SinxMail (1-Click)".',
							'Select your Default Subscriber List and save settings.',
							'Place [sinxmail_form] on any page or enable CF7 / WooCommerce auto-sync.',
						),
					),
					array(
						'icon'  => 'dashicons-art',
						'title' => '2. Automatic Site CSS & Brand DNA Sync (Included)',
						'items' => array(
							'SinxMail reads your active WordPress theme, theme.json, Elementor Global Kit colors, Divi, Astra, Kadence, GeneratePress, Blocksy, Bricks, Avada, button radius, and site logo automatically.',
							'Enable "Wrap email with Website CSS / Theme Preset" directly inside the Email Studio.',
							'We convert those tokens into email-safe inline HTML styles so your newsletter matches your website in Gmail and Outlook.',
						),
					),
					array(
						'icon'  => 'dashicons-format-image',
						'title' => '3. Media Images, Woo Cards & Live Simulator',
						'items' => array(
							'Click "Insert WP Image" to insert crisp media library photos straight into your email body.',
							'Click "Woo Product Cards" to drop responsive product cards with image, price, and buy button.',
							'Switch between Desktop (600px) and Mobile (375px) on the Live Inbox Preview before sending.',
						),
					),
					array(
						'icon'  => 'dashicons-chart-line',
						'title' => '4. Built for Both Non-Coders & CSS Developers',
						'items' => array(
							'Non-coders: pick from 5 one-click visual themes (My Site DNA, Modern Clean, Luxury Dark, Magazine, Shop Promo) and drop 2-column, Coupon, Social & Callout blocks with zero CSS.',
							'Developers: write custom <style> & @media rules inside the Advanced Developer CSS panel with instant live preview, save WordPress templates, or export clean HTML.',
							'Use the native Gutenberg "SinxMail Subscribe Form" block, [sinxmail_form theme="light" layout="inline"] shortcodes, and 7 supported form plugins.',
						),
					),
				),
			),
			'de' => array(
				'quickTitle'    => 'Schnellstart-Anleitung (Schritt für Schritt)',
				'quickHint'     => 'Klicken für DE / EN / HU Kurzanleitung',
				'openFullGuide' => 'Vollständiges Handbuch öffnen',
				'pageTitle'     => 'SinxMail WordPress Handbuch & Anleitung',
				'pageSubtitle'  => 'Alles für erfolgreiche Newsletter, automatische Übernahme deines Website-CSS und die SinxMail Cloud-Anbindung.',
				'goComposer'    => 'Zum E-Mail-Studio',
				'goSettings'    => 'Zu den Einstellungen',
				'tierTitle'     => '100% Freies WordPress-Plugin + Externer SinxMail Cloud-Service',
				'tierDesc'      => 'Alle WordPress-Funktionen im Plugin — inklusive Auto-Website-CSS, allen 5 Design-Presets, Extra-Blöcken, Custom-CSS-Editor, eigenen WP-Vorlagen, HTML-Export, Gutenberg-Block und WooCommerce-Produktkarten — sind vollständig freigeschaltet. Der externe Dienst SinxMail Cloud (getdispatchy.com) übernimmt den Remote-Versand über Amazon SES, das Cloud-Listenmanagement, Öffnungsstatistiken, Automationen und den Cloud-KI-Texter.',
				'customTitle'   => 'Individuelle Anpassungen oder CRM-Schnittstellen benötigt?',
				'customDesc'    => 'Du brauchst eine spezielle Warenwirtschafts-, Rechnungs- oder Formular-Logik? Schreib uns jederzeit – unser Team entwickelt maßgeschneiderte Erweiterungen.',
				'customBtn'     => 'Individuelle Entwicklung anfragen (info@sinxstudio.com)',
				'quick'         => array(
					'settings'    => array(
						array( 'title' => '1. 1-Klick-Verbindung', 'desc' => 'Klicke oben auf „Connect with SinxMail“ – API-Schlüssel und Liste werden automatisch verknüpft.' ),
						array( 'title' => '2. Abonnenten sammeln', 'desc' => 'Nutze [sinxmail_form] oder aktiviere Contact Form 7 & WooCommerce Checkout.' ),
						array( 'title' => '3. Direkt in WP senden', 'desc' => 'Öffne „Send Newsletter“ im Menü und prüfe die Live-Vorschau.' ),
					),
					'campaigns'   => array(
						array( 'title' => '1. Vorlage, KI oder eigener Text', 'desc' => 'Nutze lokale Design-Blöcke, Cloud-Vorlagen oder den externen SinxMail Cloud KI-Service.' ),
						array( 'title' => '2. Website-CSS & Bilder einfügen', 'desc' => 'Aktiviere „Website-CSS übernehmen“ für deine Markenfarben/Logo und füge Mediathek-Bilder hinzu.' ),
						array( 'title' => '3. Mobil prüfen & absenden', 'desc' => 'Rechts siehst du Desktop- und Mobil-Vorschau in Echtzeit vor dem Versand.' ),
					),
					'reports'     => array(
						array( 'title' => '1. Versandstatus', 'desc' => 'Sieh sofort, wie viele E-Mails über Amazon SES zugestellt wurden.' ),
						array( 'title' => '2. Öffnungs- & Klickraten', 'desc' => 'Sieh die vom SinxMail Cloud-Dienst übermittelten Öffnungs- und Klickraten.' ),
						array( 'title' => '3. Empfänger-Logs', 'desc' => 'Per „Recipient Logs“ prüfst du jede einzelne Öffnung und jeden Klick.' ),
					),
					'automations' => array(
						array( 'title' => '1. Warenkorb-Wiederherstellung', 'desc' => 'Hole abgebrochene WooCommerce-Bestellungen automatisch per E-Mail zurück.' ),
						array( 'title' => '2. Eigene Domain (DKIM)', 'desc' => 'Versende white-label über deine eigene Unternehmensdomain.' ),
						array( 'title' => '3. KI-Versandzeitpunkt', 'desc' => 'Optimale Zustellung genau dann, wenn jeder Leser aktiv ist.' ),
					),
				),
				'sections'      => array(
					array(
						'icon'  => 'dashicons-admin-plugins',
						'title' => '1. Einrichtung in 1 Minute',
						'items' => array(
							'Öffne SinxMail → Einstellungen und klicke auf „Connect with SinxMail (1-Click)“.',
							'Wähle deine Standard-Abonnentenliste aus und speichere.',
							'Füge [sinxmail_form] ein oder aktiviere CF7 und WooCommerce-Sync.',
						),
					),
					array(
						'icon'  => 'dashicons-art',
						'title' => '2. Automatische Website-CSS-Übernahme (Inklusive)',
						'items' => array(
							'SinxMail liest automatisch Theme-Farben, theme.json, Elementor Global Kit, Schriften, Buttons und Logo aus.',
							'Aktiviere direkt im E-Mail-Studio den Schalter „Wrap email with Website CSS / Theme Preset“.',
							'Wir wandeln dein Design in Gmail- & Outlook-kompatible Inline-HTML-Styles um.',
						),
					),
					array(
						'icon'  => 'dashicons-format-image',
						'title' => '3. Bilder, Woo-Karten & Live-Vorschau',
						'items' => array(
							'Mit „Insert WP Image“ fügst du Bilder direkt aus der WordPress-Mediathek ein.',
							'Mit „Woo Product Cards“ platzierst du Produktkarten inkl. Bild, Preis und Button.',
							'Wechsle rechts jederzeit zwischen Desktop (600px) und Mobil (375px).',
						),
					),
					array(
						'icon'  => 'dashicons-chart-line',
						'title' => '4. Perfekt für Einsteiger & CSS-Profis',
						'items' => array(
							'Ohne CSS: wähle aus 5 Ein-Klick-Design-Presets und füge 2-Spalten-, Gutschein- & Social-Blöcke spielend leicht ein.',
							'Für Entwickler: schreibe eigenes Custom-CSS inklusive @media-Regeln mit Live-Vorschau, speichere eigene WP-Vorlagen oder exportiere sauberes HTML.',
							'Inklusive nativem Gutenberg-Block „SinxMail Subscribe Form“, flexiblen Shortcodes & 7 Formular-Plugins.',
						),
					),
				),
			),
		);

		return isset( $data[ $lang ] ) ? $data[ $lang ] : $data['en'];
	}
}
