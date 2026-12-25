# AI Contract Notes — Module Project (Tuần 1)

- **Nguồn đối chiếu:** `Modules/Project/Examples/ai_contract.json`
- **Trạng thái triển khai:** `not_implemented` (chưa có model implementation hoặc checkpoint)
- **Third-party API:** Không cho phép (`third_party_api_allowed: false`)
- **Nguyên tắc UI:** Không dùng config flag để tự công nhận model đã học; chỉ hiển thị trạng thái chờ triển khai / thiếu artifact.

## Artifacts bắt buộc (chưa có)
- `dataset_manifest`, `split_hashes`, `train_code`, `checkpoint_sha256`, `evaluation_report`, `baseline_and_ablation`

## 1. PRJ-AI-01 — Đề xuất phân rã WBS có cấu trúc và truy vết phạm vi
- **Input:** Brief dự án đã duyệt, deliverable, mốc, WBS mẫu được phép dùng, giới hạn task/cấp.
- **Output dự phòng:** Cây task/milestone, liên kết nguồn yêu cầu, duration/effort ước lượng, danh sách thiếu thông tin.
- **Hard cases:** Brief mâu thuẫn, milestone không đủ thời gian, nhiệm vụ lặp, dependency cycle, mô tả ngoài phạm vi.

## 2. PRJ-AI-02 — Nhận diện rủi ro tiến độ từ snapshot dự án
- **Input:** Lịch task, dependency, cập nhật tiến độ, time/expense actual trước ngày chấm.
- **Output dự phòng:** P(trễ) theo mốc, horizon, driver có nguồn, đề nghị kiểm tra (có lớp thiếu dữ liệu).
- **Hard cases:** Task mới, dự án ít actual, đổi baseline, task phụ thuộc ngoài dự án, trễ do nghỉ hợp lệ.

## Checklist kiểm thử Tuần 1
- [x] Đọc `Modules/Project/Examples/ai_contract.json` và ghi chú đủ 2 task AI
- [x] Khớp layout gốc `resources/views/layout.blade.php` (`@extends('layout')`)
- [ ] Kiểm tra empty state cho danh sách dự án, task và kết quả lọc rỗng
- [ ] Kiểm tra hiển thị theo 3 vai trò (quản lý dự án, thành viên, người nghiệm thu) không lỗi null auth
- [ ] Đã có commit nháp giữa tuần và commit cuối `PRJ: add base blade views & AI contract notes`
