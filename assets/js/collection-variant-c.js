( function () {
	'use strict';

	function getLayoutMetrics() {
		if ( window.matchMedia( '(min-width: 1264px)' ).matches ) {
			return { slidesPerView: 4.4, gap: 24 };
		}
		if ( window.matchMedia( '(min-width: 834px)' ).matches ) {
			return { slidesPerView: 3.4, gap: 24 };
		}
		return { slidesPerView: 1.2, gap: 16 };
	}

	function initVideoCarousel( root ) {
		var viewport = root.querySelector( '.vc-viewport' );
		var track = root.querySelector( '.vc-track' );
		var prevBtn = root.querySelector( '.vc-nav-prev' );
		var nextBtn = root.querySelector( '.vc-nav-next' );
		var pagination = root.querySelector( '.vc-pagination' );

		if ( ! viewport || ! track ) {
			return;
		}

		var slides = Array.prototype.slice.call( track.children );
		var totalSlides = slides.length;
		if ( totalSlides === 0 ) {
			return;
		}

		var currentIndex = 0;
		var maxIndex = 0;
		var stepSize = 0;
		var maxScroll = 0;
		var lastDotCount = -1;

		function updateControls() {
			if ( prevBtn ) {
				var isStart = currentIndex <= 0;
				prevBtn.disabled = isStart;
				prevBtn.setAttribute( 'aria-disabled', isStart ? 'true' : 'false' );
				prevBtn.classList.toggle( 'is-disabled', isStart );
			}

			if ( nextBtn ) {
				var isEnd = currentIndex >= maxIndex;
				nextBtn.disabled = isEnd;
				nextBtn.setAttribute( 'aria-disabled', isEnd ? 'true' : 'false' );
				nextBtn.classList.toggle( 'is-disabled', isEnd );
			}

			if ( pagination ) {
				var dots = pagination.querySelectorAll( '.vc-dot' );
				for ( var i = 0; i < dots.length; i++ ) {
					var active = i === currentIndex;
					dots[ i ].classList.toggle( 'is-active', active );
					dots[ i ].setAttribute( 'aria-current', active ? 'true' : 'false' );
				}
			}
		}

		function applyTransform( animate ) {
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
				// Force reflow before restoring transition for subsequent interactions.
				void track.offsetWidth;
				track.style.transition = '';
			}

			updateControls();
		}

		function buildDots( count ) {
			if ( ! pagination ) {
				return;
			}
			if ( count <= 1 ) {
				pagination.innerHTML = '';
				pagination.classList.add( 'is-hidden' );
				lastDotCount = count;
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
					dot.className = 'vc-dot' + ( idx === currentIndex ? ' is-active' : '' );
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
			var metrics = getLayoutMetrics();
			var fullVisible = Math.floor( metrics.slidesPerView );
			maxIndex = Math.max( 0, totalSlides - fullVisible );
			if ( currentIndex > maxIndex ) {
				currentIndex = maxIndex;
			}

			var firstSlide = slides[ 0 ];
			var lastSlide = slides[ totalSlides - 1 ];
			var slideWidth = firstSlide.getBoundingClientRect().width;
			stepSize = slideWidth + metrics.gap;

			var padRight = parseFloat( window.getComputedStyle( track ).paddingRight ) || 0;
			var totalTrackWidth = lastSlide.offsetLeft + lastSlide.offsetWidth + padRight;
			maxScroll = Math.max( 0, totalTrackWidth - viewport.clientWidth );

			buildDots( maxIndex + 1 );
			applyTransform( Boolean( animate ) );
		}

		function goTo( targetIndex ) {
			var clamped = Math.max( 0, Math.min( maxIndex, targetIndex ) );
			if ( clamped === currentIndex ) {
				applyTransform( true );
				return;
			}
			currentIndex = clamped;
			applyTransform( true );
		}

		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				goTo( currentIndex - 1 );
			} );
		}

		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				goTo( currentIndex + 1 );
			} );
		}

		// Prevent native horizontal scroll inside overflow:hidden viewport on keyboard focus / scrollIntoView.
		viewport.addEventListener( 'scroll', function () {
			if ( viewport.scrollLeft !== 0 ) {
				viewport.scrollLeft = 0;
			}
		} );

		track.addEventListener( 'focusin', function ( event ) {
			var slideEl = event.target && event.target.closest ? event.target.closest( '.vc-slide' ) : null;
			if ( ! slideEl ) {
				return;
			}
			var slideIdx = slides.indexOf( slideEl );
			if ( slideIdx === -1 ) {
				return;
			}
			var fullVisible = Math.floor( getLayoutMetrics().slidesPerView );
			if ( slideIdx < currentIndex ) {
				goTo( slideIdx );
			} else if ( slideIdx >= currentIndex + fullVisible ) {
				goTo( slideIdx - fullVisible + 1 );
			}
			if ( viewport.scrollLeft !== 0 ) {
				viewport.scrollLeft = 0;
			}
			window.requestAnimationFrame( function () {
				if ( viewport.scrollLeft !== 0 ) {
					viewport.scrollLeft = 0;
				}
			} );
		} );

		// Touch swipe navigation on mobile & tablet.
		var touchStartX = 0;
		var touchStartY = 0;
		var isTrackingTouch = false;

		viewport.addEventListener(
			'touchstart',
			function ( event ) {
				if ( ! event.touches || event.touches.length !== 1 ) {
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

	function initAllCarousels() {
		var carousels = document.querySelectorAll( '[data-vc-carousel]' );
		for ( var i = 0; i < carousels.length; i++ ) {
			initVideoCarousel( carousels[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAllCarousels );
	} else {
		initAllCarousels();
	}
}() );
