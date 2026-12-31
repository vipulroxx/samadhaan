/* Samadhaan: everything that moves. No libraries; every page works without this file,
   except home-care reminders, search and the helper. */
(function () {
'use strict';
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const readJson = id => { const n = document.getElementById(id); return n ? JSON.parse(n.textContent) : {}; };
const data = readJson('app-data');
const t = (s, ...a) => a.reduce((o, v) => o.replace('%s', () => v), (data.dict || {})[s] || s);
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const speechLang = data.lang === 'hi' ? 'hi-IN' : 'en-IN';

/** Build an element; text always goes in as text, never as HTML. */
function el(tag, props = {}, ...kids) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) k in n ? (n[k] = v) : n.setAttribute(k, v);
    n.append(...kids.filter(k => k != null));
    return n;
}
// Storage can be blocked or hold something unexpected; the page must still work.
const key = k => 'samadhaan.' + (data.user || 0) + '.' + k;
const load = (k, d) => { try { return JSON.parse(localStorage.getItem(key(k))) ?? d; } catch (e) { return d; } };
const save = (k, v) => { try { localStorage.setItem(key(k), JSON.stringify(v)); } catch (e) { /* not kept */ } };

function toast(text, action, onAction, ms = 6000) {
    let box = $('.toasts');
    if (!box) document.body.append(box = el('div', { className: 'toasts', role: 'status' }));
    const n = el('div', { className: 'toast' }, el('span', {}, text));
    if (action) n.append(el('button', { type: 'button', onclick() { n.remove(); onAction(); } }, action));
    box.append(n);
    setTimeout(() => n.remove(), ms);
}
function dialog(cls, title, ...body) {
    const d = el('dialog', { className: cls });
    d.append(el('div', { className: 'dlg-head' }, el('h2', {}, title),
        el('button', { type: 'button', className: 'icon-btn', onclick: () => d.close() }, t('Close'))), ...body);
    d.addEventListener('click', e => { if (e.target === d) d.close(); });
    document.body.append(d);
    return d;
}

/* ---- Language and theme ---- */
const cookie = (k, v) => { document.cookie = `${k}=${v}; path=/; max-age=31536000; samesite=lax${location.protocol === 'https:' ? '; secure' : ''}`; };
$$('[data-lang]').forEach(b => b.addEventListener('click', () => {
    cookie('lang', b.dataset.lang);
    // A page made by a submitted form must not be sent twice.
    /submit\.php$/.test(location.pathname) ? location.assign('past.php') : location.reload();
}));
$$('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    const go = () => { document.documentElement.dataset.theme = next; };
    cookie('theme', next);
    document.startViewTransition && !calm ? document.startViewTransition(go) : go();
}));

/* ---- Skyline: gold windows are solved concerns, pink ones are open ---- */
function drawSkyline(box) {
    const W = Math.round(box.clientWidth), H = Math.round(box.clientHeight);
    if (!W || box.dataset.w === String(W)) return;
    box.dataset.w = W;
    let seed = 11;
    const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
    const NS = 'http://www.w3.org/2000/svg';
    const add = (p, tag, a) => { const n = document.createElementNS(NS, tag); for (const k in a) n.setAttribute(k, a[k]); p.append(n); return n; };
    const svg = add(box, 'svg', { viewBox: `0 0 ${W} ${H}` });
    const slots = [];
    for (let x = -8, i = 0; x < W; i++) {
        const cols = 2 + Math.floor(rnd() * 3), w = cols * 17 + 13, h = H * (0.35 + rnd() * 0.6), y = H - h;
        const g = add(svg, 'g', { class: 'bld', style: `animation-delay:${i * 45}ms` });
        const c = 'b' + (i % 2), roof = Math.floor(rnd() * 3);
        add(g, 'rect', { class: c, x, y, width: w, height: h + 2, rx: 3 });
        if (roof === 0) add(g, 'path', { class: c, d: `M${x} ${y + 3}Q${x + w / 2} ${y - 26} ${x + w} ${y + 3}Z` });
        if (roof === 1) { add(g, 'rect', { class: c, x: x + w / 2 - 9, y: y - 13, width: 18, height: 10, rx: 2 }); add(g, 'path', { class: c, d: `M${x + w / 2 - 6} ${y - 4}h2v6h-2zM${x + w / 2 + 4} ${y - 4}h2v6h-2z` }); }
        for (let r = 0; y + 13 + r * 20 < H - 14; r++) for (let q = 0; q < cols; q++)
            slots.push(add(g, 'rect', { class: 'w', x: x + 10 + q * 17, y: y + 13 + r * 20, width: 9, height: 11, rx: 1.5 }));
        x += w + 4;
    }
    for (let i = slots.length - 1; i > 0; i--) { const j = Math.floor(rnd() * (i + 1)); [slots[i], slots[j]] = [slots[j], slots[i]]; }
    let done = +box.dataset.done, open = +box.dataset.open;
    if (box.dataset.done === undefined) { done = Math.round(slots.length * 0.42); open = Math.round(slots.length * 0.08); }
    const fit = Math.min(1, slots.length / Math.max(1, done + open));
    done = Math.ceil(done * fit); open = Math.ceil(open * fit);
    slots.forEach((s, i) => { if (i < open) { s.setAttribute('class', 'pink'); s.style.animationDelay = `-${rnd() * 3}s`; } else if (i < open + done) s.setAttribute('class', 'gold'); });
    while (box.children.length > 1) box.firstChild.remove();
}
const skies = $$('.skyline');
skies.forEach(drawSkyline);
let skyTimer;
addEventListener('resize', () => { clearTimeout(skyTimer); skyTimer = setTimeout(() => skies.forEach(drawSkyline), 200); });

/* ---- Motion ---- */
document.addEventListener('pointermove', e => {
    const g = e.target.closest?.('.glow, .tilt');
    if (!g) return;
    const r = g.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
    g.style.setProperty('--mx', x + 'px'); g.style.setProperty('--my', y + 'px');
    if (g.classList.contains('tilt') && !calm && e.pointerType === 'mouse') {
        g.style.transform = `rotateY(${(x / r.width - 0.5) * 16}deg) rotateX(${(0.5 - y / r.height) * 16}deg) translateY(-3px)`;
        g.onpointerleave = () => { g.style.transform = ''; };
    }
}, { passive: true });
if (!calm && 'IntersectionObserver' in window) {
    const seen = new IntersectionObserver(list => list.forEach(i => { if (i.isIntersecting) { i.target.classList.add('in'); seen.unobserve(i.target); } }), { rootMargin: '0px 0px -30px' });
    $$('main > .card, main > section:not(.hero):not(#raise), .charts > .card, .number').forEach(n => {
        if (n.getBoundingClientRect().top > innerHeight) { n.classList.add('reveal'); seen.observe(n); }
    });
    // Printing or jumping to a section shows everything.
    addEventListener('beforeprint', () => $$('.reveal').forEach(n => n.classList.add('in')));
    $$('[data-num]').forEach(n => {
        const end = +n.dataset.num, t0 = performance.now();
        if (end < 2) return;
        (function step(now) { const p = Math.min(1, (now - t0) / 900); n.textContent = Math.round(end * (1 - (1 - p) ** 3)); if (p < 1) requestAnimationFrame(step); })(t0);
        setTimeout(() => { n.textContent = end; }, 1200);
    });
}
function celebrate() {
    if (calm) return;
    const c = el('canvas', { className: 'confetti' }), x = c.getContext('2d');
    c.width = innerWidth; c.height = innerHeight;
    document.body.append(c);
    const col = ['#ffd45e', '#ff7db0', '#ffffff', '#d6246e', '#e7ab1f'];
    const bits = Array.from({ length: 130 }, (_, i) => ({ x: c.width / 2, y: c.height * 0.35, vx: (Math.random() - 0.5) * 17, vy: -Math.random() * 13 - 3, r: Math.random() * 6, s: 6 + Math.random() * 7, c: col[i % 5] }));
    const t0 = performance.now();
    (function fall(now) {
        x.clearRect(0, 0, c.width, c.height);
        for (const b of bits) { b.x += b.vx; b.y += b.vy; b.vy += 0.32; b.vx *= 0.99; b.r += 0.12; x.save(); x.translate(b.x, b.y); x.rotate(b.r); x.fillStyle = b.c; x.fillRect(-b.s / 2, -b.s / 4, b.s, b.s / 2); x.restore(); }
        now - t0 < 3200 ? requestAnimationFrame(fall) : c.remove();
    })(t0);
}
if ($('[data-celebrate]')) celebrate();
const once = $('[data-celebrate-once]');
if (once) { const seen = load('party', []); if (!seen.includes(once.dataset.celebrateOnce)) { celebrate(); save('party', [...seen, once.dataset.celebrateOnce].slice(-200)); } }

const tip = el('div', { className: 'tip', hidden: true });
document.body.append(tip);
document.addEventListener('pointermove', e => {
    const n = e.target.closest?.('[data-tip]');
    tip.hidden = !n;
    if (!n) return;
    tip.textContent = n.dataset.tip;
    const half = tip.offsetWidth / 2 + 8;
    tip.style.left = Math.min(innerWidth - half, Math.max(half, e.clientX)) + 'px'; tip.style.top = e.clientY + 'px';
}, { passive: true });

/* ---- Small helpers on pages ---- */
$$('.pass').forEach(p => {
    const i = $('input', p);
    const b = el('button', { type: 'button', onclick() { const show = i.type === 'password'; i.type = show ? 'text' : 'password'; b.textContent = t(show ? 'Hide' : 'Show'); } }, t('Show'));
    p.append(b);
});
const strong = $('[data-strength]');
if (strong) strong.addEventListener('input', () => {
    const v = strong.value, n = v.length < 8 ? 1 : 1 + (v.length >= 12) + (/\d/.test(v) && /[a-z]/i.test(v)) + /[^a-z0-9]/i.test(v);
    const box = $('.strength');
    $('i', box).style.setProperty('--s', (v ? n * 25 : 0) + '%');
    $('span', box).textContent = v.length < 8 ? t('At least 8 characters') : t(['Weak', 'Fair', 'Good', 'Strong'][n - 1]);
});
const match = $('[data-match]');
if (match) { const a = document.getElementById(match.dataset.match), check = () => match.setCustomValidity(match.value && match.value !== a.value ? t('The two passwords are different') : ''); match.addEventListener('input', check); a.addEventListener('input', check); }

document.addEventListener('click', async e => {
    const b = e.target.closest?.('[data-print], [data-copy], [data-speak], [data-zoom]');
    if (!b) return;
    if ('print' in b.dataset) print();
    if (b.dataset.copy) { try { await navigator.clipboard.writeText(b.dataset.copy); toast(t('Copied')); } catch (x) { toast(t('Could not copy. Select the number instead.')); } }
    if ('speak' in b.dataset) {
        if (!('speechSynthesis' in window)) return toast(t('This browser cannot read aloud.'));
        if (speechSynthesis.speaking) return speechSynthesis.cancel();
        const text = $('[data-say]').innerText, u = new SpeechSynthesisUtterance(text);
        u.lang = /[\u0900-\u097F]/.test(text) ? 'hi-IN' : 'en-IN';
        speechSynthesis.speak(u);
    }
    if ('zoom' in b.dataset) { const d = dialog('zoom', '', $('img', b).cloneNode()); d.addEventListener('close', () => d.remove()); d.showModal(); }
});
$$('.compare input').forEach(i => i.addEventListener('input', () => i.parentNode.style.setProperty('--cut', i.value + '%')));
const here = location.pathname.split('/').pop();
$$('.bottom a').forEach(a => { if (!a.classList.contains('bottom-main') && a.getAttribute('href') === here) { a.classList.add('now'); a.setAttribute('aria-current', 'page'); } });

/* ---- Photos: shrink before upload, which also drops the location stored in them ---- */
async function shrink(file) {
    const bmp = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const k = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
    const c = el('canvas', { width: Math.round(bmp.width * k), height: Math.round(bmp.height * k) }), x = c.getContext('2d');
    x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bmp, 0, 0, c.width, c.height);
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.85));
    return { file: new File([blob], 'photo.jpg', { type: 'image/jpeg' }), url: c.toDataURL('image/jpeg', 0.8) };
}
$$('[data-drop]').forEach(zone => {
    const input = $('input', zone), img = $('img', zone);
    let turn = 0;
    async function take(file) {
        const mine = ++turn, form = zone.closest('form');
        img.hidden = true;
        if (!file) return;
        // Hold the submit buttons until the smaller photo is in place.
        const buttons = $$('[type=submit]', form);
        buttons.forEach(b => { b.disabled = true; });
        try {
            const out = await shrink(file);
            if (mine !== turn) return;
            const dt = new DataTransfer();
            dt.items.add(out.file); input.files = dt.files;
            img.src = out.url; img.hidden = false;
        } catch (e) {
            if (mine !== turn) return;
            input.value = '';
            toast(t('That file is not a photo this browser can open. Use JPG or PNG.'));
        } finally { if (mine === turn) buttons.forEach(b => { b.disabled = false; }); }
    }
    input.addEventListener('change', () => take(input.files[0]));
    ['dragenter', 'dragover'].forEach(n => zone.addEventListener(n, e => { e.preventDefault(); zone.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(n => zone.addEventListener(n, () => zone.classList.remove('over')));
    zone.addEventListener('drop', e => { e.preventDefault(); if (e.dataTransfer.files[0]) take(e.dataTransfer.files[0]); });
});

/* ---- Raise a concern, step by step ---- */
const PHRASES = {
    civil: ['Water is seeping through the wall.', 'Plaster is falling.', 'The door or window does not close.'],
    electrical: ['There is no power in one room.', 'The staircase light is not working.', 'A switch is sparking.'],
    plumbing: ['The tap keeps leaking.', 'The drain is blocked.', 'Water pressure is very low.'],
    housekeeping: ['Garbage has not been collected.', 'The staircase needs cleaning.', 'The grass needs cutting.'],
    others: ['Stray animals are entering the building.', 'The street light is broken.', 'There is too much noise at night.'],
};
const wiz = $('[data-wizard]');
if (wiz) {
    const steps = $$('.step', wiz), marks = $$('.steps li', wiz), houses = readJson('houses');
    const type = $('#house-type'), num = $('#house-number'), text = $('#concern'), file = $('[type=file]', wiz);
    const back = $('[data-back]', wiz), next = $('[data-next]', wiz), send = $('[type=submit]', wiz);
    const cat = () => ($('[name=category]:checked', wiz) || {}).value;
    let at = 0;
    // Without a house list (houses is null) both fields are typed.
    const fillNumbers = v => { if (!houses) { if (v) num.value = v; return plate(); } num.replaceChildren(...houses[type.value].map(n => el('option', {}, n))); if (houses[type.value].includes(v)) num.value = v; plate(); };
    const plate = () => { $('[data-plate]').textContent = (type.value + num.value).toUpperCase(); };
    const keep = () => save('draft', { cat: cat(), text: text.value });
    const left = () => { $('[data-left]').textContent = t('%s letters left', 2000 - text.value.length); };
    function phrases() {
        $('[data-phrases]').replaceChildren(...(PHRASES[cat()] || []).map(p => el('button', { type: 'button', className: 'btn btn-small', onclick() {
            text.value = (text.value.trim() + ' ' + t(p)).trim().slice(0, 2000); left(); keep(); text.focus();
        } }, t(p))));
    }
    function show(i, focus) {
        at = i;
        steps.forEach((s, n) => s.classList.toggle('now', n === i));
        marks.forEach((m, n) => m.classList.toggle('on', n <= i));
        back.hidden = i === 0; next.hidden = i === 3; send.hidden = i !== 3;
        if (i === 3) {
            const rows = [['Category', $('.cat:has(:checked) b', wiz)?.textContent], ['House', (type.value + num.value).toUpperCase()], ['Details', text.value.trim().slice(0, 90)]];
            $('[data-review]').replaceChildren(...rows.map(([a, b]) => el('div', {}, el('dt', {}, t(a)), el('dd', {}, b || ''))));
        }
        if (focus) $('input:checked, select, textarea, input', steps[i])?.focus({ preventScroll: true });
    }
    // The server trims the text, so spaces alone do not count.
    const checkText = () => text.setCustomValidity(text.value && !text.value.trim() ? t('Please explain the problem') : '');
    function ok() { checkText(); const bad = $$('input, select, textarea', steps[at]).find(i => !i.checkValidity()); if (bad) bad.reportValidity(); return !bad; }
    wiz.classList.add('live');
    const draft = load('draft', {}), home = load('house', {});
    if (houses ? houses[home.type] : home.type) type.value = home.type;
    fillNumbers(home.number);
    if (draft.text) text.value = draft.text;
    const saved = draft.cat && $(`[name=category][value="${CSS.escape(draft.cat)}"]`, wiz);
    if (saved) saved.checked = true;
    type.addEventListener(houses ? 'change' : 'input', () => fillNumbers());
    num.addEventListener(houses ? 'change' : 'input', plate);
    text.addEventListener('input', () => { checkText(); left(); keep(); });
    $$('[name=category]', wiz).forEach(r => {
        r.addEventListener('change', () => { phrases(); keep(); });
        // A tap moves on; arrow keys only choose.
        r.addEventListener('click', e => { if (e.detail) setTimeout(() => at === 0 && show(1, true), 380); });
    });
    next.addEventListener('click', () => { if (ok()) show(at + 1, true); });
    back.addEventListener('click', () => show(at - 1, true));
    wiz.addEventListener('keydown', e => { if (e.key === 'Enter' && at < 3 && e.target.matches('input, select')) { e.preventDefault(); next.click(); } });
    wiz.addEventListener('submit', e => {
        if (!file.files.length) { e.preventDefault(); return; }
        save('house', { type: type.value, number: num.value });
        send.disabled = true;
        setTimeout(() => { send.disabled = false; }, 15000);
    });
    addEventListener('pageshow', () => { send.disabled = false; });
    phrases(); left(); show(0);
    if (draft.text) toast(t('Your unfinished concern is still here.'), t('Clear'), () => { text.value = ''; keep(); left(); });

    const Rec = window.SpeechRecognition || window.webkitSpeechRecognition, mic = $('[data-dictate]');
    if (Rec) {
        let rec = null;
        mic.hidden = false;
        mic.addEventListener('click', () => {
            if (rec) return rec.stop();
            rec = new Rec(); rec.lang = speechLang; mic.classList.add('listening');
            rec.onresult = e => { text.value = (text.value.trim() + ' ' + e.results[0][0].transcript).trim().slice(0, 2000); left(); keep(); };
            rec.onerror = () => toast(t('Could not hear you. Check the microphone, or type instead.'));
            rec.onend = () => { rec = null; mic.classList.remove('listening'); };
            rec.start();
        });
    }
}
if ($('[data-clear-draft]')) save('draft', {});

/* ---- People: tick many at once ---- */
const movers = $('[data-movers]');
if (movers) {
    const ticks = $$('[name="ids[]"]', movers), all = $('[data-all]', movers), bar = $('.move-bar', movers);
    const count = () => {
        const n = ticks.filter(i => i.checked).length;
        all.checked = n === ticks.length; all.indeterminate = n > 0 && n < ticks.length;
        if (bar) { bar.hidden = !n; $('[data-ticked]', bar).textContent = t('%s ticked', n); }
    };
    all.closest('label').hidden = false;
    all.addEventListener('change', () => { ticks.forEach(i => { i.checked = all.checked; }); count(); });
    movers.addEventListener('change', e => { if (ticks.includes(e.target)) count(); });
    addEventListener('pageshow', count);
    count();
}

/* ---- Search, filter and sort concerns ---- */
const cards = () => $$('[data-concern]');
const STATUS = { open: 'NOT STARTED', ongoing: 'ONGOING', done: 'COMPLETED' };
const CSV_HEAD = ['Concern ID', 'Name', 'House', 'Category', 'Concern', 'Raised on', 'Attended on', 'Attended by', 'Agency', 'Cost', 'Status'];
const filters = $('[data-filters]');
let table = false, tableMax = 25;
const STATUS_NAME = { open: 'Not started', ongoing: 'Ongoing', done: 'Completed' };
const properName = s => String(s || '').toLowerCase().replace(/(^|\s)\S/g, c => c.toUpperCase());
const avatar = name => el('span', { className: 'avatar tone-' + new TextEncoder().encode(name).length % 4, 'aria-hidden': 'true' },
    name.trim().split(/\s+/).slice(0, 2).map(w => [...w][0] || '').join('').toUpperCase());
/** The admin table: a few rich columns; the CSV keeps every field. */
function drawTable(wrap, list) {
    const sort = $('[data-sort]');
    const cell = (label, cls, ...kids) => el('td', { className: cls, 'data-label': t(label) }, ...kids);
    const sorter = (label, now, to, cls) => el('th', { scope: 'col', className: cls, 'aria-sort': now }, el('button', { type: 'button', 'data-sorts': label, onclick() {
        sort.value = to; applyFilters(); $(`[data-sorts="${label}"]`, wrap).focus();
    } }, t(label), el('i', { 'aria-hidden': 'true' }, now === 'ascending' ? '↑' : now === 'descending' ? '↓' : '↕')));
    const head = el('tr', {}, el('th', { scope: 'col' }, t('Concern')), el('th', { scope: 'col' }, t('Resident')),
        sorter('Raised', { new: 'descending', old: 'ascending' }[sort.value] || 'none', sort.value === 'new' ? 'old' : 'new', ''),
        el('th', { scope: 'col' }, t('Attended')), sorter('Cost', sort.value === 'price' ? 'descending' : 'none', 'price', 'num'), el('th', { scope: 'col' }, t('Status')));
    const rows = list.slice(0, tableMax).map(c => {
        const d = c.dataset, v = JSON.parse(d.csv), name = String(v[1] || '');
        return el('tr', { className: 's-' + d.status },
            cell('Concern', 'cell-main', el('div', { className: 'who' }, $('.cat-ico', c).cloneNode(true), el('div', {},
                el('a', { href: 'concern.php?concern-id=' + d.id }, $('h3 a', c).textContent), el('p', { className: 'clamp-1', title: v[4] || '' }, v[4] || ''), el('small', {}, '#' + (v[0] || d.id))))),
            cell('Resident', '', el('div', { className: 'who' }, avatar(name), el('span', {}, properName(name)))),
            cell('Raised', 'nowrap', d.raised, d.wait > 7 ? el('small', { className: 'late' }, t('%s days waiting', d.wait)) : null),
            cell('Attended', '', ...(d.attended ? [v[7] || d.attended, ...[v[8], v[7] && d.attended].filter(Boolean).map(x => el('small', {}, x))] : [el('span', { className: 'muted' }, t('Not yet'))])),
            cell('Cost', 'num', d.cost ? el('b', {}, d.cost) : el('span', { className: 'muted' }, '–')),
            cell('Status', '', el('select', { className: 'pill pill-' + d.status, 'data-row-move': d.id, 'aria-label': t('Status') + ' #' + (v[0] || d.id) },
                ...Object.keys(STATUS_NAME).map(k => el('option', { value: k, selected: k === d.status }, t(STATUS_NAME[k]))))));
    });
    wrap.replaceChildren(el('table', { className: 'list' }, el('thead', {}, head), el('tbody', {}, ...rows)));
    if (list.length > tableMax) wrap.append(el('button', { type: 'button', className: 'btn more', onclick() {
        const from = tableMax; tableMax += 25; applyFilters(); $$('tbody a', wrap)[from]?.focus();
    } }, t('Show %s more', Math.min(25, list.length - tableMax))));
}
function applyFilters() {
    const words = $('#search-input').value.toLowerCase().split(/\s+/).filter(Boolean);
    const f = $$('[data-f]').map(s => [s.dataset.f, s.value]).filter(x => x[1]);
    const by = { new: (a, b) => b.dataset.time - a.dataset.time, old: (a, b) => a.dataset.time - b.dataset.time, price: (a, b) => b.dataset.price - a.dataset.price }[$('[data-sort]').value];
    let n = 0;
    for (const c of cards()) {
        const hay = c.dataset.search.toLowerCase();
        c.hidden = !(words.every(w => hay.includes(w)) && f.every(([k, v]) => c.dataset[k] === v));
        n += !c.hidden;
    }
    $$('[data-list]').forEach(l => {
        l.append(...[...l.children].sort(by));
        const count = l.parentNode.querySelector('[data-col-count]');
        if (count) count.textContent = [...l.children].filter(c => !c.hidden).length;
    });
    $('[data-count]').textContent = t('Showing %s of %s', n, cards().length);
    $('[data-none]').hidden = n > 0;
    const st = $('[data-f=status]').value;
    $$('[data-pick]').forEach(b => b.setAttribute('aria-pressed', b.dataset.pick === st));
    const wrap = $('[data-table]');
    if (wrap) {
        $('[data-board]').hidden = table; wrap.hidden = !table || !n;
        if (table) drawTable(wrap, shown(by));
    }
}
const shown = by => cards().filter(c => !c.hidden).sort(by || (() => 0));
if (filters) {
    filters.addEventListener('input', applyFilters);
    $$('[data-pick]').forEach(b => b.addEventListener('click', () => { const s = $('[data-f=status]'); s.value = s.value === b.dataset.pick ? '' : b.dataset.pick; applyFilters(); filters.scrollIntoView({ block: 'center' }); }));
    $$('[data-view]').forEach(b => b.addEventListener('click', () => { table = b.dataset.view === 'table'; $$('[data-view]').forEach(o => o.setAttribute('aria-pressed', o === b)); applyFilters(); }));
    $('[data-csv]').addEventListener('click', () => {
        // A leading = + - @ would run as a formula in a spreadsheet, so it is quoted as text.
        const cell = v => { v = String(v ?? ''); if (/^[=+\-@\t\r]/.test(v)) v = "'" + v; return '"' + v.replace(/"/g, '""') + '"'; };
        const csv = '\uFEFF' + [CSV_HEAD, ...shown().map(c => JSON.parse(c.dataset.csv))].map(r => r.map(cell).join(',')).join('\r\n');
        const a = el('a', { href: URL.createObjectURL(new Blob([csv], { type: 'text/csv' })), download: 'samadhaan-concerns.csv' });
        a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000);
    });
    applyFilters();
}

/* ---- Admin board: move a concern by dragging or with its menu ---- */
const board = $('[data-board]');
if (board) {
    const nowIndia = () => new Date().toLocaleString('sv-SE', { timeZone: 'Asia/Kolkata' });
    async function sendMove(card, to, attended) {
        const v = JSON.parse(card.dataset.csv);
        const body = new URLSearchParams({ csrf_token: data.csrf, 'concern-id': card.dataset.id, attendedon: attended || '', attendedby: v[7] || '', agency: v[8] || '', price: v[9] ?? '', status: STATUS[to] });
        const res = await fetch('update_concern.php', { method: 'POST', body });
        if (!res.ok || !/admin\.php$/.test(new URL(res.url).pathname)) throw new Error('not saved');
        v[6] = attended; v[10] = STATUS[to];
        card.dataset.csv = JSON.stringify(v); card.dataset.status = to;
        const [y, m, day] = attended ? attended.slice(0, 10).split('-').map(Number) : [];
        card.dataset.attended = y ? `${day} ${t(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][m - 1])} ${y}` : '';
        card.dataset.wait = to === 'done' ? 0 : Math.max(0, Math.floor((Date.now() / 1000 - card.dataset.time) / 86400));
        $('[data-move]', card).value = to;
        $(`[data-col=${to}] [data-list]`).append(card);
        applyFilters();
    }
    async function move(card, to) {
        const from = card.dataset.status, was = JSON.parse(card.dataset.csv)[6];
        if (from === to || card.dataset.busy) return;
        card.dataset.busy = 1;
        const failed = () => { $('[data-move]', card).value = card.dataset.status; applyFilters(); toast(t('Not saved. Reload the page and try again.')); };
        try {
            await sendMove(card, to, was || (to === 'open' ? '' : nowIndia()));
            if (to === 'done') celebrate();
            toast(t('Moved to %s', $(`[data-move] option[value=${to}]`).textContent), t('Undo'), () => sendMove(card, from, was).catch(failed));
        } catch (e) { failed(); } finally { delete card.dataset.busy; }
    }
    let held = null;
    $('[data-table]')?.addEventListener('change', async e => {
        const id = e.target.dataset.rowMove;
        if (!id) return;
        await move($(`[data-concern][data-id="${id}"]`), e.target.value);
        $(`[data-row-move="${id}"]`)?.focus();
    });
    board.addEventListener('change', e => { if (e.target.matches('[data-move]')) move(e.target.closest('[data-concern]'), e.target.value); });
    board.addEventListener('dragstart', e => { held = e.target.closest('[data-concern]'); if (held) { e.dataTransfer.setData('text/plain', held.dataset.id); held.classList.add('dragging'); } });
    board.addEventListener('dragend', () => { held?.classList.remove('dragging'); held = null; $$('.col.over').forEach(c => c.classList.remove('over')); });
    board.addEventListener('dragover', e => { const c = e.target.closest('.col'); if (held && c) { e.preventDefault(); $$('.col').forEach(o => o.classList.toggle('over', o === c)); } });
    board.addEventListener('drop', e => { const c = e.target.closest('.col'); if (held && c) { e.preventDefault(); move(held, c.dataset.col); } });
}

/* ---- Updates: what changed since this device last looked ---- */
if (data.concerns) {
    const nowMap = Object.fromEntries(data.concerns.map(c => [c.id, c.status])), old = load('seen', null);
    const label = { open: 'Not started', ongoing: 'Ongoing', done: 'Completed' };
    const news = !old ? [] : data.concerns.filter(c => old[c.id] !== c.status && (data.admin ? !old[c.id] : old[c.id]));
    const link = c => el('a', { href: data.page + '?concern-id=' + c.id }, `${c.cat} · ${c.house}`, el('small', {}, data.admin ? t('New concern: %s', c.text) : t('Now %s', t(label[c.status]).toLowerCase())));
    const badge = $('[data-bell] b');
    if (news.length) { badge.textContent = news.length; badge.hidden = false; }
    if (!old) save('seen', nowMap);
    $('[data-bell]').addEventListener('click', () => {
        const d = dialog('', t('Updates'), news.length ? el('ul', { className: 'results' }, ...news.map(c => el('li', {}, link(c)))) : el('p', { className: 'muted' }, t('Nothing new since you last looked on this device.')));
        d.addEventListener('close', () => d.remove());
        d.showModal(); save('seen', nowMap); badge.hidden = true;
    });
    const spot = $('[data-changes]');
    if (spot && news.length) spot.append(el('section', { className: 'card changes' }, el('h2', {}, t('Since you last looked')), el('ul', { className: 'results' }, ...news.slice(0, 4).map(c => el('li', {}, link(c))))));

    // Admin dashboard: look for new concerns every minute while the tab is open.
    if (data.admin && here === 'admin.php') {
        let told = 0;
        setInterval(async () => {
            if (document.hidden) return;
            try {
                const html = await (await fetch('admin.php')).text();
                const doc = new DOMParser().parseFromString(html, 'text/html').getElementById('app-data');
                const fresh = doc ? JSON.parse(doc.textContent).concerns.filter(c => !nowMap[c.id]).length : 0;
                if (fresh > told) { told = fresh; toast(t('%s new concerns', fresh), t('Show'), () => location.reload(), 30000); }
            } catch (e) { /* offline: try again next minute */ }
        }, 60000);
    }

    /* ---- Search anything (Ctrl K) ---- */
    const q = el('input', { type: 'text', placeholder: t('Page, house or concern number'), autocomplete: 'off' });
    q.setAttribute('aria-label', t('Search anything'));
    const list = el('ul', { className: 'results' }), pal = dialog('', t('Search anything'), q, list);
    let sel = 0;
    function find() {
        const words = q.value.toLowerCase().split(/\s+/).filter(Boolean), hit = s => words.every(w => s.toLowerCase().includes(w));
        const items = [...data.nav.filter(n => hit(n[1])).map(n => el('a', { href: n[0] }, n[1])),
            ...(words.length ? data.concerns.filter(c => hit(`${c.no} ${c.house} ${c.cat} ${c.text}`)).slice(0, 12) : []).map(c => el('a', { href: data.page + '?concern-id=' + c.id }, `${c.cat} · ${c.house}`, el('small', {}, `#${c.no} · ${c.text}`)))];
        sel = 0;
        list.replaceChildren(...(items.length ? items.map((a, i) => el('li', { className: i ? '' : 'sel' }, a)) : [el('li', { className: 'muted' }, t('Nothing found'))]));
    }
    q.addEventListener('input', find);
    q.addEventListener('keydown', e => {
        const li = [...list.children];
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + li.length) % li.length; li.forEach((l, i) => l.classList.toggle('sel', i === sel)); li[sel].scrollIntoView({ block: 'nearest' }); }
        if (e.key === 'Enter') { e.preventDefault(); $('a', li[sel])?.click(); }
    });
    list.addEventListener('click', () => pal.close());
    const openPal = () => { if (!pal.open) { q.value = ''; find(); pal.showModal(); q.focus(); } };
    $('[data-palette]').addEventListener('click', openPal);
    addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPal(); } });

    /* ---- Helper: fixed answers built from the concerns on this page. Not an AI. ---- */
    const log = el('div', { className: 'log', role: 'log' }), ask = el('input', { type: 'text', maxLength: 200, placeholder: t('Type a question') });
    ask.setAttribute('aria-label', t('Type a question'));
    const say = (text, me, href, linkText) => { const p = el('p', { className: me ? 'me' : '' }, text); if (href) p.append(el('a', { href }, linkText)); log.append(p); log.scrollTop = log.scrollHeight; };
    const cs = data.concerns, one = c => `${c.cat} · ${c.house}: ${t(label[c.status])}, ${t('%s days', c.age)}`;
    const RULES = [
        [/gas|fire|shock|emergency|ambulance|police|गैस|आग|करंट|आपात|एम्बुलेंस|पुलिस/i, () => [t('In danger, call 112 now. For a gas leak call 1906.'), 'help.php', t('All emergency numbers')]],
        [/cost|price|spent|money|rupee|खर्च|लागत|पैसे|रुपय/i, () => { const sum = cs.reduce((a, c) => a + (c.price || 0), 0); return [t('The recorded cost of the concerns I can see is ₹%s.', sum.toLocaleString('en-IN'))]; }],
        [/raise|report|new|complain|how do|broken|leak|दर्ज|नई|शिकायत|टूट|लीक/i, () => data.admin ? [t('Residents raise concerns from their own login. You can manage them on the board.'), 'admin.php#board', t('Open the board')] : [t('Pick the type, your house, explain it and add a photo. It takes about a minute.'), 'home.php#raise', t('Raise a concern')]],
        [/clean|service|remind|filter|tank|सफाई|सर्विस|याद|टंकी/i, () => [t('Home care keeps reminders for tanks, filters and more.'), 'tools.php', t('Home care')]],
        [/late|old|longest|wait|देर|पुरान|इंतज/i, () => { const c = cs.filter(x => x.status !== 'done').sort((a, b) => b.age - a.age)[0]; return c ? [t('Waiting the longest:') + '\n' + one(c), data.page + '?concern-id=' + c.id, t('Open it')] : [t('Nothing is waiting.')]; }],
        [/status|open|my concern|pending|progress|how many|स्थिति|खुल|मेरी|कितन|बाकी/i, () => { const n = data.counts; return [t('Not started: %s. Ongoing: %s. Completed: %s.', n.open, n.ongoing, n.done) + cs.filter(c => c.status !== 'done').slice(0, 3).map(c => '\n• ' + one(c)).join(''), data.nav[1][0], data.nav[1][1]]; }],
    ];
    function answer(text) {
        say(text, true);
        const byNo = cs.find(c => c.no && text.includes(c.no));
        if (byNo) return say(one(byNo), false, data.page + '?concern-id=' + byNo.id, t('Open it'));
        const rule = RULES.find(r => r[0].test(text));
        rule ? say(rule[1]()[0], false, ...rule[1]().slice(1)) : say(t('I can only answer about concerns, costs, reminders and emergencies. Try one of the buttons.'));
    }
    const chips = el('div', { className: 'chips' }, ...['What is the status?', 'What is waiting the longest?', 'How much did it cost?', 'Emergency numbers'].map(s => el('button', { type: 'button', className: 'btn btn-small', onclick: () => answer(t(s)) }, t(s))));
    const chat = dialog('chat', t('Helper'), log, chips, el('form', { className: 'ask', onsubmit(e) { e.preventDefault(); if (ask.value.trim()) answer(ask.value.trim()); ask.value = ''; } }, ask, el('button', { className: 'btn btn-main' }, t('Ask'))));
    say(t('Hello! Ask about your concerns, costs or emergencies. I give set answers, I am not an AI.'));
    $('[data-helper]').addEventListener('click', () => { chat.showModal(); ask.focus(); });
}

/* ---- Home care reminders (kept on this device) ---- */
const care = $('[data-care]');
if (care) {
    let items = load('care', null) || [['Water tank cleaning', 6], ['Water filter change', 6], ['AC service', 6], ['Pest control', 3], ['Gas pipe check', 12], ['Inverter battery water', 3]].map(([what, every]) => ({ what, every, last: null, own: false }));
    const fmt = d => d.toLocaleDateString(speechLang, { day: 'numeric', month: 'short', year: 'numeric' });
    const due = i => { const [y, m, d] = i.last.split('-').map(Number), last = new Date(y, m + i.every, 0).getDate(); return new Date(y, m - 1 + i.every, Math.min(d, last)); };
    const today = () => new Date().toLocaleDateString('sv-SE');
    const change = () => { save('care', items); draw(); };
    function draw() {
        care.replaceChildren(...items.map(i => {
            const isDue = !i.last || due(i) <= new Date(), name = i.own ? i.what : t(i.what);
            return el('article', { className: isDue ? 'due' : '' }, el('h3', {}, name),
                el('p', { className: 'muted' }, !i.last ? t('Every %s months. Not done yet.', i.every) : isDue ? t('Was due on %s', fmt(due(i))) : t('Next on %s', fmt(due(i)))),
                el('div', { className: 'actions' },
                    el('button', { type: 'button', className: 'btn btn-main', onclick() { const was = i.last; i.last = today(); change(); toast(t('%s: marked done', name), t('Undo'), () => { i.last = was; change(); }); } }, t('Done today')),
                    el('button', { type: 'button', className: 'btn', onclick() { const at = items.indexOf(i); items.splice(at, 1); change(); toast(t('%s: removed', name), t('Undo'), () => { items.splice(at, 0, i); change(); }); } }, t('Remove'))));
        }));
    }
    $('[data-care-add]').addEventListener('submit', e => { e.preventDefault(); const f = e.target; items.push({ what: f.what.value.trim(), every: +f.every.value, last: null, own: true }); f.reset(); change(); });
    draw();
}
const split = $('[data-split]');
if (split) split.addEventListener('input', () => {
    const total = +split.total.value, homes = Math.floor(+split.homes.value), out = $('[data-split-out]'), share = $('[data-split-share]');
    const ok = total > 0 && homes > 0, each = '₹' + Math.ceil(total / homes).toLocaleString('en-IN');
    out.textContent = ok ? t('%s from each home', each) : '';
    share.hidden = !ok;
    share.href = 'https://wa.me/?text=' + encodeURIComponent(t('Shared cost ₹%s between %s homes: %s from each home', total.toLocaleString('en-IN'), homes, each));
});
})();
