<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'SIMPKL - KPU Provinsi Banten')</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=6901">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-kpu-v6901.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon-kpu-v6901.png') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1.0.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-ui-v26.css') }}?v=2.6.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-compact-v27.css') }}?v=2.7.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-login-v36.css') }}?v=3.6.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-login-eye-v37.css') }}?v=3.7.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-pengajuan-v38.css') }}?v=3.8.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-pengajuan-sukses-v39.css') }}?v=3.9.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-pengajuan-form-v41.css') }}?v=4.1.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-dialog-v48.css') }}?v=4.8.0">
  <link rel="stylesheet" href="{{ asset('css/simpkl-visual-v6517.css') }}?v=6.5.17">
  <link rel="stylesheet" href="{{ asset('css/simpkl-interface.css') }}?v=6932">
</head>
<body class="auth-body simpkl-v6517">
  <div class="auth-page">
    <div class="auth-center">
      @if(session('success'))<div class="notice notice-success" data-simpkl-flash="success" role="status">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="notice notice-error" data-simpkl-flash="error" role="alert">{{ session('error') }}</div>@endif
      @yield('content')
      <footer class="auth-footer">© {{ date('Y') }} Komisi Pemilihan Umum Provinsi Banten</footer>
    </div>
  </div>
  <script src="{{ asset('js/app.js') }}"></script>
  <script src="{{ asset('js/simpkl-dialog-v48.js') }}?v=4.8.0"></script>
  <script src="{{ asset('js/simpkl-interface.js') }}?v=6932" defer></script>
  <script src="{{ asset('js/simpkl-visual-v6517.js') }}?v=6.5.17" defer></script>
</body>
</html>
