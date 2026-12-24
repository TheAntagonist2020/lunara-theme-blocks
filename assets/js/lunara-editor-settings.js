/* global window */
/**
 * The design settings in the block editor and the Site Editor (5.9.0).
 *
 * inc/editor-settings.php describes the settings. They live in the site
 * entity, so they save with the page or the template. The groups that belong
 * to the open page stand first; a block that has settings shows them too.
 */
( function ( wp, config ) {
    'use strict';

    if ( ! wp || ! wp.plugins || ! config ) { return; }

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var components = wp.components;
    var SETTING = 'lunara_design';
    var STORIES = 'lunara_home_stories';
    var FLAT = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

    /*
     * The key of the draft that the canvas wears. The blocks and the public
     * page styles read it (lunara-blocks.js, lunara-page-blocks.js).
     */
    wp.data.register( wp.data.createReduxStore( 'lunara/design', {
        reducer: function ( state, action ) { return action.type === 'DRAFT' ? action.key : state || ''; },
        actions: { setDraft: function ( key ) { return { type: 'DRAFT', key: key }; } },
        selectors: { getDraft: function ( state ) { return state; } }
    } ) );

    function useDesign() {
        var property = wp.coreData.useEntityProp( 'root', 'site', SETTING );
        return {
            values: property[ 0 ],
            set: function ( name, value ) {
                var next = {};
                next[ name ] = value;
                property[ 1 ]( Object.assign( {}, property[ 0 ], next ) );
            }
        };
    }

    function options( choices ) {
        return Object.keys( choices ).map( function ( value ) { return { value: value, label: choices[ value ] }; } );
    }

    function ColorField( props ) {
        return el( components.BaseControl, { __nextHasNoMarginBottom: true, help: props.field.help },
            el( components.Dropdown, {
                popoverProps: { placement: 'left-start' },
                renderToggle: function ( toggle ) {
                    return el( components.Button, { variant: 'tertiary', onClick: toggle.onToggle, 'aria-expanded': toggle.isOpen, __next40pxDefaultSize: true },
                        el( components.ColorIndicator, { colorValue: props.value } ),
                        el( 'span', { style: { marginInlineStart: '8px' } }, props.field.label )
                    );
                },
                renderContent: function () {
                    return el( components.ColorPicker, { color: props.value, enableAlpha: false, onChange: props.onChange } );
                }
            } )
        );
    }

    function ImageField( props ) {
        var MediaUpload = wp.blockEditor.MediaUpload;
        return el( components.BaseControl, { __nextHasNoMarginBottom: true, help: props.field.help },
            el( components.BaseControl.VisualLabel, null, props.field.label ),
            props.value ? el( 'img', { src: props.value, alt: '', style: { display: 'block', maxWidth: '100%', marginBottom: '8px' } } ) : null,
            el( wp.blockEditor.MediaUploadCheck, null, el( MediaUpload, {
                allowedTypes: [ 'image' ],
                onSelect: function ( media ) { props.onChange( media.url ); },
                render: function ( upload ) {
                    return el( components.Button, { variant: 'secondary', onClick: upload.open, __next40pxDefaultSize: true }, props.value ? __( 'Choose another image', 'lunara-film' ) : __( 'Choose an image', 'lunara-film' ) );
                }
            } ) )
        );
    }

    /** One setting, with the control that its description asks for. */
    function Field( props ) {
        var field = props.field;
        var common = Object.assign( { label: field.label, help: field.help || undefined, onChange: props.onChange }, FLAT );
        var control;
        if ( field.type === 'checkbox' ) {
            control = el( components.ToggleControl, { label: field.label, help: field.help || undefined, checked: !! props.value, onChange: props.onChange, __nextHasNoMarginBottom: true } );
        } else if ( field.choices ) {
            control = el( components.SelectControl, Object.assign( common, { value: props.value, options: options( field.choices ) } ) );
        } else if ( field.type === 'range' ) {
            control = el( components.RangeControl, Object.assign( common, {
                value: Number( props.value ),
                min: field.min,
                max: field.max,
                step: field.step || 1,
                onChange: function ( value ) { props.onChange( value === undefined ? field.default : value ); }
            } ) );
        } else if ( field.type === 'color' ) {
            control = el( ColorField, props );
        } else if ( field.type === 'image' ) {
            control = el( ImageField, props );
        } else if ( field.type === 'textarea' ) {
            control = el( components.TextareaControl, Object.assign( common, { value: String( props.value ) } ) );
        } else {
            control = el( components.TextControl, Object.assign( common, {
                type: field.type === 'number' ? 'number' : 'text',
                value: String( props.value ),
                onChange: function ( value ) { props.onChange( field.type === 'number' ? Number( value ) || 0 : value ); }
            } ) );
        }
        return el( 'div', { style: { marginBottom: '20px' }, 'data-lunara-setting': props.name },
            control,
            props.value !== field.default ? el( components.Button, {
                variant: 'link',
                'aria-label': __( 'Use the default:', 'lunara-film' ) + ' ' + field.label,
                onClick: function () { props.onChange( field.default ); }
            }, __( 'Use the default', 'lunara-film' ) ) : null
        );
    }

    function Fields( props ) {
        var design = useDesign();
        if ( ! design.values ) { return el( components.Spinner ); }
        return props.names.map( function ( name ) {
            return el( Field, {
                key: name,
                name: name,
                field: config.fields[ name ],
                value: design.values[ name ],
                onChange: function ( value ) { design.set( name, value ); }
            } );
        } );
    }

    /*
     * The stories of a homepage section. They come by themselves, newest
     * first, until somebody arranges them. The list moves by drag and drop,
     * and with buttons for the keyboard.
     */
    function Stories( props ) {
        var kind = props.kind;
        var route = '/lunara-site-studio/v1/surfaces/' + kind + '-carousel/';
        var useState = wp.element.useState;
        var property = wp.coreData.useEntityProp( 'root', 'site', STORIES );
        var choice = ( property[ 0 ] || {} )[ kind ];
        var known = useState( {} );
        var automatic = useState( null );
        var search = useState( '' );
        var results = useState( null );
        var held = wp.element.useRef( null );
        var over = useState( null );
        var asked = choice ? choice.ids.join( ',' ) : null;

        function learn( items ) {
            known[ 1 ]( function ( before ) {
                var next = Object.assign( {}, before );
                Object.keys( items ).forEach( function ( key ) { next[ items[ key ].id ] = items[ key ]; } );
                return next;
            } );
        }

        // The titles, and the stories that would come by themselves.
        wp.element.useEffect( function () {
            var current = true;
            if ( asked === null || ( automatic[ 0 ] && choice.ids.every( function ( id ) { return known[ 0 ][ id ]; } ) ) ) { return; }
            wp.apiFetch( { path: route + 'metadata?ids=' + asked } ).then( function ( answer ) {
                if ( ! current ) { return; }
                learn( answer.items );
                automatic[ 1 ]( answer.automatic );
            } ).catch( function () { if ( current ) { automatic[ 1 ]( [] ); } } );
            return function () { current = false; };
        }, [ asked ] );

        wp.element.useEffect( function () {
            var words = search[ 0 ].trim();
            var current = true;
            if ( ! words ) { results[ 1 ]( null ); return; }
            var timer = window.setTimeout( function () {
                wp.apiFetch( { path: route + 'search?search=' + encodeURIComponent( words ) } ).then( function ( answer ) {
                    if ( ! current ) { return; }
                    learn( answer.items );
                    results[ 1 ]( answer.items.map( function ( item ) { return item.id; } ) );
                } ).catch( function () { if ( current ) { results[ 1 ]( [] ); } } );
            }, 300 );
            return function () { current = false; window.clearTimeout( timer ); };
        }, [ search[ 0 ] ] );

        if ( ! choice || ! automatic[ 0 ] ) { return el( components.Spinner ); }

        function change( next ) {
            var all = Object.assign( {}, property[ 0 ] );
            all[ kind ] = Object.assign( {}, choice, next );
            property[ 1 ]( all );
        }
        function arrange( ids ) { change( { manual: ids.length > 0, ids: ids } ); }
        function move( from, to ) {
            var ids = choice.ids.slice();
            if ( to < 0 || to >= ids.length || from === to ) { return; }
            ids.splice( to, 0, ids.splice( from, 1 )[ 0 ] );
            arrange( ids );
        }
        function title( id ) {
            var box = document.createElement( 'textarea' );
            box.innerHTML = known[ 0 ][ id ] ? known[ 0 ][ id ].title : '#' + id;
            return box.value;
        }
        function line( id, extra ) {
            var item = known[ 0 ][ id ] || {};
            return [
                el( 'span', { key: 'title', style: { flex: 1, minWidth: 0, lineHeight: 1.4 } }, title( id ),
                    item.date_label ? el( 'span', { style: { display: 'block', opacity: 0.7 } }, item.date_label ) : null,
                    item.id && ! item.available ? el( 'strong', { style: { display: 'block' } }, __( 'Not published: the page leaves it out.', 'lunara-film' ) ) : null ),
                extra
            ];
        }
        function button( key, icon, label, action, disabled ) {
            return el( components.Button, { key: key, icon: icon, label: label, size: 'small', disabled: disabled, accessibleWhenDisabled: true, onClick: action } );
        }
        var row = { display: 'flex', alignItems: 'center', gap: '4px', padding: '8px 0', margin: 0, borderBottom: '1px solid #ddd' };
        var list = { listStyle: 'none', margin: '0 0 16px', padding: 0 };

        return el( 'div', { 'data-lunara-stories': kind, style: { marginBottom: '20px' } },
            config.headed.indexOf( kind ) !== -1 ? el( 'div', { style: { marginBottom: '20px' } }, el( components.TextControl, Object.assign( { label: __( 'Heading', 'lunara-film' ), value: choice.heading, onChange: function ( value ) { change( { heading: value } ); } }, FLAT ) ) ) : null,
            el( components.BaseControl.VisualLabel, null, kind === 'hero' ? __( 'Story in the top image', 'lunara-film' ) : __( 'Stories in this section', 'lunara-film' ) ),
            el( 'p', null, choice.manual ?
                ( kind === 'hero' ? __( 'The first story is the top image. Drag a story to move it.', 'lunara-film' ) : __( 'Drag a story to move it. The page shows the first five.', 'lunara-film' ) ) :
                ( kind === 'hero' ? __( 'The newest story comes here by itself.', 'lunara-film' ) : __( 'The newest stories come here by themselves. The story of the top image is left out.', 'lunara-film' ) ) ),
            choice.manual ? el( 'ol', { style: list }, choice.ids.map( function ( id, index ) {
                return el( 'li', {
                    key: id,
                    draggable: true,
                    style: Object.assign( {}, row, { cursor: 'grab' }, over[ 0 ] === index ? { background: '#f0f0f0' } : {} ),
                    onDragStart: function ( event ) { held.current = index; event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData( 'text/plain', title( id ) ); event.stopPropagation(); },
                    onDragOver: function ( event ) { if ( held.current !== null ) { event.preventDefault(); if ( over[ 0 ] !== index ) { over[ 1 ]( index ); } } },
                    onDrop: function ( event ) { event.preventDefault(); event.stopPropagation(); if ( held.current !== null ) { move( held.current, index ); } held.current = null; over[ 1 ]( null ); },
                    onDragEnd: function () { held.current = null; over[ 1 ]( null ); }
                }, line( id, [
                    button( 'up', 'arrow-up-alt2', __( 'Move up:', 'lunara-film' ) + ' ' + title( id ), function () { move( index, index - 1 ); }, index === 0 ),
                    button( 'down', 'arrow-down-alt2', __( 'Move down:', 'lunara-film' ) + ' ' + title( id ), function () { move( index, index + 1 ); }, index === choice.ids.length - 1 ),
                    button( 'remove', 'no-alt', __( 'Take out:', 'lunara-film' ) + ' ' + title( id ), function () { arrange( choice.ids.filter( function ( other ) { return other !== id; } ) ); } )
                ] ) );
            } ) ) : null,
            el( components.SearchControl, { label: __( 'Find a story to add', 'lunara-film' ), placeholder: __( 'Find a story to add', 'lunara-film' ), value: search[ 0 ], onChange: search[ 1 ], __nextHasNoMarginBottom: true } ),
            results[ 0 ] ? el( 'ul', { style: list, 'aria-live': 'polite' }, results[ 0 ].length ? results[ 0 ].map( function ( id ) {
                var there = choice.manual && choice.ids.indexOf( id ) !== -1;
                return el( 'li', { key: id, style: row }, line( id, el( components.Button, {
                    key: 'add',
                    variant: 'secondary',
                    size: 'small',
                    disabled: there,
                    'aria-label': __( 'Add:', 'lunara-film' ) + ' ' + title( id ),
                    // A new story goes first: that is the place that shows it.
                    onClick: function () { arrange( [ id ].concat( choice.manual ? choice.ids : [] ) ); }
                }, there ? __( 'Added', 'lunara-film' ) : __( 'Add', 'lunara-film' ) ) ) );
            } ) : el( 'li', null, __( 'No published story has these words.', 'lunara-film' ) ) ) : null,
            el( 'div', { style: { marginTop: '12px' } }, choice.manual ?
                el( components.Button, { variant: 'secondary', onClick: function () { change( { manual: false } ); }, __next40pxDefaultSize: true }, __( 'Show the newest by itself', 'lunara-film' ) ) :
                el( components.Button, { variant: 'secondary', onClick: function () { arrange( choice.ids.length ? choice.ids : automatic[ 0 ] ); }, disabled: ! choice.ids.length && ! automatic[ 0 ].length, __next40pxDefaultSize: true }, choice.ids.length ? __( 'Use my own selection again', 'lunara-film' ) : __( 'Arrange the stories myself', 'lunara-film' ) )
            )
        );
    }

    /** The page kind, or the template, that is open. */
    function openPage( select ) {
        var editor = select( 'core/editor' );
        if ( ! editor || editor.getCurrentPostType() !== 'wp_template' ) { return config.page; }
        return String( editor.getCurrentPostId() || '' ).split( '//' ).pop();
    }

    function belongs( group, page ) {
        return ( group.on || [] ).some( function ( name ) {
            // 'single-review-heat' is a 'single-review'; 'single-review' is not a 'single'.
            return page === name || ( name.indexOf( '-' ) !== -1 && page.indexOf( name + '-' ) === 0 );
        } );
    }

    function Sidebar() {
        var search = wp.element.useState( '' );
        var page = wp.data.useSelect( openPage, [] );
        var words = search[ 0 ].trim().toLowerCase();
        var names = Object.keys( config.groups );
        var here = names.filter( function ( name ) { return belongs( config.groups[ name ], page ); } );
        var order = here.concat( names.filter( function ( name ) { return here.indexOf( name ) === -1; } ) );

        return el( wp.element.Fragment, null,
            el( components.PanelBody, null,
                el( 'p', null, __( 'The settings for this page stand first. Save puts the changes on the site.', 'lunara-film' ) ),
                el( components.SearchControl, { label: __( 'Find a setting', 'lunara-film' ), placeholder: __( 'Find a setting', 'lunara-film' ), value: search[ 0 ], onChange: search[ 1 ], __nextHasNoMarginBottom: true } )
            ),
            order.map( function ( name ) {
                var group = config.groups[ name ];
                var found = group.settings.filter( function ( setting ) {
                    return ! words || ( group.title + ' ' + config.fields[ setting ].label ).toLowerCase().indexOf( words ) !== -1;
                } );
                var kind = config.stories[ name ];
                var stories = kind && ( ! words || ( group.title + ' ' + __( 'Stories', 'lunara-film' ) ).toLowerCase().indexOf( words ) !== -1 );
                if ( ! found.length && ! stories ) { return null; }
                // The key opens the groups again when the search or the page changes.
                return el( components.PanelBody, { key: name + ( words ? '?' : page ), title: group.title, initialOpen: !! words || here[ 0 ] === name },
                    stories ? el( Stories, { kind: kind } ) : null,
                    el( Fields, { names: found } ) );
            } )
        );
    }

    /** Ask the server for a draft of the unsaved values, and tell the canvas. */
    function Draft() {
        var state = wp.data.useSelect( function ( select ) {
            var core = select( 'core' );
            var edits = core.getEntityRecordNonTransientEdits( 'root', 'site' ) || {};
            return { edited: edits[ SETTING ], stories: edits[ STORIES ], saving: core.isSavingEntityRecord( 'root', 'site' ) };
        }, [] );
        // After a save the public page has the values; a new address reads it again.
        var saved = wp.element.useRef( 0 );
        wp.element.useEffect( function () {
            var current = true;
            var set = wp.data.dispatch( 'lunara/design' ).setDraft;
            if ( state.saving ) { return; }
            if ( ! state.edited && ! state.stories ) {
                if ( wp.data.select( 'lunara/design' ).getDraft() ) { saved.current += 1; set( 'saved-' + saved.current ); }
                return;
            }
            var timer = window.setTimeout( function () {
                wp.apiFetch( { path: '/lunara/v1/design-draft', method: 'POST', data: { values: state.edited || {}, stories: state.stories || {} } } ).then( function ( answer ) {
                    if ( current ) { set( answer.key || 'same' ); }
                } ).catch( function () {} );
            }, 350 );
            return function () { current = false; window.clearTimeout( timer ); };
        }, [ state.edited, state.stories, state.saving ] );
        return null;
    }

    var TITLE = __( 'Lunara Film design', 'lunara-film' );
    var home = wp.editor || {};

    wp.plugins.registerPlugin( 'lunara-design', {
        icon: 'art',
        render: function () {
            return el( wp.element.Fragment, null,
                el( Draft ),
                home.PluginSidebar ? el( home.PluginSidebar, { name: 'lunara-design', title: TITLE, icon: 'art' }, el( Sidebar ) ) : null,
                home.PluginSidebarMoreMenuItem ? el( home.PluginSidebarMoreMenuItem, { target: 'lunara-design', icon: 'art' }, TITLE ) : null
            );
        }
    } );

    wp.hooks.addFilter( 'editor.BlockEdit', 'lunara/design', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
        return function ( props ) {
            var edit = el( BlockEdit, props );
            if ( ! props.isSelected ) { return edit; }
            var groups = Object.keys( config.groups ).filter( function ( name ) { return ( config.groups[ name ].blocks || [] ).indexOf( props.name ) !== -1; } );
            return groups.length ? el( wp.element.Fragment, null, edit, el( wp.blockEditor.InspectorControls, null, groups.map( function ( name ) {
                return el( components.PanelBody, { key: name, title: config.groups[ name ].title, initialOpen: false },
                    config.stories[ name ] ? el( Stories, { kind: config.stories[ name ] } ) : null,
                    el( Fields, { names: config.groups[ name ].settings } ) );
            } ) ) ) : edit;
        };
    }, 'withLunaraDesign' ) );
} )( window.wp, window.LunaraEditorSettings );
