<?php

namespace Modules\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const STATUS_TODO = 'todo';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_DONE = 'done';
    public const STATUS_BLOCKED = 'blocked';

    public const STATUSES = [
        self::STATUS_TODO,
        self::STATUS_IN_PROGRESS,
        self::STATUS_IN_REVIEW,
        self::STATUS_DONE,
        self::STATUS_BLOCKED,
    ];

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    protected $table = 'prj_tasks';
    protected $guarded = ['id'];

    protected $casts = [
        'estimated_hours' => 'integer',
        'actual_hours' => 'decimal:2',
        'progress_percent' => 'integer',
        'due_at' => 'datetime',
        'is_required_for_milestone' => 'boolean',
        'version' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class, 'milestone_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function blockerOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_owner_id');
    }

    /** Cac cong viec ma task hien tai phu thuoc vao (depends_on) */
    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'prj_task_dependencies', 'task_id', 'depends_on_task_id')
            ->withPivot('project_id')
            ->withTimestamps();
    }

    /** Cac cong viec dang cho task hien tai hoan thanh */
    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'prj_task_dependencies', 'depends_on_task_id', 'task_id')
            ->withPivot('project_id')
            ->withTimestamps();
    }

    public function isCountedAsCompleted(): bool
    {
        return $this->status === self::STATUS_DONE;
    }
}