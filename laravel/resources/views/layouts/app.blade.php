<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script>
    (function () {
      var stored = localStorage.getItem('moza-theme');
      var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>
  <title>@yield('title', 'Moza — Hand-Poured Candles')</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/moza.pfp3.png') }}" />
  <link rel="apple-touch-icon" href="{{ asset('assets/moza.pfp3.png') }}" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
@stack('head')
</head>
<body data-page="@yield('page')">

  <header id="site-header" class="site-header"></header>

@yield('content')

  <footer id="site-footer" class="site-footer"></footer>

@yield('after_footer')
  <script type="module" src="{{ asset('assets/js/layout.js') }}"></script>
@stack('scripts')
</body>
</html>
