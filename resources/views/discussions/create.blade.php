@extends($layout)

@section('title', 'Buat Diskusi')
@section('page-title', 'Buat Diskusi')
@section('page-description', 'Ajukan pertanyaan atau topik kepada kelas.')

@section('content')
<div class="mb-4">
    <a href="{{ route("{$routePrefix}.index") }}" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
    </a>
</div>

@php
    $tips = str_starts_with($routePrefix, 'teacher')
        ? [
            'Tulis judul yang langsung menyebut topiknya, misalnya "Cara menghitung subnet /26", agar siswa tahu isinya sebelum membuka.',
            'Diskusi hanya terlihat oleh siswa di kelas itu dan guru mata pelajarannya.',
            'Dari halaman diskusi, Anda dapat menyematkan diskusi penting agar tampil paling atas, memilih jawaban terbaik, dan menutup diskusi yang sudah selesai.',
            'Diskusi tidak dapat diubah setelah dikirim, tetapi dapat dihapus.',
        ]
        : [
            'Tulis judul yang langsung menyebut pertanyaannya, misalnya "Cara menghitung subnet /26", bukan "Tolong bantu".',
            'Jelaskan apa yang sudah dicoba dan bagian mana yang belum dipahami. Foto soal atau tangkapan layar juga membantu.',
            'Diskusi hanya terlihat oleh teman sekelas dan guru mata pelajarannya.',
            'Diskusi tidak dapat diubah setelah dikirim, tetapi dapat dihapus. Guru dapat memilih jawaban terbaik dan menutup diskusi yang sudah selesai.',
        ];
@endphp

<div class="row g-4 align-items-start form-layout">
    <div class="col-xl-8">
        <div class="card card-dashboard">
            <div class="card-body">
                <form method="POST" action="{{ route("{$routePrefix}.store") }}" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="room">Kelas dan Mata Pelajaran</label>
                            <select id="room" name="room" class="form-select @error('room') is-invalid @enderror" required>
                                <option value="">Pilih...</option>
                                @foreach ($rooms as $room)
                                    <option value="{{ $room->key }}" @selected($selectedRoomKey === $room->key)>{{ $room->label }}</option>
                                @endforeach
                            </select>
                            @error('room')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="title">Judul</label>
                            <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" maxlength="255" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="body">Isi</label>
                            <textarea id="body" name="body" rows="6" class="form-control @error('body') is-invalid @enderror" maxlength="5000" required>{{ old('body') }}</textarea>
                            @error('body')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            @include('discussions._image-field')
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Kirim Diskusi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-xl-4 form-layout__aside">
        @include('forms._tips', ['title' => 'Tips Diskusi', 'tips' => $tips])
    </div>
</div>
@endsection
