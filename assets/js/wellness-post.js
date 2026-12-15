/* Recipe + exercise posts (partials/wellness_post_rich.php): share, print, servings,
   step timers, cook mode, shopping list, audio guide. No dependencies. */
(() => {
  const root = document.querySelector('.hd');
  if (!root) return;
  const $ = (s, el = root) => el.querySelector(s);
  const $$ = (s, el = root) => [...el.querySelectorAll(s)];
  const on = (name, fn) => $$(`[data-hd="${name}"]`).forEach((b) => b.addEventListener('click', () => fn(b)));
  const title = root.dataset.title;
  const pageUrl = location.origin + location.pathname;

  let toastT;
  const toast = (msg) => {
    const t = $('.hd-toast');
    // an open <dialog> covers the page, so the message has to sit inside it
    (document.querySelector('dialog[open]') || root).append(t);
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toastT);
    toastT = setTimeout(() => { t.hidden = true; }, 3000);
  };

  async function share(data, copiedMsg) {
    if (navigator.share) {
      try { await navigator.share(data); return; } catch (e) { if (e.name === 'AbortError') return; }
    }
    try {
      await navigator.clipboard.writeText(data.url || data.text);
      toast(copiedMsg);
    } catch (e) {
      toast('Could not copy. Please copy it from the page.');
    }
  }
  on('share', () => share({ title, url: pageUrl }, 'Link copied'));
  on('print', () => window.print());

  /* ---------- Servings ---------- */
  const FR = { '¼': 0.25, '½': 0.5, '¾': 0.75, '⅓': 1 / 3, '⅔': 2 / 3, '⅛': 0.125, '⅜': 0.375, '⅝': 0.625, '⅞': 0.875 };
  const NUM = '(?:\\d+\\s*\\/\\s*\\d+|\\d+(?:\\.\\d+)?(?:\\s*[¼½¾⅓⅔⅛⅜⅝⅞])?|[¼½¾⅓⅔⅛⅜⅝⅞])';
  const parse = (s) => {
    const f = s.match(/^(\d+)\s*\/\s*(\d+)$/);
    if (f) return f[1] / f[2];
    const m = s.match(/^(\d+(?:\.\d+)?)?\s*([¼½¾⅓⅔⅛⅜⅝⅞])?$/);
    return (m[1] ? +m[1] : 0) + (m[2] ? FR[m[2]] : 0);
  };
  const show = (n) => {
    if (n >= 10) return String(Math.round(n));
    const whole = Math.floor(n + 0.02);
    const rest = n - whole;
    if (rest < 0.02) return String(whole);
    const near = Object.entries(FR).sort((a, b) => Math.abs(a[1] - rest) - Math.abs(b[1] - rest))[0];
    return Math.abs(near[1] - rest) < 0.02 ? (whole || '') + near[0] : String(+n.toFixed(1));
  };
  const scale = (q, k) => {
    const m = q.match(new RegExp(`^(${NUM})(?:(\\s*[–-]\\s*)(${NUM}))?(.*)$`));
    if (!m || k === 1) return q;   // "a pinch", "to taste"
    const top = parse((m[3] || m[1]).trim()) * k;
    const unit = m[4].replace(/^(\s*)cups?\b/, (_, sp) => sp + (top > 1 ? 'cups' : 'cup'));
    return show(parse(m[1].trim()) * k) + (m[3] ? m[2] + show(top) : '') + unit;
  };
  const base = +root.dataset.servings;
  let serves = base;
  const setServes = (n) => {
    serves = Math.min(20, Math.max(1, n));
    $('[data-hd-servings]').textContent = serves;
    const pill = $('[data-hd-serves]');
    if (pill) pill.textContent = serves + (serves === 1 ? ' Serving' : ' Servings');
    $$('[data-q]').forEach((el) => { el.textContent = scale(el.dataset.q, serves / base); });
    $('.hd-scaled').hidden = serves === base;
    $('[data-hd="less"]').disabled = serves === 1;
    $('[data-hd="more"]').disabled = serves === 20;
  };
  on('less', () => setServes(serves - 1));
  on('more', () => setServes(serves + 1));

  /* ---------- Timers ---------- */
  let audioCtx;
  const beep = () => {
    if (!audioCtx) return;
    [0, 0.35, 0.7].forEach((d) => {
      const o = audioCtx.createOscillator();
      const g = audioCtx.createGain();
      o.frequency.value = 880;
      g.gain.value = 0.2;
      o.connect(g).connect(audioCtx.destination);
      o.start(audioCtx.currentTime + d);
      o.stop(audioCtx.currentTime + d + 0.2);
    });
  };
  const clock = (s) => (s >= 3600 ? Math.floor(s / 3600) + ':' : '') + String(Math.floor((s % 3600) / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
  const running = new WeakMap();
  root.addEventListener('click', (ev) => {
    const b = ev.target.closest('.hd-timer');
    if (!b) return;
    const label = $('span', b);
    b.dataset.label ??= label.textContent;
    const stop = () => { clearInterval(running.get(b)); running.delete(b); b.classList.remove('is-on'); };
    if (running.has(b)) { stop(); label.textContent = b.dataset.label; return; }
    try { audioCtx ??= new AudioContext(); audioCtx.resume(); } catch (e) { /* silent timer */ }
    const end = Date.now() + b.dataset.sec * 1000;   // clock time: stays right when the tab sleeps
    const tick = () => {
      const left = Math.ceil((end - Date.now()) / 1000);
      if (left > 0) { label.textContent = clock(left) + ' · stop'; return; }
      stop();
      label.textContent = 'Done ✓ · restart';
      beep();
      toast('Timer finished: ' + b.dataset.label);
    };
    b.classList.add('is-on');
    running.set(b, setInterval(tick, 500));
    tick();
  });

  /* ---------- Cook mode ---------- */
  const cook = $('.hd-cook');
  if (cook) {
    const box = $('.hd-cook-steps');
    $$('.hd-steps > li').forEach((li) => {
      const s = document.createElement('div');
      s.append(...[...li.children].map((c) => c.cloneNode(true)));
      box.append(s);
    });
    const steps = [...box.children];
    let i = 0;
    let lock = null;
    const go = (n) => {
      i = Math.min(steps.length - 1, Math.max(0, n));
      steps.forEach((s, k) => { s.hidden = k !== i; });
      $('[data-hd-pos]').textContent = `Step ${i + 1} of ${steps.length}`;
      $('[data-hd="cook-prev"]').disabled = i === 0;
      $('[data-hd="cook-next"]').textContent = i === steps.length - 1 ? 'Finish ✓' : 'Next step →';
    };
    const wake = async () => { try { lock = await navigator.wakeLock.request('screen'); } catch (e) { /* not supported */ } };
    on('cook', () => { go(0); cook.showModal(); wake(); });
    on('cook-prev', () => go(i - 1));
    on('cook-next', () => (i === steps.length - 1 ? cook.close() : go(i + 1)));
    on('cook-close', () => cook.close());
    cook.addEventListener('close', () => { lock?.release(); lock = null; });
    cook.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') go(i + 1);
      if (e.key === 'ArrowLeft') go(i - 1);
    });
    document.addEventListener('visibilitychange', () => { if (cook.open && !document.hidden) wake(); });
  }

  /* ---------- Shopping list (this browser only) ---------- */
  const listBox = $('.hd-list');
  if (listBox) {
    const KEY = 'ecpShoppingList';
    let list = [];
    try { list = JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { /* start empty */ }
    if (!Array.isArray(list)) list = [];
    const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };
    const save = () => { try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* private mode: list lasts until reload */ } };
    const draw = () => {
      const left = list.reduce((n, r) => n + r.items.filter((it) => !it.done).length, 0);
      const open = $('[data-hd="list-open"]');
      open.hidden = !list.length;
      open.textContent = `View shopping list (${left} to buy)`;
      $('.hd-list-body').replaceChildren(...(list.length ? list.map((r) => el('section', {},
        el('h3', {}, r.title, el('button', {
          type: 'button', className: 'hd-link', textContent: 'Remove', ariaLabel: 'Remove ' + r.title,
          onclick: () => { list = list.filter((x) => x !== r); save(); draw(); },
        })),
        el('ul', {}, ...r.items.map((it) => el('li', {}, el('label', {},
          el('input', { type: 'checkbox', checked: it.done, onchange: (e) => { it.done = e.target.checked; save(); draw(); } }),
          el('span', { textContent: it.text }))))))) : [el('p', { textContent: 'Your list is empty.' })]));
    };
    on('list-add', () => {
      const items = $$('.hd-ings li label > span').map((s) => ({ text: s.textContent.trim(), done: false }));
      list = [...list.filter((r) => r.url !== pageUrl), { title: `${title}${serves ? ` (serves ${serves})` : ''}`, url: pageUrl, items }];
      save();
      draw();
      listBox.showModal();
    });
    on('list-open', () => listBox.showModal());
    on('list-close', () => listBox.close());
    on('list-clear', () => { list = []; save(); draw(); });
    on('list-share', () => {
      const text = list.map((r) => r.title + '\n' + r.items.filter((it) => !it.done).map((it) => '• ' + it.text).join('\n')).join('\n\n');
      if (text) share({ title: 'Shopping list', text }, 'Shopping list copied');
    });
    listBox.addEventListener('click', (e) => { if (e.target === listBox) listBox.close(); });
    draw();
  }

  /* ---------- Audio guide (the browser's own voice) ---------- */
  const audio = $('[data-hd="audio"]');
  if (audio && 'speechSynthesis' in window) {
    const moves = $$('.hd-moves > li');
    const synth = window.speechSynthesis;
    let playing = false;
    const mark = (k) => moves.forEach((li, n) => li.classList.toggle('is-speaking', n === k));
    const label = (p) => {
      playing = p;
      audio.setAttribute('aria-pressed', p);
      $('span', audio).textContent = p ? 'Stop Audio Guide' : 'Start Audio Guide';
      if (!p) mark(-1);
    };
    audio.hidden = false;
    on('audio', () => {
      synth.cancel();
      if (playing) { label(false); return; }
      label(true);
      const care = $('.hd-box.is-warn p');
      const say = (text, k) => {
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'en-IN';
        u.rate = 0.95;
        u.onstart = () => { if (playing) mark(k); };
        synth.speak(u);
        return u;
      };
      say(title + '. ' + (care ? care.textContent : ''), -1);
      let last;
      moves.forEach((li, k) => { last = say(`Step ${k + 1}. ${$$('h3, div > p', li).map((n) => n.textContent).join('. ')}`, k); });
      last.onend = () => { if (playing) label(false); };
    });
    window.addEventListener('pagehide', () => synth.cancel());
  }
})();
