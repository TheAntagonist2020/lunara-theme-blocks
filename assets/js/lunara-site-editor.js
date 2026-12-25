/* global window, document */
/**
 * The Site Editor blocks (5.1.0): the sections of each template, and the pieces
 * of the header and footer (inc/site-editor.php).
 *
 * A section shows the real thing: it is cut out of the visitor's version of a
 * sample page, with that page's own styles.
 */
( function ( wp, config, publicPage ) {
    'use strict';

    if ( ! wp || ! wp.blocks || ! config || ! publicPage ) { return; }

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var __ = wp.i18n.__;
    var components = wp.components;
    var data = wp.data;
    var editor = wp.blockEditor;

    /* ------------------------------------------------------ Where we are ---- */

    /** The shipped template behind the one that is open: 'single-review-heat' is a 'single-review'. */
    function templateFor( slug ) {
        var match = '';
        Object.keys( config.templates ).forEach( function ( name ) {
            if ( ( slug === name || slug.indexOf( name + '-' ) === 0 ) && name.length > match.length ) { match = name; }
        } );
        return match;
    }

    /** @return {string} The template in the canvas, or '' for a part, a page or a pattern. */
    function openTemplate( select ) {
        var store = select( 'core/editor' );
        if ( ! store || store.getCurrentPostType() !== 'wp_template' ) { return ''; }
        return templateFor( String( store.getCurrentPostId() || '' ).split( '//' ).pop() );
    }

    function sampleUrl( template ) {
        return template ? config.templates[ template ].url : config.home;
    }

    /* ---------------------------------------------------------- Previews ---- */

    function clean( node ) {
        var copy = node.cloneNode( true );
        copy.querySelectorAll( 'script, noscript' ).forEach( function ( extra ) { extra.remove(); } );
        copy.querySelectorAll( 'img[loading]' ).forEach( function ( image ) { image.removeAttribute( 'loading' ); } );
        return copy;
    }

    /** A section inside empty copies of its parents, so the page's own CSS still finds it. */
    function inPlace( node, stop ) {
        var html = clean( node );
        for ( var parent = node.parentElement; parent && parent !== stop; parent = parent.parentElement ) {
            var shell = parent.cloneNode( false );
            shell.classList.add( 'lunara-preview-shell' );
            shell.appendChild( html );
            html = shell;
        }
        return html.outerHTML;
    }

    function findSection( page, template, section ) {
        var main = page.querySelector( 'main#main' );
        if ( ! main ) { return ''; }
        var spec = config.templates[ template ].sections[ section ];
        if ( ! spec ) { return ''; } // A template can hold a section that the theme does not have any more.
        if ( ! spec[ 0 ] ) { return inPlace( main, page.body ); }
        var node = main.querySelector( '.' + spec[ 0 ] );
        return node ? inPlace( node, page.body ) : '';
    }

    /** HTML from the sample page. */
    function usePublicHtml( page, find ) {
        var state = useState( null );
        // A design draft gives the page another address.
        var url = data.useSelect( function () { return publicPage.address( page ); }, [ page ] );
        useEffect( function () {
            var current = true;
            publicPage.read( url ).then( function ( result ) {
                if ( current ) { state[ 1 ]( result ? find( result.page ) : '' ); }
            } );
            return function () { current = false; };
        }, [ url ] );
        return state[ 0 ];
    }

    function Preview( props ) {
        var html = usePublicHtml( props.url, props.find );
        if ( html === null ) { return el( components.Placeholder, { label: props.label }, el( components.Spinner ) ); }
        if ( ! html ) {
            return el( components.Placeholder, { label: props.label }, __( 'The sample page has no such section. It shows on the pages that have one.', 'lunara-film' ) );
        }
        return el( 'div', { className: 'lunara-block-preview', dangerouslySetInnerHTML: { __html: html } } );
    }

    /* ---------------------------------------------------------- Sections ---- */

    function sectionLabel( template, section ) {
        var spec = template && config.templates[ template ].sections[ section ];
        return spec ? spec[ 1 ] : '';
    }

    wp.blocks.registerBlockType( 'lunara/template-section', {
        apiVersion: 3,
        title: __( 'Page section', 'lunara-film' ),
        description: __( 'One section of this page. Drag it to move it, or delete it to take it off the page.', 'lunara-film' ),
        icon: 'align-wide',
        category: 'lunara',
        attributes: { section: { type: 'string', default: 'content' } },
        supports: { html: false, reusable: false },
        __experimentalLabel: function ( attributes ) {
            return sectionLabel( openTemplate( data.select ), attributes.section ) || __( 'Page section', 'lunara-film' );
        },
        edit: function ( props ) {
            var template = data.useSelect( openTemplate, [] );
            var section = props.attributes.section;
            var children = [];
            if ( ! template ) {
                children.push( el( components.Placeholder, { key: 'none', label: __( 'Page section', 'lunara-film' ) }, __( 'This block works in a template.', 'lunara-film' ) ) );
            } else {
                var sections = config.templates[ template ].sections;
                children.push(
                    el( editor.InspectorControls, { key: 'inspector' }, el( components.PanelBody, { title: __( 'Section', 'lunara-film' ) },
                        el( components.SelectControl, {
                            label: __( 'Show', 'lunara-film' ),
                            value: section,
                            options: Object.keys( sections ).map( function ( name ) { return { value: name, label: sections[ name ][ 1 ] }; } ),
                            onChange: function ( value ) { props.setAttributes( { section: value } ); },
                            __nextHasNoMarginBottom: true,
                            __next40pxDefaultSize: true
                        } )
                    ) ),
                    el( Preview, {
                        key: template + section,
                        url: sampleUrl( template ),
                        label: sectionLabel( template, section ),
                        find: function ( page ) { return findSection( page, template, section ); }
                    } )
                );
            }
            return el( 'div', editor.useBlockProps( { className: 'lunara-editor-block' } ), children );
        },
        save: function () { return null; }
    } );

    /* ------------------------------------------------- Header and footer ---- */

    function pieceHtml( area, piece ) {
        return function ( page ) {
            var node = page.querySelector( '.lunara-' + ( area === 'header' ? 'header' : 'site-footer' ) + ' .' + config.pieces[ area ].sections[ piece ] );
            return node ? clean( node ).outerHTML : '';
        };
    }

    function registerShell( name, tag, className, innerClass, title, template ) {
        wp.blocks.registerBlockType( name, {
            apiVersion: 3,
            title: title,
            icon: tag === 'header' ? 'align-full-width' : 'align-wide',
            category: 'lunara',
            supports: { html: false, reusable: false, multiple: false },
            edit: function () {
                var inner = editor.useInnerBlocksProps( { className: innerClass }, { template: template, orientation: tag === 'header' ? 'horizontal' : 'vertical' } );
                return el( tag, editor.useBlockProps( { className: className + ' is-arranged' } ), el( 'div', inner ) );
            },
            save: function () { return el( editor.InnerBlocks.Content ); }
        } );
    }
    registerShell( 'lunara/site-header', 'header', 'lunara-header', 'lunara-header-inner', __( 'Site header', 'lunara-film' ), [ [ 'lunara/header-brand' ], [ 'lunara/header-nav' ], [ 'lunara/header-actions' ] ] );
    registerShell( 'lunara/site-footer', 'footer', 'lunara-site-footer', 'lunara-footer-inner', __( 'Site footer', 'lunara-film' ), [ [ 'lunara/footer-brand' ], [ 'lunara/footer-nav' ], [ 'lunara/footer-legal' ] ] );

    /** A piece of the header or footer: its live look, and its own settings. */
    function registerPiece( name, area, piece, title, attributes, controls, adjust ) {
        wp.blocks.registerBlockType( name, {
            apiVersion: 3,
            title: title,
            icon: 'admin-site-alt3',
            category: 'lunara',
            parent: [ 'lunara/site-' + area ],
            attributes: attributes,
            supports: { html: false, reusable: false, multiple: false },
            edit: function ( props ) {
                var html = usePublicHtml( config.home, pieceHtml( area, piece ) );
                return el( 'div', editor.useBlockProps( { className: 'lunara-shell-piece is-' + piece } ), [
                    el( editor.InspectorControls, { key: 'inspector' }, el( components.PanelBody, { title: title }, controls( props ) ) ),
                    el( 'div', { key: 'preview', className: 'lunara-block-preview', dangerouslySetInnerHTML: { __html: html ? adjust( html, props.attributes ) : '' } } )
                ] );
            },
            save: function () { return null; }
        } );
    }

    function withDom( html, change ) {
        var box = document.createElement( 'div' );
        box.innerHTML = html;
        change( box );
        return box.innerHTML;
    }

    function textField( props, key, label ) {
        return el( components.TextControl, {
            key: key,
            label: label,
            value: props.attributes[ key ],
            placeholder: __( 'Uses the current words', 'lunara-film' ),
            onChange: function ( value ) { var next = {}; next[ key ] = value; props.setAttributes( next ); },
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true
        } );
    }

    registerPiece( 'lunara/header-brand', 'header', 'brand', __( 'Header: Logo', 'lunara-film' ),
        { logoId: { type: 'integer', default: 0 }, logoUrl: { type: 'string', default: '' } },
        function ( props ) {
            return [
                el( editor.MediaUploadCheck, { key: 'upload' }, el( editor.MediaUpload, {
                    allowedTypes: [ 'image' ],
                    value: props.attributes.logoId,
                    onSelect: function ( media ) { props.setAttributes( { logoId: media.id, logoUrl: media.url } ); },
                    render: function ( upload ) { return el( components.Button, { variant: 'secondary', onClick: upload.open }, __( 'Choose another logo', 'lunara-film' ) ); }
                } ) ),
                props.attributes.logoId ? el( components.Button, { key: 'reset', variant: 'link', onClick: function () { props.setAttributes( { logoId: 0, logoUrl: '' } ); } }, __( 'Use the site logo', 'lunara-film' ) ) : null
            ];
        },
        function ( html, attributes ) {
            if ( ! attributes.logoUrl ) { return html; }
            return withDom( html, function ( box ) {
                var image = document.createElement( 'img' );
                image.className = 'lunara-header-logo lunara-header-logo-uploaded';
                image.src = attributes.logoUrl;
                box.firstElementChild.replaceChildren( image );
            } );
        }
    );

    registerPiece( 'lunara/header-actions', 'header', 'actions', __( 'Header: Search and menu', 'lunara-film' ),
        { search: { type: 'boolean', default: true } },
        function ( props ) {
            return el( components.ToggleControl, {
                label: __( 'Search button', 'lunara-film' ),
                checked: props.attributes.search,
                onChange: function ( value ) { props.setAttributes( { search: value } ); },
                __nextHasNoMarginBottom: true
            } );
        },
        function ( html, attributes ) {
            return attributes.search ? html : withDom( html, function ( box ) {
                var search = box.querySelector( '.lunara-header-search' );
                if ( search ) { search.remove(); }
            } );
        }
    );

    registerPiece( 'lunara/footer-brand', 'footer', 'brand', __( 'Footer: Logo and tagline', 'lunara-film' ),
        { tagline: { type: 'string', default: '' } },
        function ( props ) { return textField( props, 'tagline', __( 'Tagline', 'lunara-film' ) ); },
        function ( html, attributes ) {
            return ! attributes.tagline ? html : withDom( html, function ( box ) {
                var line = box.querySelector( '.lunara-footer-tagline' );
                if ( ! line ) {
                    line = document.createElement( 'p' );
                    line.className = 'lunara-footer-tagline';
                    box.firstElementChild.appendChild( line );
                }
                line.textContent = attributes.tagline;
            } );
        }
    );

    registerPiece( 'lunara/footer-legal', 'footer', 'legal', __( 'Footer: Copyright', 'lunara-film' ),
        { name: { type: 'string', default: '' } },
        function ( props ) { return textField( props, 'name', __( 'Name after the year', 'lunara-film' ) ); },
        function ( html, attributes ) {
            return ! attributes.name ? html : withDom( html, function ( box ) {
                var line = box.querySelector( '.lunara-footer-copyright' );
                if ( line ) { line.textContent = '© ' + new Date().getFullYear() + ' ' + attributes.name; }
            } );
        }
    );

    /* ------------------------------------------------------------- Links ---- */

    wp.blocks.registerBlockType( 'lunara/nav-link', {
        apiVersion: 3,
        title: __( 'Link', 'lunara-film' ),
        icon: 'admin-links',
        category: 'lunara',
        parent: [ 'lunara/header-nav', 'lunara/footer-nav' ],
        attributes: { label: { type: 'string', default: '' }, url: { type: 'string', default: '' } },
        supports: { html: false, reusable: false },
        __experimentalLabel: function ( attributes ) { return attributes.label || __( 'Link', 'lunara-film' ); },
        edit: function ( props ) {
            return el( 'span', editor.useBlockProps( { className: 'lunara-header-nav-link lunara-nav-link-edit' } ), [
                el( editor.InspectorControls, { key: 'inspector' }, el( components.PanelBody, { title: __( 'Link', 'lunara-film' ) }, [
                    textField( props, 'label', __( 'Words', 'lunara-film' ) ),
                    el( editor.__experimentalLinkControl || components.TextControl, editor.__experimentalLinkControl ? {
                        key: 'url',
                        value: props.attributes.url ? { url: props.attributes.url } : undefined,
                        settings: [],
                        onChange: function ( link ) { props.setAttributes( { url: link.url, label: props.attributes.label || link.title || '' } ); }
                    } : { key: 'url', label: __( 'Address', 'lunara-film' ), value: props.attributes.url, onChange: function ( url ) { props.setAttributes( { url: url } ); } } )
                ] ) ),
                el( editor.RichText, {
                    key: 'label',
                    tagName: 'span',
                    value: props.attributes.label,
                    allowedFormats: [],
                    placeholder: __( 'Link', 'lunara-film' ),
                    onChange: function ( value ) { props.setAttributes( { label: value } ); }
                } )
            ] );
        },
        save: function () { return null; }
    } );

    /** Links: the site's own until the button turns them into blocks. */
    function registerNav( name, area, title, read ) {
        wp.blocks.registerBlockType( name, {
            apiVersion: 3,
            title: title,
            icon: 'menu',
            category: 'lunara',
            parent: [ 'lunara/site-' + area ],
            supports: { html: false, reusable: false, multiple: false },
            edit: function ( props ) {
                var count = data.useSelect( function ( select ) { return select( 'core/block-editor' ).getBlockCount( props.clientId ); }, [ props.clientId ] );
                var html = usePublicHtml( config.home, pieceHtml( area, 'nav' ) );
                var toBlocks = function () {
                    var links = read( html || '' ).map( function ( link ) { return wp.blocks.createBlock( 'lunara/nav-link', link ); } );
                    data.dispatch( 'core/block-editor' ).replaceInnerBlocks( props.clientId, links );
                };
                var inner = editor.useInnerBlocksProps( { className: config.pieces[ area ].sections.nav + ' lunara-nav-edit' }, {
                    allowedBlocks: [ 'lunara/nav-link' ],
                    orientation: 'horizontal',
                    renderAppender: count ? editor.InnerBlocks.ButtonBlockAppender : false
                } );
                return el( 'div', editor.useBlockProps( { className: 'lunara-shell-piece is-nav' } ), [
                    el( editor.BlockControls, { key: 'bar' }, el( components.ToolbarGroup, {}, el( components.ToolbarButton, count
                        ? { onClick: function () { data.dispatch( 'core/block-editor' ).replaceInnerBlocks( props.clientId, [] ); } }
                        : { onClick: toBlocks, disabled: ! html }, count ? __( 'Use the site menu', 'lunara-film' ) : __( 'Edit the links', 'lunara-film' ) ) ) ),
                    count ? null : el( 'div', { key: 'preview', className: 'lunara-block-preview', dangerouslySetInnerHTML: { __html: html || '' } } ),
                    el( 'div', Object.assign( { key: 'links' }, inner, count ? {} : { hidden: true } ) )
                ] );
            },
            save: function () { return el( editor.InnerBlocks.Content ); }
        } );
    }

    function anchors( html ) {
        var box = document.createElement( 'div' );
        box.innerHTML = html;
        return Array.prototype.map.call( box.querySelectorAll( 'a[href]' ), function ( link ) {
            return { label: link.textContent.trim(), url: link.getAttribute( 'href' ) };
        } ).filter( function ( link ) { return link.label; } );
    }
    registerNav( 'lunara/header-nav', 'header', __( 'Header: Links', 'lunara-film' ), anchors );
    registerNav( 'lunara/footer-nav', 'footer', __( 'Footer: Links', 'lunara-film' ), anchors );

    /* ------------------------------------------------------- The canvas ---- */

    if ( ! Object.keys( config.templates ).length ) { return; }

    wp.domReady( function () {
        window.setInterval( function () {
            var store = data.select( 'core/editor' );
            var type = store && store.getCurrentPostType();
            if ( type !== 'wp_template' && type !== 'wp_template_part' ) { return; }
            var url = publicPage.address( sampleUrl( openTemplate( data.select ) ) );
            publicPage.read( url ).then( function ( result ) {
                if ( url !== publicPage.address( sampleUrl( openTemplate( data.select ) ) ) ) { return; }
                publicPage.dress( result, [ 'lunara-site-canvas' ], true );
            } );
        }, 800 );
    } );
} )( window.wp, window.LunaraSiteEditor, window.LunaraPublicPage );
