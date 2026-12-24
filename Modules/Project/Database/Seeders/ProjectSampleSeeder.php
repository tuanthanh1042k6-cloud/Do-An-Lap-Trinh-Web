<?php

namespace Modules\Project\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Project\Models\Milestone;
use Modules\Project\Models\MilestoneEvidence;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectAuditLog;
use Modules\Project\Models\ProjectMember;
use Modules\Project\Models\Task;

class ProjectSampleSeeder extends Seeder
{
    public function run(): void
    {
        $fixturePath = base_path('Modules/Project/Examples/fixtures.json');
        $fixtures = json_decode(file_get_contents($fixturePath), true, 20, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($fixtures): void {
            // 1. Tao 3 tai khoan dai dien 3 tac nhan (PRJ Muc 3)
            $manager = User::firstOrCreate(
                ['email' => 'prj.manager@erp.local'],
                ['name' => 'Quản lý dự án mẫu', 'password' => Hash::make('Password@123'), 'is_super_admin' => false]
            );

            $member = User::firstOrCreate(
                ['email' => 'prj.member@erp.local'],
                ['name' => 'Thành viên dự án mẫu', 'password' => Hash::make('Password@123'), 'is_super_admin' => false]
            );

            $acceptor = User::firstOrCreate(
                ['email' => 'prj.acceptor@erp.local'],
                ['name' => 'Người nghiệm thu mẫu', 'password' => Hash::make('Password@123'), 'is_super_admin' => false]
            );

            // 2. Tao du an mau o trang thai dang thuc hien (PRJ-MF-01)
            $project = Project::updateOrCreate(
                ['code' => 'PRJ-DEMO-01'],
                [
                    'name' => 'Dự án mẫu ERP Project (Mapping fixtures.json)',
                    'objective' => 'Dữ liệu kiểm thử deterministic ánh xạ nhánh valid của fixtures.json và 3 vai trò.',
                    'owner_id' => $manager->id,
                    'visibility' => Project::VISIBILITY_TEAM,
                    'status' => Project::STATUS_ACTIVE,
                    'start_date' => now()->toDateString(),
                    'due_date' => now()->addDays(30)->toDateString(),
                    'budget_amount' => 150000000,
                    'currency' => 'VND',
                    'progress_percent' => 0,
                    'version' => 1,
                ]
            );

            // 3. Gan thanh vien va vai tro
            $members = [
                [$manager->id, ProjectMember::ROLE_MANAGER, false, true],
                [$member->id, ProjectMember::ROLE_MEMBER, false, true],
                [$acceptor->id, ProjectMember::ROLE_ACCEPTOR, false, true],
            ];

            foreach ($members as [$userId, $role, $isExternal, $canViewAll]) {
                ProjectMember::updateOrCreate(
                    ['project_id' => $project->id, 'user_id' => $userId],
                    [
                        'role' => $role,
                        'is_external' => $isExternal,
                        'can_view_all_tasks' => $canViewAll,
                        'joined_at' => now(),
                    ]
                );
            }

            // 4. Tao moc ban giao mau va minh chung phien ban (PRJ-MF-04)
            $milestone = Milestone::updateOrCreate(
                ['project_id' => $project->id, 'code' => 'MS-01'],
                [
                    'title' => 'Mốc bàn giao Giai đoạn 1',
                    'scope_summary' => 'Hoàn tất các đầu việc nền tảng A và B theo WBS.',
                    'acceptance_criteria' => 'Task bắt buộc đạt trạng thái done và có tài liệu minh chứng rõ phiên bản.',
                    'acceptor_id' => $acceptor->id,
                    'status' => Milestone::STATUS_PLANNED,
                    'due_at' => now()->addDays(14),
                    'is_billable' => true,
                    'version' => 1,
                ]
            );

            MilestoneEvidence::firstOrCreate(
                [
                    'milestone_id' => $milestone->id,
                    'document_ref' => 'DOC-PRJ-DEMO-01-SPEC',
                    'version_number' => 1,
                ],
                [
                    'document_title' => 'Hồ sơ phạm vi & tiêu chí nghiệm thu v1',
                    'file_sha256' => hash('sha256', 'PRJ-DEMO-01-MS-01-V1'),
                    'submitted_by' => $member->id,
                    'submitted_at' => now(),
                ]
            );

            // 5. Anh xa nhanh `valid` tu Modules/Project/Examples/fixtures.json (KHONG seed nhanh cycle `needs_attention`)
            $taskMap = [];
            foreach ($fixtures['valid']['tasks'] ?? [] as $index => $item) {
                $task = Task::updateOrCreate(
                    ['project_id' => $project->id, 'code' => $item['id']],
                    [
                        'milestone_id' => $milestone->id,
                        'title' => "Công việc {$item['id']} (Fixture valid)",
                        'expected_output' => "Hoàn tất hạng mục {$item['id']} theo kế hoạch WBS.",
                        'requirement_ref' => 'PRJ-MF-02',
                        'assignee_id' => $member->id,
                        'priority' => $index === 0 ? Task::PRIORITY_HIGH : Task::PRIORITY_MEDIUM,
                        'status' => $index === 0 ? Task::STATUS_IN_PROGRESS : Task::STATUS_TODO,
                        'estimated_hours' => (int) $item['hours'],
                        'actual_hours' => 0,
                        'progress_percent' => 0,
                        'due_at' => now()->addDays(5 + ($index * 3)),
                        'is_required_for_milestone' => true,
                        'version' => 1,
                    ]
                );

                $taskMap[$item['id']] = $task;
            }

            // 6. Luu quan he phu thuoc (B phu thuoc A)
            foreach ($fixtures['valid']['tasks'] ?? [] as $item) {
                $task = $taskMap[$item['id']] ?? null;
                if (! $task) {
                    continue;
                }

                $syncData = [];
                foreach ($item['depends_on'] ?? [] as $depCode) {
                    if ($depCode === $item['id'] || ! isset($taskMap[$depCode])) {
                        continue;
                    }
                    $syncData[$taskMap[$depCode]->id] = ['project_id' => $project->id];
                }

                $task->dependencies()->sync($syncData);
            }

            // 7. Ghi 1 ban ghi audit khoi tao chong trung bang idempotency_key
            ProjectAuditLog::firstOrCreate(
                ['idempotency_key' => 'seed-prj-demo-01-init'],
                [
                    'project_id' => $project->id,
                    'entity_type' => 'project',
                    'entity_id' => $project->id,
                    'actor_id' => $manager->id,
                    'action' => 'seed_initialized',
                    'from_status' => Project::STATUS_DRAFT,
                    'to_status' => Project::STATUS_ACTIVE,
                    'reason' => 'Khởi tạo dữ liệu mẫu Tuần 1 từ fixtures.json (nhánh valid).',
                    'after_snapshot' => [
                        'project_code' => $project->code,
                        'seeded_tasks' => array_keys($taskMap),
                    ],
                ]
            );
        });
    }
}