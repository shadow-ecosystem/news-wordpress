( function () {
	'use strict';

	var CAROUSEL_MEDIA = '(max-width: 875px)';

	function initVideoBentoCarousel( root ) {
		var viewport = root.querySelector( '.vg-viewport' );
		var track = root.querySelector( '.vg-track' );
		var pagination = root.querySelector( '.vg-pagination' );

		if ( ! viewport || ! track ) {
			return;
		}

		var slides = Array.prototype.slice.call( track.children );
		var totalSlides = slides.length;
		if ( totalSlides === 0 ) {
			return;
		}

		var currentIndex = 0;
		var maxIndex = Math.max( 0, totalSlides - 1 );
		var stepSize = 0;
		var maxScroll = 0;
		var lastDotCount = -1;

		function isCarouselActive() {
			return window.matchMedia( CAROUSEL_MEDIA ).matches;
		}

		function updateDots() {
			if ( ! pagination ) {
				return;
			}
			var dots = pagination.querySelectorAll( '.vg-dot' );
			for ( var i = 0; i < dots.length; i++ ) {
				var active = i === currentIndex;
				dots[ i ].classList.toggle( 'is-active', active );
				dots[ i ].setAttribute( 'aria-current', active ? 'true' : 'false' );
			}
		}

		function applyTransform( animate ) {
			if ( ! isCarouselActive() ) {
				track.style.transition = '';
				track.style.transform = '';
				return;
			}

			if ( ! animate ) {
				track.style.transition = 'none';
			} else {
				track.style.transition = '';
			}

			var offset = currentIndex >= maxIndex
				? maxScroll
				: Math.min( currentIndex * stepSize, maxScroll );

			track.style.transform = 'translate3d(' + ( -offset ) + 'px, 0, 0)';

			if ( ! animate ) {
				void track.offsetWidth;
				track.style.transition = '';
			}

			updateDots();
		}

		function buildDots( count ) {
			if ( ! pagination ) {
				return;
			}
			if ( count <= 1 || ! isCarouselActive() ) {
				pagination.innerHTML = '';
				pagination.classList.add( 'is-hidden' );
				lastDotCount = -1;
				return;
			}
			if ( count === lastDotCount ) {
				return;
			}
			lastDotCount = count;
			pagination.classList.remove( 'is-hidden' );
			pagination.innerHTML = '';

			for ( var i = 0; i < count; i++ ) {
				( function ( idx ) {
					var dot = document.createElement( 'button' );
					dot.type = 'button';
					dot.className = 'vg-dot' + ( idx === currentIndex ? ' is-active' : '' );
					dot.setAttribute( 'aria-label', 'Go to slide ' + ( idx + 1 ) );
					dot.setAttribute( 'aria-current', idx === currentIndex ? 'true' : 'false' );
					dot.addEventListener( 'click', function () {
						goTo( idx );
					} );
					pagination.appendChild( dot );
				}( i ) );
			}
		}

		function measure( animate ) {
			if ( ! isCarouselActive() ) {
				buildDots( 0 );
				track.style.transition = '';
				track.style.transform = '';
				return;
			}

			maxIndex = Math.max( 0, totalSlides - 1 );
			if ( currentIndex > maxIndex ) {
				currentIndex = maxIndex;
			}

			var firstSlide = slides[ 0 ];
			var lastSlide = slides[ totalSlides - 1 ];
			var slideWidth = firstSlide.getBoundingClientRect().width;
			var marginRight = parseFloat( window.getComputedStyle( firstSlide ).marginRight ) || 16;
			stepSize = slideWidth + marginRight;

			var totalTrackWidth = lastSlide.offsetLeft + lastSlide.offsetWidth;
			maxScroll = Math.max( 0, totalTrackWidth - viewport.clientWidth );

			buildDots( totalSlides );
			applyTransform( Boolean( animate ) );
		}

		function goTo( targetIndex ) {
			var clamped = Math.max( 0, Math.min( maxIndex, targetIndex ) );
			currentIndex = clamped;
			applyTransform( true );
		}

		viewport.addEventListener( 'scroll', function () {
			if ( viewport.scrollLeft !== 0 ) {
				viewport.scrollLeft = 0;
			}
		} );

		track.addEventListener( 'focusin', function ( event ) {
			if ( ! isCarouselActive() ) {
				return;
			}
			var slideEl = event.target && event.target.closest ? event.target.closest( '.vg-slide' ) : null;
			if ( ! slideEl ) {
				return;
			}
			var slideIdx = slides.indexOf( slideEl );
			if ( slideIdx !== -1 ) {
				goTo( slideIdx );
			}
			if ( viewport.scrollLeft !== 0 ) {
				viewport.scrollLeft = 0;
			}
		} );

		var touchStartX = 0;
		var touchStartY = 0;
		var isTrackingTouch = false;

		viewport.addEventListener(
			'touchstart',
			function ( event ) {
				if ( ! isCarouselActive() || ! event.touches || event.touches.length !== 1 ) {
					return;
				}
				touchStartX = event.touches[ 0 ].clientX;
				touchStartY = event.touches[ 0 ].clientY;
				isTrackingTouch = true;
			},
			{ passive: true }
		);

		viewport.addEventListener(
			'touchend',
			function ( event ) {
				if ( ! isTrackingTouch || ! event.changedTouches || event.changedTouches.length === 0 ) {
					return;
				}
				isTrackingTouch = false;
				var dx = event.changedTouches[ 0 ].clientX - touchStartX;
				var dy = event.changedTouches[ 0 ].clientY - touchStartY;
				if ( Math.abs( dx ) > 35 && Math.abs( dx ) > Math.abs( dy ) ) {
					if ( dx < 0 ) {
						goTo( currentIndex + 1 );
					} else {
						goTo( currentIndex - 1 );
					}
				}
			},
			{ passive: true }
		);

		var resizeTimer = 0;
		function scheduleMeasure() {
			window.clearTimeout( resizeTimer );
			resizeTimer = window.setTimeout( function () {
				measure( false );
			}, 60 );
		}

		if ( typeof ResizeObserver === 'function' ) {
			var observer = new ResizeObserver( scheduleMeasure );
			observer.observe( viewport );
		} else {
			window.addEventListener( 'resize', scheduleMeasure );
		}

		measure( false );
	}

	function initAllVideoBentoCarousels() {
		var carousels = document.querySelectorAll( '[data-vg-carousel]' );
		for ( var i = 0; i < carousels.length; i++ ) {
			initVideoBentoCarousel( carousels[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAllVideoBentoCarousels );
	} else {
		initAllVideoBentoCarousels();
	}
}() );
