{{-- a[data-busy-click] and form[data-busy-submit] work once: the same script as in the classic ui-fixes partial. --}}
<script>
    // Requests that used to give no feedback at all — the bookmark toggle and
    // the "Add a CV/Resume" upload — left people unsure whether anything had
    // happened, so they clicked again and hit errors. Mark such controls busy
    // on the first activation and ignore the rest.
    //
    // Delegated from `document` so it works no matter when this runs.
    (function () {
        function markBusy(el, label) {
            el.setAttribute('data-busy', '1');
            if (!label) return;

            // <input type="submit"> carries its label in `value`; a <button>
            // carries it as text. (Every button also *has* a `value`
            // property, so the tag is what decides.)
            if (el.tagName === 'INPUT') {
                el.value = label;
            } else {
                el.textContent = label;
            }
        }

        document.addEventListener('click', function (e) {
            var link = e.target.closest ? e.target.closest('a[data-busy-click]') : null;
            if (!link) return;

            if (link.getAttribute('data-busy') === '1') {
                e.preventDefault();

                return;
            }

            markBusy(link);
        });

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches || !form.matches('form[data-busy-submit]')) return;

            // Something else already stopped this submit (a client-side check,
            // for instance) — leave the button alone so it can be retried.
            if (e.defaultPrevented) return;

            if (form.getAttribute('data-busy') === '1') {
                e.preventDefault();

                return;
            }

            form.setAttribute('data-busy', '1');

            var button = form.querySelector('[type="submit"]');
            if (button) {
                markBusy(button, '{{ __('loading') }}...');
            }
        });
    })();
</script>
