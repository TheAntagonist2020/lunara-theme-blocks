/**
 * Lunara Film Editorial Cinema Dynamics (3.3.0).
 *
 * Swup-safe, GPU-only choreography honoring prefers-reduced-motion:
 *   1. Gold reading-progress hairline on single-review / single-journal
 *   2. Interactive 3-film Debrief spotlighting (hover + keyboard focus)
 *   3. Mechanical rolling tabular-numeral counters on Oscars Ledger stats
 *   4. Progressive IntersectionObserver scroll reveals for homepage spreads
 */
(function () {
	'use strict';

	var cleanupFns = [];

	function teardown() {
		while (cleanupFns.length) {
			var fn = cleanupFns.pop();
			try { fn(); } catch (e) {}
		}
		var bar = document.getElementById('lunara-reading-progress');
		if (bar && bar.parentNode) {
			bar.parentNode.removeChild(bar);
		}
	}

	function reducedMotion() {
		return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	}

	function mountReadingProgress() {
		if (reducedMotion()) return;
		var isArticle = document.body.classList.contains('single-review') || document.body.classList.contains('single-journal');
		if (!isArticle) return;

		var bar = document.createElement('div');
		bar.id = 'lunara-reading-progress';
		bar.className = 'lunara-reading-progress';
		bar.setAttribute('aria-hidden', 'true');
		document.body.appendChild(bar);

		var rafId = 0;
		function update() {
			rafId = 0;
			var total = document.documentElement.scrollHeight - window.innerHeight;
			var ratio = total > 0 ? Math.min(1, Math.max(0, window.scrollY / total)) : 0;
			bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
		}
		function onScroll() {
			if (!rafId) rafId = window.requestAnimationFrame(update);
		}
		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', onScroll, { passive: true });
		update();

		cleanupFns.push(function () {
			window.removeEventListener('scroll', onScroll);
			window.removeEventListener('resize', onScroll);
			if (rafId) window.cancelAnimationFrame(rafId);
		});
	}

	function mountDebriefSpotlight() {
		var grids = document.querySelectorAll('.lunara-pair-cards-grid');
		Array.prototype.forEach.call(grids, function (grid) {
			var cards = grid.querySelectorAll('.lunara-pair-card');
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

			Array.prototype.forEach.call(cards, function (card) {
				var onEnter = function () { activate(card); };
				card.addEventListener('mouseenter', onEnter);
				card.addEventListener('focusin', onEnter);
				cleanupFns.push(function () {
					card.removeEventListener('mouseenter', onEnter);
					card.removeEventListener('focusin', onEnter);
				});
			});
			grid.addEventListener('mouseleave', clear);
			grid.addEventListener('focusout', function (e) {
				if (!grid.contains(e.relatedTarget)) clear();
			});
			cleanupFns.push(function () {
				grid.removeEventListener('mouseleave', clear);
				clear();
			});
		});
	}

	function animateNumericCounter(el) {
		var target = parseInt(el.getAttribute('data-lunara-count-to'), 10);
		if (!target || isNaN(target) || reducedMotion()) return;
		var start = performance.now();
		var duration = 950;
		var frameId = 0;
		function tick(now) {
			var t = Math.min(1, (now - start) / duration);
			var eased = 1 - Math.pow(1 - t, 3);
			el.textContent = Math.round(target * eased).toLocaleString();
			if (t < 1) {
				frameId = window.requestAnimationFrame(tick);
			}
		}
		frameId = window.requestAnimationFrame(tick);
		cleanupFns.push(function () { if (frameId) window.cancelAnimationFrame(frameId); });
	}

	function mountScrollChoreography() {
		if (reducedMotion() || !('IntersectionObserver' in window)) return;
		document.documentElement.classList.add('lunara-editorial-motion');

		var targets = document.querySelectorAll('body.home .lunara-home-section:not(.lunara-home-masthead)');
		if (targets.length) {
			var revealIo = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						entry.target.classList.add('is-revealed');
						revealIo.unobserve(entry.target);
					}
				});
			}, { threshold: 0.08 });

			Array.prototype.forEach.call(targets, function (sec) {
				var rect = sec.getBoundingClientRect();
				if (rect.top < window.innerHeight * 0.92) {
					sec.classList.add('is-revealed');
				} else {
					sec.classList.add('lunara-cinema-reveal');
					revealIo.observe(sec);
				}
			});
			cleanupFns.push(function () { revealIo.disconnect(); });
		}

		var counters = document.querySelectorAll('[data-lunara-count-to]');
		if (counters.length) {
			var counterIo = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						animateNumericCounter(entry.target);
						counterIo.unobserve(entry.target);
					}
				});
			}, { threshold: 0.25 });
			Array.prototype.forEach.call(counters, function (el) { counterIo.observe(el); });
			cleanupFns.push(function () { counterIo.disconnect(); });
		}
	}

	function mount() {
		teardown();
		mountReadingProgress();
		mountDebriefSpotlight();
		mountScrollChoreography();
	}

	if (document.readyState !== 'loading') {
		mount();
	} else {
		document.addEventListener('DOMContentLoaded', mount);
	}
	window.addEventListener('lunara:page:mount', mount);
	window.addEventListener('lunara:page:teardown', teardown);
})();
