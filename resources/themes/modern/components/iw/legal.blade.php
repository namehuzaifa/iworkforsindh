{{--
    A page of text (privacy policy, terms, custom pages…). The text in the slot is shown
    as it is; "On this page" is made from its headings, or from its numbered lines
    ("1. Information We Collect") when it was written without headings.
--}}
@props(['title'])

<section class="page-header">
    <div class="container">
        <x-iw.breadcrumb :current="$title" />
        <h1>{{ $title }}</h1>
    </div>
</section>

<section class="section--sm">
    <div class="container narrow" id="legal">
        <nav class="card toc legal-toc" aria-label="{{ __('On this page') }}" hidden></nav>
        <article class="card prose legal">{{ $slot }}</article>
    </div>
    <script>
        (function() {
            var box = document.getElementById('legal'), nav = box.querySelector('nav'), text = box.querySelector('article');
            var all = function(tags) { return [].slice.call(text.querySelectorAll(tags)).filter(function(el) { return el.textContent.trim(); }); };
            // the main headings: the highest level that is used at least three times
            var list = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'].map(all).filter(function(found) { return found.length > 2; })[0] || [];
            if (!all('h1,h2,h3,h4,h5,h6').length) {
                list = all('p').filter(function(p) {
                    return !p.querySelector('br') && /^\d{1,2}\.\s+\S.{2,80}$/.test(p.textContent.trim()) && !/[.:;]$/.test(p.textContent.trim());
                });
                list.forEach(function(p) { p.classList.add('legal__heading'); });
            }
            if (list.length < 3) return;
            list.forEach(function(h, i) {
                h.id = h.id || 's' + (i + 1);
                var a = document.createElement('a');
                a.href = '#' + h.id;
                a.textContent = h.textContent.trim();
                nav.appendChild(a);
            });
            nav.hidden = false;
            box.className = 'container split split--aside';
        })();
    </script>
</section>
