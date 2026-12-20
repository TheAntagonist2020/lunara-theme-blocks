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
	bindVar('lunara_ivory_gold_color', '--lunara-ivory-gold');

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
						sel + '{background-color:#0a1520!important;color:#fafbfc!important;}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film){color:#fafbfc!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take){color:#cbd5e1!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all){color:#e0c481!important;}';
				} else {
					node.textContent =
						sel + '{background-color:var(--lunara-ivory-paper)!important;color:var(--lunara-ivory-ink)!important;}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film){color:var(--lunara-ivory-ink)!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take){color:#1f2937!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all){color:var(--lunara-ivory-gold)!important;}';
				}
			});
		});
	});
})(window.wp, window.jQuery);
