/*
 * The headlines of the Journal: which one the reader looks at. That headline is bright,
 * and its picture dissolves in. The last movement of the reader decides: a scroll, the
 * mouse, or the keyboard. In the list of all headlines the pictures come when the mouse
 * rests on a line, and the search answers with each letter.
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
        return function (picture) {
            const image = picture.querySelector('img');
            const rise = function () {
                if (next !== picture) return;
                high += 1;
                picture.style.zIndex = high;
                void picture.offsetWidth; // A picture that was not there until now starts from the dark.
                Array.from(screen.children).forEach(function (one) { one.classList.toggle('is-on', one === picture); });
            };
            next = picture;
            picture.classList.add('is-near');
            if (image) image.decode().then(rise, rise);
            else rise();
        };
    }

    /** The place where the screen starts: under a header that stays, and under the bar of WordPress. */
    function under() {
        return Math.round([document.querySelector('.lunara-header'), document.getElementById('wpadminbar')].reduce(function (low, box) {
            return box && window.getComputedStyle(box).position === 'fixed' ? Math.max(low, box.getBoundingClientRect().bottom) : low;
        }, 0));
    }

    function mountStage(root, context) {
        const screen = root.querySelector('.lunara-headlines-screen'), list = root.querySelector('.lunara-headlines-lists');
        const lines = Array.from(root.querySelectorAll('.lunara-headlines-line')), pictures = Array.from(screen.children);
        const threads = Array.from(root.querySelectorAll('.is-thread')), raise = theater(screen), soon = later(context);
        let on = 0, held = -1, top = 0, places = [], mouse = null, all = false;

        function show(k) {
            if (k === on) return;
            on = k;
            near(k);
            lines.forEach(function (line, i) { line.classList.toggle('is-on', i === k); });
            raise(pictures[k]);
            follow();
        }

        /** The line of a story is gold as far as the reader is. */
        function follow() {
            threads.forEach(function (thread) {
                const parts = Array.from(thread.children), last = parts.length - 1, at = lines.indexOf(parts[0]);
                const part = clamp(on - at, 0, last), low = places[at + part].top - places[at].top, high = places[at + last].bottom - places[at].top;
                thread.style.setProperty('--way', part === last ? 1 : (low / high).toFixed(4));
            });
        }

        /** The browser fetches a picture when it is in the page. So only the next ones are. */
        function near(k) {
            pictures.forEach(function (picture, i) { if (all || Math.abs(i - k) < 2) picture.classList.add('is-near'); });
        }

        function measure() {
            top = under();
            root.style.setProperty('--stage-top', top + 'px');
            const from = list.getBoundingClientRect().top;
            places = lines.map(function (line) {
                const box = line.getBoundingClientRect();
                return { top: box.top - from, middle: (box.top + box.bottom) / 2 - from, words: line.querySelector('.lunara-headlines-words').getBoundingClientRect().bottom - from, bottom: box.bottom - from };
            });
            read();
            follow();
        }

        /**
         * How much of a list went by a line at two thirds of the screen. At the start and at the end of a page there is
         * less way than that, so the turns use the way that is there.
         */
        function passed(box) {
            const page = document.documentElement.scrollHeight - window.innerHeight, at = window.innerHeight * 0.66, high = box.top + window.scrollY;
            const first = Math.min(at, high), last = Math.max(at - box.height, high - page);
            return first > last ? (first - box.top) / (first - last) : 0;
        }

        /**
         * The headline at the line where a reader reads. That line goes from the first headline to the last one while
         * the picture is on the screen, so each headline has its turn. Beside a long list the picture stands still from
         * the first turn to the last one. With large letters on a low screen, a headline can be gone before its turn ends:
         * then the next one is bright.
         */
        function read() {
            if (held >= 0) return show(held);
            const box = list.getBoundingClientRect(), frame = screen.getBoundingClientRect(), beside = Math.abs(frame.width - box.width) > 2 || frame.height > window.innerHeight * 0.6;
            const room = window.innerHeight - top, way = box.height - room;
            const part = beside && way > room * 0.6 ? (top - box.top) / way : passed(box);
            const line = places[0].middle + (places[places.length - 1].middle - places[0].middle) * clamp(part, 0, 1), gone = (beside ? top : frame.bottom) - box.top;
            let k = 0;
            places.forEach(function (place, i) { if (place.top <= line || places[i - 1].words < gone + 20) k = i; });
            show(k);
        }

        const index = function (event) { return lines.findIndex(function (line) { return line.contains(event.target); }); };

        context.on(window, 'scroll', function () { soon(read); }, { passive: true });
        // A page that scrolls under a mouse that rests gives the same event. Only a mouse that moves decides.
        context.on(list, 'pointermove', function (event) {
            const moved = mouse && (event.clientX !== mouse[0] || event.clientY !== mouse[1]);
            mouse = [event.clientX, event.clientY];
            if (event.pointerType !== 'mouse' || !moved) return;
            const k = index(event);
            if (k >= 0) show(k);
        });
        // The browser scrolls to the headline that gets the focus. That scroll does not decide, only one by hand does.
        context.on(list, 'focusin', function (event) {
            const k = index(event);
            if (k >= 0 && event.target.matches(':focus-visible')) show(held = k);
        });
        context.on(list, 'focusout', function () { held = -1; });
        ['wheel', 'touchmove', 'pointerdown', 'keydown'].forEach(function (type) {
            context.on(window, type, function (event) { if (event.key !== 'Tab' && event.key !== 'Shift') held = -1; }, { passive: true });
        });
        // The article opens with this picture, so it starts to come with the tap.
        context.on(list, 'click', function (event) {
            const k = index(event);
            if (k >= 0) show(k);
        });
        context.observe(new ResizeObserver(function () { soon(measure); })).observe(list);
        context.on(window, 'resize', function () { soon(measure); });

        // A mouse can go to any headline at once, so all pictures come when the page has time for them.
        if (window.matchMedia('(hover: hover)').matches && !(navigator.connection && navigator.connection.saveData)) {
            const seen = context.observe(new IntersectionObserver(function (entries) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
                seen.disconnect();
                context.timeout(function () { all = true; near(on); }, 600);
            }));
            seen.observe(root);
        }

        near(0);
        measure();
        root.classList.add('is-live');
    }

    /* ---- The list of all headlines ---- */

    /** The letters of a text without accents and apostrophes, and where each one starts and ends in the text. */
    function letters(text) {
        let plain = '';
        const places = [];
        Array.from(text).reduce(function (at, letter) {
            letter.normalize('NFD').replace(/[\u0300-\u036f’‘'“”"]/g, '').toLowerCase().split('').forEach(function (one) { plain += one; places.push([at, at + letter.length]); });
            return at + letter.length;
        }, 0);
        return { plain: plain, places: places };
    }

    /** Where the words of a search stand in a headline, each at the start of a word. Null when one is missing. */
    function find(line, words) {
        const marks = [];
        const all = words.every(function (word) {
            let at = -1, found = false;
            while ((at = line.plain.indexOf(word, at + 1)) >= 0) {
                if (at && /[\p{L}\p{N}]/u.test(line.plain[at - 1])) continue;
                marks.push([line.places[at][0], line.places[at + word.length - 1][1]]);
                found = true;
            }
            return found;
        });
        return all ? marks.sort(function (a, b) { return a[0] - b[0]; }) : null;
    }

    function mountIndex(root, context) {
        const screen = root.querySelector('.lunara-headlines-screen'), field = root.querySelector('input[type="search"]');
        const found = root.querySelector('.lunara-index-found'), says = found.querySelector('[role="status"]'), raise = theater(screen);
        const months = Array.from(root.querySelectorAll('.lunara-index-month')).map(function (month) {
            const count = month.querySelector('summary span');
            return { box: month, name: month.querySelector('h3').textContent, open: month.open, count: count, all: count.textContent, lines: Array.from(month.querySelectorAll('li')).map(function (line) {
                const words = line.querySelector('span');
                return Object.assign({ box: line, words: words, text: words.textContent, marked: false }, letters(words.textContent));
            }) };
        });
        const older = root.querySelector('.lunara-index-older'), wide = window.matchMedia('(min-aspect-ratio: 11/10) and (hover: hover)');
        const made = {}, once = later(context);
        let looks = null, wanted = '', wait = null, asked = '', here = false;

        /** The headline as it is, or with the letters of the search in gold. */
        function write(line, marks) {
            if (!marks.length && !line.marked) return;
            const parts = [];
            let at = 0;
            marks.forEach(function (mark) {
                if (mark[0] < at) return;
                const gold = document.createElement('mark');
                gold.textContent = line.text.slice(mark[0], mark[1]);
                parts.push(line.text.slice(at, mark[0]), gold);
                at = mark[1];
            });
            line.words.replaceChildren.apply(line.words, parts.concat([line.text.slice(at)]));
            line.marked = marks.length > 0;
        }

        function search() {
            const query = letters(field.value).plain.trim();
            field.defaultValue = field.value; // Safari empties the field of a page that comes back, and gives it this text.
            if (query === asked) return;
            if (!asked) months.forEach(function (month) { month.open = month.box.open; });
            // The keys of a phone take half of the screen. So with the first letter the field goes to the top, and the matches have room.
            const eye = window.visualViewport, keys = !asked && eye && eye.height * eye.scale < window.innerHeight * 0.75;
            const up = keys ? Math.max(0, field.getBoundingClientRect().top - Math.max(under(), eye.offsetTop) - 14) : 0;
            // A shorter list would move the page, and the field with it. So the list goes on to the end of the screen.
            root.style.minHeight = query ? Math.max(0, window.innerHeight - root.getBoundingClientRect().top + up) + 'px' : '';
            asked = query;
            const words = query.split(/\s+/).filter(Boolean);
            let count = 0;
            months.forEach(function (month) {
                let some = 0;
                month.lines.forEach(function (line) {
                    const marks = words.length ? find(line, words) : [];
                    line.box.hidden = !marks;
                    write(line, marks || []);
                    some += marks ? 1 : 0;
                });
                month.box.hidden = !some;
                month.box.open = words.length ? some > 0 : month.open;
                month.count.textContent = words.length ? some : month.all;
                count += some;
            });
            found.hidden = !words.length;
            says.textContent = !count ? says.dataset.none : count === 1 ? says.dataset.one : says.dataset.many.replace('%s', count);
            const way = window.lunaraWay || 'a', tell = window.lunaraTell || function () {};
            tell('search ' + query + ' up ' + Math.round(up));
            const go = function () {
                tell('before');
                if (way === 'd') { field.style.scrollMarginTop = '14px'; field.scrollIntoView({ block: 'start', behavior: 'instant' }); }
                else window.scrollBy({ top: up, behavior: 'instant' });
                tell('after');
                window.lunaraFollow();
            };
            if (up && (way === 'a' || way === 'd')) go();
            if (up && way === 'b') window.requestAnimationFrame(go);
            if (up && way === 'c') window.setTimeout(go, 80);
        }

        /** A reader who comes back finds the list as it was. The browser keeps the place, but not what is open there. */
        function keep() {
            const list = { words: field.value, older: !!older && older.open, months: months.filter(function (month) { return asked ? month.open : month.box.open; }).map(function (month) { return month.name; }) };
            try {
                window.history.replaceState(Object.assign({}, window.history.state, { lunaraHeadlines: list }), '');
            } catch (error) { /* Safari refuses it after 100 times in a short time. */ }
        }

        function kept() {
            const list = (window.history.state || {}).lunaraHeadlines;
            if (!list) return;
            if (older) older.open = list.older;
            months.forEach(function (month) { month.box.open = list.months.includes(month.name); });
            field.value = list.words;
        }

        /** The picture of a line comes from one file, and only for somebody who points at lines. */
        function look(id) {
            if (id === wanted) return;
            wanted = id;
            looks = looks || window.fetch(root.dataset.looks).then(function (answer) { return answer.ok ? answer.json() : {}; }).catch(function () { return {}; });
            looks.then(function (all) {
                if (id !== wanted || !all[id]) return;
                if (!made[id]) {
                    screen.insertAdjacentHTML('beforeend', all[id]);
                    made[id] = screen.lastElementChild;
                }
                raise(made[id]);
            });
        }

        const line = function (event) { return event.target.closest('[data-look]'); };

        kept();
        search();
        context.on(field, 'input', function () { search(); once(keep); });
        // Safari brings a field with the focus of the keys to the edge of the screen, and there the header lies on it.
        context.on(field, 'focus', function () {
            context.frame(function () {
                const far = under() - field.getBoundingClientRect().top;
                if (far > 0) window.scrollBy({ top: -far - 14, behavior: 'instant' });
            });
        });
        if (/^[efgh]$/.test(window.lunaraWay || '')) {
            const way = window.lunaraWay, top = function () { return field.getBoundingClientRect().top - Math.max(under(), document.documentElement.getBoundingClientRect().top + window.visualViewport.pageTop) - 14; };
            const go = function () { window.lunaraTell('before, up ' + Math.round(top())); window.scrollBy({ top: top(), behavior: way === 'h' ? 'smooth' : 'instant' }); window.lunaraTell('after'); window.lunaraFollow(); };
            let quiet = 0;
            field.addEventListener('focus', function () { if (/[eh]/.test(way)) go(); if (way === 'f') window.requestAnimationFrame(go); });
            window.visualViewport.addEventListener('resize', function () { if (way !== 'g' || document.activeElement !== field) return; window.clearTimeout(quiet); quiet = window.setTimeout(go, 80); });
        }
        context.on(root, 'toggle', function () { once(keep); }, true);
        if (root.dataset.looks) {
            // A mouse that crosses many lines, or a page that scrolls under it, asks for none of them. A line where it rests does.
            context.on(root, 'pointerover', function (event) {
                const at = line(event);
                window.clearTimeout(wait);
                if (at && wide.matches && event.pointerType === 'mouse') wait = context.timeout(function () { look(at.dataset.look); }, 90);
            });
            context.on(root, 'focusin', function (event) { const at = line(event); if (at && wide.matches && event.target.matches(':focus-visible')) look(at.dataset.look); });
            // Before that, the picture of the newest headline.
            const first = function () { if (here && wide.matches && !wanted) look(root.querySelector('[data-look]').dataset.look); };
            const seen = context.observe(new IntersectionObserver(function (entries) {
                here = entries.some(function (entry) { return entry.isIntersecting; });
                if (here) seen.disconnect();
                first();
            }, { rootMargin: '0px 0px -40% 0px' }));
            seen.observe(root);
            context.on(wide, 'change', first);
        }

        const soon = later(context), measure = function () { root.style.setProperty('--stage-top', under() + 'px'); };
        context.on(window, 'resize', function () { soon(measure); });
        measure();
    }

    window.LunaraApp.register('headlines', function (page, context) {
        page.querySelectorAll('[data-lunara-headlines]').forEach(function (root) { mountStage(root, context); });
        page.querySelectorAll('[data-lunara-index]').forEach(function (root) { mountIndex(root, context); });
    });
}());
