/*
 * The Debrief on the homepage: one film opens into the three films that speak with it.
 *
 * All four stand in one frame without a border between them, and each one dissolves into the next. The film that the
 * reader touches takes the room, and its note says why it stands there. From there the walk goes on: a film with a
 * review of its own becomes the new center, and a film without one stays on the screen while another review speaks
 * about it. So every step is a sentence of the critic, and every stop leads to a review.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const WIDE = 760;                       // From here on the films stand side by side, below it one above the other.
    const FIRST = [0.43, 0.5];              // The room of the first film when it has opened: side by side, and one above the other.
    const REST = [0.13, 0.105];             // The room of a film that waits.
    const TURN = 1500, FOLLOW = 1250;       // How long a dissolve takes, in milliseconds.
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function soft(t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }
    function make(tag, name, text) {
        const element = document.createElement(tag);
        if (name) element.className = 'lunara-debrief-walk-' + name;
        if (text) element.textContent = text;
        return element;
    }
    function link(name, text, href) {
        const element = make('a', name, text);
        element.href = href;
        return element;
    }

    function mount(root, context, data) {
        const films = data.films, find = function (name) { return root.querySelector('.lunara-debrief-walk-' + name); };
        const stage = find('stage'), frame = find('films'), words = find('words'), trail = find('trail'), play = find('play'), other = find('other'), time = find('time');
        const named = new Map();            // Film => the reviews that name it: [review, part].
        Object.keys(films).forEach(function (key) {
            (films[key].k || []).forEach(function (pair, part) {
                if (!named.has(pair[0])) named.set(pair[0], []);
                named.get(pair[0]).push([key, part + 1]);
            });
        });

        let set = [], layers = [], panels = [], mode = 'whole';   // The four films, their pictures, their words, and which one has the room.
        let size = 1, across = 1, wide = true, edge = 0;          // The way along the films, the other way, and the soft edge.
        let running = null, moving = null;                        // The dissolve that goes on.
        let auto = !calm.matches, held = false, seen = false, timer = null, busy = false, path = [];

        /* ---------------------------------------------------------- Where each film stands ---- */

        function full() { return -edge / size / 2; }
        function out() { return 1 + edge / size / 2; }
        function places(which) {
            const last = set.length - 1, first = FIRST[wide ? 0 : 1], waits = REST[wide ? 0 : 1];
            let at = 0;
            return set.map(function (key, k) {
                if (!k) return full();
                if (which === 'whole') return out();
                const room = which === 0 ? (k === 1 ? first : (1 - first) / last) : k - 1 === which ? 1 - waits * last : waits;
                at += room;
                return at;
            });
        }

        function draw() {
            layers.forEach(function (layer, k) {
                const start = layer.at * size - edge / 2;
                const from = clamp(layer.at * size, 0, size), to = clamp(k + 1 < layers.length ? layers[k + 1].at * size : size, 0, size), room = Math.max(0, to - from);
                layer.element.style.visibility = from >= size + edge / 2 - 1 || (k + 1 < layers.length && layers[k + 1].at <= full() + 0.0001) ? 'hidden' : 'visible';
                if (wide) {
                    // The picture fills the height. It slides so that its subject stands in the middle of its room.
                    const width = Math.max(size, across * 16 / 9), height = width * 9 / 16;
                    const x = clamp((from + to) / 2 - layer.film.x * width, Math.min(size, to + edge / 2) - width, Math.max(0, from - edge / 2)), y = clamp(across * 0.4 - layer.film.yy * height, across - height, 0);
                    layer.element.style.transform = 'translate3d(' + start.toFixed(1) + 'px,0,0)';
                    layer.image.style.transform = 'translate3d(' + (x - start).toFixed(1) + 'px,' + y.toFixed(1) + 'px,0) scale(' + (width / 1600).toFixed(4) + ')';
                } else {
                    // On a phone the picture stands above its words. It gets larger with its room.
                    const height = Math.max(across * 9 / 16 * 1.16, room * 0.74), width = height * 16 / 9;
                    const y = height > room + edge ? clamp((from + to) / 2 - layer.film.yy * height, Math.min(size, to + edge / 2) - height, Math.max(0, from - edge / 2)) : Math.max(0, from - edge / 2);
                    const low = to - (panels[k] ? panels[k].high : 0) - 90; // The ground begins above the words.
                    const x = clamp(across / 2 - layer.film.x * width, across - width, 0);
                    layer.element.style.transform = 'translate3d(0,' + start.toFixed(1) + 'px,0)';
                    layer.image.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + (y - start).toFixed(1) + 'px,0) scale(' + (width / 1600).toFixed(4) + ')';
                    layer.shade.style.transform = 'translate3d(0,' + (low - start).toFixed(1) + 'px,0) scaleY(' + ((to - low + edge) / 100).toFixed(4) + ')';
                    layer.shade.style.opacity = clamp((room / height - 0.7) / 0.35, 0, 1).toFixed(3);
                }
                const panel = panels[k];
                if (panel) panel.element.style.transform = wide ? 'translate3d(' + from.toFixed(1) + 'px,0,0)' : 'translate3d(0,' + (to - size).toFixed(1) + 'px,0)';
            });
        }

        /** Long words get smaller, so that the picture above them stays free. */
        function fit() {
            const room = wide ? across * 0.7 : size * (1 - REST[1] * (set.length - 1)) * 0.76;
            panels.forEach(function (one, k) {
                one.element.classList.remove('is-tight', 'is-tighter');
                if (k && one.say.offsetHeight > room) one.element.classList.add('is-tight');
                if (k && one.say.offsetHeight > room) one.element.classList.add('is-tighter');
                one.high = one.say.offsetHeight;
            });
        }

        /** Bring the films to their places. */
        function move(to, length, done) {
            const from = layers.map(function (layer) { return layer.at; }), begin = performance.now();
            if (running !== null) window.cancelAnimationFrame(running);
            moving = to;
            const step = function (now) {
                const t = calm.matches ? 1 : clamp((now - begin) / length, 0, 1);
                layers.forEach(function (layer, k) { layer.at = from[k] + (moving[k] - from[k]) * soft(t); });
                draw();
                running = t < 1 ? context.frame(step) : null;
                if (t === 1 && done) done();
            };
            running = context.frame(step);
        }

        function measure() {
            wide = root.clientWidth >= WIDE;
            root.classList.toggle('is-wide', wide);
            size = wide ? frame.clientWidth : frame.clientHeight;
            across = wide ? frame.clientHeight : frame.clientWidth;
            edge = wide ? size * 0.15 : Math.min(90, size * 0.12);
            root.style.setProperty('--walk-edge', edge.toFixed(1) + 'px');
            root.style.setProperty('--walk-rest', (size * REST[wide ? 0 : 1]).toFixed(1) + 'px');
            root.style.setProperty('--walk-size', size + 'px');
            fit();
            if (running === null && !busy && layers.length) {
                places(mode).forEach(function (at, k) { layers[k].at = at; });
                draw();
            } else if (moving && !busy) moving = places(mode);
        }

        /* ---------------------------------------------------------- Pictures and words ---- */

        const pictures = new Map();
        function load(key) {
            if (!pictures.has(key)) {
                const image = new Image();
                image.decoding = 'async';
                image.src = films[key].p;
                pictures.set(key, image.decode().catch(function () {}));
            }
            return pictures.get(key);
        }
        /** The pictures of a review, or a wait of 2.5 seconds: a slow line does not stop the walk. */
        function ready(key) {
            const all = [key].concat(films[key].k.map(function (pair) { return pair[0]; })).map(load);
            return Promise.race([Promise.all(all), new Promise(function (go) { context.timeout(go, 2500); })]);
        }

        function layer(key, at, k) {
            const element = make('div', 'film'), image = make('img'), shade = make('span', 'shade');
            image.src = films[key].p;
            image.alt = '';
            image.width = 1600;
            image.height = 900;
            element.append(image, shade);
            element.style.zIndex = k;
            frame.append(element);
            return { key: key, film: films[key], element: element, image: image, shade: shade, at: at };
        }

        /** Where the walk goes from a companion: to its own review, or to another review that names it. */
        function onward(key) {
            if (films[key].k) return { center: key, part: 0 };
            const ways = (named.get(key) || []).filter(function (way) { return way[0] !== set[0]; });
            const fresh = ways.filter(function (way) { return path.indexOf(way[0]) < 0; });
            const way = fresh[0] || ways[0];
            return way ? { center: way[0], part: way[1] } : null;
        }

        function title(film, tag) {
            const element = make(tag, 'title', film.t);
            if (film.y) element.append(' ', make('span', 'year', String(film.y)));
            return element;
        }

        function panel(key, k) {
            const film = films[key], element = make('div', 'panel'), say = make('div', 'say'), name = make('button', 'name');
            element.dataset.part = k;
            name.type = 'button';
            name.append(make('small', '', k ? data.roles[k - 1][0] : 'The review'), make('b', '', film.t));
            if (k) {
                say.append(make('p', 'role', data.roles[k - 1][0]), make('p', 'question', data.roles[k - 1][1]), title(film, 'h3'), make('p', 'note', films[set[0]].k[k - 1][1]));
                const ways = make('p', 'ways'), next = onward(key);
                if (next) {
                    const go = make('button', 'go', next.part ? 'Also in the Debrief of ' + films[next.center].t : 'Open its Debrief');
                    go.type = 'button';
                    context.on(go, 'click', function () { stop(); follow(k); });
                    ways.append(go);
                }
                if (film.u) ways.append(link('read', next && !next.part ? 'Read the review' : film.m ? 'About the film' : 'Read the review', film.u));
                say.append(ways);
            } else {
                const stars = make('p', 'stars');
                stars.setAttribute('role', 'img');
                stars.setAttribute('aria-label', film.s + ' out of 5 stars');
                stars.style.setProperty('--score', film.s);
                const ways = make('p', 'ways');
                ways.append(link('read', 'Read the review', film.u));
                say.append(title(film, 'h3'), stars, make('p', 'take', film.h), ways);
            }
            context.on(name, 'click', function () { stop(); turn(k); });
            element.append(say, name);
            words.append(element);
            return { element: element, say: say, name: name };
        }

        /** Which words the reader sees. */
        function speak() {
            root.dataset.mode = mode;
            panels.forEach(function (one, k) {
                const says = mode === k || (!k && mode === 'whole'), calls = !says && mode !== 'whole';
                one.element.classList.toggle('is-on', says && !busy);
                one.element.classList.toggle('is-named', calls && !busy);
                one.say.inert = !says || busy;
                one.name.inert = !calls || busy;
            });
        }

        /* ---------------------------------------------------------- The walk ---- */

        function turn(which) {
            if (busy) return;
            mode = which;
            speak();
            move(places(which), TURN);
            if (which) {
                const next = onward(set[which]);
                if (next) ready(next.center);
            }
            plan();
        }

        /** Put a review on the stage. `keep` is the film that stays from the review before it, and `part` its new part. */
        function place(center, keep, part) {
            const next = [center].concat(films[center].k.map(function (pair) { return pair[0]; }));
            const stays = keep ? layers.find(function (one) { return one.key === keep; }) : null;
            layers.forEach(function (one) { if (one !== stays) one.element.remove(); });
            words.replaceChildren();
            set = next;
            mode = part || 'whole';
            const goals = places(mode);
            layers = set.map(function (key, k) {
                if (stays && k === part) { stays.element.style.zIndex = k; stays.at = full(); return stays; }
                return layer(key, k < part ? goals[k] : k ? out() : full(), k);
            });
            if (path[path.length - 1] !== center) path.push(center);
            panels = set.map(panel);
            fit();
            busy = false;
            draw();
            tell();
            void words.offsetHeight; // The new words start clear, and then come in.
            speak();
            if (part) move(goals, TURN);
            plan();
        }

        /** Go on from a companion: it fills the stage, and the next review opens around it. */
        function follow(k) {
            const next = onward(set[k]);
            if (busy || !next) return;
            const key = set[k], goals = layers.map(function (one, n) { return n === k ? full() : n > k ? out() : one.at; });
            busy = true;
            window.clearTimeout(timer);
            speak();
            const here = ready(next.center);
            move(goals, FOLLOW, function () { here.then(function () { place(next.center, key, next.part); }); });
        }

        /** Go to any review: its film comes in over the others. */
        function jump(center) {
            if (busy || center === set[0]) return;
            busy = true;
            window.clearTimeout(timer);
            speak();
            ready(center).then(function () {
                layers.push(layer(center, out(), layers.length));
                move(layers.map(function (one, n) { return n === layers.length - 1 ? full() : one.at; }), FOLLOW, function () { place(center, center, 0); });
            });
        }

        /** The films that the reader came through. A tap goes back to one. */
        function tell() {
            const shown = path.slice(wide ? -5 : -3);
            trail.replaceChildren.apply(trail, shown.map(function (key, k) {
                const item = make('li'), name = make('button', '', films[key].t);
                name.type = 'button';
                if (k === shown.length - 1) name.setAttribute('aria-current', 'true');
                context.on(name, 'click', function () { stop(); path = path.slice(0, path.lastIndexOf(key) + 1); jump(key); });
                item.append(name);
                return item;
            }));
        }

        /* ---------------------------------------------------------- By itself ---- */

        /** How long the words stay: the time to read them in peace. */
        function rest() {
            if (mode === 'whole') return 3000;
            if (mode === 0) return 4200;
            return clamp(2400 + films[set[0]].k[mode - 1][1].length * 40, 6000, 16000);
        }
        function plan() {
            window.clearTimeout(timer);
            time.getAnimations().forEach(function (one) { one.cancel(); });
            // The first film always opens. After that the walk goes on only while nobody touches it.
            const goes = seen && !document.hidden && !busy && ((auto && !held) || mode === 'whole');
            if (!goes) return;
            const length = rest() + (mode === 'whole' ? 0 : TURN);
            if (auto && mode !== 'whole') time.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: length, fill: 'forwards' });
            timer = context.timeout(onto, length);
        }
        function onto() {
            if (mode === 'whole') { turn(0); return; }
            if (mode < set.length - 1) { turn(mode + 1); return; }
            const ways = set.map(function (key, k) { return k ? { k: k, next: onward(key) } : { k: 0, next: null }; }).filter(function (way) { return way.next; });
            const fresh = ways.filter(function (way) { return path.indexOf(way.next.center) < 0; });
            const way = fresh.find(function (one) { return !one.next.part; }) || fresh[0];
            if (way) follow(way.k); else another();
        }
        function show() {
            play.setAttribute('aria-pressed', String(auto));
            play.textContent = auto ? 'Pause' : 'Play';
        }
        function stop() { auto = false; show(); plan(); }
        function another() {
            const all = Object.keys(films).filter(function (key) { return films[key].k; }), fresh = all.filter(function (key) { return path.indexOf(key) < 0; });
            const list = fresh.length ? fresh : all.filter(function (key) { return key !== set[0]; });
            path = [];
            jump(list[Math.floor(Math.random() * list.length)]);
        }

        context.on(play, 'click', function () { auto = !auto; held = false; show(); plan(); });
        context.on(other, 'click', another);

        /* ---------------------------------------------------------- The reader ---- */

        function under(event) {
            const box = stage.getBoundingClientRect(), at = (wide ? event.clientX - box.left : event.clientY - box.top) / size, goals = places(mode);
            let film = 0;
            goals.forEach(function (goal, k) { if (at >= goal) film = k; });
            return film;
        }
        // The mouse opens the film below it. It has to rest there for a moment.
        let wish = null, waits = null;
        context.on(stage, 'pointermove', function (event) {
            if (event.pointerType !== 'mouse' || busy || mode === 'whole') return;
            const film = under(event);
            if (film === wish) return;
            wish = film;
            window.clearTimeout(waits);
            waits = context.timeout(function () { if (wish !== null && wish !== mode && !busy) turn(wish); }, 140);
        });
        context.on(stage, 'pointerenter', function (event) { if (event.pointerType === 'mouse') { held = true; plan(); } });
        context.on(stage, 'pointerleave', function (event) {
            if (event.pointerType !== 'mouse') return;
            held = false;
            wish = null;
            window.clearTimeout(waits);
            plan();
        });
        context.on(stage, 'click', function (event) {
            if (busy || event.target.closest('a, button')) return;
            stop();
            const film = mode === 'whole' ? 0 : under(event);
            if (film !== mode) turn(film);
        });
        // A finger that goes to the side turns to the next film.
        let finger = null;
        context.on(stage, 'touchstart', function (event) { finger = event.touches.length === 1 ? event.touches[0] : null; }, { passive: true });
        context.on(stage, 'touchend', function (event) {
            const x = finger ? event.changedTouches[0].clientX - finger.clientX : 0, y = finger ? event.changedTouches[0].clientY - finger.clientY : 0;
            finger = null;
            if (Math.abs(x) < 44 || Math.abs(x) < 1.6 * Math.abs(y) || busy) return;
            stop();
            turn(clamp((mode === 'whole' ? 0 : mode) + (x < 0 ? 1 : -1), 0, set.length - 1));
        }, { passive: true });

        context.observe(new ResizeObserver(function () { context.frame(measure); })).observe(frame);
        context.observe(new IntersectionObserver(function (entries) {
            const now = entries[entries.length - 1].isIntersecting;
            if (now === seen) return;
            seen = now;
            if (seen) ready(set[0]).then(plan); else plan();
        }, { threshold: 0.45 })).observe(stage);
        context.on(document, 'visibilitychange', function () { plan(); });

        measure();
        place(root.dataset.start, null, 0);
        show();
        root.classList.add('is-live');
    }

    window.LunaraApp.register('debrief-walk', function (page, context) {
        page.querySelectorAll('[data-lunara-debrief-walk]').forEach(async function (root) {
            const answer = await window.fetch(root.dataset.lunaraDebriefWalk, { signal: context.signal }).catch(function () { return null; });
            if (answer && answer.ok) mount(root, context, await answer.json());
        });
    });
}());
