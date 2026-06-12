( function () {
	document.addEventListener( 'change', function ( event ) {
		var select = event.target.closest( '[data-wp-loc-mc-switcher]' );

		if ( ! select ) {
			return;
		}

		var url = new URL( window.location.href );
		url.searchParams.set( select.name, select.value );

		document.dispatchEvent( new CustomEvent( 'wp-loc-currency-changed', { detail: { currency: select.value } } ) );
		window.location.href = url.toString();
	} );
} )();
