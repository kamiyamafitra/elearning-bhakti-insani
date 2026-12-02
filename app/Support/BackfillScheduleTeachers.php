<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Give every schedule session without a teacher the teacher assigned to its class for that subject.
 *
 * Before sessions stored their own teacher, a class had at most one teacher per subject, so the
 * matching teaching assignment identifies the session's teacher without ambiguity.
 */
class BackfillScheduleTeachers
{
    public function run(): int
    {
        $teacherForSession = DB::table('teaching_assignments')
            ->select('teaching_assignments.teacher_id')
            ->whereColumn('teaching_assignments.class_id', 'class_schedules.class_id')
            ->whereColumn('teaching_assignments.subject_id', 'class_schedules.subject_id')
            ->orderBy('teaching_assignments.id')
            ->limit(1);

        return DB::table('class_schedules')
            ->whereNull('teacher_id')
            ->whereExists(fn ($query) => $query
                ->from('teaching_assignments')
                ->whereColumn('teaching_assignments.class_id', 'class_schedules.class_id')
                ->whereColumn('teaching_assignments.subject_id', 'class_schedules.subject_id'))
            ->update(['teacher_id' => DB::raw('('.$teacherForSession->toSql().')')]);
    }
}
