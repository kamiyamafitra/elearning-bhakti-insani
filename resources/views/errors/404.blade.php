@extends('errors.layout')

@section('code', '404')
@section('icon', 'bi-signpost-split')
@section('title', 'Halaman tidak ditemukan')
@section('message', 'Alamat yang Anda buka tidak ada atau sudah dipindahkan. Periksa kembali tautannya, atau kembali ke beranda.')
@section('actions')
    <button type="button" class="btn btn-light" onclick="history.length > 1 ? history.back() : (location.href = '/')">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Halaman Sebelumnya
    </button>
@endsection
