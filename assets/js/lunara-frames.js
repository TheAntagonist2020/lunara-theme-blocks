/*
 * The parts that the pages with film stills share (inc/frames-pages.php, inc/oscar-facts.php): colors, movement,
 * pictures, words, the change from one still to the next, and the line with one color for each entry.
 *
 * Every page says the same without this script.
 */
(function () {
    'use strict';

    if (!window.LunaraApp || window.LunaraFrames) return;

    const F = window.LunaraFrames = {};
    const quiet = F.quiet = window.matchMedia('(prefers-reduced-motion: reduce)');
    const touch = F.touch = window.matchMedia('(hover: none)');
    const clamp = F.clamp = (n, low = 0, high = 1) => Math.min(high, Math.max(low, n));
    const mix = F.mix = (a, b, t) => a + (b - a) * t;

    /** An element. Its class gets the name of these pages in front, but not a state such as is-open. */
    const make = F.make = (tag, name = '', text = '') => {
        const part = document.createElement(tag);
        if (name) part.className = name.split(' ').map(one => one.startsWith('is-') ? one : 'lunara-frames-' + one).join(' ');
        if (text) part.textContent = text;
        return part;
    };
    F.find = (page, name) => page.querySelector('.lunara-frames-' + name);

    const ICONS = {
        back: '<path class="is-line" d="M15 4.5 7.5 12l7.5 7.5"/>',
        on: '<path class="is-line" d="M9 4.5 16.5 12 9 19.5"/>',
        close: '<path class="is-line" d="m5.5 5.5 13 13m0-13-13 13"/>',
        play: '<path class="is-play" d="M7 4.5v15l12-7.5z"/><path class="is-pause" d="M6.5 5h4v14h-4zM13.5 5h4v14h-4z"/>'
    };
    F.button = (icon, label, name = '') => {
        const button = make('button', name);
        button.type = 'button';
        button.setAttribute('aria-label', label);
        button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONS[icon] + '</svg>';
        return button;
    };

    /* ---- Colors, in OKLab: equal steps in it look equal. ---- */

    F.lab = hex => {
        const [r, g, b] = [0, 2, 4].map(at => parseInt(hex.slice(at, at + 2), 16) / 255).map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4);
        const l = Math.cbrt(.4122214708 * r + .5363325363 * g + .0514459929 * b), m = Math.cbrt(.2119034982 * r + .6806995451 * g + .1073969566 * b), s = Math.cbrt(.0883024619 * r + .2817188376 * g + .6299787005 * b);
        return [.2104542553 * l + .793617785 * m - .0040720468 * s, 1.9779984951 * l - 2.428592205 * m + .4505937099 * s, .0259040371 * l + .7827717662 * m - .808675766 * s];
    };
    F.css = ([L, a, b]) => {
        const l = (L + .3963377774 * a + .2158037573 * b) ** 3, m = (L - .1055613458 * a - .0638541728 * b) ** 3, s = (L - .0894841775 * a - 1.291485548 * b) ** 3;
        return 'rgb(' + [4.0767416621 * l - 3.3077115913 * m + .2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - .3413193965 * s, -.0041960863 * l - .7034186147 * m + 1.707614701 * s]
            .map(v => clamp(v)).map(v => Math.round(255 * (v <= .0031308 ? v * 12.92 : 1.055 * v ** (1 / 2.4) - .055))).join(',') + ')';
    };
    /** The key color of a still for a small field: lighter, and with more color. */
    F.vivid = (entry, more = 1.08, least = .2, color = 1.35) => {
        const [L, a, b] = entry.key || (entry.key = F.lab(entry.k));
        return F.css([clamp(L * more, least, .92), a * color, b * color]);
    };
    /** The ground of a still, and the words on it. inc/frames-colors.php chose them. */
    F.paint = (box, look) => {
        box.style.setProperty('--tone', '#' + look.tone);
        box.style.setProperty('--quiet', '#' + look.soft);
        box.classList.toggle('is-bright', Boolean(look.bright));
    };

    /* ---- Movement ---- */

    F.ease = t => 1 - (1 - t) ** 3;
    F.swing = t => t < .5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2;
    /** One movement in steps from 0 to 1. The answer stops it. */
    F.run = (ms, step, end) => {
        if (quiet.matches || document.hidden || !ms) { step(1); if (end) end(); return () => {}; }
        let id = 0;
        const start = performance.now();
        const tick = now => {
            const t = clamp((now - start) / ms);
            step(t);
            if (t < 1) id = window.requestAnimationFrame(tick); else if (end) end();
        };
        id = window.requestAnimationFrame(tick);
        return () => window.cancelAnimationFrame(id);
    };
    F.glide = (part, frames, ms, delay = 0, curve = 'cubic-bezier(.22,.8,.24,1)') => part.animate(frames, { duration: quiet.matches ? 0 : ms, delay: quiet.matches ? 0 : delay, easing: curve, fill: 'both' }).finished.catch(() => {});
    F.rest = ms => new Promise(done => window.setTimeout(done, ms));
    F.release = part => part.getAnimations().forEach(move => move.cancel());
    /**
     * Calls `act` with the next frame after a part got its size, and after each other size. At once, that work can
     * change a size again, and Safari warns. Some parts wait while a film covers the page, so they look again after it.
     */
    F.sized = (part, act, context) => {
        let id = 0;
        const soon = () => { window.cancelAnimationFrame(id); id = window.requestAnimationFrame(act); };
        context.observe(new ResizeObserver(soon)).observe(part);
        context.on(document, 'close', soon, true);
    };
    /**
     * A part that answers a finger by itself, before the browser makes a click of the tap. That click would go to what
     * stands below the finger then: a link of the view that has just come up.
     */
    F.hand = part => part.addEventListener('touchend', event => { if (event.cancelable) event.preventDefault(); }, { passive: false });
    /** To the top of the page, from far away at once. On the way only the reader can stop it: new words change the height of the page, and that must not. */
    F.top = () => {
        const soft = !quiet.matches && window.scrollY < window.innerHeight * 4;
        window.scrollTo({ top: 0, behavior: soft ? 'smooth' : 'instant' });
        if (!soft) return;
        const own = new AbortController(), late = window.setTimeout(() => { own.abort(); window.scrollTo({ top: 0, behavior: 'instant' }); }, 1200);
        ['touchstart', 'wheel', 'keydown'].forEach(kind => window.addEventListener(kind, () => { own.abort(); window.clearTimeout(late); }, { passive: true, signal: own.signal }));
    };

    /* ---- Pictures ---- */

    const WIDTHS = [480, 768, 1200, 1600, 2048]; // As in lunara_frames_image().
    F.address = (still, width) => (still[0] === '/' ? F.pattern.replace('{still}', still) : still).replace('{width}', width);
    /** An image that is ready to draw. `sizes` says how wide it will be. */
    F.picture = (still, sizes, alt = '') => {
        const image = new Image();
        image.alt = alt;
        image.decoding = 'async';
        image.draggable = false;
        if (typeof sizes === 'number') image.src = F.address(still, sizes);
        else {
            image.sizes = sizes;
            image.srcset = WIDTHS.map(width => F.address(still, width) + ' ' + width + 'w').join(', ');
        }
        return image.decode().then(() => image);
    };
    /** `sizes` of one part of a scene. A poster stands whole in the place of a still, so it is not half as wide. As in lunara_frames_image(). */
    F.wide = (cut, sizes) => cut.whole ? sizes.replace(/\d+(?=v[wh])/g, wide => Math.ceil(wide * .45)) : sizes;
    /** The width to ask for, when a canvas draws the still as wide as this. (The size of an image with `srcset` is not its size in pixels.) */
    F.enough = wide => WIDTHS.find(width => width >= wide * Math.min(1.8, window.devicePixelRatio || 1)) || WIDTHS.at(-1);
    /** Puts an image over what its place shows now. */
    F.lay = (place, image) => {
        place.append(image);
        return F.glide(image, [{ opacity: .01 }, { opacity: 1 }], 300, 0, 'ease').then(() => {
            if (image.isConnected) while (place.firstChild !== image) place.firstChild.remove();
            F.release(image);
        });
    };
    const sheet = address => {
        const image = new Image();
        image.src = address;
        image.ready = image.decode().then(() => { image.is = true; return image; });
        image.ready.catch(() => {});
        return image;
    };
    /** The still of a film from the one picture of all stills, as the ground of a box, until its own picture is here. */
    F.crumb = (box, film) => {
        const from = F.fine && F.fine.is ? F.fine : F.small, [, , columns] = F.cell || [0, 0, 1];
        box.style.backgroundColor = '#' + film.k;
        if (!from || !(film.cell >= 0)) return;
        box.style.backgroundImage = 'url("' + from.src + '")';
        box.style.backgroundSize = columns * 100 + '% ' + F.rows * 100 + '%';
        box.style.backgroundPosition = film.cell % columns / (columns - 1) * 100 + '% ' + Math.floor(film.cell / columns) / Math.max(1, F.rows - 1) * 100 + '%';
    };

    const read = address => window.fetch(address).then(answer => { if (!answer.ok) throw new Error(address); return answer.json(); });
    /**
     * The films of the page: `F.films` in the order of their scores, and `F.colors` in the order of their colors.
     * A phone takes the larger picture of all stills only when the page has to have it (`always`).
     */
    F.load = async (page, always = false) => {
        const { films, sheet: small, fine, who } = page.dataset;
        F.small = sheet(small);
        const data = await read(films);
        F.pattern = data.pattern;
        F.cell = data.cell;
        F.rows = data.rows;
        F.years = data.years;
        F.films = data.list.filter(film => film.still && (!who || film.who === Number(who)));
        F.films.forEach((film, n) => { film.n = n; });
        F.film = new Map(F.films.map(film => [film.id, film]));
        F.colors = F.films.slice().sort((a, b) => a.o - b.o);
        if (!(always || window.innerWidth > 900) || (navigator.connection || {}).saveData) return;
        F.small.ready.catch(() => {}).then(() => { F.fine = sheet(fine); if (F.onfine) F.fine.ready.then(F.onfine, () => {}); });
    };
    F.list = address => read(address).then(data => { F.pattern = data.pattern; return data.list; });

    /* ---- Words ---- */

    F.count = (n, one, more) => n + ' ' + (n === 1 ? one : more);
    F.films_say = n => F.count(n, 'film', 'films');
    F.short = score => (score % 1 ? (score > 1 ? Math.floor(score) : '') + '½' : score) + '★';
    /** Two of one family: Joel and Ethan Coen. */
    F.names = by => {
        const all = by.split(' and ').map(name => name.split(' '));
        return all.length === 2 && all[0].length > 1 && all[0].at(-1) === all[1].at(-1) ? all[0].slice(0, -1).join(' ') + ' and ' + all[1].join(' ') : by;
    };
    F.stars = score => {
        const box = make('span', 'stars'), star = 'M12 1.8l3.1 6.6 7.2.9-5.3 5 1.4 7.1L12 17.9l-6.4 3.5L7 14.3 1.7 9.3l7.2-.9z';
        if (!score) return box;
        box.setAttribute('role', 'img');
        box.setAttribute('aria-label', score + ' of 5 stars');
        box.innerHTML = Array.from({ length: 5 }, (_, n) => {
            const part = clamp(score - n);
            return '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="is-off" d="' + star + '"/>' + (part ? '<path d="' + star + '"' + (part < 1 ? ' style="clip-path:inset(0 50% 0 0)"' : '') + '/>' : '') + '</svg>';
        }).join('');
        return box;
    };
    F.link = (text, to, name = '') => { const link = make('a', name, text); link.href = to; return link; };
    /** Words that have to fit: the letters get smaller, down to `least` of their size. With `two`, longer words take 2 lines. */
    F.fit = (part, least = .74, two = false) => {
        part.style.fontSize = '';
        part.classList.remove('is-two');
        const room = part.clientWidth, need = part.scrollWidth;
        if (!room || need <= room) return;
        let size = parseFloat(window.getComputedStyle(part).fontSize) * Math.max(least, room / need * .99);
        const set = () => { part.style.fontSize = size.toFixed(2) + 'px'; };
        set();
        if (!two || part.scrollWidth <= room) return;
        part.classList.add('is-two');
        for (; size > 13 && part.offsetHeight > size * 2.6; set()) size *= .95;
    };
    /** Words that come one after the other. `parts` has pairs: a text, and whether it shines. */
    F.say = (box, parts, now) => {
        const words = [];
        box.replaceChildren(...parts.filter(([text]) => text).map(([text, shines]) => {
            const run = make(shines ? 'em' : 'span');
            text.split(/(\s+)/).forEach(piece => {
                if (!piece.trim()) run.append(piece);
                else words.push(run.appendChild(make('span', 'word', piece)));
            });
            return run;
        }));
        if (quiet.matches || now) return;
        const step = Math.min(26, 620 / words.length);
        words.forEach((word, n) => F.glide(word, [{ opacity: .01, transform: 'translateY(.5em)' }, { opacity: 1, transform: 'none' }], 460, 180 + n * step));
    };

    /** An entry for a scene: the still of one film. */
    F.entry = film => film.entry || (film.entry = { film, c: film.c || [film.k], alt: film.film + ', ' + film.year, cuts: [film], soon: true });

    /**
     * The place of one large still, or of 2 to 6 parts of stills beside each other. The next one comes behind a
     * curtain in its colors, or follows the finger.
     */
    F.Scene = class {
        /**
         * @param {Element} box   Place. It can hold the still that the server printed.
         * @param {string}  sizes How wide a still is on the page.
         * @param {function(Object, string)} tell Gets each new entry and how it comes.
         */
        constructor(box, sizes, tell) {
            this.box = box;
            this.sizes = sizes;
            this.tell = tell;
            this.list = [];
            this.at = -1;
            this.hold = make('div', 'scene-hold');
            this.shown = box.firstElementChild;
            if (this.shown) this.hold.append(this.shown);
            this.curtain = make('div', 'curtain');
            this.bars = Array.from({ length: 6 }, () => this.curtain.appendChild(make('i')));
            box.append(this.hold, this.curtain);
        }

        get now() { return this.list[this.at]; }

        /** The same markup as lunara_frames_face(). */
        face(entry) {
            const face = make('div', 'face');
            face.dataset.parts = entry.cuts.length;
            face.ready = Promise.all(entry.cuts.map(async (cut, n) => {
                const cam = face.appendChild(make('div', 'cut' + (cut.whole ? ' is-whole' : ''))).appendChild(make('div', 'cam')), alt = n ? '' : entry.alt;
                cam.style.setProperty('--x', cut.x);
                cam.style.setProperty('--y', cut.y);
                if (cut.whole) face.style.setProperty('--tone', '#' + (entry.fact || entry.film).tone); // It stands on its own color, also while a finger brings it.
                const fine = async () => { const image = await F.picture(cut.still, F.wide(cut, this.sizes(entry.cuts.length)), alt); if (face.isConnected || !entry.soon) await F.lay(cam, image); };
                if (!entry.soon) { await fine().catch(() => {}); return; }
                if (!cut.whole) F.crumb(cam.appendChild(make('i')), cut);
                await F.picture(cut.still, 768, alt).then(image => { F.lay(cam, image); }, () => {});
                F.rest(60).then(() => { if (this.now === entry) return fine(); }).catch(() => {});
            }));
            return face;
        }

        put(face) { this.hold.replaceChildren(face); this.shown = face; }

        set(list, at, how = 'cut') { this.list = list; return this.go(at, how); }

        /** @param {string} how `cut`, `peek` (while a finger moves along the line of colors) or `curtain`. */
        async go(at, how = 'curtain') {
            const n = this.list.length;
            if (!n) return;
            this.at = (at + n) % n;
            const entry = this.now, turn = this.turn = (this.turn || 0) + 1;
            this.tell(entry, how);
            if (how !== 'curtain' || quiet.matches || !this.shown) { this.put(this.face(entry)); return; }
            const color = k => '#' + entry.c[k % entry.c.length];
            if (this.closed) this.bars.forEach((bar, k) => { bar.style.background = color(k); });
            else {
                this.closed = this.bars.map((bar, k) => {
                    bar.style.background = color(k);
                    bar.style.transformOrigin = '0 0';
                    return F.glide(bar, [{ transform: 'scaleY(0)' }, { transform: 'scaleY(1.01)' }], 300, k * 34, 'cubic-bezier(.5,0,.3,1)');
                });
            }
            const face = this.face(entry);
            await Promise.all([...this.closed, Promise.race([face.ready, F.rest(1600)])]);
            if (this.turn !== turn) return; // A newer one takes the curtain.
            this.put(face);
            this.closed = null;
            await Promise.all(this.bars.map((bar, k) => {
                bar.style.transformOrigin = '0 100%';
                return F.glide(bar, [{ transform: 'scaleY(1.01)' }, { transform: 'scaleY(0)' }], 460, k * 40, 'cubic-bezier(.6,0,.2,1)');
            }));
        }

        /** A finger on the picture and on the words takes the still along. Up and down stays with the page. */
        follow(area) {
            let grip = null;
            area.addEventListener('pointerdown', event => {
                if (event.pointerType === 'mouse' || !event.isPrimary || this.busy || event.target.closest('a, button, [role=slider]')) return;
                grip = { x: event.clientX, y: event.clientY, time: event.timeStamp, id: event.pointerId };
            });
            area.addEventListener('pointermove', event => {
                if (!grip || event.pointerId !== grip.id) return;
                const x = event.clientX - grip.x, wide = this.box.clientWidth;
                if (!grip.on) {
                    if (Math.abs(x) < 8 || Math.abs(x) < Math.abs(event.clientY - grip.y) || this.list.length < 2) return;
                    grip.on = true;
                    try { area.setPointerCapture(grip.id); } catch (error) { /* The finger is gone. */ }
                }
                const side = x < 0 ? 1 : -1;
                if (grip.side !== side) {
                    if (grip.next) grip.next.remove();
                    grip.side = side;
                    grip.next = this.face(this.list[(this.at + side + this.list.length) % this.list.length]);
                    this.hold.append(grip.next);
                }
                grip.move = x;
                this.shown.style.transform = 'translateX(' + x + 'px)';
                grip.next.style.transform = 'translateX(' + (x + side * wide) + 'px)';
            });
            const up = async event => {
                const old = grip;
                grip = null;
                if (!old || !old.on) return;
                const wide = this.box.clientWidth, x = old.move, speed = Math.abs(x) / Math.max(1, event.timeStamp - old.time);
                const go = event.type === 'pointerup' && (Math.abs(x) > wide * .22 || (speed > .35 && Math.abs(x) > 24)), end = go ? -old.side * wide : 0;
                const face = this.shown, { next } = old, from = to => ({ transform: 'translateX(' + to + 'px)' });
                this.busy = true;
                this.turn = (this.turn || 0) + 1;
                if (go) {
                    this.at = (this.at + old.side + this.list.length) % this.list.length;
                    this.tell(this.now, 'swipe');
                }
                await Promise.all([F.glide(face, [from(x), from(end)], 300), F.glide(next, [from(x + old.side * wide), from(end + old.side * wide)], 300)]);
                [face, next].forEach(one => { F.release(one); one.style.transform = ''; });
                if (go) this.put(next); else next.remove();
                this.busy = false;
            };
            area.addEventListener('pointerup', up);
            area.addEventListener('pointercancel', up);
        }
    };

    /** A line with one color for each entry. The color of the entry that is shown is wide. */
    F.Cells = class {
        /** @param {function(number, boolean)} on Gets the entry under the finger, and whether the finger rests there. */
        constructor(box, name, on, context) {
            this.box = box;
            this.at = 0;
            this.list = [];
            box.tabIndex = 0;
            Object.entries({ role: 'slider', 'aria-label': name, 'aria-valuemin': 1 }).forEach(([key, value]) => box.setAttribute(key, value));
            this.paper = box.appendChild(make('canvas'));
            this.pen = this.paper.getContext('2d');
            const place = event => { const area = box.getBoundingClientRect(); return clamp(Math.floor((event.clientX - area.left) / area.width * this.list.length), 0, this.list.length - 1); };
            let held = false, last = -1;
            box.addEventListener('pointerdown', event => {
                if (event.button) return;
                held = true;
                try { box.setPointerCapture(event.pointerId); } catch (error) { /* The finger is gone. */ }
                last = place(event);
                on(last, false);
            });
            box.addEventListener('pointermove', event => {
                const n = held ? place(event) : last;
                if (n !== last) { last = n; on(n, false); }
            });
            ['pointerup', 'pointercancel'].forEach(kind => box.addEventListener(kind, () => { if (held) { held = false; on(last, true); } }));
            F.hand(box);
            box.addEventListener('keydown', event => {
                const step = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1 }[event.key], n = this.list.length;
                if (!step) return;
                event.preventDefault();
                event.stopPropagation();
                on((Number(box.getAttribute('aria-valuenow')) - 1 + step + n) % n, true);
            });
            F.sized(box, () => { this.wide = 0; this.draw(); }, context);
        }

        set(list) {
            this.list = list.map(entry => F.vivid(entry, 1.08, .42)); // A black and white film is silver here.
            this.box.setAttribute('aria-valuemax', list.length);
            this.wide = 0;
        }

        go(at, text, ms = 420) {
            this.box.setAttribute('aria-valuenow', at + 1);
            this.box.setAttribute('aria-valuetext', text);
            if (this.stop) this.stop();
            const from = this.at;
            if (Math.abs(from - at) > this.list.length / 2) { this.at = at; this.draw(); return; } // From the last one to the first one
            this.stop = F.run(ms, t => { this.at = mix(from, at, F.ease(t)); this.draw(); });
        }

        draw() {
            const n = this.list.length, scale = Math.min(3, window.devicePixelRatio || 1);
            if (!n) return;
            if (!this.wide) {
                this.wide = this.box.clientWidth;
                this.high = this.paper.clientHeight || 18;
                this.paper.width = Math.round(this.wide * scale);
                this.paper.height = Math.round(this.high * scale);
            }
            const { pen, wide, high } = this, open = Math.min(wide * .16, Math.max(46, wide / n * 2.2)), reach = Math.max(.6, n / 130);
            const near = this.list.map((color, k) => Math.exp(-(((k - this.at) / reach) ** 2))), sum = near.reduce((a, b) => a + b, 0);
            pen.setTransform(scale, 0, 0, scale, 0, 0);
            pen.clearRect(0, 0, wide, high);
            let x = 0;
            this.list.forEach((color, k) => {
                const mine = (wide - open) / n + open * near[k] / sum;
                pen.fillStyle = color;
                pen.fillRect(x, 0, mine + .5, high * (.5 + .5 * near[k]));
                x += mine;
            });
        }
    };
})();
