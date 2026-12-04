/**
 * Reinvent Image Zoom: the opt-in site report (see "External services" in the readme).
 * Nothing is sent until an admin clicks Allow. Plain JS, no build step.
 */
( function () {
	'use strict';

	var cfg = window.rwpizSiteReport;
	if ( ! cfg ) {
		return;
	}

	// Allowed: the page sends the report when it loads (also after every save). A failure is ignored and never shown.
	if ( cfg.report && window.fetch ) {
		window.fetch( cfg.report.url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( cfg.report.body ),
			keepalive: true,
		} ).catch( function () {} );
	}

	// The card, until the admin chooses. × hides it for this page view only.
	var card = document.getElementById( 'rwpiz-consent' );
	if ( ! card || ! window.fetch || ! window.FormData ) {
		return;
	}
	var buttons = card.querySelectorAll( '.rwpiz-consent-actions .button' );
	var status = card.querySelector( '.rwpiz-consent-status' );
	var box = document.getElementById( 'rwpiz-site-report' );
	// While the card shows, the page gets room at the bottom, so the card never covers the Save button.
	function show( on ) {
		card.hidden = ! on;
		document.body.classList.toggle( 'rwpiz-consent-open', on );
	}
	show( true );

	function busy( on ) {
		buttons.forEach( function ( b ) {
			b.disabled = on;
		} );
	}

	card.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-rwpiz-consent]' );
		if ( ! button ) {
			return;
		}
		var choice = button.getAttribute( 'data-rwpiz-consent' );
		if ( choice === 'close' ) {
			show( false );
			return;
		}
		var body = new FormData();
		body.append( 'action', cfg.action );
		body.append( '_ajax_nonce', cfg.nonce );
		body.append( 'choice', choice );
		busy( true );
		status.textContent = '';
		window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( res ) {
				return res.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					throw new Error( 'not saved' );
				}
				// Keep the settings form's "Site report" box in step, so a later save doesn't undo the choice.
				if ( box ) {
					box.checked = res.data.status === 'allowed';
				}
				show( false );
			} )
			.catch( function () {
				busy( false );
				status.textContent = cfg.error;
			} );
	} );
} )();
