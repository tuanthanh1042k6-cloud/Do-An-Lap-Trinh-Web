<?php

namespace Modules\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMember extends Model
{
    public const ROLE_MANAGER = 'project_manager';
    public const ROLE_MEMBER = 'member';
    public const ROLE_ACCEPTOR = 'acceptor';

    public const ROLES = [
        self::ROLE_MANAGER,
        self::ROLE_MEMBER,
        self::ROLE_ACCEPTOR,
    ];

    protected $table = 'prj_project_members';
    protected $guarded = ['id'];

    protected $casts = [
        'is_external' => 'boolean',
        'can_view_all_tasks' => 'boolean',
        'joined_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}