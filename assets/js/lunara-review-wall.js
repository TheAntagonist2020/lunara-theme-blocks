/*
 * The Review Wall: every published review as one small poster on a canvas, in
 * columns by score or by release year, or newest first.
 *
 * The page prints one picture with all the small posters. The list of the
 * reviews arrives when the Wall comes near the screen; the posters then leave
 * that picture and move into their columns. A finger, a mouse or the arrow keys
 * pick a poster and the card shows its review. A second tap, a click or Enter
 * opens it.
 *
 * Everything on the canvas is also words: the card, the line under the Wall and
 * a spoken line for the arrow keys. What a reader has seen stays in this
 * browser. Without the list, the card and the links work as they were printed.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const STORE = 'lunara-seen';
    const REST = 170;    // A poster that is picked for this long is one the reader looks at.
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function ease(t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(2 - 2 * t, 3) / 2; }
    function plain(text) { return text.normalize('NFD').replace(/[\u0300-\u036f'’.]/g, '').toLowerCase(); }
    function starText(score) { return (Math.floor(score) || '') + (score % 1 ? '½' : ''); }

    /** The films this reader has seen, by film. A private window keeps them for as long as the page. */
    function readSeen() {
        try {
            const list = JSON.parse(window.localStorage.getItem(STORE));
            return new Set(Array.isArray(list) ? list : []);
        } catch (error) { return new Set(); }
    }
    function writeSeen(seen) {
        try { window.localStorage.setItem(STORE, JSON.stringify(Array.from(seen))); } catch (error) { /* See readSeen. */ }
    }

    function mount(root, context) {
        const part = function (name) { return root.querySelector('.lunara-review-wall-' + name); };
        const stage = part('stage'), canvas = part('canvas'), sheet = part('sheet'), card = part('card');
        const frame = part('poster'), film = part('film'), facts = part('facts'), score = part('score'), take = part('take');
        const seenButton = part('seen'), read = part('read'), say = part('say'), spoken = part('spoken');
        const orders = part('order'), search = part('find'), names = part('names');
        const brush = canvas.getContext('2d');
        if (!brush) return;

        let cell = [1, 1, 1], tmdb = '', reviews = [], films = 0;
        let width = 0, height = 0, ratio = 1, colours = {}, font = 'sans-serif';
        let big = 1, letter = 13, foot = 44; // What grows with the stage, the size of the words, and the room for two lines of them.
        let from, to, now, delay, light;     // One number for each review.
        let order = orders.querySelector('[aria-pressed="true"]').dataset.order, found = null, labels = [], words = 0;
        let seen = readSeen();
        let picked = -1, rested = -1, resting = 0, settling = 0;
        const sharp = new Map();             // Sharp posters that have arrived, by review.
        let fine = null, finer = '';         // A sheet with more pixels than the printed one, and the address of the large one until then.
        let lens = null, finger = null;      // The large poster on the canvas, and where a finger holds it.
        let started = 0, lasting = 0, longest = 0, last = 0, running = 0;
        let arrived = false;

        /* ---- Where each poster stands --------------------------------- */

        function put(i, x, y, w) { to.x[i] = x; to.y[i] = y; to.w[i] = w; to.a[i] = 1; }

        /** A search leaves only its matches on the Wall. Without a match, all posters stay, in the dark. */
        function shown(i) { return !found || !found.size || found.has(i); }

        function indexes(test) {
            const list = [];
            reviews.forEach(function (review, i) { if (shown(i) && test(review)) list.push(i); });
            return list;
        }

        /** The corner that the card covers. */
        function covered() {
            return { right: card.offsetLeft + card.offsetWidth + 10, bottom: card.offsetTop + card.offsetHeight + 8 };
        }

        function scoreGroups() {
            const low = Math.min.apply(null, reviews.map(function (review) { return review.score || 5; }));
            const groups = [];
            for (let value = low; value <= 5; value += 0.5) {
                const items = indexes(function (review) { return review.score === value; });
                items.sort(function (a, b) { return reviews[a].year - reviews[b].year; });
                if (items.length) groups.push({ label: starText(value) + '★', items: items });
            }
            return groups;
        }

        /**
         * The newest three years, the rest of their decade, each decade, and all
         * that is older than 1990. A search with few years gets one column for each.
         */
        function yearGroups() {
            const groups = [];
            const add = function (first, end, label) {
                const items = indexes(function (review) { return review.year >= first && review.year <= end; });
                items.sort(function (a, b) { return reviews[a].score - reviews[b].score; });
                if (items.length) groups.unshift({ label: label, items: items });
            };
            const years = Array.from(new Set(indexes(function (review) { return review.year; }).map(function (i) { return reviews[i].year; }))).sort();
            if (found && found.size && years.length * 42 * big < width) {
                years.reverse().forEach(function (year) { add(year, year, String(year)); });
                return groups;
            }
            let end = Math.max.apply(null, reviews.map(function (review) { return review.year; }));
            for (let k = 0; k < 3; k++, end--) add(end, end, String(end));
            while (end >= 1990) {
                const first = end - end % 10;
                add(first, end, end % 10 === 9 ? first + 's' : first === end ? String(end) : first + '–' + String(end % 100).padStart(2, '0'));
                end = first - 1;
            }
            add(1, end, 'Pre-' + (end + 1));
            return groups;
        }

        /** Columns that grow from the floor, with the largest posters that fit beside and under the card. */
        function columns(groups) {
            const corner = covered();
            const between = width < 600 ? 5 : 12 * big;
            brush.font = '600 ' + letter + 'px ' + font;
            groups.forEach(function (group) {
                group.wide = Math.max(brush.measureText(group.label).width, brush.measureText(String(group.items.length)).width);
            });
            let plan = null;
            for (let w = width < 600 ? 72 : 116 * big; w >= 5 && !plan; w -= 0.25) plan = tryColumns(groups, w, between, corner);
            if (!plan) return;
            const spare = groups.length > 1 ? Math.min((width - plan.width) / (groups.length - 1), found ? 48 * big : width) : 0;
            const start = (width - plan.width - spare * (groups.length - 1)) / 2;
            groups.forEach(function (group, g) {
                const column = plan.columns[g];
                const left = start + column.x + g * spare;
                const inset = (column.width - (column.across * (plan.w + 1) - 1)) / 2;
                group.items.forEach(function (i, k) {
                    put(i, left + inset + (k % column.across) * (plan.w + 1), height - foot - (Math.floor(k / column.across) + 1) * (plan.w * 1.5 + 1), plan.w);
                });
                labels.push({ x: left + column.width / 2, text: group.label, count: group.items.length });
            });
        }

        function tryColumns(groups, w, between, corner) {
            const list = [];
            let x = 0;
            for (const group of groups) {
                const roof = x < corner.right ? corner.bottom : 2;
                const lines = Math.floor((height - foot - roof) / (w * 1.5 + 1));
                if (lines < 1) return null;
                const across = Math.max(1, Math.ceil(group.items.length / lines));
                const column = { x: x, across: across, width: Math.max(group.wide, across * (w + 1) - 1) };
                list.push(column);
                x += column.width + between;
                if (x - between > width) return null;
            }
            return { w: w, columns: list, width: x - between };
        }

        /** Rows from the newest review to the oldest, around the card. */
        function rows() {
            const corner = covered();
            const items = indexes(function () { return true; });
            for (let across = Math.ceil(width / (120 * big)); across < 90; across++) {
                const step = (width + 1) / across, line = (step - 1) * 1.5 + 1;
                const skip = Math.ceil(corner.right / step);
                const top = across - skip < 2 ? corner.bottom : 2;
                const start = function (y) { return y < corner.bottom ? skip : 0; };
                let room = 0;
                for (let y = top; y + line <= height; y += line) room += across - start(y);
                if (room < items.length) continue;
                for (let k = 0, y = top; k < items.length; y += line) {
                    for (let c = start(y); c < across && k < items.length; c++) put(items[k++], c * step, y, step - 1);
                }
                return;
            }
        }

        /** Send every poster to its place; 0 puts it there at once. */
        function arrange(time) {
            if (!reviews.length || !width || !height) return;
            ['x', 'y', 'w', 'a'].forEach(function (key) { from[key].set(now[key]); });
            to.a.fill(0);
            labels = [];
            if (order === 'newest') rows(); else columns(order === 'year' ? yearGroups() : scoreGroups());
            const all = indexes(function () { return true; }).filter(function (i) { return to.a[i]; });
            const need = all.length ? to.w[all[0]] * ratio / cell[0] : 0;
            // Posters that are larger than those on the first sheet: many of them come on the fine sheet, a few come one by one.
            const few = need > 1.25 && all.length <= (need > 2.5 ? 80 : 12) ? all : [];
            if (need > 1.25 && !few.length) { refine(finer); finer = ''; }
            lasting = calm.matches || document.hidden ? 0 : time;
            longest = 0;
            words = 0;
            started = performance.now();
            reviews.forEach(function (review, i) {
                if (!to.a[i]) ['x', 'y', 'w'].forEach(function (key) { to[key][i] = from[key][i]; });
                delay[i] = lasting ? to.x[i] / width * lasting * 0.6 : 0;
                longest = Math.max(longest, delay[i]);
            });
            run();
            window.clearTimeout(settling);
            settling = context.timeout(function () { few.forEach(function (i) { sharpen(i, to.w[i]); }); }, lasting + longest + 80);
        }

        /* ---- Drawing --------------------------------------------------- */

        function run() { if (!running) running = window.requestAnimationFrame(tick); }

        function tick(time) {
            running = 0;
            const spent = Math.max(0, time - started);
            const passed = calm.matches ? 1000 : Math.min(60, time - last || 16);
            let busy = spent < lasting + longest;
            last = time;
            for (let i = 0; i < reviews.length; i++) {
                const p = busy ? ease(clamp((spent - delay[i]) / lasting, 0, 1)) : 1;
                for (const key of ['x', 'y', 'w', 'a']) now[key][i] = from[key][i] + (to[key][i] - from[key][i]) * p;
                const goal = found && !found.size ? 0.12 : 1;
                light[i] += (goal - light[i]) * (1 - Math.exp(-passed / 70));
                if (Math.abs(goal - light[i]) > 0.01) busy = true; else light[i] = goal;
            }
            words = busy && lasting ? clamp((spent - lasting * 0.5) / 400, 0, 1) : 1;
            if (picked >= 0 && moveLens(passed)) busy = true;
            paint();
            if (busy) run();
        }

        /** The large poster follows the picked one, and stands above a finger. */
        function moveLens(passed) {
            const w = clamp(to.w[picked] * 2.3, 48, Math.max(84 * big, to.w[picked] * 1.25)), h = w * 1.5;
            const x = now.x[picked] + now.w[picked] / 2, y = now.y[picked] + now.w[picked] * 0.75;
            const goal = {
                x: clamp(x - w / 2, 3, width - w - 3),
                y: clamp(finger ? finger.y - h - 34 : y - h / 2, 3, height - h - (labels.length ? foot : 3)),
                w: w
            };
            const corner = covered();
            if (goal.x < corner.right && goal.y < corner.bottom) {
                if (corner.right - goal.x < corner.bottom - goal.y && corner.right + w < width) goal.x = corner.right;
                else goal.y = corner.bottom;
            }
            if (!lens) lens = { x: x - now.w[picked] / 2, y: y - now.w[picked] * 0.75, w: now.w[picked] };
            const p = 1 - Math.exp(-passed / 45);
            let far = 0;
            for (const key in goal) {
                lens[key] += (goal[key] - lens[key]) * p;
                far = Math.max(far, Math.abs(goal[key] - lens[key]));
            }
            if (far > 0.3) return true;
            lens = goal;
            return false;
        }

        function snap(value) { return Math.round(value * ratio) / ratio; }

        /** Draw one poster from the best sheet that is here; false when none holds it. */
        function fromSheet(on, i, x, y, w, h) {
            const picture = fine || sheet, place = reviews[i].place;
            if (place < 0 || !picture || !picture.naturalWidth) return false;
            const wide = picture.naturalWidth / cell[2], tall = wide * cell[1] / cell[0];
            on.drawImage(picture, place % cell[2] * wide, Math.floor(place / cell[2]) * tall, wide, tall, x, y, w, h);
            return true;
        }

        /** One poster: a sharp one when it shows large, else from the sheet, or the first letter of the film. */
        function poster(i, x, y, w, alpha) {
            brush.globalAlpha = alpha;
            x = snap(x); y = snap(y);
            if (w * ratio > cell[0] * 1.25 && sharp.has(i)) {
                brush.drawImage(sharp.get(i), x, y, snap(w), snap(w * 1.5));
                return;
            }
            if (fromSheet(brush, i, x, y, snap(w), snap(w * 1.5))) return;
            brush.fillStyle = colours.raised;
            brush.fillRect(x, y, snap(w), snap(w * 1.5));
            brush.fillStyle = colours.gold;
            brush.font = '600 ' + w * 0.6 + 'px ' + font;
            brush.textAlign = 'center';
            brush.fillText(reviews[i].film.charAt(0), x + w / 2, y + w * 0.96);
        }

        function edge(x, y, w, line) {
            brush.strokeStyle = colours.gold;
            brush.lineWidth = line;
            brush.strokeRect(x + line / 2, y + line / 2, w - line, w * 1.5 - line);
        }

        function paint() {
            brush.setTransform(ratio, 0, 0, ratio, 0, 0);
            brush.clearRect(0, 0, width + 1, height + 1); // The canvas can end in the middle of a pixel.
            brush.imageSmoothingQuality = 'high';
            for (let i = 0; i < reviews.length; i++) {
                const alpha = now.a[i] * light[i];
                if (alpha < 0.01) continue;
                poster(i, now.x[i], now.y[i], now.w[i], alpha);
                if (seen.has(reviews[i].key)) edge(snap(now.x[i]), snap(now.y[i]), snap(now.w[i]), now.w[i] < 20 ? 1.5 : 2.5);
            }
            brush.globalAlpha = 1;
            if (lens && arrived && to.a[picked] && !(found && !found.size)) lift();
            brush.textAlign = 'center';
            brush.globalAlpha = words;
            labels.forEach(function (label) {
                brush.font = '600 ' + letter + 'px ' + font;
                brush.fillStyle = colours.ink;
                brush.fillText(label.text, label.x, height - foot * 0.55);
                brush.font = '400 ' + letter + 'px ' + font;
                brush.fillStyle = colours.muted;
                brush.fillText(label.count, label.x, height - foot * 0.14);
            });
            brush.globalAlpha = 1;
        }

        /** The large poster. Its shadow falls on the posters behind it; a canvas counts a shadow in its own pixels. */
        function lift() {
            brush.shadowColor = 'rgba(0, 0, 0, .7)';
            brush.shadowBlur = lens.w * 0.3 * ratio;
            brush.shadowOffsetY = lens.w * 0.1 * ratio;
            brush.fillStyle = colours.ground;
            brush.fillRect(lens.x - 3, lens.y - 3, lens.w + 6, lens.w * 1.5 + 6);
            brush.shadowColor = 'transparent';
            poster(picked, lens.x, lens.y, lens.w, 1);
            edge(lens.x - 2, lens.y - 2, lens.w + 4, 2);
        }

        function measure() {
            const box = canvas.getBoundingClientRect();
            if (!box.width || !box.height) return;
            const style = function (element) { return window.getComputedStyle(element); };
            colours = { ground: style(root).backgroundColor, raised: style(frame).backgroundColor, ink: style(film).color, muted: style(say).color, gold: style(read).borderTopColor };
            font = style(say).fontFamily;
            ratio = Math.min(3, window.devicePixelRatio || 1);
            width = box.width;
            height = box.height;
            big = clamp(Math.min(width / 1400, height / 620), 1, 2.6);
            letter = Math.round(13 + (big - 1) * 7);
            foot = Math.round(letter * 3.4);
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
        }

        /* ---- The card and the words ------------------------------------ */

        function stars(value) {
            const line = document.createElement('span');
            line.className = 'lunara-stars';
            line.setAttribute('role', 'img');
            line.setAttribute('aria-label', starText(value).replace('½', '.5').replace(/^\./, '0.') + ' out of 5 stars');
            line.textContent = '★'.repeat(Math.floor(value)) + (value % 1 ? '½' : '');
            return line;
        }

        /** Show a review on the card. `known`: the page already printed this one. */
        function pick(i, known) {
            if (i < 0 || i === picked) return;
            const review = reviews[i];
            picked = i;
            if (!known) {
                film.textContent = review.film;
                facts.textContent = [review.year || '', review.director].filter(Boolean).join(' · ');
                score.replaceChildren.apply(score, review.score ? [stars(review.score)] : []);
                take.textContent = review.take;
                read.href = review.url;
                frame.replaceChildren(sharp.get(i) || small(i));
            }
            seenButton.setAttribute('aria-pressed', String(seen.has(review.key)));
            window.clearTimeout(resting);
            resting = context.timeout(function () {
                rested = i;
                sharpen(i, frame.offsetWidth, function (picture) { if (picked === i && !known) frame.append(picture); });
            }, REST);
            run();
        }

        /** The small poster for the card, which has it at once. */
        function small(i) {
            const picture = document.createElement('canvas');
            picture.width = cell[0] * 2;
            picture.height = cell[1] * 2;
            fromSheet(picture.getContext('2d'), i, 0, 0, picture.width, picture.height);
            return picture;
        }

        /** Fetch a sharp poster for a place that is `wide` pixels wide. */
        function sharpen(i, wide, done) {
            const review = reviews[i], need = wide * ratio, size = need > 420 ? 500 : need > 200 ? 342 : 185;
            const ready = function (picture) { if (done) done(picture); run(); };
            if (sharp.has(i) && Number(sharp.get(i).dataset.width) >= size) { ready(sharp.get(i)); return; }
            if (!review.poster) return;
            const picture = new Image();
            picture.alt = '';
            picture.dataset.width = size;
            picture.src = review.poster.charAt(0) === '/' ? tmdb + 'w' + size + review.poster : review.poster;
            picture.decode().then(function () {
                if (context.signal.aborted) return;
                sharp.set(i, picture);
                if (sharp.size > 100) sharp.delete(sharp.keys().next().value);
                ready(picture);
            }, function () { /* The small poster stays. */ });
        }

        /** Fetch a sheet with more pixels, unless the reader saves data. */
        function refine(address) {
            if (!address || (navigator.connection && navigator.connection.saveData)) return;
            const picture = new Image();
            picture.src = address;
            picture.decode().then(function () {
                if (context.signal.aborted || (fine && fine.naturalWidth > picture.naturalWidth)) return;
                fine = picture;
                run();
            }, function () { /* The sheet that is here stays. */ });
        }

        function average(list) {
            const values = list.map(function (i) { return reviews[i].score; }).filter(Boolean);
            return values.length ? (values.reduce(function (sum, value) { return sum + value; }, 0) / values.length).toFixed(1).replace('.0', '') : '';
        }

        function plural(count, one, many) { return count.toLocaleString('en-US') + ' ' + (count === 1 ? one : many); }

        /** The line under the Wall. */
        function tell() {
            if (!reviews.length) return;
            const marked = new Set(reviews.map(function (review) { return review.key; }).filter(function (key) { return seen.has(key); })).size;
            const best = marked && !found ? bestLeft() : -1;
            let text;
            if (found) {
                const mean = average(Array.from(found));
                text = !found.size ? 'No review matches. Try a film, a director or a year.' : plural(found.size, 'review matches.', 'reviews match.') + (mean && found.size > 1 ? ' Average score: ' + mean + ' of 5.' : '');
            } else if (marked) {
                text = 'You have seen ' + marked.toLocaleString('en-US') + ' of ' + plural(films, 'film', 'films') + '.' + (best >= 0 ? ' The best one left: ' : ' That is all of them.');
            } else if (order === 'year') {
                const years = reviews.map(function (review) { return review.year; }).filter(Boolean);
                const without = reviews.length - years.length;
                text = 'From ' + Math.min.apply(null, years) + ' to ' + Math.max.apply(null, years) + ', with the best films on top.' + (without ? ' ' + plural(without, 'review has', 'reviews have') + ' no year yet.' : '');
            } else if (order === 'newest') {
                text = 'The newest review stands first.';
            } else {
                const without = indexes(function (review) { return !review.score; }).length;
                text = plural(indexes(function (review) { return review.score === 5; }).length, 'review has', 'reviews have') + ' 5 stars. Average score: ' + average(indexes(function () { return true; })) + ' of 5.' + (without ? ' ' + plural(without, 'review has', 'reviews have') + ' no score yet.' : '');
            }
            say.replaceChildren(text);
            if (best < 0) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'lunara-review-wall-next';
            button.textContent = reviews[best].film;
            button.addEventListener('click', function () { pick(best); });
            say.append(button);
        }

        /** The review with the highest score, of a film the reader has not marked. The newest one wins a tie. */
        function bestLeft() {
            let best = -1;
            reviews.forEach(function (review, i) {
                if (!seen.has(review.key) && (best < 0 || review.score > reviews[best].score)) best = i;
            });
            return best;
        }

        /** Every word must be in the film, the director or the year. */
        function find() {
            const terms = plain(search.value).split(/\s+/).filter(Boolean);
            if (names) names.querySelectorAll('button').forEach(function (button) {
                button.setAttribute('aria-pressed', String(terms.length > 0 && plain(button.dataset.find) === terms.join(' ')));
            });
            found = null;
            if (terms.length) found = new Set(indexes(function (review) {
                return terms.every(function (term) { return review.words.indexOf(term) >= 0; });
            }));
            if (found && found.size && !found.has(picked)) {
                pick(Array.from(found).reduce(function (best, i) { return reviews[i].score > reviews[best].score ? i : best; }));
            }
            tell();
            if (arrived) arrange(500);
        }

        /* ---- Hands ------------------------------------------------------ */

        function spot(event) {
            const box = canvas.getBoundingClientRect();
            return { x: event.clientX - box.left, y: event.clientY - box.top };
        }

        /** The poster nearest to a point; a mouse must be close to one. */
        function nearest(point, reach) {
            let best = -1, least = reach * reach;
            for (let i = 0; i < reviews.length; i++) {
                if (!to.a[i]) continue;
                const x = Math.max(to.x[i] - point.x, 0, point.x - to.x[i] - to.w[i]);
                const y = Math.max(to.y[i] - point.y, 0, point.y - to.y[i] - to.w[i] * 1.5);
                if (x * x + y * y < least) { least = x * x + y * y; best = i; }
            }
            return best;
        }

        function onLens(point) {
            return lens && point.x >= lens.x && point.x <= lens.x + lens.w && point.y >= lens.y && point.y <= lens.y + lens.w * 1.5;
        }

        function open(event) {
            read.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window, ctrlKey: event.ctrlKey, metaKey: event.metaKey, shiftKey: event.shiftKey }));
        }

        let press = null;

        function onDown(event) {
            if (!reviews.length || event.button) return;
            const point = spot(event);
            press = { x: point.x, y: point.y, mouse: event.pointerType === 'mouse', picked: onLens(point) };
            if (press.mouse) return;
            if (!press.picked) { finger = point; pick(nearest(point, Infinity)); run(); }
        }

        function onMove(event) {
            if (!reviews.length) return;
            const point = spot(event);
            if (event.pointerType === 'mouse') {
                const i = nearest(point, 14);
                canvas.style.cursor = i >= 0 ? 'pointer' : '';
                if (!onLens(point) || i !== picked) pick(i);
                return;
            }
            if (!press || (!finger && Math.hypot(point.x - press.x, point.y - press.y) < 7)) return;
            press.picked = false;
            finger = point;
            pick(nearest(point, Infinity));
            run();
        }

        function release() { finger = null; run(); }

        /** A mouse on its way to the buttons crosses other posters: go back to the one it rested on. */
        function onLeave(event) {
            if (event.pointerType === 'mouse' && rested >= 0) pick(rested);
        }

        function onClick(event) {
            const point = spot(event);
            if (press && (press.mouse ? nearest(point, 14) >= 0 || onLens(point) : press.picked)) open(event);
        }

        function onKey(event) {
            const way = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
            if (!reviews.length || event.altKey || event.ctrlKey || event.metaKey) return;
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(event); return; }
            if (!way) return;
            event.preventDefault();
            let best = -1, least = Infinity;
            for (let i = 0; i < reviews.length; i++) {
                if (i === picked || !to.a[i]) continue;
                const x = to.x[i] - to.x[picked], y = to.y[i] - to.y[picked];
                const along = x * way[0] + y * way[1], aside = Math.abs(x * way[1]) + Math.abs(y * way[0]);
                if (along > 0.5 && along + aside * 3 < least) { least = along + aside * 3; best = i; }
            }
            if (best < 0) return;
            pick(best);
            const review = reviews[best];
            spoken.textContent = [review.film, facts.textContent.replace(' · ', ', '), review.score ? starText(review.score) + ' of 5 stars' : '', seen.has(review.key) ? 'You have seen it' : ''].filter(Boolean).join('. ');
        }

        /* ---- Start ------------------------------------------------------ */

        /** The printed sheet. A phone got a smaller copy of it, so that the Wall starts sooner, and the whole one follows. */
        async function firstSheet() {
            if (!sheet) return;
            sheet.loading = 'eager';
            await sheet.decode().catch(function () { /* Letters stand in for the posters. */ });
            if (!context.signal.aborted && sheet.naturalWidth < sheet.getAttribute('width')) refine(sheet.src);
        }

        async function load() {
            try {
                const here = firstSheet();
                const answer = await fetch(root.dataset.lunaraReviewWall, { signal: context.signal });
                if (!answer.ok) throw new Error('No list of reviews.');
                const list = await answer.json();
                await here;
                if (!context.signal.aborted) start(list);
            } catch (error) {
                if (!context.signal.aborted) root.classList.add('is-printed');
            }
        }

        /** The stage has a new size, or the screen has other pixels. */
        function again() {
            measure();
            lens = null;
            if (arrived) arrange(0); else run();
        }

        function start(list) {
            cell = list.cell;
            tmdb = list.tmdb;
            finer = list.fine ? new URL(list.fine, new URL(root.dataset.lunaraReviewWall, document.baseURI)).href : '';
            reviews = list.reviews.map(function (row) {
                return { film: row[0], take: row[1], year: row[2], director: row[3], score: row[4], url: row[5], key: row[6], poster: row[7], place: row[8], words: plain(row[0] + ' ' + row[3] + ' ' + (row[2] || '')) };
            });
            films = new Set(reviews.map(function (review) { return review.key; })).size;
            const numbers = function () { return new Float32Array(reviews.length); };
            const places = function () { return { x: numbers(), y: numbers(), w: numbers(), a: numbers() }; };
            from = places(); to = places(); now = places();
            delay = numbers();
            light = numbers().fill(1);
            measure();
            // Each poster starts where the printed sheet shows it.
            const w = width / cell[2];
            const lines = sheet && sheet.naturalHeight ? sheet.naturalHeight / sheet.naturalWidth * cell[2] * cell[0] / cell[1] : 0;
            reviews.forEach(function (review, i) {
                const place = review.place >= 0 ? review.place : i;
                now.x[i] = place % cell[2] * w;
                now.y[i] = height - (lines - Math.floor(place / cell[2])) * w * 1.5;
                now.w[i] = w;
                now.a[i] = lines ? 0.34 : 0;
            });
            ['x', 'y', 'w', 'a'].forEach(function (key) { to[key].set(now[key]); });
            const printed = read.getAttribute('href');
            pick(Math.max(0, reviews.findIndex(function (review) { return review.url === printed; })), true);
            paint();
            root.classList.add('is-awake');
            root.classList.remove('is-printed');
            find();

            const watch = context.observe(new IntersectionObserver(function (entries) {
                if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
                watch.disconnect();
                arrived = true;
                arrange(900);
            }, { threshold: 0.3 }));
            watch.observe(stage);

            context.observe(new ResizeObserver(function () {
                const box = canvas.getBoundingClientRect();
                if (Math.abs(box.width - width) < 1 && Math.abs(box.height - height) < 1) return;
                again();
            })).observe(stage);
            // A window that moves to a screen with more pixels keeps its size.
            context.on(window, 'resize', function () { if (ratio !== Math.min(3, window.devicePixelRatio || 1)) again(); });
        }

        context.on(orders, 'click', function (event) {
            const button = event.target.closest('button');
            if (!button) return;
            order = button.dataset.order;
            orders.querySelectorAll('button').forEach(function (other) { other.setAttribute('aria-pressed', String(other === button)); });
            tell();
            arrange(700);
        });
        context.on(search, 'input', find);
        if (names) context.on(names, 'click', function (event) {
            const button = event.target.closest('button');
            if (!button) return;
            search.value = button.getAttribute('aria-pressed') === 'true' ? '' : button.dataset.find;
            find();
        });
        context.on(seenButton, 'click', function () {
            if (picked < 0) return;
            const key = reviews[picked].key;
            if (!seen.delete(key)) seen.add(key);
            writeSeen(seen);
            seenButton.setAttribute('aria-pressed', String(seen.has(key)));
            tell();
            run();
        });
        context.on(window, 'storage', function (event) {
            if (event.key !== STORE || !reviews.length) return;
            seen = readSeen();
            seenButton.setAttribute('aria-pressed', String(seen.has(reviews[picked].key)));
            tell();
            run();
        });
        context.on(canvas, 'pointerdown', onDown);
        context.on(canvas, 'pointermove', onMove);
        context.on(canvas, 'pointerup', release);
        context.on(canvas, 'pointercancel', function () { press = null; release(); });
        context.on(canvas, 'pointerleave', onLeave);
        context.on(canvas, 'click', onClick);
        context.on(canvas, 'keydown', onKey);
        context.on(card, 'click', open);
        context.cleanup(function () { window.cancelAnimationFrame(running); });

        const near = context.observe(new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            load();
        }, { rootMargin: '700px 0px' }));
        near.observe(stage);
    }

    window.LunaraApp.register('review-wall', function (page, context) {
        page.querySelectorAll('[data-lunara-review-wall]').forEach(function (root) { mount(root, context); });
    });
}());
