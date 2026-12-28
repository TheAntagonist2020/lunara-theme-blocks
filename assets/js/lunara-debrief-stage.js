(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const SCORES = 'lunara-scores'; // What this reader gave each film. Draw your line keeps its scores here too.
    const REST = 0.4;               // How long the last film stays, in steps.
    const QUIET = 140;              // A reader who does not scroll for this long has stopped.
    const EDGE = 0.3;               // Where the soft edge of a companion comes to rest, from the left of the picture.
    const TRACE = 0.11;             // How far an earlier companion makes room for the next one, on a wide screen.
    const PACE = 3.8;               // How fast the stage follows the reader. A dissolve takes most of a second, also after a quick scroll.
    const LATE = 700;               // How long a picture takes to dissolve in after its words, in milliseconds.
    const LEAST = 450;              // A lower screen has no room for a picture and its words.
    const LOW = 620;                // Under this height the strip and the stars take less room.
    // The title gets smaller until the words leave room for the picture. In the end the text does too.
    const FITS = [[1], [0.88], [0.76], [0.66], [0.58], [0.76, true], [0.62, true], [0.5, true]];
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function part(at, from, to) {
        const t = clamp((at - from) / (to - from), 0, 1);
        return t * t * (3 - 2 * t);
    }

    /** From film to film. A film stays for most of a step, and the change takes the rest. */
    function rests(way) {
        const film = Math.floor(way);
        return film + part(way - film, 0.25, 0.75);
    }

    /** What this browser keeps. A private window keeps nothing. */
    function recall() {
        try {
            const kept = JSON.parse(window.localStorage.getItem(SCORES));
            return kept && typeof kept === 'object' && !Array.isArray(kept) ? kept : {};
        } catch (error) { return {}; }
    }
    function keep(film, score) {
        const kept = recall();
        if (score) kept[film] = score; else delete kept[film];
        try { window.localStorage.setItem(SCORES, JSON.stringify(kept)); } catch (error) { /* See recall. */ }
    }

    /** The second row of stars: the reader slides a score, and reads how far it is from the score of Lunara Film. */
    function score(row, context) {
        const slide = row.querySelector('.lunara-debrief-stage-slide'), stars = slide.firstElementChild, field = slide.querySelector('input');
        const say = row.querySelector('.lunara-debrief-stage-say'), first = say.textContent, theirs = Number(row.dataset.score);
        let mine = Number(recall()[row.dataset.film]) || 0, held = null;

        function show(value) { stars.style.setProperty('--score', value); }
        function tell() {
            const gap = Math.abs(mine - theirs), words = gap === 0.5 ? 'Half a star' : gap === 1 ? '1 star' : String(gap).replace('.5', '½') + ' stars';
            show(mine);
            field.value = mine;
            say.textContent = !mine ? first : !theirs ? 'You: ' + mine + ' of 5.' : gap ? words + (mine > theirs ? ' higher' : ' lower') + ' than Lunara Film.' : 'The same as Lunara Film.';
        }
        function give(value) {
            if (value === mine) return;
            mine = value;
            keep(row.dataset.film, mine);
            tell();
        }
        function under(event) {
            const box = slide.getBoundingClientRect();
            return clamp(Math.ceil((event.clientX - box.left) / box.width * 10) / 2, 0, 5);
        }

        context.on(slide, 'pointerdown', function (event) {
            if (event.button) return;
            held = { x: event.clientX, slides: event.pointerType === 'mouse' };
            slide.setPointerCapture(event.pointerId);
        });
        context.on(slide, 'pointermove', function (event) {
            if (held && !held.slides) held.slides = Math.abs(event.clientX - held.x) > 5; // Until then it can be a finger that scrolls.
            if (held && held.slides) give(under(event));
            else if (!held && event.pointerType === 'mouse') show(under(event));
        });
        ['pointerup', 'pointercancel'].forEach(function (type) { context.on(slide, type, function () { held = null; }); });
        context.on(slide, 'pointerleave', function () { if (!held) show(mine); });
        context.on(slide, 'click', function (event) { give(under(event)); show(mine); });
        context.on(field, 'input', function () { give(Number(field.value)); });
        row.hidden = false;
        tell();
    }

    /** Nothing can stay on the screen inside a box that scrolls. */
    function stays(root) {
        for (let box = root.parentElement; box && box !== document.documentElement; box = box.parentElement) {
            if (/auto|scroll|hidden/.test(window.getComputedStyle(box).overflowY)) return false;
        }
        return true;
    }

    function mount(root, context) {
        const find = function (name) { return root.querySelector('.lunara-debrief-stage-' + name); };
        const screen = find('screen'), frame = find('parts'), thread = find('thread');
        const films = Array.from(root.querySelectorAll('.lunara-debrief-stage-part'), function (element) {
            return { element: element, picture: element.querySelector('.lunara-debrief-stage-picture'), image: element.querySelector('.lunara-debrief-stage-picture img:last-of-type'), words: element.querySelector('.lunara-debrief-stage-words'), title: element.querySelector('.lunara-debrief-stage-film'), came: false, here: 0 };
        });
        const buttons = Array.from(root.querySelectorAll('.lunara-debrief-stage-strip button')), last = films.length - 1;
        // Words must not stand on the picture of another film. So a stage with a film without a picture stays plain.
        if (calm.matches || last < 1 || films.some(function (film) { return !film.image; })) return;

        const scrolls = root.dataset.lunaraDebriefStage === 'scroll' && stays(root);
        let live = false, top = 0, step = 1, widths = [], covers = [], beads = []; // What the layout gives.
        let way = 0, aim = 0, at = -1, open = 0, now = -1;                        // Where the reader is, where the stage goes, where it is, and how far it has come in.
        let running = null, waits = null, before = 0, quiet = null, speed = 0, wide = true;

        /**
         * The pictures load before the reader comes to the stage. The words of a film do not wait for its picture: until
         * it is there, they stand on the picture before it, and then it dissolves in.
         */
        function load(film) {
            const come = function () {
                if (!film.image.naturalWidth) return;
                film.came = true;
                run();
            };
            film.picture.querySelectorAll('img').forEach(function (image) { image.loading = 'eager'; }); // A poster has its light behind it.
            film.image.decoding = 'sync';
            context.on(film.image, 'load', come);
            film.image.decode().then(come, come);
        }

        /** One screen, or the plain parts one below the other. */
        function turn(on) {
            live = on;
            root.classList.toggle('is-live', on);
            root.classList.toggle('is-pinned', on && scrolls);
            if (on) return;
            films.forEach(function (film) {
                film.picture.style.visibility = '';
                film.picture.style.removeProperty('--edge');
                film.element.style.removeProperty('--stage-fit');
                film.element.classList.remove('is-tight');
            });
            now = -1;
        }

        /** Whether the words of each film leave enough of the picture. A title of more than two lines gets smaller first. */
        function fits(wide, room) {
            return films.every(function (film) {
                return FITS.some(function (fit) {
                    film.element.style.setProperty('--stage-fit', fit[0]);
                    film.element.classList.toggle('is-tight', !!fit[1]);
                    const lines = Math.round(film.title.offsetHeight / parseFloat(window.getComputedStyle(film.title).lineHeight));
                    return (lines < 3 || fit[0] < 0.7) && film.words.offsetHeight <= room - (wide ? 24 : fit[1] ? 120 : Math.max(170, room * 0.34));
                });
            });
        }

        function measure() {
            const header = document.querySelector('.lunara-header');
            top = header && window.getComputedStyle(header).position === 'fixed' ? Math.round(header.getBoundingClientRect().bottom) : 0;
            root.style.setProperty('--stage-top', top + 'px');
            turn(true);
            root.classList.toggle('is-low', screen.offsetHeight < LOW);
            const room = frame.offsetHeight;
            wide = root.clientWidth >= 760;
            if (screen.offsetHeight < LEAST || !fits(wide, room)) {
                turn(false);
                return;
            }
            covers = films.map(function (film) { return film.words.offsetHeight - 6; });
            films.forEach(function (film, k) { film.element.style.setProperty('--room', (room - covers[k]) + 'px'); });
            root.style.setProperty('--stage-low', Math.min.apply(null, covers) + 'px');
            step = screen.offsetHeight * (wide ? 0.6 : 0.5);
            root.style.setProperty('--stage-travel', Math.round(step * (last + REST)) + 'px');
            widths = films.map(function (film) { return film.picture.offsetWidth; });
            const rail = thread.getBoundingClientRect();
            beads = buttons.map(function (button) {
                const poster = button.firstElementChild.getBoundingClientRect();
                return (poster.left + poster.width / 2 - rail.left) / rail.width;
            }).concat(1);
            follow();
        }

        function follow() {
            if (!live) return;
            const box = root.getBoundingClientRect();
            open = clamp((window.innerHeight * 0.94 - box.top) / (window.innerHeight * 0.74), 0, 1);
            if (scrolls) {
                way = clamp((top - box.top) / step, 0, last + REST);
                aim = rests(Math.min(way, last));
                // A reader who stops between two films gets the nearer one, not half of both.
                window.clearTimeout(quiet);
                quiet = context.timeout(function () { aim = Math.min(last, Math.round(way)); run(); }, QUIET);
            }
            if (at < 0) at = aim; // The page can open in the middle of the stage.
            run();
        }

        /** How far the stage has turned to a film. */
        function turned(film, k) { return k ? part(at, k - 0.85, k - 0.15) : 1; }

        function draw() {
            const turns = films.map(turned), come = films.map(function (film, k) { return turns[k] * part(film.here, 0, 1); });
            let dim = 0, cover = covers[0];
            films.forEach(function (film, k) {
                const say = (k ? part(at, k - 0.55, k - 0.1) : part(open, 0.55, 1)) * (k === last ? 1 : 1 - part(at, k + 0.04, k + 0.42));
                const covered = k && k < last && !wide && come[k + 1] === 1; // A phone has no room for a third film.
                if (k) {
                    // The soft edge of the film comes from the right. When the next film comes, it moves on a little.
                    let edge = 1 - (1 - EDGE) * come[k];
                    film.picture.style.setProperty('--back', (-edge * widths[k]).toFixed(1) + 'px');
                    for (let next = k + 1; wide && next <= last; next += 1) edge -= TRACE * part(come[next], 0.5, 1);
                    film.picture.style.setProperty('--edge', (edge * widths[k]).toFixed(1) + 'px');
                    dim = Math.max(dim, come[k]);
                    cover += (covers[k] - covers[k - 1]) * turns[k];
                }
                film.element.style.setProperty('--say', say.toFixed(3));
                film.element.style.setProperty('--far', clamp((scrolls ? way : at) - k, -1, 1).toFixed(4));
                film.element.style.setProperty('--gone', (k < last ? come[k + 1] : 0).toFixed(3));
                film.picture.style.visibility = k && (!come[k] || covered) ? 'hidden' : '';
            });
            root.style.setProperty('--open', (part(open, 0, 0.8) * come[0]).toFixed(3));
            root.style.setProperty('--dim', dim.toFixed(3));
            root.style.setProperty('--stage-cover', cover.toFixed(1) + 'px');
            root.style.setProperty('--stage-shade', Math.max(150, 250 * cover / frame.offsetHeight).toFixed(0) + '%'); // Long words need a higher ground.

            const film = Math.min(last, Math.floor(at)), more = film < last ? at - film : scrolls ? clamp((way - last) / REST, 0, 1) : 1;
            thread.style.setProperty('--way', (beads[film] + (beads[film + 1] - beads[film]) * more).toFixed(4));
            if (Math.round(at) === now) return;
            now = Math.round(at);
            films.forEach(function (film, k) { film.element.classList.toggle('is-on', k === now); });
            buttons.forEach(function (button, k) {
                button.parentElement.classList.toggle('is-on', k === now);
                button.setAttribute('aria-pressed', String(k === now));
            });
        }

        function tick(time) {
            const passed = clamp(time - before, 1, 60);
            running = null;
            before = time;
            if (!live) return;
            // A soft start and a soft end, and no turn back: the stage follows the reader like a camera on wheels.
            const seconds = passed / 1000, left = at - aim, push = (speed + PACE * left) * seconds, fall = Math.exp(-PACE * seconds);
            at = aim + (left + push) * fall;
            speed = (speed - PACE * push) * fall;
            if (Math.abs(aim - at) < 0.002 && Math.abs(speed) < 0.02) { at = aim; speed = 0; }
            let late = false;
            films.forEach(function (film, k) {
                if (!film.came || film.here === 1) return;
                film.here = (k ? turned(film, k) : open) ? Math.min(1, film.here + passed / LATE) : 1;
                late = late || film.here < 1;
            });
            draw();
            if (at !== aim || late) run();
        }
        function run() { if (running === null) running = context.frame(tick); }

        /** Go to a film: the page scrolls to the place where it stands, or the stage turns by itself. */
        function go(k) {
            if (!live) return;
            if (scrolls) {
                window.scrollTo({ top: window.scrollY + root.getBoundingClientRect().top - top + step * k, behavior: 'smooth' });
                return;
            }
            aim = k;
            run();
        }

        buttons.forEach(function (button, k) { context.on(button, 'click', function () { go(k); }); });
        // The words of all films are there for a keyboard and for a voice. A link that gets the focus brings its film.
        context.on(root, 'focusin', function (event) {
            const k = films.findIndex(function (film) { return film.element.contains(event.target); });
            if (k >= 0 && (k !== now || open < 1) && event.target.matches(':focus-visible')) go(k);
        });

        // A finger that goes to the side turns to the next film.
        let finger = null;
        context.on(frame, 'touchstart', function (event) {
            const touch = event.touches[0];
            finger = event.touches.length === 1 && !event.target.closest('.lunara-debrief-stage-slide') ? { x: touch.clientX, y: touch.clientY } : null;
        }, { passive: true });
        context.on(frame, 'touchend', function (event) {
            const x = finger ? event.changedTouches[0].clientX - finger.x : 0, y = finger ? event.changedTouches[0].clientY - finger.y : 0;
            if (Math.abs(x) > 44 && Math.abs(x) > 1.6 * Math.abs(y)) go(clamp(now + (x < 0 ? 1 : -1), 0, last));
            finger = null;
        }, { passive: true });

        context.on(window, 'scroll', follow, { passive: true });
        // In the next frame: the stage gives these boxes their size, and a browser reports a change in the same frame as an error.
        const watch = context.observe(new ResizeObserver(function () {
            if (waits === null) waits = context.frame(function () { waits = null; measure(); });
        }));
        watch.observe(screen);
        films.forEach(function (film) { watch.observe(film.words); });
        const near = context.observe(new IntersectionObserver(function (seen) {
            if (!seen.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            films.forEach(load);
        }, { rootMargin: '150% 0px' }));
        near.observe(root);
        measure();
    }

    window.LunaraApp.register('debrief-stage', function (page, context) {
        page.querySelectorAll('[data-lunara-debrief-stage]').forEach(function (root) {
            root.querySelectorAll('.lunara-debrief-stage-own').forEach(function (row) { score(row, context); });
            mount(root, context);
        });
    });
}());
