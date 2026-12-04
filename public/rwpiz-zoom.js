/**
 * Reinvent Image Zoom: hover zoom (inside the image or a round lens) and touch-and-hold zoom on phones.
 *
 * The zoom is placed from the image's position when the pointer arrives and on every move, so admin
 * bars, sticky headers, tabs and sliders don't offset it. It shows the full-size file when it has one.
 */
( function () {
	'use strict';

	var cfg = window.rwpizConfig || {};
	var MIN_SIZE = 120;
	var HOLD_MS = 280;
	var MOVE_TOLERANCE = 10;
	var GALLERY = '.wp-block-gallery, .gallery, .tiled-gallery';
	var PRODUCT = '.woocommerce-product-gallery__image img, .wp-block-woocommerce-product-image-gallery img, .wc-block-product-gallery-large-image img, .wp-block-woocommerce-product-gallery-large-image img';
	var IMAGE_FILE = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;

	var level = Math.max( 1.5, Math.min( 4, parseFloat( cfg.level ) || 2.5 ) );
	var lensStyle = 'lens' === cfg.style;
	var sources = typeof WeakMap === 'function' ? new WeakMap() : null;

	var active = null; // { img, el, src, x, y, touch }
	var suppressed = null; // Image clicked: no zoom again until the pointer leaves it.
	var hold = null; // { img, timer, x, y }

	/**
	 * Whether an image gets the zoom with the current settings, and why ("product", "gallery", "image").
	 *
	 * @param {Element} img Image element.
	 * @return {string} Kind, or '' when it doesn't zoom.
	 */
	function kind( img ) {
		if ( ! img || 'IMG' !== img.tagName ) {
			return '';
		}
		if ( img.closest( '.no-zoom' ) || img.closest( '.rwpiz-zoom' ) ) {
			return '';
		}
		if ( 'marked' === cfg.which && ! img.closest( '.reinvent-zoom' ) ) {
			return '';
		}
		if ( img.matches( PRODUCT ) ) {
			return cfg.woocommerce ? 'product' : '';
		}
		if ( img.closest( GALLERY ) ) {
			return cfg.galleries && ( img.hasAttribute( 'data-rwpiz-full' ) || source( img ) ) ? 'gallery' : '';
		}
		if ( img.hasAttribute( 'data-rwpiz-full' ) || img.closest( '.reinvent-zoom' ) ) {
			return cfg.images ? 'image' : '';
		}
		return '';
	}

	/**
	 * Whether the image is shown big enough to be worth zooming.
	 *
	 * @param {Element} img Image element.
	 * @return {boolean} True when both sides are at least MIN_SIZE.
	 */
	function bigEnough( img ) {
		var r = img.getBoundingClientRect();
		return r.width >= MIN_SIZE && r.height >= MIN_SIZE;
	}

	/**
	 * Largest file in the image's srcset.
	 *
	 * @param {Element} img Image element.
	 * @return {string} URL, or ''.
	 */
	function largestSrcset( img ) {
		var best = '';
		var bestW = 0;
		( img.getAttribute( 'srcset' ) || '' ).split( ',' ).forEach( function ( part ) {
			var bits = part.trim().split( /\s+/ );
			var w = parseInt( ( bits[ 1 ] || '' ).replace( /w$/, '' ), 10 ) || 0;
			if ( bits[ 0 ] && w > bestW ) {
				best = bits[ 0 ];
				bestW = w;
			}
		} );
		return best;
	}

	/**
	 * The best file to zoom into: the full-size file when the page says which, else WooCommerce's large image,
	 * the image file a link points to, the largest srcset file, or the shown file.
	 *
	 * @param {Element} img Image element.
	 * @return {{url:string,w:number,h:number}} Source; w and h are 0 when not known yet.
	 */
	function source( img ) {
		var cached = sources && sources.get( img );
		if ( cached ) {
			return cached;
		}
		var link = img.closest( 'a[href]' );
		var src = { url: '', w: 0, h: 0 };
		if ( img.getAttribute( 'data-rwpiz-full' ) ) {
			src = { url: img.getAttribute( 'data-rwpiz-full' ), w: +img.getAttribute( 'data-rwpiz-w' ) || 0, h: +img.getAttribute( 'data-rwpiz-h' ) || 0 };
		} else if ( img.getAttribute( 'data-large_image' ) ) {
			src = { url: img.getAttribute( 'data-large_image' ), w: +img.getAttribute( 'data-large_image_width' ) || 0, h: +img.getAttribute( 'data-large_image_height' ) || 0 };
		} else if ( link && IMAGE_FILE.test( link.getAttribute( 'href' ) ) ) {
			src.url = link.href;
		} else {
			src.url = largestSrcset( img ) || img.currentSrc || img.src;
		}
		if ( sources && src.url ) {
			sources.set( img, src );
		}
		return src.url ? src : null;
	}

	/**
	 * A CSS url() value.
	 *
	 * @param {string} url URL.
	 * @return {string} CSS.
	 */
	function cssUrl( url ) {
		return 'url("' + String( url ).replace( /["\\\n\r]/g, encodeURIComponent ) + '")';
	}

	/**
	 * Start zooming an image.
	 *
	 * @param {Element} img   Image element.
	 * @param {boolean} touch Started by touch.
	 * @return {void}
	 */
	function start( img, touch ) {
		stop();
		var src = source( img );
		if ( ! src ) {
			return;
		}
		var el = document.createElement( 'div' );
		el.className = 'rwpiz-zoom ' + ( lensStyle ? 'is-lens' : 'is-inside' );
		el.setAttribute( 'aria-hidden', 'true' );
		var shown = img.currentSrc || img.src;
		el.style.backgroundImage = shown && shown !== src.url ? cssUrl( src.url ) + ', ' + cssUrl( shown ) : cssUrl( src.url );
		if ( ! lensStyle ) {
			el.style.borderRadius = window.getComputedStyle( img ).borderRadius;
		}
		document.body.appendChild( el );
		active = { img: img, el: el, src: src, x: 0, y: 0, touch: touch };
		img.classList.add( 'rwpiz-active' );
		if ( ! img.closest( 'a' ) ) {
			img.classList.add( 'rwpiz-crosshair' );
		}

		// Learn the real size of the full file when the page didn't say it.
		if ( ! src.w || ! src.h ) {
			var probe = new window.Image();
			probe.onload = function () {
				src.w = probe.naturalWidth;
				src.h = probe.naturalHeight;
				if ( active && active.src === src ) {
					place();
				}
			};
			probe.src = src.url;
		}
	}

	/**
	 * Stop zooming.
	 *
	 * @return {void}
	 */
	function stop() {
		if ( ! active ) {
			return;
		}
		active.img.classList.remove( 'rwpiz-active', 'rwpiz-crosshair' );
		var el = active.el;
		el.classList.remove( 'is-on' );
		window.setTimeout( function () {
			if ( el.parentNode ) {
				el.parentNode.removeChild( el );
			}
		}, 200 );
		active = null;
	}

	/**
	 * Where the picture is drawn inside the image box, following object-fit and object-position.
	 * Contain shows the whole picture; everything else (cover, fill, cropped thumbnails) is treated as cover.
	 *
	 * @param {Element} img Image element.
	 * @param {number}  W   Box width.
	 * @param {number}  H   Box height.
	 * @param {number}  aw  Picture width.
	 * @param {number}  ah  Picture height.
	 * @return {{x:number,y:number,w:number,h:number}} Picture rectangle in box coordinates.
	 */
	function drawn( img, W, H, aw, ah ) {
		var cs = window.getComputedStyle( img );
		var fit = cs.objectFit || 'fill';
		var s = 'contain' === fit || 'scale-down' === fit ? Math.min( W / aw, H / ah ) : Math.max( W / aw, H / ah );
		var w = aw * s;
		var h = ah * s;
		var pos = ( cs.objectPosition || '50% 50%' ).split( ' ' );
		var fx = /%$/.test( pos[ 0 ] ) ? parseFloat( pos[ 0 ] ) / 100 : 0.5;
		var fy = /%$/.test( pos[ 1 ] || '' ) ? parseFloat( pos[ 1 ] ) / 100 : 0.5;
		return { x: ( W - w ) * fx, y: ( H - h ) * fy, w: w, h: h };
	}

	/**
	 * Position the zoom for the pointer at (active.x, active.y) in viewport coordinates.
	 *
	 * @return {void}
	 */
	function place() {
		if ( ! active ) {
			return;
		}
		var img = active.img;
		var el = active.el;
		var cs = window.getComputedStyle( img );
		var r = img.getBoundingClientRect();
		var left = r.left + ( parseFloat( cs.borderLeftWidth ) || 0 ) + ( parseFloat( cs.paddingLeft ) || 0 );
		var top = r.top + ( parseFloat( cs.borderTopWidth ) || 0 ) + ( parseFloat( cs.paddingTop ) || 0 );
		var W = r.right - ( parseFloat( cs.borderRightWidth ) || 0 ) - ( parseFloat( cs.paddingRight ) || 0 ) - left;
		var H = r.bottom - ( parseFloat( cs.borderBottomWidth ) || 0 ) - ( parseFloat( cs.paddingBottom ) || 0 ) - top;
		var aw = active.src.w || img.naturalWidth || W;
		var ah = active.src.h || img.naturalHeight || H;
		if ( W < 1 || H < 1 || aw < 1 || ah < 1 ) {
			el.classList.remove( 'is-on' );
			return;
		}

		var pic = drawn( img, W, H, aw, ah );
		var lx = active.x - left;
		var ly = active.y - top;
		var inside = lx >= Math.max( 0, pic.x ) && lx <= Math.min( W, pic.x + pic.w ) && ly >= Math.max( 0, pic.y ) && ly <= Math.min( H, pic.y + pic.h );
		if ( ! inside ) {
			el.classList.remove( 'is-on' );
			return;
		}

		var u = ( lx - pic.x ) / pic.w;
		var v = ( ly - pic.y ) / pic.h;
		var zw = pic.w * level;
		var zh = pic.h * level;
		var box;
		var bx;
		var by;

		if ( lensStyle ) {
			var size = Math.round( Math.max( active.touch ? 140 : 100, Math.min( 200, Math.min( W, H ) * 0.5 ) ) );
			var half = size / 2;
			box = { x: lx - half, y: ly - half, w: size, h: size };
			if ( active.touch ) {
				// Above the finger, so the finger doesn't cover it (below when there's no room above).
				box.y = top + ly - size - 40 >= 0 ? ly - size - 40 : ly + 40;
			}
			bx = half - u * zw;
			by = half - v * zh;
		} else {
			// The visible part of the picture inside the image box.
			var x0 = Math.max( 0, pic.x );
			var y0 = Math.max( 0, pic.y );
			box = { x: x0, y: y0, w: Math.min( W, pic.x + pic.w ) - x0, h: Math.min( H, pic.y + pic.h ) - y0 };
			bx = Math.min( 0, Math.max( box.w - zw, lx - box.x - u * zw ) );
			by = Math.min( 0, Math.max( box.h - zh, ly - box.y - v * zh ) );
		}

		el.style.left = ( left + box.x ) + 'px';
		el.style.top = ( top + box.y ) + 'px';
		el.style.width = box.w + 'px';
		el.style.height = box.h + 'px';
		el.style.backgroundSize = zw + 'px ' + zh + 'px';
		el.style.backgroundPosition = bx + 'px ' + by + 'px';
		el.classList.add( 'is-on' );
	}

	// Mouse and pen.
	document.addEventListener(
		'pointermove',
		function ( e ) {
			if ( 'touch' === e.pointerType ) {
				return;
			}
			var target = e.target;
			if ( suppressed && target !== suppressed ) {
				suppressed = null;
			}
			if ( active && ! active.touch && target === active.img ) {
				active.x = e.clientX;
				active.y = e.clientY;
				place();
				return;
			}
			if ( active && ! active.touch ) {
				stop();
			}
			if ( target !== suppressed && kind( target ) && bigEnough( target ) ) {
				start( target, false );
				active.x = e.clientX;
				active.y = e.clientY;
				place();
			}
		},
		{ passive: true }
	);

	// A click opens a link or a lightbox: get out of the way until the pointer leaves the image.
	document.addEventListener(
		'pointerdown',
		function ( e ) {
			if ( 'touch' !== e.pointerType && active && ! active.touch ) {
				suppressed = active.img;
				stop();
			}
		},
		true
	);

	document.addEventListener( 'pointerout', function ( e ) {
		if ( ! e.relatedTarget && active && ! active.touch ) {
			stop();
		}
	} );

	window.addEventListener(
		'scroll',
		function () {
			if ( active && ! active.touch ) {
				var under = document.elementFromPoint( active.x, active.y );
				if ( under === active.img ) {
					place();
				} else {
					stop();
				}
			}
		},
		{ passive: true }
	);

	window.addEventListener( 'blur', stop );
	window.addEventListener( 'resize', stop );

	// Touch: hold for a moment, then drag to look around. A swipe still scrolls.
	if ( false !== cfg.touch ) {
		var cancelHold = function () {
			if ( hold ) {
				window.clearTimeout( hold.timer );
				hold = null;
			}
		};

		var onTouchMove = function ( e ) {
			var t = e.touches[ 0 ];
			if ( ! t ) {
				return;
			}
			if ( hold && ( Math.abs( t.clientX - hold.x ) > MOVE_TOLERANCE || Math.abs( t.clientY - hold.y ) > MOVE_TOLERANCE ) ) {
				cancelHold();
			}
			if ( active && active.touch && e.currentTarget === active.img ) {
				e.preventDefault();
				active.x = t.clientX;
				active.y = t.clientY;
				place();
			}
		};

		var onTouchEnd = function ( e ) {
			cancelHold();
			if ( active && active.touch && e.currentTarget === active.img ) {
				if ( e.cancelable ) {
					e.preventDefault(); // No click after a zoom.
				}
				stop();
			}
		};

		document.addEventListener(
			'touchstart',
			function ( e ) {
				cancelHold();
				var img = e.target;
				if ( 1 !== e.touches.length || ! kind( img ) || ! bigEnough( img ) ) {
					return;
				}
				img.classList.add( 'rwpiz-touch' );
				if ( ! img.rwpizTouchBound ) {
					img.rwpizTouchBound = true;
					img.addEventListener( 'touchmove', onTouchMove, { passive: false } );
					img.addEventListener( 'touchend', onTouchEnd, { passive: false } );
					img.addEventListener( 'touchcancel', onTouchEnd, { passive: false } );
				}
				var t = e.touches[ 0 ];
				hold = {
					img: img,
					x: t.clientX,
					y: t.clientY,
					timer: window.setTimeout( function () {
						var h = hold;
						hold = null;
						if ( ! h ) {
							return;
						}
						start( h.img, true );
						if ( active ) {
							active.x = h.x;
							active.y = h.y;
							place();
						}
					}, HOLD_MS ),
				};
			},
			{ passive: true }
		);

		document.addEventListener( 'contextmenu', function ( e ) {
			if ( ( active && active.touch && e.target === active.img ) || ( hold && e.target === hold.img ) ) {
				e.preventDefault();
			}
		} );
	}
}() );
