/*
 * The page of a critic: a city where each review is one window. The sky behind it is the film of the window
 * under the pointer or the finger. By itself a light goes from film to film. The city and the wall below it
 * stand in one of 4 orders: score, year, director, color.
 */
(function () {
    'use strict';

    const F = window.LunaraFrames;
    if (!F || !F.Wall) return;
    const { make, clamp, mix } = F;

    /* ---- The towers for each order ---- */

    const SCORES = { 5: 'Five stars', 4.5: 'Four and a half stars', 4: 'Four stars', 3.5: 'Three and a half stars', 3: 'Three stars', 2.5: 'Two and a half stars', 2: 'Two stars', 1.5: 'One and a half stars', 1: 'One star', .5: 'Half a star' };
    const GOLD = { 5: '#e0c481', 4.5: '#c9a961', 4: '#8f7536', 3.5: '#6d592a', 3: '#524423', 2.5: '#3a3220', 2: '#2a2720', 1.5: '#1d2022', 1: '#141c24', .5: '#0f1d2e' }; // The better the score, the brighter.
    const TONES = ['#a8161c', '#1f5fb0', '#d9691c', '#1f7a80', '#6b43a8', '#3f7a35', '#8c2f39', '#2b5d8a', '#9a5a17', '#514a8f'];
    const family = by => { const all = by.split(' and ').map(name => name.split(' ').pop()); return all.length > 1 && all[0] === all[1] ? all[0] + 's' : all.join(' and '); };
    const GROUPS = {
        score: () => Object.keys(SCORES).map(Number).sort((a, b) => b - a).map(score => ({
            id: 's' + score, score, name: F.short(score), say: SCORES[score], ground: GOLD[score], light: score > 4, size: score > 4.5 ? 4 : score > 3.5 ? 3 : score > 2.5 ? 2 : 1,
            films: F.films.filter(film => film.score === score)
        })).filter(group => group.films.length),
        year: () => Array.from(new Set(F.films.map(film => film.year))).filter(Boolean).sort().map(year => ({ id: 'y' + year, name: String(year), say: String(year), size: 2, films: F.colors.filter(film => film.year === year) })),
        director: () => {
            const all = new Map();
            F.colors.forEach(film => all.set(film.by, [...(all.get(film.by) || []), film]));
            return Array.from(all).filter(([by, films]) => by && films.length > 3).sort((a, b) => b[1].length - a[1].length)
                .map(([by, films], n) => ({ id: 'd' + by, name: F.names(by), brief: family(by), say: by, size: 3, ground: TONES[n % TONES.length], films }));
        },
        color: () => [{ id: 'color', name: '', say: 'All colors', size: 3, films: F.colors }]
    };

    // Where the windows stand. A film is a field of 16:9, so the area of a tower is its number of films.
    const PLAN = {
        /** The same number of windows beside each other in each tower: the height tells the number. */
        even: (groups, W, H, gap, street) => {
            const most = Math.max(...groups.map(group => group.films.length)), slot = (W - street * (groups.length - 1)) / groups.length;
            let best = null;
            for (let k = 1; k < 13; k++) {
                const w = Math.min(slot / k - gap, (H / Math.ceil(most / k) - gap) * 16 / 9);
                if (!best || w > best.w * 1.12) best = { w, k };
            }
            return groups.map((group, n) => ({ k: best.k, w: best.w, x: n * (slot + street) + (slot - best.k * (best.w + gap) + gap) / 2 }));
        },
        /** As many windows beside each other as the height needs. */
        full: (groups, W, H, gap, street) => {
            for (let w = 90; w > 3; w -= .25) {
                const rows = Math.floor(H / (w * 9 / 16 + gap)), k = groups.map(group => Math.ceil(group.films.length / rows)), all = k.reduce((sum, n) => sum + n * (w + gap) - gap, 0) + street * (groups.length - 1);
                if (!rows || all > W) continue;
                if (groups.length === 1) return [{ k: k[0], w: (W + gap) / k[0] - gap, x: 0, rows }];
                const more = (W - all) / (groups.length - 1);
                let x = 0;
                return groups.map((group, n) => { const one = { k: k[n], w, x, rows }; x += k[n] * (w + gap) - gap + street + more; return one; });
            }
            return groups.map(() => ({ k: 1, w: 3, x: 0, rows: 99 }));
        }
    };

    class City {
        /**
         * @param {Element} box Place, with the film that the server chose.
         * @param {function(Object, Object)} open Gets the film of a tap, and where it is.
         * @param {boolean} back Whether the reader comes back to the page. Then the city stands there at once.
         */
        constructor(box, open, context, back) {
            this.box = box;
            this.open = open;
            this.enter = back ? 'cut' : 'rise';
            this.sky = F.find(box, 'sky');
            this.signs = F.find(box, 'signs');
            this.sight = F.find(box, 'sight');
            this.hint = make('p', 'city-hint', 'Each window is a film. ' + (F.touch.matches ? 'Slide across.' : 'Move across them.'));
            this.paper = make('canvas', 'city-paper');
            this.sky.after(this.hint, this.paper);
            this.pen = this.paper.getContext('2d');
            this.button = box.appendChild(F.button('play', '', 'tour'));
            this.button.addEventListener('click', () => this.play(!this.playing));
            this.sight.addEventListener('click', event => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || !this.film) return;
                event.preventDefault();
                this.open(this.film, this.sight);
            });
            this.tiles = F.films.map(() => ({ x: 0, y: 0, w: 0, h: 0, up: 0 }));
            this.paper.tabIndex = 0;
            this.paper.setAttribute('role', 'group');
            this.paper.setAttribute('aria-label', F.films_say(F.films.length) + '. Move with the arrow keys, open with Enter.');
            this.listen();
            F.small.ready.then(() => this.touch(), () => {});
            F.onfine = () => this.touch();
            F.sized(box, () => this.size(), context);
            context.observe(new IntersectionObserver(all => { const back = this.seen === false; this.seen = all[all.length - 1].isIntersecting; if (this.seen && back) this.next(1200); }, { threshold: .25 })).observe(this.paper);
            context.cleanup(() => { this.playing = false; window.clearTimeout(this.time); F.onfine = null; });
        }

        get narrow() { return this.wide < 700; }

        size() {
            const wide = Math.round(this.box.clientWidth), high = Math.round(this.sky.getBoundingClientRect().height);
            if (!wide || (wide === this.wide && high === this.high) || (this.wide && F.isOpen())) return;
            const first = !this.wide;
            this.wide = wide;
            this.high = high;
            const scale = this.scale = Math.min(wide < 700 ? 3 : 2, window.devicePixelRatio || 1);
            this.paper.width = Math.round(wide * scale);
            this.paper.height = Math.round(high * scale);
            this.paper.style.height = high + 'px';
            if (this.groups) this.place(first ? this.enter : 'cut');
        }

        /** Other towers: the windows fly to their new place. */
        show(groups, kind) {
            const first = !this.groups;
            this.groups = groups;
            this.kind = kind;
            if (this.wide) this.place(first ? this.enter : 'fly');
        }

        place(how) {
            const { wide, high, groups, kind, narrow } = this, edge = this.edge = parseFloat(window.getComputedStyle(this.box).scrollMarginLeft) || 0, side = Math.max(narrow ? 10 : Math.max(24, wide * .02), edge), W = wide - 2 * side, gap = this.gap = narrow ? 1 : wide > 1700 ? 2 : 1.5;
            const top = high * (kind === 'color' ? narrow ? .5 : .4 : narrow ? .66 : .62), street = W * { color: 0, year: .0022, score: .014, director: .018 }[kind];
            const where = PLAN[kind === 'score' || kind === 'director' ? 'even' : 'full'](groups, W, top, gap, street), to = [];
            this.towers = groups.map((group, n) => {
                const { x, w, k, rows } = where[n], h = w * 9 / 16;
                group.films.forEach((film, i) => {
                    const [column, row] = kind === 'color' ? [Math.floor(i / rows), i % rows] : [i % k, Math.floor(i / k)];
                    to[film.n] = { x: side + x + column * (w + gap), y: high - (row + 1) * (h + gap), w, h };
                });
                return { group, x: side + x, w: k * (w + gap) - gap, h: Math.ceil(group.films.length / k) * (h + gap) };
            });
            if (this.stop) this.stop();
            const from = this.tiles.map(tile => ({ ...tile })), goal = this.tiles.map((tile, n) => to[n] || { x: tile.x + tile.w / 2, y: high + 4, w: 0, h: 0 });
            this.words();
            if (how === 'cut') {
                this.tiles.forEach((tile, n) => Object.assign(tile, goal[n]));
                this.touch();
                return;
            }
            const rise = how === 'rise';
            if (rise) from.forEach((one, n) => Object.assign(one, goal[n], { y: high + 8 }));
            const late = goal.map((one, n) => rise ? .5 * one.x / wide + .22 * (1 - one.y / high) + .08 * Math.random() : .3 * Math.abs(one.x - from[n].x) / wide + .22 * Math.random());
            this.stop = F.run(rise ? 1500 : 1250, t => {
                goal.forEach((one, n) => {
                    const u = rise ? F.ease(clamp((t - late[n] * .7) / .44)) : F.swing(clamp((t - late[n] * .9) / .52)), a = from[n], tile = this.tiles[n];
                    ['x', 'y', 'w', 'h'].forEach(key => { tile[key] = mix(a[key], one[key], u); });
                    if (!rise) tile.y -= Math.sin(u * Math.PI) * high * .05;
                });
                this.touch();
            });
        }

        /** The names under the towers. */
        words() {
            const { kind, wide, towers, narrow, edge } = this, slot = (wide - 2 * edge) / towers.length, rows = kind !== 'director' ? 1 : slot < 34 ? 3 : slot < 92 ? 2 : 1, inside = x => clamp(x, edge + 21, wide - edge - 21);
            let last = -99;
            this.signs.className = 'lunara-frames-signs is-' + kind;
            this.signs.replaceChildren(...(kind === 'color' ? [] : towers).map((tower, n) => {
                const { group } = tower, middle = tower.x + tower.w / 2;
                if (kind === 'year') { // Only as many years as have room, and always the last one
                    const need = narrow ? 40 : 48, end = towers[towers.length - 1], here = inside(middle);
                    if (n !== towers.length - 1 && (here - last < need || inside(end.x + end.w / 2) - here < need)) return null;
                    last = here;
                }
                const button = make('button', 'sign');
                button.type = 'button';
                button.append(make('b', '', group.brief && wide < 1900 ? group.brief : group.name));
                if (kind === 'score' || (kind === 'director' && rows < 2)) button.append(make('span', '', narrow ? String(group.films.length) : F.films_say(group.films.length)));
                button.setAttribute('aria-label', group.say + ', ' + F.films_say(group.films.length));
                button.style.left = inside(middle) + 'px';
                if (kind !== 'year') button.style.width = (rows > 1 ? Math.min(slot * (rows - .04), 2 * (middle - edge), 2 * (wide - edge - middle)) : slot) + 'px'; // Never past the edge of the screen
                if (rows > 1) button.style.top = n % rows * (rows > 2 ? 17 : 22) + 'px';
                button.addEventListener('click', () => this.jump(group));
                return button;
            }).filter(Boolean));
            // The words on the film stand where the city is low.
            const left = kind === 'year', room = Math.min(wide * .46, 560), from = left ? 0 : wide - room, reach = left ? 480 : from + room;
            this.box.classList.toggle('is-left', left);
            this.box.style.setProperty('--low', Math.round(Math.max(0, ...towers.filter(tower => tower.x < reach && tower.x + tower.w > from).map(tower => tower.h))) + 'px');
        }

        touch() {
            if (this.asked) return;
            this.asked = true;
            window.requestAnimationFrame(() => { this.asked = false; this.draw(); });
        }

        /** One window: its still from the picture of all stills, or its color. */
        window(film, x, y, w, h, fine) {
            const { pen } = this, [cw, ch, columns] = F.cell, from = fine ? F.fine : F.small, k = fine ? 2 : 1;
            if (film.cell >= 0 && from.is) pen.drawImage(from, film.cell % columns * cw * k, Math.floor(film.cell / columns) * ch * k, cw * k, ch * k, x, y, w, h);
            else { pen.fillStyle = '#' + film.k; pen.fillRect(x, y, w, h); }
        }

        /** Where a window stands when it has the light: it comes forward and covers its neighbors. */
        front(tile, up = 1) {
            const more = 1 + up * (this.narrow ? 2.4 : 1.1), w = tile.w * more, h = tile.h * more;
            return { x: clamp(tile.x + tile.w / 2 - w / 2, 3, this.wide - w - 3), y: clamp(tile.y + tile.h / 2 - h / 2, 3, this.high - h - 3), w, h };
        }

        draw() {
            const { pen, scale, tiles, wide, high, gap } = this;
            if (!wide || !this.groups) return;
            const fine = Boolean(F.fine && F.fine.is), large = fine && tiles[0].w * scale > 60;
            pen.setTransform(scale, 0, 0, scale, 0, 0);
            pen.clearRect(0, 0, wide, high);
            pen.imageSmoothingQuality = 'high';
            let moves = false;
            const step = F.quiet.matches ? 1 : .14;
            tiles.forEach((tile, n) => {
                const on = this.film && this.film.n === n ? 1 : 0;
                if (tile.up !== on) {
                    tile.up += clamp(on - tile.up, -step, step);
                    if (Math.abs(tile.up - on) < .01) tile.up = on; else moves = true;
                }
                if (tile.w < 1 || tile.y > high || tile.up) return;
                pen.fillStyle = '#050b12';
                pen.fillRect(tile.x - gap, tile.y - gap, tile.w + gap * 2, tile.h + gap * 2);
                pen.globalAlpha = .84;
                this.window(F.films[n], tile.x, tile.y, tile.w, tile.h, large);
                pen.globalAlpha = 1;
            });
            tiles.forEach((tile, n) => { // The window with light comes forward.
                if (!tile.up || tile.w < 1) return;
                const { x, y, w, h } = this.front(tile, tile.up);
                pen.fillStyle = '#e0c481';
                pen.fillRect(x - 2, y - 2, w + 4, h + 4);
                this.window(F.films[n], x, y, w, h, fine);
            });
            if (moves) this.touch();
        }

        /** The film in the sky. */
        look(film, slow = false) {
            if (!film || film === this.film) return;
            this.film = film;
            this.touch();
            const face = make('div', 'face'), cam = face.appendChild(make('div', 'cut')).appendChild(make('div', 'cam')), sky = this.sky;
            cam.style.setProperty('--x', film.x);
            cam.style.setProperty('--y', film.y);
            F.crumb(cam.appendChild(make('i')), film);
            sky.append(face);
            F.glide(face, [{ opacity: .01 }, { opacity: 1 }], slow ? 900 : 180, 0, 'ease').then(() => { if (face.isConnected) while (sky.firstChild !== face) sky.firstChild.remove(); });
            const bring = (sizes, wait) => window.setTimeout(() => {
                if (this.film !== film) return;
                F.picture(film.still, sizes).then(image => { if (this.film === film) F.lay(cam, image); }).catch(() => {}); // The softer picture stays.
            }, wait);
            window.clearTimeout(this.soon);
            window.clearTimeout(this.later);
            this.soon = bring(768, slow ? 0 : 50);
            this.later = bring('(max-width: 700px) 120vw, 116vw', slow ? 120 : 320);
            this.say(film);
        }

        say(film) {
            const { sight } = this, bar = F.find(sight, 'sight-bar'), [name, take] = [sight.querySelector('b'), F.find(sight, 'sight-take')];
            sight.href = film.url;
            bar.style.background = 'linear-gradient(90deg,' + film.c.map((color, k, all) => '#' + color + ' ' + (k * 100 / all.length).toFixed(2) + '% ' + ((k + 1) * 100 / all.length).toFixed(2) + '%').join(',') + ')';
            F.find(sight, 'stars').replaceWith(F.stars(film.score));
            name.textContent = film.film;
            take.textContent = film.take;
            F.fit(name, .78, true);
            F.fit(take, .85, true);
        }

        /** The tour: a light goes from window to window. */
        play(on) {
            this.playing = on;
            this.button.setAttribute('aria-pressed', String(on));
            this.button.setAttribute('aria-label', on ? 'Stop the tour' : 'Start the tour');
            if (on) this.next(300); else window.clearTimeout(this.time);
        }

        next(ms = 4600) {
            window.clearTimeout(this.time);
            if (!this.playing) return;
            this.time = window.setTimeout(() => {
                if (this.held) return;
                if (document.hidden || !this.seen || F.isOpen()) { this.next(1500); return; }
                this.step = (this.step + 1) % this.tour.length;
                this.look(F.film.get(this.tour[this.step]), true);
                this.next();
            }, ms);
        }

        start(tour) {
            this.tour = tour;
            this.step = 0;
            this.film = F.film.get(tour[0]); // The server printed it.
            this.say(this.film);
            this.play(!F.quiet.matches);
            this.next(5200);
        }

        /** The window at a point, or the nearest one within `reach`. */
        find(x, y, reach) {
            let best = null, far = reach;
            this.tiles.forEach((tile, n) => {
                if (tile.w < 1) return;
                const away = Math.hypot(Math.max(tile.x - x, 0, x - tile.x - tile.w), Math.max(tile.y - y, 0, y - tile.y - tile.h));
                if (away < far) { far = away; best = F.films[n]; }
            });
            return best;
        }

        /** Is a finger on the window with the light? That one covers its neighbors, and a finger needs 44px. */
        lit(x, y) {
            if (!this.film) return false;
            const { x: left, y: top, w, h } = this.front(this.tiles[this.film.n]);
            return w > 1 && Math.abs(x - left - w / 2) < Math.max(22, w / 2) && Math.abs(y - top - h / 2) < Math.max(22, h / 2);
        }

        listen() {
            const { paper } = this, spot = event => { const box = paper.getBoundingClientRect(); return [event.clientX - box.left, event.clientY - box.top]; };
            const hold = () => {
                this.held = true;
                window.clearTimeout(this.time);
                if (!this.hint) return;
                const { hint } = this;
                this.hint = null;
                F.glide(hint, [{ opacity: 1 }, { opacity: 0 }], 260).then(() => hint.remove());
            };
            const free = ms => { this.held = false; this.next(ms); };
            let grip = null;
            paper.addEventListener('pointermove', event => {
                const [x, y] = spot(event);
                if (event.pointerType === 'mouse') {
                    const film = this.find(x, y, 7);
                    paper.style.cursor = film ? 'pointer' : '';
                    if (film) { hold(); this.look(film); }
                    return;
                }
                if (!grip || (!grip.on && Math.abs(x - grip.x) < 6)) return;
                grip.on = true;
                hold();
                this.look(this.find(x, y, 60));
            });
            paper.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') free(3200); });
            paper.addEventListener('pointerdown', event => {
                const [x, y] = spot(event);
                grip = { x, y, on: false, mouse: event.pointerType === 'mouse' };
                if (!grip.mouse) try { paper.setPointerCapture(event.pointerId); } catch (error) { /* The finger is gone. */ }
            });
            const up = event => {
                const old = grip;
                grip = null;
                if (!old) return;
                const [x, y] = spot(event), film = !old.mouse && this.lit(x, y) ? this.film : this.find(x, y, old.mouse ? 7 : 24);
                if (event.type === 'pointerup' && !old.on && film && Math.abs(x - old.x) < 8 && Math.abs(y - old.y) < 8) {
                    if (old.mouse || film === this.film) this.open(film, this.rect(film)); else { hold(); this.look(film); }
                }
                if (!old.mouse) free(7000);
            };
            paper.addEventListener('pointerup', up);
            paper.addEventListener('pointercancel', up);
            F.hand(paper);
            paper.addEventListener('keydown', event => {
                const now = this.film && this.tiles[this.film.n], way = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
                if (!now || (!way && event.key !== 'Enter')) return;
                event.preventDefault();
                if (!way) { this.open(this.film, this.rect(this.film)); return; }
                hold();
                let best = null, far = Infinity;
                this.tiles.forEach((tile, n) => { // The next window in this direction
                    const x = tile.x - now.x, y = tile.y - now.y, go = x * way[0] + y * way[1], away = go + 3 * (Math.abs(x * way[1]) + Math.abs(y * way[0]));
                    if (tile.w > 1 && go > 1 && away < far) { far = away; best = F.films[n]; }
                });
                this.look(best);
            });
            paper.addEventListener('blur', () => free(3000));
        }

        /** The film opens out of its window. */
        rect(film) {
            const tile = this.tiles[film.n], { x, y, w, h } = film === this.film ? this.front(tile) : tile, box = this.paper.getBoundingClientRect();
            return { left: box.left + x, top: box.top + y, width: w, height: h };
        }
    }

    /* ---- The page ---- */

    const KEEP = 'lunaraFramesByline'; // The order and the place, for the way back from a review.

    const mount = async (root, context) => {
        const page = root.querySelector('[data-lunara-frames="byline"]');
        if (!page) return;
        const tours = JSON.parse(page.dataset.tours), ways = F.find(page, 'ways'), box = F.find(page, 'wall'), pages = F.find(page, 'pages');
        await F.load(page);
        if (context.signal.aborted) return;
        let kept = {};
        try { kept = JSON.parse(window.sessionStorage.getItem(KEEP)) || {}; } catch (error) { /* A private window can keep nothing. */ }
        const entry = window.performance.getEntriesByType('navigation')[0], back = Boolean(entry) && entry.type !== 'navigate' && kept.at === window.location.pathname;
        const view = new F.View(page, context), city = new City(F.find(page, 'city'), (film, from) => view.open(film, from, wall.list), context, back);
        const wall = new F.Wall(page, box, (film, from, list) => view.open(film, from, list), context);
        let order = '';
        city.jump = group => { const chapter = wall.chapters.find(one => one.id === group.id); if (chapter) wall.to(chapter); };
        const choose = (kind, soft = true) => {
            order = kind;
            Array.from(ways.children).forEach(button => button.setAttribute('aria-pressed', String(button.value === kind)));
            const groups = GROUPS[kind]();
            if (city.tour) {
                city.tour = tours[kind] || tours.score;
                city.step = kind === 'director' ? 0 : -1;
                if (kind === 'director') city.look(F.film.get(city.tour[0]), true);
            }
            city.show(groups, kind);
            const known = new Set(groups.flatMap(group => group.films)), others = F.colors.filter(film => !known.has(film)), rest = { score: 'No score', year: 'No year' }[kind] || 'Everyone else';
            wall.show([...(kind === 'year' ? groups.slice().reverse() : groups), ...(others.length ? [{ id: 'more', name: rest, say: rest, size: 2, films: others }] : [])], soft);
        };
        if (pages) pages.hidden = true;
        choose(back && GROUPS[kept.order] ? kept.order : 'score', false);
        city.start(tours.score);
        ways.addEventListener('click', event => { const button = event.target.closest('button'); if (button && button.value !== order) choose(button.value); });
        page.classList.add('is-ready');
        context.on(window, 'pagehide', () => { try { window.sessionStorage.setItem(KEEP, JSON.stringify({ at: window.location.pathname, order, y: window.scrollY })); } catch (error) { /* The same. */ } });
        if (back) {
            window.scrollTo({ top: kept.y, behavior: 'instant' });
            const film = F.film.get((window.history.state || {}).lunaraFilm);
            if (film) view.open(film, null, wall.list, true);
        }
    };
    window.LunaraApp.register('frames-byline', mount);
})();
