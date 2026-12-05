@extends('student.layouts.dashboard')

@section('title', 'Detail Mata Pelajaran')
@section('page-title', $subject->name)
@section('page-description', 'Kelas '.($classroom?->name ?? '-').' · Kode '.$subject->code)

@section('content')
@php
    $teachers = $subject->teachingAssignments->pluck('teacher.name')->filter()->unique();
@endphp

<div class="mb-4">
    <a href="{{ route('student.subjects.index') }}" class="btn btn-light">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke Mata Pelajaran
    </a>
</div>

<div class="card card-dashboard">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="subject-summary">
                <div class="subject-card__line">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    <div>
                        <div class="text-muted small">Guru Pengampu</div>
                        <div class="fw-semibold text-break">{{ $teachers->isNotEmpty() ? $teachers->implode(', ') : 'Belum ditentukan' }}</div>
                    </div>
                </div>
                <div class="subject-card__line">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    <div>
                        <div class="text-muted small">Jadwal</div>
                        @if ($subject->schedules->isEmpty())
                            <div class="text-muted">Belum ada jadwal</div>
                        @else
                            <div class="subject-card__chips mt-1">
                                @foreach ($subject->schedules as $schedule)
                                    <span class="subject-chip">{{ \App\Models\ClassSchedule::DAYS[$schedule->day_of_week] ?? '-' }} &middot; {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('student.quizzes.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-patch-question me-1" aria-hidden="true"></i> Lihat Kuis
            </a>
        </div>
        @if ($subject->description)
            <p class="text-muted mb-0 mt-3 text-break">{{ $subject->description }}</p>
        @endif
    </div>
</div>

@if ($pendingAssignments->isNotEmpty() && $tab === 'materials')
    <div class="card card-dashboard mt-3">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Tugas Belum Dikerjakan</h5>
            <span class="badge text-bg-light">{{ $pendingAssignments->count() }} tugas</span>
        </div>
        <div class="card-body">
            <div class="list-group list-group-flush">
                @foreach ($pendingAssignments as $task)
                    @php
                        $due = $task->dueSummary();
                        $dueBadge = match ($due['tone']) {
                            'danger' => 'text-bg-danger',
                            'warning' => 'text-bg-warning',
                            default => 'text-bg-light',
                        };
                    @endphp
                    <a href="{{ route('student.assignments.show', [$subject, $task]) }}" class="link-row">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="min-w-0">
                                <div class="fw-semibold text-break">{{ $task->title }}</div>
                                <div class="text-muted small">Skor maks. {{ $task->max_score }}</div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <span class="badge {{ $dueBadge }}">{{ $due['text'] }}</span>
                                @if ($task->due_at && $due['text'] !== $task->due_at->format('d-m-Y'))
                                    <div class="text-muted small mt-1">{{ $task->due_at->format('d-m-Y H:i') }}</div>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

<div class="mt-4 subject-tabs-anchor" id="materi">
    <span id="tugas" class="subject-tabs-anchor" aria-hidden="true"></span>
    <ul class="nav nav-tabs">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'materials' ? 'active' : '' }}"
               href="{{ route('student.subjects.show', ['subject' => $subject, 'tab' => 'materials']) }}#materi">
                <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Materi
                <span class="badge text-bg-light ms-1">{{ $learningMaterials->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'assignments' ? 'active' : '' }}"
               href="{{ route('student.subjects.show', ['subject' => $subject, 'tab' => 'assignments']) }}#tugas">
                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> Tugas
                <span class="badge text-bg-light ms-1">{{ $lmsAssignments->count() }}</span>
            </a>
        </li>
    </ul>

    <div class="card card-dashboard rounded-top-0 border-top-0">
        @if ($tab === 'materials')
            <div class="card-header bg-white border-0">
                <h5 class="mb-0">Materi Pelajaran</h5>
                <div class="text-muted small">Materi yang dipublikasikan oleh guru pengampu untuk kelas Anda.</div>
            </div>
            <div class="card-body">
                @if ($learningMaterials->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-folder-x fs-1" aria-hidden="true"></i>
                        <p class="mt-2 mb-0">Belum ada materi yang dipublikasikan.</p>
                        <p class="small">Materi akan tampil di sini setelah guru mempublikasikannya.</p>
                    </div>
                @else
                    @foreach ($learningMaterials as $material)
                        @php($canPreview = $material->hasFile() && \App\Http\Controllers\Controller::previewTypeFor($material->file_path))
                        <div class="material-row">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <h6 class="mb-1 text-break">
                                        <a href="{{ route('student.materials.show', [$subject, $material]) }}" class="material-row__title">{{ $material->title }}</a>
                                    </h6>
                                    <div class="text-muted small">
                                        {{ $material->teacher?->name ?? 'Guru' }}
                                        &middot;
                                        {{ $material->published_at?->format('d-m-Y H:i') ?? '-' }}
                                    </div>
                                </div>
                                <span class="badge text-bg-light">{{ $material->kindLabel() }}</span>
                            </div>

                            @if ($material->description)
                                <p class="mt-2 mb-2 text-break">{{ \Illuminate\Support\Str::limit($material->description, 220) }}</p>
                            @endif

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                @if ($canPreview)
                                    @include('files._preview-button', ['url' => route('student.materials.download', [$subject, $material]), 'path' => $material->file_path, 'name' => $material->file_original_name, 'class' => 'btn btn-sm btn-primary'])
                                    <a href="{{ route('student.materials.download', [$subject, $material]) }}" class="btn btn-sm btn-outline-secondary" aria-label="Unduh {{ $material->file_original_name ?: $material->title }}" title="Unduh">
                                        <i class="bi bi-download" aria-hidden="true"></i>
                                    </a>
                                @elseif ($material->hasFile())
                                    <a href="{{ route('student.materials.download', [$subject, $material]) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-download me-1" aria-hidden="true"></i> Unduh
                                    </a>
                                @endif
                                @if ($material->hasExternalUrl())
                                    <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" @class(['btn btn-sm', 'btn-primary' => ! $material->hasFile(), 'btn-outline-secondary' => $material->hasFile()])>
                                        <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i> Buka Tautan
                                    </a>
                                @endif
                                @if (! $material->hasFile() && ! $material->hasExternalUrl())
                                    <a href="{{ route('student.materials.show', [$subject, $material]) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-book me-1" aria-hidden="true"></i> Baca Materi
                                    </a>
                                @endif
                                @if ($material->hasFile())
                                    <span class="text-muted small">{{ $material->readableFileSize() }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        @else
            <div class="card-header bg-white border-0">
                <h5 class="mb-0">Tugas dan Pengumpulan</h5>
                <div class="text-muted small">Tugas yang dipublikasikan untuk kelas Anda beserta status pengumpulan.</div>
            </div>
            <div class="card-body">
                @if ($lmsAssignments->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-file-earmark-x fs-1" aria-hidden="true"></i>
                        <p class="mt-2 mb-0">Belum ada tugas yang dipublikasikan.</p>
                        <p class="small">Tugas akan tampil di sini setelah guru mempublikasikannya.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tugas</th>
                                    <th>Guru</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lmsAssignments as $lmsAssignment)
                                    @php($submission = $lmsAssignment->submissions->first())
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-break">{{ $lmsAssignment->title }}</div>
                                            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($lmsAssignment->instructions, 90) }}</div>
                                        </td>
                                        <td>{{ $lmsAssignment->teacher?->name ?? '-' }}</td>
                                        <td>
                                            <div class="{{ $lmsAssignment->isPastDue() && ! $submission?->isGraded() ? 'text-danger fw-semibold' : '' }}">
                                                {{ $lmsAssignment->due_at?->format('d-m-Y H:i') ?? '-' }}
                                            </div>
                                            <div class="text-muted small">Skor maks. {{ $lmsAssignment->max_score }}</div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $lmsAssignment->statusBadgeClassFor($submission) }}">
                                                {{ $lmsAssignment->statusLabelFor($submission) }}
                                            </span>
                                            @if ($submission?->isGraded())
                                                <div class="small text-muted mt-1">Nilai: {{ $submission->score }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('student.assignments.show', [$subject, $lmsAssignment]) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                                {{ $submission?->isGraded() ? 'Lihat Nilai' : ($submission ? 'Lihat Pengumpulan' : 'Kumpulkan Tugas') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
