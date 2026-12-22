<?php

namespace App\Models;

use Database\Factories\SchoolHolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable([
    'year',
    'name',
    'type',
    'school_group',
    'start_date',
    'end_date',
    'state_codes',
    'status',
    'source_url',
    'source_note',
])]
class SchoolHoliday extends Model
{
    /** @use HasFactory<SchoolHolidayFactory> */
    use HasFactory;

    public const TYPES = ['term_break', 'festival'];

    public const STATUSES = ['draft', 'published'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'state_codes' => 'array',
        ];
    }

    /**
     * Limit to school holidays that apply to a state.
     *
     * @param  Builder<SchoolHoliday>  $query
     */
    public function scopeForState(Builder $query, string $stateCode): void
    {
        $query->whereJsonContains('state_codes', $stateCode);
    }

    /**
     * Limit to school holidays with at least one day inside the given range.
     *
     * @param  Builder<SchoolHoliday>  $query
     */
    public function scopeOverlapping(Builder $query, string $startDate, string $endDate): void
    {
        $query->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate);
    }

    public function includesDate(Carbon $date): bool
    {
        return $date->betweenIncluded($this->start_date, $this->end_date);
    }

    public function durationDays(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }
}
