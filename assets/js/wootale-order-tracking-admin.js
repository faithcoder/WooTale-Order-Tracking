( function () {
	'use strict';

	var root = document.querySelector( '.wootale-builder' );

	if ( ! root ) {
		return;
	}

	var form = root.querySelector( '.wootale-builder__form' );
	var preview = root.querySelector( '.wootale-builder-preview' );
	var previewButton = root.querySelector( '.wootale-builder__preview-btn' );
	var tabs = root.querySelectorAll( '.wootale-builder__tab' );
	var panels = root.querySelectorAll( '.wootale-builder__tab-panel' );

	var setActiveTab = function ( target ) {
		tabs.forEach( function ( tab ) {
			var isActive = tab.getAttribute( 'data-tab-target' ) === target;
			tab.classList.toggle( 'is-active', isActive );
			tab.setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
		} );

		panels.forEach( function ( panel ) {
			var isActive = panel.getAttribute( 'data-tab-panel' ) === target;
			panel.classList.toggle( 'is-active', isActive );
			panel.hidden = ! isActive;
		} );
	};

	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			setActiveTab( tab.getAttribute( 'data-tab-target' ) );
		} );
	} );

	root.querySelectorAll( '.wootale-builder__media-button' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var input = button.parentElement ? button.parentElement.querySelector( 'input[type="url"]' ) : null;

			if ( ! input || ! window.wp || ! window.wp.media ) {
				return;
			}

			var frame = window.wp.media( {
				title: 'Select icon or image',
				button: { text: 'Use this image' },
				multiple: false
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				input.value = attachment.url || '';
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );

			frame.open();
		} );
	} );

	if ( previewButton && preview ) {
		previewButton.addEventListener( 'click', function () {
			preview.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		} );
	}

	if ( ! form || ! preview ) {
		return;
	}

	var setPreviewText = function ( selector, value ) {
		var element = preview.querySelector( selector );

		if ( element ) {
			element.textContent = value;
		}
	};

	var setPreviewVisibility = function ( selector, isVisible ) {
		var elements = preview.querySelectorAll( selector );

		elements.forEach( function ( element ) {
			element.hidden = ! isVisible;
		} );
	};

	var updatePreview = function () {
		var data = new FormData( form );
		var primary = data.get( 'wootale_order_tracking_settings[design][primary_color]' ) || '#2563eb';
		var success = data.get( 'wootale_order_tracking_settings[design][success_color]' ) || '#16b364';
		var radius = data.get( 'wootale_order_tracking_settings[design][border_radius]' ) || '18';
		var layout = data.get( 'wootale_order_tracking_settings[design][layout_style]' ) || 'modern-card';
		var fontSize = data.get( 'wootale_order_tracking_settings[design][font_size]' ) || 'medium';
		var cardShadow = data.get( 'wootale_order_tracking_settings[design][card_shadow]' ) || 'medium';
		var iconStyle = data.get( 'wootale_order_tracking_settings[info_cards][icon_style]' ) || 'outline';
		var supportText = data.get( 'wootale_order_tracking_settings[support][support_text]' ) || 'Tracking updates will appear here as your order moves through each stage.';
		var supportLinkText = data.get( 'wootale_order_tracking_settings[support][support_link_text]' ) || 'Contact Support';
		preview.style.setProperty( '--preview-primary', primary );
		preview.style.setProperty( '--preview-success', success );
		preview.style.setProperty( '--preview-radius', radius + 'px' );
		preview.setAttribute( 'data-layout-style', layout );
		preview.setAttribute( 'data-font-size', fontSize );
		preview.setAttribute( 'data-card-shadow', cardShadow );
		preview.setAttribute( 'data-icon-style', iconStyle );

		setPreviewText( '.wootale-builder-preview__support-text', supportText );
		setPreviewText( '.wootale-builder-preview__support-link', supportLinkText );
		setPreviewVisibility( '.wootale-builder-preview__support-link', !! supportLinkText && !! data.get( 'wootale_order_tracking_settings[general][show_support_button]' ) );

		var processingLabel = data.get( 'wootale_order_tracking_settings[steps][processing][label]' ) || 'Processing';
		setPreviewText( '.wootale-builder-preview__pill.is-success', processingLabel );

		var previewSteps = preview.querySelectorAll( '.wootale-builder-preview__step span:last-child' );
		var stepKeys = [ 'pending', 'processing', 'packed', 'shipped', 'out-for-delivery', 'completed' ];

		previewSteps.forEach( function ( node, index ) {
			var key = stepKeys[ index ];
			var enabled = data.get( 'wootale_order_tracking_settings[steps][' + key + '][enabled]' );
			var label = data.get( 'wootale_order_tracking_settings[steps][' + key + '][label]' ) || node.textContent;
			var step = node.closest( '.wootale-builder-preview__step' );

			node.textContent = label;

			if ( step ) {
				step.style.display = enabled ? '' : 'none';
			}
		} );

		var cardValues = {
			order_date: { label: 'Order Date', value: 'June 26, 2026' },
			current_status: { label: 'Current Status', value: processingLabel },
			payment_method: { label: 'Payment Method', value: 'Cash on delivery' },
			billing_email: { label: 'Billing Email', value: 'customer@example.com' }
		};
		var visibleCards = 0;

		preview.querySelectorAll( '[data-preview-card-index]' ).forEach( function ( card ) {
			var index = card.getAttribute( 'data-preview-card-index' );
			var enabled = !! data.get( 'wootale_order_tracking_settings[info_cards][cards][' + index + '][enabled]' );
			var type = data.get( 'wootale_order_tracking_settings[info_cards][cards][' + index + '][type]' ) || 'order_date';
			var label = data.get( 'wootale_order_tracking_settings[info_cards][cards][' + index + '][label]' ) || ( cardValues[ type ] ? cardValues[ type ].label : 'Order Date' );
			var imageUrl = data.get( 'wootale_order_tracking_settings[info_cards][cards][' + index + '][image_url]' ) || '';
			var title = card.querySelector( 'strong' );
			var value = card.querySelector( 'span' );
			var image = card.querySelector( '.wootale-builder-preview__mini-card-image' );

			card.setAttribute( 'data-preview-card-type', type );

			if ( title ) {
				title.textContent = label;
			}

			if ( value ) {
				value.textContent = cardValues[ type ] ? cardValues[ type ].value : cardValues.order_date.value;
			}

			if ( imageUrl && ! image ) {
				image = document.createElement( 'img' );
				image.className = 'wootale-builder-preview__mini-card-image';
				image.alt = '';
				card.insertBefore( image, card.firstChild );
			}

			if ( image ) {
				image.hidden = ! imageUrl;
				image.src = imageUrl;
			}

			card.hidden = ! enabled;

			if ( enabled ) {
				visibleCards += 1;
			}
		} );
		setPreviewVisibility( '[data-preview-block="order-summary"]', !! data.get( 'wootale_order_tracking_settings[general][show_order_summary]' ) );
		var showShippingAddress = !! data.get( 'wootale_order_tracking_settings[general][show_shipping_address]' );
		var showContactEmail = !! data.get( 'wootale_order_tracking_settings[general][show_contact_email]' );
		var showContactPhone = !! data.get( 'wootale_order_tracking_settings[general][show_contact_phone]' );
		setPreviewVisibility( '[data-preview-block="shipping-address"]', showShippingAddress );
		setPreviewVisibility( '[data-preview-contact="email"]', !! data.get( 'wootale_order_tracking_settings[general][show_contact_email]' ) );
		setPreviewVisibility( '[data-preview-contact="phone"]', !! data.get( 'wootale_order_tracking_settings[general][show_contact_phone]' ) );
		setPreviewVisibility( '[data-preview-block="contact-details"]', showShippingAddress && ( showContactEmail || showContactPhone ) );
		setPreviewVisibility( '[data-preview-block="order-notes"]', !! data.get( 'wootale_order_tracking_settings[general][show_order_notes]' ) );
		setPreviewVisibility( '[data-preview-block="support-message"]', !! data.get( 'wootale_order_tracking_settings[general][show_support_message]' ) );
		setPreviewVisibility( '[data-preview-block="status-pill"]', !! data.get( 'wootale_order_tracking_settings[general][show_status_pill]' ) );
		setPreviewVisibility( '[data-preview-block="invoice-button"]', !! data.get( 'wootale_order_tracking_settings[general][show_invoice_button]' ) );

		var infoCardsBlock = preview.querySelector( '[data-preview-block="info-cards"]' );

		if ( infoCardsBlock ) {
			infoCardsBlock.style.setProperty( '--preview-info-columns', Math.max( 1, Math.min( 4, visibleCards ) ) );
		}

		setPreviewVisibility( '[data-preview-block="info-cards"]', visibleCards > 0 );
		preview.classList.toggle( 'is-disabled', ! data.get( 'wootale_order_tracking_settings[general][enable_enhanced_ui]' ) );

		root.querySelectorAll( '.wootale-builder__range input[type="range"]' ).forEach( function ( range ) {
			var output = range.parentElement ? range.parentElement.querySelector( 'output' ) : null;

			if ( output ) {
				output.textContent = range.value + 'px';
			}
		} );
	};

	form.addEventListener( 'input', updatePreview );
	form.addEventListener( 'change', updatePreview );
	updatePreview();
}() );
