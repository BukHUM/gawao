/**
 * Gawao Interactive FAQ, Checklist & Quiz — Native Dynamic Gutenberg Blocks
 * Registers:
 *  1. `gawao/faq-accordion`
 *  2. `gawao/checklist`
 *  3. `gawao/finder-quiz`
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
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	var quizOptions = (window.GawaoIBBlocksData && window.GawaoIBBlocksData.quizzes) || [
		{ label: 'WordPress Caching & Hosting Finder (sample-finder)', value: 'sample-finder' }
	];

	// 1. Accessible FAQ Accordion Block (`gawao/faq-accordion`)
	wp.blocks.registerBlockType('gawao/faq-accordion', {
		apiVersion: 2,
		title: 'Gawao FAQ Accordion',
		description: 'Accessible FAQ accordion with optional instant live search and automatic FAQPage JSON-LD Schema.',
		icon: 'editor-help',
		category: 'widgets',
		keywords: ['faq', 'accordion', 'schema', 'questions', 'gawao'],
		attributes: {
			title: { type: 'string', default: 'auto' },
			layout: { type: 'string', default: 'stack' },
			search: { type: 'string', default: 'auto' },
			schema: { type: 'string', default: 'auto' },
			openFirst: { type: 'boolean', default: false },
			itemsText: {
				type: 'string',
				default: 'Does this break Cloudflare Edge Cache? :: Never — zero cookies and zero PHP sessions are used.\nDoes it emit duplicate FAQPage Schema? :: No — Auto mode detects Rank Math & Yoast FAQPage output automatically.'
			}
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
						{ title: 'FAQ Settings & Items', initialOpen: true },
						el(TextControl, {
							label: 'Heading ("auto" for 9-language title, or custom)',
							value: attrs.title,
							onChange: function (v) { setAttributes({ title: v }); }
						}),
						el(SelectControl, {
							label: 'Accordion Layout',
							value: attrs.layout,
							options: [
								{ label: '1-Column Stack', value: 'stack' },
								{ label: '2-Column Grid', value: 'grid' }
							],
							onChange: function (v) { setAttributes({ layout: v }); }
						}),
						el(SelectControl, {
							label: 'Instant Search Filter',
							value: attrs.search,
							options: [
								{ label: 'Auto (6+ FAQs)', value: 'auto' },
								{ label: 'Always Show', value: 'yes' },
								{ label: 'Hidden', value: 'no' }
							],
							onChange: function (v) { setAttributes({ search: v }); }
						}),
						el(SelectControl, {
							label: 'FAQPage JSON-LD Schema',
							value: attrs.schema,
							options: [
								{ label: 'Auto (Skip if Rank Math / Yoast active)', value: 'auto' },
								{ label: 'Always Output', value: 'yes' },
								{ label: 'Disabled', value: 'no' }
							],
							onChange: function (v) { setAttributes({ schema: v }); }
						}),
						el(ToggleControl, {
							label: 'Expand First Question by Default',
							checked: !!attrs.openFirst,
							onChange: function (v) { setAttributes({ openFirst: !!v }); }
						}),
						el(TextareaControl, {
							label: 'FAQ Items (One per line: Question :: Answer)',
							help: 'Separate each question and answer with "::".',
							rows: 7,
							value: attrs.itemsText,
							onChange: function (v) { setAttributes({ itemsText: v }); }
						})
					)
				),
				ServerSideRender
					? el(ServerSideRender, { block: 'gawao/faq-accordion', attributes: attrs })
					: el('div', { className: 'components-placeholder' }, 'Gawao FAQ Accordion')
			);
		},
		save: function () {
			return null;
		}
	});

	// 2. Persistent Interactive Checklist Block (`gawao/checklist`)
	wp.blocks.registerBlockType('gawao/checklist', {
		apiVersion: 2,
		title: 'Gawao Interactive Checklist',
		description: 'Zero-cookie interactive checklist with animated progress bar and per-page localStorage persistence.',
		icon: 'yes-alt',
		category: 'widgets',
		keywords: ['checklist', 'todo', 'progress', 'steps', 'gawao'],
		attributes: {
			checklistId: { type: 'string', default: 'guide-steps' },
			title: { type: 'string', default: 'Interactive Step-by-Step Checklist' },
			showReset: { type: 'boolean', default: true },
			itemsText: {
				type: 'string',
				default: 'Back up WordPress database & uploads\nEnable Cloudflare Cache Everything / Cache Rule\nVerify CF-Cache-Status: HIT in DevTools'
			}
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
						{ title: 'Checklist Settings', initialOpen: true },
						el(TextControl, {
							label: 'Checklist Title',
							value: attrs.title,
							onChange: function (v) { setAttributes({ title: v }); }
						}),
						el(TextControl, {
							label: 'Unique Checklist ID (for localStorage persistence)',
							value: attrs.checklistId,
							onChange: function (v) { setAttributes({ checklistId: v }); }
						}),
						el(ToggleControl, {
							label: 'Show 1-Click Reset Progress Button',
							checked: !!attrs.showReset,
							onChange: function (v) { setAttributes({ showReset: !!v }); }
						}),
						el(TextareaControl, {
							label: 'Checklist Items (One item per line)',
							rows: 7,
							value: attrs.itemsText,
							onChange: function (v) { setAttributes({ itemsText: v }); }
						})
					)
				),
				ServerSideRender
					? el(ServerSideRender, { block: 'gawao/checklist', attributes: attrs })
					: el('div', { className: 'components-placeholder' }, 'Gawao Interactive Checklist')
			);
		},
		save: function () {
			return null;
		}
	});

	// 3. Visual Product / Tool Finder Quiz Block (`gawao/finder-quiz`)
	wp.blocks.registerBlockType('gawao/finder-quiz', {
		apiVersion: 2,
		title: 'Gawao Finder Quiz',
		description: 'Weighted multi-outcome product or tool recommendation quiz (zero cookies, 100% edge-cache safe).',
		icon: 'awards',
		category: 'widgets',
		keywords: ['quiz', 'finder', 'recommendation', 'product', 'gawao'],
		attributes: {
			quizId: { type: 'string', default: 'sample-finder' }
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
						{ title: 'Finder Quiz Selection', initialOpen: true },
						el(SelectControl, {
							label: 'Select Saved Finder Quiz',
							value: attrs.quizId,
							options: quizOptions,
							help: 'Manage quizzes in Gawao → FAQ & Quiz → Finder Quiz Studio.',
							onChange: function (v) { setAttributes({ quizId: v }); }
						})
					)
				),
				ServerSideRender
					? el(ServerSideRender, { block: 'gawao/finder-quiz', attributes: attrs })
					: el('div', { className: 'components-placeholder' }, 'Gawao Finder Quiz: ' + attrs.quizId)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
