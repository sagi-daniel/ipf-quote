/**
 * IPF Ajánlatkérő – progressive enhancement for the quote form.
 * Vanilla JS, no dependencies. The server is the source of truth for validation.
 */
( function () {
	'use strict';

	const UNKNOWN = 'unknown';

	function init( form ) {
		const config = JSON.parse( form.dataset.ipfConfig || '{}' );
		const section = form.closest( '.ipf-quote' );
		const summary = form.querySelector( '.ipf-quote__summary' );
		const success = section.querySelector( '.ipf-quote__success' );
		const submit = form.querySelector( '.ipf-quote__submit' );
		const submitLabel = submit.textContent;
		const sticky = document.querySelector( '.ipf-quote-sticky[href="#' + section.id + '"]' );
		let busy = false;

		// Hide the mobile sticky CTA while the form itself is visible.
		if ( sticky && 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				sticky.classList.toggle( 'is-hidden', entries[ 0 ].isIntersecting );
			} ).observe( section );
		}

		// Hand film hint: visible without JS, with JS only when "manual" is chosen.
		const manualHint = form.querySelector( '[data-ipf-manual]' );
		if ( manualHint ) {
			const syncManual = function () {
				manualHint.hidden = 'manual' !== value( 'wrapping' );
			};
			form.querySelectorAll( 'input[name="wrapping"]' ).forEach( function ( radio ) {
				radio.addEventListener( 'change', syncManual );
			} );
			syncManual();
		}

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			if ( busy ) {
				return; // Double submit guard.
			}

			clearErrors();
			const clientErrors = precheck();
			if ( Object.keys( clientErrors ).length ) {
				showErrors( clientErrors, config.messages.summary );
				return;
			}

			setBusy( true );
			fetch( config.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': config.restNonce },
				body: new FormData( form ),
			} )
				.then( function ( response ) {
					return response
						.json()
						.catch( function () {
							return {};
						} )
						.then( function ( body ) {
							return { status: response.status, body: body };
						} );
				} )
				.then( function ( result ) {
					if ( 201 === result.status && result.body.ref ) {
						onSuccess( result.body );
					} else if ( 200 === result.status ) {
						// Honeypot path: generic thank you, no reference, no event.
						onSuccess( { message: config.messages.thanks } );
					} else if ( 422 === result.status && result.body.errors ) {
						showErrors( result.body.errors, result.body.message );
					} else {
						showSummary( ( result.body && result.body.message ) || config.messages.network );
					}
				} )
				.catch( function () {
					showSummary( config.messages.network ); // Network error: data stays in the form.
				} )
				.finally( function () {
					setBusy( false );
				} );
		} );

		// Client-side pre-check mirrors the required rules; the server decides.
		function precheck() {
			const errors = {};
			form.querySelectorAll( '[required]' ).forEach( function ( field ) {
				const name = field.name;
				if ( errors[ name ] ) {
					return;
				}
				const empty =
					'radio' === field.type
						? ! form.querySelector( 'input[name="' + name + '"]:checked' )
						: 'checkbox' === field.type
						? ! field.checked
						: '' === field.value.trim();
				if ( empty ) {
					errors[ name ] = config.messages[ name ];
				}
			} );
			const email = form.elements.email;
			if ( email && ! errors.email && email.value && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email.value.trim() ) ) {
				errors.email = config.messages.email_invalid;
			}
			return errors;
		}

		function fieldWrap( name ) {
			return form.querySelector( '[data-field="' + name + '"]' );
		}

		function showErrors( errors, message ) {
			let first = null;
			Object.keys( errors ).forEach( function ( name ) {
				const wrap = fieldWrap( name );
				if ( ! wrap ) {
					return;
				}
				const error = wrap.querySelector( '.ipf-quote__error' );
				error.textContent = errors[ name ];
				error.hidden = false;
				wrap.classList.add( 'has-error' );
				wrap.querySelectorAll( 'input, select' ).forEach( function ( input ) {
					input.setAttribute( 'aria-invalid', 'true' );
					const ids = ( input.getAttribute( 'aria-describedby' ) || '' ).split( ' ' ).filter( Boolean );
					if ( ids.indexOf( error.id ) === -1 ) {
						ids.push( error.id );
					}
					input.setAttribute( 'aria-describedby', ids.join( ' ' ) );
				} );
				first = first || wrap.querySelector( 'input, select' );
			} );
			showSummary( message, false );
			if ( first ) {
				first.focus();
			} else {
				summary.focus();
			}
		}

		function showSummary( message, focus ) {
			summary.textContent = message;
			summary.hidden = false;
			if ( false !== focus ) {
				summary.focus();
			}
		}

		function clearErrors() {
			summary.hidden = true;
			summary.textContent = '';
			form.querySelectorAll( '.has-error' ).forEach( function ( wrap ) {
				wrap.classList.remove( 'has-error' );
				const error = wrap.querySelector( '.ipf-quote__error' );
				error.hidden = true;
				error.textContent = '';
				wrap.querySelectorAll( '[aria-invalid]' ).forEach( function ( input ) {
					input.removeAttribute( 'aria-invalid' );
					const ids = ( input.getAttribute( 'aria-describedby' ) || '' )
						.split( ' ' )
						.filter( function ( id ) {
							return id && id !== error.id;
						} );
					if ( ids.length ) {
						input.setAttribute( 'aria-describedby', ids.join( ' ' ) );
					} else {
						input.removeAttribute( 'aria-describedby' );
					}
				} );
			} );
		}

		function setBusy( state ) {
			busy = state;
			submit.disabled = state;
			submit.setAttribute( 'aria-busy', state ? 'true' : 'false' );
			submit.textContent = state ? config.sending : submitLabel;
		}

		function value( name ) {
			const field = form.elements[ name ];
			return field ? field.value : '';
		}

		function onSuccess( body ) {
			form.hidden = true;
			success.textContent = body.message || '';
			success.hidden = false;
			success.focus();
			if ( sticky ) {
				sticky.classList.add( 'is-hidden' );
			}
			if ( body.ref ) {
				pushEvent( body.ref );
			}
		}

		// Analytics event: only after a 201 from the server, no personal data.
		function pushEvent( ref ) {
			const pallets = value( 'pallets' );
			const wrapping = value( 'wrapping' );
			const load = value( 'load' );
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push( {
				event: 'quote_request_submitted',
				quote_ref: ref,
				product_name: config.product,
				product_variant: value( 'variant' ) || 'none',
				pallet_volume_band: pallets,
				wrapping_method: wrapping,
				load_type: load || 'not_provided',
				spec_known: [ pallets, wrapping, load ].indexOf( UNKNOWN ) === -1,
				form_location: 'product_page_inline',
			} );
		}
	}

	document.querySelectorAll( '.ipf-quote__form' ).forEach( init );
} )();
