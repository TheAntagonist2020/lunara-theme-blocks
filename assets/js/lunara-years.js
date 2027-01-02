/*
 * The films of one year, of a category, a tag or a date as strips of their stills. The strip under the pointer
 * or the finger opens, and by itself the next one opens after some seconds. On the page of a year, a line with
 * the colors of all films leads to any other year.
 */
(function () {
    'use strict';

    const F = window.LunaraFrames;
    if (!F || F.Strips) return;
    const { make, clamp, mix } = F;

    /** The film that is open first: in the middle of those with the best score. As lunara_frames_middle(). */
    const middle = films => {
        const best = Math.max(...films.map(film => film.score)), good = films.filter(film => film.score === best);
        return good[Math.floor(good.length / 2)];
    };

    F.Strips = class {
        /**
         * @param {Element} box Place. The still that the server printed stays until the strips are here.
         * @param {function(Object)} tell Gets the film of the strip that opens.
         * @param {function(Object, Object)} open Gets the film of a tap on the open strip, and where it is.
         */
        constructor(box, tell, open, context) {
            this.box = box;
            this.tell = tell;
            this.open = open;
            this.films = [];
            this.at = .5; // The middle of the open strip. It follows `goal`.
            this.goal = 0;
            this.wide = 0;
            this.fold = 1; // 0: the open strip fills the place. 1: the others stand beside it.
            const paper = this.paper = make('canvas');
            this.pen = paper.getContext('2d');
            paper.tabIndex = 0;
            Object.entries({ role: 'slider', 'aria-label': 'Films of this page', 'aria-valuemin': 1 }).forEach(([key, value]) => paper.setAttribute(key, value));
            box.append(paper);
            this.listen();
            F.sized(box, () => this.size(), context);
            context.observe(new IntersectionObserver(all => { const back = this.seen === false; this.seen = all[all.length - 1].isIntersecting; if (this.seen && back) this.next(1800); }, { threshold: .3 })).observe(box);
            context.cleanup(() => { this.playing = false; window.clearTimeout(this.time); });
        }

        size() {
            const wide = this.box.clientWidth, high = this.box.clientHeight;
            if (!wide || (wide === this.wide && high === this.high)) return;
            this.wide = wide;
            this.high = high;
            this.scale = Math.min(wide < 700 ? 3 : 2, window.devicePixelRatio || 1);
            this.paper.width = Math.round(wide * this.scale);
            this.paper.height = Math.round(high * this.scale);
            this.touch();
        }

        /**
         * @param {Object[]} films Films.
         * @param {number}   way   From which side they come: 1 from the right, -1 from the left, 0 no movement.
         * @param {number}   at    The strip that is open first.
         */
        show(films, way = 0, at = -1) {
            if (this.films.length && way) { // The old strips leave on the other side.
                this.old = { films: this.films, at: this.at };
                this.way = way;
                this.move = 0;
                if (this.stop) this.stop();
                this.stop = F.run(this.quick ? 240 : 620, t => { this.move = F.swing(t); this.touch(); }, () => { this.old = null; this.touch(); });
            }
            this.films = films;
            this.paper.setAttribute('aria-valuemax', films.length);
            this.goal = -1;
            this.focus(at >= 0 ? at : films.indexOf(middle(films)), true);
        }

        /** The pictures of the strips, the nearest ones first. A strip as thin as a line takes its colors from the one picture of all stills. */
        async bring() {
            const { films, goal } = this, turn = this.turn = (this.turn || 0) + 1, far = this.widths()[1] < 12 ? 4 : films.length;
            const order = films.map((film, n) => n).filter(n => Math.abs(n - goal) <= far).sort((a, b) => Math.abs(a - goal) - Math.abs(b - goal));
            for (let k = 0; k < order.length && this.turn === turn; k += 6) await Promise.all(order.slice(k, k + 6).map(n => this.load(films[n])));
        }

        load(film) {
            film.loads = film.loads || F.picture(film.still, 480).then(image => { film.picture = image; this.touch(); }, () => { film.loads = null; });
            return film.loads;
        }

        focus(n, jump = false) {
            n = clamp(n, 0, this.films.length - 1);
            if (n === this.goal) return;
            this.goal = n;
            if (jump) this.at = n + .5;
            const film = this.film = this.films[n];
            this.paper.setAttribute('aria-valuenow', n + 1);
            this.paper.setAttribute('aria-valuetext', film.film);
            this.tell(film);
            this.fresh = 0;
            window.clearTimeout(this.wait);
            this.wait = window.setTimeout(() => { // It rests: the fine picture, and those beside it.
                this.bring();
                if (!film.fine) F.picture(film.still, F.enough(Math.max(this.box.clientWidth * .7, this.box.clientHeight * 16 / 9))).then(image => { film.fine = image; this.fresh = 0; this.touch(); }, () => {});
            }, jump && !this.quick ? 0 : 180);
            this.touch();
        }

        touch() {
            if (this.asked) return;
            this.asked = true;
            window.requestAnimationFrame(() => { this.asked = false; this.draw(); });
        }

        /** The width of the open strip and of each other one, in a place of this width. */
        widths(n = this.films.length, wide = this.wide) {
            if (n < 2) return [wide, 0];
            const open = mix(wide, Math.min(wide * (n < 3 ? .72 : this.wide < 700 ? .76 : .7), this.high * 16 / 9), this.fold);
            return [open, (wide - open) / (n - 1)];
        }

        row(films, at, from, wide) {
            const [open, small] = this.widths(films.length, wide);
            let x = from;
            films.forEach((film, k) => {
                const near = clamp(1 - Math.abs(k + .5 - at)), w = films.length > 1 ? small + (open - small) * near : wide;
                if (w > .2) this.strip(film, x, w, near);
                x += w;
            });
        }

        strip(film, x, w, near) {
            const { pen, high } = this, put = (image, wide, tall, left = 0, top = 0) => { // Around the point that has to stay in view
                const scale = Math.max(high / tall, w / wide), cut = w / scale, deep = high / scale;
                pen.drawImage(image, left + clamp(film.x * wide - cut / 2, 0, wide - cut), top + clamp(film.y * tall - deep / 2, 0, tall - deep), cut, deep, x, 0, w + .6, high);
            };
            const sheet = F.fine && F.fine.is ? F.fine : F.small, k = sheet === F.fine ? 2 : 1;
            if (film.picture) put(film.picture, film.picture.naturalWidth, film.picture.naturalHeight);
            else if (sheet && sheet.is && film.cell >= 0) put(sheet, F.cell[0] * k, F.cell[1] * k, film.cell % F.cell[2] * F.cell[0] * k, Math.floor(film.cell / F.cell[2]) * F.cell[1] * k);
            else { pen.fillStyle = '#' + film.k; pen.fillRect(x, 0, w + .6, high); }
            if (film.fine && film === this.film && near > .9) {
                this.fresh = Math.min(1, (this.fresh || 0) + .09);
                pen.globalAlpha = this.fresh;
                put(film.fine, film.fine.naturalWidth, film.fine.naturalHeight);
                pen.globalAlpha = 1;
                if (this.fresh < 1) this.touch();
            }
            if (near < 1 && this.films.length > 1) { pen.fillStyle = 'rgba(5,11,18,' + (.3 * (1 - near)).toFixed(3) + ')'; pen.fillRect(x, 0, w + .6, high); }
        }

        draw() {
            const { pen, scale, wide, high, films } = this;
            if (!wide || !films.length) return;
            const want = this.goal + .5, gap = want - this.at;
            this.at = Math.abs(gap) < .004 || F.quiet.matches ? want : this.at + gap * .17;
            pen.setTransform(scale, 0, 0, scale, 0, 0);
            pen.fillStyle = '#050b12';
            pen.fillRect(0, 0, wide, high);
            pen.imageSmoothingQuality = 'high';
            if (this.old) {
                const cut = wide * (1 - this.move), stays = this.way > 0 ? 0 : wide - cut, comes = this.way > 0 ? cut : 0;
                if (cut > .5) this.row(this.old.films, this.old.at, stays, cut);
                this.row(films, this.at, comes, wide - cut);
            } else this.row(films, this.at, 0, wide);
            if (this.at !== want) this.touch();
        }

        /** The first time: the still that the server printed gets narrow, and the others come beside it. */
        async unfold() {
            const { film, box } = this, still = box.firstElementChild;
            this.fold = 0;
            await Promise.race([this.load(film), F.rest(2500)]);
            box.classList.add('is-ready');
            if (!film.picture || this.film !== film) { this.fold = 1; this.touch(); return; }
            F.run(900, t => { this.fold = F.swing(t); this.touch(); }, () => still.remove());
        }

        play(on) {
            this.playing = on;
            if (on) this.next(1400); else window.clearTimeout(this.time);
        }

        next(ms = 2600) {
            window.clearTimeout(this.time);
            if (!this.playing || this.held) return;
            this.time = window.setTimeout(() => {
                if (document.hidden || !this.seen || !this.box.offsetParent || (F.isOpen && F.isOpen())) { this.next(1500); return; }
                if (this.films.length > 1) this.focus((this.goal + 1) % this.films.length);
                this.next();
            }, ms);
        }

        listen() {
            const { paper } = this, place = event => { const box = paper.getBoundingClientRect(); return Math.floor(clamp((event.clientX - box.left) / box.width, 0, .9999) * this.films.length); };
            const hold = () => { this.held = true; window.clearTimeout(this.time); }, free = ms => { this.held = false; this.next(ms); };
            let grip = null;
            paper.addEventListener('pointermove', event => {
                if (event.pointerType === 'mouse') { hold(); this.focus(this.under(event)); return; } // The open one stays while the mouse is on it.
                if (!grip || (!grip.on && Math.abs(event.clientX - grip.x) < 6)) return;
                grip.on = true;
                hold();
                this.focus(place(event));
            });
            paper.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') free(4000); });
            paper.addEventListener('pointerdown', event => {
                grip = { x: event.clientX, y: event.clientY, on: false, mouse: event.pointerType === 'mouse' };
                if (!grip.mouse) try { paper.setPointerCapture(event.pointerId); } catch (error) { /* The finger is gone. */ }
            });
            const up = event => {
                const old = grip;
                grip = null;
                if (!old) return;
                if (event.type === 'pointerup' && !old.on && Math.abs(event.clientX - old.x) < 8 && Math.abs(event.clientY - old.y) < 8) {
                    const hit = this.under(event);
                    if (hit === this.goal || old.mouse) this.open(this.film, this.rect()); else { hold(); this.focus(hit); }
                }
                if (!old.mouse) free(6000);
            };
            paper.addEventListener('pointerup', up);
            paper.addEventListener('pointercancel', up);
            F.hand(paper);
            paper.addEventListener('keydown', event => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (!step && event.key !== 'Enter') return;
                event.preventDefault();
                hold();
                if (step) this.focus(this.goal + step); else this.open(this.film, this.rect());
            });
            paper.addEventListener('blur', () => free(3000));
        }

        /** The strip at a point of the page. */
        under(event) {
            const [open, small] = this.widths(), x = event.clientX - this.paper.getBoundingClientRect().left, from = this.goal * small;
            if (x < from) return Math.floor(x / small);
            return x < from + open ? this.goal : clamp(this.goal + 1 + Math.floor((x - from - open) / small), 0, this.films.length - 1);
        }

        rect() {
            const [open, small] = this.widths(), box = this.paper.getBoundingClientRect();
            return { left: box.left + this.goal * small, top: box.top, width: open, height: this.high };
        }
    };

    /** The words on the open strip: the same markup as lunara_frames_sight(). */
    F.caption = (box, film, open) => {
        const link = F.link('', film.url, 'cap'), words = make('span', 'sight-words');
        words.append(make('b', '', film.film), make('span', 'sight-take', film.take));
        link.append(F.stars(film.score), words);
        if (open) link.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey) return;
            event.preventDefault();
            open(film, link);
        });
        box.replaceChildren(link);
        Array.from(words.children).forEach((part, n) => F.fit(part, n ? .85 : .78, true));
    };

    /** The button that stops the movement. */
    const tour = strips => {
        const button = F.button('play', '', 'tour'), play = on => {
            strips.play(on);
            button.setAttribute('aria-pressed', String(on));
            button.setAttribute('aria-label', on ? 'Stop the movement' : 'Start the movement');
        };
        button.addEventListener('click', () => play(!strips.playing));
        play(!F.quiet.matches);
        return button;
    };

    /* ---- The page of a year ---- */

    class Years {
        constructor(page, context) {
            this.page = page;
            this.years = Object.keys(F.years).map(Number).filter(year => F.films.some(film => film.year === year));
            this.sets = this.years.map(year => F.colors.filter(film => film.year === year));
            const view = new F.View(page, context), open = (film, from) => view.open(film, from, this.sets[this.at]), side = F.find(page, 'year-side');
            this.view = view;
            this.wall = new F.Wall(page, F.find(page, 'wall'), (film, from, list) => view.open(film, from, list), context);
            this.unseen = page.querySelector('h1 .lunara-frames-unseen');
            this.name = document.title;
            this.count = F.find(page, 'year-count');
            this.doors = F.find(page, 'year-doors');
            this.digits = F.find(page, 'digits');
            this.roll(context);
            const steps = side.appendChild(make('div', 'steps'));
            this.buttons = [['back', 'The year before', -1], ['on', 'The next year', 1]].map(([icon, label, step]) => {
                const button = steps.appendChild(F.button(icon, label));
                button.addEventListener('click', () => this.go(this.at + step));
                return button;
            });
            this.slider(F.find(page, 'year-line'), context);
            const cap = F.find(page, 'cap-box');
            this.strips = new F.Strips(F.find(page, 'strips'), film => F.caption(cap, film, open), open, context);
            cap.after(tour(this.strips));
        }

        /** Each digit is a roll behind a window that is as high as the digits of this font. */
        roll(context) {
            const { digits } = this, year = digits.textContent;
            digits.setAttribute('aria-hidden', 'true');
            this.rolls = Array.from({ length: 4 }, (_, n) => {
                const roll = make('span', 'roll');
                for (let k = 0; k < 10; k++) roll.append(make('i', '', String(k)));
                roll.style.transform = 'translateY(' + -10 * year[n] + '%)';
                return roll;
            });
            digits.replaceChildren(...this.rolls.map(roll => { const box = make('span', 'digit'); box.append(roll); return box; }));
            this.cut();
            if (document.fonts) {
                document.fonts.ready.then(() => this.cut());
                context.on(document.fonts, 'loadingdone', () => this.cut());
            }
        }

        cut() {
            const pen = document.createElement('canvas').getContext('2d');
            pen.font = '500 200px ' + window.getComputedStyle(this.digits).fontFamily;
            const size = pen.measureText('0123456789'), middle = .5 + (size.fontBoundingBoxAscent - size.fontBoundingBoxDescent) / 400, top = middle - size.actualBoundingBoxAscent / 200, high = (size.actualBoundingBoxAscent + size.actualBoundingBoxDescent) / 200;
            if (!(high > .4 && high < 1.1)) return;
            this.digits.style.setProperty('--high', (high + .03).toFixed(3) + 'em');
            this.digits.style.setProperty('--top', (.015 - top).toFixed(3) + 'em');
        }

        /** @param {boolean} quick While a finger moves along the line. */
        go(at, quick = false) {
            at = clamp(at, 0, this.years.length - 1);
            if (at === this.at) { if (!quick) this.settle(); return; }
            const first = this.at === undefined, way = first ? 0 : Math.sign(at - this.at), year = this.years[at], films = this.sets[at], say = F.films_say(films.length);
            this.at = at;
            String(year).split('').forEach((digit, n) => { this.rolls[n].style.transform = 'translateY(' + -10 * digit + '%)'; });
            this.unseen.textContent = 'Reviews of films from ' + year;
            this.count.textContent = say;
            this.buttons[0].disabled = !at;
            this.buttons[1].disabled = at === this.years.length - 1;
            this.line.setAttribute('aria-valuenow', year);
            this.line.setAttribute('aria-valuetext', year + ', ' + say);
            this.strips.quick = quick;
            this.strips.show(films, way);
            const from = first ? at : this.lineAt;
            if (this.stop) this.stop();
            this.stop = F.run(quick ? 140 : 420, t => { this.lineAt = mix(from, at, F.ease(t)); this.paint(); });
            if (!quick) this.settle(first);
        }

        /** The finger rests: the wall, the address and the doors follow. */
        settle(first = false) {
            const films = this.sets[this.at], year = this.years[this.at], { wall } = this;
            window.clearTimeout(this.rest);
            this.rest = window.setTimeout(() => {
                wall.box.hidden = films.length < 6;
                wall.show(films.length < 6 ? [] : [{ name: '', films, size: films.length > 24 ? 2 : 3 }], !first);
                if (first) return;
                window.history.replaceState(window.history.state, '', F.years[year]);
                document.title = this.name.replace(/\b(?:19|20)\d\d\b/, year);
                this.lead();
            }, first ? 0 : 260);
        }

        /** The ways to the years beside this one. */
        lead() {
            this.doors.replaceChildren(...[this.at - 1, this.at + 1].filter(n => this.years[n]).map(n => {
                const film = middle(this.sets[n]), door = F.link('', F.years[this.years[n]], 'year-door'), words = make('span');
                F.crumb(door, film);
                F.picture(film.still, '50vw').then(image => {
                    image.style.setProperty('--x', film.x);
                    image.style.setProperty('--y', film.y);
                    door.prepend(image);
                }, () => {});
                words.append(make('b', '', String(this.years[n])));
                door.append(words);
                return door;
            }));
        }

        slider(old, context) {
            const { years } = this, line = this.line = make('div', 'year-line is-slider'), paper = this.paper = line.appendChild(make('canvas'));
            line.tabIndex = 0;
            Object.entries({ role: 'slider', 'aria-label': 'Year', 'aria-valuemin': years[0], 'aria-valuemax': years[years.length - 1] }).forEach(([key, value]) => line.setAttribute(key, value));
            line.append(make('span', 'line-from', String(years[0])), make('span', 'line-to', String(years[years.length - 1])));
            old.replaceWith(line);
            const place = event => { const box = paper.getBoundingClientRect(); return clamp(Math.floor((event.clientX - box.left) / box.width * years.length), 0, years.length - 1); };
            let held = false;
            line.addEventListener('pointerdown', event => {
                if (event.button) return;
                held = true;
                try { line.setPointerCapture(event.pointerId); } catch (error) { /* The finger is gone. */ }
                this.go(place(event), true);
            });
            line.addEventListener('pointermove', event => { if (held) this.go(place(event), true); });
            ['pointerup', 'pointercancel'].forEach(kind => line.addEventListener(kind, () => {
                if (!held) return;
                held = false;
                this.strips.quick = false;
                this.settle();
            }));
            F.hand(line);
            line.addEventListener('keydown', event => {
                const step = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1, PageUp: 5, PageDown: -5, Home: -99, End: 99 }[event.key];
                if (!step) return;
                event.preventDefault();
                this.go(this.at + step);
            });
            F.sized(line, () => { this.wide = 0; this.paint(); }, context);
        }

        /** Each year is a tower with the colors of its films. */
        paint() {
            const { paper, sets } = this, scale = Math.min(3, window.devicePixelRatio || 1), pen = paper.getContext('2d');
            if (!this.wide) {
                this.wide = paper.clientWidth;
                this.high = paper.clientHeight;
                paper.width = Math.round(this.wide * scale);
                paper.height = Math.round(this.high * scale);
            }
            const { wide, high } = this, open = Math.min(64, Math.max(18, wide * .05)), small = (wide - open) / sets.length, most = Math.max(...sets.map(films => films.length));
            if (!wide || this.lineAt === undefined) return;
            pen.setTransform(scale, 0, 0, scale, 0, 0);
            pen.clearRect(0, 0, wide, high);
            let x = 0;
            sets.forEach((films, k) => {
                const near = Math.max(0, 1 - Math.abs(k - this.lineAt)), w = small + open * near, each = high * (.16 + .84 * Math.sqrt(films.length / most)) / films.length, gap = small > 5 ? 1 : .5;
                pen.globalAlpha = .5 + .5 * near;
                films.forEach((film, i) => {
                    pen.fillStyle = F.vivid(film, 1.1, .26, 1.3);
                    pen.fillRect(x + gap, high - (i + 1) * each, w - 2 * gap, each + .4);
                });
                x += w;
            });
            pen.globalAlpha = 1;
        }
    }

    window.LunaraApp.register('frames-years', async (root, context) => {
        const page = root.querySelector('[data-lunara-frames="years"]');
        if (!page || !F.View) return;
        await F.load(page, true);
        if (context.signal.aborted) return;
        const start = Number(page.dataset.year), years = new Years(page, context), at = years.years.indexOf(start);
        if (at < 0) return;
        F.small.ready.then(() => years.strips.touch(), () => {});
        F.onfine = () => years.strips.touch();
        years.go(at);
        years.strips.unfold();
        const film = F.film.get((window.history.state || {}).lunaraFilm);
        if (film && film.year === start) years.view.open(film, null, years.sets[at], true);
    });

    /* ---- A category, a tag or a date: the strips of the entries on the page ---- */

    window.LunaraApp.register('frames-archive', (root, context) => {
        const page = root.querySelector('[data-lunara-frames="archive"]');
        if (!page) return;
        const films = Array.from(page.querySelectorAll('.lunara-frames-item[data-still]')).filter(item => item.dataset.still).map(item => {
            const { still, k, score } = item.dataset, spot = item.querySelector('img').style;
            return { still, k, score: Number(score), url: item.querySelector('a').href, film: item.querySelector('b').textContent, take: item.querySelector('i').textContent, x: Number(spot.getPropertyValue('--x')), y: Number(spot.getPropertyValue('--y')), cell: -1 };
        });
        const cap = F.find(page, 'cap-box'), strips = new F.Strips(F.find(page, 'strips'), film => F.caption(cap, film), film => { window.location.href = film.url; }, context), { pattern, at } = page.dataset;
        F.pattern = pattern;
        if (!at) cap.after(tour(strips)); // The first result of a search stays open.
        strips.show(films, 0, at ? Number(at) : Math.floor(films.length / 2));
        strips.unfold();
    });
})();
