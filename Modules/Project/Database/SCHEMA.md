# Thiết kế Schema & Ánh xạ Fixtures — Phân hệ Dự án (Project)

- **Nhánh:** `feat/prj-data`
- **Căn cứ:** `Modules/Project/REQUIREMENTS.md` (v2.0), `Modules/Project/Examples/fixtures.json`, `Modules/Project/Examples/Workflow.php`, `Modules/Project/Examples/ai_contract.json`
- **Quy ước kỹ thuật:** Tiền tố bảng `prj_*`; không dùng kiểu `ENUM` (đảm bảo khả chuyển MySQL/PostgreSQL/SQL Server); dùng `version` cho optimistic locking và `restrictOnDelete()` để bảo toàn dữ liệu lịch sử.

## 1. Bảng mô tả thực thể

| Bảng | Thực thể | Cột cốt lõi | Truy vết yêu cầu |
| :--- | :--- | :--- | :--- |
| `prj_projects` | Dự án | `id`, `code`, `name`, `objective`, `owner_id`, `visibility`, `status`, `status_reason`, `start_date`, `due_date`, `budget_amount`, `currency`, `progress_percent`, `closed_at`, `closed_by`, `version` | `PRJ-FR-01`, `PRJ-FR-05`, `PRJ-RQ-CORE-01`, `PRJ-RQ-CORE-05` |
| `prj_project_members` | Thành viên & phân quyền dự án | `id`, `project_id`, `user_id`, `role`, `is_external`, `can_view_all_tasks`, `joined_at` | `PRJ-FR-01`, `PRJ-AC-01`, `PRJ-RQ-CORE-01` |
| `prj_milestones` | Mốc bàn giao | `id`, `project_id`, `code`, `title`, `scope_summary`, `acceptance_criteria`, `acceptor_id`, `status`, `due_at`, `submitted_at`, `decided_at`, `decision_note`, `is_billable`, `version` | `PRJ-FR-04`, `PRJ-MF-04`, `PRJ-RQ-CORE-04` |
| `prj_milestone_evidences` | Minh chứng nghiệm thu theo phiên bản | `id`, `milestone_id`, `document_ref`, `document_title`, `version_number`, `file_sha256`, `submitted_by`, `submitted_at` | `PRJ-AC-04`, `PRJ-RQ-CORE-04` |
| `prj_tasks` | Công việc (hỗ trợ cây WBS cha–con) | `id`, `project_id`, `parent_id`, `milestone_id`, `code`, `title`, `expected_output`, `requirement_ref`, `assignee_id`, `priority`, `status`, `estimated_hours`, `actual_hours`, `progress_percent`, `due_at`, `blocked_reason`, `blocker_owner_id`, `is_required_for_milestone`, `version` | `PRJ-FR-02`, `PRJ-FR-03`, `PRJ-RQ-CORE-02`, `PRJ-RQ-CORE-03` |
| `prj_task_dependencies` | Phụ thuộc giữa các công việc (DAG) | `id`, `project_id`, `task_id`, `depends_on_task_id` | `PRJ-MF-02`, `PRJ-AC-02`, `PRJ-RQ-CORE-02` |
| `prj_audit_logs` | Lịch sử trạng thái, lý do & chống trùng | `id`, `project_id`, `entity_type`, `entity_id`, `actor_id`, `action`, `from_status`, `to_status`, `reason`, `before_snapshot`, `after_snapshot`, `idempotency_key`, `created_at` | Mục 4, Mục 8, `PRJ-MF-03`, `PRJ-MF-05` |
| `prj_ai_predictions` | Đề nghị tách biệt của 2 chức năng AI | `id`, `project_id`, `task_code`, `idempotency_key`, `requested_by`, `model_version`, `schema_version`, `cutoff_at`, `status`, `confidence`, `input_snapshot`, `output_payload`, `decision_by`, `decision_note`, `decided_at`, `expires_at` | `PRJ-FR-06`, `PRJ-FR-07`, `PRJ-MF-06`, `PRJ-MF-07` |

## 2. Quan hệ giữa các thực thể

- `users` (1) — (N) `prj_projects` qua `owner_id` và `closed_by`.
- `prj_projects` (N) — (N) `users` qua `prj_project_members` (unique `project_id, user_id`; 3 vai trò: `project_manager`, `member`, `acceptor`; hỗ trợ cờ `is_external`).
- `prj_projects` (1) — (N) `prj_milestones` — (N) `prj_milestone_evidences` (gắn `document_ref`, `version_number`, `file_sha256` theo `PRJ-AC-04`).
- `prj_projects` (1) — (N) `prj_tasks` và `prj_milestones` (1) — (N) `prj_tasks` (`milestone_id` nullable).
- `prj_tasks` (1) — (N) `prj_tasks` qua `parent_id` (cây WBS cha–con).
- `prj_tasks` (N) — (N) `prj_tasks` qua `prj_task_dependencies` (`task_id` phụ thuộc `depends_on_task_id`; chặn tự phụ thuộc và cycle theo `PRJ-AC-02`).
- `prj_projects` (1) — (N) `prj_audit_logs` và `prj_projects` (1) — (N) `prj_ai_predictions`.

## 3. Vòng đời và trạng thái

| Đối tượng | Mã trạng thái | Quy tắc chuyển trạng thái & ràng buộc |
| :--- | :--- | :--- |
| **Dự án** (`prj_projects`) | `draft` -> `active` -> `paused` -> `completed` / `cancelled` | Thiếu `owner_id` giữ ở `draft`. Hủy (`cancelled`) bắt buộc có `status_reason`. Đóng (`completed`) chặn nếu còn việc bắt buộc mở (trừ khi chuyển giao có duyệt), không xóa lịch sử giờ/tài liệu; mở lại phải ghi `prj_audit_logs` kèm lý do. |
| **Công việc** (`prj_tasks`) | `todo` -> `in_progress` -> `in_review` -> `done`; `blocked` | Chuyển sang `blocked` bắt buộc có `blocked_reason` và `blocker_owner_id`. Gỡ `blocked` quay về trạng thái xử lý, không tự sang `done`. Công việc `blocked` không tính vào tiến độ hoàn thành (`PRJ-AC-03`). Mọi cập nhật trạng thái phải kiểm tra `version`. |
| **Mốc bàn giao** (`prj_milestones`) | `planned` -> `submitted` -> `accepted` / `returned` | Chỉ `submitted` khi task bắt buộc của mốc đã `done` và có ít nhất 1 `prj_milestone_evidences` rõ phiên bản. Task `done` không mặc định làm mốc `accepted`. Khi `returned` bắt buộc có `decision_note`. |
| **Đề nghị AI** (`prj_ai_predictions`) | `pending`, `running`, `proposed`, `abstained`, `failed`, `accepted`, `rejected`, `expired` | Không tự ghi đè chứng từ thật khi lỗi hoặc chưa được người có quyền chấp nhận. Đổi dữ liệu nguồn hoặc thu hồi quyền làm đề nghị cũ chuyển `expired`. |

## 4. Ánh xạ `Modules/Project/Examples/fixtures.json`

- **Nhánh `valid` (Seed vào DB):**
  - Task `A` (`hours: 2`, `depends_on: []`) -> `prj_tasks(code='A', estimated_hours=2)`.
  - Task `B` (`hours: 3`, `depends_on: ["A"]`) -> `prj_tasks(code='B', estimated_hours=3)` + 1 dòng `prj_task_dependencies(task=B, depends_on=A)`.
  - Thứ tự topo: `A -> B`, tổng ước lượng: `5 giờ`.
- **Nhánh `needs_attention` (Negative test — KHÔNG seed vào DB):**
  - `A` phụ thuộc `B` và `B` phụ thuộc `A` (cycle). Tầng Service phải chặn trước khi lưu xuống `prj_task_dependencies` theo `PRJ-AC-02`.