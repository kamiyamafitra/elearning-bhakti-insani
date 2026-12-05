@extends('admin.layouts.dashboard')

@section('title', 'Ubah Pengumuman')

@section('content')
<div class="page-header">
    <div>
        <h1 class="h3 mb-1">Ubah Pengumuman</h1>
        <p class="mb-0" style="color: var(--sb-text-secondary);">Perbarui isi dan sasaran pengumuman.</p>
    </div>
    <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
    </a>
</div>

@include('admin.announcements._form', [
    'action' => route('admin.announcements.update', $announcement),
    'submitLabel' => 'Perbarui',
])
@endsection
