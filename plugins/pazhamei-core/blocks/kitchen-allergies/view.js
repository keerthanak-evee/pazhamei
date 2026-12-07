/**
 * pz/kitchen-allergies: the Print button opens the browser's print dialog.
 * The print stylesheet (style.css, @media print) leaves only the list.
 */
( function () {
	document.querySelectorAll( '[data-pz-print]' ).forEach( function ( button ) {
		button.hidden = false; // Without JavaScript there is no button (the browser's own Print still works).
		button.addEventListener( 'click', function () {
			window.print();
		} );
	} );
} )();
