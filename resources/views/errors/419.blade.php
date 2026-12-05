@extends('errors.layout')

@section('code', '419')
@section('icon', 'bi-hourglass-split')
@section('title', 'Sesi sudah berakhir')
@section('message', 'Halaman terlalu lama dibiarkan terbuka, jadi data belum dikirim. Kembali, muat ulang halaman, lalu coba lagi.')
@section('actions')
    <button type="button" class="btn btn-light" onclick="history.length > 1 ? history.back() : (location.href = '/')">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Halaman Sebelumnya
    </button>
@endsection
