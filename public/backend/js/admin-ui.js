/* The shell of the admin panel: the menu, the search and the line at the top. */
(function () {
    'use strict';
    var body = document.body;

    // Menu: remember on this computer whether it is open or closed to icons
    var KEY = 'sidebar_collapse';
    var wide = function () { return window.innerWidth >= 992; };
    if (body.classList.contains('sidebar-mini')) {
        try { if (wide() && localStorage.getItem(KEY) === 'true') body.classList.add('sidebar-collapse'); } catch (e) {}
        $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', function (event) {
            if (!wide()) return;
            try { localStorage.setItem(KEY, event.type === 'collapsed'); } catch (e) {}
        });
    }

    // Menu: bring the open page into view
    var menu = document.querySelector('.ui-menu');
    var here = menu && menu.querySelector('.nav-link.active');
    if (here) {
        var box = menu.getBoundingClientRect(), line = here.getBoundingClientRect();
        if (line.bottom > box.bottom - 40) menu.scrollTop += line.top - box.top - box.height / 2;
    }

    // The line at the top while the next page is on its way
    window.addEventListener('beforeunload', function () { document.documentElement.classList.add('is-leaving'); });
    window.addEventListener('pageshow', function () { document.documentElement.classList.remove('is-leaving'); });
    document.addEventListener('click', function (event) {
        // a download does not leave the page
        var link = event.target.closest('a[href*="export"], a[download]');
        if (link) setTimeout(function () { document.documentElement.classList.remove('is-leaving'); }, 1500);
    });

    // Search
    var panel = document.getElementById('ui-search');
    if (!panel) return;
    var input = panel.querySelector('input'), results = panel.querySelector('.ui-search__results');
    var hint = results.innerHTML, timer, asked = 0, before;

    function open() {
        before = document.activeElement;
        panel.hidden = false;
        body.style.overflow = 'hidden';
        input.focus();
        input.select();
    }
    function close() {
        panel.hidden = true;
        body.style.overflow = '';
        if (before) before.focus();
    }
    function el(tag, name, text) {
        var node = document.createElement(tag);
        if (name) node.className = name;
        if (text) node.textContent = text;
        return node;
    }
    function items() { return Array.prototype.slice.call(results.querySelectorAll('.ui-search__item')); }
    function mark(index) {
        var all = items();
        all.forEach(function (item, i) { item.classList.toggle('is-on', i === index); });
        if (all[index]) all[index].scrollIntoView({ block: 'nearest' });
    }
    function show(groups, text) {
        results.classList.remove('is-old');
        results.textContent = '';
        if (!groups.length) {
            results.appendChild(el('p', 'ui-search__hint', panel.dataset.none + ' “' + text + '”.'));
            return;
        }
        groups.forEach(function (group) {
            results.appendChild(el('div', 'ui-search__title', group.title));
            group.items.forEach(function (row) {
                var link = el('a', 'ui-search__item'), words = el('span');
                link.href = row.url;
                link.appendChild(el('i', 'bi bi-' + row.icon));
                words.appendChild(document.createTextNode(row.title));
                if (row.note) words.appendChild(el('small', '', row.note));
                link.appendChild(words);
                link.addEventListener('mousemove', function () { mark(items().indexOf(link)); });
                results.appendChild(link);
            });
        });
        mark(0);
    }
    function ask() {
        var text = input.value.trim(), mine = ++asked;
        if (text.length < 2) { results.innerHTML = hint; results.classList.remove('is-old'); return; }
        results.classList.add('is-old');
        fetch(panel.dataset.url + '?q=' + encodeURIComponent(text), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (answer) { if (!answer.ok) throw new Error(answer.status); return answer.json(); })
            .then(function (data) { if (mine === asked) show(data.groups, text); })
            .catch(function () {
                if (mine !== asked) return;
                results.classList.remove('is-old');
                results.textContent = '';
                results.appendChild(el('p', 'ui-search__hint', panel.dataset.error));
            });
    }

    document.querySelectorAll('[data-search-open]').forEach(function (button) { button.addEventListener('click', open); });
    panel.querySelector('[data-search-close]').addEventListener('click', close);
    panel.addEventListener('mousedown', function (event) { if (event.target === panel) close(); });
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(ask, 220); });
    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); panel.hidden ? open() : close(); return; }
        if (panel.hidden) return;
        var all = items(), now = all.findIndex(function (item) { return item.classList.contains('is-on'); });
        if (event.key === 'Escape') { event.preventDefault(); close(); }
        if (event.key === 'ArrowDown' && all.length) { event.preventDefault(); mark((now + 1) % all.length); }
        if (event.key === 'ArrowUp' && all.length) { event.preventDefault(); mark((now - 1 + all.length) % all.length); }
        if (event.key === 'Enter' && all[now] && document.activeElement === input) { event.preventDefault(); all[now].click(); }
        if (event.key === 'Tab') { event.preventDefault(); input.focus(); }
    });
})();
