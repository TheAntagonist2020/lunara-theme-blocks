(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const SCORES = 'lunara-scores'; // What this reader gave each film. Draw your line keeps its scores here too.
    const REST = 0.4;               // How long the last film stays, in steps.
    const QUIET = 140;              // A reader who does not scroll for this long has stopped.
    const EDGE = 0.3;               // Where the soft edge of a companion comes to rest, from the left of the picture.
    const TRACE = 0.11;             // How far an earlier companion makes room for the next one, on a wide screen.
    const PACE = 3.8;               // How fast the stage follows the reader. A dissolve takes most of a second, also after a quick scroll.
    const SLOW = 2.8;               // The same for the lens.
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

    /**
     * The lens of the sign of Lunara Film: curved blades around a hole. The edge of each blade makes one side of the
     * hole, and goes on to the border of the picture. There it lies over the next blade.
     */
    function lens(count, x, y, reach, turn, size) {
        const angle = 2 * Math.PI / count, bow = 0.62 * (1 - Math.cos(angle / 2)) * reach, edges = [];
        const corner = function (k) { return [x + Math.cos(turn + k * angle) * reach, y + Math.sin(turn + k * angle) * reach]; };
        for (let k = 0; k < count; k += 1) {
            const from = corner(k), to = corner(k + 1), chord = [to[0] - from[0], to[1] - from[1]], long = Math.hypot(chord[0], chord[1]) || 1;
            const out = [chord[1] / long, -chord[0] / long], side = [], seam = [];
            for (let n = 0; n < 12; n += 1) {
                const t = n / 12, rise = 4 * t * (1 - t) * bow;
                side.push([from[0] + chord[0] * t + out[0] * rise, from[1] + chord[1] * t + out[1] * rise]);
            }
            let here = to, way = Math.atan2(chord[1] - 4 * out[1] * bow, chord[0] - 4 * out[0] * bow);
            for (let n = 0; n < 10; n += 1) {
                seam.push(here);
                here = [here[0] + Math.cos(way) * size / 8, here[1] + Math.sin(way) * size / 8];
                way += 0.07;
            }
            seam.push([here[0] + Math.cos(way) * size * 4, here[1] + Math.sin(way) * size * 4]);
            edges.push({ side: side, seam: seam, light: [side[6], [side[6][0] + out[0] * size * 0.5, side[6][1] + out[1] * size * 0.5]] });
        }
        return {
            hole: [].concat.apply([], edges.map(function (edge) { return edge.side; })),
            blades: edges.map(function (edge, k) { return { shape: edge.side.concat(edge.seam, edges[(k + count - 1) % count].seam.slice().reverse()), light: edge.light }; })
        };
    }
    function points(list, unit) { return list.map(function (point) { return point[0].toFixed(1) + unit + ' ' + point[1].toFixed(1) + unit; }).join(','); }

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
            return { element: element, picture: element.querySelector('.lunara-debrief-stage-picture'), image: element.querySelector('.lunara-debrief-stage-picture img'), words: element.querySelector('.lunara-debrief-stage-words'), title: element.querySelector('.lunara-debrief-stage-film'), role: element.dataset.role, came: false, here: 0 };
        });
        const buttons = Array.from(root.querySelectorAll('.lunara-debrief-stage-strip button')), last = films.length - 1;
        if (calm.matches || last < 1) return;

        const scrolls = root.dataset.lunaraDebriefStage === 'scroll' && stays(root);
        const career = films.findIndex(function (film) { return film.role === 'career'; });
        let live = false, top = 0, step = 1, sizes = [], covers = [], beads = []; // What the layout gives.
        let way = 0, aim = 0, at = -1, open = 0, now = -1;                        // Where the reader is, where the stage goes, where it is, and how far it has come in.
        let running = null, before = 0, quiet = null, speed = 0, wide = true;
        const iris = root.dataset.lens !== undefined && career > 0 ? blades(films[career].picture) : null;

        /** The blades of the lens stand between the pictures and the words. */
        function blades(picture) {
            const make = function (name, parent) { return parent.appendChild(document.createElementNS('http://www.w3.org/2000/svg', name)); };
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg'), list = [];
            svg.classList.add('lunara-debrief-stage-iris');
            svg.setAttribute('aria-hidden', 'true');
            for (let k = 0; k < (Number(root.dataset.lens) || 5); k += 1) {
                const light = make('linearGradient', svg), shape = make('polygon', svg);
                light.id = 'lunara-debrief-blade-' + k;
                light.setAttribute('gradientUnits', 'userSpaceOnUse');
                [[0, 0.8], [0.12, 0.84], [1, 0.97]].forEach(function (stop) {
                    const at = make('stop', light);
                    at.setAttribute('offset', stop[0]);
                    at.setAttribute('stop-opacity', stop[1]);
                });
                shape.setAttribute('fill', 'url(#' + light.id + ')');
                list.push({ light: light, shape: shape });
            }
            picture.after(svg);
            return { svg: svg, list: list };
        }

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
            film.image.loading = 'eager';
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
                film.picture.style.clipPath = film.picture.style.visibility = '';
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

        /** How far the stage has turned to a film. */
        function turned(film, k) { return !k ? 1 : iris && k === career ? part(at, k - 0.95, k - 0.05) : part(at, k - 0.85, k - 0.15); }

        function draw() {
            const turns = films.map(turned), come = films.map(function (film, k) { return turns[k] * part(film.here, 0, 1); });
            let dim = 0, cover = covers[0];
            films.forEach(function (film, k) {
                const opens = iris && k === career, w = sizes[k][0], h = sizes[k][1];
                const say = (k ? part(at, k - 0.55, k - 0.1) : part(open, 0.55, 1)) * (k === last ? 1 : 1 - part(at, k + 0.04, k + 0.42));
                const covered = k && k < last && !wide && come[k + 1] === 1; // A phone has no room for a third film.
                if (k) {
                    // The soft edge of the film comes from the right. When the next film comes, it moves on a little.
                    let edge = opens ? EDGE : 1 - (1 - EDGE) * come[k];
                    film.picture.style.setProperty('--back', (-edge * w).toFixed(1) + 'px');
                    for (let next = k + 1; wide && next <= last; next += 1) edge -= TRACE * part(come[next], iris && next === career ? 0.85 : 0.5, 1);
                    film.picture.style.setProperty('--edge', (edge * w).toFixed(1) + 'px');
                    dim = Math.max(dim, come[k]);
                    cover += (covers[k] - covers[k - 1]) * turns[k];
                    if (opens) turnLens(come[k], w, h, edge * w);
                }
                film.element.style.setProperty('--say', say.toFixed(3));
                film.element.style.setProperty('--far', clamp((scrolls ? way : at) - k, -1, 1).toFixed(4));
                film.picture.style.visibility = k && (!come[k] || covered) ? 'hidden' : '';
            });
            root.style.setProperty('--open', (part(open, 0, 0.8) * come[0]).toFixed(3));
            root.style.setProperty('--dim', dim.toFixed(3));
            root.style.setProperty('--stage-cover', cover.toFixed(1) + 'px');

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

        /** The lens opens on the last film. Its blades come first, and leave the picture as it opens. */
        function turnLens(come, w, h, edge) {
            const x = w * 0.64, y = h * 0.45, reach = Math.hypot(Math.max(x, w - x), h - y) / 0.809 * Math.pow(clamp((come - 0.12) / 0.88, 0, 1), 1.4), now = lens(iris.list.length, x, y, reach, -Math.PI / 2 - (1 - come) * 2.2, Math.hypot(w, h));
            films[career].picture.style.clipPath = come < 1 ? 'polygon(' + points(now.hole.map(function (point) { return [point[0] - edge, point[1]]; }), 'px') + ')' : '';
            iris.svg.style.visibility = come && come < 1 ? '' : 'hidden';
            iris.svg.style.opacity = part(come, 0, 0.12);
            iris.list.forEach(function (blade, k) {
                const light = now.blades[k].light;
                blade.shape.setAttribute('points', points(now.blades[k].shape, ''));
                ['x1', 'y1', 'x2', 'y2'].forEach(function (name, n) { blade.light.setAttribute(name, light[n >> 1][n % 2].toFixed(1)); });
            });
        }

        function tick(time) {
            const passed = clamp(time - before, 1, 60);
            running = null;
            before = time;
            if (!live) return;
            // A soft start and a soft end, and no turn back: the stage follows the reader like a camera on wheels.
            const pace = iris && Math.max(at, aim) > last - 1 ? SLOW : PACE, seconds = passed / 1000, left = at - aim, push = (speed + pace * left) * seconds, fall = Math.exp(-pace * seconds);
            at = aim + (left + push) * fall;
            speed = (speed - pace * push) * fall;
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
        const watch = context.observe(new ResizeObserver(measure));
        watch.observe(screen);
        films.forEach(function (film) { watch.observe(film.words); });
        const near = context.observe(new IntersectionObserver(function (seen) {
            if (!seen.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            films.forEach(function (film) { if (film.image) load(film); });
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
