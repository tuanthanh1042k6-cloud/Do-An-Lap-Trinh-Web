# Ghi chú Tuần 1  (Hồng Đào)

- **Nhánh Git:** `feat/prj-ui-ai`
- **Commit gợi ý:** `PRJ: add base blade views & AI contract notes`
- **Trạng thái AI:** `not_implemented` (`third_party_api_allowed: false`, chưa có model/checkpoint).
- **Artifacts bắt buộc sau này:** `dataset_manifest`, `split_hashes`, `train_code`, `checkpoint_sha256`, `evaluation_report`, `baseline_and_ablation`.

## 1. PRJ-AI-01: Đề xuất phân rã WBS có cấu trúc và truy vết phạm vi
- **Input UI:** Brief dự án đã duyệt, deliverable, milestone, WBS mẫu, giới hạn task/cấp.
- **Output UI cần chừa chỗ:** Cây task/milestone, nguồn yêu cầu trích từ brief, duration/effort ước lượng, danh sách thiếu thông tin.
- **Hard cases:** Brief mâu thuẫn; milestone không đủ thời gian; nhiệm vụ lặp; dependency cycle; mô tả ngoài phạm vi.

## 2. PRJ-AI-02: Nhận diện rủi ro tiến độ từ snapshot dự án
- **Input UI:** Lịch task, dependency, cập nhật tiến độ, time/expense actual trước ngày chấm.
- **Output UI cần chừa chỗ:** `P(trễ)` theo mốc, horizon, driver có nguồn và đề nghị kiểm tra.
- **Hard cases:** Task mới; dự án ít actual; đổi baseline; task phụ thuộc ngoài dự án; trễ do nghỉ hợp lệ.

## Checklist kiểm thử giao diện Tuần 1
- [ ] `index.blade.php` hiển thị trạng thái rỗng (*empty state*) khi chưa có dữ liệu dự án.
- [ ] `show.blade.php` hiển thị trạng thái rỗng khi chưa có task/milestone hoặc snapshot rủi ro.
- [ ] `ai-panel.blade.php` ghi rõ `not_implemented`, không dùng API ngoài, nút bấm bị `disabled`.
- [ ] Không tự bịa số liệu xác suất `P(trễ)` hay kết quả WBS giả khi chưa có model thật.
- [ ] Có vùng hiển thị rõ ràng cho cả 2 tính năng `PRJ-AI-01` và `PRJ-AI-02`.