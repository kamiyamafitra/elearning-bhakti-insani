<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSchedule extends Model
{
    /**
     * Weekday numbers follow ISO-8601: 1 = Monday ... 7 = Sunday.
     *
     * @var array<int, string>
     */
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $fillable = [
        'subject_id',
        'class_id',
        'teacher_id',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    protected function dayLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::DAYS[$this->day_of_week] ?? '-');
    }

    protected function timeRange(): Attribute
    {
        return Attribute::get(fn (): string => sprintf(
            '%s–%s',
            self::formatTime($this->start_time),
            self::formatTime($this->end_time),
        ));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('day_of_week')->orderBy('start_time');
    }

    /**
     * Limit to lessons the teacher actually teaches this year.
     *
     * A session with its own teacher belongs to that teacher alone, so co-teachers of a class
     * only see their own sessions. A session without one (saved before sessions stored their
     * teacher) belongs to the class's teacher for the subject, but only while that teacher is
     * the only one; with co-teachers it is nobody's until the admin picks a teacher.
     */
    public function scopeTaughtBy(Builder $query, int $teacherId): Builder
    {
        $activeYearIds = AcademicYear::where('is_active', true)->select('id');

        return $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('class_schedules.teacher_id', $teacherId)
                ->whereIn('class_schedules.class_id', Classes::whereIn('academic_year_id', $activeYearIds)->select('id')))
            ->orWhere(fn (Builder $query) => $query
                ->whereNull('class_schedules.teacher_id')
                ->whereExists(fn ($query) => $query
                    ->from('teaching_assignments')
                    ->whereColumn('teaching_assignments.class_id', 'class_schedules.class_id')
                    ->whereColumn('teaching_assignments.subject_id', 'class_schedules.subject_id')
                    ->where('teaching_assignments.teacher_id', $teacherId)
                    ->whereIn('teaching_assignments.academic_year_id', $activeYearIds))
                ->whereNotExists(fn ($query) => $query
                    ->from('teaching_assignments')
                    ->whereColumn('teaching_assignments.class_id', 'class_schedules.class_id')
                    ->whereColumn('teaching_assignments.subject_id', 'class_schedules.subject_id')
                    ->where('teaching_assignments.teacher_id', '!=', $teacherId))));
    }

    public static function formatTime(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '-';
    }
}
