/* Behaviour shared by every page of the new design. No dependencies. */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  /* Drawer (menu on small screens) */
  const drawer = $('#drawer'), toggle = $('#menuToggle');
  const setDrawer = (open) => {
    if (!drawer || !toggle) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', String(!open));
    toggle.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  };
  if (toggle) toggle.addEventListener('click', () => setDrawer(true));
  if (drawer) $$('[data-close]', drawer).forEach((el) => el.addEventListener('click', () => setDrawer(false)));

  /* Small menus: [data-menu] > .menu__button + .menu__list */
  const closeMenus = (except) => $$('[data-menu]').forEach((m) => {
    if (m === except) return;
    $('.menu__list', m).hidden = true;
    $('.menu__button', m).setAttribute('aria-expanded', 'false');
  });
  document.addEventListener('click', (e) => {
    const button = e.target.closest('.menu__button');
    const menu = button && button.closest('[data-menu]');
    if (!menu) { if (!e.target.closest('.menu__list')) closeMenus(); return; }
    closeMenus(menu);
    const list = $('.menu__list', menu);
    list.hidden = !list.hidden;
    button.setAttribute('aria-expanded', String(!list.hidden));
  });

  /* Row menus (<details class="more">): one open at a time */
  document.addEventListener('click', (e) => $$('details.more[open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; }));

  /* Panels: [data-toggle-panel="id"] */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-panel]');
    if (!b) return;
    const panel = document.getElementById(b.dataset.togglePanel);
    if (!panel) return;
    panel.hidden = !panel.hidden;
    b.setAttribute('aria-expanded', String(!panel.hidden));
    const input = !panel.hidden && $('input[type="text"]', panel);
    if (input) input.focus();
  });

  /* Header search: the list decides which page is searched */
  $$('[data-search-form]').forEach((form) => {
    const where = $('[data-search-in]', form);
    const apply = () => { form.action = where.value; };
    where.addEventListener('change', apply);
    apply();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    setDrawer(false);
    closeMenus();
    $$('.iw .modal:not([hidden])').forEach(closeModal);
  });

  /* Log out links post the form in the header */
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-logout]')) return;
    e.preventDefault();
    document.getElementById('logout-form').submit();
  });

  /* Password show/hide */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-pw-toggle]');
    if (!t) return;
    const input = $('input', t.parentElement);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    t.innerHTML = `<i class="bi ${show ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
    t.setAttribute('aria-pressed', String(show));
  });

  /* Modals: [data-modal-open="id"], [data-modal-close] */
  function openModal(m) { if (m) { m.hidden = false; document.body.style.overflow = 'hidden'; } }
  function closeModal(m) { if (m) { m.hidden = true; document.body.style.overflow = ''; } }
  document.addEventListener('click', (e) => {
    const o = e.target.closest('[data-modal-open]');
    if (o) { e.preventDefault(); openModal(document.getElementById(o.dataset.modalOpen)); return; }
    if (e.target.closest('[data-modal-close]') || (e.target.matches && e.target.matches('.iw .modal'))) closeModal(e.target.closest('.modal'));
  });

  /* Tabs: [data-tabs] holds [data-tab="x"] buttons; panels are [data-panel="x"] in [data-tab-panels="id of the tabs"] */
  $$('[data-tabs]').forEach((tabs) => tabs.addEventListener('click', (e) => {
    const b = e.target.closest('[data-tab]');
    if (!b) return;
    $$('[data-tab]', tabs).forEach((x) => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-selected', String(x === b)); });
    $$(`[data-tab-panels="${tabs.id}"] > [data-panel]`).forEach((p) => { p.hidden = p.dataset.panel !== b.dataset.tab; });
    reveal();
  }));

  /* Filters that slide in on small screens: [data-filters-open], [data-filters-close] inside #filters */
  const filters = $('#filters'), scrim = $('#filtersScrim');
  const setFilters = (open) => { if (filters) filters.classList.toggle('is-open', open); if (scrim) scrim.hidden = !open; };
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-filters-open]')) setFilters(true);
    if (e.target.closest('[data-filters-close]') || e.target === scrim) setFilters(false);
  });

  /* Type to narrow a list: <input data-list-filter="#list"> hides the children that do not match */
  $$('[data-list-filter]').forEach((input) => input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    $$(`${input.dataset.listFilter} > *`).forEach((el) => { el.hidden = q !== '' && !el.textContent.toLowerCase().includes(q); });
  }));

  /* Forms that apply as soon as something is picked: <form data-auto-submit> */
  $$('form[data-auto-submit]').forEach((form) => form.addEventListener('change', (e) => {
    if (!e.target.matches('[data-no-submit]')) form.submit();
  }));

  /* Suggestions while typing: <input data-suggest="url"> followed by .suggest */
  $$('[data-suggest]').forEach((input) => {
    const box = $('.suggest', input.parentElement);
    let timer = null, last = 0;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (!q) { box.hidden = true; return; }
      timer = setTimeout(() => {
        const mine = ++last;
        fetch(`${input.dataset.suggest}?search=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } })
          .then((r) => (r.ok ? r.json() : Promise.reject(r)))
          .then((html) => { if (mine === last && typeof html === 'string') { box.innerHTML = html; box.hidden = false; } })
          .catch(() => { box.hidden = true; });
      }, 250);
    });
    document.addEventListener('click', (e) => { if (!input.parentElement.contains(e.target)) box.hidden = true; });
  });

  /* Slider: .slider > .slider__track > .slider__slide */
  $$('.iw .slider').forEach((s) => {
    const track = $('.slider__track', s), dots = $('.slider__dots', s), n = track.children.length;
    let i = 0, timer = null, x0 = null;
    if (n < 2) return;
    dots.innerHTML = Array.from({ length: n }, (_, k) => `<button type="button" aria-label="${k + 1}"></button>`).join('');
    const go = (k) => {
      i = (k + n) % n;
      track.style.transform = `translateX(-${i * 100}%)`;
      $$('button', dots).forEach((d, j) => d.classList.toggle('is-active', j === i));
    };
    const stop = () => clearInterval(timer);
    const play = () => { stop(); if (!matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => go(i + 1), 5000); };
    $('.slider__nav--prev', s).addEventListener('click', () => { go(i - 1); play(); });
    $('.slider__nav--next', s).addEventListener('click', () => { go(i + 1); play(); });
    dots.addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) { go([...dots.children].indexOf(b)); play(); } });
    s.addEventListener('mouseenter', stop);
    s.addEventListener('mouseleave', play);
    s.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    s.addEventListener('touchend', (e) => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) { go(i + (dx < 0 ? 1 : -1)); play(); }
      x0 = null;
    });
    go(0); play();
  });

  /* Dashboard menu on phones scrolls sideways: show the page you are on */
  $$('.iw .dash__nav').forEach((nav) => { const a = $('.is-active', nav); if (a && nav.scrollWidth > nav.clientWidth) nav.scrollLeft = a.offsetLeft - nav.offsetLeft - 16; });

  /* The admin can add menu items: when they no longer fit in one line, the menu moves to the drawer */
  const nav = $('.site-header .nav'), bar = $('.site-header .container');
  const fitNav = () => {
    if (!nav || !bar) return;
    bar.classList.remove('is-tight');
    if (getComputedStyle(nav).display !== 'none' && (nav.scrollWidth > nav.clientWidth + 1 || bar.scrollWidth > bar.clientWidth + 1)) bar.classList.add('is-tight');
  };
  fitNav();
  window.addEventListener('resize', fitNav, { passive: true });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitNav);
  if (nav && window.ResizeObserver) { const seen = new ResizeObserver(fitNav); $$('a', nav).forEach((a) => seen.observe(a)); } // the translation changes the words

  /* Header shadow */
  const header = $('#siteHeader');
  const onScroll = () => header && header.classList.toggle('is-scrolled', window.scrollY > 40);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Cards appear as they come into view */
  function reveal() {
    const els = $$('.reveal:not(.is-visible)');
    if (!('IntersectionObserver' in window)) { els.forEach((el) => el.classList.add('is-visible')); return; }
    const io = new IntersectionObserver((entries) => entries.forEach((en) => {
      if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
    }), { rootMargin: '0px 0px -5% 0px' });
    els.forEach((el) => io.observe(el));
  }
  reveal();

  /* EN / سنڌي / اردو: Google Translate, remembered by its own cookie */
  const langNow = ((document.cookie.match(/googtrans=\/[^/]*\/([a-z]+)/) || [])[1]) || 'en';
  $$('[data-translate]').forEach((b) => {
    b.classList.toggle('is-active', b.dataset.translate === langNow);
    b.addEventListener('click', () => {
      const lang = b.dataset.translate, host = location.hostname, root = host.split('.').slice(-2).join('.');
      const end = lang === 'en' ? '; expires=Thu, 01 Jan 1970 00:00:00 GMT' : '';
      ['', `; domain=${host}`, `; domain=.${root}`].forEach((d) => { document.cookie = `googtrans=${lang === 'en' ? '' : '/en/' + lang}; path=/${d}${end}`; });
      location.reload();
    });
  });

  window.IW = { reveal, openModal: (id) => openModal(document.getElementById(id)), closeModal: (id) => closeModal(document.getElementById(id)) };
})();
