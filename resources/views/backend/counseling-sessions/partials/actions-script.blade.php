<script>
    $(document).ready(function () {
        // Active / inactive switch
        $(document).on('change', '.session-status-toggle', function () {
            const checkbox = $(this);
            const status = checkbox.is(':checked') ? 1 : 0;

            $.ajax({
                url: checkbox.data('url'),
                type: 'POST',
                data: {
                    status: status,
                    _token: '{{ csrf_token() }}'
                },
                success: function (response) {
                    toastr.success(response.message ?? 'Status updated');
                },
                error: function (xhr) {
                    checkbox.prop('checked', !status);
                    toastr.error(xhr.responseJSON?.message ?? 'Failed to update status. Please try again.');
                }
            });
        });

        // Delete: confirm first, and say how many bookings go with it
        $(document).on('submit', '.session-delete-form', function () {
            const bookings = parseInt($(this).data('bookings'), 10) || 0;
            let message = 'Delete this session? This cannot be undone.';
            if (bookings > 0) {
                message += '\n\nIts ' + bookings + ' booking(s) and reviews will be deleted too.';
            }
            return confirm(message);
        });
    });
</script>
