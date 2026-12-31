/* The dashboard: which figures are shown, and the "New each month" columns. */
(function () {
    'use strict';

    function choose(buttons, value, attribute) {
        buttons.forEach(function (button) { button.setAttribute('aria-pressed', button.getAttribute(attribute) === value ? 'true' : 'false'); });
    }

    // Website figures or live data: the choice is kept on this computer
    var KEY = 'dashboard_figures';
    var switches = document.querySelectorAll('[data-figures-show]');
    function figures(name) {
        choose(switches, name, 'data-figures-show');
        document.querySelectorAll('[data-figures-set]').forEach(function (set) { set.hidden = set.getAttribute('data-figures-set') !== name; });
    }
    switches.forEach(function (button) {
        button.addEventListener('click', function () {
            var name = button.getAttribute('data-figures-show');
            figures(name);
            try { localStorage.setItem(KEY, name); } catch (e) {}
        });
    });
    try { if (localStorage.getItem(KEY) === 'live') figures('live'); } catch (e) {}

    // Columns, one for each month
    var chart = document.getElementById('monthChart'), months = window.dashboardMonths;
    if (!chart || !months) return;
    var tabs = document.querySelectorAll('[data-chart-show]');
    var number = function (n) { return n.toLocaleString('en-US'); };

    function el(name, text) {
        var node = document.createElement('div');
        node.className = name;
        if (text !== undefined) node.textContent = text;
        return node;
    }
    // the top of the axis: 1, 2 or 5 times a power of ten, in four steps or fewer
    function step(most) {
        var rough = Math.max(most, 1) / 4, power = Math.pow(10, Math.floor(Math.log10(rough)));
        var size = [1, 2, 5, 10].find(function (n) { return n * power >= rough; }) * power;
        return Math.max(1, size);
    }
    function draw(key) {
        var values = months[key], most = Math.max.apply(null, values), by = step(most), top = Math.max(by, Math.ceil(most / by) * by);
        chart.textContent = '';
        var plot = el('dash-plot');
        for (var tick = 0; tick <= top; tick += by) {
            var line = el('dash-line');
            line.style.bottom = (tick / top * 100) + '%';
            line.appendChild(el('dash-tick', number(tick)));
            plot.appendChild(line);
        }
        var columns = el('dash-columns');
        values.forEach(function (value, i) {
            var column = el('dash-column'), bar = el('dash-value'), parts = months.labels[i].split(' ');
            bar.style.height = (value / top * 100) + '%';
            if (value) bar.style.minHeight = '2px';
            column.appendChild(bar);
            var month = el('dash-month', parts[0]);
            if (i === 0 || parts[0] === 'Jan') {
                var year = document.createElement('span');
                year.textContent = ' ' + parts[1];
                month.appendChild(year);
            }
            column.appendChild(month);
            var tip = el('dash-tip', number(value));
            tip.appendChild(el('dash-tip__month', months.labels[i]));
            tip.style.bottom = 'calc(' + (value / top * 100) + '% + 8px)';
            if (i > values.length - 3) tip.classList.add('is-end');
            if (i < 2) tip.classList.add('is-start');
            column.appendChild(tip);
            columns.appendChild(column);
        });
        plot.appendChild(columns);
        chart.appendChild(plot);
        choose(tabs, key, 'data-chart-show');
    }
    tabs.forEach(function (button) { button.addEventListener('click', function () { draw(button.getAttribute('data-chart-show')); }); });
    draw('candidates');
})();
