/**
 * The Debrief constellation (3.4.1).
 *
 * Each slide is a server-rendered Debrief: the reviewed film at the centre and
 * its three pairings around it. This script measures the posters, draws luminous
 * signature-colour beams from the centre to each pairing and closes the critical
 * triangle around them, spotlights individual moves on hover/focus, and syncs
 * bidirectionally with every featured Debrief row listed below on the page.
 *
 * - Without this script the first Debrief shows complete, with no lines.
 * - Reduced motion: lines drawn instantly, no autoplay; tabs and row projection still work.
 * - Autoplay pauses off-screen, in a hidden tab, on hover or focus, and on
 *   the Pause Reel button (which stays paused until pressed again).
 */
( function () {
	'use strict';

	var reduceQuery = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;

	function reducedMotion() {
		return !! ( reduceQuery && reduceQuery.matches );
	}

	function centreOf( el, origin ) {
		var r = el.getBoundingClientRect();
		return { x: r.left - origin.left + r.width / 2, y: r.top - origin.top + r.height / 2 };
	}

	/** Position every line in a slide from its endpoints' poster centres. */
	function layoutSlide( slide ) {
		var origin = slide.getBoundingClientRect();
		var points = {};
		slide.querySelectorAll( '[data-orbit-node]' ).forEach( function ( node ) {
			var poster = node.querySelector( '.lunara-debrief-orbit-poster' ) || node;
			points[ node.getAttribute( 'data-orbit-node' ) ] = centreOf( poster, origin );
		} );
		slide.querySelectorAll( '.lunara-debrief-orbit-line' ).forEach( function ( line ) {
			var a = points[ line.getAttribute( 'data-from' ) ];
			var b = points[ line.getAttribute( 'data-to' ) ];
			if ( ! a || ! b ) {
				line.style.display = 'none';
				return;
			}
			var dx = b.x - a.x;
			var dy = b.y - a.y;
			line.style.display = '';
			line.style.left = a.x + 'px';
			line.style.top = a.y + 'px';
			line.style.width = Math.sqrt( dx * dx + dy * dy ) + 'px';
			line.style.transform = 'rotate(' + Math.atan2( dy, dx ) + 'rad)';
		} );
		slide.classList.add( 'is-laid-out' );
	}

	function Orbit( root, scope, pageRoot ) {
		this.root = root;
		this.scope = scope;
		this.disposed = false;
		var container = pageRoot || ( root.closest ? root.closest( '.lunara-debrief-page, main' ) : null ) || document;
		this.slides = Array.prototype.slice.call( root.querySelectorAll( '[data-orbit-slide]' ) );
		this.tabs = Array.prototype.slice.call( root.querySelectorAll( '[data-orbit-go]' ) );
		this.controls = root.querySelector( '[data-orbit-controls]' );
		this.toggle = root.querySelector( '[data-orbit-toggle]' );
		this.readout = root.querySelector( '[data-orbit-readout]' );
		this.cta = root.querySelector( '[data-orbit-cta]' );
		this.section = root.closest ? root.closest( 'section' ) : null;
		this.caption = this.section ? this.section.querySelector( '[data-orbit-caption]' ) : null;
		this.recentItems = Array.prototype.slice.call( container.querySelectorAll( '[data-orbit-recent]' ) );
		this.selectBtns = Array.prototype.slice.call( container.querySelectorAll( '[data-orbit-select]' ) );
		this.defaultReadout = root.getAttribute( 'data-orbit-default-readout' ) || ( this.readout ? this.readout.textContent : '' );
		this.hold = parseInt( root.getAttribute( 'data-orbit-hold' ), 10 ) || 7200;
		this.index = 0;
		this.elapsed = 0;
		this.last = 0;
		this.frame = 0;
		this.userPaused = false;
		this.hovered = false;
		this.visible = false;
		this.started = false;
		var savedNodes = [ root, this.controls, this.toggle, this.caption, this.readout, this.cta ]
			.concat(
				this.slides,
				this.tabs,
				this.recentItems,
				this.selectBtns,
				Array.prototype.slice.call( root.querySelectorAll( '.lunara-debrief-orbit-line' ) )
			)
			.filter( Boolean );
		this.initial = savedNodes.map( function ( node ) {
			var attributes = {};
			[ 'class', 'style', 'hidden', 'inert', 'aria-hidden', 'aria-current', 'aria-pressed', 'href', 'data-orbit-focus' ].forEach( function ( name ) {
				attributes[ name ] = node.getAttribute( name );
			} );
			return { node: node, attributes: attributes, inert: node.inert };
		} );
		this.initialCaption = this.caption ? this.caption.textContent : '';
		this.initialReadout = this.readout ? this.readout.textContent : '';
		this.init();
	}

	Orbit.prototype.syncRecent = function ( activeIndex ) {
		this.recentItems.forEach( function ( item ) {
			var idx = parseInt( item.getAttribute( 'data-orbit-recent' ), 10 );
			item.classList.toggle( 'is-orbit-active', idx === activeIndex );
		} );
		this.selectBtns.forEach( function ( btn ) {
			var idx = parseInt( btn.getAttribute( 'data-orbit-select' ), 10 );
			var active = idx === activeIndex;
			btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			btn.classList.toggle( 'is-active', active );
		} );
	};

	Orbit.prototype.setFocusRole = function ( slide, role ) {
		if ( ! slide ) return;
		if ( role && 'center' !== role && 'centre' !== role ) {
			slide.setAttribute( 'data-orbit-focus', role );
			var prompt = this.root.getAttribute( 'data-orbit-prompt-' + role );
			if ( this.readout && prompt ) {
				this.readout.textContent = prompt;
				this.readout.setAttribute( 'data-orbit-role', role );
				this.readout.classList.add( 'is-spotlit' );
			}
		} else {
			slide.removeAttribute( 'data-orbit-focus' );
			if ( this.readout ) {
				this.readout.textContent = this.defaultReadout;
				this.readout.removeAttribute( 'data-orbit-role' );
				this.readout.classList.remove( 'is-spotlit' );
			}
		}
	};

	Orbit.prototype.init = function () {
		var self = this;
		if ( ! this.slides.length ) {
			return;
		}

		this.root.classList.add( 'is-ready' );
		if ( ! reducedMotion() ) {
			this.root.classList.add( 'is-animated' );
			// Hold the first Debrief undrawn until it scrolls into view.
			this.slides[ 0 ].classList.remove( 'is-drawn' );
		}
		this.slides.forEach( function ( slide, i ) {
			if ( i !== 0 ) {
				slide.setAttribute( 'aria-hidden', 'true' );
				slide.inert = true;
			}
			slide.querySelectorAll( '[data-orbit-node]' ).forEach( function ( node ) {
				var role = node.getAttribute( 'data-orbit-node' );
				if ( ! role || 'center' === role || 'centre' === role ) return;
				self.scope.on( node, 'mouseenter', function () { self.setFocusRole( slide, role ); } );
				self.scope.on( node, 'mouseleave', function () { self.setFocusRole( slide, '' ); } );
				self.scope.on( node, 'focusin', function () { self.setFocusRole( slide, role ); } );
				self.scope.on( node, 'focusout', function () { self.setFocusRole( slide, '' ); } );
			} );
		} );
		layoutSlide( this.slides[ 0 ] );

		if ( this.controls && this.slides.length > 1 ) {
			this.controls.hidden = false;
			if ( reducedMotion() && this.toggle ) {
				this.toggle.hidden = true;
			}
		}

		this.selectBtns.forEach( function ( btn ) {
			var target = parseInt( btn.getAttribute( 'data-orbit-select' ), 10 );
			if ( isNaN( target ) || ! self.slides[ target ] ) return;
			btn.hidden = false;
			self.scope.on( btn, 'click', function () {
				self.go( target, true );
				var anchor = self.section || self.root;
				if ( anchor && anchor.getBoundingClientRect && anchor.getBoundingClientRect().top < 16 && anchor.scrollIntoView ) {
					anchor.scrollIntoView( { behavior: reducedMotion() ? 'auto' : 'smooth', block: 'start' } );
				}
			} );
		} );
		this.syncRecent( 0 );

		this.tabs.forEach( function ( tab ) {
			self.scope.on( tab, 'click', function () {
				self.go( parseInt( tab.getAttribute( 'data-orbit-go' ), 10 ), true );
			} );
			self.scope.on( tab, 'keydown', function ( event ) {
				var step = 'ArrowRight' === event.key ? 1 : ( 'ArrowLeft' === event.key ? -1 : 0 );
				if ( step ) {
					event.preventDefault();
					var next = ( self.index + step + self.slides.length ) % self.slides.length;
					self.go( next, true );
					self.tabs[ next ].focus();
				}
			} );
		} );

		if ( this.toggle ) {
			this.scope.on( this.toggle, 'click', function () {
				self.userPaused = ! self.userPaused;
				self.toggle.setAttribute( 'aria-pressed', self.userPaused ? 'true' : 'false' );
				self.sync();
			} );
		}

		var stage = this.root.querySelector( '.lunara-debrief-orbit-stage' );
		this.scope.on( stage, 'mouseenter', function () { self.hovered = true; self.sync(); } );
		this.scope.on( stage, 'mouseleave', function () { self.hovered = false; self.sync(); } );
		this.scope.on( this.root, 'focusin', function () { self.hovered = true; self.sync(); } );
		this.scope.on( this.root, 'focusout', function ( event ) {
			if ( ! self.root.contains( event.relatedTarget ) ) {
				self.hovered = false;
				self.sync();
			}
		} );
		this.scope.on( document, 'visibilitychange', function () { self.sync(); } );

		if ( 'ResizeObserver' in window ) {
			this.scope.observe( new ResizeObserver( function () { if ( ! self.disposed ) layoutSlide( self.slides[ self.index ] ); } ) ).observe( stage );
		} else {
			this.scope.on( window, 'resize', function () { layoutSlide( self.slides[ self.index ] ); } );
		}
		// Posters arriving late move the centres.
		this.root.querySelectorAll( 'img' ).forEach( function ( img ) {
			if ( ! img.complete ) {
				self.scope.on( img, 'load', function () { layoutSlide( self.slides[ self.index ] ); }, { once: true } );
			}
		} );

		if ( 'IntersectionObserver' in window ) {
			this.scope.observe( new IntersectionObserver( function ( entries ) {
				if ( self.disposed || ! entries.length ) return;
				self.visible = entries[ 0 ].isIntersecting;
				if ( self.visible && ! self.started ) {
					self.started = true;
					self.draw( self.slides[ self.index ] );
				}
				self.sync();
			}, { threshold: 0.25 } ) ).observe( this.root );
		} else {
			this.visible = true;
			this.started = true;
			this.draw( this.slides[ 0 ] );
			this.sync();
		}
	};

	Orbit.prototype.draw = function ( slide ) {
		var self = this;
		if ( this.disposed ) return;
		layoutSlide( slide );
		// Two frames: commit the undrawn state, then let the transitions run.
		this.scope.frame( function () {
			self.scope.frame( function () {
				if ( ! self.disposed ) slide.classList.add( 'is-drawn' );
			} );
		} );
	};

	Orbit.prototype.go = function ( next, fromUser ) {
		if ( this.disposed || ! this.slides[ next ] ) {
			return;
		}
		if ( next === this.index ) {
			if ( fromUser ) {
				this.elapsed = 0;
				this.last = 0;
			}
			return;
		}
		var current = this.slides[ this.index ];
		var incoming = this.slides[ next ];

		this.setFocusRole( current, '' );
		current.classList.remove( 'is-active', 'is-drawn' );
		current.setAttribute( 'aria-hidden', 'true' );
		current.inert = true;

		incoming.classList.add( 'is-active' );
		incoming.removeAttribute( 'aria-hidden' );
		incoming.inert = false;
		this.draw( incoming );

		if ( this.tabs[ this.index ] ) {
			this.tabs[ this.index ].removeAttribute( 'aria-current' );
			this.tabs[ this.index ].style.removeProperty( '--orbit-progress' );
		}
		if ( this.tabs[ next ] ) {
			this.tabs[ next ].setAttribute( 'aria-current', 'true' );
		}
		var reviewUrl = incoming.getAttribute( 'data-review-url' ) || '#';
		if ( this.caption ) {
			this.caption.textContent = incoming.getAttribute( 'data-review-title' ) || '';
			this.caption.setAttribute( 'href', reviewUrl );
		}
		if ( this.cta ) {
			this.cta.setAttribute( 'href', reviewUrl );
		}
		this.syncRecent( next );

		this.index = next;
		this.elapsed = 0;
		// A chosen Debrief gets a full hold before the sequence moves on.
		if ( fromUser ) {
			this.last = 0;
		}
	};

	Orbit.prototype.playing = function () {
		return ! this.disposed && this.slides.length > 1 && ! reducedMotion() && this.started && this.visible &&
			! this.userPaused && ! this.hovered && ! document.hidden;
	};

	Orbit.prototype.sync = function () {
		var self = this;
		this.root.classList.toggle( 'is-paused', ! this.playing() );
		if ( ! this.playing() ) {
			window.cancelAnimationFrame( this.frame );
			this.frame = 0;
			this.last = 0;
			return;
		}
		if ( this.frame ) {
			return;
		}
		var tick = function ( now ) {
			if ( ! self.playing() ) {
				self.frame = 0;
				return;
			}
			if ( self.last ) {
				self.elapsed += now - self.last;
			}
			self.last = now;
			var tab = self.tabs[ self.index ];
			if ( tab ) {
				tab.style.setProperty( '--orbit-progress', Math.min( 1, self.elapsed / self.hold ).toFixed( 4 ) );
			}
			if ( self.elapsed >= self.hold ) {
				self.go( ( self.index + 1 ) % self.slides.length, false );
			}
			self.frame = self.scope.frame( tick );
		};
		this.frame = this.scope.frame( tick );
	};

	Orbit.prototype.destroy = function () {
		this.disposed = true;
		window.cancelAnimationFrame( this.frame );
		if ( this.readout ) {
			this.readout.removeAttribute( 'data-orbit-role' );
			this.readout.textContent = this.initialReadout;
		}
		this.initial.forEach( function ( saved ) {
			Object.keys( saved.attributes ).forEach( function ( name ) {
				if ( saved.attributes[ name ] === null ) saved.node.removeAttribute( name );
				else saved.node.setAttribute( name, saved.attributes[ name ] );
			} );
			if ( typeof saved.inert === 'boolean' ) saved.node.inert = saved.inert;
		} );
		if ( this.caption ) this.caption.textContent = this.initialCaption;
		delete this.root.lunaraOrbit;
	};

	function mount( pageRoot, scope ) {
		scope = scope || {
			on: function ( target, type, fn, options ) { if ( target ) target.addEventListener( type, fn, options ); },
			frame: window.requestAnimationFrame.bind( window ), observe: function ( observer ) { return observer; }, cleanup: function () {}
		};
		var roots = Array.prototype.slice.call( pageRoot.querySelectorAll( '[data-debrief-orbit]' ) );
		if ( pageRoot.matches && pageRoot.matches( '[data-debrief-orbit]' ) ) roots.unshift( pageRoot );
		roots.forEach( function ( root ) {
			if ( ! root.lunaraOrbit ) {
				root.lunaraOrbit = new Orbit( root, scope, pageRoot );
				var orbit = root.lunaraOrbit;
				scope.cleanup( function () { orbit.destroy(); } );
			}
		} );
	}

	function boot() { mount( document ); }
	if ( window.LunaraApp && window.LunaraApp.register ) {
		window.LunaraApp.register( 'debrief-orbit', mount );
	} else if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
	} else {
		boot();
	}
}() );
