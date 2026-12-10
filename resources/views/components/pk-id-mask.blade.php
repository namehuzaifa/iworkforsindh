{{--
    Formats CNIC, mobile number and NTN inputs while typing. Mark an input
    with data-mask="cnic" (42101-1234567-1), "phone" (0300-1234567) or
    "ntn" (1234567-8). The server reads any form, so this is only a help.
--}}
<script>
    (function () {
        if (window.pkIdMask) {
            return;
        }

        function groups(digits, sizes) {
            var out = [], at = 0;
            for (var i = 0; i < sizes.length && at < digits.length; i++) {
                out.push(digits.substr(at, sizes[i]));
                at += sizes[i];
            }
            return out.join('-');
        }

        var masks = {
            cnic: function (v) {
                return groups(v.replace(/\D/g, '').substring(0, 13), [5, 7, 1]);
            },
            phone: function (v) {
                var d = v.replace(/\D/g, '');
                // +92 300 ... and 300 ... are the same number as 0300 ...
                if (d.indexOf('0092') === 0) d = d.substring(4);
                else if (d.indexOf('92') === 0 && d.length > 10) d = d.substring(2);
                if (d.charAt(0) === '3') d = '0' + d;
                return groups(d.substring(0, 11), [4, 7]);
            },
            ntn: function (v) {
                return groups(v.replace(/\D/g, '').substring(0, 8), [7, 1]);
            }
        };

        function apply(input) {
            var mask = masks[input.dataset.mask];
            if (mask && input.value) {
                input.value = mask(input.value);
            }
        }

        window.pkIdMask = { apply: apply, masks: masks };

        document.addEventListener('input', function (e) {
            if (e.target && e.target.dataset && e.target.dataset.mask) {
                apply(e.target);
            }
        });

        function init() {
            document.querySelectorAll('input[data-mask]').forEach(apply);
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
