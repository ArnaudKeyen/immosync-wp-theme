/**
 * Alerte de recherche — formulaire [wpis-form-search].
 *
 * Construit la charge utile attendue par WP Immo Sync pour la source
 * « searchForm » (search.purpose / category / priceRange / rooms / zips /
 * areaMin / areaMax) et l'envoie en JSON vers
 * admin-ajax.php?action=wpis_createContact. Le thème traite cette source
 * (inc/search-alert.php) : transmission au logiciel puis e-mails.
 */
( function () {
	'use strict';

	var config = window.WPISSearchAlert;
	if ( ! config ) {
		return;
	}
	var i18n = config.i18n || {};

	document.querySelectorAll( '[data-wpis-search-alert]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			submit( form );
		} );
	} );

	function value( form, name ) {
		var field = form.elements[ name ];
		return field && typeof field.value === 'string' ? field.value.trim() : '';
	}

	function numberOrNull( raw ) {
		var n = parseInt( String( raw ).replace( /[^\d]/g, '' ), 10 );
		return isNaN( n ) || n <= 0 ? null : n;
	}

	function zipsOf( form ) {
		var zips = [];
		form.querySelectorAll( 'input[name="cities[]"]:checked' ).forEach( function ( box ) {
			( box.getAttribute( 'data-zips' ) || '' ).split( ',' ).forEach( function ( zip ) {
				if ( zip ) {
					zips.push( zip );
				}
			} );
		} );
		value( form, 'zips' ).split( /[\s,;]+/ ).forEach( function ( zip ) {
			zip = zip.replace( /\D/g, '' );
			if ( zip ) {
				zips.push( zip );
			}
		} );
		return zips
			.filter( function ( zip, index ) {
				return zips.indexOf( zip ) === index;
			} )
			.slice( 0, 25 )
			.map( Number );
	}

	function setState( form, state, message ) {
		var error = form.querySelector( '[data-wpis-search-alert-error]' );
		var status = form.querySelector( '[data-wpis-search-alert-status]' );
		var button = form.querySelector( 'button[type="submit"]' );

		form.classList.toggle( 'is-sending', state === 'sending' );
		if ( button ) {
			if ( ! button.dataset.label ) {
				button.dataset.label = button.textContent;
			}
			button.disabled = state === 'sending';
			button.textContent = state === 'sending' ? i18n.sending : button.dataset.label;
		}
		if ( error ) {
			error.textContent = state === 'error' ? message || i18n.error : '';
		}
		if ( status ) {
			status.hidden = state !== 'success';
			status.textContent = state === 'success' ? i18n.success : '';
		}
	}

	function submit( form ) {
		if ( form.classList.contains( 'is-sending' ) ) {
			return;
		}

		if ( ! form.checkValidity() ) {
			form.reportValidity();
			setState( form, 'error', i18n.missing );
			return;
		}

		var purpose = form.querySelector( 'input[name="purpose"]:checked' );
		var listId = form.getAttribute( 'data-list-id' ) || '';

		var payload = {
			source: 'searchForm',
			url: window.location.href,
			gender: value( form, 'gender' ) || null,
			firstname: value( form, 'firstname' ),
			lastname: value( form, 'lastname' ),
			email: value( form, 'email' ),
			phone: value( form, 'phone' ),
			comment: value( form, 'comment' ),
			agreement: !! ( form.elements.agreement && form.elements.agreement.checked ),
			search: {
				purpose: purpose ? purpose.value : '',
				category: value( form, 'category' ) || null,
				priceRange: [ numberOrNull( value( form, 'priceMin' ) ), numberOrNull( value( form, 'priceMax' ) ) ],
				rooms: value( form, 'rooms' ) || null,
				zips: zipsOf( form ),
				areaMin: numberOrNull( value( form, 'areaMin' ) ),
				areaMax: numberOrNull( value( form, 'areaMax' ) ),
			},
			website: value( form, 'website' ),
			_wpis_ts: value( form, '_wpis_ts' ),
			_wpis_sig: value( form, '_wpis_sig' ),
		};
		if ( listId && listId !== '-1' ) {
			payload.listId = listId;
		}

		setState( form, 'sending' );

		fetch( config.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
			body: JSON.stringify( payload ),
		} )
			.then( function ( response ) {
				return response.json().catch( function () {
					return { success: false };
				} );
			} )
			.then( function ( data ) {
				if ( data && data.success === true ) {
					setState( form, 'success' );
					form.querySelectorAll( '.form-group, .wpis-form-section-title' ).forEach( function ( el ) {
						el.hidden = true;
					} );
					var status = form.querySelector( '[data-wpis-search-alert-status]' );
					if ( status ) {
						status.setAttribute( 'tabindex', '-1' );
						status.focus();
					}
					return;
				}
				setState( form, 'error', data && data.message ? data.message : i18n.error );
			} )
			.catch( function () {
				setState( form, 'error', i18n.error );
			} );
	}
} )();
