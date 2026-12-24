/*
 * Draw your line: a reader scores the films of a director with one movement of
 * the hand, and then sees the scores of the site on the same chart.
 *
 * The page prints the films as a chart of posters. The script reads them from
 * there and puts an empty chart in its place: all posters wait on the floor, and
 * the hand lifts them, from left to right. A poster stands on the line, so it is
 * above the finger and not under it. A tap on a film, the stars on the card and
 * the arrow keys change one score. When the reader asks, the line of the site
 * runs through the chart and takes the posters with it.
 *
 * Everything on the chart is also words: the card, the line under the chart and
 * the list of all scores. The scores of the reader stay in this browser.
 */
(function () {
    'use strict';

    if (!window.LunaraApp) return;

    const SCORES = 'lunara-scores'; // What this reader gave each film.
    const LINES = 'lunara-lines';   // The lines this reader has finished: how many films, scores and agreements.
    const LEAST = 3;                // Fewer scores make no line.
    const REST = 170;               // A film that stays on the card for this long gets a sharp poster.
    const HOLD = 220;               // A finger that rests for this long draws, whichever way it moves then.
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function clamp(value, low, high) { return Math.max(low, Math.min(high, value)); }

    /** What this browser keeps. A private window keeps nothing. */
    function recall(store) {
        try {
            const kept = JSON.parse(window.localStorage.getItem(store));
            return kept && typeof kept === 'object' && !Array.isArray(kept) ? kept : {};
        } catch (error) { return {}; }
    }
    function keep(store, value) {
        try { window.localStorage.setItem(store, JSON.stringify(value)); } catch (error) { /* See recall. */ }
    }

    function stars(value) { return value === 1 ? '1 star' : value === 0.5 ? 'half a star' : String(value).replace('.5', '½') + ' stars'; }

    function mount(root, context) {
        const part = function (name) { return root.querySelector('.lunara-draw-line-' + name); };
        const stage = part('stage'), canvas = part('canvas'), hint = part('hint'), film = part('film');
        const marks = part('marks'), range = part('range'), mineStars = part('mine').lastElementChild, theirStars = part('theirs').lastElementChild;
        const show = part('show'), result = part('result'), count = part('count'), say = part('say'), spoken = part('spoken');
        const take = part('take'), read = part('read'), share = part('share'), again = part('again'), list = part('list'), more = part('more');
        const brush = canvas.getContext('2d');
        const films = Array.from(root.querySelectorAll('.lunara-draw-line-films > li'), function (item) {
            const data = item.dataset, link = item.querySelector('a');
            return { link: link, key: data.film, name: link.querySelector('.lunara-draw-line-name').textContent, year: data.year, score: Number(data.score), age: Number(data.age), take: data.take, poster: data.poster, url: link.getAttribute('href') };
        });
        const n = films.length;
        if (!brush || n < LEAST) return;

        const id = root.dataset.lunaraDrawLine, director = root.dataset.name;
        const kept = recall(SCORES);
        const mine = films.map(function (one) { return clamp(Number(kept[one.key]) || 0, 0, 5); }); // 0 is a film without a score.
        const friend = readFriend();
        let phase = 'draw';           // 'draw', 'show' while the line of the site comes, and then 'done'.
        let head = -1;                // How far that line has come, in films.
        let picked = 0;               // The film on the card.
        let hand = null;              // The finger or the mouse that holds the chart.
        let hover = -1;               // The film under a mouse that holds nothing.

        let width = 0, height = 0, ratio = 1, colours = {}, font = 'sans-serif';
        let step = 1, start = 0, wide = 1, lens = 1, top = 0, low = 0, floor = 0, letter = 13;
        const y = new Float64Array(n), speed = new Float64Array(n), flash = new Float64Array(n);
        let focus = 0, power = 0;     // Where the posters grow, and how much.
        let ink = [];                 // The last movements of the hand.
        const pictures = films.map(function () { return { image: null, width: 0, asked: 0 }; });
        const boxes = films.map(function () { return [0, 0, 0, 0]; }); // Where each poster is on the chart now.
        let running = 0, last = 0, seen = false, resting = 0, saving = 0;
        let demo = -1, demos = 0;     // The line that shows how it works: how far it has come, in films, and how often.

        /* ---- Places ------------------------------------------------------ */

        function xOf(i) { return start + i * step; }
        function level(score) { return score ? low - (score - 0.5) / 4.5 * (low - top) : floor; }
        function column(x) { return clamp(Math.round((x - start) / step), 0, n - 1); }

        /** Where half a star stands. Below it the posters without a score wait, and at the end none does. */
        function bottom() { return phase === 'draw' ? floor - wide * 1.5 - 12 : floor - letter * 0.8; }

        /** The score at a height. Near the floor there is none, so a hand can also take a score away. */
        function scoreAt(at) {
            if (at > low + (floor - low) * 0.5) return 0;
            return clamp(Math.round((0.5 + (low - at) / (low - top) * 4.5) * 2) / 2, 0.5, 5);
        }

        function measure() {
            const box = canvas.getBoundingClientRect();
            if (!box.width || !box.height) return;
            const style = function (element) { return window.getComputedStyle(element); };
            const own = style(root);
            const colour = function (name) { return own.getPropertyValue('--line-' + name).trim(); };
            colours = { ground: own.backgroundColor, ink: style(film).color, muted: style(say).color, mine: colour('mine'), theirs: colour('theirs'), friend: colour('friend') };
            font = style(show).fontFamily;
            ratio = Math.min(3, window.devicePixelRatio || 1);
            width = box.width;
            height = box.height;
            letter = Math.round(clamp(height / 62, 13, 20));
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);

            const left = letter * 2.3;
            step = Math.min((width - left - 6) / n, height * 0.42);
            wide = Math.max(Math.min(step * 0.88, height * 0.165), 13);
            lens = Math.max(wide * 1.2, clamp(height * 0.2, 62, 340));
            start = left + (width - left - 6 - step * n) / 2 + step / 2;
            floor = height - letter * 2;
            top = wide * 1.5 + 8;
            low = bottom();
            hint.style.top = level(1.5) + 'px';
        }

        /* ---- The posters -------------------------------------------------- */

        function address(poster, size) {
            return poster.charAt(0) === '/' ? 'https://image.tmdb.org/t/p/w' + size + poster : poster.replace(/resize=\d+%2C\d+/, 'resize=' + size + '%2C' + Math.round(size * 1.5));
        }

        /** Fetch a poster for a place that is `need` pixels of the screen wide. */
        function fetchPoster(i, need) {
            const own = pictures[i], size = [92, 154, 185, 342].find(function (one) { return one >= need * 0.9; }) || 500;
            if (!films[i].poster || own.asked >= size) return;
            own.asked = size;
            const image = new Image();
            image.src = address(films[i].poster, size);
            image.decode().then(function () {
                if (context.signal.aborted || own.width >= size) return;
                own.image = image;
                own.width = size;
                run();
            }, function () { /* The poster from before stays, or the letter. */ });
        }

        function thrifty() { return navigator.connection && navigator.connection.saveData; }

        function fetchPosters() { films.forEach(function (one, i) { fetchPoster(i, thrifty() ? wide : Math.max(wide, lens * 0.7) * ratio); }); }

        function sharpen() {
            window.clearTimeout(resting);
            if (!thrifty()) resting = context.timeout(function () { fetchPoster(picked, lens * ratio); }, REST);
        }

        /* ---- Movement ------------------------------------------------------ */

        function run() { if (!running && seen) running = window.requestAnimationFrame(tick); }

        /** Until somebody draws, the chart shows how: a line lifts the posters from left to right, and they fall back. */
        function shows() { return phase === 'draw' && !hand && demos < 3 && !calm.matches && !mine.some(Boolean); }
        function example(i) { return level(3.6 + Math.sin(i / (n - 1) * 5.4 - 0.9)); }

        /** Where a poster goes. */
        function goal(i) {
            if (phase !== 'draw' && i <= head) return level(films[i].score);
            if (hand && hand.draws && i === hand.at) return clamp(hand.foot, top, floor);
            if (demo >= i && demo < n * 1.35 && shows()) return example(i);
            return level(mine[i]);
        }

        function tick(time) {
            running = 0;
            const passed = clamp(time - last, 1, 40);
            last = time;
            let moving = false;

            if (phase === 'show') {
                advance(passed);
                moving = true;
            }
            if (shows()) {
                demo += passed * n / 2400;
                if (demo > n * 1.9) {
                    demo = -0.2 * n;
                    demos++;
                }
                moving = true;
            }

            const spread = phase === 'done' ? 0.45 : Math.min(1.1, lens * 0.5 / step); // At the end, only the film on the card is large.
            const aim = phase === 'show' ? head : hand ? clamp((hand.x - start) / step, 0, n - 1) : hover >= 0 ? hover : picked;
            const grown = phase !== 'draw' || hand || hover >= 0 || document.activeElement === range ? 1 : 0;
            const pull = calm.matches ? 1 : 1 - Math.pow(0.8, passed / 16);
            if (power < 0.02 && grown) focus = aim;
            focus += (aim - focus) * (hand ? 1 : pull);
            power += (grown - power) * pull;
            low += (bottom() - low) * pull;
            if (Math.abs(aim - focus) > 0.01 || Math.abs(grown - power) > 0.01 || Math.abs(bottom() - low) > 0.2) moving = true;

            for (let i = 0; i < n; i++) {
                const to = goal(i);
                if (calm.matches || (hand && hand.draws && i === hand.at)) {
                    y[i] = to;
                    speed[i] = 0;
                } else {
                    // A spring, in steps that do not depend on the screen.
                    for (let left = passed; left > 0; left -= 8) {
                        const part8 = Math.min(8, left) / 8;
                        speed[i] = (speed[i] + (to - y[i]) * 0.055 * part8) * Math.pow(0.82, part8);
                        y[i] += speed[i] * part8;
                    }
                }
                if (Math.abs(to - y[i]) > 0.2 || Math.abs(speed[i]) > 0.05) moving = true;
                flash[i] = Math.max(0, flash[i] - passed / 700);
                if (flash[i]) moving = true;
            }
            ink = ink.filter(function (dot) { return time - dot[2] < 420; });
            if (ink.length) moving = true;

            paint(time, spread);
            if (moving) run();
        }

        /* ---- Drawing -------------------------------------------------------- */

        function paint(time, spread) {
            brush.setTransform(ratio, 0, 0, ratio, 0, 0);
            brush.clearRect(0, 0, width + 1, height + 1); // The canvas can end in the middle of a pixel.
            const done = phase !== 'draw';
            const thick = clamp(height / 130, 3, 9);

            // The five levels and the years.
            brush.font = '500 ' + letter + 'px ' + font;
            brush.textBaseline = 'middle';
            for (let s = 1; s <= 5; s++) {
                brush.globalAlpha = 0.17;
                brush.fillStyle = colours.ink;
                brush.fillRect(letter * 2.1, Math.round(level(s)), width - letter * 2.1, 1);
                brush.globalAlpha = 1;
                brush.fillStyle = colours.muted;
                brush.textAlign = 'left';
                brush.fillText(s + '★', 0, level(s));
            }
            const every = Math.ceil(letter * 2.9 / step), lit = hand || hover >= 0 || done ? Math.round(focus) : -1;
            const half = brush.measureText('2026').width / 2 + 2; // The first and the last year stay on the chart in every font.
            brush.textAlign = 'center';
            films.forEach(function (one, i) {
                const near = lit >= 0 && Math.abs(i - lit) < every && i !== lit;
                if (i !== lit && (i % every || near || (i !== n - 1 && n - 1 - i < every && !((n - 1) % every)))) return;
                brush.fillStyle = i === lit ? colours.ink : colours.muted;
                brush.fillText(one.year, clamp(xOf(i), half, width - half), floor + letter * 1.15);
            });

            // The posters, the one in focus on top.
            const order = films.map(function (one, i) { return i; }).sort(function (a, b) { return Math.abs(b - focus) - Math.abs(a - focus); });
            order.forEach(function (i) { stand(i, spread, thick); });

            // The two lines, and between them how far they are apart.
            if (done) {
                brush.save();
                brush.beginPath();
                brush.rect(0, 0, head >= n - 1 ? width : Math.max(0, xOf(head)), height);
                brush.clip();
                if (friend) line(function (i) { return friend[i] ? level(friend[i]) : null; }, colours.friend, thick * 0.6, [thick * 2, thick * 1.6]);
                brush.strokeStyle = colours.ink;
                brush.lineWidth = Math.max(1.5, thick * 0.4);
                films.forEach(function (one, i) {
                    if (!mine[i] || Math.abs(mine[i] - one.score) <= 0.5) return;
                    brush.globalAlpha = i === picked && phase === 'done' ? 0.95 : 0.4;
                    brush.beginPath();
                    brush.moveTo(xOf(i), level(mine[i]));
                    brush.lineTo(xOf(i), y[i]);
                    brush.stroke();
                });
                brush.globalAlpha = 1;
                line(function (i) { return y[i]; }, colours.theirs, thick);
                brush.restore();
            }
            line(function (i) { return !mine[i] ? null : done ? level(mine[i]) : y[i]; }, colours.mine, thick);
            draught(time, thick);
            if (shows()) sample(thick);
        }

        /** The line of the example, with a point where a finger would be. */
        function sample(thick) {
            const end = Math.min(demo, n - 1);
            if (end < 0) return;
            brush.globalAlpha = clamp((n * 1.35 - demo) / n * 6, 0, 0.75);
            brush.strokeStyle = brush.fillStyle = colours.mine;
            brush.lineCap = brush.lineJoin = 'round';
            brush.lineWidth = thick;
            brush.beginPath();
            for (let i = 0; i < end; i += 0.2) brush.lineTo(xOf(i), example(i));
            brush.lineTo(xOf(end), example(end));
            brush.stroke();
            brush.beginPath();
            brush.arc(xOf(end), example(end), thick * 2, 0, 7);
            brush.fill();
            brush.globalAlpha *= 0.35;
            brush.beginPath();
            brush.arc(xOf(end), example(end), Math.max(20, thick * 5), 0, 7);
            brush.fill();
            brush.globalAlpha = 1;
        }

        /** One poster, on its foot. Near the focus it is larger. */
        function stand(i, spread, thick) {
            const grown = power * Math.exp(-0.5 * Math.pow((i - focus) / spread, 2));
            const w = wide + (lens - wide) * grown, h = w * 1.5;
            const x = clamp(xOf(i) - w / 2, 1, width - w - 1), up = Math.max(1, y[i] - h);
            boxes[i] = [x, up, w, h];
            const waits = phase === 'draw' && !mine[i] && !(hand && hand.draws && hand.at === i);
            const agrees = phase !== 'draw' && i <= head && mine[i] && Math.abs(mine[i] - films[i].score) <= 0.5;
            if (grown > 0.4) {
                brush.shadowColor = 'rgba(0, 0, 0, .65)';
                brush.shadowBlur = w * 0.25 * ratio;
                brush.shadowOffsetY = w * 0.06 * ratio;
            }
            brush.fillStyle = colours.ground;
            brush.fillRect(x - 1, up - 1, w + 2, h + 2);
            brush.shadowColor = 'transparent';
            brush.globalAlpha = waits ? 0.6 + 0.4 * Math.max(grown, clamp((floor - y[i]) / height * 4, 0, 1)) : 1;
            if (pictures[i].image) {
                brush.drawImage(pictures[i].image, x, up, w, h);
            } else {
                brush.globalAlpha *= 0.3;
                brush.fillStyle = colours.muted;
                brush.fillRect(x, up, w, h);
                brush.globalAlpha = 1;
                brush.fillStyle = colours.ink;
                brush.font = '600 ' + Math.round(w * 0.5) + 'px ' + font;
                brush.textAlign = 'center';
                brush.fillText(films[i].name.charAt(0), x + w / 2, up + h / 2);
            }
            brush.globalAlpha = 1;
            if (agrees || grown > 0.85) {
                brush.strokeStyle = agrees ? colours.theirs : colours.ink;
                brush.lineWidth = agrees ? thick * (0.45 + flash[i]) : 1.5;
                brush.strokeRect(x, up, w, h);
            }
        }

        /** A line through the points that exist. It never runs past a point. */
        function line(at, colour, thick, dash) {
            brush.strokeStyle = colour;
            brush.fillStyle = colour;
            brush.lineCap = brush.lineJoin = 'round';
            const draw = function (extra, shade) {
                brush.lineWidth = thick + extra;
                brush.strokeStyle = shade;
                let before = null;
                brush.beginPath();
                for (let i = 0; i < n; i++) {
                    const point = at(i);
                    if (point !== null && before !== null) {
                        const half = xOf(i) - step / 2;
                        brush.bezierCurveTo(half, before, half, point, xOf(i), point);
                    } else if (point !== null) {
                        brush.moveTo(xOf(i), point);
                    }
                    before = point;
                }
                brush.stroke();
            };
            if (!dash) draw(3, 'rgba(5, 11, 18, .72)');
            brush.setLineDash(dash || []);
            draw(0, colour);
            brush.setLineDash([]);
            for (let i = 0; i < n; i++) {
                const point = at(i);
                if (point === null) continue;
                brush.beginPath();
                brush.arc(xOf(i), point, thick * (dash ? 0.9 : 1.25), 0, 7);
                brush.fill();
            }
        }

        /** The movement of the hand itself, which fades. */
        function draught(time, thick) {
            if (ink.length < 2) return;
            brush.strokeStyle = colours.mine;
            brush.lineCap = 'round';
            for (let k = 1; k < ink.length; k++) {
                brush.globalAlpha = clamp(1 - (time - ink[k][2]) / 420, 0, 1) * 0.6;
                brush.lineWidth = thick * 2.4 * brush.globalAlpha + 1;
                brush.beginPath();
                brush.moveTo(ink[k - 1][0], ink[k - 1][1]);
                brush.lineTo(ink[k][0], ink[k][1]);
                brush.stroke();
            }
            brush.globalAlpha = 1;
        }

        /* ---- The card and the words ------------------------------------------ */

        function fill(element, value) {
            element.style.setProperty('--fill', value * 20 + '%');
            element.setAttribute('role', 'img');
            element.setAttribute('aria-label', value ? stars(value) : 'no score');
        }

        /** Show a film on the card. */
        function pick(i) {
            const one = films[i];
            picked = i;
            film.firstElementChild.textContent = one.name;
            film.lastElementChild.textContent = one.year;
            range.value = mine[i];
            range.setAttribute('aria-label', 'Your score for ' + one.name + ', ' + one.year);
            range.setAttribute('aria-valuetext', mine[i] ? stars(mine[i]) : 'no score');
            fill(mineStars, mine[i]);
            fill(theirStars, one.score);
            if (phase !== 'draw') {
                take.textContent = one.take ? '“' + one.take + '”' : '';
                read.firstElementChild.textContent = 'Read the review of ' + one.name;
                read.href = one.url;
            }
            sharpen();
            run();
        }

        function scored() { return mine.filter(Boolean).length; }

        /** The line under the chart, while the reader draws. */
        function tell() {
            const left = n - scored();
            root.classList.toggle('has-line', left < n);
            show.disabled = n - left < LEAST;
            say.textContent = left === n
                ? (friend ? 'A friend sent you a line. Draw yours first, then see both.' : 'Each poster stands on your score.')
                : left ? left + (left === 1 ? ' film has no score. Tap it.' : ' films have no score. Tap one.') : 'Tap a film to change its score.';
        }

        function give(i, value) {
            if (mine[i] === value) return;
            mine[i] = value;
            window.clearTimeout(saving);
            saving = context.timeout(save, 250);
        }

        function save() {
            const all = recall(SCORES);
            films.forEach(function (one, i) {
                if (mine[i]) all[one.key] = mine[i]; else delete all[one.key];
            });
            keep(SCORES, all);
        }

        /* ---- The hand --------------------------------------------------------- */

        function spot(event) {
            const box = canvas.getBoundingClientRect();
            return { x: event.clientX - box.left, y: event.clientY - box.top };
        }

        /** The film whose poster is at this place: a large one first, because it covers others. */
        function posterAt(point) {
            const holds = function (i) {
                const box = boxes[i];
                return point.x > box[0] - 4 && point.x < box[0] + box[2] + 4 && point.y > box[1] - 8 && point.y < box[1] + box[3] + 14;
            };
            const large = clamp(Math.round(focus), 0, n - 1), own = column(point.x);
            return power > 0.5 && holds(large) ? large : holds(own) ? own : -1;
        }

        function begin() {
            if (!hand || hand.draws || phase !== 'draw') return;
            hand.draws = true;
            window.clearTimeout(hand.timer);
            try { canvas.setPointerCapture(hand.id); } catch (error) { /* The finger has left. */ }
            stroke();
        }

        /** The hand is over a film, and has perhaps passed others since the last time. */
        function stroke() {
            const across = Math.abs(hand.x - hand.startX), along = Math.abs(hand.y - hand.startY);
            // A hand that took hold of one poster moves only that one, until it goes on to the next.
            if (hand.one >= 0 && (across > Math.max(step, 36) || (across > along && across > step * 0.6))) hand.one = -1;
            const i = hand.one >= 0 ? hand.one : column(hand.x);
            hand.foot = hand.y + hand.lift * clamp(1 - across / Math.max(step, 36), 0, 1);
            if (hand.at >= 0 && Math.abs(i - hand.at) > 1) {
                const way = Math.sign(i - hand.at);
                for (let k = hand.at + way; k !== i; k += way) give(k, scoreAt(hand.from + (hand.foot - hand.from) * (k - hand.at) / (i - hand.at)));
            }
            hand.at = i;
            hand.from = hand.foot;
            give(i, scoreAt(hand.foot));
            ink.push([hand.x, clamp(hand.foot, top, floor), performance.now()]);
            pick(i);
            tell();
        }

        function down(event) {
            if (event.button || hand || phase === 'show') return;
            const point = spot(event), one = phase === 'draw' ? posterAt(point) : -1;
            hand = { id: event.pointerId, x: point.x, y: point.y, startX: point.x, startY: point.y, at: -1, one: one, lift: one < 0 ? 0 : y[one] - point.y, foot: point.y, from: point.y, draws: false, timer: 0 };
            hover = -1;
            ink = []; // A quick second touch leaves no mark from where the first one ended.
            // A finger on a poster, or where the first line begins, means the chart. In other places it can also move the page.
            if (phase === 'done') pick(column(point.x));
            else if (event.pointerType === 'mouse' || one >= 0 || (point.x < Math.max(56, width * 0.1) && !mine.some(Boolean))) begin();
            else hand.timer = context.timeout(begin, HOLD);
            run();
        }

        function move(event) {
            const point = spot(event);
            if (!hand) {
                if (event.pointerType !== 'mouse' || phase === 'show') return;
                hover = column(point.x);
                if (hover !== picked) pick(hover);
                canvas.style.cursor = phase === 'draw' && posterAt(point) >= 0 ? 'grab' : '';
                run();
                return;
            }
            if (event.pointerId !== hand.id) return;
            hand.x = point.x;
            hand.y = point.y;
            if (phase === 'done') {
                const i = column(point.x);
                if (i !== picked) pick(i);
            } else if (hand.draws) {
                stroke();
            } else {
                const across = Math.abs(point.x - hand.startX), along = Math.abs(point.y - hand.startY);
                if (across > 4 && across >= along * 0.8) {
                    hand.x = hand.startX;
                    hand.y = hand.startY;
                    begin();
                    hand.x = point.x;
                    hand.y = point.y;
                    stroke();
                } else if (along > 9) {
                    window.clearTimeout(hand.timer); // The reader moves the page.
                }
            }
            run();
        }

        function up(event) {
            if (!hand || event.pointerId !== hand.id) return;
            if (!hand.draws && event.type === 'pointerup' && Math.abs(hand.y - hand.startY) < 10) begin(); // A tap.
            window.clearTimeout(hand.timer);
            hand = null;
            if (phase === 'draw') tell();
            run();
        }

        /* ---- The line of the site ----------------------------------------------- */

        function agreed(scores, until) {
            return films.filter(function (one, i) { return i <= until && mine[i] && scores(i) && Math.abs(mine[i] - scores(i)) <= 0.5; }).length;
        }
        function site(i) { return films[i].score; }

        function tally(until) { count.textContent = agreed(site, until) + ' of ' + scored(); }

        function reveal() {
            if (phase !== 'draw' || scored() < LEAST) return;
            window.clearTimeout(saving);
            save();
            phase = 'show';
            head = -0.6;
            compare();
            tally(-1);
            // On a phone the result ends below the screen: bring it up, as far as the card stays in view.
            const below = result.getBoundingClientRect().bottom + 14 - window.innerHeight;
            const room = film.getBoundingClientRect().top - 12 - parseFloat(window.getComputedStyle(root).scrollMarginTop);
            if (below > 0) window.scrollBy({ top: Math.min(below, room), behavior: calm.matches ? 'instant' : 'smooth' });
            if (calm.matches) finish(); else run();
        }

        function advance(passed) {
            const before = Math.floor(head);
            head += passed * n / clamp(n * 190, 1500, 4600);
            for (let i = Math.max(0, before + 1); i <= Math.min(n - 1, Math.floor(head)); i++) {
                if (mine[i] && Math.abs(mine[i] - films[i].score) <= 0.5) flash[i] = 1;
                tally(i);
            }
            if (head >= n - 0.4) finish();
        }

        /** What the two lines say about each other. It takes its place before the line comes, and shows after it. */
        function compare() {
            const some = scored();
            const kinder = films.reduce(function (sum, one, i) { return sum + (mine[i] ? mine[i] - one.score : 0); }, 0) / some;
            const far = films.reduce(function (best, one, i) {
                const gap = mine[i] ? Math.abs(mine[i] - one.score) : -1;
                return gap > best[1] ? [i, gap] : best;
            }, [0, -1]);
            const words = ['films on which you agree with Lunara Film, give or take half a star.'];
            if (far[1] > 0.5) words.push('The biggest gap is ' + films[far[0]].name + '.');
            const apart = Math.abs(kinder).toFixed(1).replace(/\.0$/, '');
            if (Math.abs(kinder) >= 0.15) words.push('On average, you give ' + apart + (apart === '1' ? ' star' : ' stars') + (kinder > 0 ? ' more.' : ' less.'));
            if (friend) words.push('You and your friend agree on ' + agreed(function (i) { return friend[i]; }, n) + ' of ' + films.filter(function (one, i) { return friend[i] && mine[i]; }).length + '.');
            say.textContent = words.join(' ');
            root.classList.add('is-shown');
            root.classList.remove('is-told');
            result.hidden = false;
            show.hidden = true;
            pick(far[0]);
        }

        /** The line of the site is there. */
        function finish() {
            phase = 'done';
            head = n;
            tally(n);
            root.classList.add('is-told');
            films.forEach(function (one, i) {
                let own = one.link.querySelector('.lunara-draw-line-own');
                if (!own) {
                    own = document.createElement('span');
                    own.className = 'lunara-draw-line-own';
                    one.link.append(own);
                }
                own.textContent = 'You: ' + (mine[i] ? stars(mine[i]) : 'no score');
            });
            const lines = recall(LINES);
            lines[id] = [n, scored(), agreed(site, n)];
            keep(LINES, lines);
            list.hidden = false;
            run();
        }

        /** Back to the reader's own line, to draw over it. */
        function redraw() {
            phase = 'draw';
            head = -1;
            root.classList.remove('is-shown', 'is-told');
            result.hidden = true;
            list.hidden = true;
            show.hidden = false;
            tell();
            pick(picked);
        }

        /* ---- A shared line --------------------------------------------------------- */

        /** One sign for each film, from the oldest review to the newest: the score in half stars. */
        function code() {
            return films.map(function (one, i) { return [one.age, mine[i]]; }).sort(function (a, b) { return a[0] - b[0]; }).map(function (pair) { return (pair[1] * 2).toString(11); }).join('');
        }

        function readFriend() {
            const found = /[#&]line=([0-9a]+)/.exec(window.location.hash);
            if (!found || found[1].length > n) return null;
            const scores = films.map(function (one) { return (parseInt(found[1].charAt(one.age), 11) || 0) / 2; });
            return scores.filter(Boolean).length >= LEAST ? scores : null;
        }

        async function send() {
            const squares = films.map(function (one, i) {
                const gap = mine[i] ? Math.abs(mine[i] - one.score) : 9;
                return gap === 0 ? '🟨' : gap === 0.5 ? '🟦' : gap === 9 ? '⬜' : '⬛';
            }).join('');
            const text = (director ? director + ': ' : '') + 'I agree with Lunara Film on ' + agreed(site, n) + ' of ' + scored() + ' films.\n' + squares;
            const url = root.dataset.page.split('#')[0] + '#line=' + code();
            const label = share.textContent;
            try {
                if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
                    await navigator.share({ text: text, url: url });
                    return;
                }
                await navigator.clipboard.writeText(text + '\n' + url);
                share.textContent = 'Copied';
            } catch (error) {
                if (error && error.name === 'AbortError') return;
                share.textContent = 'Copy the address of this page';
                window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search + '#line=' + code());
            }
            context.timeout(function () { share.textContent = label; }, 2600);
        }

        /* ---- Start -------------------------------------------------------------------- */

        function stop() { hand = null; }

        root.classList.add('is-on');
        list.open = false;
        list.hidden = true;
        measure();
        films.forEach(function (one, i) { y[i] = level(mine[i]); });
        tell();
        pick(friend || !mine.some(Boolean) ? 0 : picked);

        const past = recall(LINES);
        if (more) more.querySelectorAll('[data-line]').forEach(function (link) {
            const line = past[link.dataset.line];
            if (!Array.isArray(line)) return;
            link.classList.add('is-drawn');
            link.querySelector('small').textContent = line[2] + ' of ' + line[1];
        });
        // A line from an earlier visit, unless a new review has come since.
        if (Array.isArray(past[id]) && past[id][0] === n && scored() >= LEAST) {
            phase = 'done';
            compare();
            finish();
            films.forEach(function (one, i) { y[i] = level(one.score); });
        }

        context.on(canvas, 'pointerdown', down);
        context.on(canvas, 'pointermove', move);
        context.on(canvas, 'pointerup', up);
        context.on(canvas, 'pointercancel', up);
        context.on(canvas, 'lostpointercapture', up);
        context.on(canvas, 'pointerleave', function (event) {
            if (event.pointerType !== 'mouse' || hand) return;
            hover = -1;
            run();
        });
        // The browser scrolls the page under a finger that draws, unless each movement is taken from it.
        context.on(canvas, 'touchstart', function (event) { if (event.cancelable && hand && hand.draws) event.preventDefault(); }, { passive: false });
        context.on(canvas, 'touchmove', function (event) {
            if (event.cancelable && hand && (hand.draws || (phase === 'done' && Math.abs(hand.x - hand.startX) > Math.abs(hand.y - hand.startY)))) event.preventDefault();
        }, { passive: false });

        // The stars on the card.
        let held = false;
        const rate = function (event) {
            const box = mineStars.getBoundingClientRect();
            give(picked, clamp(Math.ceil((event.clientX - box.left) / box.width * 10) / 2, 0, 5));
            pick(picked);
            tell();
        };
        context.on(marks, 'pointerdown', function (event) {
            if (phase !== 'draw' || event.button) return;
            held = event.pointerType === 'mouse';
            if (held) rate(event);
        });
        context.on(marks, 'pointermove', function (event) { if (held && phase === 'draw') rate(event); });
        context.on(window, 'pointerup', function () { held = false; });
        context.on(marks, 'click', function (event) { if (phase === 'draw' && event.target !== range) rate(event); });
        context.on(range, 'input', function () {
            give(picked, Number(range.value));
            pick(picked);
            tell();
        });
        context.on(range, 'keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            pick((picked + 1) % n);
        });
        context.on(range, 'focus', run);
        context.on(range, 'blur', run);
        root.querySelectorAll('.lunara-draw-line-step').forEach(function (button) {
            context.on(button, 'click', function () {
                if (phase === 'show') return;
                pick((picked + Number(button.dataset.step) + n) % n);
                const one = films[picked];
                spoken.textContent = one.name + ', ' + one.year + '. You: ' + (mine[picked] ? stars(mine[picked]) : 'no score') + '.' + (phase === 'done' ? ' Lunara Film: ' + stars(one.score) + '.' : '');
            });
        });

        // Each of these buttons goes away when it is used. The keyboard goes on from what comes in its place.
        context.on(show, 'click', function (event) {
            reveal();
            spoken.textContent = agreed(site, n) + ' of ' + scored() + ' ' + say.textContent;
            if (!event.detail) read.focus({ preventScroll: true });
        });
        context.on(again, 'click', function (event) {
            redraw();
            if (!event.detail) range.focus({ preventScroll: true });
        });
        context.on(share, 'click', send);
        context.on(window, 'blur', stop);
        context.cleanup(function () { window.cancelAnimationFrame(running); });

        const near = context.observe(new IntersectionObserver(function (entries) {
            if (!entries.some(function (entry) { return entry.isIntersecting; })) return;
            near.disconnect();
            fetchPosters();
            sharpen();
        }, { rootMargin: '700px 0px' }));
        near.observe(stage);

        context.observe(new IntersectionObserver(function (entries) {
            seen = entries[entries.length - 1].isIntersecting;
            demo = -0.2 * n;
            demos = 0;
            run();
        })).observe(stage);

        const fit = function () {
            const box = canvas.getBoundingClientRect();
            if (Math.abs(box.width - width) < 1 && Math.abs(box.height - height) < 1 && ratio === Math.min(3, window.devicePixelRatio || 1)) return;
            measure();
            films.forEach(function (one, i) { y[i] = goal(i); speed[i] = 0; });
            fetchPosters();
            sharpen();
            run();
        };
        context.observe(new ResizeObserver(fit)).observe(stage);
        context.on(window, 'resize', fit);

        if (friend) root.scrollIntoView({ block: 'start', behavior: 'instant' });
    }

    window.LunaraApp.register('draw-line', function (page, context) {
        page.querySelectorAll('[data-lunara-draw-line]').forEach(function (root) { mount(root, context); });
    });
}());
