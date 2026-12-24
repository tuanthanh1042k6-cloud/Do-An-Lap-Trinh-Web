<?php

namespace Modules\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Milestone extends Model
{
    public const STATUS_PLANNED = 'planned';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_RETURNED = 'returned';

    public const STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_SUBMITTED,
        self::STATUS_ACCEPTED,
        self::STATUS_RETURNED,
    ];

    protected $table = 'prj_milestones';
    protected $guarded = ['id'];

    protected $casts = [
        'due_at' => 'datetime',
        'submitted_at' => 'datetime',
        'decided_at' => 'datetime',
        'is_billable' => 'boolean',
        'version' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function acceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acceptor_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'milestone_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(MilestoneEvidence::class, 'milestone_id');
    }
}