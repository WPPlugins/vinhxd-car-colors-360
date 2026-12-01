( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var useSelect = wp.data.useSelect;

	wp.blocks.registerBlockType( 'mau-xe-o-to/xe', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = be.useBlockProps();
			var cars = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'mxot_xe', { per_page: 100, status: 'publish', _fields: 'id,title' } );
			}, [] );

			var options = [ { value: 0, label: __( '— Chọn xe —', 'vinhxd-car-colors-360' ) } ];
			( cars || [] ).forEach( function ( p ) {
				options.push( { value: p.id, label: ( p.title && p.title.rendered ) || ( '#' + p.id ) } );
			} );
			var inherit = { value: '', label: __( 'Theo cài đặt của xe', 'vinhxd-car-colors-360' ) };
			var yesNo = [ inherit, { value: 'yes', label: __( 'Có', 'vinhxd-car-colors-360' ) }, { value: 'no', label: __( 'Không', 'vinhxd-car-colors-360' ) } ];

			var picker = el( c.SelectControl, {
				label: __( 'Xe', 'vinhxd-car-colors-360' ),
				value: a.carId,
				options: options,
				onChange: function ( v ) { set( { carId: parseInt( v, 10 ) || 0 } ); }
			} );

			var inspector = el( be.InspectorControls, {},
				el( c.PanelBody, { title: __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' ), initialOpen: true },
					picker,
					el( c.SelectControl, {
						label: __( 'Kiểu ô màu', 'vinhxd-car-colors-360' ),
						value: a.shape,
						options: [ inherit, { value: 'circle', label: __( 'Tròn', 'vinhxd-car-colors-360' ) }, { value: 'rounded', label: __( 'Vuông bo góc', 'vinhxd-car-colors-360' ) }, { value: 'square', label: __( 'Vuông', 'vinhxd-car-colors-360' ) } ],
						onChange: function ( v ) { set( { shape: v } ); }
					} ),
					el( c.RangeControl, {
						label: __( 'Cỡ ô màu (px, 0 = theo xe)', 'vinhxd-car-colors-360' ),
						value: a.size, min: 0, max: 80,
						onChange: function ( v ) { set( { size: v || 0 } ); }
					} ),
					el( c.SelectControl, { label: __( 'Hiện tên màu', 'vinhxd-car-colors-360' ), value: a.showLabel, options: yesNo, onChange: function ( v ) { set( { showLabel: v } ); } } ),
					el( c.SelectControl, { label: __( 'Tự xoay', 'vinhxd-car-colors-360' ), value: a.autoplay, options: yesNo, onChange: function ( v ) { set( { autoplay: v } ); } } )
				)
			);

			var body = a.carId
				? el( SSR, { block: 'mau-xe-o-to/xe', attributes: a } )
				: el( c.Placeholder, { icon: 'car', label: __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' ), instructions: __( 'Chọn xe đã tạo trong menu Màu Xe Ô Tô.', 'vinhxd-car-colors-360' ) }, picker );

			return el( 'div', blockProps, inspector, body );
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
