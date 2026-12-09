@extends('layouts.dashboard')

{{-- On phones the menu opens from "Lainnya" in the bottom bar, so it slides up from the bottom. --}}
@section('sidebar-placement', 'bottom')

@section('sidebar')
<ul class="nav flex-column">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}" @if (request()->routeIs('student.dashboard')) aria-current="page" @endif>
            <i class="bi bi-house" aria-hidden="true"></i> <span class="nav-link__label">Dashboard</span><span class="nav-link__short" aria-hidden="true">Beranda</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.subjects.*', 'student.assignments.*', 'student.materials.*', 'student.submissions.*') ? 'active' : '' }}" href="{{ route('student.subjects.index') }}" @if (request()->routeIs('student.subjects.*', 'student.assignments.*', 'student.materials.*', 'student.submissions.*')) aria-current="page" @endif>
            <i class="bi bi-journal-bookmark" aria-hidden="true"></i> <span class="nav-link__label">Mata Pelajaran Saya</span><span class="nav-link__short" aria-hidden="true">Mapel</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.quizzes.*') ? 'active' : '' }}" href="{{ route('student.quizzes.index') }}" @if (request()->routeIs('student.quizzes.*')) aria-current="page" @endif>
            <i class="bi bi-patch-question" aria-hidden="true"></i> <span class="nav-link__label">Kuis</span><span class="nav-link__short" aria-hidden="true">Kuis</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.grades.*') ? 'active' : '' }}" href="{{ route('student.grades.index') }}" @if (request()->routeIs('student.grades.*')) aria-current="page" @endif>
            <i class="bi bi-award" aria-hidden="true"></i> <span class="nav-link__label">Nilai Saya</span><span class="nav-link__short" aria-hidden="true">Nilai</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.discussions.*') ? 'active' : '' }}" href="{{ route('student.discussions.index') }}" @if (request()->routeIs('student.discussions.*')) aria-current="page" @endif>
            <i class="bi bi-chat-dots" aria-hidden="true"></i> <span class="nav-link__label">Diskusi</span><span class="nav-link__short" aria-hidden="true">Diskusi</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.announcements.*') ? 'active' : '' }}" href="{{ route('student.announcements.index') }}" @if (request()->routeIs('student.announcements.*')) aria-current="page" @endif>
            <i class="bi bi-megaphone" aria-hidden="true"></i> <span class="nav-link__label">Pengumuman</span><span class="nav-link__short" aria-hidden="true">Pengumuman</span>
            @include('layouts._new-announcement-badge')
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('student.pdf-converter.*') ? 'active' : '' }}" href="{{ route('student.pdf-converter.index') }}" @if (request()->routeIs('student.pdf-converter.*')) aria-current="page" @endif>
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> <span class="nav-link__label">Konversi PDF</span><span class="nav-link__short" aria-hidden="true">PDF</span>
        </a>
    </li>
</ul>
@endsection

{{--
    Phone-only bar with the four places students go most; "Lainnya" opens the full menu.
    Left out while a quiz is being taken so a stray tap does not pull the student off the attempt.
--}}
@section('bottom-nav')
    @unless (request()->routeIs('student.quizzes.attempt'))
        <nav class="app-bottom-nav d-lg-none" aria-label="Navigasi utama">
            @foreach ([
                ['route' => 'student.dashboard', 'match' => 'student.dashboard', 'icon' => 'bi-house', 'label' => 'Beranda'],
                ['route' => 'student.subjects.index', 'match' => ['student.subjects.*', 'student.assignments.*', 'student.materials.*', 'student.submissions.*'], 'icon' => 'bi-journal-bookmark', 'label' => 'Mapel'],
                ['route' => 'student.quizzes.index', 'match' => 'student.quizzes.*', 'icon' => 'bi-patch-question', 'label' => 'Kuis'],
                ['route' => 'student.grades.index', 'match' => 'student.grades.*', 'icon' => 'bi-award', 'label' => 'Nilai'],
            ] as $item)
                @php($isActive = request()->routeIs($item['match']))
                <a href="{{ route($item['route']) }}" @class(['app-bottom-nav__item', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>
                    <i class="bi {{ $item['icon'] }}{{ $isActive ? '-fill' : '' }}" aria-hidden="true"></i>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
            <button type="button" class="app-bottom-nav__item" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                <span class="app-bottom-nav__icon">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    @if (($newAnnouncementCount ?? 0) > 0)
                        <span class="app-bottom-nav__dot" aria-hidden="true"></span>
                    @endif
                </span>
                <span>Lainnya</span>
                @if (($newAnnouncementCount ?? 0) > 0)
                    <span class="visually-hidden">({{ $newAnnouncementCount }} pengumuman baru)</span>
                @endif
            </button>
        </nav>
    @endunless
@endsection
