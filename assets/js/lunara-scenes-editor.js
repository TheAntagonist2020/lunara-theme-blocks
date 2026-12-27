/* global window */
/**
 * The still of a scene in the block editor (5.20.0).
 *
 * 1. A small window: look for a film, choose one of its stills, and choose the point that stays in view.
 * 2. The button "Film scene" on a page. The words that an editor marks bring the still, and it stays until the next mark.
 * 3. The same window for the picture fields of the page blocks (lunara-page-blocks.js).
 *
 * The result is one text. lunara_scene() in inc/page-scenes-films.php reads it.
 */
( function ( wp ) {
    'use strict';

    if ( ! wp || ! wp.element || ! wp.components || ! wp.blockEditor ) { return; }

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var __ = wp.i18n.__;
    var components = wp.components;
    var blockEditor = wp.blockEditor;
    var MARK = 'lunara/scene';
    var DEBRIEF = 'debrief';

    /* -------------------------------------------------------- The text ---- */

    /** What the text says, or null. `tt0018578 /still.jpg 1920x1080 50,40 1927 Wings`, and `#12` for a picture of the media library. */
    function read( text ) {
        var says = /^(tt\d{6,10}|-) (\/[\w-]+\.\w+|#\d+) (\d+)x(\d+) (\d+),(\d+) (\d{4}|-)(?: (.+))?$/.exec( String( text || '' ).trim() );
        return says ? { tt: says[ 1 ], still: says[ 2 ], width: Number( says[ 3 ] ), height: Number( says[ 4 ] ), x: says[ 5 ] / 100, y: says[ 6 ] / 100, year: says[ 7 ], film: says[ 8 ] || '' } : null;
    }

    function write( scene ) {
        var percent = function ( part ) { return Math.round( Math.max( 0, Math.min( 1, part ) ) * 100 ); };
        return [
            scene.tt || '-',
            scene.still,
            scene.width + 'x' + scene.height,
            percent( scene.x ) + ',' + percent( scene.y ),
            /^\d{4}$/.test( scene.year ) ? scene.year : '-',
            String( scene.film || '' ).replace( /\s+/g, ' ' ).trim()
        ].join( ' ' ).trim();
    }

    /* ----------------------------------------------------- The pictures ---- */

    function tmdb( path, size ) { return 'https://image.tmdb.org/t/p/' + size + path; }

    /** The address of the picture of a scene. WordPress knows the one of a picture in the media library. */
    function usePicture( scene ) {
        var upload = scene && scene.still.charAt( 0 ) === '#' ? scene.still.slice( 1 ) : '';
        var state = useState( scene && scene.url || '' );
        useEffect( function () {
            if ( ! upload || ( scene && scene.url ) ) { return; }
            wp.apiFetch( { path: '/wp/v2/media/' + upload + '?_fields=source_url' } ).then( function ( media ) { state[ 1 ]( media.source_url ); }, function () {} );
        }, [ upload ] );
        return ! scene ? '' : upload ? scene.url || state[ 0 ] : tmdb( scene.still, 'w780' );
    }

    function filmName( film ) {
        return film.film + ( Number( film.year ) ? ' ' + film.year : '' );
    }

    /** The still that stands there now, with the name of its film. */
    function Still( props ) {
        var scene = read( props.value );
        var picture = usePicture( scene );
        if ( props.value === DEBRIEF ) { return el( 'p', { className: 'lunara-film-now' }, __( 'The 3 films of the newest Debrief', 'lunara-film' ) ); }
        return scene ? el( 'figure', { className: 'lunara-film-now' },
            picture ? el( 'img', { src: picture, alt: '' } ) : null,
            scene.film ? el( 'figcaption', null, filmName( scene ) ) : null
        ) : null;
    }

    /* ------------------------------------------------------- The window ---- */

    /** Ask this site, and forget the answer when the question changed. */
    function ask( path, done, failed ) {
        var asked = true;
        wp.apiFetch( { path: path } ).then( function ( answer ) { if ( asked ) { done( answer ); } }, function ( error ) { if ( asked ) { failed( error.message || '' ); } } );
        return function () { asked = false; };
    }

    /** Step 1: the film. */
    function Films( props ) {
        var found = useState( null );
        var fault = useState( '' );
        var words = props.words.trim();
        useEffect( function () {
            found[ 1 ]( null );
            fault[ 1 ]( '' );
            if ( words.length < 2 ) { return; }
            var stop = function () {};
            var wait = window.setTimeout( function () {
                stop = ask( wp.url.addQueryArgs( '/lunara/v1/scene-films', { search: words.slice( 0, 100 ) } ), found[ 1 ], fault[ 1 ] );
            }, 300 );
            return function () { window.clearTimeout( wait ); stop(); };
        }, [ words ] );

        return [
            el( components.TextControl, { key: 'words', label: __( 'Name of the film', 'lunara-film' ), value: props.words, onChange: props.setWords, autoComplete: 'off', __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ),
            fault[ 0 ] ? el( components.Notice, { key: 'fault', status: 'error', isDismissible: false }, fault[ 0 ] ) : null,
            words.length > 1 && ! found[ 0 ] && ! fault[ 0 ] ? el( components.Spinner, { key: 'wait' } ) : null,
            found[ 0 ] && ! found[ 0 ].length ? el( 'p', { key: 'none' }, __( 'No film with this name has a still. Try its English title.', 'lunara-film' ) ) : null,
            found[ 0 ] && found[ 0 ].length ? el( 'ul', { key: 'films', className: 'lunara-film-list' }, found[ 0 ].map( function ( film ) {
                return el( 'li', { key: film.id }, el( components.Button, { onClick: function () { props.onChoose( film.id ); } },
                    film.poster ? el( 'img', { src: tmdb( film.poster, 'w185' ), alt: '' } ) : null,
                    el( 'span', null, filmName( film ) )
                ) );
            } ) ) : null
        ];
    }

    /** Step 2: one of its stills. */
    function Stills( props ) {
        var film = useState( null );
        var fault = useState( '' );
        useEffect( function () { return ask( '/lunara/v1/scene-films/' + props.id, film[ 1 ], fault[ 1 ] ); }, [ props.id ] );

        if ( fault[ 0 ] ) { return el( components.Notice, { status: 'error', isDismissible: false }, fault[ 0 ] ); }
        if ( ! film[ 0 ] ) { return el( components.Spinner ); }
        return [
            el( 'h2', { key: 'film' }, filmName( film[ 0 ] ) ),
            film[ 0 ].stills.length ? null : el( 'p', { key: 'none' }, __( 'This film has no still that is large enough.', 'lunara-film' ) ),
            el( 'ul', { key: 'stills', className: 'lunara-film-stills' }, film[ 0 ].stills.map( function ( still, index ) {
                return el( 'li', { key: still[ 0 ] }, el( components.Button, {
                    // The number tells a screen reader which picture this is.
                    label: filmName( film[ 0 ] ) + ', ' + ( index + 1 ),
                    showTooltip: false,
                    onClick: function () { props.onChoose( { tt: film[ 0 ].tt, still: still[ 0 ], width: still[ 1 ], height: still[ 2 ], x: 0.5, y: 0.4, year: String( film[ 0 ].year || '-' ), film: film[ 0 ].film } ); }
                }, el( 'img', { src: tmdb( still[ 0 ], 'w300' ), alt: '', loading: 'lazy' } ) ) );
            } ) )
        ];
    }

    /** Step 3: the point that stays in view. A picture of the media library can also get the name of a film. */
    function Point( props ) {
        var scene = props.scene;
        var picture = usePicture( scene );
        var set = function ( key ) { return function ( value ) { var next = {}; next[ key ] = value; props.onChange( Object.assign( {}, scene, next ) ); }; };
        return [
            scene.film && scene.still.charAt( 0 ) !== '#' ? el( 'h2', { key: 'film' }, filmName( scene ) ) : null,
            picture ? el( components.FocalPointPicker, {
                key: 'point',
                label: __( 'The point that stays in view', 'lunara-film' ),
                help: __( 'A small screen cuts the picture. Put the point on a face, or on what the scene is about.', 'lunara-film' ),
                url: picture,
                value: { x: scene.x, y: scene.y },
                onChange: function ( point ) { props.onChange( Object.assign( {}, scene, { x: point.x, y: point.y } ) ); },
                __nextHasNoMarginBottom: true
            } ) : null,
            scene.still.charAt( 0 ) === '#' ? [
                el( components.TextControl, { key: 'name', label: __( 'Name of the film', 'lunara-film' ), help: __( 'Stands on the picture. Leave it empty for a picture that is no film.', 'lunara-film' ), value: scene.film, onChange: set( 'film' ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ),
                el( components.TextControl, { key: 'year', label: __( 'Year', 'lunara-film' ), value: scene.year === '-' ? '' : scene.year, onChange: set( 'year' ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } )
            ] : null
        ];
    }

    /**
     * @param {Object}   props
     * @param {string}   props.value    What stands there now.
     * @param {string}   props.words    Words to look for: those that the editor marked.
     * @param {boolean}  props.debrief  Whether the 3 films of the newest Debrief are a choice.
     * @param {Function} props.onChoose Gets the new text.
     * @param {Function} props.onRemove Takes the picture away. Without it there is nothing to take away.
     * @param {Function} props.onClose  Closes the window.
     */
    function Picker( props ) {
        var words = useState( props.words || '' );
        var film = useState( '' );
        var scene = useState( read( props.value ) );
        var choose = function ( text ) { props.onChoose( text ); props.onClose(); };
        var step = scene[ 0 ] ? el( Point, { scene: scene[ 0 ], onChange: scene[ 1 ] } )
            : film[ 0 ] ? el( Stills, { id: film[ 0 ], onChoose: scene[ 1 ] } )
            : el( Films, { words: words[ 0 ], setWords: words[ 1 ], onChoose: film[ 1 ] } );
        var back = scene[ 0 ] || film[ 0 ];

        return el( components.Modal, { title: __( 'Film scene', 'lunara-film' ), onRequestClose: props.onClose, className: 'lunara-film-picker', size: 'large' },
            el( 'div', { className: 'lunara-film-step' }, step ),
            el( 'div', { className: 'lunara-film-choices' },
                scene[ 0 ] ? el( components.Button, { key: 'use', variant: 'primary', onClick: function () { choose( write( scene[ 0 ] ) ); } }, __( 'Use this still', 'lunara-film' ) ) : null,
                back ? el( components.Button, { key: 'back', variant: 'secondary', onClick: function () {
                    if ( scene[ 0 ] && film[ 0 ] ) { scene[ 1 ]( null ); return; }
                    if ( scene[ 0 ] && ! words[ 0 ] ) { words[ 1 ]( scene[ 0 ].film ); }
                    scene[ 1 ]( null );
                    film[ 1 ]( '' );
                } }, scene[ 0 ] && film[ 0 ] ? __( 'Another still', 'lunara-film' ) : __( 'Another film', 'lunara-film' ) ) : null,
                back ? null : el( blockEditor.MediaUploadCheck, { key: 'upload' }, el( blockEditor.MediaUpload, {
                    allowedTypes: [ 'image' ],
                    onSelect: function ( media ) { scene[ 1 ]( { tt: '-', still: '#' + media.id, url: media.url, width: media.width || 0, height: media.height || 0, x: 0.5, y: 0.4, year: '-', film: '' } ); },
                    render: function ( upload ) { return el( components.Button, { variant: 'secondary', onClick: upload.open }, __( 'A picture from the media library', 'lunara-film' ) ); }
                } ) ),
                ! back && props.debrief ? el( components.Button, { key: 'debrief', variant: 'secondary', onClick: function () { choose( DEBRIEF ); } }, __( 'The 3 films of the newest Debrief', 'lunara-film' ) ) : null,
                props.onRemove ? el( components.Button, { key: 'remove', variant: 'tertiary', isDestructive: true, onClick: function () { props.onRemove(); props.onClose(); } }, __( 'Take the picture away', 'lunara-film' ) ) : null
            )
        );
    }

    /* ---------------------------------------- A picture field of a block ---- */

    function Field( props ) {
        var open = useState( false );
        var has = !! read( props.value );
        return el( components.BaseControl, { help: has ? '' : props.help, className: 'lunara-film-field', __nextHasNoMarginBottom: true },
            el( components.BaseControl.VisualLabel, null, props.label ),
            has ? el( Still, { value: props.value } ) : null,
            el( 'div', { className: 'lunara-film-choices' },
                el( components.Button, { variant: 'secondary', 'aria-label': props.label + ': ' + ( has ? __( 'change the still', 'lunara-film' ) : __( 'choose a still', 'lunara-film' ) ), onClick: function () { open[ 1 ]( true ); } }, has ? __( 'Change', 'lunara-film' ) : __( 'Choose a film still', 'lunara-film' ) ),
                has ? el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { props.onChange( '' ); } }, __( 'Take it away', 'lunara-film' ) ) : null
            ),
            open[ 0 ] ? el( Picker, { value: props.value, onChoose: props.onChange, onClose: function () { open[ 1 ]( false ); } } ) : null
        );
    }

    window.LunaraFilmPicker = { Field: Field, read: read, write: write };

    /* ---------------------------------------------------- Marked words ---- */

    if ( ! window.LunaraScenesOnPage || ! wp.richText || ! wp.richText.registerFormatType ) { return; }

    /** The mark at one place of a text. */
    function markAt( value, place ) {
        return ( value.formats[ place ] || [] ).filter( function ( format ) { return format.type === MARK; } )[ 0 ];
    }

    /** From where to where a new still goes: the mark around the caret, the marked words, or the whole paragraph. */
    function reach( value ) {
        var there = markAt( value, value.start ) || markAt( value, value.start - 1 );
        if ( ! there || value.start !== value.end ) {
            return value.start === value.end ? [ 0, value.text.length ] : [ value.start, value.end ];
        }
        var says = ( there.attributes || {} ).scene;
        var same = function ( place ) { var mark = markAt( value, place ); return !! mark && ( mark.attributes || {} ).scene === says; };
        var start = same( value.start ) ? value.start : value.start - 1;
        var end = start + 1;
        while ( same( start - 1 ) ) { start -= 1; }
        while ( same( end ) ) { end += 1; }
        return [ start, end ];
    }

    function Mark( props ) {
        var open = useState( false );
        var value = props.value;
        var now = props.isActive ? ( props.activeAttributes || {} ).scene || '' : '';
        var anchor = wp.richText.useAnchor( { editableContentElement: props.contentRef.current, settings: { tagName: 'span', className: 'lunara-scene', isActive: props.isActive } } );
        var at = reach( value );
        var remove = function () { props.onChange( wp.richText.removeFormat( value, MARK, at[ 0 ], at[ 1 ] ) ); };

        if ( [ 'core/paragraph', 'core/heading', 'core/list-item' ].indexOf( blockEditor.useBlockEditContext().name ) === -1 ) { return null; }
        return [
            el( blockEditor.BlockControls, { key: 'button', group: 'inline' }, el( components.ToolbarButton, {
                icon: 'format-video',
                label: __( 'Film scene', 'lunara-film' ),
                isPressed: !! props.isActive,
                disabled: ! value.text.trim(),
                onClick: function () { open[ 1 ]( true ); }
            } ) ),
            now && ! open[ 0 ] ? el( components.Popover, { key: 'now', anchor: anchor, placement: 'bottom-start', offset: 8, focusOnMount: false, className: 'lunara-film-popover' },
                el( Still, { value: now } ),
                el( 'div', { className: 'lunara-film-choices' },
                    el( components.Button, { variant: 'secondary', size: 'compact', onClick: function () { open[ 1 ]( true ); } }, __( 'Change', 'lunara-film' ) ),
                    el( components.Button, { variant: 'tertiary', size: 'compact', isDestructive: true, onClick: remove }, __( 'Take it away', 'lunara-film' ) )
                )
            ) : null,
            open[ 0 ] ? el( Picker, {
                key: 'window',
                value: now,
                words: now ? '' : value.start === value.end ? '' : value.text.slice( at[ 0 ], at[ 1 ] ).slice( 0, 100 ),
                debrief: true,
                onChoose: function ( text ) { props.onChange( wp.richText.applyFormat( value, { type: MARK, attributes: { scene: text } }, at[ 0 ], at[ 1 ] ) ); },
                onRemove: now ? remove : null,
                onClose: function () { open[ 1 ]( false ); }
            } ) : null
        ];
    }

    wp.richText.registerFormatType( MARK, {
        title: __( 'Film scene', 'lunara-film' ),
        tagName: 'span',
        className: 'lunara-scene',
        attributes: { scene: 'data-scene' },
        edit: Mark
    } );
} )( window.wp );
