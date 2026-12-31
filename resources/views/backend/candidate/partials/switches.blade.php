{{-- Saves the "account active" and "email verified" switches of the candidate list and page. --}}
<script>
    (function () {
        function save(box, url, id, label, on, off) {
            var status = box.checked ? 1 : 0;
            function write(value) {
                $(label).text(value ? on : off).toggleClass('active', !!value);
            }
            write(status);
            $.ajax({ type: 'GET', dataType: 'json', url: url, data: { status: status, id: id } })
                .done(function (response) { toastr.success(response.message, 'Success'); })
                .fail(function () {
                    // not saved: show what is still true
                    box.checked = !status;
                    write(!status);
                    toastr.error(@js(__('This was not saved. Please try again.')), 'Error');
                });
        }
        $('.status-switch').on('change', function () {
            var id = $(this).data('id');
            save(this, @js(route('candidate.status.change')), id, '#status_' + id, @js(__('activated')), @js(__('deactivated')));
        });
        $('.email-verification-switch').on('change', function () {
            var id = $(this).data('userid');
            save(this, @js(route('company.verify.change')), id, '#verification_status_' + id, @js(__('verified')), @js(__('unverified')));
        });
    })();
</script>
