<link rel="stylesheet" href="{{ asset('css/simpkl-public-info-v830.css') }}?v=833">
<nav class="simpkl-info-footer" aria-label="Informasi SIMPKL">
  <a href="{{ route('public.tentang') }}" @if(request()->routeIs('public.tentang')) aria-current="page" @endif>Tentang SIMPKL</a>
  <a href="{{ route('public.privasi') }}" @if(request()->routeIs('public.privasi')) aria-current="page" @endif>Kebijakan Privasi</a>
  <a href="{{ route('public.ketentuan') }}" @if(request()->routeIs('public.ketentuan')) aria-current="page" @endif>Ketentuan Layanan</a>
</nav>
