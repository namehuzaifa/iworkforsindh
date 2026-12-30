{{-- input[data-same-as="id"]: says so before sending when the two passwords differ --}}
<script>
    document.querySelectorAll('[data-same-as]').forEach(function(again) {
        var first = document.getElementById(again.dataset.sameAs);
        function check() {
            again.setCustomValidity(again.value && again.value !== first.value ? @js(__('Passwords do not match.')) : '');
        }
        first.addEventListener('input', check);
        again.addEventListener('input', check);
    });
</script>
