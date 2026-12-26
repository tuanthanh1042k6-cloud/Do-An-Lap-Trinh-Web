<?php

namespace Modules\Project\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectAuditLog;
use Modules\Project\Models\ProjectMember;
use Modules\Project\Models\Task;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Khung nghiep vu task: PRJ-MF-02 (phan cong, han) va PRJ-MF-03 (trang thai, vuong mac).
 * Controller phai boc auth + can:access Project truoc khi goi service.
 *
 * CAN CHOT G0 (dang la gia dinh tam):
 *  - Chi quan ly duoc chuyen in_review -> done.
 *  - Khong giao viec cho vai tro acceptor.
 *  - Han task phai nam trong khoang ngay cua du an.
 *  - Task phu thuoc chua done thi khong duoc bat dau / gui kiem tra / hoan tat.
 *  - Chua cho mo lai task da done.
 */
class TaskService
{
    public const TRANSITIONS = [
        Task::STATUS_TODO => [Task::STATUS_IN_PROGRESS, Task::STATUS_BLOCKED],
        Task::STATUS_IN_PROGRESS => [Task::STATUS_IN_REVIEW, Task::STATUS_BLOCKED],
        Task::STATUS_IN_REVIEW => [Task::STATUS_DONE, Task::STATUS_IN_PROGRESS, Task::STATUS_BLOCKED],
        Task::STATUS_BLOCKED => [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS],
        Task::STATUS_DONE => [],
    ];

    public function assign(Task $task, User $actor, ?int $assigneeId, int $version, string $key): Task
    {
        return $this->mutate($task, $actor, 'task.assign', ['assignee_id' => $assigneeId], $version, $key,
            function (Project $project, Task $task) use ($actor, $assigneeId): array {
                $this->ensureManager($project, $actor);
                $this->ensurePlannable($project, $task);

                if ($assigneeId === null) {
                    if ($task->status !== Task::STATUS_TODO) {
                        $this->fail('assignee_id', 'Chỉ bỏ người nhận khi công việc còn chờ làm.');
                    }
                } elseif (! $this->canReceive($project, $assigneeId)) {
                    $this->fail('assignee_id', 'Người nhận không có quyền tham gia thực hiện dự án.');
                }

                return ['assignee_id' => $assigneeId];
            });
    }

    public function setDeadline(Task $task, User $actor, ?string $dueAt, int $version, string $key): Task
    {
        return $this->mutate($task, $actor, 'task.deadline', ['due_at' => $dueAt], $version, $key,
            function (Project $project, Task $task) use ($actor, $dueAt): array {
                $this->ensureManager($project, $actor);
                $this->ensurePlannable($project, $task);

                if ($dueAt === null) {
                    return ['due_at' => null];
                }

                $due = $this->parseDate($dueAt, 'due_at');
                $day = $due->toDateString();

                if ($project->start_date && $day < $project->start_date->toDateString()) {
                    $this->fail('due_at', 'Hạn công việc trước ngày bắt đầu dự án.');
                }
                if ($project->due_date && $day > $project->due_date->toDateString()) {
                    $this->fail('due_at', 'Hạn công việc sau hạn dự án.');
                }

                return ['due_at' => $due];
            });
    }

    public function transition(
        Task $task,
        User $actor,
        string $to,
        int $version,
        string $key,
        ?string $reason = null,
        ?int $blockerOwnerId = null,
    ): Task {
        $input = ['status' => $to, 'reason' => $reason, 'blocker_owner_id' => $blockerOwnerId];

        return $this->mutate($task, $actor, 'task.transition', $input, $version, $key,
            function (Project $project, Task $task) use ($actor, $to, $reason, $blockerOwnerId): array {
                if ($project->status !== Project::STATUS_ACTIVE) {
                    $this->fail('status', 'Dự án không ở trạng thái đang thực hiện.');
                }

                $isManager = $this->isManager($project, $actor);
                if (! $isManager && (int) $task->assignee_id !== $actor->id) {
                    throw new AuthorizationException('Chỉ người nhận việc hoặc quản lý được cập nhật.');
                }
                if (! in_array($to, self::TRANSITIONS[$task->status] ?? [], true)) {
                    $this->fail('status', "Không thể chuyển từ {$task->status} sang {$to}.");
                }
                if ($to === Task::STATUS_DONE && ! $isManager) {
                    throw new AuthorizationException('Chỉ quản lý được xác nhận hoàn tất.');
                }

                if ($to === Task::STATUS_BLOCKED) {
                    if (trim((string) $reason) === '') {
                        $this->fail('reason', 'Cần nêu lý do bị chặn.');
                    }
                    if ($blockerOwnerId === null || ! $this->isParticipant($project, $blockerOwnerId)) {
                        $this->fail('blocker_owner_id', 'Người xử lý phải thuộc dự án.');
                    }

                    return ['status' => $to, 'blocked_reason' => trim($reason), 'blocker_owner_id' => $blockerOwnerId];
                }

                if (in_array($to, [Task::STATUS_IN_PROGRESS, Task::STATUS_IN_REVIEW, Task::STATUS_DONE], true)) {
                    if ($task->assignee_id === null) {
                        $this->fail('assignee_id', 'Công việc chưa có người nhận.');
                    }
                    $pending = $task->dependencies()->where('status', '!=', Task::STATUS_DONE)->pluck('code');
                    if ($pending->isNotEmpty()) {
                        $this->fail('status', 'Còn chờ công việc: '.$pending->implode(', '));
                    }
                }

                // Ly do chan cu van con trong audit log.
                return ['status' => $to, 'blocked_reason' => null, 'blocker_owner_id' => null];
            });
    }

    /** Bo loc: q, status, priority, assignee_id, milestone_id, due_from, due_to, overdue. */
    public function list(Project $project, User $actor, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Task::query()->where('project_id', $project->id);

        if (! $actor->is_super_admin && (int) $project->owner_id !== $actor->id) {
            $member = $this->membership($project, $actor->id);
            if (! $member) {
                throw new AuthorizationException('Bạn không thuộc dự án này.');
            }
            // PRJ-RQ-CORE-01: cong tac vien ngoai chi thay viec duoc giao.
            if ($member->is_external || ! $member->can_view_all_tasks) {
                $query->where('assignee_id', $actor->id);
            }
        }

        if (isset($filters['status'])) {
            if (! in_array($filters['status'], Task::STATUSES, true)) {
                $this->fail('status', 'Trạng thái lọc không hợp lệ.');
            }
            $query->where('status', $filters['status']);
        }
        if (isset($filters['priority'])) {
            if (! in_array($filters['priority'], Task::PRIORITIES, true)) {
                $this->fail('priority', 'Mức ưu tiên không hợp lệ.');
            }
            $query->where('priority', $filters['priority']);
        }
        foreach (['assignee_id', 'milestone_id'] as $column) {
            if (isset($filters[$column]) && $filters[$column] !== '') {
                $query->where($column, (int) $filters[$column]);
            }
        }
        if (! empty($filters['q'])) {
            $term = '%'.str_replace(['%', '_', '['], '', (string) $filters['q']).'%';
            $query->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('code', 'like', $term));
        }
        if (! empty($filters['due_from'])) {
            $query->where('due_at', '>=', $this->parseDate($filters['due_from'], 'due_from')->startOfDay());
        }
        if (! empty($filters['due_to'])) {
            $query->where('due_at', '<=', $this->parseDate($filters['due_to'], 'due_to')->endOfDay());
        }
        if (filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('due_at', '<', now())->where('status', '!=', Task::STATUS_DONE);
        }

        return $query->orderBy('due_at')->orderBy('id')->paginate(max(1, min($perPage, 100)));
    }

    /** Transaction + khoa dong + chong trung + kiem tra version + audit. */
    private function mutate(Task $task, User $actor, string $action, array $input, int $version, string $key, Closure $change): Task
    {
        if ($key === '' || strlen($key) > 100) {
            $this->fail('idempotency_key', 'Mã chống trùng phải dài 1-100 ký tự.');
        }

        return DB::transaction(function () use ($task, $actor, $action, $input, $version, $key, $change): Task {
            $project = Project::query()->lockForUpdate()->findOrFail($task->project_id);
            $current = Task::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($task->id);

            if (! $actor->is_super_admin && ! $this->isParticipant($project, $actor->id)) {
                throw new AuthorizationException('Bạn không thuộc dự án này.');
            }

            $hash = hash('sha256', json_encode($input + ['version' => $version], JSON_THROW_ON_ERROR));
            $done = ProjectAuditLog::query()->where('idempotency_key', $key)->first();
            if ($done) {
                $same = $done->action === $action
                    && (int) $done->entity_id === $current->id
                    && (int) $done->actor_id === $actor->id
                    && ($done->after_snapshot['request_hash'] ?? null) === $hash;
                if (! $same) {
                    throw new ConflictHttpException('Mã chống trùng đã dùng cho yêu cầu khác.');
                }

                return $current;
            }

            if ($current->version !== $version) {
                throw new ConflictHttpException('Công việc đã thay đổi, hãy tải lại bản mới.');
            }

            $fields = ['assignee_id', 'due_at', 'status', 'blocked_reason', 'blocker_owner_id', 'version'];
            $before = $current->only($fields);
            $attributes = $change($project, $current);
            $current->fill($attributes + ['version' => $current->version + 1])->save();

            ProjectAuditLog::create([
                'project_id' => $project->id,
                'entity_type' => 'task',
                'entity_id' => $current->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'from_status' => $before['status'],
                'to_status' => $current->status,
                'reason' => $input['reason'] ?? null,
                'before_snapshot' => $before,
                'after_snapshot' => $current->only($fields) + ['request_hash' => $hash],
                'idempotency_key' => $key,
            ]);

            return $current;
        });
    }

    private function membership(Project $project, int $userId): ?ProjectMember
    {
        return $project->memberships()->where('user_id', $userId)->first();
    }

    private function isParticipant(Project $project, int $userId): bool
    {
        return (int) $project->owner_id === $userId || $this->membership($project, $userId) !== null;
    }

    private function isManager(Project $project, User $user): bool
    {
        return $user->is_super_admin
            || (int) $project->owner_id === $user->id
            || $this->membership($project, $user->id)?->role === ProjectMember::ROLE_MANAGER;
    }

    private function canReceive(Project $project, int $userId): bool
    {
        if ((int) $project->owner_id === $userId) {
            return true;
        }
        $member = $this->membership($project, $userId);

        return $member !== null && $member->role !== ProjectMember::ROLE_ACCEPTOR;
    }

    private function ensureManager(Project $project, User $actor): void
    {
        if (! $this->isManager($project, $actor)) {
            throw new AuthorizationException('Chỉ quản lý dự án được lập kế hoạch.');
        }
    }

    private function ensurePlannable(Project $project, Task $task): void
    {
        if (! in_array($project->status, [Project::STATUS_DRAFT, Project::STATUS_ACTIVE], true)) {
            $this->fail('project', 'Dự án không còn cho phép lập kế hoạch.');
        }
        if ($task->status === Task::STATUS_DONE) {
            $this->fail('status', 'Không sửa kế hoạch của công việc đã hoàn tất.');
        }
    }

    private function parseDate(string $value, string $field): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            $this->fail($field, 'Ngày giờ không hợp lệ.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
