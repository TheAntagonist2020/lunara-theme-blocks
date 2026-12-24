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
                if ( ! found.length ) { return null; }
                // The key opens the groups again when the search or the page changes.
                return el( components.PanelBody, { key: name + ( words ? '?' : page ), title: group.title, initialOpen: !! words || here[ 0 ] === name },
                    el( Fields, { names: found } ) );
            } )
        );
    }

    /** Ask the server for a draft of the unsaved values, and tell the canvas. */
    function Draft() {
        var state = wp.data.useSelect( function ( select ) {
            var core = select( 'core' );
            var edits = core.getEntityRecordNonTransientEdits( 'root', 'site' ) || {};
            return { edited: edits[ SETTING ], saving: core.isSavingEntityRecord( 'root', 'site' ) };
        }, [] );
        // After a save the public page has the values; a new address reads it again.
        var saved = wp.element.useRef( 0 );
        wp.element.useEffect( function () {
            var current = true;
            var set = wp.data.dispatch( 'lunara/design' ).setDraft;
            if ( state.saving ) { return; }
            if ( ! state.edited ) {
                if ( wp.data.select( 'lunara/design' ).getDraft() ) { saved.current += 1; set( 'saved-' + saved.current ); }
                return;
            }
            var timer = window.setTimeout( function () {
                wp.apiFetch( { path: '/lunara/v1/design-draft', method: 'POST', data: { values: state.edited } } ).then( function ( answer ) {
                    if ( current ) { set( answer.key || 'same' ); }
                } ).catch( function () {} );
            }, 350 );
            return function () { current = false; window.clearTimeout( timer ); };
        }, [ state.edited, state.saving ] );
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
                return el( components.PanelBody, { key: name, title: config.groups[ name ].title, initialOpen: false }, el( Fields, { names: config.groups[ name ].settings } ) );
            } ) ) ) : edit;
        };
    }, 'withLunaraDesign' ) );
} )( window.wp, window.LunaraEditorSettings );
