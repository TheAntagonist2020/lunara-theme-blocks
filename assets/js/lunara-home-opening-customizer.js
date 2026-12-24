/* global window, document */
/**
 * The opening of Home in the Customizer (inc/home-opening.php). In the sidebar
 * it draws the image with a point to drag; in the preview it shows each value
 * while the control moves.
 */
( function ( api, config ) {
    'use strict';

    if ( ! api || ! config ) { return; }

    var FOCUS = 'lunara_home_hero_focus';

    /** "story:x,y", or null when the story uses the default position. */
    function readFocus( text ) {
        var match = /^\d+:(\d+),(\d+)$/.exec( text || '' );
        return match ? { x: Number( match[ 1 ] ), y: Number( match[ 2 ] ) } : null;
    }

    /* ------------------------------------------------------ The preview ---- */

    if ( api.preview || ! api.control ) {
        var set = function ( name, value ) { document.body.style.setProperty( name, value ); };
        var follow = function ( id, show ) {
            api( id, function ( setting ) { setting.bind( show ); } );
        };
        follow( 'lunara_home_hero_height', function ( value ) { set( '--lunara-hero-screen', value ); } );
        follow( 'lunara_home_hero_gap', function ( value ) { set( '--lunara-hero-gap', value + 'px' ); } );
        follow( 'lunara_home_panel_space', function ( value ) { set( '--lunara-panel-space', value + 'px' ); } );
        follow( 'lunara_home_section_space', function ( value ) { set( '--lunara-section-space', value + 'px' ); } );
        follow( FOCUS, function ( value ) {
            var focus = readFocus( value ) || config.defaultFocus;
            set( '--lunara-hero-focus', focus.x + '% ' + focus.y + '%' );
        } );
        return;
    }

    /* ------------------------------------------------------ The sidebar ---- */

    api.control( FOCUS, function ( control ) {
        control.deferred.embedded.done( function () {
            var story = config.focus || {};
            var holder = control.container[ 0 ];
            if ( ! story.id || ! story.image ) {
                holder.hidden = true;
                return;
            }

            var focus = { x: story.x, y: story.y };
            var stage = document.createElement( 'div' );
            var image = document.createElement( 'img' );
            var point = document.createElement( 'button' );
            var name = document.createElement( 'p' );
            var reset = document.createElement( 'button' );

            stage.className = 'lunara-focus-stage';
            stage.style.cssText = 'position:relative;touch-action:none;cursor:crosshair;margin:8px 0';
            image.src = story.image;
            image.alt = '';
            image.draggable = false;
            image.style.cssText = 'display:block;width:100%;height:auto';
            point.type = 'button';
            point.setAttribute( 'aria-label', config.point );
            point.style.cssText = 'position:absolute;width:44px;height:44px;margin:-22px 0 0 -22px;padding:0;border:0;background:radial-gradient(circle,#c9a961 0 7px,#050b12 7px 9px,#fff 9px 12px,transparent 12px);cursor:grab';
            name.className = 'description';
            name.textContent = story.title;
            reset.type = 'button';
            reset.className = 'button';
            reset.textContent = config.reset;
            reset.style.marginBottom = '16px';
            stage.append( image, point );
            holder.append( stage, name, reset );

            var draw = function () {
                point.style.left = focus.x + '%';
                point.style.top = focus.y + '%';
            };
            var place = function ( x, y ) {
                var limit = function ( value ) { return Math.max( 0, Math.min( 100, Math.round( value ) ) ); };
                focus = { x: limit( x ), y: limit( y ) };
                control.setting.set( story.id + ':' + focus.x + ',' + focus.y );
                draw();
            };
            var drag = function ( event ) {
                var box = image.getBoundingClientRect();
                place( ( event.clientX - box.left ) / box.width * 100, ( event.clientY - box.top ) / box.height * 100 );
            };

            stage.addEventListener( 'pointerdown', function ( event ) {
                event.preventDefault();
                stage.setPointerCapture( event.pointerId );
                point.focus();
                drag( event );
            } );
            stage.addEventListener( 'pointermove', function ( event ) {
                if ( stage.hasPointerCapture( event.pointerId ) ) { drag( event ); }
            } );
            point.addEventListener( 'keydown', function ( event ) {
                var move = { ArrowLeft: [ -1, 0 ], ArrowRight: [ 1, 0 ], ArrowUp: [ 0, -1 ], ArrowDown: [ 0, 1 ] }[ event.key ];
                if ( ! move ) { return; }
                event.preventDefault();
                place( focus.x + move[ 0 ], focus.y + move[ 1 ] );
            } );
            reset.addEventListener( 'click', function () {
                focus = { x: config.defaultFocus.x, y: config.defaultFocus.y };
                control.setting.set( story.id + ':' );
                draw();
            } );
            draw();
        } );
    } );
} )( window.wp && window.wp.customize, window.LunaraHomeOpening );
