/* global window, document */
/**
 * The opening of Home in the block editor (5.7.1): the position of the lead
 * image, the height of the hero, and the space between the sections.
 *
 * The values live in the site entity (inc/home-opening.php), so they save with
 * the page. The same controls stand in the page's sidebar and in the sidebar
 * of the Home masthead block.
 */
( function ( wp, config ) {
    'use strict';

    if ( ! wp || ! config || ! wp.components.FocalPointPicker ) { return; }

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var components = wp.components;
    var SETTING = 'lunara_home_opening';

    function round( value ) {
        return Math.max( 0, Math.min( 100, Math.round( value * 100 ) ) );
    }

    function Controls() {
        var property = wp.coreData.useEntityProp( 'root', 'site', SETTING );
        var values = property[ 0 ];
        var change = function ( next ) { property[ 1 ]( Object.assign( {}, values, next ) ); };
        if ( ! values || ! values.focus ) { return el( components.Spinner ); }

        var focus = values.focus;
        var place = function ( point ) {
            change( { focus: Object.assign( {}, focus, { x: round( point.x ), y: round( point.y ), chosen: true } ) } );
        };

        return el( wp.element.Fragment, null,
            focus.image && focus.id ? el( 'div', { style: { marginBottom: '24px' } },
                el( components.FocalPointPicker, {
                    label: __( 'Image position', 'lunara-film' ),
                    help: __( 'Drag the point to the part of the image that must stay in view.', 'lunara-film' ),
                    url: focus.image,
                    value: { x: focus.x / 100, y: focus.y / 100 },
                    onDrag: place,
                    onChange: place,
                    __nextHasNoMarginBottom: true
                } ),
                // The next featured story brings its own position.
                el( 'p', null, __( 'Saved with this story:', 'lunara-film' ) + ' ' + focus.title ),
                focus.chosen ? el( components.Button, {
                    variant: 'secondary',
                    __next40pxDefaultSize: true,
                    onClick: function () { change( { focus: Object.assign( {}, focus, config.defaultFocus, { chosen: false } ) } ); }
                }, __( 'Use the default position', 'lunara-film' ) ) : null
            ) : null,
            Object.keys( config.sizes ).map( function ( key ) {
                var size = config.sizes[ key ];
                return el( components.RangeControl, {
                    key: key,
                    label: size.label,
                    help: size.help,
                    min: size.min,
                    max: size.max,
                    value: values[ key ],
                    allowReset: true,
                    resetFallbackValue: size.default,
                    onChange: function ( value ) {
                        var next = {};
                        next[ key ] = value === undefined ? size.default : value;
                        change( next );
                    },
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true
                } );
            } )
        );
    }

    /* The canvas shows each change before it is saved. */
    function Preview() {
        var values = wp.coreData.useEntityProp( 'root', 'site', SETTING )[ 0 ];
        wp.element.useEffect( function () {
            if ( ! values || ! values.focus ) { return; }
            var css = '.home.home.home{--lunara-hero-screen:' + values.hero_height + ';--lunara-hero-gap:' + values.hero_gap
                + 'px;--lunara-panel-space:' + values.panel_space + 'px;--lunara-section-space:' + values.section_space
                + 'px;--lunara-hero-focus:' + values.focus.x + '% ' + values.focus.y + '%}';
            var show = function () {
                var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
                var doc = ( frame && frame.contentDocument ) || document;
                if ( ! doc.head ) { return; }
                var style = doc.getElementById( 'lunara-home-opening-live' );
                if ( ! style ) {
                    style = doc.createElement( 'style' );
                    style.id = 'lunara-home-opening-live';
                    doc.head.appendChild( style );
                }
                if ( style.textContent !== css ) { style.textContent = css; }
            };
            show();
            // The canvas is rebuilt when the device preview changes.
            var timer = window.setInterval( show, 800 );
            return function () { window.clearInterval( timer ); };
        }, [ values ] );
        return null;
    }

    var TITLE = __( 'Top image and spacing', 'lunara-film' );

    wp.plugins.registerPlugin( 'lunara-home-opening', {
        render: function () {
            var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
            return el( wp.element.Fragment, null,
                el( Preview ),
                Panel ? el( Panel, { name: 'lunara-home-opening', title: TITLE, className: 'lunara-home-opening-panel' }, el( Controls ) ) : null
            );
        }
    } );

    wp.hooks.addFilter( 'editor.BlockEdit', 'lunara/home-opening', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
        return function ( props ) {
            var edit = el( BlockEdit, props );
            if ( props.name !== 'lunara/home-masthead' || ! props.isSelected ) { return edit; }
            return el( wp.element.Fragment, null,
                edit,
                el( wp.blockEditor.InspectorControls, null, el( components.PanelBody, { title: TITLE }, el( Controls ) ) )
            );
        };
    }, 'withLunaraHomeOpening' ) );
} )( window.wp, window.LunaraHomeOpening );
