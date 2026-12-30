{{-- Scripts of the pages written for the new design: only what they use. The names and behaviour match the classic partials. --}}
<script src="{{ asset('frontend/assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('backend/plugins/toastr/toastr.min.js') }}"></script>
<script src="{{ asset('backend/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script src="{{ iw_asset('js/theme.js') }}"></script>
@stack('frontend_scripts')
@yield('frontend_scripts')
<script>
    toastr.options = { newestOnTop: true, progressBar: true, positionClass: 'toast-top-right', preventDuplicates: true, timeOut: '5000' };

    @if (request('verified'))
        Swal.fire({ title: @js(__('email_verified')), text: @js(__('your_email_has_been_verified')), icon: 'success' });
    @endif
    @foreach (['success' => 'Success!', 'warning' => 'Warning!', 'error' => 'Error!'] as $level => $heading)
        @if (Session::has($level))
            toastr.{{ $level }}(@js(e(Session::get($level))), @js($heading));
        @endif
    @endforeach

    $(document).on('click', '.login_required', function(event) {
        event.preventDefault();
        event.stopPropagation();
        Swal.fire({
            title: @js(__('unauthenticated')),
            text: @js(__('if_you_perform_this_action_you_need_to_login_your_account_first_do_you_want_to_login_now')),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0A65CC',
            confirmButtonText: @js(__('yes_want_to_login')),
            cancelButtonText: @js(__('cancel')),
        }).then(function(result) {
            if (result.value) window.location.href = @js(route('login'));
        });
    });
    $(document).on('click', '.no_permission', function(event) {
        event.preventDefault();
        event.stopPropagation();
        Swal.fire({ title: @js(__('unauthorized_access')), text: @js(__('you_dont_have_permission_to_perform_this_action')), icon: 'warning' });
    });

    function ReadNotification() {
        $.post(@js(route('user.notification.read')), { _token: @js(csrf_token()) }, function() { $('#unNotifications').hide(); }, 'json');
    }

    function readSingleNotification(url, id) {
        $.post(@js(route('website.markread.notification')), { id: id, _token: @js(csrf_token()) }, function() { window.location.href = url; }, 'json');
    }
</script>
@yield('script')
@stack('script')
