/* Independently mounted Journal and Reviews carousels; the cinematic hero keeps its own runtime. */
(function () {
	'use strict';
	function start(pageRoot) {
		pageRoot = pageRoot && pageRoot.querySelectorAll ? pageRoot : document;
		var cleanups = [];
		function listen(target, type, handler, options) {
			target.addEventListener(type, handler, options);
			cleanups.push(function () { target.removeEventListener(type, handler, options); });
		}
		function dispose() { cleanups.reverse().forEach(function (cleanup) { cleanup(); }); }
		var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
		// A picture that does not load leaves its place to the words, like an absent one.
		pageRoot.querySelectorAll('.lunara-home-curated-journal img, .lunara-home-curated-reviews img, .lunara-home-curated-hero img').forEach(function (img) {
			function leave() {
				// A source-less distant hero has not failed; Splide owns when
				// its request starts and removes these attributes on activation.
				if (img.hasAttribute('data-splide-lazy') || img.hasAttribute('data-splide-lazy-srcset')) { return; }
				(img.closest('.lunara-cinematic-hero-bg, .lunara-home-news-media') || img).remove();
			}
			listen(img, 'error', leave, { once: true });
			if (img.complete && img.naturalWidth === 0) { leave(); }
		});
		if (!window.Splide) { return dispose; }
		pageRoot.querySelectorAll('[data-lunara-journal-carousel], [data-lunara-reviews-carousel]').forEach(function (root) {
			if (root.classList.contains('is-initialized')) { return; }
			var count = root.querySelectorAll('.splide__slide').length;
			if (count < 2) { root.classList.add('is-journal-static'); cleanups.push(function () { root.classList.remove('is-journal-static'); }); return; }
			var enabled = root.getAttribute('data-lunara-autoplay-enabled') === '1';
			var userPaused = !enabled;
			var toggle = root.querySelector('.splide__toggle');
			var interval = parseInt(root.getAttribute('data-lunara-carousel-interval'), 10) || 7000;
			var sharedPace = document.querySelector('meta[name="lunara-slider-interval"]');
			if (sharedPace && interval > 0) { interval = Math.max(8000, Math.min(30000, Number(sharedPace.content) || 12000)); }
			var carousel = new window.Splide(root, {
				type: 'slide', rewind: true, perPage: 3, perMove: 1, gap: '24px',
				breakpoints: { 980: { perPage: 2, gap: '18px' }, 640: { perPage: 1, gap: '14px' } },
				arrows: true, pagination: false, drag: true, keyboard: 'focused',
				autoplay: enabled && !motion.matches ? true : 'pause', interval: interval,
				pauseOnHover: true, pauseOnFocus: true, speed: 500,
				reducedMotion: { speed: 0, rewindSpeed: 0, autoplay: 'pause' }
			});
			cleanups.push(function () { try { carousel.destroy(true); } catch (ignored) {} root.classList.remove('is-journal-static', 'has-carousel-error'); });
			function playback() {
				var fits = count <= carousel.options.perPage;
				root.classList.toggle('is-journal-static', fits);
				if (toggle) { toggle.hidden = fits || motion.matches; }
				if ((fits || motion.matches) && carousel.Components.Autoplay) { carousel.Components.Autoplay.pause(); }
				else if (!userPaused && carousel.Components.Autoplay && !root.matches(':hover') && !root.contains(document.activeElement)) { carousel.Components.Autoplay.play(); }
			}
			if (toggle) { listen(toggle, 'click', function () { userPaused = !carousel.Components.Autoplay.isPaused(); }); }
			carousel.on('mounted resized updated', playback);
			try { carousel.mount(); } catch (error) {
				// Restore the ordinary readable card grid if the slider cannot initialize.
				try { carousel.destroy(true); } catch (ignored) { /* The CSS fallback does not depend on teardown. */ }
				root.classList.add('has-carousel-error');
			}
			if (motion.addEventListener) { listen(motion, 'change', playback); }
		});
		return dispose;
	}
	if (window.LunaraApp && window.LunaraApp.register) { window.LunaraApp.register('home-carousels', start); }
	else if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { start(); }, { once: true }); } else { start(); }
})();
