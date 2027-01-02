/* global window, document, fetch, DOMParser, MutationObserver, URL */
/**
 * The page blocks and the page canvas in the block editor (5.0.0).
 *
 * 1. Registers every block that inc/page-blocks.php describes.
 * 2. A page opens with its current layout in blocks (inc/page-canvas.php). The
 *    first save makes the blocks the page. A page that went back to its fixed
 *    layout gets one button that loads the blocks again.
 * 3. Gives the canvas the public page's own styles, so a block looks the same
 *    here as it does on the page.
 */
( function ( wp, config, kit ) {
    'use strict';

    if ( ! wp || ! wp.blocks || ! config || ! kit ) { return; }

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var components = wp.components;
    var data = wp.data;
    var canvas = config.canvas || {};
    var isArchive = canvas.kind === 'review' || canvas.kind === 'journal';

    /*
     * WordPress puts the canvas in an iframe only when every registered block
     * says API version 3. The Lunara plugins still register version 1 blocks;
     * a wrapper is all they need to work there.
     */
    wp.hooks.addFilter( 'blocks.registerBlockType', 'lunara/api-version', function ( settings, name ) {
        if ( ! /^(?:lunara-dispatch|academy-awards)\//.test( name ) || ( settings.apiVersion || 1 ) >= 2 || ! settings.edit ) { return settings; }
        var Edit = settings.edit;
        return Object.assign( {}, settings, {
            apiVersion: 3,
            edit: function ( props ) {
                return el( 'div', wp.blockEditor.useBlockProps(), el( Edit, props ) );
            }
        } );
    } );

    /* ---------------------------------------------------------- Blocks ---- */

    function fieldControl( key, field, props ) {
        var set = function ( value ) {
            var next = {};
            next[ key ] = value;
            props.setAttributes( next );
        };
        if ( field[ 1 ] === 'toggle' ) {
            return el( components.ToggleControl, { key: key, label: field[ 0 ], checked: props.attributes[ key ] !== false, onChange: set, __nextHasNoMarginBottom: true } );
        }
        if ( field[ 1 ] === 'select' ) {
            return el( components.SelectControl, {
                key: key,
                label: field[ 0 ],
                value: props.attributes[ key ] || '',
                options: Object.keys( field[ 2 ] ).map( function ( value ) { return { value: value, label: field[ 2 ][ value ] }; } ),
                onChange: set,
                __nextHasNoMarginBottom: true,
                __next40pxDefaultSize: true
            } );
        }
        if ( field[ 1 ] === 'film' ) {
            return el( window.LunaraFilmPicker.Field, { key: key, label: field[ 0 ], help: field[ 2 ], value: props.attributes[ key ] || '', onChange: set } );
        }
        return el( field[ 1 ] === 'textarea' ? components.TextareaControl : components.TextControl, {
            key: key,
            label: field[ 0 ],
            help: field[ 2 ],
            value: props.attributes[ key ] || '',
            placeholder: field[ 2 ] ? '' : __( 'Uses the page’s own words', 'lunara-film' ),
            onChange: function ( value ) { set( value || '' ); },
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true
        } );
    }

    Object.keys( config.blocks ).forEach( function ( name ) {
        var spec = config.blocks[ name ];
        var fields = spec.fields || {};
        var keys = Object.keys( fields );
        var attributes = Object.assign( {}, kit.attributes );
        keys.forEach( function ( key ) {
            attributes[ key ] = fields[ key ][ 1 ] === 'toggle' ? { type: 'boolean', default: true } : { type: 'string', default: '' };
        } );

        kit.register( name, {
            title: spec.title,
            description: spec.description,
            icon: spec.icon,
            category: 'lunara',
            attributes: attributes,
            // A section belongs to one page, and the inserter offers it there only, unless it is for any page.
            supports: { html: false, reusable: false, multiple: false, inserter: spec.group === canvas.kind || !! spec.home || ( canvas.kind !== 'home' && ( spec.group === 'any' || ( spec.group === 'page' && !! canvas.kind ) ) ) },
            edit: function ( props ) {
                return [
                    el( wp.blockEditor.InspectorControls, { key: 'inspector' },
                        keys.length ? el( components.PanelBody, { title: spec.panel || __( 'Words', 'lunara-film' ) }, keys.map( function ( key ) {
                            return fieldControl( key, fields[ key ], props );
                        } ) ) : null,
                        kit.inspector( props )
                    ),
                    kit.shell( name, spec.title, spec.description, props )
                ];
            },
            save: function () { return null; }
        } );
    } );

    /* ------------------------------------------------- The page's styles ---- */

    var publicPages = {};

    /** A page's address, dressed in the design draft of lunara-editor-settings.js when there is one. */
    function draftUrl( url ) {
        var design = data.select( 'lunara/design' );
        var key = design ? design.getDraft() : '';
        return key ? url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'lunara-design=' + key : url;
    }

    /** The visitor's version of a page: its document, its stylesheets in order, and its body classes. */
    function readPublicPage( url ) {
        publicPages[ url ] = publicPages[ url ] || fetch( url, { credentials: 'omit' } ).then( function ( response ) {
            return response.text();
        } ).then( function ( html ) {
            var page = new DOMParser().parseFromString( html, 'text/html' );
            // A visitor with JavaScript never sees what is inside <noscript>.
            page.querySelectorAll( 'noscript' ).forEach( function ( node ) { node.remove(); } );
            var sheets = Array.prototype.map.call( page.querySelectorAll( 'link[rel="stylesheet"][href], style' ), function ( node ) {
                return node.tagName === 'LINK'
                    ? { href: new URL( node.getAttribute( 'href' ), url ).href, media: node.getAttribute( 'media' ) || '' }
                    : { css: node.textContent };
            } );
            return {
                url: url,
                page: page,
                sheets: sheets,
                classes: String( page.body.className ).split( /\s+/ ).filter( function ( name ) {
                    return name && [ 'logged-in', 'admin-bar', 'customize-support' ].indexOf( name ) === -1;
                } )
            };
        } ).catch( function () { return null; } );
        return publicPages[ url ];
    }

    function keepClasses( node, classes ) {
        var add = function () {
            var missing = classes.filter( function ( name ) { return ! node.classList.contains( name ); } );
            if ( missing.length ) { node.classList.add.apply( node.classList, missing ); }
        };
        var key = classes.join( ' ' );
        if ( node.lunaraClassKey === key ) { return; }
        if ( node.lunaraClasses ) {
            // The Site Editor moved to another template: the last page's classes go.
            node.lunaraClasses.disconnect();
            node.classList.remove.apply( node.classList, node.lunaraClassKey.split( ' ' ) );
        }
        node.lunaraClassKey = key;
        add();
        node.lunaraClasses = new MutationObserver( add );
        node.lunaraClasses.observe( node, { attributes: true, attributeFilter: [ 'class' ] } );
    }

    /*
     * On the page a Home section is a child of the layout; here WordPress puts
     * its block wrappers between them. "A > section" becomes "A section".
     */
    var LAYOUT_CHILD = /(\.lunara-front-page|:is\([^()]*\.lunara-front-page[^()]*\))\s*>\s*(?=[.:])/g;

    function reachThroughWrappers( rules ) {
        Array.prototype.forEach.call( rules, function ( rule ) {
            if ( rule.selectorText && rule.selectorText.indexOf( '.lunara-front-page' ) !== -1 ) {
                var wider = rule.selectorText.replace( LAYOUT_CHILD, '$1 ' );
                if ( wider !== rule.selectorText ) { rule.selectorText = wider; }
            }
            if ( rule.cssRules && rule.cssRules.length ) { reachThroughWrappers( rule.cssRules ); }
        } );
    }

    /** In an iframe the styles can go in untouched; there is no admin page to protect. */
    function styleFrame( doc, publicPage ) {
        if ( doc.documentElement.lunaraStyles === publicPage.url ) { return; }
        doc.documentElement.lunaraStyles = publicPage.url;
        // A design draft changes the printed styles only: new words in the same places, and no flash.
        var own = doc.querySelector( 'link[href*="lunara-page-canvas.css"]' );
        var there = Array.prototype.slice.call( doc.querySelectorAll( '[data-lunara-public]' ) );
        var same = there.length === publicPage.sheets.length && there.every( function ( node, index ) {
            var sheet = publicPage.sheets[ index ];
            return node.tagName === 'LINK' ? node.href === sheet.href : ! sheet.href;
        } );
        if ( same ) {
            there.forEach( function ( node, index ) {
                var css = publicPage.sheets[ index ].css;
                if ( css === undefined || node.textContent === css ) { return; }
                node.textContent = css;
                if ( node.sheet ) { reachThroughWrappers( node.sheet.cssRules ); }
            } );
            return;
        }
        doc.querySelectorAll( '[data-lunara-public]' ).forEach( function ( node ) { node.remove(); } );
        publicPage.sheets.forEach( function ( sheet ) {
            var node = doc.createElement( sheet.href ? 'link' : 'style' );
            if ( sheet.href ) {
                node.rel = 'stylesheet';
                node.href = sheet.href;
                if ( sheet.media ) { node.media = sheet.media; }
                node.addEventListener( 'load', function () {
                    try { reachThroughWrappers( node.sheet.cssRules ); } catch ( error ) { /* A stylesheet from another host stays as it is. */ }
                } );
            } else {
                node.textContent = sheet.css;
            }
            node.setAttribute( 'data-lunara-public', '' );
            doc.head.appendChild( node );
            if ( ! sheet.href && node.sheet ) { reachThroughWrappers( node.sheet.cssRules ); }
        } );
        // The canvas rules answer last.
        if ( own ) { doc.head.appendChild( own ); }
    }

    /** Without an iframe WordPress scopes the styles to the editor canvas for us. */
    function styleWrapper( publicPage ) {
        var holder = document.getElementById( 'lunara-public-styles' );
        if ( ! wp.blockEditor.transformStyles || ( holder && holder.lunaraStyles === publicPage.url ) ) { return; }
        if ( ! holder ) {
            holder = document.createElement( 'style' );
            holder.id = 'lunara-public-styles';
            document.head.appendChild( holder );
        }
        holder.lunaraStyles = publicPage.url;
        Promise.all( publicPage.sheets.map( function ( sheet ) {
            return sheet.href
                ? fetch( sheet.href ).then( function ( response ) { return response.text(); } ).then( function ( css ) { return { css: css, baseURL: sheet.href }; } ).catch( function () { return { css: '' }; } )
                : { css: sheet.css };
        } ) ).then( function ( styles ) {
            styles = styles.map( function ( style ) {
                // The wrapper stands in for <body>, with the body's classes.
                return Object.assign( {}, style, { css: style.css.replace( /(^|[\s,{}(])(?:html\s+)?body(?=[.:[#\s,>{])/g, '$1.editor-styles-wrapper' ).replace( LAYOUT_CHILD, '$1 ' ) } );
            } );
            holder.textContent = wp.blockEditor.transformStyles( styles, '.editor-styles-wrapper' ).filter( Boolean ).join( '\n' );
        } );
    }

    /**
     * Dress the canvas as a public page.
     *
     * @param {Object}   publicPage  From readPublicPage().
     * @param {string[]} rootClasses The page's own layout classes.
     * @param {boolean}  printsTitle Whether the page prints its own title.
     */
    function dressCanvas( publicPage, rootClasses, printsTitle ) {
        if ( ! publicPage ) { return; }
        var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
        var doc = frame ? frame.contentDocument : document;
        var root = doc && doc.querySelector( '.is-root-container' );
        if ( ! root || ! doc.head ) { return; }

        var body = frame ? doc.body : root.closest( '.editor-styles-wrapper' );
        if ( frame ) { styleFrame( doc, publicPage ); } else { styleWrapper( publicPage ); }
        if ( body ) {
            keepClasses( body, publicPage.classes );
            // A second title field above the page's own title would show it twice.
            body.classList.toggle( 'lunara-prints-title', printsTitle );
        }
        keepClasses( root, [ 'lunara-page-canvas' ].concat( rootClasses ) );
        if ( ! root.id ) { root.id = 'primary'; }
    }

    // The Site Editor (lunara-site-editor.js) dresses its canvas the same way.
    window.LunaraPublicPage = { read: readPublicPage, dress: dressCanvas, address: draftUrl };

    if ( ! canvas.kind ) { return; }

    /* ------------------------------------------------- Layout to blocks ---- */

    function create( name ) {
        return wp.blocks.createBlock( name );
    }

    function isEmptyParagraph( block ) {
        return block.name === 'core/paragraph' && ! String( block.attributes.content || '' ).trim();
    }

    /** The page's saved words, in the seat the classic layout gives them. */
    function seatWords( words, blocks ) {
        if ( ! words || ! blocks.length ) { return blocks; }
        var inner = words.body ? [ wp.blocks.createBlock( 'core/group', { className: words.body }, blocks ) ] : blocks;
        if ( words.kicker ) {
            inner = [ wp.blocks.createBlock( 'core/paragraph', { className: words.kickerClass, content: words.kicker } ) ].concat( inner );
        }
        return [ wp.blocks.createBlock( 'core/group', { tagName: 'section', className: words.section }, inner ) ];
    }

    /** The page as it looks now, as a list of blocks. */
    function currentLayout( saved ) {
        // A block for any page has no place of its own in the layout; it stays with the words.
        var own = Object.keys( config.blocks ).filter( function ( name ) { return config.blocks[ name ].group !== 'any'; } );
        // Blocks this page already placed keep their place in the list and their settings.
        var placed = {};
        var rest = [];
        saved.forEach( function ( original ) {
            // A copy: the same block can not sit inside the block that replaces it.
            var block = wp.blocks.cloneBlock( original );
            if ( isEmptyParagraph( block ) || ( canvas.replaced || [] ).indexOf( block.name ) !== -1 ) { return; }
            if ( own.indexOf( block.name ) !== -1 && ! placed[ block.name ] ) {
                placed[ block.name ] = block;
            } else {
                rest.push( block );
            }
        } );
        var place = function ( name ) { return placed[ name ] || create( name ); };

        if ( canvas.kind === 'home' ) {
            var order = canvas.order || [];
            var sections = rest.filter( function ( block ) { return order.indexOf( block.name ) !== -1; } );
            var others = rest.filter( function ( block ) { return order.indexOf( block.name ) === -1; } );
            sections.sort( function ( a, b ) { return order.indexOf( a.name ) - order.indexOf( b.name ); } );
            if ( ! sections.length ) { sections = ( canvas.sections || [] ).map( create ); }
            // A section can bring others along; as blocks, each stands by itself.
            sections = sections.reduce( function ( all, block ) {
                return all.concat( block, [].concat( ( canvas.brings || {} )[ block.name ] || [] ).map( create ) );
            }, [] );
            return canvas.before.map( place ).concat( others, sections, ( canvas.after || [] ).map( create ) );
        }

        return canvas.before.map( place ).concat( seatWords( canvas.words, rest ), canvas.after.map( place ) );
    }

    var NOTICE = 'lunara-page-canvas';

    function setCanvas( on ) {
        var meta = {};
        meta[ canvas.meta ] = on;
        data.dispatch( 'core/editor' ).editPost( { meta: meta } );
    }

    function loadLayout() {
        var blockEditor = data.dispatch( 'core/block-editor' );
        var blocks = currentLayout( data.select( 'core/block-editor' ).getBlocks() );
        // replaceBlocks/insertBlocks keep the change in the editor's undo history.
        var ids = data.select( 'core/block-editor' ).getBlockOrder();
        if ( ids.length ) {
            blockEditor.replaceBlocks( ids, blocks );
        } else {
            blockEditor.insertBlocks( blocks, 0 );
        }
        setCanvas( true );
        data.dispatch( 'core/notices' ).createSuccessNotice(
            __( 'This page is now in blocks. Drag, edit or delete any of them. Save the page to put the changes on the site.', 'lunara-film' ),
            { id: NOTICE, isDismissible: true }
        );
    }

    function canvasIsOn( select ) {
        var meta = select( 'core/editor' ).getEditedPostAttribute( 'meta' );
        return !! ( meta && meta[ canvas.meta ] );
    }

    /*
     * The edit screen opened the fixed layout as blocks, and nothing is stored
     * yet. The first save of the content stores that the blocks are the page.
     */
    if ( canvas.opens && wp.apiFetch ) {
        wp.apiFetch.use( function ( options, next ) {
            var target = String( options.path || options.url || '' );
            var body = options.data;
            var id = data.select( 'core/editor' ).getCurrentPostId();
            var saves = /^(?:POST|PUT|PATCH)$/i.test( options.method || 'GET' ) && new RegExp( '/wp/v2/pages/' + id + '(?:[?&]|$)' ).test( target );
            if ( ! saves || ! body || body.content === undefined || ( body.meta && body.meta[ canvas.meta ] !== undefined ) || ! canvasIsOn( data.select ) ) {
                return next( options );
            }
            var meta = Object.assign( {}, body.meta );
            meta[ canvas.meta ] = true;
            return next( Object.assign( {}, options, { data: Object.assign( {}, body, { meta: meta } ) } ) );
        } );
    }

    function CanvasPanel() {
        var on = data.useSelect( canvasIsOn, [] );
        var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
        if ( ! Panel ) { return null; }

        var children;
        if ( isArchive ) {
            children = [
                el( 'p', { key: 'about' }, __( 'Add blocks above or below the archive. They show on the first page of the archive. Sorting, filters and page numbers stay as they are.', 'lunara-film' ) )
            ];
        } else if ( on ) {
            children = [
                el( components.ToggleControl, {
                    key: 'toggle',
                    label: __( 'The blocks are the page', 'lunara-film' ),
                    help: __( 'Turn this off and save to go back to the fixed layout. Your blocks stay here.', 'lunara-film' ),
                    checked: true,
                    onChange: function () { setCanvas( false ); },
                    __nextHasNoMarginBottom: true
                } )
            ];
        } else {
            children = [
                el( 'p', { key: 'about' }, __( 'This page uses a fixed layout. Load it into blocks to drag, edit or delete each section.', 'lunara-film' ) ),
                el( components.Button, { key: 'load', variant: 'primary', onClick: loadLayout }, __( 'Load this page into blocks', 'lunara-film' ) )
            ];
        }
        children.push( el( 'p', { key: 'view' }, el( 'a', { href: canvas.viewUrl, target: '_blank', rel: 'noopener noreferrer' }, __( 'View the page', 'lunara-film' ) ) ) );

        return el( Panel, { name: 'lunara-page-canvas', title: __( 'Page layout', 'lunara-film' ), className: 'lunara-page-canvas-panel' }, children );
    }

    if ( wp.plugins ) {
        wp.plugins.registerPlugin( 'lunara-page-canvas', { render: CanvasPanel } );
    }

    wp.domReady( function () {
        var rootClasses = String( canvas.rootClass || '' ).split( ' ' ).filter( Boolean );
        var dress = function () {
            var url = draftUrl( canvas.viewUrl );
            readPublicPage( url ).then( function ( publicPage ) {
                // A slower answer to an older draft must not come back.
                if ( url !== draftUrl( canvas.viewUrl ) ) { return; }
                // A plain page needs WordPress's title field until its blocks are the page.
                dressCanvas( publicPage, rootClasses, canvas.kind !== 'page' || canvasIsOn( data.select ) );
            } );
        };
        dress();
        // The canvas is rebuilt when the device preview changes.
        window.setInterval( dress, 800 );

        if ( isArchive || canvas.kind === 'page' ) { return; }
        var stop = data.subscribe( function () {
            var editor = data.select( 'core/editor' );
            if ( ! editor.getCurrentPostId() || ! editor.getEditedPostAttribute( 'meta' ) ) { return; }
            stop();
            if ( canvasIsOn( data.select ) ) { return; }
            data.dispatch( 'core/notices' ).createInfoNotice(
                __( 'This page still uses its fixed layout, so moving blocks here has no effect yet.', 'lunara-film' ),
                { id: NOTICE, isDismissible: true, actions: [ { label: __( 'Load this page into blocks', 'lunara-film' ), onClick: loadLayout } ] }
            );
        } );
    } );
} )( window.wp, window.LunaraPageBlocks, window.LunaraBlockKit );
