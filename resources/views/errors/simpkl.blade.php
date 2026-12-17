<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title>{{ $heading }} | SIMPKL</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f5f5f6;color:#24262a;font:16px/1.6 Arial,Helvetica,sans-serif}header{background:#701e24;color:white;padding:20px 24px;border-bottom:4px solid #542026}.brand{max-width:1040px;margin:auto}.brand strong{display:block;font-size:17px;letter-spacing:.03em}.brand span{font-size:13px}main{max-width:660px;margin:clamp(32px,9vw,96px) auto;padding:0 20px}.panel{background:white;border:1px solid #dedee2;border-radius:10px;padding:clamp(22px,5vw,38px);border-top:4px solid #701e24}.code{font-size:14px;color:#701e24;font-weight:bold;letter-spacing:.04em}h1{font-size:clamp(23px,4vw,30px);line-height:1.25;margin:12px 0 16px}p{margin:0 0 24px;color:#4c5056;overflow-wrap:anywhere}.action{display:inline-block;background:#701e24;color:white;text-decoration:none;border-radius:6px;padding:11px 18px;font-weight:bold;font-size:14px}.action:hover{background:#54191d}.action:focus-visible{outline:3px solid #a76b18;outline-offset:4px}footer{max-width:660px;margin:0 auto;padding:0 20px 28px;font-size:13px;color:#575b61}@media(max-width:420px){header{padding:16px 20px}.action{display:block;text-align:center}}
</style>
</head>
<body>
<header><div class="brand"><strong>SIMPKL</strong><span>KPU Provinsi Banten</span></div></header>
<main><section class="panel" aria-labelledby="error-title"><div class="code">Kode {{ $code }}</div><h1 id="error-title">{{ $heading }}</h1><p>{{ $description }}</p><a class="action" href="{{ url('/') }}">Ke Halaman Utama</a></section></main>
<footer>Sistem Informasi Magang dan PKL</footer>
</body>
</html>
