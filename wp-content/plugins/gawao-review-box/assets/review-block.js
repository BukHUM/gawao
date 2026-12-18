/**
 * Gawao Review Box & Specs Table — Dynamic Gutenberg Block (`gawao/review-box`)
 * Supports Single Review Card & 2–3 Product Comparison Matrix with live ServerSideRender preview.
 */
(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.components) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = (wp.blockEditor || wp.editor).InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender;

	var reviewOptions = (window.GawaoReviewBlockData && window.GawaoReviewBlockData.reviews) || [
		{ label: 'Current Post (Per-Article Review)', value: '0' }
	];

	var langOptions = [
		{ label: 'Auto-Detect (9 Languages)', value: '' },
		{ label: 'Thai (TH)', value: 'th' },
		{ label: 'English (EN)', value: 'en' },
		{ label: 'Vietnamese (VI)', value: 'vi' },
		{ label: 'German (DE)', value: 'de' },
		{ label: 'French (FR)', value: 'fr' },
		{ label: 'Chinese (ZH)', value: 'zh' },
		{ label: 'Spanish (ES)', value: 'es' },
		{ label: 'Japanese (JA)', value: 'ja' },
		{ label: 'Korean (KO)', value: 'ko' }
	];

	wp.blocks.registerBlockType('gawao/review-box', {
		apiVersion: 2,
		title: 'Gawao Review Box & Specs',
		description: 'Zero-JS Editorial Review Scorecard, Pros/Cons, Buy/Skip Matrix, Specs Table, and 2–3 Product Comparison.',
		icon: 'awards',
		category: 'widgets',
		keywords: ['review', 'specs', 'comparison', 'pros cons', 'gawao'],
		attributes: {
			mode: { type: 'string', default: 'single' },
			id: { type: 'string', default: '0' },
			ids: { type: 'string', default: '' },
			lang: { type: 'string', default: '' },
			schema: { type: 'string', default: '' },
			accent: { type: 'string', default: '' },
			title: { type: 'string', default: '' }
		},
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Review Box / Comparison Settings', initialOpen: true },
						el(SelectControl, {
							label: 'Display Mode',
							value: attrs.mode,
							options: [
								{ label: 'Single Review Box & Specs Table', value: 'single' },
								{ label: '2–3 Product Side-by-Side Comparison', value: 'comparison' }
							],
							onChange: function (val) { setAttributes({ mode: val }); }
						}),
						attrs.mode === 'single'
							? el(SelectControl, {
								label: 'Review Source',
								value: attrs.id,
								options: reviewOptions,
								onChange: function (val) { setAttributes({ id: val }); }
							})
							: el(TextControl, {
								label: 'Review IDs to Compare (comma-separated)',
								value: attrs.ids,
								placeholder: 'e.g. 101,102,103',
								help: 'Enter 2–4 Review Box IDs separated by commas.',
								onChange: function (val) { setAttributes({ ids: val }); }
							}),
						attrs.mode === 'comparison'
							? el(TextControl, {
								label: 'Comparison Heading (optional)',
								value: attrs.title,
								placeholder: 'Defaults to localized Side-by-Side Comparison',
								onChange: function (val) { setAttributes({ title: val }); }
							})
							: el(SelectControl, {
								label: 'Google Review JSON-LD Schema',
								value: attrs.schema,
								options: [
									{ label: 'Default (Auto Duplicate Guard)', value: '' },
									{ label: 'Force On (except EditorialOnly)', value: 'on' },
									{ label: 'Force Off', value: 'off' }
								],
								onChange: function (val) { setAttributes({ schema: val }); }
							}),
						el(SelectControl, {
							label: 'Frontend Labels Language',
							value: attrs.lang,
							options: langOptions,
							onChange: function (val) { setAttributes({ lang: val }); }
						}),
						el(TextControl, {
							label: 'Accent Color Override (optional)',
							value: attrs.accent,
							placeholder: '#1a73e8',
							onChange: function (val) { setAttributes({ accent: val }); }
						})
					)
				),
				ServerSideRender
					? el(ServerSideRender, {
						block: 'gawao/review-box',
						attributes: attrs
					})
					: el(
						'div',
						{ style: { padding: '18px', border: '1px dashed #94a3b8', borderRadius: '12px' } },
						'Gawao Review Box (' + (attrs.mode === 'comparison' ? 'Comparison IDs: ' + attrs.ids : 'Review ID: ' + attrs.id) + ')'
					)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
