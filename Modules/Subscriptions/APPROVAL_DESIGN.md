# Approval Design – Subscriptions

> **Trạng thái:** Draft – đã căn chỉnh theo Quy tắc kỹ thuật trước khi làm; chờ Leader review các điểm còn mở
> **Phiên bản:** 0.2
> **Ngày cập nhật:** 24/12/2026
> **Người phụ trách:** Ngan (Member 3) – Backend Approval
> **Phạm vi:** `sub_plan_approvals`, Approval State Machine, ma trận chuyển trạng thái, quyền Submit/Approve/Reject/Publish và lịch sử duyệt.

## 1. Mục đích và phạm vi

Tài liệu mô tả thiết kế Approval theo từng phiên bản gói (`sub_plan_versions`) trong phân hệ Subscriptions. Đây là tài liệu thiết kế của Member 3; không thay thế `Modules/Subscriptions/CUSTOMIZATION.md` do Leader quản lý và không tự thay đổi policy G0/API Contract chung.

### 1.1. Căn cứ

- `SUB-FR-01`: quản lý gói dịch vụ định kỳ và phiên bản.
- `SUB-MF-01`: cấu hình gói, trình duyệt phiên bản và công bố để sử dụng cho hợp đồng mới. Nếu thiếu điều kiện thu phí thì giữ nháp; thay đổi giá phải tạo phiên bản mới, không ghi đè điều khoản của hợp đồng cũ.
- `SUB-AC-01`: hợp đồng hiện hành giữ đúng điều khoản đã chốt.
- Quy tắc kỹ thuật trước khi làm của Leader (trang 13): tên bảng có tiền tố `sub_`; dùng Multi-DBMS; không dùng DB `ENUM`; dùng PHP Enum và cột chuỗi; bảng Approval là `sub_plan_approvals`, gắn với `sub_plan_versions` qua `plan_version_id`, có `idempotency_key` unique và `reason`; permission keys dùng chung được chỉ định tại tài liệu.
- Phân công Member 3: thiết kế Approval State Machine, transition matrix, permission matrix; Ngày 2 triển khai migration và API Submit/Approve cơ bản; Ngày 3 hoàn thiện Submit/Approve/Publish, transaction và kiểm tra quyền duyệt.

### 1.2. Trong phạm vi

- Lịch sử hành động trình duyệt/phê duyệt/từ chối/công bố của từng `sub_plan_version`.
- Điều kiện chuyển trạng thái và hành động được phép.
- Quyền máy chủ theo ba permission keys chung của nhóm.
- API Submit/Approve cơ bản trong Ngày 2; hoàn thiện Publish, transaction và kiểm tra quyền trong phạm vi Ngày 3.

### 1.3. Ngoài phạm vi

- Thiết kế chi tiết `sub_plans`, `sub_plan_versions`, `sub_plan_entitlements` thuộc hồ sơ tổng thể và thành viên phụ trách tương ứng. Tài liệu này chỉ nêu các điểm Approval cần phối hợp trên `sub_plan_versions`.
- Vòng đời hợp đồng, billing, grace window, pause, churn và proration.
- Tự quyết định các policy chưa được Leader chốt, như quyền rút lại yêu cầu duyệt, quy tắc phân tách người Submit/Approve hoặc cách tái kích hoạt gói đã ngừng bán.

## 2. Phân biệt các vòng đời

| Đối tượng | Trạng thái/vòng đời | Ý nghĩa |
|---|---|---|
| `sub_plans` | Trạng thái kinh doanh của gói | Quản lý tình trạng tổng thể của gói; không đồng nhất với trạng thái duyệt của từng phiên bản. |
| `sub_plan_versions` | `draft` → `pending_approval` → `approved` → `published` → `retired`; nhánh `rejected` → `draft` | Trạng thái cấu hình, duyệt, công bố và ngừng sử dụng của từng phiên bản. |
| `sub_subscriptions` | Theo vòng đời hợp đồng và policy G0 | Không thuộc Approval State Machine. |

**Nguyên tắc:** Approval State Machine áp dụng cho từng `sub_plan_versions`, không áp dụng chung cho `sub_plans` hoặc hợp đồng. `published` không tự động bảo đảm phiên bản luôn được phép nhận đăng ký mới; việc tạo hợp đồng còn phải kiểm tra trạng thái gói và thời hạn hiệu lực theo yêu cầu nghiệp vụ.

## 3. Approval State Machine

### 3.1. Trạng thái chuẩn

Các trạng thái phiên bản phải dùng đúng chuỗi theo quy tắc kỹ thuật chung:

- `draft`
- `pending_approval`
- `approved`
- `published`
- `retired`
- `rejected` (sau đó quay về `draft` theo quy tắc chung)

Không dùng `submitted` làm giá trị trạng thái. Ở tầng database lưu chuỗi; giá trị hợp lệ được kiểm soát ở tầng ứng dụng bằng PHP Enum do Leader thống nhất. Không tạo database `ENUM`.

### 3.2. Sơ đồ chuyển trạng thái

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> pending_approval: Submit
    pending_approval --> approved: Approve
    pending_approval --> rejected: Reject (nếu được bật)
    rejected --> draft: Quay lại nháp
    approved --> published: Publish
    published --> retired: Ngừng bán / retire
```

`Reject` là hành động có trong lịch sử nghiệp vụ chung (bảng Approval lưu trình duyệt/phê duyệt/từ chối). Tuy nhiên, API Reject riêng chỉ triển khai khi phạm vi và cách xử lý sau Reject được Leader xác nhận. Trạng thái `rejected` và hướng quay về `draft` phải được giữ tương thích với quy tắc trang 13.

### 3.3. Ý nghĩa trạng thái

| Trạng thái | Ý nghĩa | Quy tắc thiết kế |
|---|---|---|
| `draft` | Phiên bản đang cấu hình, chưa trình duyệt. | Được chỉnh sửa bởi người có quyền `subscriptions.plans.manage`. Nếu thiếu điều kiện thu phí thì giữ ở trạng thái này. Không dùng để tạo hợp đồng mới. |
| `pending_approval` | Phiên bản đã được trình để người có quyền xem xét. | Nội dung được trình phải được xác định rõ theo version; không được dùng dữ liệu do client tự khai báo trạng thái để thay thế trạng thái trong database. |
| `approved` | Phiên bản đã được người có quyền phê duyệt. | Ghi nhận người và thời điểm phê duyệt theo schema phiên bản đã thống nhất; chưa đồng nghĩa đã công bố. |
| `published` | Phiên bản đã công bố. | Không ghi đè giá/nội dung đã công bố; thay đổi tạo phiên bản mới theo quy tắc versioning. |
| `retired` | Phiên bản đã ngừng sử dụng/ngừng bán. | Là trạng thái trong vòng đời do Leader quy định; thao tác ngừng bán thuộc quyền `subscriptions.plans.approve`. |
| `rejected` | Phiên bản bị từ chối. | Lưu `reason`; theo quy tắc chung, luồng xử lý quay về `draft`. Chi tiết cách thực hiện và có tạo version mới hay không cần theo quy tắc versioning tổng thể. |

## 4. State Transition Matrix

### 4.1. Ma trận chuyển trạng thái

| Trạng thái hiện tại | Hành động | Trạng thái tiếp theo | Điều kiện cần kiểm tra | Kết quả |
|---|---|---|---|---|
| `draft` | Submit | `pending_approval` | Phiên bản tồn tại; thuộc đúng gói; đang ở `draft`; dữ liệu cấu hình bắt buộc đầy đủ; điều kiện thu phí được khai báo/đáp ứng; thời hạn hiệu lực hợp lệ theo quy tắc đã chốt. | Cập nhật trạng thái và ghi lịch sử Submit. |
| `pending_approval` | Approve | `approved` | Phiên bản đang chờ duyệt; người thao tác có quyền `subscriptions.plans.approve`; phiên bản thuộc đúng gói. | Cập nhật trạng thái; ghi nhận người/thời điểm duyệt và lịch sử Approve. |
| `pending_approval` | Reject (nếu triển khai) | `rejected` | Chỉ bật khi Leader chốt chức năng Reject; người thao tác có quyền `subscriptions.plans.approve`; phải có lý do. | Cập nhật trạng thái và lưu `reason` cùng lịch sử Reject. |
| `rejected` | Quay lại nháp | `draft` | Theo đúng quy tắc versioning và policy do Leader thống nhất. | Trở về trạng thái Draft; không tự suy diễn cách sửa version hoặc tạo version mới. |
| `approved` | Publish | `published` | Phiên bản đã Approved; người thao tác có quyền `subscriptions.plans.approve`; thỏa điều kiện công bố và hiệu lực. | Cập nhật trạng thái và ghi lịch sử Publish. |
| `published` | Retire / ngừng bán | `retired` | Người thao tác có quyền `subscriptions.plans.approve`; thỏa điều kiện ngừng bán đã được thống nhất. | Cập nhật trạng thái và ghi lịch sử ngừng bán. |

### 4.2. Quy tắc chặn

- Không cho `draft` chuyển thẳng sang `approved` hoặc `published`.
- Không cho `pending_approval` chuyển sang `published` khi chưa Approve.
- Không cho Approve một phiên bản không ở `pending_approval`.
- Không cho sửa đè nội dung/giá của phiên bản đã `published`; thay đổi phải tuân thủ versioning.
- Không chấp nhận trạng thái do giao diện gửi lên làm căn cứ duy nhất; Backend phải đọc và kiểm tra trạng thái thực tế.
- Không ghi lịch sử nếu chuyển trạng thái thất bại; dữ liệu trạng thái và lịch sử phải nhất quán.
- Không cho phép một `idempotency_key` đã dùng tạo thêm hiệu ứng nghiệp vụ/lịch sử trùng.

### 4.3. Các quyết định còn mở

1. API Reject có nằm trong đợt triển khai hiện tại không? Nếu có, quy tắc quay về `draft` sẽ thực hiện trên cùng version hay tạo version mới theo versioning?
2. Có cho phép rút lại một phiên bản đang `pending_approval` không?
3. Khi Publish phiên bản đầu tiên, `sub_plans` có tự chuyển trạng thái kinh doanh hay không?
4. Có cho phép Publish trước ngày `effective_from` để chuẩn bị công bố theo lịch không? Khi nào phiên bản bắt đầu nhận hợp đồng mới?
5. Quy tắc phân tách nhiệm vụ: người Submit có bị cấm tự Approve cùng phiên bản không?

Các điểm trên chưa được tự suy diễn trong tài liệu này; cần áp dụng quyết định của Leader/API Contract chung.

## 5. Permission Matrix

### 5.1. Permission keys chính thức

Sử dụng đúng ba permission keys được Leader quy định; không tự tạo permission riêng cho từng hành động Approval:

| Permission key | Phạm vi |
|---|---|
| `subscriptions.plans.view` | Xem danh sách, chi tiết và lịch sử. |
| `subscriptions.plans.manage` | Tạo/sửa nháp, tạo phiên bản mới và trình duyệt (Submit). |
| `subscriptions.plans.approve` | Phê duyệt, từ chối, công bố và ngừng bán. |

### 5.2. Ma trận vai trò – quyền

| Tác nhân | View | Manage | Approve |
|---|---:|---:|---:|
| Nhân viên hợp đồng | Có | Có | Không theo nhiệm vụ thông thường. |
| Người duyệt/Kế toán | Có theo phạm vi công việc | Không mặc định | Có |
| Khách hàng | Không thuộc luồng quản trị Approval | Không | Không |

Việc gán permission cho tài khoản/role cụ thể phải tuân theo cơ chế phân quyền hiện có của ERP.Core và quyết định của Leader. Bảng trên mô tả quyền theo tác nhân nghiệp vụ, không thay thế cấu hình role/permission thực tế.

### 5.3. Nguyên tắc kiểm soát quyền

1. Kiểm tra quyền tại server trên mỗi request; ẩn nút giao diện không phải cơ chế bảo mật.
2. Không có quyền rõ ràng thì từ chối hành động.
3. Ngoài permission, phải kiểm tra module đang bật và phạm vi bản ghi/quyền sở hữu tại server.
4. Submit sử dụng `subscriptions.plans.manage`; Approve/Reject/Publish/Retire sử dụng `subscriptions.plans.approve`.
5. Không tự tạo `subscriptions.plan_version.submit`, `subscriptions.plan_version.approve`, `subscriptions.plan_version.reject` hoặc `subscriptions.plan_version.publish`, vì không khớp bộ permission keys chung.
6. Quy tắc người Submit không được tự Approve là đề xuất Separation of Duties; chỉ áp dụng khi Leader xác nhận.

## 6. ERD logic và cấu trúc dữ liệu Approval

### 6.1. Quan hệ logic

```mermaid
erDiagram
    SUB_PLANS ||--o{ SUB_PLAN_VERSIONS : has
    SUB_PLAN_VERSIONS ||--o{ SUB_PLAN_APPROVALS : has_history
    AUTH_ACCOUNTS ||--o{ SUB_PLAN_APPROVALS : performs

    SUB_PLANS {
        id PK
    }
    SUB_PLAN_VERSIONS {
        id PK
        plan_id FK
        status varchar
        approved_by FK
        approved_at timestamp
    }
    SUB_PLAN_APPROVALS {
        id PK
        plan_version_id FK
        action varchar
        from_status varchar
        to_status varchar
        actor_id FK
        idempotency_key varchar UK
        reason text
        created_at timestamp
    }
    AUTH_ACCOUNTS {
        id PK
    }
```

`AUTH_ACCOUNTS` là tên đại diện trong sơ đồ, không khẳng định tên bảng tài khoản thực tế. Khi triển khai phải dùng đúng bảng/khóa tài khoản hiện có. Kiểu dữ liệu PK/FK của `sub_plan_approvals.plan_version_id` phải khớp chính xác `sub_plan_versions.id`; không tự đoán kiểu khóa nếu migration/schema cha chưa được chốt.

### 6.2. Phân định trách nhiệm dữ liệu

| Thành phần | Trách nhiệm |
|---|---|
| `sub_plans` | Hồ sơ gói gốc; theo thiết kế tổng thể của Leader/Member 1. |
| `sub_plan_versions` | Phiên bản gói; Member 2 phụ trách thiết kế/migration/versioning. Approval cập nhật trạng thái và thông tin duyệt theo hợp đồng schema chung. |
| `sub_plan_entitlements` | Quyền lợi/giới hạn gắn với phiên bản; Member 2 phụ trách. |
| `sub_plan_approvals` | Lịch sử trình duyệt/phê duyệt/từ chối; Member 3 phụ trách. |
| `sub_audits` | Nhật ký truy vết hành động nhạy cảm theo thiết kế tổng thể. Cần tránh ghi trùng hoặc xung đột với lịch sử Approval; cách tích hợp theo chuẩn chung. |

### 6.3. Cấu trúc cột đề xuất cho `sub_plan_approvals`

| Cột | Kiểu logic | Null? | Ghi chú |
|---|---|---:|---|
| `id` | Khóa chính theo chuẩn ID của module | Không | Kiểu cụ thể phải thống nhất với schema dự án. |
| `plan_version_id` | FK cùng kiểu với `sub_plan_versions.id` | Không | Liên kết tới phiên bản cụ thể. |
| `action` | Chuỗi `VARCHAR` | Không | Ví dụ `submit`, `approve`, `reject`, `publish`, `retire`; giá trị hợp lệ kiểm soát ở PHP Enum/ứng dụng. |
| `from_status` | Chuỗi `VARCHAR` | Không | Trạng thái trước hành động. |
| `to_status` | Chuỗi `VARCHAR` | Không | Trạng thái sau hành động. |
| `actor_id` | FK theo khóa tài khoản thực tế | Không | Lấy từ người dùng đã xác thực ở server, không tin `actor_id` do client gửi. |
| `idempotency_key` | Chuỗi `VARCHAR` | Không | Bắt buộc có unique constraint theo quy tắc kỹ thuật chung. |
| `reason` | `TEXT` | Có thể | Lý do/ghi chú cho sự kiện; bắt buộc khi Reject nếu chức năng Reject được bật. |
| `created_at` | Timestamp | Không | Thời điểm ghi nhận sự kiện. |

Bảng này là lịch sử hành động gắn với `plan_version_id`. `idempotency_key` phải có unique constraint; không tự đổi thành một unique composite khác nếu chưa có quyết định chung. `reason` là tên trường theo quy tắc Leader; không dùng `comment` thay thế.

### 6.4. Thông tin duyệt trên `sub_plan_versions`

Theo nhiệm vụ thiết kế Approval, khi Approve cần lưu `approved_by` và `approved_at` cùng trạng thái phiên bản. Hai trường này thuộc dữ liệu phiên bản (`sub_plan_versions`), không phải thay thế lịch sử trong `sub_plan_approvals`:

- `status`: trạng thái hiện tại của phiên bản.
- `approved_by`: tài khoản thực hiện Approve.
- `approved_at`: thời điểm Approve.

Schema/migration của bảng `sub_plan_versions` do phần Version phụ trách; Member 3 phải dùng đúng tên bảng, kiểu khóa và quy ước FK chung khi tích hợp.

### 6.5. Index, FK và bảo toàn lịch sử

- FK: `plan_version_id` → `sub_plan_versions.id`.
- FK `actor_id` chỉ tạo sau khi xác định đúng bảng tài khoản và kiểu khóa thực tế; không giả định tên bảng `users`.
- Unique: `idempotency_key`.
- Index truy vấn lịch sử đề xuất: `(plan_version_id, created_at, id)`.
- Index theo người thực hiện đề xuất: `(actor_id, created_at)`.
- Không đặt unique `(plan_version_id, action)`, vì một phiên bản có thể có nhiều sự kiện cùng loại ở các lần xử lý hợp lệ.
- Không cascade delete lịch sử Approval khi xóa phiên bản/tài khoản; chính sách xóa/ẩn danh phải theo chuẩn lưu trữ và audit của ERP.Core.
- Lịch sử Approval được thiết kế theo hướng append-only trong luồng nghiệp vụ thông thường.

Các index ngoài unique `idempotency_key` là đề xuất tối ưu truy vấn, cần cân nhắc theo chuẩn đặt tên và giới hạn của các DBMS nhóm hỗ trợ.

### 6.6. Quy tắc Multi-DBMS

- Bắt buộc dùng tiền tố `sub_`; bảng Approval là `sub_plan_approvals`.
- Hỗ trợ MySQL, PostgreSQL và SQL Server; tránh SQL đặc thù một DBMS trong logic nghiệp vụ.
- Không dùng database `ENUM`; lưu trạng thái/hành động bằng chuỗi và kiểm soát giá trị hợp lệ ở tầng ứng dụng bằng PHP Enum theo chuẩn Leader.
- PK/FK phải tương thích chính xác về kiểu dữ liệu.
- Migration đặt tại `Modules/Subscriptions/Database/Migrations/`.
- Giữ nguyên route mẫu `ExampleRoutes::register('Subscriptions', 'subscriptions')` trong `Modules/Subscriptions/Routes/web.php`; không làm hỏng `/modules/subscriptions/examples` và `tests/Training/verify.php`.

## 7. API liên quan Approval

### 7.1. Prefix và middleware

Theo `CUSTOMIZATION.md` của Leader, route nghiệp vụ nằm dưới prefix `/modules/subscriptions/*` và phải tuân theo middleware chung:

- `web`
- `module.active:Subscriptions`
- `auth`
- `can:access Subscriptions`

Ngoài lớp bảo vệ module, từng hành động phải kiểm tra permission nghiệp vụ tương ứng (`subscriptions.plans.manage` hoặc `subscriptions.plans.approve`) tại server. Không xóa hoặc thay thế dòng `ExampleRoutes::register('Subscriptions', 'subscriptions')`.

### 7.2. Endpoint dự kiến

Các đường dẫn dưới đây là hình dạng đề xuất để minh họa việc dùng đúng prefix; tên route và request/response cuối cùng phải theo API Contract chung của Leader:

| Method | Endpoint dự kiến | Permission | Chuyển trạng thái |
|---|---|---|---|
| POST | `/modules/subscriptions/plans/{plan}/versions/{version}/submit` | `subscriptions.plans.manage` | `draft` → `pending_approval` |
| POST | `/modules/subscriptions/plans/{plan}/versions/{version}/approve` | `subscriptions.plans.approve` | `pending_approval` → `approved` |
| POST | `/modules/subscriptions/plans/{plan}/versions/{version}/publish` | `subscriptions.plans.approve` | `approved` → `published` |
| POST | `/modules/subscriptions/plans/{plan}/versions/{version}/reject` (nếu được bật) | `subscriptions.plans.approve` | `pending_approval` → `rejected` |

Trong mọi endpoint, Backend phải xác minh version thuộc đúng plan trong URL. Endpoint Reject/Retire chỉ triển khai theo phạm vi được Leader chốt; Ngày 2 tập trung Submit/Approve cơ bản.

### 7.3. Mã phản hồi

Theo quy ước trong `CUSTOMIZATION.md`:

| HTTP | Trường hợp |
|---|---|
| `403` | Thiếu quyền hoặc sai phạm vi/chủ sở hữu bản ghi. |
| `404` | Module bị tắt; tài nguyên không tồn tại cũng phải được xử lý nhất quán theo API Contract. |
| `409` | Xung đột revision/trạng thái hoặc cập nhật đồng thời. |
| `422` | Validation hoặc idempotency không hợp lệ. |

Request/response schema chi tiết và cách trả lỗi phải thống nhất với API Contract chung; không tự tạo format riêng cho Approval.

## 8. Transaction, đồng thời và idempotency

Mỗi chuyển trạng thái thành công phải bảo đảm trạng thái phiên bản và lịch sử Approval nhất quán. Khi hoàn thiện workflow, cập nhật `sub_plan_versions` và thêm bản ghi `sub_plan_approvals` trong cùng một database transaction; nếu một bước thất bại thì rollback toàn bộ.

Luồng xử lý thiết kế:

1. Xác thực request và permission ở server.
2. Bắt đầu transaction; đọc phiên bản theo cơ chế bảo vệ cập nhật đồng thời phù hợp với Laravel và các DBMS hỗ trợ.
3. Xác minh `plan` – `version`, trạng thái hiện tại và điều kiện nghiệp vụ.
4. Kiểm tra `idempotency_key`; không tạo hiệu ứng/lịch sử trùng.
5. Cập nhật trạng thái phiên bản; nếu Approve thì ghi `approved_by`, `approved_at`.
6. Thêm bản ghi `sub_plan_approvals` với `plan_version_id`, action, trạng thái trước/sau, actor, `idempotency_key` và `reason`.
7. Commit; nếu lỗi thì rollback.

Theo phân công, Ngày 2 xây dựng API Submit/Approve cơ bản; Ngày 3 hoàn thiện transaction, kiểm tra quyền và các ràng buộc workflow. Không coi phần mô tả thiết kế này là bằng chứng rằng các chức năng đã được triển khai.

## 9. Kiểm thử chấp nhận cho Approval

| ID | Tình huống | Kết quả mong đợi |
|---|---|---|
| AP-01 | Submit phiên bản `draft` đủ dữ liệu/điều kiện | Chuyển `pending_approval`; có lịch sử Submit và idempotency key. |
| AP-02 | Submit phiên bản thiếu dữ liệu/điều kiện thu phí | Bị validation chặn; vẫn `draft`. |
| AP-03 | Người không có `subscriptions.plans.approve` gọi Approve | Bị từ chối `403`; trạng thái/lịch sử không đổi. |
| AP-04 | Người có quyền Approve phiên bản `pending_approval` hợp lệ | Chuyển `approved`; lưu `approved_by`, `approved_at` và lịch sử. |
| AP-05 | Approve phiên bản đang `draft` | Bị chặn do sai trạng thái; không đổi dữ liệu. |
| AP-06 | Publish phiên bản chưa `approved` | Bị chặn; không đổi dữ liệu. |
| AP-07 | Publish phiên bản `approved` đủ điều kiện | Chuyển `published`; có lịch sử Publish. |
| AP-08 | Gửi lại cùng một idempotency key | Không tạo thêm hiệu ứng nghiệp vụ/lịch sử trùng. |
| AP-09 | Hai request đồng thời chuyển cùng một phiên bản | Không ghi đè trạng thái; request xung đột được xử lý theo `409`/API Contract. |
| AP-10 | `version` không thuộc `plan` trên URL | Bị từ chối; không thay đổi dữ liệu. |
| AP-11 | Sửa trực tiếp phiên bản đã `published` | Bị chặn; thay đổi phải theo versioning. |
| AP-12 | Reject (nếu được triển khai) không có `reason` | Validation từ chối; không chuyển trạng thái. |

AP-01 đến AP-07 bao phủ luồng chính; AP-08 đến AP-12 là kiểm thử bổ sung cho idempotency, toàn vẹn dữ liệu và nhánh Reject.

## 10. Các quyết định còn cần Leader xác nhận

| # | Vấn đề | Nội dung cần xác nhận |
|---:|---|---|
| 1 | Reject/resubmit | Reject có được bật trong đợt này không; khi quay về `draft` thì sửa cùng version hay tạo version mới? |
| 2 | Withdraw/Recall | Có cho phép rút lại phiên bản đang `pending_approval` không? |
| 3 | Separation of Duties | Người Submit có bị cấm tự Approve cùng phiên bản không? |
| 4 | Publish và trạng thái gói | Publish phiên bản đầu tiên có làm `sub_plans` chuyển trạng thái kinh doanh không? |
| 5 | Hiệu lực | Có cho phép Publish trước `effective_from` không; thời điểm nào bắt đầu nhận đăng ký mới? |
| 6 | Tài khoản và actor FK | Tên bảng tài khoản/kiểu khóa thực tế nào được dùng cho `actor_id` và `approved_by`? |
| 7 | API Contract | Endpoint, tên route, request/response và format lỗi cuối cùng theo hợp đồng nào? |
| 8 | Idempotency | Quy tắc tái sử dụng key, phạm vi key và phản hồi khi key trùng payload khác được định nghĩa thế nào trong chuẩn chung? |

Các nội dung đã được quy định tại trang 13 – tên bảng, `plan_version_id`, `idempotency_key` unique, `reason`, trạng thái chuẩn, ba permission keys, route prefix/middleware và việc giữ `ExampleRoutes` – không đặt lại thành câu hỏi cần Leader chốt.

## 11. Bàn giao và phối hợp

### 11.1. Member 3 bàn giao

- Approval State Machine và ý nghĩa từng trạng thái theo bộ trạng thái chung.
- State Transition Matrix, điều kiện hợp lệ và trường hợp bị chặn.
- Permission Matrix dùng đúng ba permission keys chung.
- ERD logic và schema đề xuất của `sub_plan_approvals`.
- Danh sách vấn đề còn mở cần Leader quyết định.

### 11.2. Phối hợp

- **Leader:** quản lý `CUSTOMIZATION.md`, PHP Enum, ERD/API Contract và các policy chung; review các điểm còn mở.
- **Member 1/2:** bảo đảm phần Plan/Version triển khai theo tên bảng và quy tắc trang 13. Approval dùng đúng `sub_plans` và `sub_plan_versions`; nếu nhánh thành viên có tài liệu/tên bảng khác thì phải đồng bộ theo quy tắc chung trước khi tích hợp.
- **Member 4:** sử dụng trạng thái và hành động đã thống nhất để thiết kế thao tác giao diện; không tự đổi tên trạng thái/permission.

### 11.3. Git và tài liệu

- Làm việc trên fork cá nhân, nhánh `feat/subscriptions-approval` được tạo từ `upstream/main`.
- Commit/push lên `origin`, không push trực tiếp vào `upstream/main`.
- Khi hoàn thành theo mốc nhóm, mở PR về repo gốc, ghi mã `SUB-FR-01 / SUB-MF-01 / SUB-AC-01` và kết quả test; chỉ Leader review và squash merge.
- Không commit `.env`, secret hoặc dữ liệu PII.
- `APPROVAL_DESIGN.md` là tài liệu đóng góp của Member 3, không thay thế `Modules/Subscriptions/CUSTOMIZATION.md` do Leader quản lý.

## 12. Tài liệu tham chiếu

1. `LTW_Group_Chien(3).pdf`, trang 3–4: phân công Day 1/Day 2/Day 3 và nhiệm vụ Member 3.
2. `LTW_Group_Chien(3).pdf`, trang 13: quy tắc kỹ thuật trước khi làm – tên bảng, trạng thái, permission keys, route/middleware, Examples và quy trình Git.
3. `Modules/Subscriptions/REQUIREMENTS.md`: `SUB-FR-01`, `SUB-MF-01`, `SUB-AC-01`, tác nhân, vòng đời và yêu cầu toàn vẹn.
4. `Modules/Subscriptions/CUSTOMIZATION.md`: phạm vi triển khai, route prefix/middleware, mã lỗi, Multi-DBMS và hồ sơ custom do Leader quản lý.
5. `CUSTOMIZATION_GUIDE.md`: kiến trúc module, quy tắc customization, migration, authorization và Git.
6. Laravel 13 – [Database](https://laravel.com/docs/13.x/database), [Authorization](https://laravel.com/docs/13.x/authorization).
7. OWASP – [Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).

---

**Ghi chú:** Phiên bản 0.2 đã căn chỉnh tên bảng, trạng thái, permission keys, route prefix và các trường bắt buộc theo quy tắc kỹ thuật trước khi làm của Leader. Các chi tiết được ghi là “đề xuất” hoặc “còn mở” vẫn chưa phải policy/API Contract đã được phê duyệt. Tài liệu này chưa đại diện cho migration hoặc API đã triển khai.
