{{-- CNIC and phone are written in the right form while typing; a chosen picture is shown at once. --}}
<script>
    (function() {
        document.querySelectorAll('[data-cnic]').forEach(function(input) {
            input.addEventListener('input', function() {
                var digits = input.value.replace(/\D/g, '').substring(0, 13);
                input.value = [digits.substring(0, 5), digits.substring(5, 12), digits.substring(12)].filter(Boolean).join('-');
            });
        });
        document.querySelectorAll('[data-digits]').forEach(function(input) {
            input.addEventListener('input', function() { input.value = input.value.replace(/\D/g, '').substring(0, input.dataset.digits); });
        });
        document.querySelectorAll('[data-picture]').forEach(function(input) {
            var image = document.querySelector('[data-preview="' + input.name + '"]'), empty = document.querySelector('[data-empty="' + input.name + '"]');
            var saved = image.getAttribute('src');
            function show(src) {
                if (src) image.src = src;
                image.hidden = !src;
                empty.hidden = !!src;
            }
            input.addEventListener('change', function() { show(input.files[0] ? URL.createObjectURL(input.files[0]) : saved); });
            input.form.addEventListener('reset', function() { show(saved); });
        });
    })();
</script>
