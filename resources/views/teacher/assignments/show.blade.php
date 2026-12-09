@extends('teacher.layouts.dashboard')

@section('title', 'Detail Tugas')
@section('page-title', $assignment->title)
@section('page-description', 'Pantau pengumpulan siswa, unduh berkas, dan beri nilai.')

@section('content')
<div class="mb-4 d-flex flex-wrap gap-2">
    <a href="{{ route('teacher.subjects.show', ['subject' => $assignment->subject, 'tab' => 'assignments']) }}#tugas" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke {{ $assignment->subject?->name ?? 'Mata Pelajaran' }}
    </a>
    {{-- Edit and "more" wrap as one group: on a phone they share the second row instead of
         leaving the "more" button alone on a third. --}}
    <div class="d-flex flex-grow-1 gap-2">
        <a href="{{ route('teacher.assignments.edit', $assignment) }}" class="btn btn-outline-primary">
            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit Tugas
        </a>
        <div class="dropdown ms-auto">
            <button class="btn btn-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lain untuk tugas ini" title="Aksi lain">
                <i class="bi bi-three-dots" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <form method="POST" action="{{ route('teacher.assignments.destroy', $assignment) }}"
                          onsubmit="return confirm('Hapus tugas ini beserta seluruh pengumpulan siswa? Tindakan ini tidak dapat dibatalkan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-trash me-2" aria-hidden="true"></i> Hapus Tugas
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="card card-dashboard">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <h2 class="h4 mb-0 text-break">{{ $assignment->title }}</h2>
                    <span class="badge {{ $assignment->isPublished() ? 'text-bg-success' : 'text-bg-secondary' }}">
                        {{ $assignment->isPublished() ? 'Dipublikasikan' : 'Draf' }}
                    </span>
                </div>
                <div class="text-muted">{{ $assignment->subject?->name ?? '-' }}</div>
            </div>
            <div class="d-flex flex-wrap gap-4 text-sm-end">
                <div>
                    <div class="text-muted small">Dibuat</div>
                    <div class="fw-semibold">{{ $assignment->created_at?->format('d-m-Y H:i') ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-muted small">Deadline</div>
                    <div class="fw-semibold {{ $assignment->isPastDue() ? 'text-danger' : '' }}">
                        {{ $assignment->due_at?->format('d-m-Y H:i') ?? '-' }}
                    </div>
                    <div class="text-muted small">Skor maksimal {{ $assignment->max_score }}</div>
                </div>
            </div>
        </div>

        <hr>

        <h3 class="h6">Instruksi Tugas</h3>
        <p class="text-break" style="white-space: pre-line;">{{ $assignment->instructions }}</p>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($assignment->hasAttachment())
                @include('files._preview-button', ['url' => route('teacher.assignments.download', $assignment), 'path' => $assignment->attachment_path, 'name' => $assignment->attachment_original_name])
                <a href="{{ route('teacher.assignments.download', $assignment) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-download me-1" aria-hidden="true"></i> {{ $assignment->attachment_original_name }}
                </a>
                <span class="text-muted small">{{ $assignment->readableAttachmentSize() }}</span>
            @else
                <span class="text-muted small">Tidak ada lampiran tugas.</span>
            @endif
            <span class="badge {{ $assignment->allows_text_response ? 'text-bg-light' : 'text-bg-secondary' }}">
                {{ $assignment->allows_text_response ? 'Jawaban teks diizinkan' : 'Jawaban teks tidak diizinkan' }}
            </span>
            <span class="badge {{ $assignment->allows_resubmission ? 'text-bg-light' : 'text-bg-secondary' }}">
                {{ $assignment->allows_resubmission ? 'Pengumpulan ulang diizinkan' : 'Tanpa pengumpulan ulang' }}
            </span>
        </div>
    </div>
</div>

@php
    $statFilters = [
        'submitted' => ['Terkumpul', $stats['submitted']],
        'not_submitted' => ['Belum Dikumpulkan', $stats['not_submitted']],
        'late' => ['Terlambat', $stats['late']],
        'pending' => ['Perlu Dinilai', $stats['pending']],
        'graded' => ['Sudah Dinilai', $stats['graded']],
    ];
@endphp
<div class="row g-3 mt-1" role="group" aria-label="Saring daftar pengumpulan">
    @foreach ($statFilters as $key => [$label, $count])
        @php($isActive = $filter === $key)
        <div class="col-6 col-lg">
            <a href="{{ route('teacher.assignments.show', $isActive ? $assignment : ['assignment' => $assignment, 'status' => $key]) }}#pengumpulan"
               @class(['card card-dashboard stat-filter h-100', 'is-active' => $isActive, 'is-attention' => $key === 'pending' && $count > 0])
               @if ($isActive) aria-current="true" @endif>
                <div class="card-body">
                    <div class="text-muted small">{{ $label }}</div>
                    <div class="h4 mb-0">{{ $count }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="card card-dashboard mt-3" id="pengumpulan">
    <div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0">Pengumpulan Siswa</h5>
            <div class="text-muted small">
                @if ($filter)
                    Menampilkan: {{ $statFilters[$filter][0] }} ({{ $rows->count() }} dari {{ $students->count() }} siswa)
                @else
                    Yang belum dinilai ditampilkan paling atas.
                @endif
            </div>
        </div>
        @if ($filter)
            <a href="{{ route('teacher.assignments.show', $assignment) }}#pengumpulan" class="btn btn-sm btn-light">
                <i class="bi bi-x-lg me-1" aria-hidden="true"></i> Tampilkan semua
            </a>
        @else
            <span class="badge text-bg-light">{{ $students->count() }} siswa</span>
        @endif
    </div>
    <div class="card-body">
        @if ($students->isEmpty())
            <div class="text-center text-muted py-4">
                <i class="bi bi-person-x fs-1" aria-hidden="true"></i>
                <p class="mt-2 mb-0">Belum ada siswa di kelas ini.</p>
            </div>
        @elseif ($rows->isEmpty())
            <div class="text-center text-muted py-4">
                <i class="bi bi-funnel fs-1" aria-hidden="true"></i>
                <p class="mt-2 mb-0">Tidak ada siswa dengan status ini.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Siswa</th>
                            <th>Status</th>
                            <th>Dikumpulkan</th>
                            <th>Nilai</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as ['student' => $student, 'submission' => $submission])
                            <tr>
                                <td>
                                    <div class="fw-semibold text-break">{{ $student->user?->name ?? 'Tanpa Nama' }}</div>
                                    <div class="text-muted small">NIS {{ $student->nis ?: '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $assignment->statusBadgeClassFor($submission) }}">
                                        {{ $assignment->statusLabelFor($submission) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($submission)
                                        <div>{{ $submission->submitted_at?->format('d-m-Y H:i') ?? '-' }}</div>
                                        <div class="text-muted small">
                                            @if ($submission->isGraded())
                                                Dinilai {{ $submission->graded_at?->format('d-m-Y H:i') ?? '-' }}
                                            @else
                                                Menunggu penilaian
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($submission?->isGraded())
                                        <span class="fw-semibold">{{ $submission->score }}</span>
                                        <span class="text-muted small">/ {{ $assignment->max_score }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($submission)
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            @if ($submission->hasFile())
                                                @include('files._preview-button', ['url' => route('teacher.submissions.download', [$assignment, $submission]), 'path' => $submission->file_path, 'name' => $submission->file_original_name, 'class' => 'btn btn-sm btn-outline-primary', 'iconOnly' => true])
                                                <a href="{{ route('teacher.submissions.download', [$assignment, $submission]) }}" class="btn btn-sm btn-outline-secondary" aria-label="Unduh {{ $submission->file_original_name }}" title="Unduh">
                                                    <i class="bi bi-download" aria-hidden="true"></i>
                                                </a>
                                            @endif
                                            <button @class(['btn btn-sm', 'btn-primary' => ! $submission->isGraded(), 'btn-outline-secondary' => $submission->isGraded()]) type="button" data-bs-toggle="collapse"
                                                    data-bs-target="#grade-{{ $submission->id }}" aria-expanded="false"
                                                    aria-controls="grade-{{ $submission->id }}">
                                                @if ($submission->isGraded())
                                                    <i class="bi bi-pencil me-1" aria-hidden="true"></i> Ubah Nilai
                                                @else
                                                    <i class="bi bi-award me-1" aria-hidden="true"></i> Beri Nilai
                                                @endif
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-muted small">Menunggu siswa</span>
                                    @endif
                                </td>
                            </tr>
                            @if ($submission)
                                @php($isOldGradeForm = (int) old('submission_id') === $submission->id)
                                <tr class="table-light">
                                    <td colspan="5" class="p-0 border-0">
                                        <div @class(['collapse', 'show' => $isOldGradeForm && $errors->any()]) id="grade-{{ $submission->id }}">
                                            <div class="p-3">
                                                <div class="mb-3">
                                                    <div class="text-muted small">Jawaban teks siswa</div>
                                                    <div class="text-break" style="white-space: pre-line;">{{ $submission->text_response ?: 'Tidak ada jawaban teks.' }}</div>
                                                </div>

                                                <form method="POST" action="{{ route('teacher.submissions.grade', [$assignment, $submission]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="submission_id" value="{{ $submission->id }}">
                                                    @if ($filter)
                                                        <input type="hidden" name="return_status" value="{{ $filter }}">
                                                    @endif
                                                    <div class="row g-2 align-items-end">
                                                        <div class="col-md-2">
                                                            <label class="form-label" for="score-{{ $submission->id }}">Nilai (0–{{ $assignment->max_score }})</label>
                                                            <input type="number" id="score-{{ $submission->id }}" name="score" min="0" max="{{ $assignment->max_score }}"
                                                                   @class(['form-control', 'is-invalid' => $isOldGradeForm && $errors->has('score')]) value="{{ $isOldGradeForm ? old('score', $submission->score) : $submission->score }}" required>
                                                            @if ($isOldGradeForm)
                                                                @error('score')
                                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                                @enderror
                                                            @endif
                                                        </div>
                                                        <div class="col-md-7">
                                                            <label class="form-label" for="feedback-{{ $submission->id }}">Umpan Balik</label>
                                                            <textarea id="feedback-{{ $submission->id }}" name="feedback" rows="2" @class(['form-control', 'is-invalid' => $isOldGradeForm && $errors->has('feedback')])>{{ $isOldGradeForm ? old('feedback', $submission->feedback) : $submission->feedback }}</textarea>
                                                            @if ($isOldGradeForm)
                                                                @error('feedback')
                                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                                @enderror
                                                            @endif
                                                        </div>
                                                        <div class="col-md-3">
                                                            <button type="submit" class="btn btn-primary w-100">
                                                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Simpan Nilai
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
