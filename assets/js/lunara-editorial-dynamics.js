/**
 * Lunara Film Editorial Cinema Dynamics (3.4.0).
 *
 * Swup-safe (registered via window.LunaraApp.register('editorial-dynamics', ...)),
 * GPU-only choreography strictly honoring prefers-reduced-motion:
 *   1. Gold reading-progress hairline on single-review / single-journal
 *   2. Interactive 3-film Debrief spotlighting (hover + keyboard focus + arrow keys)
 *   3. Auto-advancing & interactive Homepage Cinema Stage Story Reel (pauses on hover/focus)
 *   4. Interactive Living Oscars Ledger search typeahead & Head-to-Head matchup switcher
 *   5. Mechanical rolling tabular-numeral counters (never hides or dims sections at opacity:0)
 */
(function () {
	'use strict';

	var activeDisposer = null;

	function reducedMotion() {
		return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function createLocalScope() {
		var fns = [];
		var timers = [];
		var intervals = [];
		var frames = [];
		var controllers = [];

		return {
			on: function (target, type, handler, options) {
				if (!target || typeof target.addEventListener !== 'function') return;
				target.addEventListener(type, handler, options);
				fns.push(function () {
					try { target.removeEventListener(type, handler, options); } catch (e) {}
				});
			},
			timeout: function (fn, ms) {
				var id = window.setTimeout(fn, ms);
				timers.push(id);
				return id;
			},
			interval: function (fn, ms) {
				var id = window.setInterval(fn, ms);
				intervals.push(id);
				return id;
			},
			clearInterval: function (id) {
				if (id) window.clearInterval(id);
			},
			frame: function (fn) {
				var id = window.requestAnimationFrame(fn);
				frames.push(id);
				return id;
			},
			cancelFrame: function (id) {
				if (id) window.cancelAnimationFrame(id);
			},
			observe: function (observer) {
				if (observer && typeof observer.disconnect === 'function') {
					fns.push(function () {
						try { observer.disconnect(); } catch (e) {}
					});
				}
				return observer;
			},
			abortable: function () {
				if (typeof AbortController !== 'function') return null;
				var c = new AbortController();
				controllers.push(c);
				return c;
			},
			cleanup: function (fn) {
				if (typeof fn === 'function') fns.push(fn);
			},
			dispose: function () {
				while (controllers.length) {
					var c = controllers.pop();
					try { c.abort(); } catch (e) {}
				}
				while (intervals.length) {
					window.clearInterval(intervals.pop());
				}
				while (timers.length) {
					window.clearTimeout(timers.pop());
				}
				while (frames.length) {
					window.cancelAnimationFrame(frames.pop());
				}
				while (fns.length) {
					var fn = fns.pop();
					try { fn(); } catch (e) {}
				}
			}
		};
	}

	function removeOrphanProgressBars() {
		var bars = document.querySelectorAll('#lunara-reading-progress, .lunara-reading-progress');
		Array.prototype.forEach.call(bars, function (bar) {
			if (bar && bar.parentNode) {
				bar.parentNode.removeChild(bar);
			}
		});
	}

	function mountReadingProgress() {
		// Reading-progress runner line permanently removed per owner direction (4.8.3).
		removeOrphanProgressBars();
	}

	function mountSpotlightGroup(root, gridSelector, cardSelector, tracker) {
		var grids = (root || document).querySelectorAll(gridSelector);
		Array.prototype.forEach.call(grids, function (grid) {
			var cards = grid.querySelectorAll(cardSelector);
			if (cards.length < 2) return;

			function activate(target) {
				grid.classList.add('is-debrief-spotlight');
				Array.prototype.forEach.call(cards, function (c) {
					c.classList.toggle('is-debrief-active', c === target);
				});
			}

			function clear() {
				grid.classList.remove('is-debrief-spotlight');
				Array.prototype.forEach.call(cards, function (c) {
					c.classList.remove('is-debrief-active');
				});
			}

			Array.prototype.forEach.call(cards, function (card, index) {
				var onEnter = function () { activate(card); };
				tracker.on(card, 'mouseenter', onEnter);
				tracker.on(card, 'focusin', onEnter);
				tracker.on(card, 'keydown', function (e) {
					if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
					var nextIdx = e.key === 'ArrowRight'
						? (index + 1) % cards.length
						: (index - 1 + cards.length) % cards.length;
					var nextCard = cards[nextIdx];
					if (!nextCard) return;
					var focusable = nextCard.matches('a, button, [tabindex]')
						? nextCard
						: nextCard.querySelector('a, button, [tabindex]');
					if (focusable && typeof focusable.focus === 'function') {
						e.preventDefault();
						focusable.focus();
						activate(nextCard);
					}
				});
			});

			tracker.on(grid, 'mouseleave', clear);
			tracker.on(grid, 'focusout', function (e) {
				if (!e.relatedTarget || !grid.contains(e.relatedTarget)) {
					clear();
				}
			});
			tracker.cleanup(clear);
		});
	}

	function mountCoverSwitcher(root, tracker) {
		var scopeRoot = root || document;
		var desk = scopeRoot.querySelector('[data-lunara-cover-desk]') || document.querySelector('[data-lunara-cover-desk]');
		if (!desk) return;

		var masthead = desk.closest('.lunara-home-masthead') || document;
		var stage = desk.closest('.lunara-home-cinema-stage') || masthead;
		var tabs = desk.querySelectorAll('[data-lunara-cover-story]');
		if (tabs.length < 2) return;

		var linkEl = masthead.querySelector('[data-lunara-cover-link], .lunara-home-front-desk-lead-link');
		var labelEl = masthead.querySelector('[data-lunara-cover-label], .lunara-home-front-desk-label');
		var titleEl = masthead.querySelector('[data-lunara-cover-title], .lunara-home-front-desk-title');
		var copyEl = masthead.querySelector('[data-lunara-cover-copy], .lunara-home-front-desk-copy');
		var ctaEl = masthead.querySelector('[data-lunara-cover-cta], .lunara-home-front-desk-cta');
		var imgEl = masthead.querySelector('.lunara-home-front-desk-lead-media');
		var frontPage = document.querySelector('.lunara-front-page');
		var currentIndex = 0;
		var autoTimer = 0;
		var paused = false;

		function parseStory(tab) {
			var raw = tab ? tab.getAttribute('data-lunara-cover-story') : '';
			if (!raw) return null;
			try {
				var s = JSON.parse(raw);
				return s && s.film ? s : null;
			} catch (e) {
				return null;
			}
		}

		function selectStoryByIndex(idx) {
			var nextIdx = ((idx % tabs.length) + tabs.length) % tabs.length;
			var tab = tabs[nextIdx];
			var story = parseStory(tab);
			if (!tab || !story) return;
			currentIndex = nextIdx;

			Array.prototype.forEach.call(tabs, function (t) {
				var active = t === tab;
				t.classList.toggle('is-active', active);
				if (active) t.setAttribute('aria-current', 'true');
				else t.removeAttribute('aria-current');
			});

			if (linkEl && story.url) linkEl.setAttribute('href', story.url);
			if (labelEl && story.label) labelEl.textContent = story.label;
			if (titleEl && story.film) {
				while (titleEl.firstChild) titleEl.removeChild(titleEl.firstChild);
				var filmSpan = document.createElement('span');
				filmSpan.className = 'lunara-home-front-desk-film';
				filmSpan.textContent = story.film;
				titleEl.appendChild(filmSpan);
				if (story.take) {
					var sepSpan = document.createElement('span');
					sepSpan.className = 'lunara-screen-reader-text';
					sepSpan.textContent = ' – ';
					var takeSpan = document.createElement('span');
					takeSpan.className = 'lunara-home-front-desk-take';
					takeSpan.textContent = story.take;
					titleEl.appendChild(sepSpan);
					titleEl.appendChild(takeSpan);
				}
			}
			if (copyEl && typeof story.excerpt === 'string') {
				copyEl.textContent = story.excerpt;
			}
			if (ctaEl && story.cta) {
				if (ctaEl.hasAttribute('data-lunara-cover-cta')) {
					ctaEl.textContent = story.cta;
				} else {
					while (ctaEl.firstChild) ctaEl.removeChild(ctaEl.firstChild);
					ctaEl.appendChild(document.createTextNode(story.cta + ' '));
					var arrowSpan = document.createElement('span');
					arrowSpan.setAttribute('aria-hidden', 'true');
					arrowSpan.textContent = '\u2192';
					ctaEl.appendChild(arrowSpan);
				}
			}
			if (imgEl && story.image && imgEl.getAttribute('src') !== story.image) {
				if (!reducedMotion() && frontPage) {
					frontPage.classList.add('lunara-front-page-lead-fading');
					tracker.timeout(function () {
						imgEl.removeAttribute('srcset');
						imgEl.setAttribute('src', story.image);
						frontPage.classList.remove('lunara-front-page-lead-fading');
					}, 110);
				} else {
					imgEl.removeAttribute('srcset');
					imgEl.setAttribute('src', story.image);
				}
			}
		}

		function stopAuto() {
			if (autoTimer) {
				tracker.clearInterval(autoTimer);
				autoTimer = 0;
			}
			if (document.body) document.body.classList.remove('lunara-reel-running');
		}

		function startAuto() {
			stopAuto();
			if (paused || reducedMotion() || document.visibilityState === 'hidden') return;
			if (document.body) document.body.classList.add('lunara-reel-running');
			autoTimer = tracker.interval(function () {
				selectStoryByIndex(currentIndex + 1);
			}, 7000);
		}

		Array.prototype.forEach.call(tabs, function (tab, idx) {
			tracker.on(tab, 'click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
				if (parseStory(tab)) {
					e.preventDefault();
					selectStoryByIndex(idx);
					startAuto();
				}
			});
			tracker.on(tab, 'keydown', function (e) {
				if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
				var nextIdx = e.key === 'ArrowRight' ? (idx + 1) % tabs.length : (idx - 1 + tabs.length) % tabs.length;
				var next = tabs[nextIdx];
				if (next) {
					e.preventDefault();
					next.focus();
					selectStoryByIndex(nextIdx);
					startAuto();
				}
			});
		});

		tracker.on(stage, 'mouseenter', function () { paused = true; stopAuto(); });
		tracker.on(stage, 'mouseleave', function () { paused = false; startAuto(); });
		tracker.on(stage, 'focusin', function () { paused = true; stopAuto(); });
		tracker.on(stage, 'focusout', function (e) {
			if (!e.relatedTarget || !stage.contains(e.relatedTarget)) {
				paused = false;
				startAuto();
			}
		});
		tracker.on(document, 'visibilitychange', function () {
			if (document.visibilityState === 'hidden') stopAuto();
			else startAuto();
		});
		tracker.cleanup(stopAuto);
		startAuto();
	}

	function mountOscarsLedgerShowcase(root, tracker) {
		var scopeRoot = root || document;
		var showcase = scopeRoot.querySelector('[data-lunara-ledger-showcase]') || document.querySelector('[data-lunara-ledger-showcase]');
		if (!showcase) return;

		var searchForm = showcase.querySelector('[data-lunara-ledger-search]');
		var input = searchForm ? searchForm.querySelector('input[name="q"]') : null;
		var suggestBox = searchForm ? searchForm.querySelector('[data-lunara-ledger-suggest]') : null;
		var searchEndpoint = searchForm ? searchForm.getAttribute('data-search-endpoint') : '';
		var searchAbort = null;

		function hideSuggest() {
			if (!suggestBox) return;
			suggestBox.hidden = true;
			while (suggestBox.firstChild) suggestBox.removeChild(suggestBox.firstChild);
		}

		function renderSuggestions(payload) {
			if (!suggestBox || !payload) return;
			while (suggestBox.firstChild) suggestBox.removeChild(suggestBox.firstChild);

			var items = [];
			if (Array.isArray(payload.results)) {
				items = payload.results;
			} else {
				['films', 'people', 'ceremonies', 'categories'].forEach(function (group) {
					if (Array.isArray(payload[group])) {
						payload[group].forEach(function (entry) {
							items.push(entry);
						});
					}
				});
			}

			items = items.slice(0, 6);
			if (!items.length) {
				hideSuggest();
				return;
			}

			items.forEach(function (item) {
				var title = item.title || item.name || item.label || '';
				var url = item.url || item.permalink || '';
				if (!title || !url) return;
				var a = document.createElement('a');
				a.className = 'lunara-home-ledger-suggest-item';
				a.setAttribute('href', url);
				var nameSpan = document.createElement('span');
				nameSpan.textContent = title;
				a.appendChild(nameSpan);
				var meta = item.subtitle || item.meta || item.summary || item.type || '';
				if (meta) {
					var metaSpan = document.createElement('span');
					metaSpan.className = 'lunara-home-ledger-suggest-meta';
					metaSpan.textContent = meta;
					a.appendChild(metaSpan);
				}
				suggestBox.appendChild(a);
			});

			suggestBox.hidden = suggestBox.childNodes.length === 0;
		}

		if (input && suggestBox && searchEndpoint && typeof window.fetch === 'function') {
			var debounceId = 0;
			tracker.on(input, 'input', function () {
				var q = (input.value || '').trim();
				if (debounceId) window.clearTimeout(debounceId);
				if (searchAbort) {
					try { searchAbort.abort(); } catch (e) {}
					searchAbort = null;
				}
				if (q.length < 2) {
					hideSuggest();
					return;
				}
				debounceId = tracker.timeout(function () {
					searchAbort = tracker.abortable();
					var sep = searchEndpoint.indexOf('?') === -1 ? '?' : '&';
					window.fetch(searchEndpoint + sep + 'q=' + encodeURIComponent(q) + '&limit=6', {
						credentials: 'same-origin',
						signal: searchAbort ? searchAbort.signal : undefined
					})
						.then(function (r) {
							if (!r.ok) throw new Error('HTTP ' + r.status);
							return r.json();
						})
						.then(renderSuggestions)
						.catch(function (err) {
							if (err && err.name === 'AbortError') return;
							hideSuggest();
						});
				}, 160);
			});

			tracker.on(input, 'keydown', function (e) {
				if (e.key === 'Escape') hideSuggest();
			});

			tracker.on(document, 'click', function (e) {
				if (searchForm && !searchForm.contains(e.target)) {
					hideSuggest();
				}
			});
		}

		var matchupTabs = showcase.querySelectorAll('[data-lunara-matchup], [data-lunara-matchup-entities]');
		var stage = showcase.querySelector('[data-lunara-matchup-stage]');
		var exploreLink = showcase.querySelector('[data-lunara-matchup-explore], [data-lunara-matchup-link]');
		var compareEndpoint = showcase.getAttribute('data-compare-endpoint') || '';
		var compareAbort = null;

		function renderMatchupStage(left, right, exploreUrl) {
			if (!stage || !left || !right) return;
			var lw = parseInt(left.wins || 0, 10) || 0;
			var rw = parseInt(right.wins || 0, 10) || 0;
			var ln = parseInt(left.nominations || 0, 10) || 0;
			var rn = parseInt(right.nominations || 0, 10) || 0;
			var maxN = Math.max(1, ln, rn);

			while (stage.firstChild) stage.removeChild(stage.firstChild);

			[
				{ data: left, wins: lw, noms: ln, ratio: Math.max(0.08, ln / maxN), side: 'is-left' },
				{ data: right, wins: rw, noms: rn, ratio: Math.max(0.08, rn / maxN), side: 'is-right' }
			].forEach(function (entry) {
				var col = document.createElement('div');
				col.className = 'lunara-home-ledger-contender ' + entry.side;
				var name = document.createElement('strong');
				name.className = 'lunara-home-ledger-contender-name';
				name.setAttribute('data-contender-name', '');
				name.textContent = entry.data.title || entry.data.name || '';
				var tally = document.createElement('span');
				tally.className = 'lunara-home-ledger-contender-stats';
				tally.setAttribute('data-contender-stats', '');
				tally.textContent = entry.wins.toLocaleString() + ' wins · ' + entry.noms.toLocaleString() + ' nominations';
				var track = document.createElement('span');
				track.className = 'lunara-home-ledger-contender-track';
				track.setAttribute('aria-hidden', 'true');
				var bar = document.createElement('span');
				bar.className = 'lunara-home-ledger-contender-bar';
				bar.setAttribute('data-contender-bar', '');
				bar.style.setProperty('--lunara-h2h-ratio', entry.ratio.toFixed(4));
				bar.style.transform = 'scaleX(' + entry.ratio.toFixed(4) + ')';
				track.appendChild(bar);
				col.appendChild(name);
				col.appendChild(tally);
				col.appendChild(track);
				stage.appendChild(col);
			});

			if (exploreLink && exploreUrl) {
				exploreLink.setAttribute('href', exploreUrl);
			}
		}

		if (matchupTabs.length && stage) {
			Array.prototype.forEach.call(matchupTabs, function (tab) {
				tracker.on(tab, 'click', function (e) {
					if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
					var raw = tab.getAttribute('data-lunara-matchup');
					var entitiesAttr = tab.getAttribute('data-lunara-matchup-entities');
					var parsed = null;
					if (raw) {
						try { parsed = JSON.parse(raw); } catch (err) {}
					} else if (entitiesAttr) {
						parsed = { ids: entitiesAttr.split(',').map(function (s) { return s.trim(); }).filter(Boolean) };
					}
					if (!parsed) return;

					e.preventDefault();
					Array.prototype.forEach.call(matchupTabs, function (t) {
						var active = t === tab;
						t.classList.toggle('is-active', active);
						if (active) t.setAttribute('aria-current', 'true');
						else t.removeAttribute('aria-current');
					});

					if (parsed.left && parsed.right && (typeof parsed.left.nominations !== 'undefined')) {
						renderMatchupStage(parsed.left, parsed.right, parsed.url || tab.getAttribute('href'));
						return;
					}

					var ids = parsed.ids || [];
					if (!ids.length || !compareEndpoint || typeof window.fetch !== 'function') return;
					if (compareAbort) {
						try { compareAbort.abort(); } catch (err) {}
					}
					compareAbort = tracker.abortable();
					var sep = compareEndpoint.indexOf('?') === -1 ? '?' : '&';
					var joined = encodeURIComponent(ids.join(','));
					window.fetch(compareEndpoint + sep + 'entities=' + joined + '&ids=' + joined, {
						credentials: 'same-origin',
						signal: compareAbort ? compareAbort.signal : undefined
					})
						.then(function (r) {
							if (!r.ok) throw new Error('HTTP ' + r.status);
							return r.json();
						})
						.then(function (data) {
							if (data && data.left && data.right) {
								renderMatchupStage(data.left, data.right, data.explore_url || tab.getAttribute('href'));
								return;
							}
							var entities = Array.isArray(data.entities) ? data.entities : (Array.isArray(data.contenders) ? data.contenders : []);
							if (entities.length >= 2) {
								renderMatchupStage(entities[0], entities[1], data.explore_url || tab.getAttribute('href'));
							}
						})
						.catch(function (err) {
							if (err && err.name === 'AbortError') return;
							var fallbackHref = tab.getAttribute('href');
							if (fallbackHref && exploreLink) exploreLink.setAttribute('href', fallbackHref);
						});
				});
			});
		}
	}

	function animateNumericCounter(el, tracker) {
		var target = parseInt(el.getAttribute('data-lunara-count-to'), 10);
		if (!target || isNaN(target) || target <= 0) return;
		if (reducedMotion() || document.visibilityState === 'hidden') {
			el.textContent = target.toLocaleString();
			return;
		}

		var start = performance.now();
		var duration = 850;
		var frameId = 0;
		var cancelled = false;

		function tick(now) {
			if (cancelled) return;
			if (document.visibilityState === 'hidden') {
				el.textContent = target.toLocaleString();
				return;
			}
			var t = Math.min(1, Math.max(0, (now - start) / duration));
			var eased = 1 - Math.pow(1 - t, 3);
			el.textContent = Math.round(target * eased).toLocaleString();
			if (t < 1) {
				frameId = tracker.frame(tick);
			} else {
				el.textContent = target.toLocaleString();
			}
		}

		frameId = tracker.frame(tick);
		tracker.cleanup(function () {
			cancelled = true;
			if (frameId) tracker.cancelFrame(frameId);
			el.textContent = target.toLocaleString();
		});
	}

	function mountCounters(root, tracker) {
		var scopeRoot = root || document;
		var counters = scopeRoot.querySelectorAll('[data-lunara-count-to]');
		if (!counters.length && scopeRoot !== document) {
			counters = document.querySelectorAll('[data-lunara-count-to]');
		}
		if (!counters.length) return;

		if (reducedMotion() || !('IntersectionObserver' in window)) {
			Array.prototype.forEach.call(counters, function (el) {
				animateNumericCounter(el, tracker);
			});
			return;
		}

		var counterIo = tracker.observe(new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					animateNumericCounter(entry.target, tracker);
					counterIo.unobserve(entry.target);
				}
			});
		}, { threshold: 0.15 }));

		Array.prototype.forEach.call(counters, function (el) {
			counterIo.observe(el);
		});
	}

	function makeEl(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text !== undefined && text !== null) node.textContent = String(text);
		return node;
	}

	function parseCardStars(card) {
		var starEl = card.querySelector('.lunara-review-grid-stars, .lunara-stars, [aria-label*="out of 5"]');
		var raw = starEl ? ((starEl.getAttribute('aria-label') || '') + ' ' + starEl.textContent) : card.textContent;
		var numMatch = raw.match(/([0-5](?:\.[05])?)\s*(?:\/\s*5|out of 5)/i);
		if (numMatch) return parseFloat(numMatch[1]);
		var full = (raw.match(/★/g) || []).length;
		var half = /½/.test(raw) ? 0.5 : 0;
		return full + half;
	}

	function mountReviewsCommandBar(root, tracker) {
		var scopeRoot = root || document;
		var archive = scopeRoot.querySelector('.lunara-review-archive-page') || document.querySelector('.lunara-review-archive-page');
		if (!archive || archive.querySelector('.lunara-archive-command-bar')) return;
		// The Review Wall searches and orders every review, not only the cards of this page. The line of a director shows every score.
		if (document.querySelector('[data-lunara-review-wall], .lunara-review-archive-slot-line')) return;
		var grid = archive.querySelector('.lunara-review-grid');
		if (!grid) return;
		var cards = Array.prototype.slice.call(grid.querySelectorAll('.lunara-review-grid-card'));
		if (cards.length < 2) return;

		var bar = makeEl('div', 'lunara-archive-command-bar');
		bar.setAttribute('aria-label', 'Filter reviews');
		var pills = makeEl('div', 'lunara-archive-command-pills');
		pills.setAttribute('role', 'group');

		var tiers = [
			{ id: 'all', label: 'All Ratings', min: 0 },
			{ id: '5', label: '5★ Masterworks', min: 5 },
			{ id: '4', label: '4★ & Up', min: 4 },
			{ id: '3', label: '3★ & Up', min: 3 }
		];
		var activeMin = 0;
		var right = makeEl('div', 'lunara-archive-command-right');
		var search = makeEl('input', 'lunara-archive-search');
		search.type = 'search';
		search.placeholder = 'Filter reviews on this page…';
		search.setAttribute('aria-label', 'Filter reviews by title or take');
		var viewBtn = makeEl('button', 'lunara-archive-pill', 'List View');
		viewBtn.type = 'button';
		viewBtn.setAttribute('aria-pressed', 'false');
		var countEl = makeEl('span', 'lunara-archive-count', cards.length + ' reviews');

		var cardData = cards.map(function (c) {
			return { el: c, stars: parseCardStars(c), text: c.textContent.toLowerCase() };
		});

		function apply() {
			var q = search.value.trim().toLowerCase();
			var vis = 0;
			cardData.forEach(function (item) {
				var okStars = activeMin <= 0 || item.stars >= activeMin;
				var okQuery = !q || item.text.indexOf(q) !== -1;
				item.el.hidden = !(okStars && okQuery);
				if (!item.el.hidden) vis++;
			});
			countEl.textContent = vis + ' / ' + cards.length + ' reviews';
		}

		var tierBtns = [];
		tiers.forEach(function (t, i) {
			var btn = makeEl('button', 'lunara-archive-pill' + (i === 0 ? ' is-active' : ''), t.label);
			btn.type = 'button';
			btn.setAttribute('aria-pressed', i === 0 ? 'true' : 'false');
			tracker.on(btn, 'click', function () {
				activeMin = t.min;
				tierBtns.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
			tierBtns.push(btn);
			pills.appendChild(btn);
		});

		tracker.on(search, 'input', apply);
		tracker.on(search, 'keydown', function (e) {
			if (e.key === 'Escape') {
				search.value = '';
				apply();
			}
		});
		tracker.on(viewBtn, 'click', function () {
			var listOn = grid.classList.toggle('is-list-view');
			viewBtn.classList.toggle('is-active', listOn);
			viewBtn.setAttribute('aria-pressed', listOn ? 'true' : 'false');
			viewBtn.textContent = listOn ? 'Grid View' : 'List View';
		});

		right.appendChild(search);
		right.appendChild(viewBtn);
		right.appendChild(countEl);
		bar.appendChild(pills);
		bar.appendChild(right);
		grid.parentNode.insertBefore(bar, grid);

		tracker.cleanup(function () {
			grid.classList.remove('is-list-view');
			cards.forEach(function (c) { c.hidden = false; });
			if (bar.parentNode) bar.parentNode.removeChild(bar);
		});
	}

	function mountJournalFilterBar(root, tracker) {
		var scopeRoot = root || document;
		var archive = scopeRoot.querySelector('.lunara-journal-archive-page') || document.querySelector('.lunara-journal-archive-page');
		if (!archive || archive.querySelector('.lunara-archive-command-bar')) return;
		var cards = Array.prototype.slice.call(archive.querySelectorAll('.lunara-journal-archive-card'));
		if (cards.length < 2) return;
		var grid = cards[0].parentNode;
		if (!grid) return;

		var bar = makeEl('div', 'lunara-archive-command-bar');
		bar.setAttribute('aria-label', 'Filter Journal dispatches');
		var pills = makeEl('div', 'lunara-archive-command-pills');
		pills.setAttribute('role', 'group');

		var sections = ['All'];
		cards.forEach(function (c) {
			var typeEl = c.querySelector('.lunara-journal-archive-card-type, .lunara-dispatch-type');
			var label = typeEl ? typeEl.textContent.trim() : '';
			if (label && sections.indexOf(label) === -1) sections.push(label);
		});

		var activeSection = 'All';
		var right = makeEl('div', 'lunara-archive-command-right');
		var search = makeEl('input', 'lunara-archive-search');
		search.type = 'search';
		search.placeholder = 'Filter dispatches by headline…';
		search.setAttribute('aria-label', 'Filter Journal dispatches');
		var countEl = makeEl('span', 'lunara-archive-count', cards.length + ' dispatches');

		function apply() {
			var q = search.value.trim().toLowerCase();
			var vis = 0;
			cards.forEach(function (c) {
				var typeEl = c.querySelector('.lunara-journal-archive-card-type, .lunara-dispatch-type');
				var label = typeEl ? typeEl.textContent.trim() : '';
				var okSec = activeSection === 'All' || label === activeSection;
				var okQ = !q || c.textContent.toLowerCase().indexOf(q) !== -1;
				c.hidden = !(okSec && okQ);
				if (!c.hidden) vis++;
			});
			countEl.textContent = vis + ' / ' + cards.length + ' dispatches';
		}

		var secBtns = [];
		sections.slice(0, 6).forEach(function (sec, i) {
			var btn = makeEl('button', 'lunara-archive-pill' + (i === 0 ? ' is-active' : ''), sec);
			btn.type = 'button';
			btn.setAttribute('aria-pressed', i === 0 ? 'true' : 'false');
			tracker.on(btn, 'click', function () {
				activeSection = sec;
				secBtns.forEach(function (b) {
					var on = b === btn;
					b.classList.toggle('is-active', on);
					b.setAttribute('aria-pressed', on ? 'true' : 'false');
				});
				apply();
			});
			secBtns.push(btn);
			pills.appendChild(btn);
		});

		tracker.on(search, 'input', apply);
		tracker.on(search, 'keydown', function (e) {
			if (e.key === 'Escape') {
				search.value = '';
				apply();
			}
		});

		right.appendChild(search);
		right.appendChild(countEl);
		bar.appendChild(pills);
		bar.appendChild(right);
		grid.parentNode.insertBefore(bar, grid);

		tracker.cleanup(function () {
			cards.forEach(function (c) { c.hidden = false; });
			if (bar.parentNode) bar.parentNode.removeChild(bar);
		});
	}

	function mountCinemaReadingMode(root, tracker) {
		var scopeRoot = root || document;
		var article = scopeRoot.querySelector('article.lunara-review-single, article.lunara-journal-single')
			|| document.querySelector('article.lunara-review-single, article.lunara-journal-single');
		if (!article) return;
		var meta = article.querySelector('.lunara-review-single-meta');
		if (!meta || meta.querySelector('.lunara-cinema-mode-btn')) return;

		var btn = makeEl('button', 'lunara-cinema-mode-btn', 'Dim Lights');
		btn.type = 'button';
		btn.setAttribute('aria-pressed', 'false');

		function setMode(on) {
			document.body.classList.toggle('lunara-cinema-reading-mode', !!on);
			btn.classList.toggle('is-active', !!on);
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			btn.textContent = on ? 'Lights Up' : 'Dim Lights';
		}

		tracker.on(btn, 'click', function () {
			setMode(!document.body.classList.contains('lunara-cinema-reading-mode'));
		});
		tracker.on(document, 'keydown', function (e) {
			if (e.key === 'Escape' && document.body.classList.contains('lunara-cinema-reading-mode')) {
				setMode(false);
			}
		});

		meta.appendChild(btn);
		tracker.cleanup(function () {
			document.body.classList.remove('lunara-cinema-reading-mode');
			if (btn.parentNode) btn.parentNode.removeChild(btn);
		});
	}

	function mountApertureHoverGlow(root, tracker) {
		if (reducedMotion()) return;
		if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
		var scopeRoot = root || document;
		var cards = scopeRoot.querySelectorAll('.lunara-review-grid-card, .lunara-journal-archive-card, .lunara-home-running-order-card, .lunara-pair-card');
		if (!cards.length) return;

		Array.prototype.forEach.call(cards, function (card) {
			tracker.on(card, 'pointermove', function (e) {
				var rect = card.getBoundingClientRect();
				card.style.setProperty('--lunara-glow-x', (e.clientX - rect.left) + 'px');
				card.style.setProperty('--lunara-glow-y', (e.clientY - rect.top) + 'px');
				card.classList.add('is-glow-active');
			}, { passive: true });
			tracker.on(card, 'pointerleave', function () {
				card.classList.remove('is-glow-active');
			}, { passive: true });
			tracker.cleanup(function () {
				card.classList.remove('is-glow-active');
				card.style.removeProperty('--lunara-glow-x');
				card.style.removeProperty('--lunara-glow-y');
			});
		});
	}

	function mountEditorialDynamics(root) {
		if (activeDisposer) {
			activeDisposer();
			activeDisposer = null;
		}
		var tracker = createLocalScope();
		mountReadingProgress(tracker);
		mountSpotlightGroup(root, '.lunara-pair-cards-grid', '.lunara-pair-card', tracker);
		mountSpotlightGroup(root, '.lunara-home-stills-three', '.lunara-home-stills-item', tracker);
		mountCoverSwitcher(root, tracker);
		mountOscarsLedgerShowcase(root, tracker);
		mountCounters(root, tracker);
		mountReviewsCommandBar(root, tracker);
		mountJournalFilterBar(root, tracker);
		mountCinemaReadingMode(root, tracker);
		mountApertureHoverGlow(root, tracker);

		var dispose = function () {
			tracker.dispose();
			removeOrphanProgressBars();
			if (activeDisposer === dispose) {
				activeDisposer = null;
			}
		};
		activeDisposer = dispose;
		return dispose;
	}

	if (window.LunaraApp && typeof window.LunaraApp.register === 'function') {
		window.LunaraApp.register('editorial-dynamics', function (pageRoot) {
			return mountEditorialDynamics(pageRoot);
		});
	} else {
		var boot = function () { mountEditorialDynamics(document); };
		if (document.readyState !== 'loading') {
			boot();
		} else {
			document.addEventListener('DOMContentLoaded', boot, { once: true });
		}
		window.addEventListener('lunara:page:mount', function (e) {
			var root = e && e.detail && e.detail.root ? e.detail.root : document;
			mountEditorialDynamics(root);
		});
		window.addEventListener('lunara:page:teardown', function () {
			if (activeDisposer) activeDisposer();
		});
	}
})();
