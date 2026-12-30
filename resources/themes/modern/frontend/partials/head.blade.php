<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="description" content="@yield('description')">
<meta property="og:image" content="@yield('og:image')">
<title>@yield('title') - {{ config('app.name') }}</title>
<link rel="canonical" href="{{ url()->current() }}" />
<script>document.documentElement.classList.add('js')</script>
@yield('ld-data')
