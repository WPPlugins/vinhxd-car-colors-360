/*! Màu Xe Ô Tô viewer – vanilla JS, no dependencies. */
( function () {
	'use strict';

	var T = window.mxotI18n || {};
	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var MAX_PARALLEL = 6;

	function el( tag, cls, html ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( html ) { n.innerHTML = html; }
		return n;
	}
	function btn( cls, label, svg ) {
		var b = el( 'button', 'mxot__btn ' + cls, svg );
		b.type = 'button';
		b.setAttribute( 'aria-label', label );
		b.title = label;
		return b;
	}
	function mod( a, n ) { return ( ( a % n ) + n ) % n; }

	var ICON = {
		fs: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" fill="none" stroke="currentColor" stroke-width="2"/></svg>',
		zin: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5L21 21M10.5 7.5v6M7.5 10.5h6" stroke="currentColor" stroke-width="2"/></svg>',
		zout: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5L21 21M7.5 10.5h6" stroke="currentColor" stroke-width="2"/></svg>',
		play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>',
		pause: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z" fill="currentColor"/></svg>',
		spin: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 4 0 0 0 16 0M20 12a8 4 0 0 0-16 0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="3 2"/><path d="M17 14l3-2 1 3.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>'
	};

	function Viewer( root ) {
		var cfg;
		try { cfg = JSON.parse( root.getAttribute( 'data-mxot' ) || '{}' ); } catch ( e ) { return; }
		if ( ! cfg.colors || ! cfg.colors.length ) { return; }

		this.root = root;
		this.cfg = cfg;
		this.stage = root.querySelector( '.mxot__stage' );
		this.img = root.querySelector( '.mxot__img' );
		if ( ! this.img ) {
			this.img = el( 'img', 'mxot__img' );
			this.img.alt = cfg.title || '';
			this.img.draggable = false;
			this.stage.appendChild( this.img );
		}
		this.swatches = Array.prototype.slice.call( root.querySelectorAll( '.mxot__swatch' ) );
		this.nameEl = root.querySelector( '.mxot__name' );
		this.noteEl = root.querySelector( '.mxot__note' );
		this.colors = cfg.colors.map( function ( c ) {
			return { name: c.name, note: c.note, image: c.image, frames: c.frames || [], imgs: [], ok: [], loaded: 0, started: false };
		} );
		this.active = -1;
		this.ratio = 0;
		this.pos = 0; // fractional frame position of the active color
		this.zoom = 1;
		this.pan = { x: 0, y: 0 };
		this.visible = false;
		this.playing = false;
		this.build();
		this.bind();
		this.setColor( cfg.active || 0, true );
		root.classList.add( 'mxot--ready' );
	}

	Viewer.prototype.build = function () {
		var s = this.stage;
		this.hint = el( 'div', 'mxot__hint', ICON.spin + '<span></span>' );
		this.hint.querySelector( 'span' ).textContent = T.drag || 'Drag to rotate';
		this.bar = el( 'div', 'mxot__progress', '<span></span>' );
		this.bar.setAttribute( 'role', 'progressbar' );
		this.bar.setAttribute( 'aria-label', T.loading || 'Loading' );
		this.bar.setAttribute( 'aria-valuemin', '0' );
		this.bar.setAttribute( 'aria-valuemax', '100' );
		this.tools = el( 'div', 'mxot__tools' );
		this.bPlay = btn( 'mxot__play', T.play || 'Play', ICON.play );
		this.tools.appendChild( this.bPlay );
		if ( this.cfg.zoom ) {
			this.bZin = btn( 'mxot__zin', T.zoomIn || 'Zoom in', ICON.zin );
			this.bZout = btn( 'mxot__zout', T.zoomOut || 'Zoom out', ICON.zout );
			this.tools.appendChild( this.bZout );
			this.tools.appendChild( this.bZin );
		}
		if ( this.cfg.fullscreen ) {
			this.bFs = btn( 'mxot__fs', T.fullscreen || 'Fullscreen', ICON.fs );
			this.tools.appendChild( this.bFs );
		}
		s.appendChild( this.hint );
		s.appendChild( this.bar );
		s.appendChild( this.tools );
		s.setAttribute( 'tabindex', '0' );
		// Second image used to swap frames only after the next one is decoded (no flicker).
		this.buf = el( 'img', 'mxot__img is-buf' );
		this.buf.alt = '';
		this.buf.setAttribute( 'aria-hidden', 'true' );
		this.buf.draggable = false;
		this.buf.decoding = 'async';
		if ( this.img.getAttribute( 'width' ) ) { this.buf.setAttribute( 'width', this.img.getAttribute( 'width' ) ); }
		if ( this.img.getAttribute( 'height' ) ) { this.buf.setAttribute( 'height', this.img.getAttribute( 'height' ) ); }
		s.appendChild( this.buf );
		this.paintGen = 0;
	};

	Viewer.prototype.bind = function () {
		var self = this;
		var s = this.stage;
		var drag = null;

		this.swatches.forEach( function ( b ) {
			b.addEventListener( 'click', function () { self.setColor( parseInt( b.getAttribute( 'data-index' ), 10 ) ); } );
			// Warm up only the first frame of a color the user is about to pick.
			var warm = function () { self.warm( parseInt( b.getAttribute( 'data-index' ), 10 ) ); };
			b.addEventListener( 'pointerenter', warm );
			b.addEventListener( 'focus', warm );
			b.addEventListener( 'keydown', function ( e ) {
				var k = e.key, i = self.swatches.indexOf( b ), n = self.swatches.length, j = -1;
				if ( 'ArrowRight' === k || 'ArrowDown' === k ) { j = mod( i + 1, n ); }
				if ( 'ArrowLeft' === k || 'ArrowUp' === k ) { j = mod( i - 1, n ); }
				if ( j > -1 ) { e.preventDefault(); self.swatches[ j ].focus(); self.setColor( j ); }
			} );
		} );

		s.addEventListener( 'pointerdown', function ( e ) {
			if ( e.button > 0 || e.target.closest( '.mxot__tools' ) ) { return; }
			self.stopAll();
			self.activateLoading();
			drag = { x: e.clientX, y: e.clientY, pos: self.pos, px: self.pan.x, py: self.pan.y, t: performance.now(), lx: e.clientX, v: 0, id: e.pointerId };
			try { s.setPointerCapture( e.pointerId ); } catch ( err ) {}
			s.classList.add( 'is-dragging' );
			self.hideHint();
		} );
		s.addEventListener( 'pointermove', function ( e ) {
			if ( ! drag || e.pointerId !== drag.id ) { return; }
			var dx = e.clientX - drag.x;
			if ( self.zoom > 1 ) {
				self.pan.x = drag.px + dx;
				self.pan.y = drag.py + ( e.clientY - drag.y );
				self.applyZoom();
				return;
			}
			var c = self.colors[ self.active ];
			if ( ! c.frames.length ) { return; }
			var now = performance.now();
			var dt = Math.max( 1, now - drag.t );
			var step = self.framesPerPx() * ( e.clientX - drag.lx );
			drag.v = 0.8 * ( step / dt ) + 0.2 * drag.v;
			drag.t = now;
			drag.lx = e.clientX;
			self.setPos( drag.pos + dx * self.framesPerPx() );
		} );
		var end = function ( e ) {
			if ( ! drag || ( e && e.pointerId !== drag.id ) ) { return; }
			var v = performance.now() - drag.t > 80 ? 0 : drag.v;
			drag = null;
			s.classList.remove( 'is-dragging' );
			if ( self.zoom === 1 && Math.abs( v ) > 0.004 ) { self.inertia( v ); }
		};
		s.addEventListener( 'pointerup', end );
		s.addEventListener( 'pointercancel', end );
		s.addEventListener( 'dblclick', function ( e ) {
			if ( ! self.cfg.zoom || e.target.closest( '.mxot__tools' ) ) { return; }
			self.setZoom( self.zoom > 1 ? 1 : 2 );
		} );
		s.addEventListener( 'keydown', function ( e ) {
			if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
				e.preventDefault();
				self.stopAll();
				self.activateLoading();
				self.setPos( Math.round( self.pos ) + ( 'ArrowRight' === e.key ? 1 : -1 ) * ( self.cfg.reverse ? -1 : 1 ) );
			} else if ( 'Escape' === e.key && self.root.classList.contains( 'mxot--fs' ) ) {
				self.toggleFs();
			}
		} );

		this.bPlay.addEventListener( 'click', function () { self.playing ? self.pause() : self.play(); } );
		if ( this.bZin ) {
			this.bZin.addEventListener( 'click', function () { self.setZoom( self.zoom * 1.5 ); } );
			this.bZout.addEventListener( 'click', function () { self.setZoom( self.zoom / 1.5 ); } );
		}
		if ( this.bFs ) {
			this.bFs.addEventListener( 'click', function () { self.toggleFs(); } );
			document.addEventListener( 'fullscreenchange', function () { self.syncFs(); } );
			document.addEventListener( 'webkitfullscreenchange', function () { self.syncFs(); } );
		}

		// Start loading the 360 frames of the first color only when the viewer gets near the viewport.
		if ( 'IntersectionObserver' in window ) {
			var io = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( en ) {
					if ( en.isIntersecting ) {
						self.visible = true;
						self.activateLoading();
						io.disconnect();
					}
				} );
			}, { rootMargin: '200px' } );
			io.observe( this.root );
		} else {
			this.visible = true;
		}
	};

	Viewer.prototype.framesPerPx = function () {
		var c = this.colors[ this.active ];
		var w = this.stage.clientWidth || 600;
		// One full turn across ~1.3 stage widths feels natural on desktop and phones.
		return ( c.frames.length / ( w * 1.3 ) ) * ( this.cfg.reverse ? 1 : -1 );
	};

	Viewer.prototype.warm = function ( i ) {
		var c = this.colors[ i ];
		if ( ! c ) { return; }
		var url = c.frames.length ? c.frames[ 0 ] : c.image;
		if ( url && ! c.warm ) { c.warm = new Image(); c.warm.src = url; }
	};

	Viewer.prototype.setColor = function ( i, initial ) {
		if ( ! this.colors[ i ] || ( i === this.active && ! initial ) ) { return; }
		var c = this.colors[ i ];
		// Keep the same viewing angle between 360 colors (remembered across static colors too).
		var ratio = this.ratio || 0;
		this.active = i;
		this.swatches.forEach( function ( b, j ) {
			var on = j === i;
			b.classList.toggle( 'is-active', on );
			b.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			b.tabIndex = on ? 0 : -1;
		} );
		if ( this.nameEl ) { this.nameEl.textContent = c.name || ''; }
		if ( this.noteEl ) { this.noteEl.textContent = c.note || ''; }
		this.root.setAttribute( 'data-mxot-color', String( i ) );
		this.root.classList.toggle( 'mxot--has360', c.frames.length > 0 );
		this.img.alt = ( ( this.cfg.title || '' ) + ' ' + ( c.name || '' ) ).trim();

		if ( c.frames.length ) {
			this.pos = Math.round( ratio * c.frames.length ) % c.frames.length;
			if ( ! initial ) { this.activateLoading(); }
			this.render();
			this.bPlay.hidden = false;
		} else {
			this.pause();
			this.pos = 0;
			this.paintGen++;
			if ( c.image ) { this.img.src = c.image; }
			this.root.setAttribute( 'data-mxot-frame', '0' );
			this.bar.classList.remove( 'is-on' );
			this.bPlay.hidden = true;
		}
		this.updateProgress();
	};

	// Begin loading all frames of the active color (first the current angle, then outward).
	Viewer.prototype.activateLoading = function () {
		var c = this.colors[ this.active ];
		if ( ! c || ! c.frames.length || c.started ) { return; }
		c.started = true;
		var n = c.frames.length, start = mod( Math.round( this.pos ), n ), order = [ start ], k;
		for ( k = 1; order.length < n; k++ ) {
			order.push( mod( start + k, n ) );
			if ( order.length < n ) { order.push( mod( start - k, n ) ); }
		}
		var self = this, q = order.slice(), running = 0;
		var next = function () {
			while ( running < MAX_PARALLEL && q.length ) {
				( function ( idx ) {
					var im = new Image();
					running++;
					im.decoding = 'async';
					im.onload = im.onerror = function ( ev ) {
						running--;
						c.loaded++;
						c.ok[ idx ] = 'load' === ev.type;
						if ( self.colors[ self.active ] === c ) {
							self.updateProgress();
							if ( idx === mod( Math.round( self.pos ), n ) || c.loaded === n ) { self.render(); }
						}
						if ( c.loaded === n && self.colors[ self.active ] === c ) { self.onReady(); }
						next();
					};
					im.src = c.frames[ idx ];
					c.imgs[ idx ] = im;
				} )( q.shift() );
			}
		};
		this.updateProgress();
		next();
	};

	Viewer.prototype.onReady = function () {
		// Start or resume auto-spin only after every frame of the active color has loaded.
		if ( this.playing || ( this.cfg.autoplay && ! reduceMotion && ! this.userTouched ) ) { this.play(); }
	};

	Viewer.prototype.updateProgress = function () {
		var c = this.colors[ this.active ];
		if ( ! c.frames.length ) { this.bar.classList.remove( 'is-on' ); return; }
		var pct = Math.round( ( c.loaded / c.frames.length ) * 100 );
		this.bar.firstChild.style.width = pct + '%';
		this.bar.setAttribute( 'aria-valuenow', String( pct ) );
		this.bar.classList.toggle( 'is-on', c.started && pct < 100 );
		this.root.setAttribute( 'data-mxot-loaded', String( c.loaded ) );
	};

	Viewer.prototype.setPos = function ( p ) {
		var n = this.colors[ this.active ].frames.length;
		if ( ! n ) { return; }
		this.pos = mod( p, n );
		this.render();
	};

	Viewer.prototype.render = function () {
		var c = this.colors[ this.active ];
		var n = c.frames.length;
		if ( ! n ) { return; }
		var want = mod( Math.round( this.pos ), n ), show = want, d;
		if ( c.started && ! c.ok[ want ] ) {
			// Show the closest frame that is already loaded while the rest arrive.
			show = -1;
			for ( d = 1; d <= n / 2; d++ ) {
				if ( c.ok[ mod( want + d, n ) ] ) { show = mod( want + d, n ); break; }
				if ( c.ok[ mod( want - d, n ) ] ) { show = mod( want - d, n ); break; }
			}
			if ( -1 === show ) {
				// Nothing loaded yet: keep the current picture if it already belongs to this color.
				if ( c.frames.indexOf( this.img.getAttribute( 'src' ) ) > -1 ) {
					this.ratio = want / n;
					this.root.setAttribute( 'data-mxot-frame', String( want ) );
					return;
				}
				show = want;
			}
		}
		var url = c.frames[ show ];
		this.ratio = want / n;
		this.root.setAttribute( 'data-mxot-frame', String( want ) );
		if ( this.img.getAttribute( 'src' ) === url ) {
			this.paintGen++;
			return;
		}
		this.showFrame( url, c.imgs[ show ] );
	};

	// Paint the next frame on a hidden <img> and flip only after it has decoded.
	Viewer.prototype.showFrame = function ( url, pre ) {
		var self = this, back = this.buf;
		if ( ! back ) {
			if ( this.img.getAttribute( 'src' ) !== url ) { this.img.src = url; }
			return;
		}
		var gen = ++this.paintGen;
		if ( back.getAttribute( 'src' ) !== url ) { back.src = url; }
		var flip = function () {
			if ( gen !== self.paintGen ) { return; }
			if ( self.img.getAttribute( 'src' ) === url ) { return; }
			back.classList.remove( 'is-buf' );
			self.img.classList.add( 'is-buf' );
			var tmp = self.img;
			self.img = back;
			self.buf = tmp;
			self.applyZoom();
		};
		var ready = ( pre && pre.complete && pre.naturalWidth ) || ( back.complete && back.naturalWidth && back.getAttribute( 'src' ) === url );
		if ( ready && back.decode ) {
			back.decode().then( flip ).catch( flip );
		} else if ( ready ) {
			flip();
		} else {
			back.onload = function () {
				if ( back.decode ) { back.decode().then( flip ).catch( flip ); } else { flip(); }
			};
		}
	};

	Viewer.prototype.inertia = function ( v ) {
		var self = this, last = performance.now();
		var tick = function ( now ) {
			var dt = Math.min( 50, now - last );
			last = now;
			self.setPos( self.pos + v * dt );
			v *= Math.pow( 0.94, dt / 16 );
			if ( Math.abs( v ) > 0.002 ) { self.raf = requestAnimationFrame( tick ); } else { self.raf = 0; }
		};
		this.raf = requestAnimationFrame( tick );
	};

	Viewer.prototype.play = function () {
		var c = this.colors[ this.active ];
		if ( ! c.frames.length ) { return; }
		this.activateLoading();
		this.playing = true;
		this.bPlay.innerHTML = ICON.pause;
		this.bPlay.setAttribute( 'aria-label', T.pause || 'Pause' );
		this.bPlay.title = T.pause || 'Pause';
		// Do not advance until every frame is in memory, otherwise the spin flickers.
		if ( c.loaded < c.frames.length ) {
			cancelAnimationFrame( this.playRaf );
			this.playRaf = 0;
			return;
		}
		var self = this, last = performance.now(), dir = this.cfg.reverse ? -1 : 1;
		cancelAnimationFrame( this.playRaf );
		var tick = function ( now ) {
			if ( ! self.playing ) { return; }
			var cur = self.colors[ self.active ];
			if ( ! cur.frames.length ) { self.pause(); return; }
			if ( cur.loaded < cur.frames.length ) {
				self.activateLoading();
				last = now;
				self.playRaf = requestAnimationFrame( tick );
				return;
			}
			self.setPos( self.pos + dir * ( ( now - last ) / 1000 ) * ( self.cfg.speed || 8 ) );
			last = now;
			self.playRaf = requestAnimationFrame( tick );
		};
		this.playRaf = requestAnimationFrame( tick );
	};

	Viewer.prototype.pause = function () {
		this.playing = false;
		cancelAnimationFrame( this.playRaf );
		if ( this.bPlay ) {
			this.bPlay.innerHTML = ICON.play;
			this.bPlay.setAttribute( 'aria-label', T.play || 'Play' );
			this.bPlay.title = T.play || 'Play';
		}
	};

	Viewer.prototype.stopAll = function () {
		this.userTouched = true;
		this.pause();
		if ( this.raf ) { cancelAnimationFrame( this.raf ); this.raf = 0; }
	};

	Viewer.prototype.hideHint = function () { this.hint.classList.add( 'is-hidden' ); };

	Viewer.prototype.setZoom = function ( z ) {
		this.zoom = Math.max( 1, Math.min( 4, z ) );
		if ( this.zoom < 1.05 ) { this.zoom = 1; this.pan.x = 0; this.pan.y = 0; }
		this.root.classList.toggle( 'mxot--zoomed', this.zoom > 1 );
		this.applyZoom();
	};

	Viewer.prototype.applyZoom = function () {
		var w = this.stage.clientWidth, h = this.stage.clientHeight, z = this.zoom;
		var mx = ( w * ( z - 1 ) ) / 2, my = ( h * ( z - 1 ) ) / 2;
		this.pan.x = Math.max( -mx, Math.min( mx, this.pan.x ) );
		this.pan.y = Math.max( -my, Math.min( my, this.pan.y ) );
		var t = z > 1 ? 'translate(' + this.pan.x + 'px,' + this.pan.y + 'px) scale(' + z + ')' : '';
		this.img.style.transform = t;
		if ( this.buf ) { this.buf.style.transform = t; }
	};

	Viewer.prototype.toggleFs = function () {
		var r = this.root, d = document;
		var fsEl = d.fullscreenElement || d.webkitFullscreenElement;
		if ( fsEl === r ) {
			( d.exitFullscreen || d.webkitExitFullscreen ).call( d );
			return;
		}
		if ( r.classList.contains( 'mxot--fs' ) ) {
			r.classList.remove( 'mxot--fs' );
			this.syncFs();
			return;
		}
		var req = r.requestFullscreen || r.webkitRequestFullscreen;
		var self = this;
		if ( req ) {
			try {
				var p = req.call( r );
				if ( p && p.catch ) { p.catch( function () { r.classList.add( 'mxot--fs' ); self.syncFs(); } ); }
				return;
			} catch ( e ) {}
		}
		r.classList.add( 'mxot--fs' ); // iPhone Safari: CSS fallback.
		this.syncFs();
	};

	Viewer.prototype.syncFs = function () {
		var d = document, r = this.root;
		var on = ( d.fullscreenElement || d.webkitFullscreenElement ) === r || r.classList.contains( 'mxot--fs' );
		r.classList.toggle( 'mxot--is-fs', on );
		if ( this.bFs ) {
			this.bFs.setAttribute( 'aria-label', on ? ( T.exitFs || 'Exit fullscreen' ) : ( T.fullscreen || 'Fullscreen' ) );
			this.bFs.title = this.bFs.getAttribute( 'aria-label' );
		}
		this.setZoom( 1 );
	};

	function init( scope ) {
		var list = ( scope || document ).querySelectorAll( '.mxot[data-mxot]' );
		Array.prototype.forEach.call( list, function ( root ) {
			if ( ! root.mxot ) { root.mxot = new Viewer( root ); }
		} );
	}

	window.MauXeOTo = { init: init };

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () { init(); } );
	} else {
		init();
	}

	// Elementor editor and popups render widgets after page load.
	function hookElementor() {
		var ef = window.elementorFrontend;
		if ( ! ef || ! ef.hooks || hookElementor.done ) { return; }
		hookElementor.done = true;
		ef.hooks.addAction( 'frontend/element_ready/mau_xe_o_to.default', function ( $scope ) {
			init( $scope && $scope[ 0 ] ? $scope[ 0 ] : document );
		} );
	}
	hookElementor();
	window.addEventListener( 'elementor/frontend/init', hookElementor );
}() );
