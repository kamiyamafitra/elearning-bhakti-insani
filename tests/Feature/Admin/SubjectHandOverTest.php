<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectHandOverTest extends TestCase
{
    use RefreshDatabase;

    private Subject $subject;

    private Classes $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create(['code' => 'PPLG', 'name' => 'Produktif PPLG', 'description' => null]);
        $this->class = $this->makeClass('X PPLG 1');
    }

    public function test_coursework_moves_to_teacher_who_took_over_the_sessions(): void
    {
        [$a, $b, $c] = [$this->makeTeacher('A'), $this->makeTeacher('B'), $this->makeTeacher('C')];
        $mon = $this->seedSession($this->subject, $this->class, 1, $a);
        $tue = $this->seedSession($this->subject, $this->class, 2, $a);
        $fri = $this->seedSession($this->subject, $this->class, 5, $b);
        $aWork = $this->makeCoursework($this->subject, $this->class, $a);
        $bWork = $this->makeCoursework($this->subject, $this->class, $b);

        $this->update([[$mon, 1, $c], [$tue, 2, $c], [$fri, 5, $b]]);

        $this->assertOwnedBy($c, $aWork);
        $this->assertOwnedBy($b, $bWork);
    }

    public function test_coursework_moves_to_teacher_with_most_sessions_when_sessions_deleted(): void
    {
        [$a, $b, $d] = [$this->makeTeacher('A'), $this->makeTeacher('B'), $this->makeTeacher('D')];
        $this->seedSession($this->subject, $this->class, 1, $a);
        $tue = $this->seedSession($this->subject, $this->class, 2, $b);
        $wed = $this->seedSession($this->subject, $this->class, 3, $b);
        $thu = $this->seedSession($this->subject, $this->class, 4, $d);
        $aWork = $this->makeCoursework($this->subject, $this->class, $a);

        $this->update([[$tue, 2, $b], [$wed, 3, $b], [$thu, 4, $d]]);

        $this->assertOwnedBy($b, $aWork);
    }

    public function test_tie_goes_to_lowest_teacher_id(): void
    {
        [$a, $b, $d] = [$this->makeTeacher('A'), $this->makeTeacher('B'), $this->makeTeacher('D')];
        $this->seedSession($this->subject, $this->class, 1, $a);
        $tue = $this->seedSession($this->subject, $this->class, 2, $d);
        $wed = $this->seedSession($this->subject, $this->class, 3, $b);
        $aWork = $this->makeCoursework($this->subject, $this->class, $a);

        $this->update([[$tue, 2, $d], [$wed, 3, $b]]);

        $this->assertOwnedBy($b->id < $d->id ? $b : $d, $aWork);
    }

    public function test_coursework_stays_when_class_has_no_teacher_left(): void
    {
        $a = $this->makeTeacher('A');
        $mon = $this->seedSession($this->subject, $this->class, 1, $a);
        $aWork = $this->makeCoursework($this->subject, $this->class, $a);

        $this->update([[$mon, 1, null]]);

        $this->assertOwnedBy($a, $aWork);
        $this->assertDatabaseMissing('teaching_assignments', ['subject_id' => $this->subject->id, 'teacher_id' => $a->id]);
    }

    public function test_single_teacher_swap_still_hands_over(): void
    {
        [$a, $b] = [$this->makeTeacher('A'), $this->makeTeacher('B')];
        $mon = $this->seedSession($this->subject, $this->class, 1, $a);
        $aWork = $this->makeCoursework($this->subject, $this->class, $a);

        $this->update([[$mon, 1, $b]]);

        $this->assertOwnedBy($b, $aWork);
    }

    public function test_other_classes_and_subjects_are_untouched(): void
    {
        [$a, $b] = [$this->makeTeacher('A'), $this->makeTeacher('B')];
        $otherClass = $this->makeClass('X TJKT 1');
        $otherSubject = Subject::create(['code' => 'TJKT', 'name' => 'Produktif TJKT', 'description' => null]);
        $mon = $this->seedSession($this->subject, $this->class, 1, $a);
        $otherClassSession = $this->seedSession($this->subject, $otherClass, 1, $a);
        $this->seedSession($otherSubject, $this->class, 3, $a);
        $otherClassWork = $this->makeCoursework($this->subject, $otherClass, $a);
        $otherSubjectWork = $this->makeCoursework($otherSubject, $this->class, $a);
        $movedWork = $this->makeCoursework($this->subject, $this->class, $a);

        $this->update([[$mon, 1, $b], [$otherClassSession, 1, $a, $otherClass]]);

        $this->assertOwnedBy($b, $movedWork);
        $this->assertOwnedBy($a, $otherClassWork);
        $this->assertOwnedBy($a, $otherSubjectWork);
    }

    /**
     * @param  list<array{0: ClassSchedule, 1: int, 2: ?User, 3?: Classes}>  $rows
     */
    private function update(array $rows): void
    {
        $this->actingAs($this->admin())->put(route('admin.subjects.update', $this->subject), [
            'code' => $this->subject->code,
            'name' => $this->subject->name,
            'description' => null,
            'schedules' => array_map(fn (array $row): array => [
                'id' => $row[0]->id,
                'class_id' => ($row[3] ?? $this->class)->id,
                'day_of_week' => $row[1],
                'start_time' => '07:30',
                'end_time' => '09:00',
                'teacher_id' => $row[2]?->id,
            ], $rows),
        ])->assertSessionHasNoErrors();
    }

    private function seedSession(Subject $subject, Classes $class, int $day, User $teacher): ClassSchedule
    {
        TeachingAssignment::firstOrCreate([
            'academic_year_id' => $class->academic_year_id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
        ]);

        return $subject->schedules()->create([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => $day,
            'start_time' => '07:30',
            'end_time' => '09:00',
        ]);
    }

    /**
     * @return list<Model>
     */
    private function makeCoursework(Subject $subject, Classes $class, User $teacher): array
    {
        $keys = ['subject_id' => $subject->id, 'class_id' => $class->id, 'teacher_id' => $teacher->id];

        return [
            LearningMaterial::create($keys + ['title' => 'Materi', 'description' => 'Isi materi']),
            Assignment::create($keys + ['title' => 'Tugas', 'instructions' => 'Kerjakan', 'due_at' => now()->addWeek()]),
            Quiz::factory()->create($keys),
        ];
    }

    /**
     * @param  list<Model>  $work
     */
    private function assertOwnedBy(User $teacher, array $work): void
    {
        foreach ($work as $item) {
            $this->assertSame($teacher->id, (int) $item->fresh()->teacher_id, class_basename($item).' has the wrong owner.');
        }
    }

    private function makeClass(string $name): Classes
    {
        $year = AcademicYear::firstOrCreate(
            ['name' => '2026/2027'],
            ['start_date' => '2026-07-13', 'end_date' => '2027-06-30', 'is_active' => true],
        );

        return Classes::create(['academic_year_id' => $year->id, 'name' => $name, 'code' => 'CLS-'.substr(md5($name), 0, 6)]);
    }

    private function makeTeacher(string $name): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'teacher', 'is_active' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }
}
