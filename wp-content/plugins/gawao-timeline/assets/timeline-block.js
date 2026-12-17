/**
 * Gawao Timeline — Dynamic Gutenberg Block (`gawao/timeline`)
 * Uses native wp.blocks, wp.blockEditor.InspectorControls & wp.serverSideRender (Zero build-step bloat).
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
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	var groupOptions = (window.GawaoTimelineBlockData && window.GawaoTimelineBlockData.groups) || [
		{ label: 'All Timeline Groups', value: '' }
	];

	wp.blocks.registerBlockType('gawao/timeline', {
		apiVersion: 2,
		title: 'Gawao Timeline',
		description: 'Fast vertical, compact & horizontal timelines, product roadmaps, and dynamic post timelines.',
		icon: 'backup',
		category: 'widgets',
		keywords: ['timeline', 'roadmap', 'changelog', 'history', 'gawao'],
		attributes: {
			layout: { type: 'string', default: 'vertical' },
			source: { type: 'string', default: 'stories' },
			group: { type: 'string', default: '' },
			category: { type: 'string', default: '' },
			order: { type: 'string', default: 'ASC' },
			limit: { type: 'number', default: 30 },
			filter: { type: 'string', default: 'yes' },
			jump_bar: { type: 'string', default: 'yes' },
			content: { type: 'string', default: 'excerpt' },
			schema: { type: 'string', default: 'yes' },
			accent: { type: 'string', default: '#1a73e8' }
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
						{ title: 'Timeline Layout & Source', initialOpen: true },
						el(SelectControl, {
							label: 'Layout',
							value: attrs.layout,
							options: [
								{ label: 'Vertical (Alternating Spine)', value: 'vertical' },
								{ label: 'Compact (One-Side Changelog / Steps)', value: 'compact' },
								{ label: 'Horizontal (Scroll-Snap Carousel)', value: 'horizontal' }
							],
							onChange: function (val) { setAttributes({ layout: val }); }
						}),
						el(SelectControl, {
							label: 'Content Source',
							value: attrs.source,
							options: [
								{ label: 'Timeline Stories (CPT)', value: 'stories' },
								{ label: 'WordPress Blog Posts', value: 'posts' }
							],
							onChange: function (val) { setAttributes({ source: val }); }
						}),
						attrs.source === 'stories'
							? el(SelectControl, {
								label: 'Timeline Group',
								value: attrs.group,
								options: groupOptions,
								onChange: function (val) { setAttributes({ group: val }); }
							})
							: el(TextControl, {
								label: 'Post Category Slug (optional)',
								value: attrs.category,
								placeholder: 'e.g. news, releases',
								onChange: function (val) { setAttributes({ category: val }); }
							}),
						el(SelectControl, {
							label: 'Sort Order',
							value: attrs.order,
							options: [
								{ label: 'ASC (Oldest / Step 1 First)', value: 'ASC' },
								{ label: 'DESC (Newest First)', value: 'DESC' }
							],
							onChange: function (val) { setAttributes({ order: val }); }
						}),
						el(SelectControl, {
							label: 'Story Content Mode',
							value: attrs.content,
							options: [
								{ label: 'Excerpt Summary', value: 'excerpt' },
								{ label: 'Full Content', value: 'full' }
							],
							onChange: function (val) { setAttributes({ content: val }); }
						}),
						el(RangeControl, {
							label: 'Maximum Items',
							value: attrs.limit,
							min: 1,
							max: 100,
							onChange: function (val) { setAttributes({ limit: val || 30 }); }
						}),
						el(TextControl, {
							label: 'Accent Hex Color',
							value: attrs.accent,
							placeholder: '#1a73e8',
							onChange: function (val) { setAttributes({ accent: val }); }
						})
					),
					el(
						PanelBody,
						{ title: 'Interactive Controls & SEO', initialOpen: false },
						el(ToggleControl, {
							label: 'Sticky Year / Milestone Quick-Jump Bar',
							checked: attrs.jump_bar === 'yes',
							onChange: function (checked) { setAttributes({ jump_bar: checked ? 'yes' : 'no' }); }
						}),
						el(ToggleControl, {
							label: 'Live Filter Pills (Status / Group)',
							checked: attrs.filter === 'yes',
							onChange: function (checked) { setAttributes({ filter: checked ? 'yes' : 'no' }); }
						}),
						el(ToggleControl, {
							label: 'Output ItemList JSON-LD Schema',
							checked: attrs.schema === 'yes',
							onChange: function (checked) { setAttributes({ schema: checked ? 'yes' : 'no' }); }
						})
					)
				),
				el(
					'div',
					{ className: 'gtl-block-preview-wrap' },
					ServerSideRender
						? el(ServerSideRender, {
							block: 'gawao/timeline',
							attributes: attrs
						})
						: el('p', null, 'Gawao Timeline Block Preview')
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
