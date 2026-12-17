<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Hasil Reset Kata Sandi - SIMPKL</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f5f7;color:#24354c;font:15px/1.55 system-ui,sans-serif}main{max-width:520px;margin:clamp(16px,6vw,64px) auto;padding:0 16px}.card{background:white;border:1px solid #dce2e9;border-top:4px solid #781e29;border-radius:10px;padding:24px}.brand{font-size:12px;font-weight:700;color:#781e29}h1{font-size:22px;margin:8px 0 14px}p{margin:10px 0}.notice{padding:12px;background:#fff7ea;border:1px solid #ebd8ba;border-radius:7px}.secret{margin:18px 0;display:grid;gap:8px}label{font-weight:600;font-size:13px}input{width:100%;border:1px solid #dce2e9;border-radius:6px;font:18px monospace;padding:12px;color:#24354c}.buttons{display:flex;flex-wrap:wrap;gap:8px}button,a{font:inherit;min-height:42px;padding:9px 13px;border:1px solid #dce2e9;border-radius:6px;background:white;color:#24354c;text-decoration:none;cursor:pointer}.primary{display:block;text-align:center;background:#781e29;color:white;border-color:#781e29;margin-top:20px}.muted{font-size:13px;color:#526477}button:focus-visible,a:focus-visible{outline:3px solid #be7c87;outline-offset:2px}
</style>
</head>
<body><main><section class="card">
<div class="brand">SIMPKL · KPU Provinsi Banten</div>
<h1>Kata sandi berhasil direset</h1>
<p><strong>{{ $participantName }}</strong></p>
@if($outcome !== 'manual')
<p class="notice" role="status">Pengiriman WhatsApp {{ $outcome === 'failed' ? 'tidak berhasil' : 'belum terkonfirmasi' }}. Kata sandi sudah diperbarui. Periksa penerimaan pesan sebelum menyerahkan kata sandi secara langsung.</p>
@else
<p>Serahkan kata sandi sementara kepada peserta secara aman.</p>
@endif
<div class="secret" id="secret-area">
<label for="temporary-password">Kata sandi sementara</label>
<input id="temporary-password" type="password" readonly autocomplete="off" value="{{ $temporaryPassword }}">
<div class="buttons"><button type="button" id="show" aria-pressed="false">Tampilkan</button><button type="button" id="copy">Salin</button></div>
<span id="copy-status" class="muted" role="status"></span>
</div>
<p class="muted">Peserta wajib mengganti kata sandi saat masuk. Jangan muat ulang halaman ini. Kata sandi tidak dapat ditampilkan kembali setelah keluar dari halaman ini. Jika reset lain dilakukan, kata sandi ini tidak lagi berlaku.</p>
<a class="primary" id="back" href="{{ route('admin.peserta') }}">Kembali ke Data Peserta</a>
</section></main>
<script>
(function(){
const field=document.getElementById('temporary-password');
const show=document.getElementById('show');
const copy=document.getElementById('copy');
const status=document.getElementById('copy-status');
show.addEventListener('click',()=>{const visible=field.type==='password';field.type=visible?'text':'password';show.textContent=visible?'Sembunyikan':'Tampilkan';show.setAttribute('aria-pressed',String(visible));});
copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(field.value);status.textContent='Kata sandi disalin. Bersihkan clipboard setelah digunakan.';}catch(e){field.type='text';show.textContent='Sembunyikan';show.setAttribute('aria-pressed','true');field.focus();field.select();status.textContent='Salin kata sandi yang dipilih secara manual.';}});
function clear(){field.value='';field.removeAttribute('value');document.getElementById('secret-area').hidden=true;}
window.addEventListener('pagehide',clear);window.addEventListener('pageshow',e=>{if(e.persisted)clear();});document.getElementById('back').addEventListener('click',clear);
})();
</script>
</body></html>
