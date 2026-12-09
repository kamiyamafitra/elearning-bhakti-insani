@extends('student.layouts.dashboard')

@section('title', 'Dashboard Siswa')
@section('page-title', 'Halo, '.auth()->user()->name.'!')
@section('page-description', $classroom ? 'Kelas '.$classroom->name.' · '.($classroom->academicYear?->name ?? 'Tahun ajaran aktif') : 'Kelas Anda belum ditetapkan. Hubungi administrator untuk melengkapi data.')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-dashboard h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center gap-2">
                <h5 class="mb-0">Tugas Mendatang</h5>
                @if ($pendingAssignments > 0)
                    <span class="badge text-bg-light">{{ $pendingAssignments }} belum dikerjakan</span>
                @endif
            </div>
            <div class="card-body">
                @if ($upcomingTasks->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-check2-circle fs-1" aria-hidden="true"></i>
                        <p class="mt-2 mb-0">Tidak ada tugas yang menunggu. Semua sudah dikumpulkan.</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($upcomingTasks as $task)
                            @php
                                $due = $task->dueSummary();
                                $dueBadge = match ($due['tone']) {
                                    'danger' => 'text-bg-danger',
                                    'warning' => 'text-bg-warning',
                                    default => 'text-bg-light',
                                };
                            @endphp
                            <a href="{{ route('student.assignments.show', [$task->subject_id, $task]) }}" class="link-row">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-break">{{ $task->title }}</div>
                                        <div class="text-muted small text-break">{{ $task->subject?->name ?? '-' }}</div>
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
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-dashboard h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Pengumuman Terbaru</h5>
                <a href="{{ route('student.announcements.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                @if ($announcements->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-megaphone fs-1" aria-hidden="true"></i>
                        <p class="mt-2 mb-0">Belum ada pengumuman.</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($announcements as $announcement)
                            <a href="{{ route('student.announcements.show', $announcement) }}" class="link-row">
                                <div class="fw-semibold text-break">{{ $announcement->title }}</div>
                                <div class="text-muted small">{{ \Illuminate\Support\Str::limit($announcement->content, 90) }}</div>
                                <div class="text-muted small mt-1">{{ $announcement->published_at?->format('d-m-Y H:i') ?? $announcement->created_at?->format('d-m-Y H:i') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-dashboard h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-journal-bookmark fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Mata Pelajaran</div>
                    <div class="h4 mb-0">{{ $totalSubjects }}</div>
                    <div class="small text-muted">{{ $availableAssignments }} tugas tersedia</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-dashboard h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-file-earmark-text fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Tugas Belum Dikerjakan</div>
                    <div class="h4 mb-0">{{ $pendingAssignments }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-dashboard h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-clock-history fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Deadline 7 Hari</div>
                    <div class="h4 mb-0">{{ $upcomingDeadlines }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-dashboard h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon">
                    <i class="bi bi-award fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">Tugas Dinilai</div>
                    <div class="h4 mb-0">{{ $gradedAssignments }}</div>
                    <div class="small text-muted">Nilai terbaru: {{ $latestGrade ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-dashboard h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Mata Pelajaran Saya</h5>
                <a href="{{ route('student.subjects.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                @if ($subjects->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-journal-bookmark fs-1" aria-hidden="true"></i>
                        <p class="mt-2 mb-0">Belum ada mata pelajaran yang terdaftar untuk kelas Anda.</p>
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($subjects->take(5) as $subject)
                            @php
                                $teachers = $subject->teachingAssignments->pluck('teacher.name')->filter()->unique();
                                $firstSchedule = $subject->schedules->first();
                            @endphp
                            <a href="{{ route('student.subjects.show', $subject) }}" class="list-group-item list-group-item-action px-0 py-3">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-break">{{ $subject->name }}</div>
                                        <div class="text-muted small">
                                            {{ $subject->code }}
                                            @if ($teachers->isNotEmpty())
                                                &middot; {{ $teachers->implode(', ') }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        @if ($firstSchedule)
                                            <span class="badge text-bg-light">{{ \App\Models\ClassSchedule::DAYS[$firstSchedule->day_of_week] ?? '' }}</span>
                                            <div class="text-muted small mt-1">{{ substr($firstSchedule->start_time, 0, 5) }}–{{ substr($firstSchedule->end_time, 0, 5) }}</div>
                                        @else
                                            <span class="badge text-bg-light">Tanpa jadwal</span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-dashboard h-100">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0">Informasi Siswa</h5>
            </div>
            <div class="card-body">
                @if ($student)
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="text-muted small">Nama</div>
                            <div class="fw-semibold text-break">{{ auth()->user()->name }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Kelas</div>
                            <div class="fw-semibold text-break">{{ $classroom?->name ?? '-' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">NIS</div>
                            <div class="fw-semibold">{{ $student->nis ?: '-' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">NISN</div>
                            <div class="fw-semibold">{{ $student->nisn ?: '-' }}</div>
                        </div>
                    </div>
                @else
                    <p class="text-muted mb-0">Data siswa belum lengkap. Hubungi administrator.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
