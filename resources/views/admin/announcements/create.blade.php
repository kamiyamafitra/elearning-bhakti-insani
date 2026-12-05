@extends('admin.layouts.dashboard')

@section('title', 'Tambah Pengumuman')

@section('content')
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Tambah Pengumuman</h1>
        <p class="mb-0" style="color: var(--sb-text-secondary);">Bagikan informasi untuk seluruh sekolah, peran tertentu, atau kelas tertentu.</p>
    </div>
    <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
    </a>
</div>

@include('admin.announcements._form', [
    'action' => route('admin.announcements.store'),
    'submitLabel' => 'Simpan',
])
@endsection
