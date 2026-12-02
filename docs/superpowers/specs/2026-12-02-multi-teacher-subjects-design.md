# Multiple teachers per subject per class — design

Date: 2026-12-02
Status: draft, awaiting approval

## Why

The Kelas X timetable (TP 2026/2027) splits each Produktif subject between 2–3 teachers in the same class, e.g. Produktif PPLG in X PPLG: Suseno (Mon morning), Murfid (Mon late morning/afternoon), Imam Anshori (Fri). The app only allows one teacher per subject per class (`SubjectController::validateSubject`, "Guru pengajar untuk kelas yang sama harus sama pada setiap sesi"), so 32 Produktif sessions can't be entered. This will recur every year, so the app should support it rather than working around it with one subject per teacher.

## Goals

- A subject in one class can have several teachers; each schedule session belongs to one teacher.
- Each co-teacher works **separately**: manages and grades only their own materials, assignments and quizzes. Students see all of them under the one subject.
- A teacher's schedule (dashboard, subject page) shows only their own sessions.
- Existing single-teacher setups keep working with no visible change.

## Non-goals

- More than one teacher in the same session.
- Shared editing/grading between co-teachers (all policies stay owner-based).
- An admin screen for reassigning coursework by hand.

## Anti-goals (would count as failure even if it "works")

- Coursework left with nobody who can edit or grade it.
- Existing schedules losing their teacher during the migration.
- A teacher seeing a co-teacher's sessions as their own.

## Approaches

1. **`teacher_id` on each `class_schedules` row (chosen).** Teaching assignments are derived from the sessions (one per distinct class + teacher). Everything that reads `teaching_assignments` (policies, menus, grades, discussions, announcements, student pages) keeps working unchanged.
2. Several teachers per session (pivot table). Rejected: more complex, and the timetable never has two teachers in one session.
3. Only drop the validation rule. Rejected: sessions still wouldn't know their teacher, so the teacher schedule and the successor hand-over can't work.

## Design

### Data
- Migration: add nullable `teacher_id` to `class_schedules` (FK `users`, `nullOnDelete`; index `teacher_id, day_of_week`).
- Backfill in the same migration: for each session, set `teacher_id` from the `teaching_assignments` row with the same `class_id` + `subject_id`. Today there is at most one such row, so this is lossless. Sessions with no assignment stay `null`.
- `ClassSchedule`: add `teacher_id` to fillable, add a `teacher()` relation.

### Admin subject form (`SubjectController`, `schedule-editor.blade.php`)
- Remove the "harus sama pada setiap sesi" rule. Other validation (time order, overlap within a class) is unchanged.
- `syncSchedules` saves `teacher_id` per row.
- Each row's teacher dropdown is pre-filled from the session's own `teacher_id` (no longer from one assignment per class). The form looks the same.
- `syncTeachingAssignments`: the wanted set is the distinct (class, teacher) pairs among sessions that have a teacher. Create missing pairs; delete pairs no longer present (only for classes this subject manages, as now). Never update a pair's teacher in place.

### Hand-over to successor (replaces `handOverCoursework`)
When a (class, teacher) pair is removed, that teacher's materials, assignments and quizzes for this subject + class move to:
1. the teacher who now holds the most of that removed teacher's former sessions (matched by session id); or, if none of those sessions survived,
2. the remaining teacher with the most sessions in that class for this subject.
If the class has no teacher left, the coursework stays with the old teacher (same as removing the last teacher today).

For a one-teacher class whose teacher is swapped, rule 1 gives the new teacher, which is today's behaviour.

### Teacher views
- `ClassSchedule::scopeTaughtBy($teacherId)` becomes: sessions with `class_schedules.teacher_id = $teacherId` in an active-year class, **or** sessions with `teacher_id` null that match the teacher's active-year assignment (today's rule, kept for sessions that have no teacher stored). Used by the teacher dashboard and teacher subject list.
- `Teacher\SubjectController@show` (schedule list, lines ~116–119): filter to the teacher's own sessions.

### Admin subject detail (`admin/subjects/show.blade.php:86`)
- Show each session's own teacher (`$schedule->teacher`) instead of one teacher per class.

### Class promotion (`PromotionController::copySetup`)
- Copy `teacher_id` along with each schedule. Teaching assignments are copied as today (all rows).

### Tests
- Update `SubjectControllerTest` cases that expect the "harus sama" error.
- New: save one subject with 3 teachers in one class → 3 assignments, each session keeps its teacher.
- New: swap one session's teacher → hand-over goes to the successor; other teachers' work untouched.
- New: delete all of a teacher's sessions → work goes to the remaining teacher with most sessions.
- New: teacher dashboard/subject page shows only own sessions.
- New: migration backfill sets `teacher_id` from existing assignments.
- New: promotion copies session teachers.

## Left to the builder
- Exact index name and migration filename.
- Tie-break when two candidates have the same session count (proposed: lowest teacher id, for determinism).
- Whether `taughtBy` keeps the active-year condition via `classes.academic_year_id` or via the matching assignment row.

## After deployment
Enter the 32 Produktif sessions from the Kelas X PDF, and add Murni Hariyani and Nur Hidayah as teachers so Matematika (PM, MPLB) and Produktif PM can be completed.
