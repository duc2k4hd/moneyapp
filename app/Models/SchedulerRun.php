<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchedulerRun extends Model
{
    protected $fillable = [
        'command_name',
        'run_date',
        'status',
        'summary',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'run_date' => 'immutable_date:Y-m-d',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
