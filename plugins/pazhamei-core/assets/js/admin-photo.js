/**
 * Picture field in Pazhamei's wp-admin screens (AdminUi::photo_field).
 * "Choose photo" opens the Media Library; the chosen picture's ID goes into
 * the hidden field and a thumbnail is shown. "Remove" clears it.
 */
( function ( $ ) {
	$( document ).on( 'click', '.pz-photo-field__choose', function ( event ) {
		event.preventDefault();
		const field = $( this ).closest( '.pz-photo-field' );
		const size = parseInt( field.data( 'size' ), 10 ) || 72;
		const frame = wp.media( { title: 'Choose a photo', button: { text: 'Use this photo' }, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			const picked = frame.state().get( 'selection' ).first().toJSON();
			const url = ( picked.sizes && picked.sizes.thumbnail ? picked.sizes.thumbnail.url : picked.url );
			field.find( 'input[type=hidden]' ).val( picked.id );
			field.find( '.pz-photo-field__thumb' ).empty().append(
				$( '<img>', { src: url, alt: '' } ).css( { display: 'block', objectFit: 'cover', width: size + 'px', height: size + 'px' } )
			);
			field.find( '.pz-photo-field__remove' ).prop( 'hidden', false );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.pz-photo-field__remove', function ( event ) {
		event.preventDefault();
		const field = $( this ).closest( '.pz-photo-field' );
		field.find( 'input[type=hidden]' ).val( '' );
		field.find( '.pz-photo-field__thumb' ).empty();
		$( this ).prop( 'hidden', true );
	} );
} )( window.jQuery );
