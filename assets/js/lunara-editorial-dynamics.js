/**
 * Lunara Film Editorial Cinema Dynamics (3.3.0).
 *
 * Swup-safe (registered via window.LunaraApp.register('editorial-dynamics', ...)),
 * GPU-only choreography strictly honoring prefers-reduced-motion:
 *   1. Gold reading-progress hairline on single-review / single-journal
 *   2. Interactive 3-film Debrief spotlighting (hover + keyboard focus + arrow keys)
 *   3. Interactive Homepage Cover Screening-Room story switcher
 *   4. Interactive Living Oscars Ledger search typeahead & Head-to-Head matchup switcher
 *   5. Mechanical rolling tabular-numeral counters & progressive scroll reveals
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

	function mountReadingProgress(tracker) {
		removeOrphanProgressBars();
		if (reducedMotion()) return;
		if (!document.body) return;

		var isArticle = document.body.classList.contains('single-review') || document.body.classList.contains('single-journal');
		if (!isArticle) return;

		var bar = document.createElement('div');
		bar.id = 'lunara-reading-progress';
		bar.className = 'lunara-reading-progress';
		bar.setAttribute('aria-hidden', 'true');
		document.body.appendChild(bar);

		var rafId = 0;
		var disposed = false;
		function update() {
			rafId = 0;
			if (disposed) return;
			var total = document.documentElement.scrollHeight - window.innerHeight;
			var ratio = total > 0 ? Math.min(1, Math.max(0, window.scrollY / total)) : 0;
			bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
		}
		function onScroll() {
			if (!disposed && !rafId) {
				rafId = tracker.frame(update);
			}
		}

		tracker.on(window, 'scroll', onScroll, { passive: true });
		tracker.on(window, 'resize', onScroll, { passive: true });
		update();

		tracker.cleanup(function () {
			disposed = true;
			if (rafId) tracker.cancelFrame(rafId);
			removeOrphanProgressBars();
		});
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
		var tabs = desk.querySelectorAll('[data-lunara-cover-story]');
		if (tabs.length < 2) return;

		var linkEl = masthead.querySelector('[data-lunara-cover-link], .lunara-home-front-desk-lead-link');
		var labelEl = masthead.querySelector('[data-lunara-cover-label], .lunara-home-front-desk-label');
		var titleEl = masthead.querySelector('[data-lunara-cover-title], .lunara-home-front-desk-title');
		var copyEl = masthead.querySelector('[data-lunara-cover-copy], .lunara-home-front-desk-copy');
		var ctaEl = masthead.querySelector('[data-lunara-cover-cta], .lunara-home-front-desk-cta');
		var imgEl = masthead.querySelector('.lunara-home-front-desk-lead-media');
		var frontPage = document.querySelector('.lunara-front-page');

		function selectStory(tab, story) {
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
					}, 90);
				} else {
					imgEl.removeAttribute('srcset');
					imgEl.setAttribute('src', story.image);
				}
			}
		}

		Array.prototype.forEach.call(tabs, function (tab, idx) {
			tracker.on(tab, 'click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
				var raw = tab.getAttribute('data-lunara-cover-story');
				if (!raw) return;
				try {
					var story = JSON.parse(raw);
					if (story && story.film) {
						e.preventDefault();
						selectStory(tab, story);
					}
				} catch (err) {}
			});
			tracker.on(tab, 'keydown', function (e) {
				if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
				var next = tabs[e.key === 'ArrowRight' ? (idx + 1) % tabs.length : (idx - 1 + tabs.length) % tabs.length];
				if (next) {
					e.preventDefault();
					next.focus();
					next.click();
				}
			});
		});
	}

	function mountOscarsLedgerShowcase(root, tracker) {
		var scopeRoot = root || document;
		var showcase = scopeRoot.querySelector('[data-lunara-ledger-showcase]') || document.querySelector('[data-lunara-ledger-showcase]');
		if (!showcase) return;

		// 1. Inline live search typeahead
		var searchForm = showcase.querySelector('[data-lunara-ledger-search]');
		var searchInput = searchForm ? searchForm.querySelector('input[name="q"]') : null;
		var suggestBox = searchForm ? searchForm.querySelector('[data-lunara-ledger-suggest]') : null;
		var searchEndpoint = searchForm ? searchForm.getAttribute('data-search-endpoint') : '';

		if (searchForm && searchInput && suggestBox && searchEndpoint && typeof window.fetch === 'function') {
			var debounceTimer = 0;
			var currentAbort = null;

			function closeSuggest() {
				suggestBox.hidden = true;
				while (suggestBox.firstChild) suggestBox.removeChild(suggestBox.firstChild);
			}

			function renderSuggestions(payload) {
				while (suggestBox.firstChild) suggestBox.removeChild(suggestBox.firstChild);
				var items = [];
				if (payload && typeof payload === 'object') {
					['films', 'people', 'ceremonies', 'categories', 'items', 'results'].forEach(function (group) {
						if (Array.isArray(payload[group])) {
							payload[group].forEach(function (entry) {
								if (entry && entry.url && (entry.title || entry.name || entry.label)) {
									items.push(entry);
								}
							});
						}
					});
				}
				if (!items.length) {
					closeSuggest();
					return;
				}
				items.slice(0, 6).forEach(function (item) {
					var a = document.createElement('a');
					a.className = 'lunara-home-ledger-suggest-item';
					a.setAttribute('href', item.url);
					var titleSpan = document.createElement('span');
					titleSpan.textContent = item.title || item.name || item.label;
					a.appendChild(titleSpan);
					if (item.subtitle || item.meta || item.type) {
						var metaSpan = document.createElement('span');
						metaSpan.className = 'lunara-home-ledger-preset-count';
						metaSpan.textContent = item.subtitle || item.meta || item.type;
						a.appendChild(metaSpan);
					}
					suggestBox.appendChild(a);
				});
				suggestBox.hidden = false;
			}

			tracker.on(searchInput, 'input', function () {
				var q = (searchInput.value || '').trim();
				if (debounceTimer) window.clearTimeout(debounceTimer);
				if (currentAbort) {
					try { currentAbort.abort(); } catch (e) {}
					currentAbort = null;
				}
				if (q.length < 2) {
					closeSuggest();
					return;
				}
				debounceTimer = tracker.timeout(function () {
					var ctrl = tracker.abortable();
					currentAbort = ctrl;
					var sep = searchEndpoint.indexOf('?') === -1 ? '?' : '&';
					window.fetch(searchEndpoint + sep + 'q=' + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : undefined)
						.then(function (res) {
							if (!res.ok) throw new Error('HTTP ' + res.status);
							return res.json();
						})
						.then(renderSuggestions)
						.catch(function () { closeSuggest(); });
				}, 180);
			});

			tracker.on(searchInput, 'keydown', function (e) {
				if (e.key === 'Escape') closeSuggest();
			});
			tracker.on(document, 'click', function (e) {
				if (!searchForm.contains(e.target)) closeSuggest();
			});
			tracker.cleanup(closeSuggest);
		}

		// 2. Interactive Head-to-Head Oscar Matchup switcher
		var compareEndpoint = showcase.getAttribute('data-compare-endpoint') || '';
		var matchupBox = showcase.querySelector('[data-lunara-ledger-matchup]');
		var matchupTabs = matchupBox ? matchupBox.querySelectorAll('[data-lunara-matchup-entities]') : [];
		if (matchupBox && matchupTabs.length > 1 && compareEndpoint && typeof window.fetch === 'function') {
			var compareAbort = null;
			var leftBox = matchupBox.querySelector('[data-contender="left"]');
			var rightBox = matchupBox.querySelector('[data-contender="right"]');
			var exploreLink = matchupBox.querySelector('[data-lunara-matchup-link]');

			function applyMatchupData(data) {
				if (!data || !data.left || !data.right) return;
				var lWins = parseInt(data.left.wins, 10) || 0;
				var rWins = parseInt(data.right.wins, 10) || 0;
				var lNoms = parseInt(data.left.nominations, 10) || 0;
				var rNoms = parseInt(data.right.nominations, 10) || 0;
				var maxNoms = Math.max(1, lNoms, rNoms);

				if (leftBox) {
					var lName = leftBox.querySelector('[data-contender-name]');
					var lStats = leftBox.querySelector('[data-contender-stats]');
					var lBar = leftBox.querySelector('[data-contender-bar]');
					if (lName) lName.textContent = data.left.name || '';
					if (lStats) lStats.textContent = lWins.toLocaleString() + ' wins · ' + lNoms.toLocaleString() + ' nominations';
					if (lBar) lBar.style.transform = 'scaleX(' + Math.min(1, lNoms / maxNoms).toFixed(3) + ')';
				}
				if (rightBox) {
					var rName = rightBox.querySelector('[data-contender-name]');
					var rStats = rightBox.querySelector('[data-contender-stats]');
					var rBar = rightBox.querySelector('[data-contender-bar]');
					if (rName) rName.textContent = data.right.name || '';
					if (rStats) rStats.textContent = rWins.toLocaleString() + ' wins · ' + rNoms.toLocaleString() + ' nominations';
					if (rBar) rBar.style.transform = 'scaleX(' + Math.min(1, rNoms / maxNoms).toFixed(3) + ')';
				}
				if (exploreLink && data.explore_url) {
					exploreLink.setAttribute('href', data.explore_url);
				}
			}

			Array.prototype.forEach.call(matchupTabs, function (tab) {
				tracker.on(tab, 'click', function (e) {
					if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
					var entities = tab.getAttribute('data-lunara-matchup-entities');
					if (!entities) return;
					e.preventDefault();

					Array.prototype.forEach.call(matchupTabs, function (t) {
						var active = t === tab;
						t.classList.toggle('is-active', active);
						if (active) t.setAttribute('aria-current', 'true');
						else t.removeAttribute('aria-current');
					});

					if (compareAbort) {
						try { compareAbort.abort(); } catch (err) {}
					}
					var ctrl = tracker.abortable();
					compareAbort = ctrl;
					var sep = compareEndpoint.indexOf('?') === -1 ? '?' : '&';
					window.fetch(compareEndpoint + sep + 'entities=' + encodeURIComponent(entities), ctrl ? { signal: ctrl.signal } : undefined)
						.then(function (res) {
							if (!res.ok) throw new Error('HTTP ' + res.status);
							return res.json();
						})
						.then(applyMatchupData)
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

	function mountScrollChoreography(root, tracker) {
		var scopeRoot = root || document;
		if (reducedMotion()) {
			document.documentElement.classList.remove('lunara-editorial-motion');
			return;
		}
		if (!('IntersectionObserver' in window)) return;

		document.documentElement.classList.add('lunara-editorial-motion');
		tracker.cleanup(function () {
			var hidden = document.querySelectorAll('.lunara-cinema-reveal:not(.is-revealed)');
			Array.prototype.forEach.call(hidden, function (el) {
				el.classList.remove('lunara-cinema-reveal');
			});
		});

		var targets = document.body && document.body.classList.contains('home')
			? document.querySelectorAll('body.home .lunara-home-section:not(.lunara-home-masthead)')
			: [];
		if (targets.length) {
			var revealIo = tracker.observe(new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-revealed');
						revealIo.unobserve(entry.target);
					}
				});
			}, { threshold: 0.08 }));

			Array.prototype.forEach.call(targets, function (sec) {
				var rect = sec.getBoundingClientRect();
				if (rect.top < window.innerHeight * 0.94) {
					sec.classList.add('is-revealed');
				} else {
					sec.classList.add('lunara-cinema-reveal');
					revealIo.observe(sec);
				}
			});
		}

		var counters = scopeRoot.querySelectorAll('[data-lunara-count-to]');
		if (!counters.length && scopeRoot !== document) {
			counters = document.querySelectorAll('[data-lunara-count-to]');
		}
		if (counters.length) {
			var counterIo = tracker.observe(new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						animateNumericCounter(entry.target, tracker);
						counterIo.unobserve(entry.target);
					}
				});
			}, { threshold: 0.2 }));

			Array.prototype.forEach.call(counters, function (el) {
				counterIo.observe(el);
			});
		}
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
		mountScrollChoreography(root, tracker);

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
