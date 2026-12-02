# Multiple Teachers per Subject per Class — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let one subject in one class have several teachers, each owning specific schedule sessions, working separately.

**Architecture:** Add a nullable `teacher_id` to `class_schedules`. Teaching assignments become the distinct (class, teacher) pairs among a subject's sessions, so all existing readers of `teaching_assignments` (policies, menus, grades, discussions, student pages) keep working. When a teacher drops out of a class, their coursework moves to the teacher who took over their sessions.

**Tech Stack:** Laravel (PHP), Blade, PHPUnit 12 feature tests with `RefreshDatabase`.

**Spec:** `docs/superpowers/specs/2026-12-02-multi-teacher-subjects-design.md`

## Global Constraints

- One teacher per session; several sessions of the same subject + class may have different teachers.
- Co-teachers work separately: policies stay owner-based; do not touch `app/Policies/*`.
- Existing single-teacher behaviour must not change (all current tests in `tests/Feature/Admin/SubjectControllerTest.php`, `tests/Feature/Teacher/TeacherAreaTest.php`, `tests/Feature/Admin/PromotionTest.php` keep passing, except `test_store_rejects_different_teachers_for_the_same_class`, which is replaced in Task 2).
- Tie-break wherever two teachers have equal session counts: lowest teacher id.
- User-facing text stays Indonesian; empty teacher label stays `Belum ada guru`.
- Run tests with: `php artisan test --filter <name>`; full suite: `php artisan test`.
- Work on a new branch `feature/multi-teacher-subjects` (not `main`). Commit the spec and this plan in Task 1's commit.

## Review Focus

1. **Legacy sessions with `teacher_id = null`** (created before this change, or by existing tests/helpers that only create a `TeachingAssignment`): teachers must still see them on dashboard/subject pages via their assignment; the edit form must still pre-fill the teacher. → Task 1 backfill test + Task 4 fallback test.
2. **Same teacher teaching two classes of one subject, and two subjects in one class**: must produce one assignment per (class, teacher) pair, not merged or duplicated. → Task 2 test.
3. **Removing the last teacher of a class** (all rows' teacher cleared): coursework stays with the old teacher, assignment removed — today's behaviour. → Task 3 test.
4. **Validation error round-trip** with mixed teachers: the edit form re-renders each row with its own submitted teacher (from `old()`), not one per class. → Task 2 test.
5. **Promotion of a class whose sessions have different teachers**: copied sessions keep their teacher, assignments copied once per pair. → Task 5 test.

---

### Task 1: `teacher_id` on schedules + backfill

**Files:**
- Create: `database/migrations/2026_12_02_100000_add_teacher_id_to_class_schedules_table.php`
- Create: `app/Support/BackfillScheduleTeachers.php`
- Modify: `app/Models/ClassSchedule.php` (fillable, relation)
- Test: `tests/Feature/Admin/ScheduleTeacherBackfillTest.php`

**Interfaces:**
- Produces: column `class_schedules.teacher_id` (nullable FK → `users.id`, `nullOnDelete`, index `['teacher_id', 'day_of_week']`); `ClassSchedule::teacher(): BelongsTo` (to `User`, key `teacher_id`); `'teacher_id'` in `ClassSchedule::$fillable`; `App\Support\BackfillScheduleTeachers::run(): int` (returns number of rows updated).

- [ ] **Step 1: Create branch** `git checkout -b feature/multi-teacher-subjects`

- [ ] **Step 2: Write the failing tests** in `ScheduleTeacherBackfillTest`:
  - `test_backfill_sets_teacher_from_matching_assignment`: subject S, class C, teacher T, `TeachingAssignment(T,C,S)`, a schedule for (S,C) with `teacher_id` null → `BackfillScheduleTeachers::run()` returns `1`; schedule's `teacher_id === T->id`.
  - `test_backfill_leaves_sessions_without_assignment_null`: schedule for (S,C) with no assignment → `run()` returns `0`; `teacher_id` stays null.
  - `test_backfill_does_not_overwrite_existing_teacher`: schedule already has `teacher_id = T2`, assignment says T → after `run()`, still `T2`.
  - `test_schedule_teacher_relation`: schedule with `teacher_id = T` → `$schedule->teacher->is(T)`.

- [ ] **Step 3: Run** `php artisan test --filter ScheduleTeacherBackfillTest` → FAIL (column/class missing).

- [ ] **Step 4: Implement** the migration (`up`: add column after `class_id`, then call `(new BackfillScheduleTeachers)->run()`; `down`: drop FK, index, column — follow `2026_11_03_090000_add_expires_at_to_announcements_table.php` style), `BackfillScheduleTeachers::run()` (one `UPDATE … WHERE teacher_id IS NULL` joined to `teaching_assignments` on `class_id` + `subject_id`; must work on SQLite (tests) and MySQL (production) — use a correlated subquery, not `UPDATE … JOIN`), and the model changes.

- [ ] **Step 5: Run** the filter again → PASS. Then `php artisan test` → all pass.

- [ ] **Step 6: Commit** spec, plan, migration, support class, model, test: `feat: store teacher on each class schedule session`

---

### Task 2: Admin subject form saves a teacher per session

**Files:**
- Modify: `app/Http/Controllers/Admin/SubjectController.php` (`validateSubject` lines 233–257, `syncSchedules` 298–320, `syncTeachingAssignments` 333–393)
- Modify: `resources/views/admin/subjects/partials/schedule-editor.blade.php` (lines 1–19)
- Test: `tests/Feature/Admin/SubjectControllerTest.php`

**Interfaces:**
- Consumes: Task 1 column + fillable.
- Produces: `syncTeachingAssignments(Subject $subject, array $schedules, array $previousClassIds): array` now returns the removed pairs as `list<array{class_id:int, teacher_id:int}>` (Task 3 consumes it). Wanted pairs = distinct `(class_id, teacher_id)` among rows with a teacher; create missing ones (with the class's `academic_year_id`); delete pairs for managed classes that are not wanted; never update `teacher_id` in place. Remove the `handOverCoursework` call here (Task 3 re-adds hand-over).

- [ ] **Step 1: Replace** `test_store_rejects_different_teachers_for_the_same_class` with `test_store_accepts_different_teachers_for_the_same_class`: same payload → `assertSessionHasNoErrors()`; 2 `teaching_assignments` rows (same class, both teachers); `class_schedules` has `day_of_week 1 → teacher_id first`, `day_of_week 3 → teacher_id second`.

- [ ] **Step 2: Add tests:**
  - `test_three_teachers_in_one_class_each_keep_their_sessions`: 3 rows, 3 teachers, one class → 3 assignments; each schedule row's `teacher_id` as submitted.
  - `test_same_teacher_in_two_classes_and_two_teachers_in_one_class`: rows (C1,T1), (C1,T1), (C1,T2), (C2,T1) → exactly 3 assignments: (C1,T1), (C1,T2), (C2,T1).
  - `test_edit_page_prefills_each_rows_own_teacher`: two schedules in one class with `teacher_id` T1 and T2 → edit page HTML has `T1` selected in `schedules[0][teacher_id]` and `T2` in `schedules[1][teacher_id]` (assert on the `<option value="{id}" selected` within each row, matching how `test_edit_page_displays_the_currently_assigned_teacher` asserts).
  - `test_edit_page_prefills_legacy_session_from_assignment`: schedule with `teacher_id` null + `TeachingAssignment(T)` → row pre-filled with T.
  - `test_edit_form_preserves_mixed_teachers_after_validation_error`: update with rows (C,T1 valid), (C,T2, end before start) → errors on `schedules.1.end_time`; following the redirect, row 0 shows T1 selected, row 1 shows T2 selected.

- [ ] **Step 3: Run** `php artisan test --filter SubjectControllerTest` → new tests FAIL.

- [ ] **Step 4: Implement:** delete the `$teachersByClass` check in `validateSubject`; add `'teacher_id' => $schedule['teacher_id']` to `syncSchedules` attributes; rewrite `syncTeachingAssignments` per Interfaces; in the editor `@php` block, pre-fill `'teacher_id' => $schedule->teacher_id ?? ($assignmentTeachers[$schedule->class_id] ?? null)`.

- [ ] **Step 5: Run** `php artisan test --filter SubjectControllerTest` → all PASS (including `test_teacher_assignment_can_be_changed_without_losing_the_schedule`, which still expects 1 assignment after a swap).

- [ ] **Step 6: Commit** `feat: allow several teachers per subject in one class`

---

### Task 3: Hand coursework to the successor

**Files:**
- Modify: `app/Http/Controllers/Admin/SubjectController.php` (`update` 130–147; replace `handOverCoursework` 401–410)
- Test: `tests/Feature/Admin/SubjectHandOverTest.php`

**Interfaces:**
- Consumes: Task 2's removed-pairs return value.
- Produces: `private function successorFor(int $classId, int $removedTeacherId, array $schedules, array $previousTeacherBySession): ?int` and `private function handOverCoursework(Subject $subject, int $classId, int $fromTeacherId, int $toTeacherId): void` (moves `LearningMaterial`, `Assignment`, `Quiz` where subject + class + `teacher_id = from`). In `update`, capture `$previousTeacherBySession = $subject->schedules()->pluck('teacher_id', 'id')->all()` before the transaction, and for legacy null values fall back to that class's current assignment teacher.

Successor rule (spec "Hand-over to successor"):
1. Among submitted rows whose `id` was one of the removed teacher's previous sessions in that class and now have a teacher: the teacher with the most such rows.
2. Else, among submitted rows in that class with a teacher: the teacher with the most rows.
3. Else `null` → coursework stays where it is.
Ties → lowest teacher id.

- [ ] **Step 1: Write the failing tests** (each creates a `LearningMaterial`, `Assignment` and `Quiz` owned by the leaving teacher for subject + class, via `Quiz::factory()` and `LearningMaterial::create` / `Assignment::create` with the required columns from `2026_10_29_100000_create_learning_materials_table.php` and `2026_10_29_100001_create_assignments_table.php`; put these in a private `makeCoursework(Subject, Classes, User): void` helper in the test):
  - `test_coursework_moves_to_teacher_who_took_over_the_sessions`: class has A (Mon, Tue) and B (Fri); update sets Mon+Tue to C, Fri stays B → A's three items now owned by C; B's own item untouched.
  - `test_coursework_moves_to_teacher_with_most_sessions_when_sessions_deleted`: A (Mon), B (Tue, Wed), D (Thu); update deletes Mon → A's items go to B.
  - `test_tie_goes_to_lowest_teacher_id`: A (Mon) deleted, B and D one session each → items go to `min(B->id, D->id)`.
  - `test_coursework_stays_when_class_has_no_teacher_left`: only A; update clears teacher on all rows → items still owned by A; assignment removed.
  - `test_single_teacher_swap_still_hands_over`: A (Mon) changed to B → items owned by B (today's behaviour).
  - `test_other_classes_and_subjects_are_untouched`: A also owns items in another class and another subject → those keep `teacher_id = A`.

- [ ] **Step 2: Run** `php artisan test --filter SubjectHandOverTest` → FAIL.

- [ ] **Step 3: Implement** per Interfaces; call hand-over for each removed pair inside the existing transaction, after `syncTeachingAssignments`. `store` needs no hand-over.

- [ ] **Step 4: Run** `php artisan test --filter "SubjectHandOverTest|SubjectControllerTest"` → PASS.

- [ ] **Step 5: Commit** `feat: hand a removed teacher's coursework to their successor`

---

### Task 4: Teachers see only their own sessions

**Files:**
- Modify: `app/Models/ClassSchedule.php` (`scopeTaughtBy`)
- Modify: `app/Http/Controllers/Teacher/SubjectController.php` (schedule query ~lines 116–122)
- Test: `tests/Feature/Teacher/TeacherAreaTest.php`

**Interfaces:**
- Produces: `scopeTaughtBy(Builder $query, int $teacherId)` = sessions where `class_schedules.teacher_id = $teacherId` **or** (`teacher_id IS NULL` and the existing active-year `teaching_assignments` match). For the `teacher_id = $teacherId` branch, also require the class to be in an active academic year (`class_id` in classes whose `academic_year_id` is active).

- [ ] **Step 1: Write the failing tests:**
  - `test_co_teacher_sees_only_own_sessions_of_a_shared_subject`: subject S, class C, teachers A and B both assigned; Mon session `teacher_id = A`, Fri `teacher_id = B` → A's dashboard `schedules` has only Mon; `teacher.subjects.index` and `teacher.subjects.show` for S show only Mon.
  - `test_legacy_session_without_teacher_still_shows_for_assigned_teacher`: session with `teacher_id` null + assignment for A → shows on A's dashboard.
  - Existing `test_schedules_only_show_lessons_the_teacher_teaches` must keep passing unchanged.

- [ ] **Step 2: Run** `php artisan test --filter TeacherAreaTest` → new tests FAIL.

- [ ] **Step 3: Implement** the scope; in `Teacher\SubjectController@show` add `->taughtBy($teacherId)` to the `$schedules` query.

- [ ] **Step 4: Run** `php artisan test --filter TeacherAreaTest` → PASS.

- [ ] **Step 5: Commit** `feat: teachers see only their own schedule sessions`

---

### Task 5: Admin subject page and class promotion

**Files:**
- Modify: `resources/views/admin/subjects/show.blade.php` (line 15 and line 86)
- Modify: `app/Http/Controllers/Admin/SubjectController.php` (`show`: eager-load `schedules.teacher`)
- Modify: `app/Http/Controllers/Admin/PromotionController.php` (`copySetup`, line 225)
- Test: `tests/Feature/Admin/SubjectControllerTest.php`, `tests/Feature/Admin/PromotionTest.php`

**Interfaces:**
- Consumes: `ClassSchedule::teacher()` (Task 1).

- [ ] **Step 1: Write the failing tests:**
  - `SubjectControllerTest::test_show_page_lists_each_sessions_own_teacher`: two sessions in one class with teachers "Suseno Khaidir" and "Murfid Isra" → show page `assertSeeInOrder` the Mon row with Suseno and the Fri row with Murfid.
  - `SubjectControllerTest::test_show_page_falls_back_to_assignment_for_legacy_sessions`: session `teacher_id` null + assignment for T → row shows T's name; no assignment → `Belum ada guru`.
  - `PromotionTest::test_promotion_keeps_each_sessions_teacher`: class with sessions for A (Mon) and B (Fri), both assigned → copy has 2 sessions with the same `teacher_id`s and 2 assignments.

- [ ] **Step 2: Run** `php artisan test --filter "test_show_page_lists_each_sessions_own_teacher|test_show_page_falls_back|test_promotion_keeps_each_sessions_teacher"` → FAIL.

- [ ] **Step 3: Implement:** view cell becomes `$schedule->teacher?->name ?? $assignmentsByClass->get($schedule->class_id)?->teacher?->name ?? 'Belum ada guru'`; `copySetup` adds `'teacher_id'` to the `only([...])` list.

- [ ] **Step 4: Run** `php artisan test` → full suite PASS.

- [ ] **Step 5: Commit** `feat: show and promote per-session teachers`

---

## After implementation (not code)

- Deploy via the existing Coolify Dockerfile; run `php artisan migrate` (backfills existing sessions).
- Admin adds Murni Hariyani and Nur Hidayah under Data Guru.
- Enter the 32 Produktif sessions and Matematika (PM, MPLB) from the Kelas X PDF (parsed data in the session scratchpad).
