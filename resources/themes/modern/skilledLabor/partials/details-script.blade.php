{{-- The terms step of skilledLabor.partials.details; the details can arrive later by AJAX, so everything listens on the document. --}}
<script>
    (function() {
        function step(box, terms) {
            box.querySelector('[data-labour-details]').hidden = terms;
            box.querySelector('[data-labour-terms]').hidden = !terms;
        }
        window.IWLabour = { askForPhone: function(box) { step(box, true); } };

        document.addEventListener('click', function(e) {
            var box = e.target.closest('[data-labour-box]');
            if (!box) return;
            if (e.target.closest('[data-show-phone]')) step(box, true);
            if (e.target.closest('[data-terms-cancel]')) step(box, false);
            if (e.target.closest('[data-terms-accept]')) {
                box.querySelector('[data-phone-masked]').hidden = true;
                box.querySelector('[data-phone]').hidden = false;
                box.querySelector('[data-show-phone]').hidden = true;
                step(box, false);
                box.querySelector('[data-phone]').focus();
            }
        });
        document.addEventListener('change', function(e) {
            if (!e.target.matches('[data-agree]')) return;
            e.target.closest('[data-labour-box]').querySelector('[data-terms-accept]').disabled = !e.target.checked;
        });
    })();
</script>
