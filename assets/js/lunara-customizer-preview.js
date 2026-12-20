(function (wp, $) {
	'use strict';
	if (!wp || !wp.customize) {
		return;
	}

	var root = document.documentElement;
	var uiStacks = {
		'inter': '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
		'system': '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
		'tiempos-text': 'var(--lunara-font-body, "Tiempos Text", Georgia, serif)'
	};

	function bindVar(settingId, cssVar) {
		wp.customize(settingId, function (value) {
			value.bind(function (next) {
				if (next) {
					root.style.setProperty(cssVar, next);
				}
			});
		});
	}

	bindVar('lunara_ivory_paper_color', '--lunara-ivory-paper');
	bindVar('lunara_ivory_ink_color', '--lunara-ivory-ink');
	bindVar('lunara_ivory_muted_color', '--lunara-ivory-muted');
	bindVar('lunara_ivory_gold_color', '--lunara-ivory-gold');
	bindVar('lunara_dark_text_color', '--lunara-dark-text');
	bindVar('lunara_dark_muted_color', '--lunara-dark-muted');

	wp.customize('lunara_ui_font_family', function (value) {
		value.bind(function (next) {
			root.style.setProperty('--lunara-font-ui', uiStacks[next] || uiStacks.inter);
		});
	});

	var lanes = {
		'dispatch': 'dispatch',
		'latest_reviews': 'latest-reviews',
		'featured': 'featured',
		'pairing_desk': 'pairing-desk',
		'ledger': 'ledger',
		'oscar_picks': 'oscar-picks',
		'oscar_facts': 'oscar-facts'
	};

	function getStyleNode(id) {
		var node = document.getElementById(id);
		if (!node) {
			node = document.createElement('style');
			node.id = id;
			document.head.appendChild(node);
		}
		return node;
	}

	Object.keys(lanes).forEach(function (key) {
		var slug = lanes[key];
		wp.customize('lunara_home_surface_' + key, function (value) {
			value.bind(function (tone) {
				document.body.classList.remove('lunara-lane-' + slug + '-ivory', 'lunara-lane-' + slug + '-dark');
				document.body.classList.add('lunara-lane-' + slug + '-' + (tone === 'ivory' ? 'ivory' : 'dark'));

				var node = getStyleNode('lunara-live-lane-' + slug);
				var sel = 'html body.home :is(#primary,#main,.lunara-front-page)>.lunara-home-slot-' + slug;
				if (tone === 'dark') {
					node.textContent =
						sel + ',' + sel + '.is-home-panel{background:#0a1520!important;background-color:#0a1520!important;border-image:none!important;box-shadow:none!important;color:var(--lunara-dark-text,#fafbfc)!important;}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film,.lunara-journal-home-card-title){color:var(--lunara-dark-text,#fafbfc)!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker):not(.lunara-journal-home-card-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take,.lunara-journal-home-card-excerpt,.lunara-journal-home-card-meta){color:var(--lunara-dark-muted,#cbd5e1)!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-journal-home-card-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all,.lunara-journal-home-card-cta){color:#e0c481!important;}';
				} else {
					node.textContent =
						sel + ',' + sel + '.is-home-panel{background:var(--lunara-ivory-paper,#f3ede2)!important;background-color:var(--lunara-ivory-paper,#f3ede2)!important;border-image:none!important;color:var(--lunara-ivory-ink,#111827)!important;}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film,.lunara-journal-home-card-title){color:var(--lunara-ivory-ink,#111827)!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker):not(.lunara-journal-home-card-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take,.lunara-journal-home-card-excerpt,.lunara-journal-home-card-meta){color:var(--lunara-ivory-muted,#1f2937)!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-journal-home-card-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all,.lunara-journal-home-card-cta){color:var(--lunara-ivory-gold,#7c6122)!important;}';
				}
			});
		});
	});
})(window.wp, window.jQuery);
