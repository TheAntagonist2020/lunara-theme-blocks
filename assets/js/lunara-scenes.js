/*
 * Scenes: which words of a page the reader looks at. Those words are bright, and the still of
 * their film dissolves in. A scroll decides it, and on a link also the mouse and the keyboard.
 *
 * And the scale of the scores: a reader slides over 5 large stars. Each score says what it
 * means, and its films come as posters. The film in front fills the screen behind them.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const clamp = function (value, low, high) { return Math.max(low, Math.min(high, value)); };
    const later = function (context) {
        let waits = null;
        return function (work) { if (waits === null) waits = context.frame(function () { waits = null; work(); }); };
    };

    /**
     * Show one picture. The one that comes lies on the one that goes, so the ground never shows between them.
     * On a slow line the one before it stays until this one is there.
     */
    function theater(screen) {
        let high = 1, next = null;
        return function (picture, done) {
            const rise = function () {
                if (next !== picture) return;
                high += 1;
                picture.style.zIndex = high;
                void picture.offsetWidth; // A picture that was not there until now starts from the dark.
                Array.from(screen.children).forEach(function (one) { one.classList.toggle('is-on', one === picture); });
                if (done) done();
            };
            next = picture;
            picture.classList.add('is-near');
            Promise.all(Array.from(picture.querySelectorAll('img'), function (image) { return image.decode(); })).then(rise, rise);
        };
    }

    /** The place where the screen starts: under a header that stays, and under the bar of WordPress. */
    function under() {
        return Math.round([document.querySelector('.lunara-header'), document.getElementById('wpadminbar')].reduce(function (low, box) {
            return box && window.getComputedStyle(box).position === 'fixed' ? Math.max(low, box.getBoundingClientRect().bottom) : low;
        }, 0));
    }

    /* ---- The words ---- */

    function mountScenes(root, context) {
        const screen = root.querySelector('.lunara-scenes-screen'), words = root.querySelector('.lunara-scenes-words');
        const parts = Array.from(words.querySelectorAll('.lunara-scenes-part')), pictures = Array.from(screen ? screen.children : []);
        if (pictures.length < 2 || !parts.length) return; // One still for all the words.

        const scene = function (part) { return Number(part.dataset.scene); };
        const raise = theater(screen), soon = later(context);
        const links = parts.some(function (part) { return part.querySelector('a[href^="mailto:"]'); });
        let on = 0, held = false, top = 0, places = [], mouse = null, all = false;

        function show(k) {
            if (k === on) return;
            on = k;
            near();
            light();
            raise(pictures[k]);
        }

        function light() { parts.forEach(function (part) { part.classList.toggle('is-on', scene(part) === on); }); }

        /** The browser fetches a picture when it is in the page. So only the next ones are. */
        function near() { pictures.forEach(function (picture, i) { if (all || Math.abs(i - on) < 2) picture.classList.add('is-near'); }); }

        function measure() {
            top = under();
            root.style.setProperty('--stage-top', top + 'px');
            const from = words.getBoundingClientRect().top;
            places = parts.map(function (part) {
                const box = part.getBoundingClientRect();
                return { top: box.top - from, middle: (box.top + box.bottom) / 2 - from, bottom: box.bottom - from };
            });
            read();
        }

        /**
         * The line where a reader reads, two thirds down the screen. The first and the last words of a page can not come to
         * it. There the line comes to them, during the first and the last screen of the page. A short page has less than a
         * screen to scroll, and still each scene has its turn.
         */
        function line(box) {
            const page = document.documentElement.scrollHeight - window.innerHeight, start = window.innerHeight * 0.66 - box.top - window.scrollY;
            const early = Math.max(0, start - places[0].middle), late = Math.max(0, places[places.length - 1].middle - start - page);
            const span = Math.max(1, Math.min(page, window.innerHeight)), near = function (way) { return clamp(1 - way / span, 0, 1); };
            return start + window.scrollY - early * near(window.scrollY) + late * near(page - window.scrollY);
        }

        /**
         * Beside a tall picture the line goes from the first words to the last ones while the picture stands still, so each
         * scene has its turn. Words that are gone do not keep their film.
         */
        function read() {
            if (held) return;
            const box = words.getBoundingClientRect(), frame = screen.getBoundingClientRect(), beside = frame.height > window.innerHeight * 0.6;
            const room = window.innerHeight - top, way = box.height - room, page = document.documentElement.scrollHeight - window.innerHeight;
            // All the addresses are on one screen, so only the mouse and the keyboard decide.
            if (links && (beside ? way < room * 0.3 : page < room * 0.1)) return show(scene(parts[0]));
            const first = places[0].middle, last = places[places.length - 1].middle, gone = (beside ? top : frame.bottom) - box.top;
            const at = beside && way > room * 0.6 ? first + (last - first) * clamp((top - box.top) / way, 0, 1) : line(box);
            let k = 0;
            places.forEach(function (place, i) { if (place.top <= at || (i && places[i - 1].bottom < gone + 20)) k = i; });
            show(scene(parts[k]));
        }

        /** Words that lead somewhere also answer the mouse and the keyboard. */
        const linked = function (event) {
            const link = event.target.closest('a'), part = link && link.closest('.lunara-scenes-part');
            return part ? scene(part) : -1;
        };

        context.on(window, 'scroll', function () { soon(read); }, { passive: true });
        // A page that scrolls under a mouse that rests gives the same event. Only a mouse that moves decides.
        context.on(words, 'pointermove', function (event) {
            const moved = mouse && (event.clientX !== mouse[0] || event.clientY !== mouse[1]);
            mouse = [event.clientX, event.clientY];
            if (event.pointerType === 'mouse' && moved && linked(event) >= 0) show(linked(event));
        });
        // The browser scrolls to a link that gets the focus. That scroll does not decide, only one by hand does.
        context.on(words, 'focusin', function (event) {
            if (linked(event) < 0 || !event.target.matches(':focus-visible')) return;
            held = true;
            show(linked(event));
        });
        context.on(words, 'focusout', function () { held = false; });
        context.on(words, 'click', function (event) { if (linked(event) >= 0) show(linked(event)); });
        ['wheel', 'touchmove', 'pointerdown', 'keydown'].forEach(function (type) {
            context.on(window, type, function () { held = false; }, { passive: true });
        });
        context.observe(new ResizeObserver(function () { soon(measure); })).observe(words);
        context.on(window, 'resize', function () { soon(measure); });

        // A mouse can go to any of these links at once, so all their pictures come when the page has time for them.
        if (links && window.matchMedia('(hover: hover)').matches) {
            context.timeout(function () { all = true; near(); }, 900);
        }

        near();
        light();
        measure();
        root.classList.add('is-live');
    }

    /* ---- The scale ---- */

    function mountScale(root, context) {
        const make = function (name, className) {
            const element = document.createElement(name);
            if (className) element.className = className;
            return element;
        };
        const screen = root.querySelector('.lunara-scale-screen'), list = root.querySelector('.lunara-scale-list'), raise = theater(screen);
        const rows = Array.from(list.children, function (box) { return { box: box, id: box.id, score: Number(box.dataset.score), films: null, strip: null, front: -1, turn: later(context), ends: later(context) }; });
        const control = make('div', 'lunara-scale-control'), stars = make('span', 'lunara-scale-stars'), field = make('input');
        const calm = window.matchMedia('(prefers-reduced-motion: reduce)'), wide = window.matchMedia('(min-aspect-ratio: 11/10)'), soon = later(context), pictures = new Map();
        let data = null, on = null, held = null, wait = null;

        /* The films */

        /** The sizes of a still that the image service can send. Its address names one of them: `?w=1080`. */
        function sizes(film) {
            return [768, 1080, 1280, 1440, 1920, 2560].filter(function (width) { return width < film.wide; }).concat(Math.min(film.wide, 2560)).map(function (width) {
                return film.still.replace(/([?&]w=)\d+/, '$1' + width) + ' ' + width + 'w';
            }).join(', ');
        }

        /** The still of the film in front. Those before it leave the page, or a long look through a score fills the memory. */
        function light(film) {
            const key = film && film.still || '';
            let picture = pictures.get(key);
            if (!picture) {
                picture = make('div', 'lunara-scenes-picture');
                if (key) {
                    const frame = make('figure', 'lunara-scenes-frame'), still = make('span', 'lunara-scenes-still'), image = make('img');
                    image.alt = '';
                    image.style.cssText = '--r:' + film.r + ';--x:' + film.x + ';--y:' + film.y;
                    image.sizes = '(min-aspect-ratio: 11/10) 76vw, 100vw';
                    if (film.wide) image.srcset = sizes(film);
                    image.src = film.still;
                    still.append(image);
                    frame.append(still);
                    picture.append(frame);
                }
                screen.append(picture);
            }
            pictures.delete(key);
            pictures.set(key, picture);
            raise(picture, function () {
                Array.from(pictures.keys()).slice(0, -4).forEach(function (old) { pictures.get(old).remove(); pictures.delete(old); });
            });
        }

        function front(row, k, now) {
            if (k === row.front || !row.films.length) return;
            const film = row.films[k];
            row.front = k;
            Array.from(row.strip.children).forEach(function (item, i) { item.classList.toggle('is-on', i === k); });
            const link = make('a'), name = make('b'), year = make('span');
            link.href = film.url;
            name.textContent = film.film;
            year.textContent = film.year ? ' ' + film.year : '';
            link.append(name, year);
            row.name.replaceChildren(link);
            if (row !== on) return;
            // Stars that a finger slides over ask for no still. The score where it rests does.
            window.clearTimeout(wait);
            if (now) light(film);
            else wait = context.timeout(function () { light(film); }, 110);
        }

        /** The film whose turn it is while the row goes by: at the start the first one, at the end the last one. */
        function turn(row) {
            const way = row.strip.scrollWidth - row.strip.clientWidth, last = row.films.length - 1;
            if (way > 4) front(row, Math.round(clamp(row.strip.scrollLeft / way, 0, 1) * last), false);
        }

        /** The posters of a score. They come when the reader opens it. */
        function fill(row) {
            if (row.films || !data) return;
            row.films = data.films.filter(function (film) { return film.score === row.score; });
            const names = row.box.querySelector('.lunara-scale-names'), room = row.box.querySelector('.lunara-scale-films');
            row.strip = make('ul', 'lunara-scale-strip');
            row.strip.setAttribute('role', 'list');
            row.name = make('p', 'lunara-scale-film');
            row.films.forEach(function (film) {
                const item = make('li'), link = make('a'), poster = make('img');
                link.href = film.url;
                link.draggable = poster.draggable = false;
                poster.alt = film.film;
                poster.loading = 'lazy';
                poster.width = 2;
                poster.height = 3;
                if (film.poster) poster.src = film.poster;
                link.append(film.poster ? poster : film.film);
                item.append(link);
                row.strip.append(item);
            });
            if (names) names.remove();
            row.box.classList.toggle('is-empty', !row.films.length);
            room.append(row.strip, row.name);
            steps(row);

            const which = function (event) { return Array.from(row.strip.children).findIndex(function (item) { return item.contains(event.target); }); };
            context.on(row.strip, 'scroll', function () { row.turn(function () { if (!row.keys) turn(row); }); }, { passive: true });
            context.on(row.strip, 'pointerover', function (event) { if (event.pointerType === 'mouse' && !row.drags && which(event) >= 0) front(row, which(event), false); });
            context.on(row.strip, 'focusin', function (event) { row.keys = event.target.matches(':focus-visible'); if (row.keys) front(row, which(event), true); });
            context.on(row.strip, 'focusout', function () { row.keys = false; });
            drag(row);
        }

        /** A mouse has no finger to move the row with. So 2 arrows stand beside the number of films. */
        function steps(row) {
            const buttons = [-1, 1].map(function (way) {
                const button = make('button', 'lunara-scale-step');
                button.type = 'button';
                button.dataset.step = way;
                button.setAttribute('aria-label', root.dataset[way < 0 ? 'back' : 'on']);
                context.on(button, 'click', function () { row.strip.scrollBy({ left: way * row.strip.clientWidth * 0.8, behavior: calm.matches ? 'instant' : 'smooth' }); });
                return button;
            });
            const ends = function () {
                const way = row.strip.scrollWidth - row.strip.clientWidth;
                buttons[0].disabled = row.strip.scrollLeft < 4;
                buttons[1].disabled = row.strip.scrollLeft > way - 4;
                buttons.forEach(function (button) { button.hidden = way < 5; });
            };
            row.box.querySelector('.lunara-scale-count').append(buttons[0], buttons[1]);
            context.on(row.strip, 'scroll', function () { row.ends(ends); }, { passive: true });
            context.observe(new ResizeObserver(ends)).observe(row.strip);
        }

        /** A mouse pulls the row, as a finger does. */
        function drag(row) {
            let from = null;
            context.on(row.strip, 'pointerdown', function (event) {
                if (event.pointerType === 'mouse' && !event.button) from = { x: event.clientX, at: row.strip.scrollLeft };
            });
            context.on(window, 'pointermove', function (event) {
                if (!from) return;
                if (Math.abs(event.clientX - from.x) > 5) row.drags = true;
                if (row.drags) row.strip.scrollLeft = from.at - (event.clientX - from.x);
            });
            context.on(window, 'pointerup', function () { from = null; context.timeout(function () { row.drags = false; }, 0); });
            context.on(row.strip, 'click', function (event) { if (row.drags) event.preventDefault(); }, true); // A pull is not a click.
        }

        /* The score */

        function pick(score) {
            const row = rows.find(function (one) { return one.score === score; });
            if (!row || row === on) return;
            on = row;
            control.style.setProperty('--score', score);
            field.value = score;
            field.setAttribute('aria-valuetext', row.box.querySelector('h3').textContent.replace(/\s+/g, ' ').trim());
            rows.forEach(function (one) { one.box.classList.toggle('is-on', one === row); });
            fill(row);
            if (!row.films) return;
            window.clearTimeout(wait);
            if (!row.films.length) wait = context.timeout(function () { light(null); }, 110);
            else if (row.front < 0) front(row, 0, false);
            else wait = context.timeout(function () { light(row.films[row.front]); }, 110);
        }

        /** The address names the score, so somebody can send it, and the way back from a review finds it. */
        function keep() {
            if (window.location.hash !== '#' + on.id) window.history.replaceState(window.history.state, '', '#' + on.id);
        }

        const point = function (event) {
            const box = control.getBoundingClientRect();
            return clamp(Math.ceil((event.clientX - box.left) / box.width * 10) / 2, 0, 5);
        };
        context.on(control, 'pointerdown', function (event) {
            if (event.button) return;
            held = { x: event.clientX, slides: event.pointerType === 'mouse' };
            control.setPointerCapture(event.pointerId);
        });
        context.on(control, 'pointermove', function (event) {
            if (held && !held.slides) held.slides = Math.abs(event.clientX - held.x) > 5; // Until then it can be a finger that scrolls.
            if (held ? held.slides : event.pointerType === 'mouse') pick(point(event));
        });
        context.on(control, 'pointercancel', function () { held = null; });
        context.on(control, 'pointerup', function () { if (held && held.slides) keep(); held = null; });
        context.on(control, 'click', function (event) { pick(point(event)); keep(); });
        context.on(field, 'input', function () { pick(Number(field.value)); keep(); });

        /** A link to one score opens it, and brings the scale to the screen: /editorial-policy/#score-4-5 */
        function open(stay) {
            const row = rows.find(function (one) { return '#' + one.id === window.location.hash; });
            if (!row) return;
            pick(row.score);
            if (stay) return;
            const go = function () { root.scrollIntoView({ behavior: 'instant' }); };
            let moved = false;
            ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach(function (type) { context.on(window, type, function () { moved = true; }, { passive: true, once: true }); });
            go();
            // The letters and the pictures of a new page can still move it.
            context.frame(go);
            document.fonts.ready.then(function () { if (!moved && !context.signal.aborted) go(); });
        }

        function measure() { root.style.setProperty('--stage-top', under() + 'px'); }

        stars.setAttribute('aria-hidden', 'true');
        field.type = 'range';
        field.min = 0;
        field.max = 5;
        field.step = 0.5;
        field.setAttribute('aria-labelledby', 'lunara-scale-title');
        control.append(stars, make('span', 'lunara-scale-hand'), field);
        list.before(control);
        // One score at a time stands on the page, so the browser can not go to the others.
        rows.forEach(function (row) { row.box.removeAttribute('id'); });
        root.classList.add('is-live');
        measure();
        pick(5);
        open(/back|reload/.test((window.performance.getEntriesByType('navigation')[0] || {}).type)); // The browser goes back to the place of the reader.
        context.on(window, 'hashchange', function () { open(); });
        context.on(window, 'resize', function () { soon(measure); });
        context.on(wide, 'change', function () { if (on.strip) turn(on); });

        // The films come when the reader comes near.
        if (!root.dataset.lunaraScale) return;
        const seen = context.observe(new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            seen.disconnect();
            window.fetch(root.dataset.lunaraScale, { signal: context.signal }).then(function (answer) { return answer.json(); }).then(function (answer) {
                const row = on;
                data = answer;
                on = null;
                pick(row.score);
            }).catch(function () { /* The names of the films stay. */ });
        }, { rootMargin: '150% 0px' }));
        seen.observe(root);
    }

    window.LunaraApp.register('scenes', function (page, context) {
        page.querySelectorAll('[data-lunara-scenes]').forEach(function (root) { mountScenes(root, context); });
        page.querySelectorAll('[data-lunara-scale]').forEach(function (root) { mountScale(root, context); });
    });
}());
