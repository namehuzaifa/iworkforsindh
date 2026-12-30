@extends('frontend.layouts.native')

@php
    $code = currentCurrency()->code;
    $paypal = config('paypal.mode') == 'sandbox' ? 'paypal.sandbox' : 'paypal.live';
    $midtrans = config('templatecookie.midtrans_active') && config('templatecookie.midtrans_merchat_id') && config('templatecookie.midtrans_client_key') && config('templatecookie.midtrans_server_key');
    $flutterwave = config('templatecookie.flw_public_key') && config('templatecookie.flw_secret') && config('templatecookie.flw_secret_hash') && config('templatecookie.flw_active');
    $stripe = config('templatecookie.stripe_active') && config('templatecookie.stripe_key') && config('templatecookie.stripe_secret');
    $razorpay = config('templatecookie.razorpay_active') && config('templatecookie.razorpay_key') && config('templatecookie.razorpay_secret');

    // some gateway is switched on in the settings
    $online = config('paypal.active') || config('templatecookie.stripe_active') || config('templatecookie.razorpay_active') || config('templatecookie.paystack_active')
        || config('templatecookie.ssl_active') || config('templatecookie.flw_active') || config('templatecookie.im_active') || config('templatecookie.midtrans_active') || config('templatecookie.mollie_active');

    // [id of the button, name, switched on and with its keys]; the script below ties each button to its form
    $gateways = array_filter([
        ['paypal_btn', __('paypal'), config('paypal.active') && config($paypal.'.client_id') && config($paypal.'.client_secret')],
        ['stripe_btn', __('stripe'), $stripe],
        ['iyzipay_btn', __('Iyzipay'), config('templatecookie.Iyzipay_api_key') && config('templatecookie.Iyzipay_api_secret') && config('templatecookie.Iyzipay_base_url')],
        ['razorpay_btn', __('razorpay'), $razorpay],
        ['paystack_btn', __('paystack'), config('templatecookie.paystack_active') && config('templatecookie.paystack_key') && config('templatecookie.paystack_secret')],
        ['flutter_btn', __('flutterwave'), $flutterwave],
        ['mollie_btn', __('mollie'), config('templatecookie.mollie_key') && config('templatecookie.mollie_active')],
        ['instamojo_btn', __('instamojo'), config('templatecookie.im_key') && config('templatecookie.im_secret') && config('templatecookie.im_url') && config('templatecookie.im_active')],
        ['midtrans_btn', __('midtrans'), $midtrans],
        ['ssl_btn', __('sslcommerz'), config('sslcommerz.active') && config('sslcommerz.store.id') && config('sslcommerz.store.password')],
    ], fn ($gateway) => $online && $gateway[2]);
@endphp

@section('title', __('plan').' ('.$plan->label.')')

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="$plan->label" :links="[[__('pricing'), route('website.plan')]]" />
            <h1>{{ __('plan') }}: {{ $plan->label }}</h1>
            <p>{{ __('total_amount_to_pay') }}: <strong class="pay-total">{{ currencyPosition($plan->price, true) }}</strong></p>
        </div>
    </section>

    <section class="section--sm">
        <div class="container">
            <h2 class="card-title">{{ __('online_payment_gatewats') }}</h2>
            @if ($gateways)
                <div class="grid grid-3">
                    @foreach ($gateways as [$id, $name])
                        <div class="card pay-option"><h3>{{ $name }}</h3><button class="btn btn-soft btn-sm" id="{{ $id }}" type="button">{{ __('pay_now') }}</button></div>
                    @endforeach
                </div>
            @else
                <x-iw.empty class="card" icon="bi-credit-card" :title="__('no_payment_method_available_here')" />
            @endif

            @if ($manual_payments && count($manual_payments))
                <h2 class="card-title mt-8">{{ __('manual_payment_gateways') }}</h2>
                <div class="grid grid-2">
                    @foreach ($manual_payments as $payment)
                        <form action="{{ route('manual.payment') }}" method="POST">
                            @csrf
                            <input type="hidden" name="payment_id" value="{{ $payment->id }}">
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <div class="card pay-option pay-option--manual">
                                <h3>{{ $payment->name }}</h3>
                                <div class="prose">{!! $payment->description !!}</div>
                                <button class="btn btn-soft btn-sm" type="submit">{{ __('pay_now') }}</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- The forms the buttons send. Stripe and Razorpay put their own button in the form, which the script clicks. --}}
        <form action="{{ route('paypal.post') }}" method="POST" id="paypal-form" hidden>@csrf</form>
        <form action="{{ route('stripe.post') }}" method="POST" hidden>
            @csrf
            @if ($stripe)
                <script id="stripe_script" src="https://checkout.stripe.com/checkout.js" class="stripe-button"
                    data-key="{{ config('templatecookie.stripe_key') }}" data-amount="{{ session('stripe_amount') }}"
                    data-name="{{ config('app.name') }}" data-description="Money pay with stripe"
                    data-locale="{{ app()->getLocale() == 'default' ? 'en' : app()->getLocale() }}" data-currency="{{ $code }}"></script>
            @endif
        </form>
        <form action="{{ route('razorpay.post') }}" method="POST" hidden>
            @csrf
            @if ($razorpay)
                <script id="razor_script" src="https://checkout.razorpay.com/v1/checkout.js"
                    data-key="{{ config('templatecookie.razorpay_key') }}" data-amount="{{ session('razor_amount') }}"
                    data-buttontext="Pay with Razorpay" data-name="{{ config('app.name') }}" data-description="Money pay with razorpay"
                    data-prefill.name="{{ authUser()->name }}" data-prefill.email="{{ authUser()->email }}"
                    data-theme.color="#2980b9" data-currency="INR"></script>
            @endif
        </form>
        <form action="{{ route('paystack.post') }}" method="POST" id="paystack-form" hidden>@csrf</form>
        @if ($flutterwave)
            <form method="POST" action="https://checkout.flutterwave.com/v3/hosted/pay" id="flutter-form" hidden>
                <input type="hidden" name="public_key" value="{{ config('templatecookie.flw_public_key') }}" />
                <input type="hidden" name="customer[email]" value="{{ authUser()->email }}" />
                <input type="hidden" name="customer[name]" value="{{ authUser()->name }}" />
                <input type="hidden" name="tx_ref" value="{{ generateReference() }}" />
                <input type="hidden" name="amount" value="{{ $flutterwave_amount }}" />
                <input type="hidden" name="currency" value="KES" />
                <input type="hidden" name="meta[token]" value="54" />
                <input type="hidden" name="redirect_url" value="{{ route('flutterwave.success') }}" />
            </form>
        @endif
        <form action="{{ route('mollie.payment') }}" method="POST" id="mollie-form" hidden>@csrf</form>
        <form action="{{ route('instamojo.pay') }}" method="POST" id="instamojo-form" hidden>@csrf</form>
        <form action="{{ route('sslc.payment') }}" method="POST" id="sslc-form" hidden>
            @csrf
            <input type="hidden" value="{{ session('ssl_amount') }}" name="amount" id="total_amount" />
            <input id="ssl_plan_id" type="hidden" name="plan_id" value="{{ $plan->id }}">
        </form>
        <form action="{{ route('iyzipay.post') }}" method="POST" id="iyzipay-form" hidden>@csrf</form>
    </section>
@endsection

@section('script')
    @if ($midtrans)
        <script src="{{ config('templatecookie.midtrans_live_mode') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('templatecookie.midtrans_client_key') }}"></script>
    @endif
    <script>
        const sends = { paypal_btn: '#paypal-form', iyzipay_btn: '#iyzipay-form', paystack_btn: '#paystack-form', flutter_btn: '#flutter-form', mollie_btn: '#mollie-form', instamojo_btn: '#instamojo-form', ssl_btn: '#sslc-form' };
        $.each(sends, function(button, form) {
            $('#' + button).on('click', function() { $(form).submit(); });
        });
        $('#stripe_btn').on('click', function() { $('.stripe-button-el').click(); });
        $('#razorpay_btn').on('click', function() { $('.razorpay-payment-button').click(); });

        @if ($midtrans)
            $('#midtrans_btn').on('click', function() {
                snap.pay(@js($mid_token), {
                    onSuccess: function() {
                        $.post(@js(route('midtrans.success')), { _token: @js(csrf_token()) }, function(response) { window.location.href = response.redirect_url; });
                    },
                    onPending: function() { alert(@js(__('Transaction is in pending state'))); },
                    onError: function() { alert(@js(__('Transaction is failed. Try again.'))); },
                });
            });
        @endif
    </script>
@endsection
