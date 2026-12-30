(function () {
	'use strict';

	var cfg = window.sinxmailAdmin || {};
	var ajaxUrl = cfg.ajaxUrl || window.ajaxurl || '';

	function neutralizeBrokenWpEmojis() {
		document.querySelectorAll('.sinxmail-admin-wrap img.emoji').forEach(function (img) {
			var span = document.createElement('span');
			span.textContent = img.getAttribute('alt') || '';
			if (img.parentNode) {
				img.parentNode.replaceChild(span, img);
			}
		});
	}

	function getEditorHtml() {
		if (window.tinymce) {
			var ed = window.tinymce.get('sinxmail_campaign_editor');
			if (ed && !ed.isHidden()) {
				return ed.getContent();
			}
		}
		var ta = document.getElementById('sinxmail_campaign_editor');
		return ta ? ta.value : '';
	}

	function setEditorHtml(html, append) {
		if (window.tinymce) {
			var ed = window.tinymce.get('sinxmail_campaign_editor');
			if (ed && !ed.isHidden()) {
				ed.setContent(append ? ed.getContent() + html : html);
				renderLivePreview();
				return;
			}
		}
		var ta = document.getElementById('sinxmail_campaign_editor');
		if (ta) {
			ta.value = append ? ta.value + html : html;
		}
		renderLivePreview();
	}

	function escapeHtml(str) {
		return String(str || '').replace(/[&<>"']/g, function (c) {
			return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
		});
	}

	function getBrandDna() {
		try {
			var raw = (document.getElementById('sinxmail-site-brand-dna') || {}).value || '';
			return raw ? JSON.parse(raw) : {};
		} catch (e) {
			return {};
		}
	}

	function isDarkHex(hex) {
		var h = String(hex || '').replace('#', '');
		if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		if (h.length !== 6) return false;
		var r = parseInt(h.substr(0, 2), 16);
		var g = parseInt(h.substr(2, 2), 16);
		var b = parseInt(h.substr(4, 2), 16);
		return (0.299 * r + 0.587 * g + 0.114 * b) < 135;
	}

	function getStyleOverrides() {
		var dna = getBrandDna();
		var primaryEl = document.getElementById('sinxmail-style-primary');
		var bgEl = document.getElementById('sinxmail-style-bg');
		var surfEl = document.getElementById('sinxmail-style-surface');
		var hdrEl = document.getElementById('sinxmail-style-header');
		var radEl = document.getElementById('sinxmail-style-radius');
		var fontEl = document.getElementById('sinxmail-style-font');
		var widthEl = document.getElementById('sinxmail-style-width');
		var activePresetBtn = document.querySelector('.sinxmail-preset-btn.is-active');

		var surface = (surfEl && surfEl.value) || dna.surfaceColor || '#ffffff';
		var primary = (primaryEl && primaryEl.value) || dna.primaryColor || '#0284c7';
		return {
			presetId: activePresetBtn ? (activePresetBtn.getAttribute('data-preset') || 'site') : 'site',
			primaryColor: primary,
			accentColor: primary,
			bgColor: (bgEl && bgEl.value) || dna.bgColor || '#f1f5f9',
			surfaceColor: surface,
			textColor: isDarkHex(surface) ? '#e2e8f0' : '#1e293b',
			headerStyle: (hdrEl && hdrEl.value) || 'solid',
			buttonRadius: Number((radEl && radEl.value) || dna.buttonRadius || 10),
			fontFamily: (fontEl && fontEl.value) || dna.fontFamily || 'Arial, Helvetica, sans-serif',
			containerWidth: Number((widthEl && widthEl.value) || 600),
			logoUrl: dna.logoUrl || '',
			siteName: dna.siteName || 'Newsletter',
			siteUrl: dna.siteUrl || '#'
		};
	}

	function buildCompleteExportHtml() {
		var bodyHtml = getEditorHtml();
		var useBrandEl = document.getElementById('sinxmail-use-site-brand');
		var useBrand = Boolean(useBrandEl && useBrandEl.checked);
		var customCss = document.getElementById('sinxmail-custom-css') ? (document.getElementById('sinxmail-custom-css').value || '') : '';
		var safeCss = customCss.replace(/<\/style/gi, '');
		var dna = getStyleOverrides();
		var footer = '<div style="margin-top:24px;padding-top:14px;border-top:1px solid #e2e8f0;text-align:center;font-size:11px;color:#94a3b8;"><a href="{{unsubscribe_url}}" style="color:#64748b;">Unsubscribe / Preferences</a></div>';

		if (bodyHtml.indexOf('<html') !== -1) {
			return bodyHtml;
		}
		if (!useBrand) {
			return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' + safeCss + '</style></head><body style="margin:0;padding:18px;font-family:Arial,sans-serif;color:#111827;background:#ffffff;line-height:1.6;"><div style="max-width:600px;margin:0 auto;">' + bodyHtml + footer + '</div></body></html>';
		}
		var p = escapeHtml(dna.primaryColor);
		var bg = escapeHtml(dna.bgColor);
		var surf = escapeHtml(dna.surfaceColor);
		var txt = escapeHtml(dna.textColor);
		var rad = Number(dna.buttonRadius || 10);
		var w = Number(dna.containerWidth || 600);
		var font = escapeHtml(String(dna.fontFamily).replace(/["<>]/g, ''));
		var logoTxtCol = dna.headerStyle === 'clean' ? p : '#ffffff';
		var brandHeader = dna.logoUrl
			? '<img src="' + escapeHtml(dna.logoUrl) + '" alt="" style="max-height:42px;max-width:200px;height:auto;" />'
			: '<span style="font-size:18px;font-weight:800;color:' + logoTxtCol + ';">' + escapeHtml(dna.siteName) + '</span>';

		var headerBlock = '';
		if (dna.headerStyle === 'solid') {
			headerBlock = '<div style="background:' + p + ';padding:16px 20px;text-align:center;">' + brandHeader + '</div>';
		} else if (dna.headerStyle === 'clean') {
			headerBlock = '<div style="background:' + surf + ';padding:16px 20px;text-align:center;border-bottom:3px solid ' + p + ';">' + brandHeader + '</div>';
		}

		return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{margin:0;padding:14px;background:' + bg + ';font-family:' + font + ';color:' + txt + ';line-height:1.6;}.sinxmail-site-themed a,.dispatchy-site-themed a{color:' + p + ';}.sinxmail-site-themed h1,.sinxmail-site-themed h2,.sinxmail-site-themed h3,.dispatchy-site-themed h1,.dispatchy-site-themed h2,.dispatchy-site-themed h3{color:' + p + ';}' + safeCss + '</style></head><body>'
			+ '<div class="sinxmail-site-themed dispatchy-site-themed" style="max-width:' + w + 'px;margin:0 auto;background:' + surf + ';border-radius:' + Math.min(rad, 24) + 'px;overflow:hidden;border:1px solid rgba(15,23,42,0.12);box-shadow:0 6px 20px rgba(15,23,42,0.08);">'
			+ headerBlock
			+ '<div style="padding:20px;">' + bodyHtml + footer + '</div></div></body></html>';
	}

	function renderLivePreview() {
		var iframe = document.getElementById('sinxmail-live-preview-iframe');
		if (!iframe) return;

		var subj = (document.getElementById('sinxmail-cmp-subject') || {}).value || '';
		var pre = (document.getElementById('sinxmail-cmp-preheader') || {}).value || '';
		var prevSubEl = document.getElementById('sinxmail-prev-subject');
		var prevPreEl = document.getElementById('sinxmail-prev-preheader');
		if (prevSubEl) prevSubEl.textContent = subj || 'Your email subject appears here...';
		if (prevPreEl) prevPreEl.textContent = pre || 'Inbox preview text snippet...';

		var bodyHtml = getEditorHtml();
		var previewResetCss = 'html,body{max-width:100%!important;overflow-x:hidden!important;box-sizing:border-box;}table{max-width:100%!important;width:100%!important;height:auto!important;}td,div{max-width:100%!important;box-sizing:border-box;}img{max-width:100%!important;height:auto!important;border-radius:8px;}';
		var rawDoc = buildCompleteExportHtml();
		var docHtml = rawDoc.replace('</head>', '<style>' + previewResetCss + '</style></head>');
		iframe.srcdoc = docHtml;

		// Live Send Readiness Score (0 - 100%)
		var scoreEl = document.getElementById('sinxmail-readiness-score');
		var hintsEl = document.getElementById('sinxmail-readiness-hints');
		if (scoreEl && hintsEl) {
			var score = 0;
			var missing = [];
			if (subj.trim().length >= 5) score += 25; else missing.push('Subject');
			if (pre.trim().length >= 8) score += 15; else missing.push('Preheader');
			if (bodyHtml.replace(/<[^>]*>/g, '').trim().length >= 30) score += 25; else missing.push('Text');
			if (bodyHtml.indexOf('<img') !== -1) score += 15; else missing.push('Image');
			if (bodyHtml.indexOf('<a ') !== -1) score += 20; else missing.push('CTA link');
			scoreEl.textContent = score + '%';
			scoreEl.style.background = score >= 80 ? '#10b981' : (score >= 50 ? '#00e5ff' : '#f59e0b');
			hintsEl.textContent = missing.length ? ('Add: ' + missing.join(', ')) : 'Ready to launch!';
		}
	}

	function postAjax(params) {
		return fetch(ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: params
		}).then(function (r) { return r.json(); });
	}

	function toggleDrawer(targetId) {
		['sinxmail-templates-drawer', 'sinxmail-posts-drawer', 'sinxmail-ai-drawer', 'sinxmail-woo-drawer'].forEach(function (id) {
			var el = document.getElementById(id);
			if (!el) return;
			el.style.display = (id === targetId && el.style.display === 'none') ? 'block' : 'none';
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.sinxmail-guide-langs a').forEach(function (a) {
			a.addEventListener('click', function (e) { e.stopPropagation(); });
		});
		neutralizeBrokenWpEmojis();
		setTimeout(neutralizeBrokenWpEmojis, 500);

		// Bind live preview updates (including No-Code Styler & Pro Custom CSS)
		['sinxmail-cmp-subject', 'sinxmail-cmp-preheader', 'sinxmail_campaign_editor', 'sinxmail-use-site-brand',
			'sinxmail-style-primary', 'sinxmail-style-bg', 'sinxmail-style-surface',
			'sinxmail-style-header', 'sinxmail-style-radius', 'sinxmail-style-font',
			'sinxmail-style-width', 'sinxmail-custom-css'].forEach(function (id) {
			var el = document.getElementById(id);
			if (el) {
				el.addEventListener('input', renderLivePreview);
				el.addEventListener('change', renderLivePreview);
			}
		});

		// No-Code Style Presets
		var baseDna = getBrandDna();
		var stylePresets = {
			site: {
				primary: baseDna.primaryColor || '#0284c7',
				bg: baseDna.bgColor || '#f1f5f9',
				surface: baseDna.surfaceColor || '#ffffff',
				header: 'solid',
				radius: String(baseDna.buttonRadius || 10),
				font: "Arial, Helvetica, sans-serif",
				width: '600'
			},
			clean: { primary: '#0284c7', bg: '#f8fafc', surface: '#ffffff', header: 'clean', radius: '10', font: "Arial, Helvetica, sans-serif", width: '600' },
			dark: { primary: '#00e5ff', bg: '#090d16', surface: '#111827', header: 'clean', radius: '10', font: "Arial, Helvetica, sans-serif", width: '600' },
			magazine: { primary: '#1e293b', bg: '#f5f5f4', surface: '#ffffff', header: 'clean', radius: '4', font: "Georgia, 'Times New Roman', serif", width: '660' },
			promo: { primary: '#dc2626', bg: '#fef2f2', surface: '#ffffff', header: 'solid', radius: '24', font: "Verdana, Geneva, sans-serif", width: '600' }
		};
		document.querySelectorAll('.sinxmail-preset-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var key = btn.getAttribute('data-preset') || 'site';
				var preset = stylePresets[key];
				if (!preset) return;
				document.querySelectorAll('.sinxmail-preset-btn').forEach(function (b) { b.classList.remove('is-active'); });
				btn.classList.add('is-active');
				var map = {
					'sinxmail-style-primary': preset.primary,
					'sinxmail-style-bg': preset.bg,
					'sinxmail-style-surface': preset.surface,
					'sinxmail-style-header': preset.header,
					'sinxmail-style-radius': preset.radius,
					'sinxmail-style-font': preset.font,
					'sinxmail-style-width': preset.width
				};
				Object.keys(map).forEach(function (k) {
					var el = document.getElementById(k);
					if (el) el.value = map[k];
				});
				renderLivePreview();
			});
		});

		// Import Site Variables Starter Snippet into Pro Custom CSS
		var importCssBtn = document.getElementById('sinxmail-import-site-css-btn');
		var customCssEl = document.getElementById('sinxmail-custom-css');
		if (importCssBtn && customCssEl) {
			importCssBtn.addEventListener('click', function () {
				var ov = getStyleOverrides();
				var snippet = '/* Active Site Design Tokens */\n'
					+ '.sinxmail-site-themed h1, .sinxmail-site-themed h2 { color: ' + ov.primaryColor + '; letter-spacing: -0.02em; }\n'
					+ '.sinxmail-site-themed a.button-cta { border-radius: ' + ov.buttonRadius + 'px; background: ' + ov.primaryColor + '; }\n'
					+ '@media (max-width: 600px) {\n  .sinxmail-site-themed td { padding: 18px !important; }\n}\n';
				customCssEl.value = (customCssEl.value ? customCssEl.value + '\n\n' : '') + snippet;
				renderLivePreview();
			});
		}
		if (window.tinymce) {
			window.tinymce.on('AddEditor', function (e) {
				if (e.editor && e.editor.id === 'sinxmail_campaign_editor') {
					e.editor.on('input change keyup SetContent', renderLivePreview);
					renderLivePreview();
				}
			});
			var existingEd = window.tinymce.get('sinxmail_campaign_editor');
			if (existingEd) {
				existingEd.on('input change keyup SetContent', renderLivePreview);
			}
		}
		renderLivePreview();
		setTimeout(renderLivePreview, 700);

		// Preview Desktop / Mobile switcher
		document.querySelectorAll('[data-preview-mode]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var mode = btn.getAttribute('data-preview-mode') || 'desktop';
				var wrap = document.getElementById('sinxmail-preview-frame-wrap');
				document.querySelectorAll('[data-preview-mode]').forEach(function (b) { b.classList.remove('is-active'); });
				btn.classList.add('is-active');
				if (wrap) {
					wrap.classList.remove('mode-desktop', 'mode-mobile');
					wrap.classList.add('mode-' + mode);
				}
			});
		});

		document.querySelectorAll('.sinxmail-close-drawers').forEach(function (btn) {
			btn.addEventListener('click', function () { toggleDrawer(''); });
		});

		// WordPress Media Library Image Inserter
		var mediaBtn = document.getElementById('sinxmail-insert-media-btn');
		if (mediaBtn) {
			mediaBtn.addEventListener('click', function () {
				if (!window.wp || !window.wp.media) {
					return;
				}
				var frame = window.wp.media({
					title: 'Select Image for Newsletter',
					button: { text: 'Insert Image into Email' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (!attachment || !attachment.url) return;
					var alt = escapeHtml(attachment.alt || attachment.title || '');
					var imgHtml = '<p style="margin:14px 0;"><img src="' + escapeHtml(attachment.url) + '" alt="' + alt + '" style="max-width:100%;height:auto;border-radius:10px;display:block;" /></p>';
					setEditorHtml(imgHtml, true);
				});
				frame.open();
			});
		}

		// 1-Click CTA Button & Coupon Box
		var ctaBtn = document.getElementById('sinxmail-insert-cta-btn');
		if (ctaBtn) {
			ctaBtn.addEventListener('click', function () {
				var dna = null;
				try { dna = JSON.parse((document.getElementById('sinxmail-site-brand-dna') || {}).value || '{}'); } catch (e) {}
				var bg = escapeHtml((dna && dna.primaryColor) || '#0284c7');
				var rad = Number((dna && dna.buttonRadius) || 8);
				var url = escapeHtml((dna && dna.siteUrl) || '#');
				var html = '<p style="text-align:center;margin:20px 0;"><a href="' + url + '" style="display:inline-block;background:' + bg + ';color:#ffffff;padding:13px 28px;border-radius:' + rad + 'px;text-decoration:none;font-weight:700;">Megnézem a részleteket &rarr;</a></p>';
				setEditorHtml(html, true);
			});
		}

		var couponBtn = document.getElementById('sinxmail-insert-coupon-btn');
		if (couponBtn) {
			couponBtn.addEventListener('click', function () {
				var col = escapeHtml(getStyleOverrides().primaryColor || '#0284c7');
				var html = '<div style="background:#f8fafc;border:2px dashed ' + col + ';border-radius:10px;padding:16px;text-align:center;margin:18px 0;"><div style="font-size:11px;text-transform:uppercase;color:#64748b;">Különleges Kuponkód</div><div style="font-size:22px;font-weight:800;color:#0f172a;letter-spacing:2px;margin-top:4px;">VIP15</div></div>';
				setEditorHtml(html, true);
			});
		}

		// Additional 1-Click No-Code Building Blocks
		var colsBtn = document.getElementById('sinxmail-insert-columns-btn');
		if (colsBtn) {
			colsBtn.addEventListener('click', function () {
				var ov = getStyleOverrides();
				var colHtml = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:16px 0;"><tr>'
					+ '<td width="48%" valign="top" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;">'
					+ '<strong style="color:' + escapeHtml(ov.primaryColor) + ';font-size:15px;">1. Kiemelt Előny</strong><p style="margin:6px 0 0;font-size:13px;color:#475569;">Írd ide az első oszlop rövid, ütős üzenetét.</p></td>'
					+ '<td width="4%">&nbsp;</td>'
					+ '<td width="48%" valign="top" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;">'
					+ '<strong style="color:' + escapeHtml(ov.primaryColor) + ';font-size:15px;">2. Kiemelt Előny</strong><p style="margin:6px 0 0;font-size:13px;color:#475569;">Írd ide a második oszlop szövegét vagy ajánlatát.</p></td>'
					+ '</tr></table>';
				setEditorHtml(colHtml, true);
			});
		}

		var calloutBtn = document.getElementById('sinxmail-insert-callout-btn');
		if (calloutBtn) {
			calloutBtn.addEventListener('click', function () {
				var col = escapeHtml(getStyleOverrides().primaryColor || '#0284c7');
				var html = '<div style="background:#eff6ff;border-left:4px solid ' + col + ';padding:14px 16px;border-radius:6px;margin:16px 0;color:#1e293b;"><strong>Fontos tipp / Megjegyzés:</strong> Írd ide a kiemelt gondolatot vagy idézetet az olvasóidnak.</div>';
				setEditorHtml(html, true);
			});
		}

		var divBtn = document.getElementById('sinxmail-insert-divider-btn');
		if (divBtn) {
			divBtn.addEventListener('click', function () {
				setEditorHtml('<hr style="border:0;border-top:1px solid #e2e8f0;margin:22px 0;" />', true);
			});
		}

		var socialBtn = document.getElementById('sinxmail-insert-social-btn');
		if (socialBtn) {
			socialBtn.addEventListener('click', function () {
				var ov = getStyleOverrides();
				var url = escapeHtml(ov.siteUrl || '#');
				var html = '<p style="text-align:center;margin:20px 0 8px;font-size:13px;color:#64748b;">'
					+ '<a href="' + url + '" style="margin:0 8px;text-decoration:none;font-weight:700;">Weboldal</a> &middot; '
					+ '<a href="https://facebook.com" style="margin:0 8px;text-decoration:none;font-weight:700;">Facebook</a> &middot; '
					+ '<a href="https://instagram.com" style="margin:0 8px;text-decoration:none;font-weight:700;">Instagram</a></p>';
				setEditorHtml(html, true);
			});
		}

		// Merge Tags Quick Insert
		document.querySelectorAll('.sinxmail-merge-btn').forEach(function (mb) {
			mb.addEventListener('click', function () {
				var tag = mb.getAttribute('data-tag') || '';
				if (!tag) return;
				if (window.tinymce) {
					var ed = window.tinymce.get('sinxmail_campaign_editor');
					if (ed && !ed.isHidden()) {
						ed.execCommand('mceInsertContent', false, tag);
						renderLivePreview();
						return;
					}
				}
				setEditorHtml(' ' + tag, true);
			});
		});

		// Export Clean HTML & Save as WP Template
		var exportBtn = document.getElementById('sinxmail-export-html-btn');
		if (exportBtn) {
			exportBtn.addEventListener('click', function () {
				var htmlOut = buildCompleteExportHtml();
				var blob = new Blob([htmlOut], { type: 'text/html;charset=utf-8' });
				var a = document.createElement('a');
				a.href = URL.createObjectURL(blob);
				a.download = 'sinxmail-newsletter.html';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
			});
		}

		var saveTplBtn = document.getElementById('sinxmail-save-wp-tpl-btn');
		if (saveTplBtn && ajaxUrl) {
			saveTplBtn.addEventListener('click', function () {
				var fb = document.getElementById('sinxmail-campaign-feedback');
				var tplName = ((document.getElementById('sinxmail-cmp-title') || {}).value || '').trim()
					|| ((document.getElementById('sinxmail-cmp-subject') || {}).value || '').trim()
					|| ('WP Template ' + new Date().toLocaleDateString());
				saveTplBtn.disabled = true;
				postAjax(new URLSearchParams({
					action: 'sinxmail_save_wp_template',
					nonce: cfg.campaignsNonce || '',
					name: tplName,
					html: getEditorHtml(),
					customCss: (document.getElementById('sinxmail-custom-css') || {}).value || ''
				})).then(function (d) {
					saveTplBtn.disabled = false;
					if (fb) {
						fb.style.color = (d && d.success) ? '#059669' : '#dc2626';
						fb.textContent = (d && d.data && d.data.message) || 'Saved!';
					}
				}).catch(function () {
					saveTplBtn.disabled = false;
				});
			});
		}

		// Saved WordPress Templates Load & Delete
		document.querySelectorAll('.sinxmail-load-saved-tpl').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setEditorHtml(btn.getAttribute('data-html') || '', false);
				var cssBox = document.getElementById('sinxmail-custom-css');
				if (cssBox) cssBox.value = btn.getAttribute('data-css') || '';
				renderLivePreview();
				toggleDrawer('');
			});
		});
		document.querySelectorAll('.sinxmail-del-saved-tpl').forEach(function (btn) {
			btn.addEventListener('click', function () {
				if (!ajaxUrl) return;
				postAjax(new URLSearchParams({
					action: 'sinxmail_delete_wp_template',
					nonce: cfg.campaignsNonce || '',
					id: btn.getAttribute('data-id') || ''
				})).then(function (d) {
					if (d && d.success && btn.closest('.sinxmail-tpl-card')) {
						btn.closest('.sinxmail-tpl-card').remove();
					}
				});
			});
		});

		// 1-Click Insert WP Posts / Pages / Events (with type filter & search)
		function loadWpPostsCards() {
			var listEl = document.getElementById('sinxmail-wp-posts-list');
			if (!listEl || !ajaxUrl) return;
			var typeVal = (document.getElementById('sinxmail-posts-type-filter') || {}).value || 'all';
			var searchVal = (document.getElementById('sinxmail-posts-search') || {}).value || '';
			listEl.textContent = 'Loading...';

			postAjax(new URLSearchParams({
				action: 'sinxmail_wp_posts_cards',
				nonce: cfg.campaignsNonce || '',
				postType: typeVal,
				search: searchVal
			})).then(function (d) {
				if (!d || !d.success || !d.data || !Array.isArray(d.data.posts)) {
					listEl.textContent = (d && d.data && d.data.message) || 'Error loading posts.';
					return;
				}
				if (!d.data.posts.length) {
					listEl.textContent = 'No matching published posts, pages or events found.';
					return;
				}
				listEl.setAttribute('data-loaded', '1');
				listEl.innerHTML = d.data.posts.map(function (p, idx) {
					return '<div class="sinxmail-tpl-card">'
						+ (p.imageUrl ? '<img src="' + escapeHtml(p.imageUrl) + '" alt="" style="width:100%;height:105px;object-fit:cover;" />' : '')
						+ '<div class="sinxmail-tpl-card-body"><small style="color:#0284c7;font-weight:700;">' + escapeHtml(p.type) + '</small><br><strong>' + escapeHtml(p.title) + '</strong>'
						+ '<p style="margin:4px 0 8px;color:#475569;font-size:11px;">' + escapeHtml(p.excerpt) + '</p>'
						+ '<button type="button" class="button button-primary button-small sinxmail-insert-wp-post" data-idx="' + idx + '" style="width:100%;">+ Insert Card</button></div></div>';
				}).join('');

				listEl.querySelectorAll('.sinxmail-insert-wp-post').forEach(function (b) {
					b.addEventListener('click', function () {
						var p = d.data.posts[Number(b.getAttribute('data-idx'))];
						if (!p) return;
						var col = escapeHtml(getStyleOverrides().primaryColor || '#0284c7');
						var card = '<table width="100%" style="border:1px solid #e2e8f0;border-radius:10px;margin:14px 0;background:#ffffff;overflow:hidden;"><tr>'
							+ (p.imageUrl ? '<td width="130" style="padding:10px;vertical-align:top;"><img src="' + escapeHtml(p.imageUrl) + '" alt="" style="width:116px;border-radius:8px;display:block;" /></td>' : '')
							+ '<td style="padding:12px;"><strong style="font-size:16px;color:#0f172a;">' + escapeHtml(p.title) + '</strong><p style="margin:6px 0 10px;font-size:13px;color:#475569;">' + escapeHtml(p.excerpt) + '</p>'
							+ '<a href="' + escapeHtml(p.url) + '" style="display:inline-block;background:' + col + ';color:#ffffff;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:700;">Tovább olvasom &rarr;</a></td>'
							+ '</tr></table>';
						setEditorHtml(card, true);
					});
				});
			});
		}

		var postsBtn = document.getElementById('sinxmail-insert-posts-btn');
		if (postsBtn && ajaxUrl) {
			postsBtn.addEventListener('click', function () {
				toggleDrawer('sinxmail-posts-drawer');
				var listEl = document.getElementById('sinxmail-wp-posts-list');
				if (listEl && listEl.getAttribute('data-loaded') !== '1') {
					loadWpPostsCards();
				}
			});
		}
		var filterPostsBtn = document.getElementById('sinxmail-posts-filter-btn');
		if (filterPostsBtn) filterPostsBtn.addEventListener('click', loadWpPostsCards);
		var filterTypeSel = document.getElementById('sinxmail-posts-type-filter');
		if (filterTypeSel) filterTypeSel.addEventListener('change', loadWpPostsCards);

		var wooBtn = document.getElementById('sinxmail-woo-sync-btn');
		var wooStatus = document.getElementById('sinxmail-woo-sync-status');

		if (wooBtn && wooStatus && ajaxUrl) {
			wooBtn.addEventListener('click', function () {
				wooBtn.disabled = true;
				wooStatus.textContent = cfg.syncingText || 'Syncing...';

				postAjax(new URLSearchParams({
					action: 'sinxmail_woo_sync_products',
					nonce: cfg.wooSyncNonce || ''
				}))
					.then(function (d) {
						wooStatus.textContent = d && d.success && d.data && d.data.message
							? d.data.message
							: ((d && d.data) || cfg.syncFailedText || 'Sync failed');
						wooBtn.disabled = false;
					})
					.catch(function () {
						wooStatus.textContent = cfg.networkErrorText || 'Network error';
						wooBtn.disabled = false;
					});
			});
		}

		document.querySelectorAll('.sinxmail-post-action').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var out = document.getElementById('sinxmail-post-result');
				if (!out || !ajaxUrl) {
					return;
				}
				btn.disabled = true;
				out.textContent = cfg.creatingDraftText || 'Creating draft...';

				postAjax(new URLSearchParams({
					action: 'sinxmail_post_to_newsletter',
					post_id: btn.getAttribute('data-post') || '',
					nonce: btn.getAttribute('data-nonce') || ''
				}))
					.then(function (d) {
						if (d && d.success && d.data && d.data.editUrl) {
							out.textContent = '';
							var link = document.createElement('a');
							link.href = d.data.editUrl;
							link.target = '_blank';
							link.rel = 'noopener noreferrer';
							link.textContent = cfg.openDraftText || 'Open Draft in SinxMail →';
							out.appendChild(link);
						} else {
							out.textContent = (d && d.data) || cfg.draftErrorText || 'Error creating draft';
						}
						btn.disabled = false;
					})
					.catch(function () {
						out.textContent = cfg.networkErrorText || 'Network error';
						btn.disabled = false;
					});
			});
		});

		// Visual Pro Templates Loader
		var tplBtn = document.getElementById('sinxmail-open-templates-btn');
		if (tplBtn && ajaxUrl) {
			tplBtn.addEventListener('click', function () {
				toggleDrawer('sinxmail-templates-drawer');
				var listEl = document.getElementById('sinxmail-templates-list');
				if (!listEl || listEl.getAttribute('data-loaded') === '1') return;

				postAjax(new URLSearchParams({
					action: 'sinxmail_get_templates',
					nonce: cfg.campaignsNonce || ''
				})).then(function (d) {
					if (!d || !d.success || !d.data || !Array.isArray(d.data.templates)) {
						listEl.textContent = (d && d.data && d.data.message) || 'Error loading templates.';
						return;
					}
					listEl.setAttribute('data-loaded', '1');
					listEl.innerHTML = d.data.templates.map(function (t, idx) {
						return '<div class="sinxmail-tpl-card">'
							+ '<div class="sinxmail-tpl-thumb"><small>' + escapeHtml(t.category) + '</small><strong>' + escapeHtml(t.name) + '</strong></div>'
							+ '<div class="sinxmail-tpl-card-body"><p style="margin:0 0 8px;color:#475569;">' + escapeHtml(t.description) + '</p>'
							+ (t.htmlContent
								? '<button type="button" class="button button-primary button-small sinxmail-apply-tpl" data-idx="' + idx + '" style="width:100%;">Load Template into Studio</button>'
								: '')
							+ '</div></div>';
					}).join('');

					listEl.querySelectorAll('.sinxmail-apply-tpl').forEach(function (b) {
						b.addEventListener('click', function () {
							var tpl = d.data.templates[Number(b.getAttribute('data-idx'))];
							if (!tpl || !tpl.htmlContent) return;
							setEditorHtml(tpl.htmlContent, false);
							var subjEl = document.getElementById('sinxmail-cmp-subject');
							if (subjEl && !subjEl.value && tpl.subjectSuggestion) {
								subjEl.value = tpl.subjectSuggestion;
							}
							var tplHidden = document.getElementById('sinxmail-selected-template-id');
							if (tplHidden) tplHidden.value = tpl.id || '';
							renderLivePreview();
							toggleDrawer('');
						});
					});
				});
			});
		}

		// Pro AI Copywriter
		var aiToggle = document.getElementById('sinxmail-open-ai-btn');
		if (aiToggle) {
			aiToggle.addEventListener('click', function () { toggleDrawer('sinxmail-ai-drawer'); });
		}
		var aiRun = document.getElementById('sinxmail-ai-generate-run');
		if (aiRun && ajaxUrl) {
			aiRun.addEventListener('click', function () {
				var topic = (document.getElementById('sinxmail-ai-topic') || {}).value || '';
				var tone = (document.getElementById('sinxmail-ai-tone') || {}).value || 'professional';
				var st = document.getElementById('sinxmail-ai-status');
				var subOut = document.getElementById('sinxmail-ai-subjects');
				if (!topic.trim()) return;
				aiRun.disabled = true;
				if (st) st.textContent = cfg.generatingAiText || 'Generating...';

				postAjax(new URLSearchParams({
					action: 'sinxmail_ai_copywriter',
					nonce: cfg.campaignsNonce || '',
					topic: topic,
					tone: tone
				})).then(function (d) {
					aiRun.disabled = false;
					if (!d || !d.success || !d.data) {
						if (st) st.textContent = (d && d.data && d.data.message) || 'AI error';
						return;
					}
					if (st) st.textContent = 'Ready';
					if (d.data.htmlBody) setEditorHtml(d.data.htmlBody, false);
					var preEl = document.getElementById('sinxmail-cmp-preheader');
					if (preEl && d.data.preheader) preEl.value = d.data.preheader;
					if (subOut && Array.isArray(d.data.subjects) && d.data.subjects.length) {
						subOut.innerHTML = '<strong>Suggested Subjects (click to apply):</strong> ' + d.data.subjects.map(function (s) {
							return '<button type="button" class="button button-small sinxmail-use-subj" style="margin:3px;">' + escapeHtml(s) + '</button>';
						}).join('');
						subOut.querySelectorAll('.sinxmail-use-subj').forEach(function (sb) {
							sb.addEventListener('click', function () {
								var sEl = document.getElementById('sinxmail-cmp-subject');
								if (sEl) {
									sEl.value = sb.textContent || '';
									renderLivePreview();
								}
							});
						});
					}
					renderLivePreview();
				}).catch(function () {
					aiRun.disabled = false;
					if (st) st.textContent = cfg.networkErrorText || 'Network error';
				});
			});
		}

		// WooCommerce Product Cards Picker (with thumbnails)
		var wooPickBtn = document.getElementById('sinxmail-insert-woo-btn');
		if (wooPickBtn && ajaxUrl) {
			wooPickBtn.addEventListener('click', function () {
				toggleDrawer('sinxmail-woo-drawer');
				var listEl = document.getElementById('sinxmail-woo-products-list');
				if (!listEl || listEl.getAttribute('data-loaded') === '1') return;

				postAjax(new URLSearchParams({
					action: 'sinxmail_woo_product_cards',
					nonce: cfg.campaignsNonce || ''
				})).then(function (d) {
					if (!d || !d.success || !d.data || !Array.isArray(d.data.products)) {
						listEl.textContent = (d && d.data && d.data.message) || 'Error loading products.';
						return;
					}
					listEl.setAttribute('data-loaded', '1');
					listEl.innerHTML = d.data.products.map(function (p, idx) {
						return '<div class="sinxmail-tpl-card">'
							+ (p.imageUrl ? '<img src="' + escapeHtml(p.imageUrl) + '" alt="" style="width:100%;height:110px;object-fit:cover;" />' : '')
							+ '<div class="sinxmail-tpl-card-body"><strong>' + escapeHtml(p.name) + '</strong>'
							+ '<div style="color:#0284c7;font-weight:700;margin:4px 0 8px;">' + escapeHtml(p.price) + '</div>'
							+ '<button type="button" class="button button-primary button-small sinxmail-insert-product" data-idx="' + idx + '" style="width:100%;">+ Insert Card</button></div></div>';
					}).join('');

					listEl.querySelectorAll('.sinxmail-insert-product').forEach(function (b) {
						b.addEventListener('click', function () {
							var p = d.data.products[Number(b.getAttribute('data-idx'))];
							if (!p) return;
							var cardHtml = '<table width="100%" style="border:1px solid #e2e8f0;border-radius:10px;margin:14px 0;background:#ffffff;"><tr>'
								+ (p.imageUrl ? '<td width="120" style="padding:10px;"><img src="' + escapeHtml(p.imageUrl) + '" alt="" style="width:104px;border-radius:8px;display:block;" /></td>' : '')
								+ '<td style="padding:12px;"><strong style="font-size:16px;">' + escapeHtml(p.name) + '</strong><div style="color:#0284c7;font-weight:700;margin:4px 0 8px;">' + escapeHtml(p.price) + '</div>'
								+ '<a href="' + escapeHtml(p.url) + '" style="display:inline-block;background:#0f172a;color:#00e5ff;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:700;">Megnézem &rarr;</a></td>'
								+ '</tr></table>';
							setEditorHtml(cardHtml, true);
						});
					});
				});
			});
		}

		function submitCampaign(isTest) {
			var fb = document.getElementById('sinxmail-campaign-feedback');
			var subject = (document.getElementById('sinxmail-cmp-subject') || {}).value || '';
			var title = (document.getElementById('sinxmail-cmp-title') || {}).value || '';
			var preheader = (document.getElementById('sinxmail-cmp-preheader') || {}).value || '';
			var scheduleEl = document.getElementById('sinxmail-cmp-schedule');
			var sched = scheduleEl ? scheduleEl.value : '';
			var tplId = (document.getElementById('sinxmail-selected-template-id') || {}).value || '';
			var testTo = (document.getElementById('sinxmail-test-email') || {}).value || '';
			var listsEl = document.getElementById('sinxmail-cmp-lists');
			var html = getEditorHtml();

			var params = new URLSearchParams({
				action: 'sinxmail_send_campaign',
				nonce: cfg.campaignsNonce || '',
				title: title,
				subject: subject,
				preheader: preheader,
				htmlContent: html,
				scheduledAt: sched,
				templateId: tplId
			});
			if (isTest) {
				params.append('isTestEmail', '1');
				params.append('testTo', testTo);
			}
			var useBrandChk = document.getElementById('sinxmail-use-site-brand');
			if (useBrandChk && useBrandChk.checked) {
				params.append('useSiteBrand', '1');
				var ov = getStyleOverrides();
				params.append('brandOverrides[primaryColor]', ov.primaryColor);
				params.append('brandOverrides[accentColor]', ov.accentColor);
				params.append('brandOverrides[bgColor]', ov.bgColor);
				params.append('brandOverrides[surfaceColor]', ov.surfaceColor);
				params.append('brandOverrides[textColor]', ov.textColor);
				params.append('brandOverrides[buttonRadius]', String(ov.buttonRadius));
				params.append('brandOverrides[containerWidth]', String(ov.containerWidth));
				params.append('brandOverrides[headerStyle]', ov.headerStyle);
				params.append('brandOverrides[fontFamily]', ov.fontFamily);
				params.append('brandOverrides[presetId]', ov.presetId);
			}
			var customCssField = document.getElementById('sinxmail-custom-css');
			if (customCssField && customCssField.value.trim()) {
				params.append('customCss', customCssField.value);
			}
			if (listsEl) {
				Array.prototype.forEach.call(listsEl.selectedOptions || [listsEl.options[listsEl.selectedIndex]], function (opt) {
					if (opt && Number(opt.value) > 0) params.append('listIds[]', opt.value);
				});
			}

			if (fb) {
				fb.style.color = '#0284c7';
				fb.textContent = cfg.sendingText || 'Sending...';
			}
			postAjax(params).then(function (d) {
				if (fb) {
					fb.style.color = (d && d.success) ? '#059669' : '#dc2626';
					fb.textContent = (d && d.data && d.data.message) || (d && d.success ? (cfg.sentSuccessText || 'Sent!') : 'Error');
				}
			}).catch(function () {
				if (fb) {
					fb.style.color = '#dc2626';
					fb.textContent = cfg.networkErrorText || 'Network error';
				}
			});
		}

		var sendBtn = document.getElementById('sinxmail-send-campaign-btn');
		if (sendBtn && ajaxUrl) sendBtn.addEventListener('click', function () { submitCampaign(false); });
		var testBtn = document.getElementById('sinxmail-send-test-btn');
		if (testBtn && ajaxUrl) testBtn.addEventListener('click', function () { submitCampaign(true); });

		document.querySelectorAll('.sinxmail-view-logs-btn').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var panel = document.getElementById('sinxmail-logs-panel');
				if (!panel || !ajaxUrl) return;
				panel.style.display = 'block';
				panel.textContent = cfg.loadingLogsText || 'Loading...';

				postAjax(new URLSearchParams({
					action: 'sinxmail_get_campaign_logs',
					nonce: cfg.campaignsNonce || '',
					campaignId: btn.getAttribute('data-id') || '0'
				})).then(function (d) {
					if (!d || !d.success || !d.data || !Array.isArray(d.data.logs)) {
						panel.textContent = (d && d.data && d.data.message) || 'Error loading logs.';
						return;
					}
					if (!d.data.logs.length) {
						panel.textContent = 'No recipient logs yet.';
						return;
					}
					panel.innerHTML = '<h3>Recipient Activity</h3><table class="wp-list-table widefat fixed striped"><thead><tr><th>Email</th><th>Status</th><th>Opens</th><th>Clicks</th></tr></thead><tbody>'
						+ d.data.logs.map(function (l) {
							return '<tr><td>' + escapeHtml(l.email) + '</td><td>' + escapeHtml(l.status) + '</td><td>' + Number(l.opensCount || 0) + '</td><td>' + Number(l.clicksCount || 0) + '</td></tr>';
						}).join('') + '</tbody></table>';
				});
			});
		});
	});
})();
