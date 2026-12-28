/**
 * Order Status Rules for WooCommerce - Admin JS
 *
 * @version 4.0.0
 * @since   3.9.3
 *
 * @author WPFactory
 */

jQuery( function ( $ ) {
	// "Select all" and "Deselect all" buttons.
	$( '.alg-wc-osr-select-all' ).on( 'click', function ( event ) {
		event.preventDefault();
		$( this ).closest( 'td' ).find( 'select.chosen_select option' ).prop( 'selected', true ).end().find( 'select.chosen_select' ).trigger( 'change' );
	} );
	$( '.alg-wc-osr-deselect-all' ).on( 'click', function ( event ) {
		event.preventDefault();
		$( this ).closest( 'td' ).find( 'select.chosen_select' ).val( [] ).trigger( 'change' );
	} );

	// On a phone the tabs are one row to swipe: show the open tab.
	$( '.alg-wc-osr-header__tabs, .alg-wc-osr-header__subtabs' ).each( function () {
		var current = $( this ).find( '.current' )[ 0 ], a, b;
		if ( current && this.scrollWidth > this.clientWidth ) {
			a = this.getBoundingClientRect();
			b = current.getBoundingClientRect();
			this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
		}
	} );

	// Matching orders.
	$( '.alg-wc-osr-preview' ).on( 'click', function () {
		var button = $( this ), result = button.closest( 'td' ).find( '.alg-wc-osr-preview-result' );
		button.prop( 'disabled', true );
		result.text( button.data( 'loading' ) );
		$.post( window.ajaxurl, {
			action: 'alg_wc_order_status_rules_preview',
			nonce: button.data( 'nonce' ),
			rule_id: button.data( 'rule' )
		} ).done( function ( response ) {
			if ( response && response.success ) {
				result.html( response.data );
			} else {
				result.text( button.data( 'error' ) );
			}
		} ).fail( function () {
			result.text( button.data( 'error' ) );
		} ).always( function () {
			button.prop( 'disabled', false );
		} );
	} );
} );
