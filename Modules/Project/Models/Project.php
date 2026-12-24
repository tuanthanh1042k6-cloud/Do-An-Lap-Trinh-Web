<?php

namespace Modules\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_TEAM = 'team';
    public const VISIBILITY_ORGANIZATION = 'organization';

    protected $table = 'prj_projects';
    protected $guarded = ['id'];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'budget_amount' => 'decimal:2',
        'progress_percent' => 'integer',
        'closed_at' => 'datetime',
        'version' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class, 'project_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'prj_project_members', 'project_id', 'user_id')
            ->withPivot(['role', 'is_external', 'can_view_all_tasks', 'joined_at'])
            ->withTimestamps();
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class, 'project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ProjectAuditLog::class, 'project_id');
    }

    public function aiPredictions(): HasMany
    {
        return $this->hasMany(AiPrediction::class, 'project_id');
    }

    public function scopeReadable(Builder $query, User $user): Builder
    {
        if ($user->is_super_admin) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('owner_id', $user->id)
            ->orWhereHas('memberships', fn (Builder $m) => $m->where('user_id', $user->id)));
    }

    public function authorizeRead(User $user): void
    {
        abort_unless(static::readable($user)->whereKey($this->id)->exists(), 403);
    }

    public function authorizeManage(User $user): void
    {
        $isManager = $user->is_super_admin
            || $this->owner_id === $user->id
            || $this->memberships()
                ->where('user_id', $user->id)
                ->where('role', ProjectMember::ROLE_MANAGER)
                ->exists();

        abort_unless($isManager, 403);
    }
}