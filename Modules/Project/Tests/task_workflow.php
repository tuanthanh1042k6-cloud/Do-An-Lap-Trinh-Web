<?php
/**
 * Chay tren DB dev da migrate:
 *   docker compose --profile mysql exec -T app php Modules/Project/Tests/task_workflow.php
 * Moi du lieu duoc rollback.
 */
require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Project\Models\{Project, ProjectMember, Task};
use Modules\Project\Services\TaskService;

$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (! $ok) throw new RuntimeException('FAIL: '.$label);
    $checks++;
}
function rejects(string $class, callable $fn, string $label): void {
    try { $fn(); } catch (Throwable $e) { check($e instanceof $class, $label.' ('.$e::class.': '.$e->getMessage().')'); return; }
    throw new RuntimeException('FAIL: '.$label.' khong bi chan');
}
$key = fn () => (string) Str::uuid();
$invalid = Illuminate\Validation\ValidationException::class;
$denied = Illuminate\Auth\Access\AuthorizationException::class;
$conflict = Symfony\Component\HttpKernel\Exception\ConflictHttpException::class;

DB::beginTransaction();
try {
    $user = fn () => User::create(['name' => 'T', 'email' => Str::uuid().'@test.local', 'password' => Str::random(32)])->refresh();
    [$boss, $dev, $guest, $stranger] = [$user(), $user(), $user(), $user()];
    $project = Project::create(['code' => 'T-'.Str::random(8), 'name' => 'Test', 'owner_id' => $boss->id, 'status' => 'active']);
    $project->memberships()->create(['user_id' => $dev->id, 'role' => ProjectMember::ROLE_MEMBER]);
    $project->memberships()->create(['user_id' => $guest->id, 'role' => ProjectMember::ROLE_MEMBER, 'is_external' => true]);
    $a = Task::create(['project_id' => $project->id, 'code' => 'A', 'title' => 'A'])->refresh();
    $b = Task::create(['project_id' => $project->id, 'code' => 'B', 'title' => 'B'])->refresh();
    $b->dependencies()->attach($a->id, ['project_id' => $project->id]);
    $s = new TaskService;

    rejects($denied, fn () => $s->assign($a, $dev, $dev->id, 1, $key()), 'thanh vien khong duoc phan cong');
    rejects($invalid, fn () => $s->assign($a, $boss, $stranger->id, 1, $key()), 'khong giao cho nguoi ngoai');
    $k = $key();
    $a = $s->assign($a, $boss, $dev->id, 1, $k);
    check($a->assignee_id === $dev->id && $a->version === 2, 'phan cong');
    check($s->assign($a, $boss, $dev->id, 1, $k)->version === 2, 'gui lai khong tao hieu ung moi');
    rejects($conflict, fn () => $s->assign($a, $boss, $boss->id, 1, $k), 'trung key khac noi dung');
    rejects($conflict, fn () => $s->setDeadline($a, $boss, '2027-01-10', 1, $key()), 'version cu');
    $a = $s->setDeadline($a, $boss, '2027-01-10 17:00', 2, $key());
    check($a->due_at !== null, 'dat han');

    rejects($invalid, fn () => $s->transition($a, $dev, 'done', $a->version, $key()), 'nhay coc trang thai');
    $b = $s->assign($b, $boss, $dev->id, 1, $key());
    rejects($invalid, fn () => $s->transition($b, $dev, 'in_progress', $b->version, $key()), 'phu thuoc chua xong');
    $a = $s->transition($a, $dev, 'in_progress', $a->version, $key());
    rejects($invalid, fn () => $s->transition($a, $dev, 'blocked', $a->version, $key()), 'chan khong ly do');
    $a = $s->transition($a, $dev, 'blocked', $a->version, $key(), 'Cho API', $boss->id);
    check(! $a->isCountedAsCompleted(), 'bi chan khong tinh hoan thanh');
    $a = $s->transition($a, $dev, 'in_progress', $a->version, $key());
    check($a->blocked_reason === null, 'go chan');
    $a = $s->transition($a, $dev, 'in_review', $a->version, $key());
    rejects($denied, fn () => $s->transition($a, $dev, 'done', $a->version, $key()), 'thanh vien khong tu duyet');
    $a = $s->transition($a, $boss, 'done', $a->version, $key());
    check($a->status === 'done', 'hoan tat');

    check($s->list($project, $boss)->total() === 2, 'quan ly thay tat ca');
    check($s->list($project, $boss, ['status' => 'done'])->total() === 1, 'loc trang thai');
    check($s->list($project, $guest)->total() === 0, 'nguoi ngoai chi thay viec cua minh');
    rejects($denied, fn () => $s->list($project, $stranger), 'khong phai thanh vien');

    echo "PASS: {$checks} checks\n";
} finally {
    DB::rollBack();
}
