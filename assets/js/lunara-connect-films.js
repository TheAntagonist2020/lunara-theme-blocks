/*
 * Connect two films: a map of all films, the thread between two of them, and
 * the scroll that moves along it.
 *
 * The page prints one thread as words, and one picture with all the small
 * posters. The list of the films arrives when the section comes near the
 * screen; the posters then leave that picture and take their places on the map.
 *
 * The thread is the cheapest way through the links that the reviews make. PHP
 * finds the same one (inc/connect-films.php), so a shared address prints what
 * its sender saw. The map stands still while the words run past it, and the
 * words at the reader's eye decide where its camera stands. While the whole map
 * shows, a finger or a mouse pulls the thread to any film.
 *
 * The canvas shows nothing that is not also words. Without the list, the
 * printed thread stays as it is.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const ROOM = 372;     // The height of a full list of matches.
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const coarse = window.matchMedia('(pointer: coarse)');

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }
    function mix(a, b, t) { return a + (b - a) * t; }
    function ease(t) { return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(2 - 2 * t, 3) / 2; }
    function plain(text) { return text.normalize('NFD').replace(/[\u0300-\u036f'’.]/g, '').toLowerCase(); }
    function fill(text) {
        const values = arguments;
        return text.replace(/%(\d)\$s/g, function (all, n) { return values[n]; });
    }

    /*
     * A finger is on the glass, or was there a moment ago. What arrives by itself
     * waits for it: Safari on an iPhone gives up a tap when a link comes into
     * view during that tap.
     */
    let pressed = false, lifted = -1000;
    const passive = { capture: true, passive: true };
    document.addEventListener('pointerdown', function () { pressed = true; }, passive);
    ['pointerup', 'pointercancel'].forEach(function (type) {
        document.addEventListener(type, function () { pressed = false; lifted = performance.now(); }, passive);
    });
    function touched() { return pressed || performance.now() - lifted < 500; }

    /* ---- The web of the films, in the order of inc/connect-films.php ------- */

    /** Which films, people and years touch each other: node => [neighbour, cost, number of the link or -1]. */
    function weave(list) {
        const graph = new Map();
        const join = function (a, b, cost, link) {
            [[a, b], [b, a]].forEach(function (way) {
                if (!graph.has(way[0])) graph.set(way[0], []);
                graph.get(way[0]).push([way[1], cost, link]);
            });
        };
        list.links.forEach(function (link, number) { join(link[0], link[1], list.cost.link[link[2]] + (link[4] ? list.cost.secret : 0), number); });
        let node = list.films.length;
        list.people.forEach(function (person) {
            person[1].forEach(function (film) { join(film, node, list.cost.directed, -1); });
            person[2].forEach(function (film) { join(film, node, list.cost.named, -1); });
            node++;
        });
        for (let film = 0; film < list.reviewed; film++) {
            if (list.films[film][1]) join(film, node + list.films[film][1], list.cost.year, -1);
        }
        return graph;
    }

    /** The cheapest way from one film to all others: node => [the node before it, link]. */
    function reach(graph, from) {
        const best = new Map([[from, 0]]), back = new Map(), rows = [[from]];
        for (let cost = 0; cost < rows.length; cost++) {
            (rows[cost] || []).forEach(function (node) {
                if (best.get(node) !== cost) return;
                (graph.get(node) || []).forEach(function (edge) {
                    const total = cost + edge[1];
                    if (best.has(edge[0]) && total >= best.get(edge[0])) return;
                    best.set(edge[0], total);
                    back.set(edge[0], [node, edge[2]]);
                    (rows[total] = rows[total] || []).push(edge[0]);
                });
            });
        }
        return back;
    }

    /**
     * The steps from film to film: [film, next film, kind, number of the link or of the person].
     * Kinds: 0 to 2 a pairing, 3 a sentence, 4 one director, 5 one name, 6 one year.
     */
    function unwind(tree, from, to, list) {
        const steps = [];
        for (let film = to; film !== from;) {
            if (!tree.has(film)) return [];
            let before = tree.get(film)[0], link = tree.get(film)[1], kind = link < 0 ? 6 : list.links[link][2];
            if (before >= list.films.length) {
                const person = before - list.films.length;
                before = tree.get(before)[0];
                if (person < list.people.length) {
                    const directed = list.people[person][1];
                    link = person;
                    kind = directed.indexOf(before) >= 0 && directed.indexOf(film) >= 0 ? 4 : 5;
                }
            }
            steps.unshift([before, film, kind, link]);
            film = before;
        }
        return steps;
    }

    function mount(root, context) {
        const part = function (name) { return root.querySelector('.lunara-connect-films-' + name); };
        const inner = part('inner'), map = part('map'), canvas = part('canvas'), sheet = part('sheet');
        const thread = part('thread'), answer = part('answer'), stops = part('stops'), act = part('act');
        const share = part('share'), spoken = part('spoken');
        const says = JSON.parse(root.dataset.says);
        const brush = canvas.getContext('2d');
        if (!brush) return;

        let list = null, films = [], graph = null, trees = new Map(), alphabet = [];
        let from = -1, to = -1, route = [];  // The two films, and the steps between them.
        let pulled = null;                   // The thread that is being tried: its last film, its steps, and where the hand is.
        let noting = 0;                      // The change of the address that waits.
        const fields = {};

        let width = 0, height = 0, ratio = 1, colours = {}, font = 'sans-serif', serif = 'serif';
        let home = null;                     // The view of the whole map.
        let unit = 12, stage = 100;          // The width of a poster on the whole map, and of one that is on the stage.
        let thick = 1, letter = 14;          // Lines and words grow with the map.
        let X, Y, W, A;                      // What is on the canvas now: middle, width and light of each poster.
        let lit, wish, aside, down;          // How much a poster belongs to the thread, and how far it steps aside for another one.
        let wishAside, wishDown;
        let fine = null, finer = '';         // The sheet with more pixels, and its address until then.
        const sharp = new Map();             // Sharp posters that have arrived.
        let lens = null;

        let wide = false, stick = 0, start = 0, marks = [], lengths = [];   // Where the words stand on the page.
        let aim = 0, pos = 0;                // 0 the whole map, 1 the first step, … and the whole map again after the last one.
        let resting = false, spinning = 0;
        let born = 0, grown = false, spark = 0, last = 0, running = 0, visible = false;

        /* ---- The camera ------------------------------------------------- */

        // A view: scale, turn, and one point of the map (ax, ay) that stands at (sx, sy) on the canvas.
        function at(view, x, y) {
            const c = Math.cos(view.r) * view.s, n = Math.sin(view.r) * view.s;
            return [view.sx + (x - view.ax) * c - (y - view.ay) * n, view.sy + (x - view.ax) * n + (y - view.ay) * c];
        }

        /** The view of one step: its first film on the left, its second film on the right, and the thread level between them. */
        function onStage(step) {
            const a = films[step[0]], b = films[step[1]];
            const x = b.x - a.x, y = b.y - a.y;
            return { s: width * 0.5 / Math.max(1, Math.hypot(x, y)), r: -Math.atan2(y, x), ax: a.x, ay: a.y, sx: width * 0.25, sy: height / 2 };
        }

        /** Between two views, `film` keeps on the screen all the time. */
        function between(one, two, film, t) {
            const e = ease(t), p = at(one, film.x, film.y), q = at(two, film.x, film.y);
            let turn = (two.r - one.r) % (2 * Math.PI);
            if (turn > Math.PI) turn -= 2 * Math.PI;
            if (turn < -Math.PI) turn += 2 * Math.PI;
            return { s: Math.exp(mix(Math.log(one.s), Math.log(two.s), e)), r: one.r + turn * e, ax: film.x, ay: film.y, sx: mix(p[0], q[0], e), sy: mix(p[1], q[1], e) };
        }

        function viewAt(t, steps) {
            const k = Math.floor(t);
            if (!steps.length || t <= 0 || t >= steps.length + 1) return home;
            const one = k ? onStage(steps[k - 1]) : home;
            if (t === k) return one;
            return between(one, k < steps.length ? onStage(steps[k]) : home, films[k < steps.length ? steps[k][0] : steps[k - 1][1]], t - k);
        }

        /* ---- Drawing ---------------------------------------------------- */

        function run() { if (!running && visible) running = window.requestAnimationFrame(tick); }

        function tick(time) {
            running = 0;
            const passed = calm.matches ? 1000 : clamp(time - last, 1, 60);
            let busy = false;
            last = time;

            // The camera follows the reader, and never faster than an eye can.
            const goal = calm.matches ? Math.round(aim) : aim, gap = goal - pos;
            const most = Math.max(1.9, Math.abs(gap) * 2.4) * passed / 1000;
            pos = Math.abs(gap) < 0.002 || calm.matches ? goal : pos + clamp(gap * (1 - Math.exp(-passed / 110)), -most, most);
            if (pos !== goal) busy = true;
            // The words run: a mouse that rests on the map holds no film any more.
            if (pulled && pulled.hand && !pulled.hand.finger && !whole()) release();
            const steps = pulled ? pulled.steps : route;

            // The light runs along the thread, and each film that it reaches lights up.
            const spent = born ? time - born : 0;
            if (born && (calm.matches || spent > 1250)) grown = true; else if (born) busy = true;
            if (born && (calm.matches || spent > 700) && spark < steps.length) { spark = pulled || calm.matches ? steps.length : Math.min(steps.length, spark + passed / 190); busy = true; }
            wish.fill(0);
            if (born) steps.forEach(function (step, k) {
                if (spark >= k) wish[step[0]] = 1;
                if (spark >= k + 1) wish[step[1]] = 1;
            });
            const p = 1 - Math.exp(-passed / 75);
            for (let i = 0; i < films.length; i++) {
                if (lit[i] === wish[i] && !lit[i]) continue;
                lit[i] = Math.abs(wish[i] - lit[i]) < 0.01 ? wish[i] : mix(lit[i], wish[i], p);
                aside[i] = mix(aside[i], wishAside[i], p);
                down[i] = mix(down[i], wishDown[i], p);
                if (lit[i] !== wish[i] || Math.abs(aside[i] - wishAside[i]) + Math.abs(down[i] - wishDown[i]) > 0.3) busy = true;
            }
            sharp.forEach(function (picture) {
                if (picture.light < 1) { picture.light = calm.matches ? 1 : Math.min(1, picture.light + passed / 220); busy = true; }
            });
            if (moveLens(p)) busy = true;
            paint(time, steps);
            if (busy) run();
        }

        function paint(time, steps) {
            if (!home) return;
            const t = pulled ? 0 : pos, close = clamp(Math.min(t, steps.length + 1 - t), 0, 1), view = viewAt(t, steps);
            const c = Math.cos(view.r) * view.s, n = Math.sin(view.r) * view.s;
            const small = unit * mix(1, Math.min(2.1, view.s / home.s), close), near = new Map();
            steps.forEach(function (step, k) {
                const light = ease(Math.max(0, 1 - Math.abs(t - k - 1)));
                [step[0], step[1]].forEach(function (i) { near.set(i, Math.max(near.get(i) || 0, light)); });
            });
            const ends = steps.length ? [steps[0][0], steps[steps.length - 1][1]] : [];
            for (let i = 0; i < films.length; i++) {
                const film = films[i], x = film.x - view.ax, y = film.y - view.ay, on = near.get(i) || 0;
                X[i] = view.sx + x * c - y * n + aside[i] * lit[i] * (1 - close);
                Y[i] = view.sy + x * n + y * c + down[i] * lit[i] * (1 - close);
                W[i] = mix(mix(small * film.wide, litWidth(ends.indexOf(i) >= 0), lit[i]), stage, on);
                A[i] = mix(mix(0.62, 0.3, close), mix(mix(1, 0.6, close), 1, on), lit[i]);
                if (!grown) arrive(i, time);
            }

            brush.setTransform(ratio, 0, 0, ratio, 0, 0);
            brush.clearRect(0, 0, width + 1, height + 1); // The canvas can end in the middle of a pixel.
            brush.imageSmoothingQuality = 'high';
            brush.lineCap = 'round';
            const there = grown ? 1 : born ? clamp((time - born - 500) / 700, 0, 1) : 0;
            web(mix(0.3, 0.18, close) * there);
            for (let i = 0; i < films.length; i++) if (!lit[i]) poster(i, X[i], Y[i], W[i], A[i]);
            steps.forEach(function (step, k) { line(step, clamp(spark - k, 0, 1), Math.max(0, 1 - Math.abs(t - k - 1)), close); });
            films.map(function (film, i) { return i; }).filter(function (i) { return lit[i]; })
                .sort(function (a, b) { return W[a] - W[b]; })
                .forEach(function (i) { framed(i, X[i], Y[i], W[i], A[i], lit[i], near.get(i) || 0); });
            brush.globalAlpha = 1;
            if (close) shade(close);
            if (lens) framed(lens.film, lens.x, lens.y, lens.w, 1, 1, 1);
            if (ends.length && there && close < 1) names(steps, ends, (1 - close) * there);
        }

        /** While the camera is close, the map fades out toward the words. */
        function shade(close) {
            const deep = wide ? clamp(width * 0.09, 36, 200) : 30;
            const soft = wide ? brush.createLinearGradient(width - deep, 0, width, 0) : brush.createLinearGradient(0, height - deep, 0, height);
            soft.addColorStop(0, 'transparent');
            soft.addColorStop(1, colours.ground);
            brush.globalAlpha = close;
            brush.fillStyle = soft;
            brush.fillRect(wide ? width - deep : 0, wide ? 0 : height - deep, wide ? deep : width, wide ? height : deep);
            brush.globalAlpha = 1;
        }

        /** The width of a poster of the thread, on the whole map. */
        function litWidth(end) { return Math.max(end ? 28 : 21, unit * (end ? 2.3 : 1.75)); }

        /** On its way from the printed sheet to the map. */
        function arrive(i, time) {
            const film = films[i], p = born ? ease(clamp((time - born - film.wait) / 850, 0, 1)) : 0;
            X[i] = mix(film.fromX, X[i], p);
            Y[i] = mix(film.fromY, Y[i], p);
            W[i] = mix(film.fromW, W[i], p);
            A[i] = mix(film.place < 0 ? 0 : 0.34, A[i], p);
        }

        /** All links, as thin lines in the colour of their kind. */
        function web(alpha) {
            if (alpha < 0.01) return;
            brush.globalAlpha = alpha;
            brush.lineWidth = Math.max(1, thick * 0.7);
            colours.kinds.forEach(function (colour, kind) {
                brush.strokeStyle = colour;
                brush.beginPath();
                list.links.forEach(function (link) {
                    if (link[2] !== kind) return;
                    brush.moveTo(X[link[0]], Y[link[0]]);
                    brush.lineTo(X[link[1]], Y[link[1]]);
                });
                brush.stroke();
            });
        }

        function colourOf(kind) { return colours.kinds[Math.min(4, kind)]; }

        /** One step of the thread, as far as the light has come. */
        function line(step, done, near, close) {
            if (!done) return;
            const x = X[step[0]], y = Y[step[0]], endX = mix(x, X[step[1]], done), endY = mix(y, Y[step[1]], done);
            [[colours.ground, 8, 0.8], [colourOf(step[2]), mix(3, 5, near), mix(mix(1, 0.4, close), 1, near)]].forEach(function (stroke) {
                brush.strokeStyle = stroke[0];
                brush.lineWidth = stroke[1] * thick;
                brush.globalAlpha = stroke[2];
                brush.beginPath();
                brush.moveTo(x, y);
                brush.lineTo(endX, endY);
                brush.stroke();
            });
            if (done === 1) return;
            brush.fillStyle = colours.ink;
            brush.globalAlpha = 1;
            brush.beginPath();
            brush.arc(endX, endY, 5 * thick, 0, 7);
            brush.fill();
        }

        /** A poster of the thread. On the stage it has a shadow. */
        function framed(i, x, y, w, alpha, light, near) {
            const edge = Math.max(1.5, thick * 1.6), out = edge * 1.6;
            if (x + w < 0 || x - w > width || y + w < 0 || y - w > height) return;
            brush.globalAlpha = light;
            if (near > 0.05) {
                brush.shadowColor = 'rgba(0, 0, 0, .75)';
                brush.shadowBlur = w * 0.22 * near * ratio;   // A canvas counts a shadow in its own pixels.
                brush.shadowOffsetY = w * 0.06 * near * ratio;
            }
            brush.fillStyle = colours.ground;
            brush.fillRect(x - w / 2 - out, y - w * 0.75 - out, w + out * 2, w * 1.5 + out * 2);
            brush.shadowColor = 'transparent';
            poster(i, x, y, w, alpha);
            brush.globalAlpha = light;
            brush.strokeStyle = colours.gold;
            brush.lineWidth = edge;
            brush.strokeRect(x - w / 2 - out / 2, y - w * 0.75 - out / 2, w + out, w * 1.5 + out);
        }

        /** One poster, around its middle: from the sheet, a sharp one when it is here, or a tile with the name of the film. */
        function poster(i, x, y, w, alpha) {
            const h = w * 1.5, film = films[i], left = x - w / 2, top = y - h / 2, clear = sharp.get(i);
            if (alpha < 0.01 || left > width || top > height || left + w < 0 || top + h < 0) return;
            brush.globalAlpha = alpha;
            const picture = fine || sheet;
            if (film.place >= 0 && picture && picture.naturalWidth) {
                const cell = picture.naturalWidth / list.cell[2], tall = cell * list.cell[1] / list.cell[0];
                if (!clear || clear.light < 1) brush.drawImage(picture, film.place % list.cell[2] * cell, Math.floor(film.place / list.cell[2]) * tall, cell, tall, left, top, w, h);
            } else if (!clear || clear.light < 1) {
                brush.fillStyle = colours.raised;
                brush.fillRect(left, top, w, h);
                title(film.name, x, y, w);
            }
            if (!clear) return;
            brush.globalAlpha = alpha * clear.light;
            brush.drawImage(clear.picture, left, top, w, h);
        }

        /** The first letter that a list goes by: "The Shining" stands at S. */
        function initial(name) { return plain(name).replace(/^(the|an?) /, '').charAt(0).toUpperCase(); }

        /** The name of a film without a poster: all of it on a large tile, its first letter on a small one. */
        function title(name, x, y, w) {
            brush.fillStyle = w < 56 ? colours.gold : colours.ink;
            brush.textAlign = 'center';
            if (w < 56) {
                brush.font = '500 ' + w * 0.6 + 'px ' + serif;
                brush.fillText(initial(name), x, y + w * 0.21);
                return;
            }
            const rows = [''];
            brush.font = '500 100px ' + serif;
            const longest = Math.max.apply(null, name.split(' ').map(function (word) { return brush.measureText(word).width; }));
            const size = Math.min(w * 0.17, w * 82 / longest);
            brush.font = '500 ' + size + 'px ' + serif;
            name.split(' ').forEach(function (word) {
                const row = (rows[rows.length - 1] + ' ' + word).trim();
                if (brush.measureText(row).width > w * 0.84 && rows[rows.length - 1]) rows.push(word); else rows[rows.length - 1] = row;
            });
            rows.forEach(function (row, k) { brush.fillText(row, x, y + (k - (rows.length - 1) / 2) * size * 1.18 + size * 0.35); });
        }

        /** The names of the first and the last film, beside their posters. */
        function names(steps, ends, light) {
            const boxes = steps.map(function (step) { return step[1]; }).concat(ends[0]).map(function (i) { return [X[i], Y[i] - W[i] * 0.75, W[i], W[i] * 1.5, i]; });
            brush.font = '600 ' + letter + 'px ' + font;
            brush.textAlign = 'center';
            ends.forEach(function (i, n) {
                const on = n && lens && pulled, y = on ? lens.y : Y[i], h = (on ? lens.w : W[i]) * 1.5;
                const text = films[i].name, w = Math.min(width - 8, brush.measureText(text).width + letter), tall = letter * 1.6;
                const x = clamp(on ? lens.x : X[i], w / 2 + 4, width - w / 2 - 4);
                const spots = [y + h / 2 + 5 * thick, y - h / 2 - 5 * thick - tall];
                if (on) spots.reverse();
                // Under the poster or above it: where the name covers the least of the thread.
                const covers = spots.map(function (spot) {
                    if (spot < 0 || spot + tall > height) return Infinity;
                    return boxes.reduce(function (sum, box) {
                        const across = (box[2] + w) / 2 - Math.abs(box[0] - x), along = Math.min(box[1] + box[3], spot + tall) - Math.max(box[1], spot);
                        return sum + (box[4] !== i && across > 0 && along > 0 ? along : 0);
                    }, 0);
                });
                const top = clamp(spots[!on && covers[1] < covers[0] ? 1 : 0], 2, height - tall - 2);
                boxes.push([x, top, w, tall, i]);
                brush.globalAlpha = light * 0.86;
                brush.fillStyle = colours.ground;
                brush.fillRect(x - w / 2, top, w, tall);
                brush.globalAlpha = light;
                brush.fillStyle = colours.ink;
                brush.fillText(text, x, top + letter * 1.15, width - 12);
            });
            brush.globalAlpha = 1;
        }

        /** The film under the hand, large: over a mouse, and above a finger. */
        function moveLens(p) {
            if (!pulled || !pulled.hand) { lens = null; return false; }
            const i = pulled.film, w = clamp(unit * 3, 62, Math.min(width, height) * 0.3), h = w * 1.5, name = letter * 2.4;
            const x = pulled.hand.finger ? pulled.hand.x : X[i], y = pulled.hand.finger ? pulled.hand.y - h / 2 - 40 : Y[i];
            const goal = { x: clamp(x, w / 2 + 4, width - w / 2 - 4), y: clamp(y, h / 2 + 4 + name, height - h / 2 - 4), w: w };
            if (!lens || calm.matches) lens = { x: goal.x, y: goal.y, w: calm.matches ? w : w * 0.6 };
            lens.film = i;
            let far = 0;
            ['x', 'y', 'w'].forEach(function (key) { lens[key] = mix(lens[key], goal[key], p); far = Math.max(far, Math.abs(goal[key] - lens[key])); });
            return far > 0.3;
        }

        /** The posters of the thread are large on the whole map, so those that would cover each other step aside. */
        function spread(steps) {
            wishAside.fill(0);
            wishDown.fill(0);
            if (!steps.length) return;
            const all = [steps[0][0]].concat(steps.map(function (step) { return step[1]; })).map(function (i, k) {
                const p = at(home, films[i].x, films[i].y);
                return { i: i, x: p[0], y: p[1], w: litWidth(!k || k === steps.length) + 5 * thick };
            });
            const places = all.map(function (one) { return [one.x, one.y]; });
            for (let turn = 0; turn < 40; turn++) {
                all.forEach(function (a, k) {
                    all.slice(k + 1).forEach(function (b) {
                        const x = (a.w + b.w) / 2 - Math.abs(a.x - b.x), y = (a.w + b.w) * 0.75 - Math.abs(a.y - b.y);
                        if (x <= 0 || y <= 0) return;
                        const key = x < y ? 'x' : 'y', move = Math.min(x, y) / 2 * (a[key] < b[key] ? -1 : 1);
                        a[key] += move;
                        b[key] -= move;
                    });
                    a.x = clamp(a.x, a.w / 2, width - a.w / 2);
                    a.y = clamp(a.y, a.w * 0.75, height - a.w * 0.75);
                });
            }
            all.forEach(function (one, k) { wishAside[one.i] = one.x - places[k][0]; wishDown[one.i] = one.y - places[k][1]; });
        }

        function measure() {
            const box = canvas.getBoundingClientRect();
            if (!box.width || !box.height) return;
            const style = window.getComputedStyle(root), value = function (name) { return style.getPropertyValue(name).trim(); };
            colours = {
                ground: style.backgroundColor, ink: style.color, gold: window.getComputedStyle(answer.firstElementChild).color,
                raised: window.getComputedStyle(root.querySelector('.lunara-connect-films-field')).backgroundColor,
                kinds: [0, 1, 2, 3, 4].map(function (kind) { return value('--connect-' + kind); })
            };
            font = window.getComputedStyle(share).fontFamily;
            serif = window.getComputedStyle(part('title')).fontFamily;
            ratio = Math.min(3, window.devicePixelRatio || 1);
            width = box.width;
            height = box.height;
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);

            const right = Math.max.apply(null, films.map(function (film) { return film.x; })) + 50;
            const floor = Math.max.apply(null, films.map(function (film) { return film.y; })) + 75;
            const room = width < 600 ? 4 : 20, s = Math.min((width - room * 2) / right, (height - room * 2) / floor);
            home = { s: s, r: 0, ax: right / 2, ay: floor / 2, sx: width / 2, sy: height / 2 };
            unit = 100 * s;
            stage = Math.min(height * 0.64 / 1.5, width * 0.34);
            thick = clamp(unit / 13, 1, 2.8);
            letter = Math.round(clamp(width / 80, 14, 28));

            // The printed sheet covers the map, from its middle.
            const across = list.cell[0] * list.cell[2], tall = sheet && sheet.naturalWidth ? across * sheet.naturalHeight / sheet.naturalWidth : 1;
            const k = Math.max(width / across, height / tall);
            films.forEach(function (film) {
                const place = Math.max(0, film.place);
                film.fromW = list.cell[0] * k;
                film.fromX = width / 2 - across * k / 2 + (place % list.cell[2] + 0.5) * film.fromW;
                film.fromY = height / 2 - tall * k / 2 + (Math.floor(place / list.cell[2]) + 0.5) * film.fromW * 1.5;
                film.wait = clamp(film.fromY / height, 0, 1) * 300;
            });
            if (unit * ratio > list.cell[0] * 1.25) refine();
        }

        /* ---- Posters with more pixels ------------------------------------ */

        /** Fetch the fine sheet, unless the reader saves data. */
        function refine() {
            if (!finer || (navigator.connection && navigator.connection.saveData)) return;
            const picture = new Image();
            picture.src = finer;
            finer = '';
            picture.decode().then(function () {
                if (context.signal.aborted) return;
                fine = picture;
                run();
            }, function () { /* The first sheet stays. */ });
        }

        /** The address of a poster near a size: TMDB has fixed widths, the image CDN crops an upload. */
        function posterAt(poster, size) {
            return poster.charAt(0) === '/' ? list.tmdb + 'w' + size + poster : poster.replace(/\bresize=\d+(?:,|%2C)\d+/i, 'resize=' + size + '%2C' + Math.round(size * 1.5));
        }

        /** The films of the thread need sharp posters, because they come close. */
        function sharpen() {
            if (!route.length || (navigator.connection && navigator.connection.saveData)) return;
            const need = stage * ratio, size = [185, 342, 500].find(function (one) { return one > need * 0.92; }) || 780;
            [route[0][0]].concat(route.map(function (step) { return step[1]; })).forEach(function (i) {
                if (!films[i].poster || films[i].asked >= size) return;
                const picture = new Image();
                films[i].asked = size;
                picture.src = posterAt(films[i].poster, size);
                picture.decode().then(function () {
                    if (context.signal.aborted) return;
                    sharp.set(i, { picture: picture, light: sharp.has(i) ? 1 : 0 });
                    if (sharp.size > 60) { const first = sharp.keys().next().value; films[first].asked = 0; sharp.delete(first); }
                    run();
                }, function () { /* The small poster stays. */ });
            });
        }

        /* ---- The words --------------------------------------------------- */

        function stepsBetween(a, b) {
            if (!trees.has(a)) trees.set(a, reach(graph, a));
            return unwind(trees.get(a), a, b, list);
        }

        /** What one step says: the label, whose words they are, and the words. */
        function say(step) {
            const a = step[0], b = step[1], kind = step[2], name = function (i) { return films[i].name; };
            if (kind < 4) return [says.kinds[kind], fill(says.source, name(list.links[step[3]][0])), list.links[step[3]][3]];
            if (kind === 6) return [says.kinds[6], '', fill(says.year, films[a].year)];
            const person = list.people[step[3]], own = person[1].indexOf(a) >= 0 ? a : b;
            if (kind === 4) return [says.kinds[4], '', fill(says.directed, person[0])];
            return [says.kinds[5], '', person[1].indexOf(own) >= 0 ? fill(says.director, person[0], name(own), name(own === a ? b : a)) : fill(says.named, person[0])];
        }

        function element(tag, name, text) {
            const node = document.createElement(tag);
            if (name) node.className = 'lunara-connect-films-' + name;
            if (text) node.textContent = text;
            return node;
        }

        /** One film on the thread, and what leads from it to the next one. */
        function stop(i, step) {
            const item = element('li', 'stop'), pin = element('div', 'pin'), film = element('h3', 'film'), link = element('a');
            link.href = films[i].url;
            link.append(element('span', '', films[i].name));
            film.append(link);
            pin.append(film);
            item.append(pin);
            if (!step) return item;
            const said = say(step), kind = element('p', 'kind');
            let words = element('p', 'words', said[2]);
            item.dataset.kind = step[2];
            kind.append(element('b', '', said[0]), ' ' + said[1]);
            if (step[2] < 3 && list.links[step[3]][4]) {
                const secret = element('details', 'secret');
                secret.append(element('summary', '', fill(says.secret, films[list.links[step[3]][0]].name)), words);
                words = secret;
            }
            pin.append(kind, words);
            return item;
        }

        function tell(a, b, steps) {
            answer.firstElementChild.textContent = !steps.length ? '' : steps.length === 1 ? says.one : fill(says.many, steps.length);
            answer.lastElementChild.textContent = fill(steps.length ? says.route : says.none, films[a].name, films[b].name);
        }

        function write() {
            stops.classList.add('is-new');
            stops.replaceChildren.apply(stops, route.map(function (step) { return stop(step[0], step); }).concat(route.length ? [stop(to)] : []));
        }

        /** Show the thread between two films, and put it in the address. */
        function choose(a, b) {
            from = a;
            to = b;
            route = stepsBetween(a, b);
            pulled = null;
            spark = 0;
            fields.from.show(films[a].name);
            fields.to.show(films[b].name);
            answer.removeAttribute('aria-busy');
            tell(a, b, route);
            write();
            note();
            spread(route);
            sharpen();
            settle();
        }

        /** The address of the page follows when the choice rests. Safari throws an error at the 101st change in 30 seconds. */
        function note() {
            window.clearTimeout(noting);
            noting = context.timeout(function () {
                const url = new URL(window.location.href);
                url.searchParams.set('from', films[from].key);
                url.searchParams.set('to', films[to].key);
                window.history.replaceState(window.history.state, '', url);
            }, 300);
        }

        /* ---- The scroll --------------------------------------------------- */

        /** Where the words stand on the page, and what stands above them. */
        function settle() {
            const header = document.querySelector('.lunara-header');
            const box = header && /fixed|sticky/.test(window.getComputedStyle(header).position) ? header.getBoundingClientRect() : null;
            const top = inner.getBoundingClientRect().top, place = map.getBoundingClientRect(), words = thread.getBoundingClientRect();
            const was = stick;
            stick = box ? Math.max(0, Math.round(box.bottom)) : 0;
            if (stick !== was) root.style.setProperty('--connect-top', stick + 'px');
            wide = words.left > place.left + place.width / 2;
            start = wide ? 0 : words.top - top;
            const all = Array.from(stops.children, function (item) { return item.getBoundingClientRect(); });
            marks = all.map(function (item) { return item.top - top; });
            lengths = all.map(function (item) { return item.height; });
            follow();
        }

        /** The words at the reader's eye decide where the camera stands. */
        function follow() {
            if (!route.length || resting) { aim = 0; run(); return; }
            const top = inner.getBoundingClientRect().top, edge = stick + (wide ? 0 : map.offsetHeight);
            const room = Math.max(160, window.innerHeight - edge), eye = edge + room * 0.45 - top;
            let t = clamp(((stick - top - start) / room - 0.1) / 0.26, 0, 1);
            // Beside the words, the map leaves the screen with the last film. Under it, the whole map comes back.
            for (let k = 1; k < marks.length - (wide ? 1 : 0); k++) t += clamp((0.76 - (top + marks[k] - edge) / room) / 0.36, 0, 1);
            aim = t;
            Array.from(stops.children).forEach(function (item, k) {
                const part = clamp((eye - marks[k]) / lengths[k], 0, 1).toFixed(3);
                if (item.dataset.run !== part) { item.dataset.run = part; item.style.setProperty('--run', part); }
            });
            run();
        }

        /** Go back to the start of the section, with the whole map in view. */
        function rewind() {
            resting = true;
            pos = 0;
            root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'instant' : 'smooth' });
            context.timeout(function () { resting = false; settle(); }, calm.matches ? 0 : 900);
        }

        /* ---- The search fields -------------------------------------------- */

        /** Every word that was typed must start a word of the name, or the year. */
        function search(text) {
            const terms = plain(text).split(/[^a-z0-9]+/).filter(Boolean), first = terms.join(' ');
            const found = alphabet.filter(function (i) {
                return terms.every(function (term) { return films[i].words.some(function (word) { return word.indexOf(term) === 0; }); });
            });
            const starts = function (i) { return films[i].sort.indexOf(first) === 0 || plain(films[i].name).indexOf(first) === 0; };
            return found.filter(starts).concat(found.filter(function (i) { return !starts(i); }));
        }

        /** A field that finds a film: an ARIA combobox over the list. */
        function field(box, current, take) {
            const input = box.querySelector('input'), menu = box.querySelector('ul');
            let found = [], active = -1, waiting = 0;

            function mark(next) {
                if (menu.children[active]) menu.children[active].setAttribute('aria-selected', 'false');
                active = next;
                const option = menu.children[active];
                if (!option) { input.removeAttribute('aria-activedescendant'); return; }
                option.setAttribute('aria-selected', 'true');
                input.setAttribute('aria-activedescendant', option.id);
                option.scrollIntoView({ block: 'nearest' });
            }

            function close() {
                menu.hidden = true;
                active = -1;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                if (films[current()]) input.value = films[current()].name;
            }

            function pick(i) {
                close();
                spoken.textContent = '';
                if (coarse.matches) input.blur();
                take(i);
            }

            function option(i, n) {
                const item = element('li'), picture = element('i'), film = films[i];
                item.id = menu.id + '-' + n;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', 'false');
                if (film.place >= 0 && sheet) {
                    picture.style.backgroundImage = 'url("' + sheet.src + '")';
                    picture.style.backgroundSize = 28 * list.cell[2] + 'px auto';
                    picture.style.backgroundPosition = -28 * (film.place % list.cell[2]) + 'px ' + -42 * Math.floor(film.place / list.cell[2]) + 'px';
                } else {
                    picture.textContent = initial(film.name);
                    picture.setAttribute('aria-hidden', 'true');
                }
                item.append(picture, element('span', '', film.name), element('small', '', film.year ? String(film.year) : ''));
                return item;
            }

            /** All films, or those that match. */
            function open(text) {
                found = search(text);
                menu.replaceChildren.apply(menu, found.length ? found.map(option) : [element('li', 'nothing', says.unknown)]);
                menu.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                active = -1;
                mark(text ? -1 : found.indexOf(current()));
                menu.scrollTop = text || active < 0 ? 0 : menu.children[active].offsetTop - 60;
                spoken.textContent = found.length ? fill(says.found, found.length) : says.unknown;
                rise();
            }

            /**
             * The keyboard of a phone covers the lower half of the page, and the matches with it. So the
             * field goes up to its scroll-margin, and the list ends above the keys.
             */
            function rise() {
                const view = window.visualViewport;
                if (!coarse.matches || !view || menu.hidden || document.activeElement !== input) return;
                // With its keyboard open, Safari on an iPhone counts these boxes from the visible part of the page,
                // and other browsers from the part behind the keys. Both know how far it is to the start of the page.
                const top = document.documentElement.getBoundingClientRect().top + view.pageTop, place = box.getBoundingClientRect();
                const edge = parseFloat(window.getComputedStyle(box).scrollMarginTop) || 0;
                menu.style.maxHeight = '';
                if (view.height - (place.bottom - top) > ROOM) return;
                menu.style.maxHeight = Math.max(180, view.height - edge - place.height - 16) + 'px';
                window.scrollBy({ top: place.top - top - edge, behavior: calm.matches ? 'instant' : 'smooth' });
            }

            context.on(input, 'click', function () { if (menu.hidden && list) { input.select(); open(''); } });
            context.on(input, 'input', function () { if (list) open(input.value); });
            context.on(input, 'blur', function (event) {
                // "Done" on the keyboard of a phone leaves the field for nothing else: the matches stay, to read and to tap.
                if (!coarse.matches || event.relatedTarget) close();
            });
            context.on(input, 'keydown', function (event) {
                if (event.isComposing || !list) return;
                const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
                if (step) {
                    event.preventDefault();
                    if (menu.hidden) open(''); else if (found.length) mark((active + step + found.length) % found.length);
                } else if (event.key === 'Enter' && !menu.hidden) {
                    event.preventDefault();
                    if (found.length) pick(found[Math.max(0, active)]);
                } else if (event.key === 'Escape' && !menu.hidden) {
                    event.preventDefault();
                    close();
                }
            });
            // The field keeps the focus, so the list is still there for the click.
            context.on(menu, 'mousedown', function (event) { event.preventDefault(); });
            context.on(menu, 'click', function (event) {
                const item = event.target.closest('li'), n = item ? Array.prototype.indexOf.call(menu.children, item) : -1;
                if (n >= 0 && n < found.length) pick(found[n]);
            });
            // A tap elsewhere closes it. A finger that scrolls the page ends in pointercancel, and it stays.
            context.on(document, 'pointerup', function (event) { if (!menu.hidden && !box.contains(event.target)) close(); });
            if (window.visualViewport) context.on(window.visualViewport, 'resize', function () {
                window.clearTimeout(waiting);
                waiting = context.timeout(rise, 120);
            });
            return { show: function (name) { if (document.activeElement !== input || menu.hidden) input.value = name; } };
        }

        /* ---- Hands on the map ---------------------------------------------- */

        /** The camera shows the whole map, and the words do not call it away. */
        function whole() { return [pos, aim].every(function (t) { return t < 0.3 || t > route.length + 0.7; }); }

        function spot(event) {
            const box = canvas.getBoundingClientRect();
            return { x: event.clientX - box.left, y: event.clientY - box.top, finger: event.pointerType !== 'mouse' };
        }

        /** The film nearest to a point, within `far` pixels of its poster. */
        function nearest(point, far) {
            let best = -1, least = far * far;
            for (let i = 0; i < films.length; i++) {
                const x = Math.max(Math.abs(point.x - X[i]) - W[i] / 2, 0), y = Math.max(Math.abs(point.y - Y[i]) - W[i] * 0.75, 0);
                // On a poster, its middle decides.
                const size = x * x + y * y + Math.hypot(point.x - X[i], point.y - Y[i]) * 0.01;
                if (size < least) { least = size; best = i; }
            }
            return best;
        }

        /** Try the thread to another film. */
        function pull(i, hand) {
            if (i < 0 || i === from) { release(); return; }
            if (!pulled || pulled.film !== i) {
                pulled = { film: i, steps: stepsBetween(from, i) };
                spark = pulled.steps.length;
                spread(pulled.steps);
                answer.setAttribute('aria-busy', 'true');
                tell(from, i, pulled.steps);
                fields.to.show(films[i].name);
            }
            pulled.hand = hand;
            run();
        }

        /** Back to the thread that was chosen. */
        function release() {
            if (!pulled) return;
            pulled = null;
            spark = route.length;
            spread(route);
            tell(from, to, route);
            fields.to.show(films[to].name);
            answer.removeAttribute('aria-busy');
            run();
        }

        /** The film on the stage under a point. */
        function staged(point) {
            const k = Math.round(pos) - 1;
            return k < 0 || k >= route.length ? -1 : [route[k][0], route[k][1]].find(function (i) {
                return Math.abs(point.x - X[i]) < W[i] / 2 && Math.abs(point.y - Y[i]) < W[i] * 0.75;
            });
        }

        function take(i) {
            const late = pos > route.length / 2 + 0.5;
            if (i < 0 || i === from) { release(); return; }
            choose(from, i);
            if (late) rewind();
        }

        let press = null, holding = 0, taken = -1000;

        function letGo() { window.clearTimeout(holding); press = null; }

        context.on(canvas, 'pointerdown', function (event) {
            if (!list || spinning || event.pointerType === 'mouse' || !whole()) return;
            const point = spot(event);
            press = { x: point.x, y: point.y, slides: false };
            // A finger that stays or slides pulls the thread. One that goes up or down at once scrolls the page.
            holding = context.timeout(function () { if (press) { press.slides = true; pull(nearest(point, Infinity), point); } }, 220);
        });
        context.on(canvas, 'pointermove', function (event) {
            if (!list || spinning) return;
            const point = spot(event);
            if (!point.finger) {
                const i = whole() ? nearest(point, 10) : -1;
                if (whole()) pull(i, point); else release();
                canvas.style.cursor = i >= 0 || staged(point) >= 0 ? 'pointer' : '';
                return;
            }
            const across = press ? Math.abs(point.x - press.x) : 0, along = press ? Math.abs(point.y - press.y) : 0;
            if (press && (press.slides || across > 7 && across > along)) {
                press.slides = true;
                pull(nearest(point, Infinity), point);
            } else if (along > 7) {
                letGo();
            }
        });
        // A finger that has the thread can go up and down too: the page stands still under it.
        context.on(canvas, 'touchmove', function (event) { if (press && press.slides && event.cancelable) event.preventDefault(); }, { passive: false });
        context.on(canvas, 'pointerleave', function (event) { if (event.pointerType === 'mouse' && !spinning) release(); });
        context.on(canvas, 'pointercancel', function () { letGo(); release(); });
        context.on(canvas, 'pointerup', function () {
            const slid = press && press.slides;
            letGo();
            if (!slid || !pulled) return;
            taken = performance.now();
            take(pulled.film);
        });
        context.on(canvas, 'click', function (event) {
            if (!list || spinning) return;
            const point = spot(event);
            if (whole()) {
                // A finger that held still has made its choice when it left.
                if (performance.now() - taken > 400) take(nearest(point, point.finger ? 40 : 10));
                return;
            }
            const i = staged(point);
            if (!(i >= 0)) return;
            const link = Array.from(stops.querySelectorAll('.lunara-connect-films-film a')).find(function (one) { return one.getAttribute('href') === films[i].url; });
            if (link) link.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window, ctrlKey: event.ctrlKey, metaKey: event.metaKey, shiftKey: event.shiftKey }));
        });

        /* ---- Two other films, and a link to share --------------------------- */

        function other(event) {
            if (!list || spinning) return;
            const choices = list.pairs.filter(function (pair) { return pair[0] !== from && pair[1] !== to; });
            const next = choices[Math.floor(Math.random() * choices.length)] || list.pairs[0];
            const any = function () { return Math.floor(Math.random() * list.reviewed); };
            if (act.contains(event.currentTarget)) rewind();
            if (calm.matches) { choose(next[0], next[1]); return; }
            spinning = 11;
            (function turn() {
                spinning--;
                if (spinning) {
                    const a = any(), b = any(), steps = stepsBetween(a, b);
                    fields.from.show(films[a].name);
                    fields.to.show(films[b].name);
                    if (a !== b) { pulled = { film: b, steps: steps }; spark = steps.length; tell(a, b, steps); spread(steps); run(); }
                    context.timeout(turn, 45 + (11 - spinning) * 9);
                } else if (touched()) {
                    spinning = 1;
                    context.timeout(turn, 120);
                } else {
                    choose(next[0], next[1]);
                }
            }());
        }

        async function send() {
            if (!list) return;
            const url = window.location.origin + window.location.pathname + '?from=' + films[from].key + '&to=' + films[to].key + '#' + root.id;
            const label = share.dataset.label || share.textContent;
            share.dataset.label = label;
            if (coarse.matches && navigator.share) {
                try { await navigator.share({ title: films[from].name + ' – ' + films[to].name, url: url }); } catch (error) { /* The reader closed it. */ }
                return;
            }
            try { await navigator.clipboard.writeText(url); } catch (error) { return; }
            share.textContent = says.copied;
            context.timeout(function () { share.textContent = label; }, 2400);
        }

        /* ---- Start ---------------------------------------------------------- */

        async function load() {
            try {
                const response = await fetch(root.dataset.lunaraConnectFilms, { signal: context.signal });
                if (!response.ok) throw new Error('No list of films.');
                const found = await response.json();
                if (sheet) {
                    sheet.loading = 'eager';
                    await sheet.decode().catch(function () { /* Names stand in for the posters. */ });
                }
                if (!context.signal.aborted) begin(found);
            } catch (error) {
                if (!context.signal.aborted) root.classList.add('is-printed');
            }
        }

        function begin(found) {
            list = found;
            finer = list.fine ? new URL(list.fine, new URL(root.dataset.lunaraConnectFilms, document.baseURI)).href : '';
            films = list.films.map(function (row, i) {
                const name = plain(row[0]);
                return {
                    name: row[0], year: row[1], key: row[2], url: row[3], poster: row[4], place: row[5], x: row[6], y: row[7], wide: i < list.reviewed ? 1 : 0.62, asked: 0,
                    sort: name.replace(/^(the|an?) /, ''),
                    // "Spider-Man" is found as spider, man and spiderman.
                    words: name.split(/[^a-z0-9]+/).concat(name.split(' ').map(function (word) { return word.replace(/[^a-z0-9]/g, ''); }), String(row[1])).filter(Boolean)
                };
            });
            alphabet = films.map(function (film, i) { return i; }).sort(function (a, b) { return films[a].sort < films[b].sort ? -1 : 1; });
            graph = weave(list);
            const numbers = function () { return new Float32Array(films.length); };
            X = numbers(); Y = numbers(); W = numbers(); A = numbers();
            lit = numbers(); wish = numbers(); aside = numbers(); down = numbers(); wishAside = numbers(); wishDown = numbers();
            const place = function (key) { return films.findIndex(function (film) { return film.key === key; }); };
            from = place(root.dataset.from);
            to = place(root.dataset.to);
            // A page from a cache can be older than the list.
            if (from < 0 || to < 0) { from = list.pairs[0][0]; to = list.pairs[0][1]; }
            fields.from.show(films[from].name);
            fields.to.show(films[to].name);
            route = stepsBetween(from, to);
            if (route.map(function (step) { return step[2]; }).join() !== Array.from(stops.children, function (item) { return item.dataset.kind; }).slice(0, -1).join()) {
                tell(from, to, route);
                write();
            }
            measure();
            visible = true;
            spread(route);
            paint(0, route);
            root.classList.add('is-awake');
            root.classList.remove('is-printed');
            settle();
            pos = aim;

            const watch = context.observe(new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    visible = entry.isIntersecting;
                    if (!visible) { pos = aim; return; }
                    if (!born && entry.intersectionRatio >= 0.3) { born = performance.now(); sharpen(); }
                });
                run();
            }, { threshold: [0, 0.3] }));
            watch.observe(map);

            const size = context.observe(new ResizeObserver(function () {
                const box = canvas.getBoundingClientRect();
                if (Math.abs(box.width - width) >= 1 || Math.abs(box.height - height) >= 1) again();
                settle();
            }));
            size.observe(map);
            size.observe(stops);
            context.on(window, 'scroll', follow, { passive: true });
            context.on(window, 'resize', function () { if (ratio !== Math.min(3, window.devicePixelRatio || 1)) again(); settle(); });
        }

        /** The map has a new size, or the screen has other pixels. */
        function again() {
            measure();
            spread(pulled ? pulled.steps : route);
            if (born) sharpen();
            run();
        }

        const boxes = root.querySelectorAll('.lunara-connect-films-field');
        fields.from = field(boxes[0], function () { return from; }, function (i) { choose(i, i === to ? from : to); });
        fields.to = field(boxes[1], function () { return to; }, function (i) { choose(i === from ? to : from, i); });
        root.querySelectorAll('.lunara-connect-films-other').forEach(function (button) { context.on(button, 'click', other); });
        context.on(share, 'click', send);
        context.cleanup(function () { window.cancelAnimationFrame(running); });

        const near = context.observe(new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            load();
        }, { rootMargin: '700px 0px' }));
        near.observe(root);
    }

    window.LunaraApp.register('connect-films', function (page, context) {
        page.querySelectorAll('[data-lunara-connect-films]').forEach(function (root) { mount(root, context); });
    });
}());
