/**
 * Lunara Film Oscars Portal Live Console (4.9.0).
 *
 * Progressively enhances /oscars/ without touching page-oscars.php byte locks:
 *   1. Live Hero Grouped Search Typeahead (/wp-json/lunara-ledger/v1/search)
 *   2. Interactive 98-Ceremony Era Timeline Strip (/wp-json/lunara-ledger/v1/timeline)
 *   3. Interactive "Pick Anyone & Duel" Arena + Random Iconic Duel (/duels & /compare)
 *   4. Live Prediction Board Filter Bar inside #oscars-board
 *   5. The arrows of the poster rows (5.2.0)
 *   6. The closed sections: an address that names one opens it (5.2.0)
 *
 * 1 to 3 are for a plugin before Oscars Ledger 2.12.0. Its Wall and its previews
 * take their place.
 *
 * Swup-safe via window.LunaraApp.register('oscars-portal-live', ...).
 * Strictly zero innerHTML, 0px corners, >=44px targets, prefers-reduced-motion aware.
 */
(function () {
	'use strict';

	var activeDisposer = null;
	var API_BASE = '/wp-json/lunara-ledger/v1';

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text !== undefined && text !== null) node.textContent = String(text);
		return node;
	}

	function createScope() {
		var cleanups = [];
		var controllers = [];
		var timers = [];
		return {
			on: function (target, type, fn, opts) {
				if (!target || typeof target.addEventListener !== 'function') return;
				target.addEventListener(type, fn, opts);
				cleanups.push(function () {
					try { target.removeEventListener(type, fn, opts); } catch (e) {}
				});
			},
			timeout: function (fn, ms) {
				var id = window.setTimeout(fn, ms);
				timers.push(id);
				return id;
			},
			abortable: function () {
				if (typeof AbortController !== 'function') return null;
				var c = new AbortController();
				controllers.push(c);
				return c;
			},
			cleanup: function (fn) {
				if (typeof fn === 'function') cleanups.push(fn);
			},
			dispose: function () {
				while (controllers.length) {
					try { controllers.pop().abort(); } catch (e) {}
				}
				while (timers.length) {
					window.clearTimeout(timers.pop());
				}
				while (cleanups.length) {
					try { cleanups.pop()(); } catch (e) {}
				}
			}
		};
	}

	function fetchJson(path, scope) {
		if (typeof window.fetch !== 'function') return Promise.resolve(null);
		var ctrl = scope.abortable();
		return window.fetch(API_BASE + path, {
			credentials: 'omit',
			signal: ctrl ? ctrl.signal : undefined
		}).then(function (res) {
			return res.ok ? res.json() : null;
		}).catch(function () {
			return null;
		});
	}

	/* ----------------------------------------------------------------------
	 * 1. Hero Live Grouped Search Typeahead
	 * ------------------------------------------------------------------- */
	function mountHeroSearch(portal, scope) {
		var copy = portal.querySelector('.lunara-oscars-portal-copy');
		if (!copy || copy.querySelector('.lunara-op-search')) return;

		var wrap = el('div', 'lunara-op-search');
		wrap.setAttribute('role', 'search');
		var label = el('label', 'screen-reader-text', 'Search 98 ceremonies, films, nominees, and categories');
		label.htmlFor = 'lunara-op-hero-search';
		var row = el('div', 'lunara-op-search__row');
		var input = el('input', 'lunara-op-search__input');
		input.id = 'lunara-op-hero-search';
		input.type = 'search';
		input.placeholder = 'Search any film, actor, director, category, or year (e.g. Anora, Streep, 1994)…';
		input.autocomplete = 'off';
		var exploreBtn = el('a', 'lunara-op-search__go', 'Open Explorer →');
		exploreBtn.href = '/oscars/explore/';
		row.appendChild(input);
		row.appendChild(exploreBtn);

		var dropdown = el('div', 'lunara-op-search__results');
		dropdown.hidden = true;
		dropdown.setAttribute('role', 'listbox');

		wrap.appendChild(label);
		wrap.appendChild(row);
		wrap.appendChild(dropdown);

		var actions = copy.querySelector('.lunara-oscars-portal-actions');
		if (actions && actions.parentNode === copy) {
			copy.insertBefore(wrap, actions);
		} else {
			copy.appendChild(wrap);
		}

		var debounce = 0;
		var latestQuery = '';

		function hideDropdown() {
			dropdown.hidden = true;
			while (dropdown.firstChild) dropdown.removeChild(dropdown.firstChild);
		}

		function renderSearch(data, q) {
			while (dropdown.firstChild) dropdown.removeChild(dropdown.firstChild);
			if (!data) {
				dropdown.hidden = true;
				return;
			}
			var groups = [
				{ key: 'films', title: 'Films' },
				{ key: 'people', title: 'People' },
				{ key: 'ceremonies', title: 'Ceremonies' },
				{ key: 'categories', title: 'Categories' },
				{ key: 'studios', title: 'Studios & Companies' }
			];
			var total = 0;
			var buckets = data.groups || data;
			groups.forEach(function (g) {
				var list = Array.isArray(buckets[g.key]) ? buckets[g.key] : [];
				if (!list.length) return;
				total += list.length;
				var grp = el('div', 'lunara-op-search__group');
				grp.appendChild(el('div', 'lunara-op-search__group-label', g.title));
				list.slice(0, 4).forEach(function (item) {
					var a = el('a', 'lunara-op-search__item');
					a.href = item.url || ('/oscars/explore/?q=' + encodeURIComponent(item.name || item.label || q));
					a.setAttribute('role', 'option');
					a.appendChild(el('span', 'lunara-op-search__item-name', item.name || item.label || item.id));
					var meta = [];
					if (item.wins) meta.push(item.wins + 'W');
					if (item.nominations) meta.push(item.nominations + 'N');
					if (item.year_label) meta.push(item.year_label);
					if (meta.length) {
						a.appendChild(el('span', 'lunara-op-search__item-meta', meta.join(' · ')));
					}
					grp.appendChild(a);
				});
				dropdown.appendChild(grp);
			});

			if (!total && Array.isArray(data.items) && data.items.length) {
				data.items.slice(0, 8).forEach(function (item) {
					total++;
					var a = el('a', 'lunara-op-search__item');
					a.href = item.url || '/oscars/explore/';
					a.setAttribute('role', 'option');
					a.appendChild(el('span', 'lunara-op-search__item-name', item.name || item.label || item.id));
					if (item.kind) a.appendChild(el('span', 'lunara-op-search__item-meta', item.kind));
					dropdown.appendChild(a);
				});
			}

			if (!total) {
				dropdown.appendChild(el('p', 'lunara-op-search__empty', 'No direct Oscar ledger matches for "' + q + '".'));
			}
			dropdown.hidden = false;
		}

		scope.on(input, 'input', function () {
			var q = input.value.trim();
			exploreBtn.href = q ? ('/oscars/explore/?q=' + encodeURIComponent(q)) : '/oscars/explore/';
			if (debounce) window.clearTimeout(debounce);
			if (q.length < 2) {
				hideDropdown();
				return;
			}
			latestQuery = q;
			debounce = scope.timeout(function () {
				fetchJson('/search?q=' + encodeURIComponent(q) + '&limit=12', scope).then(function (data) {
					if (latestQuery === q) renderSearch(data, q);
				});
			}, 180);
		});

		scope.on(input, 'keydown', function (e) {
			if (e.key === 'Escape') {
				hideDropdown();
				input.blur();
			} else if (e.key === 'Enter' && input.value.trim()) {
				window.location.href = exploreBtn.href;
			}
		});

		scope.on(document, 'click', function (e) {
			if (!wrap.contains(e.target)) hideDropdown();
		});

		scope.cleanup(function () {
			if (wrap.parentNode) wrap.parentNode.removeChild(wrap);
		});
	}

	/* ----------------------------------------------------------------------
	 * 2 and 3. Interactive 98-Ceremony Era Timeline + Pick Anyone & Duel Arena
	 * ------------------------------------------------------------------- */
	function mountInteractiveConsole(portal, scope) {
		if (portal.querySelector('.lunara-op-console, .lunara-oscars-live, .lunara-oscars-folds')) return;

		var section = el('section', 'lunara-home-section lunara-op-console');
		section.setAttribute('aria-label', 'Interactive Oscar Timeline and Duel Arena');
		section.hidden = true;

		var anchor = portal.querySelector('#oscars-doors') || portal.querySelector('.lunara-oscars-portal-links-section');
		if (anchor && anchor.parentNode) {
			anchor.parentNode.insertBefore(section, anchor);
		} else {
			portal.appendChild(section);
		}

		scope.cleanup(function () {
			if (section.parentNode) section.parentNode.removeChild(section);
		});

		Promise.all([
			fetchJson('/timeline', scope),
			fetchJson('/duels', scope)
		]).then(function (results) {
			var timeline = results[0];
			var duelsData = results[1];
			var hasTimeline = timeline && Array.isArray(timeline.ceremonies) && timeline.ceremonies.length > 0;
			var hasDuels = duelsData && Array.isArray(duelsData.duels) && duelsData.duels.length > 0;
			if (!hasTimeline && !hasDuels) return;

			if (hasTimeline) {
				section.appendChild(buildTimelinePanel(timeline, scope));
			}
			if (hasDuels) {
				section.appendChild(buildDuelArena(duelsData.duels, scope));
			}
			section.hidden = false;
		});
	}

	function buildTimelinePanel(timeline, scope) {
		var box = el('div', 'lunara-op-panel lunara-op-timeline');
		var head = el('div', 'lunara-op-panel__head');
		var headText = el('div');
		headText.appendChild(el('p', 'lunara-op-kicker', 'Live Ledger Machine'));
		headText.appendChild(el('h2', 'lunara-op-title', timeline.count + ' Ceremonies Across Cinema History'));
		head.appendChild(headText);

		var decadesWrap = el('div', 'lunara-op-decades');
		decadesWrap.setAttribute('role', 'group');
		decadesWrap.setAttribute('aria-label', 'Jump to Oscar decade');

		var barsWrap = el('div', 'lunara-op-bars');
		var readout = el('div', 'lunara-op-readout');
		readout.setAttribute('aria-live', 'polite');

		var maxNoms = Math.max(1, Number(timeline.max_nominations || 1));
		var ceremonies = timeline.ceremonies;
		var activeIdx = ceremonies.length - 1;
		var barButtons = [];
		var decadeButtons = [];

		function selectCeremony(idx) {
			activeIdx = Math.max(0, Math.min(ceremonies.length - 1, idx));
			var item = ceremonies[activeIdx];
			barButtons.forEach(function (btn, i) {
				var on = i === activeIdx;
				btn.classList.toggle('is-active', on);
				btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			decadeButtons.forEach(function (btn) {
				btn.classList.toggle('is-active', Number(btn.dataset.decade) === Number(item.decade));
			});
			while (readout.firstChild) readout.removeChild(readout.firstChild);

			var meta = el('div', 'lunara-op-readout__main');
			meta.appendChild(el('strong', 'lunara-op-readout__cer', item.label + ' Academy Awards (' + item.year_label + ')'));
			meta.appendChild(el('span', 'lunara-op-readout__stats', item.nominations + ' nominations · ' + item.wins + ' wins · ' + item.categories + ' categories'));
			readout.appendChild(meta);

			var highlights = el('div', 'lunara-op-readout__facts');
			if (item.best_picture && item.best_picture.title) {
				var bpWrap = el('span', 'lunara-op-readout__fact');
				bpWrap.appendChild(el('em', '', 'Best Picture: '));
				if (item.best_picture.url) {
					var bpa = el('a', '', item.best_picture.title);
					bpa.href = item.best_picture.url;
					bpWrap.appendChild(bpa);
				} else {
					bpWrap.appendChild(document.createTextNode(item.best_picture.title));
				}
				highlights.appendChild(bpWrap);
			}
			if (item.top_film && item.top_film.title) {
				var tfWrap = el('span', 'lunara-op-readout__fact');
				tfWrap.appendChild(el('em', '', 'Most Nominated: '));
				if (item.top_film.url) {
					var tfa = el('a', '', item.top_film.title + ' (' + item.top_film.nominations + 'N/' + item.top_film.wins + 'W)');
					tfa.href = item.top_film.url;
					tfWrap.appendChild(tfa);
				} else {
					tfWrap.appendChild(document.createTextNode(item.top_film.title));
				}
				highlights.appendChild(tfWrap);
			}
			readout.appendChild(highlights);

			var links = el('div', 'lunara-op-readout__actions');
			if (item.url) {
				var openCer = el('a', 'lunara-op-btn is-gold', 'Open Ceremony Dossier →');
				openCer.href = item.url;
				links.appendChild(openCer);
			}
			if (item.explore_url) {
				var openExp = el('a', 'lunara-op-btn', 'Filter in Explorer');
				openExp.href = item.explore_url;
				links.appendChild(openExp);
			}
			readout.appendChild(links);
		}

		(timeline.decades || []).forEach(function (dec) {
			var btn = el('button', 'lunara-op-decade-btn', dec.label);
			btn.type = 'button';
			btn.dataset.decade = String(dec.decade);
			scope.on(btn, 'click', function () {
				for (var i = 0; i < ceremonies.length; i++) {
					if (Number(ceremonies[i].decade) === Number(dec.decade)) {
						selectCeremony(i);
						break;
					}
				}
			});
			decadeButtons.push(btn);
			decadesWrap.appendChild(btn);
		});

		ceremonies.forEach(function (item, idx) {
			var btn = el('button', 'lunara-op-bar-btn');
			btn.type = 'button';
			btn.setAttribute('aria-label', item.label + ' Academy Awards (' + item.year_label + ')');
			var pct = Math.max(16, Math.round((Number(item.nominations || 0) / maxNoms) * 100));
			var fill = el('span', 'lunara-op-bar-fill');
			fill.style.height = pct + '%';
			btn.appendChild(fill);
			scope.on(btn, 'click', function () { selectCeremony(idx); });
			scope.on(btn, 'mouseenter', function () { selectCeremony(idx); });
			barButtons.push(btn);
			barsWrap.appendChild(btn);
		});

		head.appendChild(decadesWrap);
		box.appendChild(head);
		box.appendChild(barsWrap);
		box.appendChild(readout);
		selectCeremony(ceremonies.length - 1);
		return box;
	}

	function buildDuelArena(duels, scope) {
		var box = el('div', 'lunara-op-panel lunara-op-duels');
		var head = el('div', 'lunara-op-panel__head');
		var headText = el('div');
		headText.appendChild(el('p', 'lunara-op-kicker', 'Head-to-Head Arena'));
		headText.appendChild(el('h2', 'lunara-op-title', 'Tale of the Tape — Iconic Oscar Duels'));
		head.appendChild(headText);

		var randBtn = el('button', 'lunara-op-btn is-gold', 'Random Legendary Duel ↻');
		randBtn.type = 'button';
		head.appendChild(randBtn);

		var tabs = el('div', 'lunara-op-duel-tabs');
		var stage = el('div', 'lunara-op-duel-stage');

		var currentIdx = 0;

		function renderDuel(duel) {
			while (stage.firstChild) stage.removeChild(stage.firstChild);
			if (!duel || !duel.left || !duel.right) return;
			var pair = [duel.left, duel.right];
			var maxW = Math.max(1, Number(duel.left.wins || 0), Number(duel.right.wins || 0));
			var maxN = Math.max(1, Number(duel.left.nominations || 0), Number(duel.right.nominations || 0));

			var grid = el('div', 'lunara-op-duel-grid');
			pair.forEach(function (side) {
				var card = el('article', 'lunara-op-duel-card');
				var title = el('h3', 'lunara-op-duel-name');
				if (side.url) {
					var a = el('a', '', side.name || side.id);
					a.href = side.url;
					title.appendChild(a);
				} else {
					title.textContent = side.name || side.id;
				}
				card.appendChild(title);
				var wins = Number(side.wins || 0);
				var noms = Number(side.nominations || 0);
				var rate = noms > 0 ? Math.round((wins / noms) * 100) : 0;
				card.appendChild(el('p', 'lunara-op-duel-tally', wins + ' Wins · ' + noms + ' Nominations · ' + rate + '% conversion'));

				var barN = el('div', 'lunara-op-meter');
				var fillN = el('span', 'lunara-op-meter__noms');
				fillN.style.width = Math.max(6, Math.round((noms / maxN) * 100)) + '%';
				barN.appendChild(fillN);
				var fillW = el('span', 'lunara-op-meter__wins');
				fillW.style.width = wins > 0 ? (Math.max(6, Math.round((wins / maxW) * 100)) + '%') : '0%';
				barN.appendChild(fillW);
				card.appendChild(barN);
				grid.appendChild(card);
			});

			stage.appendChild(grid);
			if (duel.explore_url) {
				var foot = el('div', 'lunara-op-duel-foot');
				var open = el('a', 'lunara-op-btn', 'Open Full Tale of the Tape in Explorer →');
				open.href = duel.explore_url;
				foot.appendChild(open);
				stage.appendChild(foot);
			}
		}

		var tabButtons = [];
		duels.slice(0, 6).forEach(function (duel, idx) {
			var b = el('button', 'lunara-op-duel-tab', duel.label || (duel.left.name + ' vs ' + duel.right.name));
			b.type = 'button';
			scope.on(b, 'click', function () {
				currentIdx = idx;
				tabButtons.forEach(function (x, i) { x.classList.toggle('is-active', i === idx); });
				renderDuel(duel);
			});
			tabButtons.push(b);
			tabs.appendChild(b);
		});

		scope.on(randBtn, 'click', function () {
			if (duels.length < 2) return;
			var next = currentIdx;
			while (next === currentIdx) {
				next = Math.floor(Math.random() * duels.length);
			}
			currentIdx = next;
			tabButtons.forEach(function (x, i) { x.classList.toggle('is-active', i === next); });
			renderDuel(duels[next]);
		});

		box.appendChild(head);
		box.appendChild(tabs);
		box.appendChild(stage);
		if (tabButtons[0]) tabButtons[0].classList.add('is-active');
		renderDuel(duels[0]);
		return box;
	}

	/* ----------------------------------------------------------------------
	 * 4. Live Prediction Board Filter Bar inside #oscars-board
	 * ------------------------------------------------------------------- */
	function mountBoardFilter(portal, scope) {
		var board = portal.querySelector('#oscars-board');
		if (!board || board.querySelector('.lunara-op-board-filter')) return;
		var rows = Array.prototype.slice.call(board.querySelectorAll('.lunara-oscars-board-row'));
		if (rows.length < 2) return;

		var bar = el('div', 'lunara-op-board-filter');
		var pills = el('div', 'lunara-op-board-pills');
		pills.setAttribute('role', 'group');
		pills.setAttribute('aria-label', 'Filter prediction board status');

		var statuses = ['All'];
		rows.forEach(function (row) {
			var st = row.querySelector('.lunara-oscars-board-status');
			var txt = st ? st.textContent.trim() : '';
			if (txt && statuses.indexOf(txt) === -1) statuses.push(txt);
		});

		var activeStatus = 'All';
		var input = el('input', 'lunara-op-board-search');
		input.type = 'search';
		input.placeholder = 'Filter categories or contenders…';
		input.setAttribute('aria-label', 'Filter prediction board');
		var countEl = el('span', 'lunara-op-board-count', rows.length + ' races');

		function apply() {
			var q = input.value.trim().toLowerCase();
			var vis = 0;
			rows.forEach(function (row) {
				var st = row.querySelector('.lunara-oscars-board-status');
				var stText = st ? st.textContent.trim() : '';
				var okStatus = activeStatus === 'All' || stText === activeStatus;
				var okQuery = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
				row.hidden = !(okStatus && okQuery);
				if (!row.hidden) vis++;
			});
			if (rows[0].parentNode.scrollTo) rows[0].parentNode.scrollTo({ left: 0 });
			countEl.textContent = vis + ' / ' + rows.length + ' races';
		}

		var pillBtns = [];
		statuses.forEach(function (st) {
			var btn = el('button', 'lunara-op-board-pill' + (st === 'All' ? ' is-active' : ''), st);
			btn.type = 'button';
			btn.setAttribute('aria-pressed', st === 'All' ? 'true' : 'false');
			scope.on(btn, 'click', function () {
				activeStatus = st;
				pillBtns.forEach(function (p) {
					var on = p === btn;
					p.classList.toggle('is-active', on);
					p.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
			pillBtns.push(btn);
			pills.appendChild(btn);
		});

		scope.on(input, 'input', apply);
		scope.on(input, 'keydown', function (e) {
			if (e.key === 'Escape') {
				input.value = '';
				apply();
			}
		});

		bar.appendChild(pills);
		bar.appendChild(input);
		bar.appendChild(countEl);

		var list = board.querySelector('.lunara-oscars-board-list');
		if (list && list.parentNode) {
			list.parentNode.insertBefore(bar, list);
		} else {
			board.appendChild(bar);
		}

		scope.cleanup(function () {
			rows.forEach(function (r) { r.hidden = false; });
			if (bar.parentNode) bar.parentNode.removeChild(bar);
		});
	}

	/* ----------------------------------------------------------------------
	 * 5. The arrows of a poster row
	 * ------------------------------------------------------------------- */
	var RAILS = '.lunara-oscars-board.is-rail .lunara-oscars-board-list, .lunara-oscars-fold .lunara-oscars-portal-spotlight-grid, '
		+ '.lunara-oscars-fold .lunara-oscars-portal-title-grid, .lunara-oscars-fold .lunara-ceremony-winners-grid';

	function mountRail(rail, scope) {
		var still = window.matchMedia('(prefers-reduced-motion: reduce)');
		var nav = el('div', 'lunara-oscars-rail-nav');
		var heading = (rail.closest('.lunara-oscars-fold') || rail.closest('.lunara-home-section')).querySelector('h2');
		var frame = 0;
		nav.setAttribute('role', 'group');
		if (heading) nav.setAttribute('aria-label', heading.textContent.trim());
		var buttons = [['Show the previous ones', '←', -1], ['Show the next ones', '→', 1]].map(function (part) {
			var button = el('button', 'lunara-oscars-rail-button', part[1]);
			button.type = 'button';
			button.setAttribute('aria-label', part[0]);
			scope.on(button, 'click', function () {
				rail.scrollBy({ left: part[2] * rail.clientWidth * 0.9, behavior: still.matches ? 'auto' : 'smooth' });
			});
			nav.appendChild(button);
			return button;
		});

		function read() {
			frame = 0;
			var end = rail.scrollWidth - rail.clientWidth;
			nav.hidden = end < 2;
			buttons[0].setAttribute('aria-disabled', rail.scrollLeft < 2 ? 'true' : 'false');
			buttons[1].setAttribute('aria-disabled', rail.scrollLeft > end - 2 ? 'true' : 'false');
		}
		function soon() {
			if (!frame) frame = window.requestAnimationFrame(read);
		}

		var bar = rail.parentNode.querySelector('.lunara-op-board-filter') || rail.parentNode.querySelector('.lunara-section-link');
		bar = bar && bar.matches('a') ? bar.parentNode : bar;
		if (bar) bar.appendChild(nav);
		else rail.parentNode.insertBefore(nav, rail);
		scope.on(rail, 'scroll', soon, { passive: true });
		// A filter, a turned phone and an opened section all change what fits.
		var sizes = typeof ResizeObserver === 'function' ? new ResizeObserver(soon) : null;
		var rows = typeof MutationObserver === 'function' ? new MutationObserver(soon) : null;
		if (sizes) sizes.observe(rail);
		if (rows) rows.observe(rail, { subtree: true, attributes: true, attributeFilter: ['hidden'] });
		scope.cleanup(function () {
			if (sizes) sizes.disconnect();
			if (rows) rows.disconnect();
			if (frame) window.cancelAnimationFrame(frame);
			if (nav.parentNode) nav.parentNode.removeChild(nav);
		});
		read();
	}

	/* ----------------------------------------------------------------------
	 * 6. The closed sections
	 * ------------------------------------------------------------------- */
	function mountFolds(portal, scope) {
		function reveal() {
			var target = window.location.hash.length > 1 ? document.getElementById(window.location.hash.slice(1)) : null;
			var fold = target ? target.closest('.lunara-oscars-fold') : null;
			if (!fold) return;
			fold.open = true;
			fold.scrollIntoView();
		}
		scope.on(window, 'hashchange', reveal);
		reveal();
	}

	function mountPortal(root) {
		if (activeDisposer) {
			activeDisposer();
			activeDisposer = null;
		}
		var scopeRoot = root || document;
		var portal = scopeRoot.querySelector('.lunara-oscars-portal') || document.querySelector('.lunara-oscars-portal');
		if (!portal) return function () {};

		var scope = createScope();
		mountHeroSearch(portal, scope);
		mountInteractiveConsole(portal, scope);
		mountBoardFilter(portal, scope);
		Array.prototype.forEach.call(portal.querySelectorAll(RAILS), function (rail) { mountRail(rail, scope); });
		mountFolds(portal, scope);

		var dispose = function () {
			scope.dispose();
			if (activeDisposer === dispose) activeDisposer = null;
		};
		activeDisposer = dispose;
		return dispose;
	}

	if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
		window.LunaraApp.register('oscars-portal-live', function (pageRoot) {
			return mountPortal(pageRoot);
		});
	} else {
		var boot = function () { mountPortal(document); };
		if (document.readyState !== 'loading') boot();
		else document.addEventListener('DOMContentLoaded', boot, { once: true });
		window.addEventListener('lunara:page:mount', function (e) {
			mountPortal(e && e.detail && e.detail.root ? e.detail.root : document);
		});
		window.addEventListener('lunara:page:teardown', function () {
			if (activeDisposer) activeDisposer();
		});
	}
})();
