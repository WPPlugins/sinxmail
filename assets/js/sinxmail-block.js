(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.components) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var blockEditor = wp.blockEditor || wp.editor;
	var InspectorControls = blockEditor && blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;

	registerBlockType('sinxmail/subscribe-form', {
		title: 'SinxMail Subscribe Form',
		description: 'Capture GDPR-compliant newsletter subscribers with customizable theme and layout presets.',
		icon: 'email-alt',
		category: 'widgets',
		keywords: ['newsletter', 'email', 'subscribe', 'sinxmail', 'form'],
		attributes: {
			title: { type: 'string', default: 'Subscribe to our newsletter' },
			buttonText: { type: 'string', default: 'Subscribe' },
			showName: { type: 'boolean', default: true },
			listId: { type: 'string', default: '0' },
			theme: { type: 'string', default: 'dark' },
			layout: { type: 'string', default: 'card' }
		},
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var listOptions = (window.sinxmailBlockData && Array.isArray(window.sinxmailBlockData.lists))
				? window.sinxmailBlockData.lists
				: [{ label: 'Default Workspace List', value: '0' }];

			var cardBg = attrs.theme === 'light' ? '#ffffff' : (attrs.theme === 'minimal' ? '#f8fafc' : (attrs.theme === 'brand' ? '#0f172a' : '#0b0f19'));
			var cardTxt = (attrs.theme === 'light' || attrs.theme === 'minimal') ? '#0f172a' : '#f8fafc';
			var accent = attrs.theme === 'light' ? '#0284c7' : '#00e5ff';
			var accentTxt = attrs.theme === 'light' ? '#ffffff' : '#0b0f19';

			var previewChildren = [];
			if (attrs.title) {
				previewChildren.push(
					el('h3', { key: 't', style: { margin: '0 0 12px 0', fontSize: '18px', color: cardTxt } }, attrs.title)
				);
			}
			var fieldsRowStyle = attrs.layout === 'inline'
				? { display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' }
				: { display: 'block' };

			var inputs = [];
			if (attrs.showName) {
				inputs.push(
					el('div', {
						key: 'n',
						style: {
							padding: '9px 12px',
							borderRadius: '8px',
							border: '1px solid #cbd5e1',
							background: attrs.theme === 'light' ? '#f8fafc' : '#111827',
							color: '#94a3b8',
							marginBottom: attrs.layout === 'inline' ? '0' : '8px',
							flex: '1 1 140px'
						}
					}, 'Your name (optional)')
				);
			}
			inputs.push(
				el('div', {
					key: 'e',
					style: {
						padding: '9px 12px',
						borderRadius: '8px',
						border: '1px solid #cbd5e1',
						background: attrs.theme === 'light' ? '#f8fafc' : '#111827',
						color: '#94a3b8',
						marginBottom: attrs.layout === 'inline' ? '0' : '10px',
						flex: '1 1 180px'
					}
				}, 'Your email address *')
			);
			inputs.push(
				el('div', {
					key: 'b',
					style: {
						padding: '10px 16px',
						borderRadius: '8px',
						background: accent,
						color: accentTxt,
						fontWeight: '700',
						textAlign: 'center',
						flex: attrs.layout === 'inline' ? '0 0 auto' : '1 1 100%'
					}
				}, attrs.buttonText || 'Subscribe')
			);
			previewChildren.push(el('div', { key: 'r', style: fieldsRowStyle }, inputs));
			previewChildren.push(
				el('div', { key: 'g', style: { marginTop: '10px', fontSize: '11px', opacity: '0.78' } }, '[x] GDPR Newsletter Consent · Powered by SinxMail')
			);

			return el(
				Fragment,
				null,
				InspectorControls && el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'SinxMail Form Settings', initialOpen: true },
						el(TextControl, {
							label: 'Form Heading',
							value: attrs.title,
							onChange: function (val) { setAttributes({ title: val }); }
						}),
						el(TextControl, {
							label: 'Button Label',
							value: attrs.buttonText,
							onChange: function (val) { setAttributes({ buttonText: val }); }
						}),
						el(ToggleControl, {
							label: 'Show Name Field',
							checked: !!attrs.showName,
							onChange: function (val) { setAttributes({ showName: !!val }); }
						}),
						el(SelectControl, {
							label: 'Visual Theme Preset',
							value: attrs.theme,
							options: [
								{ label: 'Luxury Dark (Default)', value: 'dark' },
								{ label: 'Clean Light Card', value: 'light' },
								{ label: 'Minimal Transparent', value: 'minimal' },
								{ label: 'Website Brand Match', value: 'brand' }
							],
							onChange: function (val) { setAttributes({ theme: val }); }
						}),
						el(SelectControl, {
							label: 'Layout Mode',
							value: attrs.layout,
							options: [
								{ label: 'Vertical Card', value: 'card' },
								{ label: 'Inline Horizontal Bar', value: 'inline' }
							],
							onChange: function (val) { setAttributes({ layout: val }); }
						}),
						el(SelectControl, {
							label: 'Target Subscriber List',
							value: String(attrs.listId || '0'),
							options: listOptions,
							onChange: function (val) { setAttributes({ listId: val }); }
						})
					)
				),
				el(
					'div',
					{
						className: props.className,
						style: {
							background: cardBg,
							color: cardTxt,
							padding: '20px',
							borderRadius: '12px',
							border: '1px solid #cbd5e1',
							maxWidth: attrs.layout === 'inline' ? '760px' : '460px'
						}
					},
					previewChildren
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
