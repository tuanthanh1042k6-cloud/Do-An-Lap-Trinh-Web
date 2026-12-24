<?php

namespace Modules\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPrediction extends Model
{
    public const TASK_WBS = 'PRJ-AI-01';
    public const TASK_RISK = 'PRJ-AI-02';

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_PROPOSED = 'proposed';
    public const STATUS_ABSTAINED = 'abstained';
    public const STATUS_FAILED = 'failed';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';

    protected $table = 'prj_ai_predictions';
    protected $guarded = ['id'];

    protected $casts = [
        'cutoff_at' => 'datetime',
        'confidence' => 'decimal:4',
        'input_snapshot' => 'array',
        'output_payload' => 'array',
        'decided_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decision_by');
    }
}