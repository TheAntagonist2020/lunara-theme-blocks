( function ( blocks, blockEditor, components, element, i18n, serverSideRender, homepageEditor ) {
    'use strict';

    var el = element.createElement;
    var __ = i18n.__;
    var InspectorControls = blockEditor.InspectorControls;
    var MediaUpload = blockEditor.MediaUpload;
    var PanelBody = components.PanelBody;
    var Button = components.Button;
    var TextControl = components.TextControl;
    var TextareaControl = components.TextareaControl;
    var SelectControl = components.SelectControl;
    var RangeControl = components.RangeControl;
    var ServerSideRender = serverSideRender;
    homepageEditor = homepageEditor || {};

    /*
     * 5.0.0: every Lunara block uses block API version 3 and hands the editor
     * its own wrapper. The server registered some of these blocks as version 3
     * while their edit() printed no wrapper, so the editor had nothing to
     * select, drag or place a toolbar on.
     */
    function registerLunaraBlock( name, settings ) {
        var edit = settings.edit;
        var useBlockProps = blockEditor.useBlockProps;
        if ( ! useBlockProps ) {
            return blocks.registerBlockType( name, settings );
        }
        return blocks.registerBlockType( name, Object.assign( {}, settings, {
            apiVersion: 3,
            edit: function ( props ) {
                useDesignDraft();
                return el.apply( null, [ 'div', useBlockProps( { className: 'lunara-editor-block' } ) ].concat( edit( props ) ) );
            }
        } ) );
    }

    var CANVAS_PRESETS = {
        dark: { label: 'Dark Navy', bg: '#0a1520', heading: '#fafbfc', body: '#cbd5e1', accent: '#c9a961' },
        ivory: { label: 'Warm Ivory', bg: '#f3ede2', heading: '#111827', body: '#1f2937', accent: '#7c5d23' }
    };

    var CANVAS_ATTRS = {
        canvasSurface: { type: 'string', default: 'default' },
        canvasBg: { type: 'string', default: '' },
        canvasHeading: { type: 'string', default: '' },
        canvasBody: { type: 'string', default: '' },
        canvasAccent: { type: 'string', default: '' },
        canvasPadding: { type: 'string', default: 'default' },
        canvasPreviewMode: { type: 'string', default: 'live' }
    };

    function parseHex( hex ) {
        if ( typeof hex !== 'string' ) { return null; }
        var clean = hex.trim().replace( /^#/, '' );
        if ( /^[a-f0-9]{3}$/i.test( clean ) ) {
            clean = clean.split( '' ).map( function ( c ) { return c + c; } ).join( '' );
        }
        if ( ! /^[a-f0-9]{6}$/i.test( clean ) ) { return null; }
        return [
            parseInt( clean.slice( 0, 2 ), 16 ),
            parseInt( clean.slice( 2, 4 ), 16 ),
            parseInt( clean.slice( 4, 6 ), 16 )
        ];
    }

    function luminance( rgb ) {
        var vals = rgb.map( function ( v ) {
            var s = v / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow( ( s + 0.055 ) / 1.055, 2.4 );
        } );
        return 0.2126 * vals[ 0 ] + 0.7152 * vals[ 1 ] + 0.0722 * vals[ 2 ];
    }

    function contrastRatio( bgHex, fgHex ) {
        var bg = parseHex( bgHex );
        var fg = parseHex( fgHex );
        if ( ! bg || ! fg ) { return null; }
        var l1 = luminance( bg );
        var l2 = luminance( fg );
        return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
    }

    function resolveCanvasColors( attrs ) {
        var surface = attrs.canvasSurface || 'default';
        var base = CANVAS_PRESETS[ surface ] || CANVAS_PRESETS.dark;
        return {
            bg: parseHex( attrs.canvasBg ) ? attrs.canvasBg : base.bg,
            heading: parseHex( attrs.canvasHeading ) ? attrs.canvasHeading : base.heading,
            body: parseHex( attrs.canvasBody ) ? attrs.canvasBody : base.body,
            accent: parseHex( attrs.canvasAccent ) ? attrs.canvasAccent : base.accent
        };
    }

    function contrastBadge( attrs ) {
        var colors = resolveCanvasColors( attrs || {} );
        var ratio = contrastRatio( colors.bg, colors.body );
        if ( ! ratio ) { return null; }
        var pass = ratio >= 4.5;
        var tier = ratio >= 7 ? 'AAA' : ( pass ? 'AA' : 'LOW' );
        return el( 'span', {
            className: 'lunara-canvas-contrast-badge ' + ( pass ? 'is-pass' : 'is-warn' ),
            title: __( 'Body text vs background contrast', 'lunara-film' )
        }, ratio.toFixed( 1 ) + ':1 · ' + tier );
    }

    function canvasColorRow( label, value, fallback, onChange ) {
        var swatchVal = parseHex( value ) ? value : fallback;
        return el( 'div', { className: 'lunara-canvas-color-row' },
            el( 'input', {
                type: 'color',
                'aria-label': label,
                value: swatchVal,
                onChange: function ( e ) { onChange( e && e.target ? e.target.value : '' ); }
            } ),
            el( 'div', { style: { flex: '1 1 auto' } },
                el( 'label', { style: { display: 'block', fontSize: '12px', fontWeight: 600, marginBottom: '2px' } }, label ),
                el( 'input', {
                    type: 'text',
                    className: 'components-text-control__input',
                    value: value || '',
                    placeholder: fallback,
                    onChange: function ( e ) { onChange( e && e.target ? e.target.value : '' ); }
                } )
            )
        );
    }

    function canvasInspectorPanel( props ) {
        var attrs = props.attributes || {};
        var surface = attrs.canvasSurface || 'default';
        var padding = attrs.canvasPadding || 'default';
        var colors = resolveCanvasColors( attrs );
        var set = function ( next ) {
            if ( typeof props.setAttributes === 'function' ) {
                props.setAttributes( next );
            }
        };

        return el( PanelBody, { title: __( 'Surface & Colors', 'lunara-film' ), initialOpen: false },
            el( 'div', { className: 'lunara-canvas-presets' },
                [
                    { id: 'default', label: __( 'Theme Default', 'lunara-film' ) },
                    { id: 'dark', label: __( 'Dark Navy', 'lunara-film' ) },
                    { id: 'ivory', label: __( 'Warm Ivory', 'lunara-film' ) },
                    { id: 'custom', label: __( 'Custom', 'lunara-film' ) }
                ].map( function ( preset ) {
                    return el( Button, {
                        key: preset.id,
                        variant: surface === preset.id ? 'primary' : 'secondary',
                        onClick: function () {
                            if ( preset.id === 'default' ) {
                                set( { canvasSurface: 'default', canvasBg: '', canvasHeading: '', canvasBody: '', canvasAccent: '' } );
                            } else if ( CANVAS_PRESETS[ preset.id ] ) {
                                set( {
                                    canvasSurface: preset.id,
                                    canvasBg: CANVAS_PRESETS[ preset.id ].bg,
                                    canvasHeading: CANVAS_PRESETS[ preset.id ].heading,
                                    canvasBody: CANVAS_PRESETS[ preset.id ].body,
                                    canvasAccent: CANVAS_PRESETS[ preset.id ].accent
                                } );
                            } else {
                                set( { canvasSurface: 'custom' } );
                            }
                        }
                    }, preset.label );
                } )
            ),
            canvasColorRow( __( 'Background', 'lunara-film' ), attrs.canvasBg, colors.bg, function ( v ) { set( { canvasSurface: 'custom', canvasBg: v } ); } ),
            canvasColorRow( __( 'Heading / Ink', 'lunara-film' ), attrs.canvasHeading, colors.heading, function ( v ) { set( { canvasSurface: 'custom', canvasHeading: v } ); } ),
            canvasColorRow( __( 'Body Text', 'lunara-film' ), attrs.canvasBody, colors.body, function ( v ) { set( { canvasSurface: 'custom', canvasBody: v } ); } ),
            canvasColorRow( __( 'Accent / Gold', 'lunara-film' ), attrs.canvasAccent, colors.accent, function ( v ) { set( { canvasSurface: 'custom', canvasAccent: v } ); } ),
            el( 'div', { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: '8px', marginBottom: '12px' } },
                el( 'span', { style: { fontSize: '12px', fontWeight: 600 } }, __( 'Contrast', 'lunara-film' ) ),
                contrastBadge( attrs )
            ),
            el( 'p', { style: { fontSize: '12px', fontWeight: 600, margin: '8px 0 6px' } }, __( 'Vertical Spacing', 'lunara-film' ) ),
            el( 'div', { style: { display: 'flex', gap: '6px', marginBottom: '12px' } },
                [
                    { id: 'default', label: __( 'Default', 'lunara-film' ) },
                    { id: 'compact', label: __( 'Compact', 'lunara-film' ) },
                    { id: 'spacious', label: __( 'Spacious', 'lunara-film' ) }
                ].map( function ( opt ) {
                    return el( Button, {
                        key: opt.id,
                        variant: padding === opt.id ? 'primary' : 'secondary',
                        onClick: function () { set( { canvasPadding: opt.id } ); }
                    }, opt.label );
                } )
            ),
            el( Button, {
                variant: 'tertiary',
                onClick: function () {
                    set( {
                        canvasSurface: 'default',
                        canvasBg: '',
                        canvasHeading: '',
                        canvasBody: '',
                        canvasAccent: '',
                        canvasPadding: 'default'
                    } );
                }
            }, __( 'Reset to theme default', 'lunara-film' ) )
        );
    }

    function canvasSurfaceShell( name, title, description, props ) {
        var attrs = ( props && props.attributes ) ? props.attributes : {};
        var mode = attrs.canvasPreviewMode === 'card' ? 'card' : 'live';
        var canLive = Boolean( ServerSideRender );
        var showLive = canLive && mode === 'live';

        // The bar shows on the selected block only, so the canvas reads as the page.
        var showBar = ! showLive || ! props || props.isSelected !== false;

        return el( 'div', { className: 'lunara-canvas-editor-shell' + ( showLive ? ' is-live' : '' ), 'data-lunara-canvas-block': name },
            ! showBar ? null : el( 'div', { className: 'lunara-canvas-editor-bar' },
                el( 'span', { className: 'lunara-canvas-editor-bar__title' },
                    el( 'span', { className: 'lunara-canvas-editor-bar__tag' }, __( 'Lunara Film', 'lunara-film' ) ),
                    title
                ),
                el( 'div', { className: 'lunara-canvas-editor-bar__actions' },
                    contrastBadge( attrs ),
                    canLive && props && typeof props.setAttributes === 'function' ? el( Button, {
                        variant: 'secondary',
                        onClick: function () {
                            props.setAttributes( { canvasPreviewMode: showLive ? 'card' : 'live' } );
                        }
                    }, showLive ? __( 'Compact card', 'lunara-film' ) : __( 'Live canvas', 'lunara-film' ) ) : null
                )
            ),
            showLive ? preview( name, props ) : homepageSectionCard( name, title, description )
        );
    }

    /** The key of the unsaved design settings (lunara-editor-settings.js), or ''. */
    function designDraft( select ) {
        var design = select( 'lunara/design' );
        return design ? design.getDraft() : '';
    }

    /** A block draws its preview again when the design draft changes. */
    function useDesignDraft() {
        var data = window.wp && window.wp.data;
        return data && data.useSelect ? data.useSelect( designDraft, [] ) : '';
    }

    /** The page a preview belongs to, for blocks that read its title, author or image. */
    function currentPostArgs() {
        var data = window.wp && window.wp.data;
        var editor = data && data.select ? data.select( 'core/editor' ) : null;
        var id = editor && editor.getCurrentPostId ? Number( editor.getCurrentPostId() ) : 0;
        var draft = data && data.select ? designDraft( data.select ) : '';
        return Object.assign( id > 0 ? { post_id: id } : {}, draft ? { 'lunara-design': draft } : {} );
    }

    function preview( name, props ) {
        var attrs = ( props && props.attributes ) ? props.attributes : {};
        var styleVars = {};
        if ( attrs.canvasSurface === 'dark' || attrs.canvasSurface === 'ivory' ) {
            var preset = CANVAS_PRESETS[ attrs.canvasSurface ];
            styleVars[ '--lunara-canvas-bg' ] = preset.bg;
            styleVars[ '--lunara-canvas-heading' ] = preset.heading;
            styleVars[ '--lunara-canvas-body' ] = preset.body;
            styleVars[ '--lunara-canvas-accent' ] = preset.accent;
        }
        if ( parseHex( attrs.canvasBg ) ) { styleVars[ '--lunara-canvas-bg' ] = attrs.canvasBg; }
        if ( parseHex( attrs.canvasHeading ) ) { styleVars[ '--lunara-canvas-heading' ] = attrs.canvasHeading; }
        if ( parseHex( attrs.canvasBody ) ) { styleVars[ '--lunara-canvas-body' ] = attrs.canvasBody; }
        if ( parseHex( attrs.canvasAccent ) ) { styleVars[ '--lunara-canvas-accent' ] = attrs.canvasAccent; }
        var hasCustom = attrs.canvasSurface && attrs.canvasSurface !== 'default' || Object.keys( styleVars ).length > 0;
        var wrapperProps = { className: 'lunara-block-preview' + ( hasCustom ? ' lunara-canvas-block' : '' ) };
        if ( hasCustom ) {
            wrapperProps[ 'data-lunara-canvas-surface' ] = attrs.canvasSurface && attrs.canvasSurface !== 'default' ? attrs.canvasSurface : 'custom';
            wrapperProps.style = styleVars;
        }
        if ( attrs.canvasPadding && attrs.canvasPadding !== 'default' ) {
            wrapperProps[ 'data-lunara-canvas-padding' ] = attrs.canvasPadding;
        }
        return el( 'div', wrapperProps,
            el( ServerSideRender, {
                block: name,
                attributes: attrs,
                urlQueryArgs: currentPostArgs()
            } )
        );
    }

    function countControl( label, value, onChange ) {
        return el( RangeControl, {
            label: label,
            value: value,
            min: 1,
            max: 24,
            onChange: function ( next ) {
                onChange( Number.isFinite( next ) ? next : 1 );
            }
        } );
    }

    function homepageSectionCard( name, title, description ) {
        var sections = homepageEditor.sections || {};
        var section = sections[ name ] || {};
        var actions = [];

        if ( section.editUrl ) {
            actions.push( el( 'a', { className: 'components-button is-primary', href: section.editUrl, key: 'edit' }, section.editLabel || __( 'Open in Site Studio', 'lunara-film' ) ) );
        }
        if ( section.viewUrl ) {
            actions.push( el( 'a', { className: 'components-button is-secondary', href: section.viewUrl, target: '_blank', rel: 'noopener noreferrer', key: 'view' }, __( 'View Section', 'lunara-film' ) ) );
        }

        return el(
            'div',
            { className: 'lunara-homepage-editor-card' + ( section.fixed ? ' is-fixed' : '' ), 'data-lunara-home-section': name },
            el(
                'div',
                { className: 'lunara-homepage-editor-card__heading' },
                el( 'span', { className: 'lunara-homepage-editor-card__kicker' }, __( 'Homepage section', 'lunara-film' ) ),
                el( 'h3', {}, title )
            ),
            el( 'p', { className: 'lunara-homepage-editor-card__description' }, section.description || description ),
            section.status ? el( 'p', { className: 'lunara-homepage-editor-card__status' }, section.status ) : null,
            section.fixed ? el( 'strong', { className: 'lunara-homepage-editor-card__fixed' }, __( 'Fixed by Hero Command', 'lunara-film' ) ) : null,
            actions.length ? el( 'div', { className: 'lunara-homepage-editor-card__actions' }, actions ) : null
        );
    }

    registerLunaraBlock( 'lunara/home', {
        title: __( 'Lunara Film Home', 'lunara-film' ),
        icon: 'admin-home',
        category: 'lunara',
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return preview( 'lunara/home', props );
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/reviews', {
        title: __( 'Lunara Film Reviews Grid', 'lunara-film' ),
        icon: 'format-gallery',
        category: 'lunara',
        attributes: {
            count: { type: 'number', default: 6 }
        },
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Reviews', 'lunara-film' ) },
                        countControl( __( 'Number of reviews', 'lunara-film' ), props.attributes.count, function ( value ) {
                            props.setAttributes( { count: value } );
                        } )
                    )
                ),
                preview( 'lunara/reviews', props )
            ];
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/posts', {
        title: __( 'Lunara Film Posts Grid', 'lunara-film' ),
        icon: 'grid-view',
        category: 'lunara',
        attributes: {
            category: { type: 'string', default: '' },
            count: { type: 'number', default: 6 }
        },
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Posts', 'lunara-film' ) },
                        el( TextControl, {
                            label: __( 'Category slug', 'lunara-film' ),
                            value: props.attributes.category,
                            onChange: function ( value ) {
                                props.setAttributes( { category: value } );
                            }
                        } ),
                        countControl( __( 'Number of posts', 'lunara-film' ), props.attributes.count, function ( value ) {
                            props.setAttributes( { count: value } );
                        } )
                    )
                ),
                preview( 'lunara/posts', props )
            ];
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/carousel', {
        title: __( 'Lunara Film Carousel', 'lunara-film' ),
        icon: 'images-alt2',
        category: 'lunara',
        attributes: {
            set: { type: 'string', default: 'homepage' },
            limit: { type: 'number', default: -1 }
        },
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Carousel', 'lunara-film' ) },
                        el( TextControl, {
                            label: __( 'Slide set slug', 'lunara-film' ),
                            value: props.attributes.set,
                            onChange: function ( value ) {
                                props.setAttributes( { set: value } );
                            }
                        } ),
                        el( TextControl, {
                            label: __( 'Limit (-1 for all)', 'lunara-film' ),
                            type: 'number',
                            value: props.attributes.limit,
                            onChange: function ( value ) {
                                props.setAttributes( { limit: parseInt( value, 10 ) || -1 } );
                            }
                        } )
                    )
                ),
                preview( 'lunara/carousel', props )
            ];
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/still', {
        title: __( 'Lunara Film Still', 'lunara-film' ),
        icon: 'format-image',
        category: 'lunara',
        attributes: {
            url: { type: 'string', default: '' },
            alt: { type: 'string', default: '' },
            caption: { type: 'string', default: '' },
            kicker: { type: 'string', default: '' },
            style: { type: 'string', default: 'default' },
            loading: { type: 'string', default: 'lazy' }
        },
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Still', 'lunara-film' ) },
                        el( TextControl, {
                            label: __( 'Image URL', 'lunara-film' ),
                            value: props.attributes.url,
                            onChange: function ( value ) {
                                props.setAttributes( { url: value } );
                            }
                        } ),
                        el( TextControl, {
                            label: __( 'Alt text', 'lunara-film' ),
                            value: props.attributes.alt,
                            onChange: function ( value ) {
                                props.setAttributes( { alt: value } );
                            }
                        } ),
                        el( TextControl, {
                            label: __( 'Kicker', 'lunara-film' ),
                            value: props.attributes.kicker,
                            onChange: function ( value ) {
                                props.setAttributes( { kicker: value } );
                            }
                        } ),
                        el( TextareaControl, {
                            label: __( 'Caption', 'lunara-film' ),
                            value: props.attributes.caption,
                            onChange: function ( value ) {
                                props.setAttributes( { caption: value } );
                            }
                        } ),
                        el( SelectControl, {
                            label: __( 'Style', 'lunara-film' ),
                            value: props.attributes.style,
                            options: [
                                { label: 'Default', value: 'default' },
                                { label: 'Full', value: 'full' },
                                { label: 'Hero', value: 'hero' },
                                { label: 'Inset', value: 'inset' },
                                { label: 'Left', value: 'left' },
                                { label: 'Right', value: 'right' },
                                { label: 'Pair', value: 'pair' }
                            ],
                            onChange: function ( value ) {
                                props.setAttributes( { style: value } );
                            }
                        } )
                    )
                ),
                preview( 'lunara/still', props )
            ];
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/debrief', {
        title: __( 'Lunara Film Debrief', 'lunara-film' ),
        icon: 'editor-ul',
        category: 'lunara',
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return preview( 'lunara/debrief', props );
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/pair-it-with', {
        title: __( 'Lunara Film Pair It With', 'lunara-film' ),
        icon: 'editor-insertmore',
        category: 'lunara',
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return preview( 'lunara/pair-it-with', props );
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/where-to-watch', {
        title: __( 'Lunara Film Where To Watch', 'lunara-film' ),
        icon: 'visibility',
        category: 'lunara',
        attributes: {
            imdb: { type: 'string', default: '' },
            region: { type: 'string', default: 'US' }
        },
        supports: { html: false, align: [ 'wide', 'full' ] },
        edit: function ( props ) {
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Where To Watch', 'lunara-film' ) },
                        el( TextControl, {
                            label: __( 'IMDb title ID', 'lunara-film' ),
                            value: props.attributes.imdb,
                            placeholder: 'tt1234567',
                            onChange: function ( value ) {
                                props.setAttributes( { imdb: value } );
                            }
                        } ),
                        el( TextControl, {
                            label: __( 'Region', 'lunara-film' ),
                            value: props.attributes.region,
                            onChange: function ( value ) {
                                props.setAttributes( { region: value.toUpperCase() } );
                            }
                        } )
                    )
                ),
                preview( 'lunara/where-to-watch', props )
            ];
        },
        save: function () {
            return null;
        }
    } );

    /* ── Homepage section kit (focused editor, 3.2.37) ─────────────────────
       These six blocks remain the stored homepage composition. Their public
       dynamic callbacks are unchanged; compact editor cards prevent the
       block editor from downloading and laying out the entire live site. */

    function sectionBlock( name, title, icon, description ) {
        registerLunaraBlock( name, {
            title: title,
            icon: icon,
            category: 'lunara',
            description: description,
            attributes: Object.assign( {}, CANVAS_ATTRS ),
            supports: { html: false, reusable: false, multiple: false },
            edit: function ( props ) {
                return [
                    el( InspectorControls, {}, canvasInspectorPanel( props ) ),
                    canvasSurfaceShell( name, title, description, props )
                ];
            },
            save: function () {
                return null;
            }
        } );
    }

    registerLunaraBlock( 'lunara/cinematic-hero', {
        title: __( 'Homepage: Cinematic Hero', 'lunara-film' ),
        icon: 'cover-image',
        category: 'lunara',
        description: __( 'The rotating cinematic hero. Slides are curated in Control Desk → Hero Command; the fields below shape the single-slide fallback.', 'lunara-film' ),
        attributes: Object.assign( {
            overrideImageId: { type: 'number', default: 0 },
            overrideKicker: { type: 'string', default: '' },
            overrideTitle: { type: 'string', default: '' },
            overrideExcerpt: { type: 'string', default: '' },
            overrideUrl: { type: 'string', default: '' },
            overrideCta: { type: 'string', default: '' }
        }, CANVAS_ATTRS ),
        supports: { html: false, reusable: false, multiple: false },
        edit: function ( props ) {
            function text( label, key ) {
                return el( TextControl, {
                    label: label,
                    value: props.attributes[ key ] || '',
                    onChange: function ( value ) {
                        var next = {};
                        next[ key ] = value || '';
                        props.setAttributes( next );
                    }
                } );
            }
            function textarea( label, key ) {
                return el( TextareaControl, {
                    label: label,
                    value: props.attributes[ key ] || '',
                    onChange: function ( value ) {
                        var next = {};
                        next[ key ] = value || '';
                        props.setAttributes( next );
                    }
                } );
            }
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Hero', 'lunara-film' ) },
                        el( 'p', { style: { opacity: 0.75 } },
                            __( 'The slide deck and overlay dial live in Control Desk → Hero Command. These overrides apply only when the hero falls back to a single static slide.', 'lunara-film' )
                        ),
                        MediaUpload && Button ? el( MediaUpload, {
                            onSelect: function ( media ) { props.setAttributes( { overrideImageId: media && media.id ? media.id : 0 } ); },
                            allowedTypes: [ 'image' ],
                            value: props.attributes.overrideImageId,
                            render: function ( mediaControl ) {
                                return el(
                                    'div',
                                    { className: 'lunara-homepage-editor-media-control' },
                                    el( Button, { onClick: mediaControl.open, variant: 'secondary' }, props.attributes.overrideImageId ? __( 'Replace fallback hero image', 'lunara-film' ) : __( 'Select fallback hero image', 'lunara-film' ) ),
                                    props.attributes.overrideImageId ? el( Button, { onClick: function () { props.setAttributes( { overrideImageId: 0 } ); }, variant: 'tertiary' }, __( 'Clear', 'lunara-film' ) ) : null
                                );
                            }
                        } ) : null,
                        text( __( 'Fallback kicker', 'lunara-film' ), 'overrideKicker' ),
                        text( __( 'Fallback title', 'lunara-film' ), 'overrideTitle' ),
                        textarea( __( 'Fallback excerpt', 'lunara-film' ), 'overrideExcerpt' ),
                        text( __( 'Fallback link URL', 'lunara-film' ), 'overrideUrl' ),
                        text( __( 'Fallback CTA label', 'lunara-film' ), 'overrideCta' )
                    ),
                    canvasInspectorPanel( props )
                ),
                canvasSurfaceShell(
                    'lunara/cinematic-hero',
                    __( 'Homepage: Cinematic Hero', 'lunara-film' ),
                    __( 'The rotating cinematic lead. Use Hero Command while the front-door mode is active.', 'lunara-film' ),
                    props
                )
            ];
        },
        save: function () {
            return null;
        }
    } );

    registerLunaraBlock( 'lunara/latest-reviews', {
        title: __( 'Homepage: Latest Reviews', 'lunara-film' ),
        icon: 'star-filled',
        category: 'lunara',
        description: __( 'A curated or newest-first Reviews grid with per-instance heading and CTA overrides.', 'lunara-film' ),
        attributes: Object.assign( {
            source: { type: 'string', default: 'curated' },
            count: { type: 'number', default: 8 },
            heading: { type: 'string', default: '' },
            kicker: { type: 'string', default: '' },
            ctaLabel: { type: 'string', default: '' },
            ctaUrl: { type: 'string', default: '' }
        }, CANVAS_ATTRS ),
        supports: { html: false, reusable: false, multiple: false },
        edit: function ( props ) {
            if ( homepageEditor.reviewsCarouselAdopted === true ) {
                return [
                    el( InspectorControls, {},
                        el( PanelBody, { title: __( 'Latest Reviews', 'lunara-film' ) },
                            el( 'p', {}, __( 'Stories, images, order and rotation are managed in Site Studio. Your earlier block settings are retained.', 'lunara-film' ) ),
                            homepageEditor.reviewsCarouselUrl ? el( 'a', { href: homepageEditor.reviewsCarouselUrl, className: 'button button-primary' }, __( 'Edit Latest Reviews', 'lunara-film' ) ) : el( 'p', {}, __( 'Ask a site administrator to update this carousel.', 'lunara-film' ) )
                        ),
                        canvasInspectorPanel( props )
                    ),
                    canvasSurfaceShell( 'lunara/latest-reviews', __( 'Homepage: Latest Reviews', 'lunara-film' ), __( 'The portrait Reviews carousel, managed in Site Studio.', 'lunara-film' ), props )
                ];
            }
            return [
                el( InspectorControls, {},
                    el( PanelBody, { title: __( 'Latest Reviews Settings', 'lunara-film' ) },
                        el( SelectControl, {
                            label: __( 'Source', 'lunara-film' ),
                            value: props.attributes.source || 'curated',
                            options: [
                                { label: __( 'Homepage curated shelf', 'lunara-film' ), value: 'curated' },
                                { label: __( 'Newest reviews', 'lunara-film' ), value: 'latest' },
                                { label: __( 'Top homepage showcase', 'lunara-film' ), value: 'hero' }
                            ],
                            onChange: function ( value ) { props.setAttributes( { source: value || 'curated' } ); }
                        } ),
                        el( TextControl, {
                            label: __( 'Count', 'lunara-film' ),
                            type: 'number',
                            value: props.attributes.count,
                            onChange: function ( value ) { props.setAttributes( { count: Math.max( 1, Math.min( 24, parseInt( value, 10 ) || 8 ) ) } ); }
                        } ),
                        el( TextControl, { label: __( 'Heading override', 'lunara-film' ), value: props.attributes.heading || '', onChange: function ( value ) { props.setAttributes( { heading: value || '' } ); } } ),
                        el( TextControl, { label: __( 'Kicker override', 'lunara-film' ), value: props.attributes.kicker || '', onChange: function ( value ) { props.setAttributes( { kicker: value || '' } ); } } ),
                        el( TextControl, { label: __( 'CTA label override', 'lunara-film' ), value: props.attributes.ctaLabel || '', onChange: function ( value ) { props.setAttributes( { ctaLabel: value || '' } ); } } ),
                        el( TextControl, { label: __( 'CTA URL override', 'lunara-film' ), value: props.attributes.ctaUrl || '', onChange: function ( value ) { props.setAttributes( { ctaUrl: value || '' } ); } } )
                    ),
                    canvasInspectorPanel( props )
                ),
                canvasSurfaceShell(
                    'lunara/latest-reviews',
                    __( 'Homepage: Latest Reviews', 'lunara-film' ),
                    __( 'The curated Reviews shelf, with newest Reviews as its safe fallback.', 'lunara-film' ),
                    props
                )
            ];
        },
        save: function () {
            return null;
        }
    } );

    sectionBlock(
        'lunara/journal-lane',
        __( 'Homepage: Journal Lane', 'lunara-film' ),
        'editor-ul',
        __( 'The Journal home grid: 1 lead card + 3 supporting cards from the most recent dispatch posts.', 'lunara-film' )
    );

    sectionBlock(
        'lunara/oscar-picks',
        __( 'Homepage: Oscar Picks', 'lunara-film' ),
        'awards',
        __( 'Horizontal carousel of curated behind-the-scenes Oscar pick cards.', 'lunara-film' )
    );

    sectionBlock(
        'lunara/oscar-facts',
        __( 'Homepage: Oscar Facts', 'lunara-film' ),
        'lightbulb',
        __( 'Text-forward Oscar fact cards in a horizontal carousel.', 'lunara-film' )
    );

    sectionBlock(
        'lunara/pairing-desk',
        __( 'Homepage: Stills that Rhyme', 'lunara-film' ),
        'screenoptions',
        __( 'Two films, one image idea: the lead review\'s still beside its Theme Echo film\'s. Falls back to the Pair It With desk.', 'lunara-film' )
    );

    sectionBlock(
        'lunara/running-order',
        __( 'Homepage: The Review Wall', 'lunara-film' ),
        'grid-view',
        __( 'All reviews as small posters: by score, by year or newest first, with a search, and links to the newest reviews.', 'lunara-film' )
    );

    sectionBlock(
        'lunara/ledger-band',
        __( 'Homepage: The Oscar Ledger', 'lunara-film' ),
        'awards',
        __( 'The intermission band: live ceremony count, Ledger totals, the door to the portal, five Best Picture posters.', 'lunara-film' )
    );

    // The page blocks (lunara-page-blocks.js) share these parts.
    window.LunaraBlockKit = {
        attributes: CANVAS_ATTRS,
        inspector: canvasInspectorPanel,
        register: registerLunaraBlock,
        shell: canvasSurfaceShell
    };

    /* ── End homepage section kit ─────────────────────────────────────── */
} )(
    window.wp.blocks,
    window.wp.blockEditor,
    window.wp.components,
    window.wp.element,
    window.wp.i18n,
    window.wp.serverSideRender,
    window.LunaraHomepageEditorConfig
);
