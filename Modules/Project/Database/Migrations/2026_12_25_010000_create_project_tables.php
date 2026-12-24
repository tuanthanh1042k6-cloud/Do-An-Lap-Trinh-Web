<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // PRJ-FR-01 / PRJ-FR-05: Ho so du an (khong dung ENUM de dam bao kha chuyen MySQL/PostgreSQL/SQL Server)
        Schema::create('prj_projects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique('prj_projects_code_unique');
            $t->string('name', 200);
            $t->text('objective')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('visibility', 30)->default('private'); // private, team, organization
            $t->string('status', 30)->default('draft'); // draft, active, paused, completed, cancelled
            $t->text('status_reason')->nullable();
            $t->date('start_date')->nullable();
            $t->date('due_date')->nullable();
            $t->decimal('budget_amount', 15, 2)->default(0);
            $t->string('currency', 10)->default('VND');
            $t->unsignedTinyInteger('progress_percent')->default(0);
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->index(['status', 'owner_id'], 'prj_projects_status_owner_index');
        });

        // PRJ-FR-01 / PRJ-AC-01: Phan quyen thanh vien du an (3 vai tro chinh + external collaborator)
        Schema::create('prj_project_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('role', 30)->default('member'); // project_manager, member, acceptor
            $t->boolean('is_external')->default(false);
            $t->boolean('can_view_all_tasks')->default(true);
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();

            $t->unique(['project_id', 'user_id'], 'prj_project_members_unique');
            $t->index(['user_id', 'role'], 'prj_project_members_user_role_index');
        });

        // PRJ-FR-04 / PRJ-MF-04: Moc ban giao va nghiem thu
        Schema::create('prj_milestones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->string('code', 40);
            $t->string('title', 200);
            $t->text('scope_summary')->nullable();
            $t->text('acceptance_criteria')->nullable();
            $t->foreignId('acceptor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('status', 30)->default('planned'); // planned, submitted, accepted, returned
            $t->timestamp('due_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->boolean('is_billable')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['project_id', 'code'], 'prj_milestones_project_code_unique');
            $t->index(['project_id', 'status'], 'prj_milestones_project_status_index');
        });

        // PRJ-AC-04: Minh chung nghiem thu gan dung phien ban tai lieu
        Schema::create('prj_milestone_evidences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('milestone_id')->constrained('prj_milestones')->restrictOnDelete();
            $t->string('document_ref', 120);
            $t->string('document_title', 200);
            $t->unsignedInteger('version_number')->default(1);
            $t->string('file_sha256', 64)->nullable();
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('submitted_at');
            $t->timestamps();

            $t->unique(
                ['milestone_id', 'document_ref', 'version_number'],
                'prj_milestone_evidence_version_unique'
            );
        });

        // PRJ-FR-02 / PRJ-FR-03: Cong viec (WBS cha-con, uoc luong, trang thai, vuong mac, optimistic locking)
        Schema::create('prj_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('prj_tasks')->restrictOnDelete();
            $t->foreignId('milestone_id')->nullable()->constrained('prj_milestones')->restrictOnDelete();
            $t->string('code', 40);
            $t->string('title', 200);
            $t->text('expected_output')->nullable();
            $t->string('requirement_ref', 120)->nullable();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('priority', 20)->default('medium'); // low, medium, high, urgent
            $t->string('status', 30)->default('todo'); // todo, in_progress, in_review, done, blocked
            $t->unsignedInteger('estimated_hours')->default(1);
            $t->decimal('actual_hours', 8, 2)->default(0);
            $t->unsignedTinyInteger('progress_percent')->default(0);
            $t->timestamp('due_at')->nullable();
            $t->text('blocked_reason')->nullable();
            $t->foreignId('blocker_owner_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->boolean('is_required_for_milestone')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();

            $t->unique(['project_id', 'code'], 'prj_tasks_project_code_unique');
            $t->index(['project_id', 'status'], 'prj_tasks_project_status_index');
            $t->index(['assignee_id', 'status'], 'prj_tasks_assignee_status_index');
        });

        // PRJ-MF-02 / PRJ-AC-02: Do thi phu thuoc cong viec (DAG - kiem tra cycle o Service)
        Schema::create('prj_task_dependencies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->foreignId('task_id')->constrained('prj_tasks')->restrictOnDelete();
            $t->foreignId('depends_on_task_id')->constrained('prj_tasks')->restrictOnDelete();
            $t->timestamps();

            $t->unique(['task_id', 'depends_on_task_id'], 'prj_task_dependencies_unique');
            $t->index(['project_id', 'depends_on_task_id'], 'prj_task_dep_project_target_index');
        });

        // Muc 4 & 8: Lich su thay doi, trang thai truoc/sau, ly do va chong trung
        Schema::create('prj_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->string('entity_type', 40); // project, task, milestone, member, ai_prediction
            $t->unsignedBigInteger('entity_id');
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('action', 60);
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30)->nullable();
            $t->text('reason')->nullable();
            $t->json('before_snapshot')->nullable();
            $t->json('after_snapshot')->nullable();
            $t->string('idempotency_key', 100)->nullable()->unique('prj_audit_idempotency_unique');
            $t->timestamp('created_at')->useCurrent();

            $t->index(['project_id', 'entity_type', 'entity_id'], 'prj_audit_entity_index');
        });

        // PRJ-FR-06 / PRJ-FR-07: Luu de nghi tach biet cua 2 model AI (PRJ-AI-01 WBS & PRJ-AI-02 Risk)
        Schema::create('prj_ai_predictions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('prj_projects')->restrictOnDelete();
            $t->string('task_code', 20); // PRJ-AI-01, PRJ-AI-02
            $t->string('idempotency_key', 100)->unique('prj_ai_pred_idempotency_unique');
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->string('model_version', 100)->nullable();
            $t->string('schema_version', 50)->default('1.0');
            $t->timestamp('cutoff_at')->nullable();
            $t->string('status', 30)->default('pending'); // pending, running, proposed, abstained, failed, accepted, rejected, expired
            $t->decimal('confidence', 5, 4)->nullable();
            $t->json('input_snapshot')->nullable();
            $t->json('output_payload')->nullable();
            $t->text('error_message')->nullable();
            $t->foreignId('decision_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('decision_note')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();

            $t->index(['project_id', 'task_code', 'status'], 'prj_ai_pred_lookup_index');
        });
    }

    public function down(): void
    {
        foreach ([
            'prj_ai_predictions',
            'prj_audit_logs',
            'prj_task_dependencies',
            'prj_tasks',
            'prj_milestone_evidences',
            'prj_milestones',
            'prj_project_members',
            'prj_projects',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};