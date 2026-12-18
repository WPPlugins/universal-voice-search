/* Universal Voice Search 3.2.0 - remembers dismissal of the "what's new" notice on the settings screen. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var notice = document.getElementById( 'spkwb-uvs-whatsnew' );
		var cfg = window.spkwbUvsAdmin;
		if ( ! notice || ! cfg || ! event.target.closest || ! event.target.closest( '#spkwb-uvs-whatsnew .notice-dismiss' ) ) {
			return;
		}
		var body = new window.FormData();
		body.append( 'action', 'spkwb_uvs_dismiss_notice' );
		body.append( 'nonce', cfg.nonce );
		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } );
	} );
}() );
