/* AxiomSMT share buttons block (server-rendered, no build step). */
(function (wp) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var ServerSideRender = wp.serverSideRender;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var Disabled = wp.components.Disabled;

	wp.blocks.registerBlockType('axiomsoftware/share-buttons', {
		apiVersion: 3,
		title: __('Share Buttons (AxiomSMT)', 'axiomsmt-connect-follow-and-share-toolbox'),
		description: __('Share buttons for this page, using your AxiomSMT Connect settings.', 'axiomsmt-connect-follow-and-share-toolbox'),
		category: 'widgets',
		icon: 'share',
		keywords: ['share', 'social', 'buttons'],
		attributes: { label: { type: 'string', default: '' } },
		edit: function (props) {
			return el('div', useBlockProps(),
				el(InspectorControls, null,
					el(PanelBody, { title: __('Settings', 'axiomsmt-connect-follow-and-share-toolbox') },
						el(TextControl, {
							label: __('Label before the buttons', 'axiomsmt-connect-follow-and-share-toolbox'),
							help: __('Leave empty for no label.', 'axiomsmt-connect-follow-and-share-toolbox'),
							value: props.attributes.label,
							onChange: function (v) { props.setAttributes({ label: v }); }
						})
					)
				),
				el(Disabled, null, el(ServerSideRender, { block: 'axiomsoftware/share-buttons', attributes: props.attributes }))
			);
		},
		save: function () { return null; }
	});

	// Blocks added before the rename (AxiomSocial) keep working and turn into the new block.
	wp.blocks.registerBlockType('axiomsocial/share-buttons', {
		apiVersion: 3,
		title: __('Share Buttons (AxiomSMT)', 'axiomsmt-connect-follow-and-share-toolbox'),
		category: 'widgets',
		icon: 'share',
		supports: { inserter: false },
		attributes: { label: { type: 'string', default: '' } },
		transforms: { to: [{ type: 'block', blocks: ['axiomsoftware/share-buttons'], transform: function (a) { return wp.blocks.createBlock('axiomsoftware/share-buttons', a); } }] },
		edit: function (props) {
			return el('div', useBlockProps(),
				el(Disabled, null, el(ServerSideRender, { block: 'axiomsocial/share-buttons', attributes: props.attributes }))
			);
		},
		save: function () { return null; }
	});
}(window.wp));
