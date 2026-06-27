( function () {
	'use strict';

	var trackers = document.querySelectorAll( '.wootale-order-tracking' );

	if ( ! trackers.length ) {
		return;
	}

	var revealTracker = function ( tracker ) {
		window.requestAnimationFrame( function () {
			tracker.classList.add( 'is-loaded' );
		} );

		var wrap = tracker.querySelector( '.wootale-order-tracking__tracker-wrap' );
		var currentStep = tracker.querySelector( '.wootale-order-tracking__step.is-current' );

		if ( wrap && currentStep && wrap.scrollWidth > wrap.clientWidth ) {
			var offsetLeft = currentStep.offsetLeft - Math.max( 24, ( wrap.clientWidth - currentStep.clientWidth ) / 2 );

			wrap.scrollTo(
				{
					left: Math.max( 0, offsetLeft ),
					behavior: 'smooth',
				}
			);

			tracker.classList.add( 'has-scrollable-tracker' );
		}
	};

	trackers.forEach( revealTracker );
}() );
