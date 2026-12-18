/**
 * Gawao Smart TOC & Reading Progress — Native Gutenberg Block (`gawao/smart-toc`)
 * Zero build-step WordPress Block Editor integration.
 */
(function (wp) {
	'use strict';
	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var el = wp.element.createElement;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;

	wp.blocks.registerBlockType('gawao/smart-toc', {
		title: 'Gawao Smart TOC',
		description: 'Zero-jQuery, 9-language collapsible Table of Contents card with Estimated Reading Time.',
		icon: 'editor-ol',
		category: 'widgets',
		keywords: ['toc', 'table of contents', 'gawao', 'สารบัญ'],
		supports: {
			html: false,
			multiple: false
		},
		attributes: {
			title: { type: 'string', default: '' },
			levels: { type: 'string', default: '' },
			collapsible: { type: 'string', default: '' },
			readingTime: { type: 'string', default: '' }
		},
		edit: function (props) {
			var attrs = props.attributes;
			var blockProps = useBlockProps({
				style: {
					padding: '16px 20px',
					borderRadius: '14px',
					border: '1px solid #cbd5e1',
					background: '#f8fafc',
					fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans Thai", sans-serif'
				}
			});

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Gawao Smart TOC Settings', initialOpen: true },
						el(TextControl, {
							label: 'Custom Title (leave blank for 9-Language Auto Title)',
							value: attrs.title || '',
							placeholder: 'Auto (สารบัญ / Table of Contents / 目次 ...)',
							onChange: function (v) { props.setAttributes({ title: v }); }
						}),
						el(SelectControl, {
							label: 'Heading Levels Override',
							value: attrs.levels || '',
							options: [
								{ label: 'Default (Global Settings)', value: '' },
								{ label: 'H2 + H3', value: 'h2,h3' },
								{ label: 'H2 + H3 + H4', value: 'h2,h3,h4' },
								{ label: 'H2 Only', value: 'h2' }
							],
							onChange: function (v) { props.setAttributes({ levels: v }); }
						}),
						el(SelectControl, {
							label: 'Collapsible Toggle',
							value: attrs.collapsible || '',
							options: [
								{ label: 'Default (Global Settings)', value: '' },
								{ label: 'Collapsible', value: '1' },
								{ label: 'Always Expanded', value: '0' }
							],
							onChange: function (v) { props.setAttributes({ collapsible: v }); }
						}),
						el(SelectControl, {
							label: 'Estimated Reading Time Pill',
							value: attrs.readingTime || '',
							options: [
								{ label: 'Default (Global Settings)', value: '' },
								{ label: 'Show Reading Time', value: '1' },
								{ label: 'Hide Reading Time', value: '0' }
							],
							onChange: function (v) { props.setAttributes({ readingTime: v }); }
						})
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '6px' } },
						el('strong', { style: { color: '#0f172a', fontSize: '15px' } }, attrs.title ? attrs.title : 'Gawao Smart TOC (Auto 9-Language)'),
						el('span', { style: { fontSize: '12px', fontWeight: 600, color: '#1a73e8', background: '#dbeafe', padding: '2px 9px', borderRadius: '999px' } }, attrs.levels ? attrs.levels.toUpperCase() : 'Auto Headings')
					),
					el(
						'p',
						{ style: { margin: 0, fontSize: '13px', color: '#475569' } },
						'Automatically parses H2–H4 headings on the frontend with clean multilingual anchors and zero-cookie collapsible state.'
					)
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
