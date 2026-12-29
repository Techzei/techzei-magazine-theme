(function (wp) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var variants = [
		['mini', __('Mini story', 'techzei-magazine-theme')], ['hero', __('Overlay hero', 'techzei-magazine-theme')],
		['text', __('Text only', 'techzei-magazine-theme')], ['horizontal', __('Horizontal', 'techzei-magazine-theme')],
		['portrait', __('Portrait overlay', 'techzei-magazine-theme')], ['vertical', __('Vertical grid', 'techzei-magazine-theme')],
		['topic', __('Topic tile', 'techzei-magazine-theme')]
	];
	wp.blocks.registerBlockType('techzei/editorial-card', {
		apiVersion: 3,
		title: __('Techzei Editorial Card', 'techzei-magazine-theme'),
		category: 'theme',
		icon: 'index-card',
		attributes: {
			variant: { type: 'string', default: 'horizontal' },
			postId: { type: 'integer', default: 0 }, termId: { type: 'integer', default: 0 }, score: { type: 'number' }
		},
		usesContext: ['postId'],
		supports: { html: false },
		edit: function (props) {
			var a = props.attributes;
			var field = a.variant === 'topic' ? 'termId' : 'postId';
			return el('div', wp.blockEditor.useBlockProps(),
				el(wp.blockEditor.InspectorControls, {}, el(wp.components.PanelBody, { title: __('Card settings', 'techzei-magazine-theme') },
					el(wp.components.SelectControl, { label: __('Variant', 'techzei-magazine-theme'), value: a.variant, options: variants.map(function (v) { return { value: v[0], label: v[1] }; }), onChange: function (variant) { props.setAttributes({ variant: variant }); } }),
					el(wp.components.TextControl, { label: field === 'termId' ? __('Category ID', 'techzei-magazine-theme') : __('Post ID (0 uses query context)', 'techzei-magazine-theme'), type: 'number', min: 0, value: a[field] || 0, onChange: function (v) { var update = {}; update[field] = Math.max(0, parseInt(v, 10) || 0); props.setAttributes(update); } }),
					a.variant !== 'topic' && el(wp.components.TextControl, { label: __('Review score / 10 (optional)', 'techzei-magazine-theme'), type: 'number', min: 0, max: 10, step: 0.1, value: a.score == null ? '' : a.score, onChange: function (v) { props.setAttributes({ score: v === '' ? undefined : Math.max(0, Math.min(10, Number(v))) }); } })
				)),
				el('strong', {}, __('Techzei Editorial Card', 'techzei-magazine-theme')), ' · ', (variants.filter(function (v) { return v[0] === a.variant; })[0] || variants[3])[1],
				el('p', {}, __('Configure the card in the block settings. Stories can inherit the current query post.', 'techzei-magazine-theme'))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
