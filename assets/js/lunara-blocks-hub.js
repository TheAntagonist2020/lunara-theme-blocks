/* global window */
( function ( plugins, editPost, editor, element, components, blocks, data, i18n, siteStudio ) {
	'use strict';

	if ( ! plugins || ! plugins.registerPlugin || ! element || ! components || ! blocks || ! data ) {
		return;
	}

	editPost = editPost || {};
	editor   = editor || {};
	var el                           = element.createElement;
	var Fragment                     = element.Fragment;
	var __                            = i18n && i18n.__ ? i18n.__ : function ( text ) { return text; };
	var PluginSidebar                = editPost.PluginSidebar || editor.PluginSidebar;
	var PluginSidebarMoreMenuItem    = editPost.PluginSidebarMoreMenuItem || editor.PluginSidebarMoreMenuItem;
	var Panel                        = components.Panel;
	var Button                       = components.Button;
	siteStudio                      = siteStudio || {};

	if ( ! PluginSidebar || ! PluginSidebarMoreMenuItem || ! Panel || ! Button ) {
		return;
	}

	var GROUPS = [
		{
			label: __( 'Content blocks', 'lunara-film' ),
			items: [
				{ name: 'lunara/reviews-grid', label: __( 'Reviews Grid', 'lunara-film' ), desc: __( 'Curate a responsive grid of reviews.', 'lunara-film' ), icon: 'star-filled' },
				{ name: 'lunara/journal-grid', label: __( 'Journal Grid', 'lunara-film' ), desc: __( 'Curate specific stories, or let latest entries fill the remaining spaces.', 'lunara-film' ), icon: 'editor-ul' },
				{ name: 'lunara/media-showcase', label: __( 'Media Showcase', 'lunara-film' ), desc: __( 'Build a gallery, slider, or carousel from stills.', 'lunara-film' ), icon: 'format-gallery' },
				{ name: 'lunara/pairing', label: __( 'Pair It With — Curated', 'lunara-film' ), desc: __( 'Place three films in an editorial conversation.', 'lunara-film' ), icon: 'screenoptions' }
			]
		},
		{
			label: __( 'Journal presentation', 'lunara-film' ),
			optional: true,
			items: [
				{ name: 'lunara-dispatch/journal-feed', label: __( 'Journal Feed', 'lunara-film' ), desc: __( 'Query-driven latest Journal cards; use Journal Grid when you need hand curation.', 'lunara-film' ), icon: 'format-aside' },
				{ name: 'lunara-dispatch/journal-spotlight', label: __( 'Journal Spotlight', 'lunara-film' ), desc: __( 'Query-driven newest-story lead with automatic supporting entries.', 'lunara-film' ), icon: 'welcome-view-site' },
				{ name: 'lunara-dispatch/journal-lanes', label: __( 'Journal Lanes', 'lunara-film' ), desc: __( 'Query-driven Journal-type links and live counts, with no manual story selection.', 'lunara-film' ), icon: 'category' }
			]
		},
		{
			label: __( 'Homepage sections', 'lunara-film' ),
			items: [
				{ name: 'lunara/home-masthead', label: __( 'Masthead', 'lunara-film' ), desc: __( 'The top of Home: the lead story.', 'lunara-film' ), icon: 'cover-image' },
				{ name: 'lunara/cinematic-hero', label: __( 'Cinematic Hero', 'lunara-film' ), desc: __( 'The rotating cinematic lead section.', 'lunara-film' ), icon: 'cover-image' },
				{ name: 'lunara/latest-reviews', label: __( 'Latest Reviews', 'lunara-film' ), desc: __( 'The curated or newest-first homepage Reviews shelf.', 'lunara-film' ), icon: 'star-filled' },
				{ name: 'lunara/journal-lane', label: __( 'Journal Lane', 'lunara-film' ), desc: __( 'The newest Journal headlines, with one large picture that follows the reader.', 'lunara-film' ), icon: 'editor-ul' },
				{ name: 'lunara/oscar-picks', label: __( 'Oscar Picks', 'lunara-film' ), desc: __( 'A horizontal carousel of Oscar picks.', 'lunara-film' ), icon: 'awards' },
				{ name: 'lunara/oscar-facts', label: __( 'Oscar Facts', 'lunara-film' ), desc: __( 'Text-forward Oscar fact cards.', 'lunara-film' ), icon: 'lightbulb' },
				{ name: 'lunara/pairing-desk', label: __( 'Stills that Rhyme', 'lunara-film' ), desc: __( 'The lead review\'s still beside its Theme Echo film\'s.', 'lunara-film' ), icon: 'screenoptions' },
				{ name: 'lunara/running-order', label: __( 'The Review Wall', 'lunara-film' ), desc: __( 'All reviews, by score, year or newest.', 'lunara-film' ), icon: 'grid-view' },
				{ name: 'lunara/ledger-band', label: __( 'The Oscar Ledger', 'lunara-film' ), desc: __( 'The intermission band and door to the Ledger.', 'lunara-film' ), icon: 'awards' }
			]
		}
	];

	function insert( name ) {
		if ( ! blocks.createBlock || ! data.dispatch || ( blocks.getBlockType && ! blocks.getBlockType( name ) ) ) {
			return;
		}
		var blockEditor = data.dispatch( 'core/block-editor' );
		if ( ! blockEditor || ! blockEditor.insertBlocks ) {
			return;
		}
		blockEditor.insertBlocks( blocks.createBlock( name ) );
	}

	function blockCard( item ) {
		return el(
			'div',
			{ className: 'lunara-studio-card', key: item.name, style: { borderBottom: '1px solid #ddd', padding: '10px 0' } },
			el(
				'div',
				{ style: { display: 'flex', alignItems: 'flex-start', gap: '8px', marginBottom: '6px' } },
				el( 'span', { className: 'dashicons dashicons-' + item.icon, 'aria-hidden': true } ),
				el(
					'div',
					{},
					el( 'strong', {}, item.label ),
					el( 'p', { style: { margin: '2px 0 0', opacity: 0.72 } }, item.desc )
				)
			),
			el( Button, { variant: 'primary', onClick: function () { insert( item.name ); } }, __( 'Insert', 'lunara-film' ) )
		);
	}

	function isFrontPageEditor() {
		if ( ! siteStudio.canManage || ! siteStudio.frontPageId || ! data.select ) {
			return false;
		}
		var editorStore = data.select( 'core/editor' );
		if ( ! editorStore || ! editorStore.getCurrentPostId ) {
			return false;
		}
		return Number( editorStore.getCurrentPostId() ) === Number( siteStudio.frontPageId );
	}

	function frontPageStudioCallout() {
		if ( ! isFrontPageEditor() ) {
			return null;
		}

		return el(
			'div',
			{ className: 'lunara-studio-site-callout', key: 'site-studio' },
			el( 'strong', {}, __( 'Editing the Lunara Film homepage?', 'lunara-film' ) ),
			el( 'p', {}, __( 'Drag, add or delete sections here. If the page still uses its fixed layout, open Page layout in the Page tab and load the page into blocks first.', 'lunara-film' ) ),
			el(
				'div',
				{ className: 'lunara-studio-site-callout__actions' },
				siteStudio.methodUrl ? el( Button, { variant: 'secondary', href: siteStudio.methodUrl }, __( 'Edit Lunara Film Debrief', 'lunara-film' ) ) : null,
				siteStudio.homepageUrl ? el( Button, { variant: 'tertiary', href: siteStudio.homepageUrl, target: '_blank', rel: 'noopener noreferrer' }, __( 'View Homepage', 'lunara-film' ) ) : null
			)
		);
	}

	function render() {
		var children = [
			el( PluginSidebarMoreMenuItem, { target: 'lunara-studio', icon: 'video-alt2', key: 'menu' }, __( 'Lunara Film Studio', 'lunara-film' ) )
		];
		var panelChildren = [
			el( 'p', { key: 'intro' }, __( 'Insert Lunara Film’s flagship blocks and homepage sections, then fine-tune every instance in the block settings.', 'lunara-film' ) )
		];
		var studioCallout = frontPageStudioCallout();
		if ( studioCallout ) {
			panelChildren.unshift( studioCallout );
		}

		GROUPS.forEach( function ( group ) {
			var items = group.optional
				? ( blocks.getBlockType ? group.items.filter( function ( item ) { return !! blocks.getBlockType( item.name ); } ) : [] )
				: group.items;
			if ( ! items.length ) {
				return;
			}
			panelChildren.push( el( 'h3', { key: group.label, style: { fontSize: '11px', letterSpacing: '0.04em', textTransform: 'uppercase', margin: '18px 0 4px' } }, group.label ) );
			items.forEach( function ( item ) {
				panelChildren.push( blockCard( item ) );
			} );
		} );
		panelChildren.push( el( 'p', { key: 'hint', style: { marginTop: '18px', opacity: 0.72 } }, __( 'For complete page starters, browse the Lunara Film category in the Patterns tab.', 'lunara-film' ) ) );

		children.push(
			el(
				PluginSidebar,
				{ name: 'lunara-studio', title: __( 'Lunara Film Studio', 'lunara-film' ), icon: 'video-alt2' },
				el( Panel, {}, panelChildren )
			)
		);

		return el( Fragment, {}, children );
	}

	plugins.registerPlugin( 'lunara-studio', { icon: 'video-alt2', render: render } );
} )(
	window.wp && window.wp.plugins,
	window.wp && window.wp.editPost,
	window.wp && window.wp.editor,
	window.wp && window.wp.element,
	window.wp && window.wp.components,
	window.wp && window.wp.blocks,
	window.wp && window.wp.data,
	window.wp && window.wp.i18n,
	window.LunaraSiteStudioConfig
);
