{{--
    Student subject card: who teaches it, when it meets, and what is waiting (materials, unfinished tasks).
    The class is left out on purpose: it is the same for every card and already shown in the page header.
--}}
@php
    $teachers = $subject->teachingAssignments->pluck('teacher.name')->filter()->unique();
    $pending = (int) ($subject->pending_assignments_count ?? 0);
    $materials = (int) ($subject->materials_count ?? 0);
@endphp

<article class="subject-card subject-card--compact">
    <header class="subject-card__header">
        <div class="subject-card__icon">
            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
        </div>
        <div class="subject-card__heading">
            <h2 class="subject-card__title">{{ $subject->name }}</h2>
            <span class="subject-card__code">
                <i class="bi bi-hash" aria-hidden="true"></i>{{ $subject->code }}
            </span>
        </div>
    </header>

    <div class="subject-card__body">
        <div class="subject-card__line">
            <i class="bi bi-person-circle" aria-hidden="true"></i>
            <span class="visually-hidden">Guru:</span>
            <span class="text-break">{{ $teachers->isNotEmpty() ? $teachers->implode(', ') : 'Belum ada guru' }}</span>
        </div>

        <div class="subject-card__line">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span class="visually-hidden">Jadwal:</span>
            @if ($subject->schedules->isEmpty())
                <span class="text-muted">Belum ada jadwal</span>
            @else
                <span class="subject-card__chips">
                    @foreach ($subject->schedules as $schedule)
                        <span class="subject-chip">{{ $schedule->day_label }} &middot; {{ $schedule->time_range }}</span>
                    @endforeach
                </span>
            @endif
        </div>

        @if ($subject->description)
            <p class="subject-card__description" title="{{ $subject->description }}">{{ $subject->description }}</p>
        @endif

        <div class="subject-card__counts">
            <span><i class="bi bi-folder2-open" aria-hidden="true"></i> {{ $materials }} materi</span>
            @if ($pending > 0)
                <span class="subject-card__count--attention">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i> {{ $pending }} tugas belum dikerjakan
                </span>
            @else
                <span><i class="bi bi-check2-circle" aria-hidden="true"></i> Tidak ada tugas tertunda</span>
            @endif
        </div>
    </div>

    <footer class="subject-card__actions subject-card__actions--single">
        <a href="{{ route('student.subjects.show', $subject) }}" class="subject-card__action subject-card__action--view" title="Buka {{ $subject->name }}">
            <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
            Buka Mata Pelajaran
        </a>
    </footer>
</article>
