(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender;

	function createCarouselEdit(blockName, label) {
		return function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: label + ' Settings', initialOpen: true },
						el(TextControl, {
							label: 'Header Title',
							value: attrs.header_title || '',
							onChange: function (val) {
								setAttributes({ header_title: val });
							}
						}),
						el(ToggleControl, {
							label: 'Show Header Bar',
							checked: !!attrs.show_header,
							onChange: function (val) {
								setAttributes({ show_header: val });
							}
						}),
						el(RangeControl, {
							label: 'Number of Items',
							value: attrs.limit || 10,
							min: 1,
							max: 50,
							onChange: function (val) {
								setAttributes({ limit: val });
							}
						}),
						el(RangeControl, {
							label: 'Slides (Desktop)',
							value: attrs.slides_desktop || 4,
							min: 1,
							max: 6,
							onChange: function (val) {
								setAttributes({ slides_desktop: val });
							}
						}),
						el(RangeControl, {
							label: 'Slides (Tablet)',
							value: attrs.slides_tablet || 2,
							min: 1,
							max: 4,
							onChange: function (val) {
								setAttributes({ slides_tablet: val });
							}
						}),
						el(RangeControl, {
							label: 'Slides (Mobile)',
							value: attrs.slides_mobile || 1,
							min: 1,
							max: 3,
							onChange: function (val) {
								setAttributes({ slides_mobile: val });
							}
						}),
						el(SelectControl, {
							label: 'Card Aspect Ratio',
							value: attrs.aspect_ratio || '1/1',
							options: [
								{ label: '9:16 Vertical (Reels)', value: '9/16' },
								{ label: '4:5 Portrait', value: '4/5' },
								{ label: '1:1 Square', value: '1/1' },
								{ label: '16:9 Landscape', value: '16/9' }
							],
							onChange: function (val) {
								setAttributes({ aspect_ratio: val });
							}
						}),
						el(ToggleControl, {
							label: 'Show Arrows',
							checked: !!attrs.show_arrows,
							onChange: function (val) {
								setAttributes({ show_arrows: val });
							}
						}),
						el(ToggleControl, {
							label: 'Show Pagination Dots',
							checked: !!attrs.show_dots,
							onChange: function (val) {
								setAttributes({ show_dots: val });
							}
						}),
						el(ToggleControl, {
							label: 'Loop Carousel',
							checked: !!attrs.loop,
							onChange: function (val) {
								setAttributes({ loop: val });
							}
						}),
						el(ToggleControl, {
							label: 'Autoplay',
							checked: !!attrs.autoplay,
							onChange: function (val) {
								setAttributes({ autoplay: val });
							}
						}),
						el(ToggleControl, {
							label: 'Show Captions',
							checked: !!attrs.show_caption,
							onChange: function (val) {
								setAttributes({ show_caption: val });
							}
						})
					)
				),
				el(
					'div',
					{ className: 'nhif-block-editor-preview' },
					ServerSideRender
						? el(ServerSideRender, { block: blockName, attributes: attrs })
						: el('p', null, label)
				)
			);
		};
	}

	registerBlockType('nhif/reels-carousel', {
		title: '9heaven Instagram Reels Carousel',
		description: 'Display Instagram Reels ONLY from your connected account in a responsive carousel.',
		icon: 'format-video',
		category: 'embed',
		keywords: ['instagram', 'reels', 'carousel', '9heaven'],
		edit: createCarouselEdit('nhif/reels-carousel', 'Reels Carousel'),
		save: function () {
			return null;
		}
	});

	registerBlockType('nhif/posts-carousel', {
		title: '9heaven Instagram Posts Carousel',
		description: 'Display Instagram Posts ONLY (photos & albums) from your connected account in a responsive carousel.',
		icon: 'format-gallery',
		category: 'embed',
		keywords: ['instagram', 'posts', 'carousel', '9heaven'],
		edit: createCarouselEdit('nhif/posts-carousel', 'Posts Carousel'),
		save: function () {
			return null;
		}
	});
})(window.wp);
