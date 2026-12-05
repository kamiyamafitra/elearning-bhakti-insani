@extends('admin.layouts.dashboard')

@section('title', 'Tambah Mata Pelajaran')

@section('content')
<div class="page-header">
    <h1 class="h3">Tambah Mata Pelajaran</h1>
    <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline-secondary">Kembali</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.subjects.store') }}">
            @csrf

            <h2 class="h6 text-uppercase fw-bold mb-3 text-muted">Informasi Mata Pelajaran</h2>

            <div class="mb-3">
                <label class="form-label" for="code">Kode Mata Pelajaran</label>
                <input type="text" id="code" name="code" class="form-control" value="{{ old('code') }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="name">Nama Mata Pelajaran</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea id="description" name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
            </div>

            @include('admin.subjects.partials.schedule-editor', [
                'classes' => $classes,
                'teachers' => $teachers,
            ])

            <button class="btn btn-primary mt-4">Simpan</button>
        </form>
    </div>
</div>
@endsection
