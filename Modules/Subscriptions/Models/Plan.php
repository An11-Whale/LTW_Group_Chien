<?php

namespace Modules\\Subscriptions\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Modules\\Subscriptions\\Enums\\PlanStatus;

class Plan extends Model
{
    protected $table = 'plans';

    /**
     * Only validated business fields may be mass assigned.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
        ];
    }
}
