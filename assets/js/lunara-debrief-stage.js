(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const SCORES = 'lunara-scores'; // What this reader gave each film. Draw your line keeps its scores here too.
    const REST = 0.4;               // How long the last film stays, in steps.
    const QUIET = 140;              // A reader who does not scroll for this long has stopped.
    const BLADE = 0.809;            // From the middle of five blades to the middle of a side, for a reach of 1.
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
        return film + part(way - film, 0.3, 0.7);
    }

    /** The aperture in the sign of Lunara Film: five blades around a point. */
    function blades(x, y, reach, turn) {
        return [0, 1, 2, 3, 4].map(function (blade) {
            const angle = (blade * 72 - 90 - turn) * Math.PI / 180;
            return [(x + Math.cos(angle) * reach).toFixed(1), (y + Math.sin(angle) * reach).toFixed(1)];
        });
    }
    function hole(points) { return 'polygon(' + points.map(function (point) { return point[0] + 'px ' + point[1] + 'px'; }).join(',') + ')'; }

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
            return { element: element, picture: element.querySelector('.lunara-debrief-stage-picture'), words: element.querySelector('.lunara-debrief-stage-words'), role: element.dataset.role };
        });
        const buttons = Array.from(root.querySelectorAll('.lunara-debrief-stage-strip button')), last = films.length - 1;
        if (calm.matches || last < 1) return;

        const scrolls = root.dataset.lunaraDebriefStage === 'scroll' && stays(root);
        const career = films.findIndex(function (film) { return film.role === 'career'; });
        const edge = document.createElementNS('http://www.w3.org/2000/svg', 'svg'), line = edge.appendChild(document.createElementNS('http://www.w3.org/2000/svg', 'polygon'));
        let live = false, top = 0, step = 1, sizes = [], covers = [], beads = []; // What the layout gives.
        let way = 0, aim = 0, at = -1, open = 0, now = -1;                        // Where the reader is, where the stage goes, where it is, and how far it has come in.
        let running = null, before = 0, quiet = null, glide = null;

        edge.classList.add('lunara-debrief-stage-blades');
        edge.setAttribute('aria-hidden', 'true');

        /** One screen, or the plain parts one below the other. */
        function turn(on) {
            live = on;
            root.classList.toggle('is-live', on);
            root.classList.toggle('is-pinned', on && scrolls);
            if (on && career > 0 && !edge.isConnected) films[career].picture.after(edge);
            if (on) return;
            edge.remove();
            films.forEach(function (film) {
                film.picture.style.clipPath = film.picture.style.visibility = film.words.style.visibility = '';
                film.element.style.removeProperty('--stage-fit');
                film.element.classList.remove('is-tight');
            });
            now = -1;
        }

        /** Whether the words of each film leave enough of the picture. */
        function fits(wide, room) {
            return films.every(function (film) {
                return FITS.some(function (fit) {
                    film.element.style.setProperty('--stage-fit', fit[0]);
                    film.element.classList.toggle('is-tight', !!fit[1]);
                    return film.words.offsetHeight <= room - (wide ? 24 : fit[1] ? 120 : Math.max(170, room * 0.3));
                });
            });
        }

        function measure() {
            const header = document.querySelector('.lunara-header');
            top = header && window.getComputedStyle(header).position === 'fixed' ? Math.round(header.getBoundingClientRect().bottom) : 0;
            root.style.setProperty('--stage-top', top + 'px');
            turn(true);
            root.classList.toggle('is-low', screen.offsetHeight < LOW);
            const wide = root.clientWidth >= 760, room = frame.offsetHeight;
            if (screen.offsetHeight < LEAST || !fits(wide, room)) {
                turn(false);
                return;
            }
            covers = films.map(function (film) { return film.words.offsetHeight - 6; });
            root.style.setProperty('--stage-low', Math.min.apply(null, covers) + 'px');
            step = screen.offsetHeight * (wide ? 0.6 : 0.5);
            root.style.setProperty('--stage-travel', Math.round(step * (last + REST)) + 'px');
            sizes = films.map(function (film, k) { return [film.picture.offsetWidth, wide ? film.picture.offsetHeight : room - covers[k]]; });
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

        function draw() {
            let dim = 0, cover = covers[0];
            films.forEach(function (film, k) {
                const come = k ? part(at, k - 0.85, k - 0.15) : 1, away = k && k < last ? part(at, k + 0.3, k + 0.8) : 0;
                const say = (k ? part(at, k - 0.62, k - 0.1) : part(open, 0.55, 1)) * (k === last ? 1 : 1 - part(at, k + 0.04, k + 0.42));
                const style = film.element.style;
                if (k) dim = Math.max(dim, come);
                if (k) cover += (covers[k] - covers[k - 1]) * come;
                style.setProperty('--in', come.toFixed(4));
                style.setProperty('--out', away.toFixed(3));
                style.setProperty('--say', say.toFixed(3));
                style.setProperty('--far', clamp((scrolls ? way : at) - k, -1, 1).toFixed(4));
                film.picture.style.visibility = k && (!come || away === 1) ? 'hidden' : '';
                film.words.style.visibility = say ? 'visible' : '';
                if (k === career) {
                    const x = sizes[k][0] * 0.62, y = sizes[k][1] / 2, points = blades(x, y, Math.hypot(sizes[k][0] - x, y) / BLADE * come, (1 - come) * 110 + 6);
                    film.picture.style.clipPath = hole(points);
                    line.setAttribute('points', points.join(' '));
                    edge.style.visibility = come ? '' : 'hidden';
                }
            });
            const w = sizes[0][0], h = films[0].picture.offsetHeight, wide = part(open, 0, 1);
            films[0].picture.style.clipPath = open < 1 ? hole(blades(w / 2, h / 2, Math.hypot(w, h) / 2 / BLADE * (0.1 + 0.9 * wide), (1 - open) * 80)) : '';
            root.style.setProperty('--dim', dim.toFixed(3));
            root.style.setProperty('--fill', part(open, 0.5, 1).toFixed(3));
            root.style.setProperty('--stage-cover', cover.toFixed(1) + 'px');

            const film = Math.min(last, Math.floor(at)), more = film < last ? at - film : scrolls ? clamp((way - last) / REST, 0, 1) : 1;
            thread.style.setProperty('--way', (beads[film] + (beads[film + 1] - beads[film]) * more).toFixed(4));
            if (Math.round(at) === now) return;
            now = Math.round(at);
            root.style.setProperty('--stage-now', now ? 'var(--stage-' + films[now].role + ')' : 'var(--stage-gold)');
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
            if (glide) {
                const t = clamp((time - (glide.start = glide.start || time)) / glide.time, 0, 1);
                at = glide.from + (glide.to - glide.from) * part(t, 0, 1);
                if (t === 1) glide = null;
            } else {
                at = Math.abs(aim - at) < 0.002 ? aim : at + (aim - at) * (1 - Math.exp(-passed / 90));
            }
            draw();
            if (glide || at !== aim) run();
        }
        function run() { if (running === null) running = context.frame(tick); }

        /** Go to a film: the page scrolls to the place where it stands, or the stage turns by itself. */
        function go(k) {
            if (!live) return;
            if (scrolls) {
                window.scrollTo({ top: window.scrollY + root.getBoundingClientRect().top - top + step * k, behavior: 'smooth' });
                return;
            }
            glide = { from: at, to: k, time: 700 + 350 * Math.min(2, Math.abs(k - at)) };
            aim = k;
            run();
        }

        buttons.forEach(function (button, k) { context.on(button, 'click', function () { go(k); }); });
        context.on(root, 'focusin', function (event) {
            const k = films.findIndex(function (film) { return film.element.contains(event.target); });
            if (k >= 0 && k !== now) go(k);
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
        const watch = context.observe(new ResizeObserver(measure));
        watch.observe(screen);
        films.forEach(function (film) { watch.observe(film.words); });
        measure();
    }

    window.LunaraApp.register('debrief-stage', function (page, context) {
        page.querySelectorAll('[data-lunara-debrief-stage]').forEach(function (root) {
            root.querySelectorAll('.lunara-debrief-stage-own').forEach(function (row) { score(row, context); });
            mount(root, context);
        });
    });
}());
