/* Màu Xe Ô Tô – car editor (admin only). */
( function ( $ ) {
	'use strict';
	var A = window.mxotAdmin || { i18n: {}, maxFrames: 72 };
	var t = A.i18n;
	var $list = $( '#mxot-colors-list' );
	if ( ! $list.length ) { return; }

	function natural( a, b ) {
		return String( a ).localeCompare( String( b ), undefined, { numeric: true, sensitivity: 'base' } );
	}

	function dotBg( $row ) {
		var h1 = $row.find( '.mxot-f-hex' ).val() || '#cccccc';
		var h2 = $row.find( '.mxot-f-hex2' ).val();
		return h2 ? 'linear-gradient(135deg,' + h1 + ' 50%,' + h2 + ' 50%)' : h1;
	}

	function refresh( $row ) {
		$row.find( '.mxot-color__dot' ).css( 'background', dotBg( $row ) );
		var name = $row.find( '.mxot-f-name' ).val();
		if ( name ) { $row.find( '.mxot-color__title' ).text( name ); }
		var n = $row.find( '.mxot-frames li' ).length;
		var label = n ? t.frames.replace( '%d', n ) + ' · 360°' : '';
		$row.find( '.mxot-frames-count' ).text( n ? '(' + t.frames.replace( '%d', n ) + ')' : '' );
		$row.find( '.mxot-color__count' ).text( label );
	}

	function syncFrames( $row ) {
		var ids = $row.find( '.mxot-frames li' ).map( function () { return $( this ).data( 'id' ); } ).get();
		$row.find( '.mxot-f-frames' ).val( ids.join( ',' ) );
		refresh( $row );
	}

	function reindex() {
		$list.children( '.mxot-color' ).each( function ( i ) {
			$( this ).attr( 'data-index', i ).find( '[data-field]' ).each( function () {
				this.name = 'mxot_colors[' + i + '][' + $( this ).data( 'field' ) + ']';
			} );
		} );
	}

	function setup( $row ) {
		$row.find( '.mxot-picker' ).wpColorPicker( {
			change: function ( e, ui ) { $( e.target ).val( ui.color.toString() ); refresh( $row ); },
			clear: function () { setTimeout( function () { refresh( $row ); }, 0 ); }
		} );
		$row.find( '.mxot-frames' ).sortable( { items: 'li', tolerance: 'pointer', update: function () { syncFrames( $row ); } } );
		refresh( $row );
	}

	function frameItem( att ) {
		var thumb = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
		var $li = $( '<li/>' ).attr( { 'data-id': att.id, 'data-file': att.filename || '' } );
		$li.append( $( '<img/>' ).attr( { src: thumb, alt: '' } ) );
		$li.append( $( '<button type="button" class="mxot-frame-x">&times;</button>' ) );
		return $li;
	}

	$list.children( '.mxot-color' ).each( function () { setup( $( this ) ); } );
	$list.sortable( { items: '> .mxot-color', handle: '.mxot-color__handle', tolerance: 'pointer', update: reindex } );

	$( '#mxot-add-color' ).on( 'click', function () {
		var html = $( '#tmpl-mxot-color-row' ).html().replace( /__i__/g, $list.children().length );
		var $row = $( $.parseHTML( html.trim() ) );
		$list.append( $row );
		setup( $row );
		reindex();
		$row.find( '.mxot-f-name' ).trigger( 'focus' );
	} );

	$list.on( 'input', '.mxot-f-name', function () { refresh( $( this ).closest( '.mxot-color' ) ); } );

	$list.on( 'click', '.mxot-color__remove', function () {
		if ( window.confirm( t.confirmDel ) ) { $( this ).closest( '.mxot-color' ).remove(); reindex(); }
	} );

	$list.on( 'click', '.mxot-color__toggle', function () {
		var $row = $( this ).closest( '.mxot-color' ).toggleClass( 'is-collapsed' );
		$( this ).attr( 'aria-expanded', $row.hasClass( 'is-collapsed' ) ? 'false' : 'true' );
	} );

	$list.on( 'click', '.mxot-pick-image', function () {
		var $row = $( this ).closest( '.mxot-color' );
		var frame = wp.media( { title: t.pickImage, button: { text: t.use }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var thumb = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;
			$row.find( '.mxot-f-image' ).val( att.id );
			$row.find( '.mxot-thumb' ).empty().append( $( '<img/>' ).attr( { src: thumb, alt: '' } ) );
		} );
		frame.open();
	} );

	$list.on( 'click', '.mxot-clear-image', function () {
		var $row = $( this ).closest( '.mxot-color' );
		$row.find( '.mxot-f-image' ).val( '' );
		$row.find( '.mxot-thumb' ).empty();
	} );

	$list.on( 'click', '.mxot-pick-frames', function () {
		var $row = $( this ).closest( '.mxot-color' );
		var frame = wp.media( { title: t.pickFrames, button: { text: t.useFrames }, library: { type: 'image' }, multiple: 'add' } );
		frame.on( 'open', function () {
			var sel = frame.state().get( 'selection' );
			$row.find( '.mxot-frames li' ).each( function () {
				var a = wp.media.attachment( $( this ).data( 'id' ) );
				a.fetch();
				sel.add( a );
			} );
		} );
		frame.on( 'select', function () {
			var atts = frame.state().get( 'selection' ).toJSON();
			atts.sort( function ( a, b ) { return natural( a.filename, b.filename ); } );
			if ( atts.length > A.maxFrames ) {
				window.alert( t.tooMany.replace( '%d', A.maxFrames ) );
				atts = atts.slice( 0, A.maxFrames );
			}
			var $ul = $row.find( '.mxot-frames' ).empty();
			atts.forEach( function ( att ) { $ul.append( frameItem( att ) ); } );
			syncFrames( $row );
		} );
		frame.open();
	} );

	$list.on( 'click', '.mxot-sort-frames', function () {
		var $row = $( this ).closest( '.mxot-color' ), $ul = $row.find( '.mxot-frames' );
		var items = $ul.children( 'li' ).get().sort( function ( a, b ) { return natural( $( a ).data( 'file' ), $( b ).data( 'file' ) ); } );
		$ul.append( items );
		syncFrames( $row );
	} );

	$list.on( 'click', '.mxot-reverse-frames', function () {
		var $row = $( this ).closest( '.mxot-color' ), $ul = $row.find( '.mxot-frames' );
		$ul.append( $ul.children( 'li' ).get().reverse() );
		syncFrames( $row );
	} );

	$list.on( 'click', '.mxot-clear-frames', function () {
		var $row = $( this ).closest( '.mxot-color' );
		if ( window.confirm( t.confirmClr ) ) { $row.find( '.mxot-frames' ).empty(); syncFrames( $row ); }
	} );

	$list.on( 'click', '.mxot-frame-x', function () {
		var $row = $( this ).closest( '.mxot-color' );
		$( this ).closest( 'li' ).remove();
		syncFrames( $row );
	} );

	$( '#post' ).on( 'submit', reindex );
}( jQuery ) );
