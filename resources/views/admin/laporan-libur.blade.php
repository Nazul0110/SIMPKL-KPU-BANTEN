@extends('layouts.dashboard')
@section('title', 'Hari Libur')
@section('content')
<link rel="stylesheet" href="{{ asset('css/laporan-v29.css') }}?v=2.9.0">
<div class="page-heading"><div><a class="sr-back" href="{{ route('admin.laporan') }}">← Kembali ke Laporan</a><h1>Hari Libur</h1></div></div>
<div class="panel sim-report">
    <form method="post" action="{{ route('admin.laporan.libur.store') }}" class="sr-filter">
        @csrf
        <label>Tanggal <input type="date" name="tanggal" value="{{ old('tanggal') }}" required></label>
        <label>Keterangan <input name="nama" maxlength="120" value="{{ old('nama') }}" placeholder="Libur kantor" required></label>
        <button class="btn btn-red btn-small" type="submit">Tambah Libur</button>
    </form>
    <div class="sr-table-wrap"><table class="sr-table">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Sumber</th><th></th></tr></thead>
        <tbody>
        @foreach($items as $item)
        <tr><td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
            <td>{{ $item->nama }}</td><td>{{ $item->sumber === 'nasional' ? 'Libur Nasional' : 'KPU' }}</td>
            <td>@if($item->sumber === 'kantor')
                <form method="post" action="{{ route('admin.laporan.libur.hapus', $item->id) }}" onsubmit="return confirm('Hapus hari libur ini?')">@csrf @method('DELETE')<button class="btn btn-outline btn-small" type="submit">Hapus</button></form>
                @endif</td>
        </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endsection
