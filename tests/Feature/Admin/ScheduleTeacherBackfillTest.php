<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\BackfillScheduleTeachers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTeacherBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_sets_teacher_from_matching_assignment(): void
    {
        [$subject, $class] = $this->subjectAndClass();
        $teacher = $this->makeTeacher();
        $this->assign($teacher, $class, $subject);
        $schedule = $this->makeSchedule($subject, $class);

        $this->assertSame(1, (new BackfillScheduleTeachers)->run());
        $this->assertSame($teacher->id, $schedule->fresh()->teacher_id);
    }

    public function test_backfill_leaves_sessions_without_assignment_null(): void
    {
        [$subject, $class] = $this->subjectAndClass();
        $schedule = $this->makeSchedule($subject, $class);

        $this->assertSame(0, (new BackfillScheduleTeachers)->run());
        $this->assertNull($schedule->fresh()->teacher_id);
    }

    public function test_backfill_does_not_overwrite_existing_teacher(): void
    {
        [$subject, $class] = $this->subjectAndClass();
        $assigned = $this->makeTeacher('Assigned');
        $stored = $this->makeTeacher('Stored');
        $this->assign($assigned, $class, $subject);
        $schedule = $this->makeSchedule($subject, $class, $stored->id);

        (new BackfillScheduleTeachers)->run();

        $this->assertSame($stored->id, $schedule->fresh()->teacher_id);
    }

    public function test_schedule_teacher_relation(): void
    {
        [$subject, $class] = $this->subjectAndClass();
        $teacher = $this->makeTeacher();
        $schedule = $this->makeSchedule($subject, $class, $teacher->id);

        $this->assertTrue($schedule->fresh()->teacher->is($teacher));
    }

    /**
     * @return array{0: Subject, 1: Classes}
     */
    private function subjectAndClass(): array
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2027-06-30', 'is_active' => true]);
        $class = Classes::create(['name' => 'X PPLG 1', 'code' => 'XPPLG1', 'level' => 'X', 'academic_year_id' => $year->id]);
        $subject = Subject::create(['code' => 'PPLG', 'name' => 'Produktif PPLG', 'description' => null]);

        return [$subject, $class];
    }

    private function makeSchedule(Subject $subject, Classes $class, ?int $teacherId = null): ClassSchedule
    {
        return $subject->schedules()->create([
            'class_id' => $class->id,
            'teacher_id' => $teacherId,
            'day_of_week' => 1,
            'start_time' => '07:30',
            'end_time' => '09:00',
        ]);
    }

    private function assign(User $teacher, Classes $class, Subject $subject): void
    {
        TeachingAssignment::create([
            'academic_year_id' => $class->academic_year_id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);
    }

    private function makeTeacher(string $name = 'Suseno'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'teacher', 'is_active' => true]);
    }
}
