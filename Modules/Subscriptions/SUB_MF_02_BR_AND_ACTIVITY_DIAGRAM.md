# Tài liệu Chuẩn hóa Business Rules (BR-01..BR-06) & Activity Diagram — SUB-MF-02

- **Phân hệ:** `Modules/Subscriptions` (Gói đăng ký)
- **Luồng nghiệp vụ:** `SUB-MF-02` — Đăng ký → Xác nhận → Thu đầu → Kích hoạt
- **Tham chiếu:** `Modules/Subscriptions/REQUIREMENTS.md` (SUB-FR-02, SUB-MF-02, SUB-AC-02, SUB-RQ-CORE-02) & `SUB_MF_02_SCOPE_AND_PERMISSIONS.md`

---

## 1. Chuẩn hóa 6 Business Rules (BR-01 .. BR-06)

| Mã BR | Tên quy tắc | Nội dung quy tắc & Ràng buộc | Xử lý ngoại lệ | Truy vết |
| :--- | :--- | :--- | :--- | :--- |
| **BR-01** | **Điều kiện gói hiệu lực** | Chỉ cho phép tạo hợp đồng đăng ký từ gói có `sub_plans.status = 'active'` và `active_version_id` trỏ đến `sub_plan_versions.status = 'published'`, nằm trong khoảng `effective_from` – `effective_to` (nếu có). | Từ chối tạo hợp đồng (HTTP `422`), thông báo gói không hiệu lực hoặc đã ngừng bán. | `SUB-MF-01`, `SUB-MF-02` |
| **BR-02** | **Snapshot điều khoản & giá** | Khi tạo hợp đồng, hệ thống phải lưu bản sao (snapshot) giá, chu kỳ (`billing_cycle`), và quyền lợi (`entitlements`) theo đúng `plan_version_id` tại thời điểm đăng ký. Thay đổi giá ở version sau không ảnh hưởng hợp đồng đã lập. | Không cho phép sửa `plan_version_id` hoặc giá snapshot sau khi hợp đồng đã `Confirmed`/`Active`. | `SUB-FR-02`, `SUB-RQ-CORE-01` |
| **BR-03** | **Vòng đời tuần tự & Chống ghi đè (`revision`)** | Hợp đồng phải chuyển trạng thái đúng trình tự: `Draft` → `Confirmed` → (`Pending Activation`) → `Active`. Mọi thao tác cập nhật/chuyển trạng thái phải kiểm tra `revision` và ghi nhật ký vào `sub_audits`. | Sai trạng thái hoặc lệch `revision` → chặn thao tác (HTTP `409 Conflict`), yêu cầu tải lại dữ liệu mới nhất. | `SUB-FR-02`, Mục 4 `REQUIREMENTS.md` |
| **BR-04** | **Bắt buộc thu đầu trước khi kích hoạt** | Chỉ kích hoạt hợp đồng (`Active`), cấp quyền lợi (`entitlements`) và sinh lịch kỳ thu phí khi đã xác nhận khoản thu đầu (hoặc ủy quyền thanh toán hợp lệ). Không tự động trừ tiền khi chưa có ủy quyền xác nhận riêng. | Chưa đạt điều kiện thu đầu → giữ ở trạng thái chờ (`Pending Activation`), **không cấp quyền sử dụng**. | `SUB-AC-02`, Mục 5 `REQUIREMENTS.md` |
| **BR-05** | **Idempotency khi Tạo & Kích hoạt** | Mọi lệnh tạo hợp đồng (`request_key`) và callback/lệnh kích hoạt (`idempotency_key`) gửi lặp lại với cùng khóa chỉ tạo/kích hoạt **01 hợp đồng duy nhất**. | Trả về hợp đồng/kết quả đã xử lý trước đó (HTTP `200`), tuyệt đối **không nhân đôi quyền lợi** hoặc lịch thu phí. | `SUB-RQ-CORE-02`, `SUB-MF-02` |
| **BR-06** | **Phân quyền & Tách biệt nhiệm vụ** | Kiểm tra quyền Spatie Permission tại server cho từng hành động (`create`, `confirm`, `activate`) và kiểm tra quyền sở hữu nếu là Khách hàng. Người tạo hợp đồng không được tự kích hoạt nếu chưa có xác nhận thu đầu từ Kế toán/Hệ thống. | Không đủ quyền → chặn ngay tại server (HTTP `403 Forbidden`) và không thay đổi trạng thái dữ liệu. | Mục 3 `REQUIREMENTS.md`, Ma trận phân quyền |

---

## 2. Activity Diagram — Luồng Đăng ký → Xác nhận → Thu đầu → Kích hoạt

Sơ đồ hoạt động chia theo 3 làn tác nhân (**Khách hàng / NV Hợp đồng**, **Hệ thống (Backend)**, **Kế toán / Cổng thanh toán**):

```mermaid
flowchart TD
    subgraph Actor1["Khách hàng / NV Hợp đồng"]
        A1(["Bắt đầu: Chọn gói & nhập thông tin"])
        A2["Gửi yêu cầu tạo hợp đồng\n(kèm request_key)"]
        A3["Kiểm tra điều khoản & bấm Xác nhận/Ký\n(kèm revision)"]
    end

    subgraph System["Hệ thống (Backend SUB-MF-02)"]
        S1{"Check quyền create\n& gói SUB-MF-01 hiệu lực?\n(BR-01, BR-06)"}
        S2["Từ chối (403/422)"]
        S3{"Check request_key\nđã tồn tại? (BR-05)"}
        S4["Trả về hợp đồng cũ"]
        S5["Tạo hợp đồng Draft\n+ Snapshot giá/quyền lợi (BR-02)"]
        S6{"Check quyền confirm\n& revision hợp lệ?\n(BR-03, BR-06)"}
        S7["Chuyển trạng thái Confirmed\n+ Ghi sub_audits"]
        S8{"Kiểm tra điều kiện\nthu đầu? (BR-04)"}
        S9["Giữ trạng thái Pending Activation\n(Chưa cấp quyền lợi)"]
        S10{"Check idempotency_key\nkhi kích hoạt? (BR-05)"}
        S11["Trả về hợp đồng Active cũ\n(Không nhân đôi quyền)"]
        S12["Kích hoạt Active + Cấp quyền lợi\n+ Tạo lịch kỳ thu phí + Ghi sub_audits"]
        S13(["Kết thúc: Hợp đồng hoạt động"])
    end

    subgraph Finance["Kế toán / Cổng thanh toán"]
        F1["Thanh toán khoản đầu /\nĐối soát chứng từ thu"]
        F2["Gửi xác nhận thu đầu / Callback\n(kèm idempotency_key)"]
    end

    A1 --> A2 --> S1
    S1 -- "Không hợp lệ" --> S2
    S1 -- "Hợp lệ" --> S3
    S3 -- "Trùng" --> S4
    S3 -- "Mới" --> S5 --> A3 --> S6
    S6 -- "Sai quyền / Lệch revision" --> S2
    S6 -- "Hợp lệ" --> S7 --> S8
    S8 -- "Chưa đạt" --> S9 --> F1 --> F2 --> S10
    S8 -- "Đã đạt" --> S10
    S10 -- "Trùng" --> S11 --> S13
    S10 -- "Hợp lệ lần đầu" --> S12 --> S13
```
