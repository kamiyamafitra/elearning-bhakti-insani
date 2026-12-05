@extends('errors.layout')

@section('code', '403')
@section('icon', 'bi-shield-lock')
@section('title', 'Akses ditolak')
@section('message', 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Jika menurut Anda ini keliru, hubungi administrator sekolah.')
@section('actions')
    <button type="button" class="btn btn-light" onclick="history.length > 1 ? history.back() : (location.href = '/')">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Halaman Sebelumnya
    </button>
@endsection
