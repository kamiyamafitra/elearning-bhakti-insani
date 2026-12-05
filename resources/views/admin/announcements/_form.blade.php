{{--
    Announcement form: the message (title, text, picture) in a wide card on the left, who sees it and when, plus the
    save button, in a narrower card on the right. Below 1200px the two cards stack, message first.
    Expects: $action, $classes, $submitLabel; $announcement when editing (its $method is then PUT).
--}}
@php
    $announcement ??= new \App\Models\Announcement;
@endphp

<form class="form-layout" method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($announcement->exists)
        @method('PUT')
    @endif

    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <div class="card card-dashboard">
                <div class="card-body">
                    <h2 class="admin-form__section-title h6 mb-3">Isi Pengumuman</h2>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="title">Judul</label>
                            <input type="text" id="title" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $announcement->title) }}" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="content">Isi Pengumuman</label>
                            <textarea id="content" name="content" class="form-control @error('content') is-invalid @enderror" rows="10" required>{{ old('content', $announcement->content) }}</textarea>
                            @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($announcement->image_path)
                            <div class="col-12">
                                <div class="form-label">Gambar Saat Ini</div>
                                <img src="{{ route('admin.announcements.image', $announcement) }}" alt="Gambar pengumuman saat ini" class="rounded border bg-light d-block mb-2" style="width: 120px; height: 120px; object-fit: cover;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image" @checked(old('remove_image'))>
                                    <label class="form-check-label" for="remove_image">Hapus gambar ini</label>
                                </div>
                                <div class="form-text">Atau pilih gambar baru di bawah untuk menggantinya.</div>
                            </div>
                        @endif
                        <div class="col-12">
                            @include('discussions._image-field')
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 form-layout__aside">
            <div class="card card-dashboard">
                <div class="card-body">
                    <h2 class="admin-form__section-title h6 mb-3">Sasaran dan Jadwal</h2>
                    <div class="row g-3">
                        <div class="col-md-4 col-xl-12">
                            <label class="form-label" for="visibility">Visibilitas</label>
                            <select id="visibility" name="visibility" class="form-select @error('visibility') is-invalid @enderror" required>
                                <option value="all" @selected(old('visibility', $announcement->visibility ?? 'all') === 'all')>Seluruh Sekolah</option>
                                <option value="role" @selected(old('visibility', $announcement->visibility) === 'role')>Berdasarkan Peran</option>
                                <option value="class" @selected(old('visibility', $announcement->visibility) === 'class')>Berdasarkan Kelas</option>
                            </select>
                            @error('visibility')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4 col-xl-12">
                            <label class="form-label" for="target_role">Target Peran</label>
                            <select id="target_role" name="target_role" class="form-select @error('target_role') is-invalid @enderror">
                                <option value="">-- Tidak Digunakan --</option>
                                <option value="teacher" @selected(old('target_role', $announcement->target_role) === 'teacher')>Guru</option>
                                <option value="student" @selected(old('target_role', $announcement->target_role) === 'student')>Siswa</option>
                            </select>
                            @error('target_role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Wajib dipilih jika visibilitas berdasarkan peran.</div>
                        </div>
                        <div class="col-md-4 col-xl-12">
                            <label class="form-label" for="class_id">Target Kelas</label>
                            <select id="class_id" name="class_id" class="form-select @error('class_id') is-invalid @enderror">
                                <option value="">-- Tidak Digunakan --</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" @selected((string) old('class_id', $announcement->class_id) === (string) $class->id)>{{ $class->name }}</option>
                                @endforeach
                            </select>
                            @error('class_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Wajib dipilih jika visibilitas berdasarkan kelas.</div>
                        </div>
                        <div class="col-md-6 col-xl-12">
                            <label class="form-label" for="published_at">Tanggal Publikasi</label>
                            <input type="datetime-local" id="published_at" name="published_at" class="form-control @error('published_at') is-invalid @enderror" value="{{ old('published_at', $announcement->published_at?->format('Y-m-d\TH:i')) }}">
                            @error('published_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Kosongkan agar langsung tayang saat disimpan, atau isi waktu nanti untuk menjadwalkan.</div>
                        </div>
                        <div class="col-md-6 col-xl-12">
                            <label class="form-label" for="expires_at">Tanggal Berakhir <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="datetime-local" id="expires_at" name="expires_at" class="form-control @error('expires_at') is-invalid @enderror" value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}">
                            @error('expires_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Pengumuman otomatis disembunyikan setelah waktu ini, lalu dihapus permanen 6 bulan kemudian. Kosongkan agar tampil terus.</div>
                        </div>
                    </div>

                    <div class="form-layout__actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> {{ $submitLabel }}
                        </button>
                        <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
