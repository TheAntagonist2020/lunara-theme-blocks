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
				if (tone === 'dark' && document.querySelector('.lunara-review-wall.lunara-home-slot-' + slug)) {
					node.textContent = ''; // The Review Wall is dark by itself.
				} else if (tone === 'dark') {
					node.textContent =
						sel + ',' + sel + '.is-home-panel{background:#0a1520!important;background-color:#0a1520!important;border-image:none!important;box-shadow:none!important;color:var(--lunara-dark-text,#fafbfc)!important;}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film,.lunara-journal-home-card-title){color:var(--lunara-dark-text,#fafbfc)!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker):not(.lunara-journal-home-card-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take,.lunara-journal-home-card-excerpt,.lunara-journal-home-card-meta){color:var(--lunara-dark-muted,#cbd5e1)!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-journal-home-card-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all,.lunara-journal-home-card-cta){color:#e0c481!important;}';
				} else {
					node.textContent =
						sel + ',' + sel + '.is-home-panel{background:var(--lunara-ivory-paper,#f3ede2)!important;background-color:var(--lunara-ivory-paper,#f3ede2)!important;border-image:none!important;color:var(--lunara-ivory-ink,#111827)!important;--lunara-canvas-bg:var(--lunara-ivory-paper,#f3ede2);--lunara-canvas-heading:var(--lunara-ivory-ink,#111827);--lunara-canvas-body:var(--lunara-ivory-muted,#1f2937);--lunara-canvas-accent:var(--lunara-ivory-gold,#7c6122);}' +
						sel + ' :is(h2,h3,h4,.lunara-home-section-title,.lunara-journal-lead-title,.lunara-journal-wire-title,.lunara-home-running-order-title,.lunara-home-running-order-film,.lunara-journal-home-card-title){color:var(--lunara-ivory-ink,#111827)!important;}' +
						sel + ' :is(p:not(.lunara-home-section-kicker):not(.lunara-home-running-order-kicker):not(.lunara-journal-home-card-kicker),.lunara-home-section-summary,.lunara-journal-lead-excerpt,.lunara-journal-wire-meta,.lunara-home-running-order-take,.lunara-journal-home-card-excerpt,.lunara-journal-home-card-meta){color:var(--lunara-ivory-muted,#1f2937)!important;}' +
						sel + ' :is(.lunara-home-section-kicker,.lunara-home-running-order-kicker,.lunara-journal-wire-num,.lunara-journal-lead-kicker,.lunara-journal-home-card-kicker,.lunara-home-running-order-stars,.lunara-section-link,.lunara-home-running-order-all,.lunara-journal-home-card-cta){color:var(--lunara-ivory-gold,#7c6122)!important;}';
				}
			});
		});
	});

	/* ── Lunara Film Studio: granular live sliders & spatial guides (4.4.0) ── */
	var guideTimer = null;
	var guidesEnabled = true;

	function getGuideOverlay() {
		var el = document.getElementById('lunara-spatial-guide-overlay');
		if (!el) {
			el = document.createElement('div');
			el.id = 'lunara-spatial-guide-overlay';
			el.className = 'lunara-spatial-guide-overlay';
			var badge = document.createElement('div');
			badge.id = 'lunara-spatial-guide-badge';
			badge.className = 'lunara-spatial-guide-badge';
			el.appendChild(badge);
			document.body.appendChild(el);
		}
		return el;
	}

	function flashGuide(label) {
		if (!guidesEnabled || !label) {
			return;
		}
		var overlay = getGuideOverlay();
		var badge = document.getElementById('lunara-spatial-guide-badge');
		if (badge) {
			badge.textContent = label;
		}
		overlay.classList.add('is-active');
		if (guideTimer) {
			clearTimeout(guideTimer);
		}
		guideTimer = setTimeout(function () {
			overlay.classList.remove('is-active');
		}, 1200);
	}

	function bindUnitVar(settingId, cssVar, unit, guideLabel) {
		wp.customize(settingId, function (value) {
			value.bind(function (next) {
				document.body.classList.add('lunara-has-granular-tokens');
				var formatted = String(next) + (unit || '');
				root.style.setProperty(cssVar, formatted);
				if (guideLabel) {
					flashGuide(guideLabel + ': ' + formatted);
				}
			});
		});
	}

	bindUnitVar('lunara_header_height', '--lf-header-height', 'px', 'Header Height');
	bindUnitVar('lunara_logo_size', '--lf-logo-size', 'px', 'Logo Height');
	bindUnitVar('lunara_nav_font_size', '--lf-nav-font-size', 'px', 'Nav Font');
	bindUnitVar('lunara_nav_gap', '--lf-nav-gap', 'px', 'Nav Gap');

	wp.customize('lunara_header_show_logo_on_home', function (value) {
		value.bind(function (next) {
			document.body.classList.toggle('lunara-header-always-show-logo', Boolean(next));
			document.querySelectorAll('.lunara-header-brand').forEach(function (el) {
				el.classList.toggle('is-always-visible', Boolean(next));
			});
		});
	});

	bindUnitVar('lunara_headline_size', '--lf-headline-size', 'px', 'Headline');
	bindUnitVar('lunara_headline_line_height', '--lf-headline-lh', '', 'Headline LH');
	bindUnitVar('lunara_headline_letter_spacing', '--lf-headline-ls', 'em', 'Headline Tracking');
	bindUnitVar('lunara_body_size', '--lf-body-size', 'px', 'Body Size');
	bindUnitVar('lunara_body_line_height', '--lf-body-lh', '', 'Body LH');
	bindUnitVar('lunara_ui_font_size', '--lf-ui-size', 'px', 'UI Label');
	bindUnitVar('lunara_ui_letter_spacing', '--lf-ui-ls', 'em', 'UI Tracking');

	bindUnitVar('lunara_social_font_size', '--lf-social-size', 'px', 'Social Font');
	bindUnitVar('lunara_social_icon_size', '--lf-social-icon-size', 'px', 'Social Icon');
	bindUnitVar('lunara_social_icon_gap', '--lf-social-icon-gap', 'px', 'Social Gap');

	bindUnitVar('lunara_content_max_width', '--lf-content-max-width', 'px', 'Content Width');
	bindUnitVar('lunara_vertical_spacing', '--lf-vertical-spacing', 'px', 'Section Spacing');
	bindUnitVar('lunara_hero_min_height', '--lf-hero-height', 'px', 'Hero Min-Height');
	bindUnitVar('lunara_card_padding', '--lf-card-padding', 'px', 'Card Padding');
	bindUnitVar('lunara_border_width', '--lf-border-width', 'px', 'Hairline');

	bindVar('lunara_border_hairline_color', '--lf-border-color');
	bindVar('lunara_social_icon_color', '--lf-social-color');
	bindVar('lunara_social_icon_hover_color', '--lf-social-hover-color');

	wp.customize('lunara_social_font_family', function (value) {
		value.bind(function (next) {
			document.body.classList.add('lunara-has-granular-tokens');
			root.style.setProperty('--lf-social-font', uiStacks[next] || uiStacks.inter);
		});
	});

	var focalMap = { 'face-safe': '50% 20%', 'center': '50% 50%', 'top': '50% 10%' };
	wp.customize('lunara_image_focal_preset', function (value) {
		value.bind(function (next) {
			document.body.classList.add('lunara-has-granular-tokens');
			root.style.setProperty('--lf-image-focal', focalMap[next] || focalMap['face-safe']);
		});
	});

	wp.customize('lunara_page_structure', function (value) {
		value.bind(function (next) {
			document.body.classList.add('lunara-has-granular-tokens');
			document.body.setAttribute('data-lf-structure', next || 'standard');
			flashGuide('Structure: ' + (next || 'standard'));
		});
	});

	wp.customize('lunara_show_pillar_desk', function (value) {
		value.bind(function (next) {
			document.body.classList.toggle('lunara-hide-pillar-desk', !Boolean(next));
		});
	});

	wp.customize('lunara_article_column_align', function (value) {
		value.bind(function (next) {
			var align = ['left', 'center', 'right'].indexOf(next) !== -1 ? next : 'left';
			document.body.classList.remove('lunara-article-align-left', 'lunara-article-align-center', 'lunara-article-align-right');
			document.body.classList.add('lunara-article-align-' + align);
			flashGuide('Column Align: ' + align);
		});
	});

	wp.customize('lunara_show_spatial_guides', function (value) {
		value.bind(function (next) {
			guidesEnabled = Boolean(next);
			if (!guidesEnabled) {
				var overlay = document.getElementById('lunara-spatial-guide-overlay');
				if (overlay) {
					overlay.classList.remove('is-active');
				}
			}
		});
	});
})(window.wp, window.jQuery);
