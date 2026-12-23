# Approval Design – Subscriptions

> **Trạng thái:** Draft – gửi Leader review, chưa phải thiết kế được phê duyệt
> **Phiên bản:** 0.1
> **Ngày:** 23/12/2026
> **Người phụ trách:** Ngân (Member 3) – Backend Approval
> **Phạm vi:** `plan_approvals`, Approval State Machine, ma trận chuyển trạng thái và phân quyền duyệt.

## 1. Mục đích và phạm vi

Tài liệu này mô tả thiết kế nghiệp vụ và dữ liệu cho chức năng quản lý phê duyệt, công bố **theo từng phiên bản gói (`plan_version`)** trong phân hệ Subscriptions. Đây là phần đóng góp thiết kế của Member 3 để Leader review, thống nhất với thiết kế tổng thể và đưa vào hồ sơ `Modules/Subscriptions/CUSTOMIZATION.md` khi phù hợp.

### 1.1. Căn cứ yêu cầu

- `SUB-FR-01`: gói dịch vụ định kỳ có phiên bản và thời điểm áp dụng.
- `SUB-MF-01`: nhân viên hợp đồng cấu hình gói; người duyệt tham gia duyệt phiên bản; sau đó công bố để lập hợp đồng mới. Thiếu điều kiện thu phí thì giữ nháp; thay giá phải tạo phiên bản mới, không âm thầm thay đổi hợp đồng cũ.
- `SUB-AC-01`: hợp đồng hiện hành giữ đúng điều khoản đã chốt.
- Nhiệm vụ Member 3: thiết kế `plan_approvals`, ma trận chuyển trạng thái và phân quyền; triển khai luồng Submit/Approve/Reject (nếu có)/Publish gắn với `plan_versions`; kiểm tra điều kiện Submit, quyền Approve, lưu `approved_by`, `approved_at`, ghi chú duyệt; chỉ cho Publish phiên bản đã Approved; dùng transaction.

### 1.2. Ngoài phạm vi tài liệu này

- Thiết kế chi tiết `plans`, `plan_versions` và `plan_entitlements` thuộc Member 1/Member 2; tài liệu này chỉ nêu các trường trên `plan_versions` cần phối hợp.
- Các trạng thái hợp đồng như Grace, Paused, Expired, Cancelled và các quy tắc billing/proration không thuộc Approval State Machine.
- Tài liệu này không thay thế `REQUIREMENTS.md`, G0 hoặc `CUSTOMIZATION.md` do Leader tổng hợp.
- Chưa viết migration, model, controller, service hoặc repository; đây là deliverable thiết kế Day 1.

## 2. Phân biệt các vòng đời

Cần tách riêng trạng thái của gói, phiên bản gói và hợp đồng:

| Đối tượng | Vòng đời theo tài liệu nghiệp vụ | Ý nghĩa |
|---|---|---|
| `plans` | `draft` → `effective` → `stopped` | Trạng thái kinh doanh của gói dịch vụ. |
| `plan_versions` | `draft` → `submitted` → `approved` → `published` | Trạng thái cấu hình/phê duyệt/công bố của từng phiên bản. |
| `subscriptions` | Draft → Chờ xác nhận → Hoạt động → Tạm dừng/Kết thúc; G0 có bổ sung Grace/Hết hạn | Vòng đời hợp đồng của khách hàng. |

**Nguyên tắc:** `Grace`, `Paused`, `Churn`, `Expired` không phải trạng thái của Approval. `Published` cũng không tự động có nghĩa là phiên bản luôn đủ điều kiện nhận đăng ký mới; việc tạo hợp đồng còn phải kiểm tra trạng thái gói và khoảng hiệu lực của phiên bản.

## 3. Approval State Machine

### 3.1. Đối tượng quản lý

State Machine áp dụng cho một bản ghi `plan_versions`, không áp dụng chung cho toàn bộ `plans`. Mỗi phiên bản có trạng thái riêng và lịch sử hành động riêng.

### 3.2. Luồng chính

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Submitted: Submit
    Submitted --> Approved: Approve
    Approved --> Published: Publish
    %% Optional branch; enable only after Leader confirms Reject policy.
    Submitted --> Rejected: Reject (optional)
```

Luồng chính bắt buộc theo phạm vi công việc là:

`draft` → `submitted` → `approved` → `published`

Nhánh `rejected` chỉ là phương án tùy chọn vì nhiệm vụ Member 3 ghi “từ chối (nếu có)”. Không triển khai nhánh này trước khi Leader chốt chính sách Reject và xử lý gửi duyệt lại.

### 3.3. Ý nghĩa và quy tắc từng trạng thái

| Trạng thái | Ý nghĩa | Quy tắc đề xuất |
|---|---|---|
| `draft` | Phiên bản đang cấu hình, chưa trình duyệt. | Được chỉnh sửa bởi người có quyền phù hợp. Nếu thiếu điều kiện thu phí thì giữ ở trạng thái này. Không được dùng để tạo hợp đồng mới. |
| `submitted` | Phiên bản đã gửi để người có quyền xem xét. | Nội dung được trình cần ổn định trong suốt quá trình xem xét. Đề xuất chặn sửa trực tiếp nội dung sau Submit; quy trình rút lại/sửa/gửi lại cần Leader chốt. |
| `approved` | Phiên bản đã được người có quyền phê duyệt. | Ghi `approved_by`, `approved_at` và ghi chú duyệt. Chưa đồng nghĩa đã công bố. Không sửa đè nội dung đã duyệt. |
| `published` | Phiên bản đã được công bố. | Không sửa giá/nội dung đã công bố; thay đổi tạo phiên bản mới theo quy tắc versioning. Chỉ nhận đăng ký mới khi thỏa điều kiện hiệu lực và trạng thái kinh doanh của gói. |
| `rejected` | Phiên bản bị từ chối. | Chỉ bật nếu Leader phê duyệt chức năng Reject; phải lưu lý do. Cách sửa và gửi duyệt lại chưa được quy định, cần chốt riêng. |

**Lưu ý:** Quy tắc “khóa chỉnh sửa từ Submitted” là đề xuất kiểm soát tính nhất quán nội dung, không phải câu chữ đã được quy định rõ trong yêu cầu. Leader cần xác nhận trước khi hiện thực.

## 4. State Transition Matrix

### 4.1. Ma trận chuyển trạng thái

| Trạng thái hiện tại | Hành động | Trạng thái tiếp theo | Điều kiện nghiệp vụ cần kiểm tra | Kết quả thành công |
|---|---|---|---|---|
| `draft` | Submit | `submitted` | Phiên bản thuộc đúng gói; đang Draft; dữ liệu cấu hình bắt buộc đã đầy đủ; điều kiện thu phí đã được khai báo/đáp ứng; thông tin hiệu lực hợp lệ theo quy tắc được chốt. | Cập nhật status và ghi lịch sử Submit. |
| `submitted` | Approve | `approved` | Đang Submitted; người thao tác có quyền Approve; dữ liệu được duyệt là đúng phiên bản/nội dung đã trình; thỏa quy tắc phân tách người trình và người duyệt nếu được Leader thông qua. | Cập nhật status, `approved_by`, `approved_at`; ghi ghi chú và lịch sử Approve. |
| `approved` | Publish | `published` | Đang Approved; người thao tác có quyền Publish; gói không ở trạng thái bị chặn công bố; phiên bản đáp ứng quy tắc validity đã chốt. | Cập nhật status và ghi lịch sử Publish. |
| `submitted` | Reject (tùy chọn) | `rejected` | Chỉ khi chức năng Reject được duyệt; người thao tác có quyền Reject; lý do từ chối bắt buộc. | Cập nhật status và ghi lý do/lịch sử Reject. |

### 4.2. Quy tắc chặn chuyển trạng thái

- Không cho `draft` chuyển thẳng sang `approved` hoặc `published`.
- Không cho `submitted` chuyển sang `published` khi chưa được Approve.
- Không cho `approved` được Submit hoặc Approve lại.
- Không cho `published` sửa đè nội dung/giá; thay đổi phải tạo phiên bản mới.
- Không cho thực hiện một chuyển trạng thái nếu trạng thái thực tế trong database đã khác trạng thái được kỳ vọng.
- Không dựa vào trạng thái do giao diện gửi lên; Backend phải đọc và kiểm tra trạng thái thật.

### 4.3. Các điểm cần Leader xác nhận

1. Có cho phép rút lại một phiên bản đã Submitted không?
2. Khi Reject, phiên bản có được trả về Draft để sửa hay phải tạo phiên bản mới? Nếu tạo mới, quy tắc tăng version và liên kết bản bị từ chối do Member 2/Leader xác nhận.
3. Khi Publish phiên bản đầu tiên, `plans.status` có tự chuyển từ `draft` sang `effective` không? Nếu gói đã `stopped`, có cấm Publish tuyệt đối hay có quy trình tái kích hoạt riêng?
4. Có cho phép Publish trước ngày `valid_from` để chuẩn bị công bố theo lịch không? Phiên bản tương lai có được tạo hợp đồng trước ngày hiệu lực hay không?

**Đề xuất tạm thời:** không tự đồng bộ `plans.status` khi chưa có quyết định của Leader và Member 1. Có thể xem xét phương án: lần Publish đầu tiên chuyển gói Draft sang Effective trong cùng transaction; gói Stopped bị chặn; gói Effective giữ nguyên. Đây chỉ là phương án để review, không phải quy tắc đã chốt.

## 5. Permission Matrix

### 5.1. Permission đề xuất

| Permission key đề xuất | Hành động | Đối tượng kiểm tra |
|---|---|---|
| `subscriptions.plan_version.submit` | Trình duyệt phiên bản | `plan_version` |
| `subscriptions.plan_version.approve` | Phê duyệt phiên bản | `plan_version` |
| `subscriptions.plan_version.reject` | Từ chối phiên bản (nếu triển khai) | `plan_version` |
| `subscriptions.plan_version.publish` | Công bố phiên bản | `plan_version` |

Tên permission trên là đề xuất đặt tên, cần Leader đối chiếu quy ước permission và cơ chế cấp quyền hiện có của ERP.Core trước khi tạo seeder hoặc middleware.

### 5.2. Ma trận vai trò – quyền đề xuất

| Tác nhân/nhóm vai trò | Submit | Approve | Reject | Publish |
|---|---:|---:|---:|---:|
| Nhân viên hợp đồng | Có – theo nhiệm vụ thiết lập gói | Không mặc định | Không | Không mặc định |
| Người duyệt/Kế toán | Không mặc định | Có – theo vai trò duyệt trong yêu cầu | Có nếu Reject được bật | Chưa xác định |
| Người được Leader giao quyền công bố | Không mặc định | Không mặc định | Không mặc định | Có |
| Khách hàng | Không | Không | Không | Không |

Giải thích:
- Yêu cầu nghiệp vụ xác định Nhân viên hợp đồng và Người duyệt là tác nhân chính của SUB-MF-01; chưa chỉ rõ vai trò Publish.
- “Người được Leader giao quyền công bố” là nhóm quyền kỹ thuật đề xuất, không phải tác nhân nghiệp vụ đã được tài liệu xác nhận.
- Khách hàng có quyền xem/yêu cầu thay đổi hợp đồng của mình, không thuộc luồng thiết lập và công bố gói SUB-MF-01.

### 5.3. Nguyên tắc kiểm soát quyền

1. **Server-side authorization:** kiểm tra quyền ở Backend trên mọi request; không dùng việc ẩn nút/giao diện làm cơ chế bảo vệ.
2. **Least privilege:** mỗi người dùng chỉ được cấp permission cần thiết.
3. **Deny by default:** không có permission rõ ràng thì từ chối hành động.
4. **Separation of duties – đề xuất:** người Submit không tự Approve chính phiên bản mình đã trình. Cần Leader xác nhận đây có phải quy tắc chính thức hay không.
5. **Module và record scope:** ngoài permission hành động, phải kiểm tra module đang bật và phạm vi hồ sơ/đơn vị mà người dùng được phép thao tác, theo chuẩn ERP.Core.
6. **Publish permission riêng:** không mặc định quyền Approve bao gồm quyền Publish.

## 6. ERD logic và quyền sở hữu dữ liệu

### 6.1. Quan hệ đề xuất

```mermaid
erDiagram
    PLANS ||--o{ PLAN_VERSIONS : has
    PLAN_VERSIONS ||--o{ PLAN_APPROVALS : has_history
    AUTH_USERS ||--o{ PLAN_APPROVALS : performs

    PLANS {
        bigint id PK
    }
    PLAN_VERSIONS {
        bigint id PK
        bigint plan_id FK
        varchar status
        bigint approved_by FK
        timestamp approved_at
    }
    PLAN_APPROVALS {
        bigint id PK
        bigint plan_version_id FK
        varchar action
        varchar from_status
        varchar to_status
        bigint actor_id FK
        text comment
        timestamp created_at
    }
    AUTH_USERS {
        bigint id PK
    }
```

`AUTH_USERS` chỉ là tên đại diện trong sơ đồ. Phải thay bằng bảng tài khoản thực tế và dùng đúng kiểu khóa chính của project sau khi kiểm tra mã nguồn/schema.

### 6.2. Phân định quyền sở hữu với Member 2

| Thành phần | Member 2 – PlanVersion | Member 3 – Approval |
|---|---|---|
| Bảng `plan_versions` | Chủ trì thiết kế bảng/migration và versioning | Cung cấp yêu cầu trạng thái, thông tin duyệt và phối hợp cập nhật |
| Bảng `plan_entitlements` | Chủ trì | Không phụ trách |
| Bảng `plan_approvals` | Phối hợp quan hệ khóa ngoại | Chủ trì thiết kế |
| Quy tắc chuyển `plan_versions.status` | Phối hợp schema | Chủ trì nghiệp vụ Approval |
| `approved_by`, `approved_at` | Bố trí cột trong schema `plan_versions` sau thống nhất | Yêu cầu nghiệp vụ và logic cập nhật |

### 6.3. Cấu trúc cột đề xuất cho `plan_approvals`

| Cột | Kiểu logic đề xuất | Null? | Ghi chú |
|---|---|---:|---|
| `id` | Khóa chính kiểu tương thích với chuẩn ID của module | Không | Không tự chốt unsigned/signed trước khi đối chiếu schema hiện tại. |
| `plan_version_id` | Khóa ngoại cùng kiểu với `plan_versions.id` | Không | Liên kết tới phiên bản cụ thể. |
| `action` | `VARCHAR(20)` | Không | `submit`, `approve`, `publish`; thêm `reject` nếu được duyệt. |
| `from_status` | `VARCHAR(20)` | Không | Trạng thái trước hành động. |
| `to_status` | `VARCHAR(20)` | Không | Trạng thái sau hành động. |
| `actor_id` | Khóa ngoại cùng kiểu với ID bảng tài khoản thực tế | Không | Lấy từ user đã xác thực ở server, không tin `actor_id` do client gửi. |
| `comment` | `TEXT` | Có | Ghi chú; nếu có Reject thì lý do phải bắt buộc. |
| `created_at` | Timestamp theo chuẩn module | Không | Thời điểm hành động được ghi nhận. |

**Không đề xuất** thêm `plan_id` vào `plan_approvals` vì có thể truy ngược qua `plan_version_id` → `plan_versions.plan_id`, tránh lưu trùng quan hệ. Không thêm `approved_by` vào `plan_approvals` vì `actor_id` của bản ghi `action = approve` đã xác định người duyệt.

### 6.4. Cột phối hợp trên `plan_versions`

Theo nhiệm vụ Member 3, khi Approve cần lưu:

- `status`: trạng thái hiện tại của phiên bản (`draft`, `submitted`, `approved`, `published`; `rejected` nếu được bật).
- `approved_by`: người thực hiện phê duyệt.
- `approved_at`: thời điểm phê duyệt.

Đề xuất đặt `approved_by` và `approved_at` trên `plan_versions` để truy xuất thông tin duyệt hiện tại; đồng thời lưu từng sự kiện trong `plan_approvals` để giữ lịch sử. Member 2 cần xem xét và đưa các cột này vào thiết kế `plan_versions` nếu Leader thống nhất phương án.

### 6.5. Index, khóa ngoại và bảo toàn lịch sử

- Foreign key: `plan_version_id` → `plan_versions.id`.
- Foreign key: `actor_id` → khóa chính bảng tài khoản thực tế.
- Index đề xuất: `(plan_version_id, created_at, id)` để truy vấn lịch sử theo phiên bản và thứ tự thời gian.
- Index tùy nhu cầu: `(actor_id, created_at)` để truy vấn thao tác theo người thực hiện.
- Không đặt unique `(plan_version_id, action)` vì một phiên bản có thể có nhiều sự kiện cùng loại nếu quy trình sau này cho phép; chống lặp cần được xử lý ở tầng nghiệp vụ/idempotency.
- Không dùng cascade delete để xóa lịch sử khi xóa phiên bản hoặc tài khoản. Cần thống nhất chính sách restrict/soft delete/ẩn danh theo quy ước dữ liệu của ERP.Core.
- Bảng lịch sử nên append-only: ứng dụng chỉ thêm bản ghi, không cập nhật/xóa bản ghi lịch sử trong luồng nghiệp vụ thông thường.
- Có thể chỉ dùng `created_at` nếu bảng thực sự bất biến; cách cấu hình Eloquent timestamps cần được xử lý nhất quán khi triển khai.

### 6.6. Quy tắc Multi-DBMS

- Không dùng database `ENUM`; lưu trạng thái/hành động bằng chuỗi `VARCHAR` và kiểm soát giá trị hợp lệ ở tầng ứng dụng bằng PHP Enum do Leader thống nhất.
- ID/FK phải khớp chính xác kiểu khóa của bảng được tham chiếu.
- Tránh SQL đặc thù MySQL/PostgreSQL/SQL Server trong nghiệp vụ.
- Đặt tên index/foreign key rõ ràng và dưới 64 ký tự theo yêu cầu dự án.
- Migration của module đặt trong `Modules/Subscriptions/Database/Migrations/` theo cấu trúc dự án.

## 7. API liên quan Approval

Các endpoint dự kiến được giao trong tài liệu phân công:

| Method | Endpoint | Permission | Điều kiện trạng thái |
|---|---|---|---|
| POST | `/api/plans/{id}/versions/{versionId}/submit` | `subscriptions.plan_version.submit` | `draft` → `submitted` |
| POST | `/api/plans/{id}/versions/{versionId}/approve` | `subscriptions.plan_version.approve` | `submitted` → `approved` |
| POST | `/api/plans/{id}/versions/{versionId}/publish` | `subscriptions.plan_version.publish` | `approved` → `published` |
| POST | `/api/plans/{id}/versions/{versionId}/reject` (nếu được duyệt) | `subscriptions.plan_version.reject` | `submitted` → `rejected` |

Với mọi endpoint, Backend phải xác minh `versionId` thực sự thuộc `plan id` trong URL. Request/response schema chi tiết, tên route, middleware và phương án Blade SSR/API routes thuộc API Contract tổng thể do Leader chốt.

### 7.1. HTTP status đề xuất

| HTTP | Trường hợp |
|---|---|
| `401` | Chưa xác thực người dùng. |
| `403` | Đã xác thực nhưng không có permission/phạm vi truy cập phù hợp. |
| `404` | Không tìm thấy plan/version hoặc version không thuộc plan được chỉ định. |
| `409` | Trạng thái hiện tại không cho phép chuyển tiếp hoặc có xung đột đồng thời. |
| `422` | Dữ liệu cấu hình/điều kiện nghiệp vụ không hợp lệ hoặc chưa đầy đủ. |

Mã lỗi cụ thể phải được Leader thống nhất trong API Contract; bảng trên là đề xuất cho thiết kế.

## 8. Transaction, đồng thời và idempotency

Mỗi chuyển trạng thái thành công phải cập nhật `plan_versions` và thêm bản ghi `plan_approvals` trong **cùng một database transaction**. Nếu bất kỳ bước nào thất bại, rollback toàn bộ.

Luồng xử lý đề xuất:

1. Xác thực request và permission.
2. Bắt đầu transaction; đọc bản ghi phiên bản theo cách bảo vệ khỏi cập nhật đồng thời (ví dụ row lock hoặc cơ chế kiểm tra revision phù hợp với project).
3. Xác minh cặp `plan_id` – `versionId`, trạng thái hiện tại và điều kiện nghiệp vụ.
4. Cập nhật `plan_versions.status`; nếu Approve thì cập nhật `approved_by`, `approved_at`.
5. Thêm một bản ghi `plan_approvals` với action, trạng thái trước/sau, actor và comment.
6. Commit; nếu lỗi thì rollback.

Yêu cầu Subscriptions có đề cập kiểm tra hai người xử lý cùng hồ sơ, lỗi giữa các bước, idempotency và audit. Do đó:

- Không dựa vào trạng thái cũ từ giao diện.
- Request gửi lại không được tạo thêm hiệu ứng nghiệp vụ/lịch sử trùng.
- Nếu trạng thái đã đổi bởi request khác, trả xung đột thay vì ghi đè.
- Cách dùng idempotency key/revision phải theo chuẩn chung và code mẫu đang có của ERP.Core; không tự thêm cột hoặc cơ chế riêng trước khi kiểm tra implementation hiện hữu.

## 9. Kiểm thử chấp nhận cho Approval

| ID | Tình huống | Kết quả mong đợi |
|---|---|---|
| AP-01 | Submit phiên bản Draft đủ dữ liệu/điều kiện thu phí | Chuyển Submitted; có lịch sử Submit. |
| AP-02 | Submit phiên bản thiếu dữ liệu hoặc điều kiện thu phí | Bị chặn; vẫn Draft; phản hồi lỗi validation phù hợp. |
| AP-03 | Người không có quyền gọi Approve | Bị từ chối `403`; trạng thái và lịch sử không đổi. |
| AP-04 | Người có quyền Approve phiên bản Submitted hợp lệ | Chuyển Approved; lưu `approved_by`, `approved_at` và lịch sử Approve. |
| AP-05 | Approve phiên bản đang Draft | Bị chặn do sai trạng thái; không đổi dữ liệu. |
| AP-06 | Publish phiên bản chưa Approved | Bị chặn; không đổi dữ liệu. |
| AP-07 | Publish phiên bản Approved hợp lệ | Chuyển Published; có lịch sử Publish. |
| AP-08 | Hai request đồng thời cùng chuyển một phiên bản | Chỉ một chuyển đổi hợp lệ; request còn lại nhận xung đột; không có lịch sử trùng. |
| AP-09 | Lỗi xảy ra sau khi cập nhật status nhưng trước khi ghi history | Transaction rollback; status và history không lệch nhau. |
| AP-10 | Gọi endpoint với `versionId` không thuộc `{id}` | Bị từ chối; không thay đổi dữ liệu. |
| AP-11 | Sửa nội dung phiên bản đã Published | Bị chặn; tạo phiên bản mới theo versioning. |
| AP-12 | Reject (nếu triển khai) không có lý do | Bị validation từ chối; không chuyển trạng thái. |

Các test AP-01 đến AP-07 bám sát những trường hợp tự kiểm thử được giao cho Member 3; AP-08 đến AP-12 là đề xuất kiểm thử bổ sung để bao phủ tính toàn vẹn, phạm vi bản ghi và nhánh Reject.

## 10. Các quyết định cần Leader review

| # | Vấn đề | Đề xuất của Member 3 | Cần xác nhận |
|---:|---|---|---|
| 1 | Permission Publish | Tách riêng khỏi Approve; Leader phân công role được cấp | Vai trò/nhóm nào được Publish? |
| 2 | Tự phê duyệt | Người Submit không tự Approve cùng phiên bản | Có áp dụng Separation of Duties không? |
| 3 | Reject | Có thể triển khai nhánh Submitted → Rejected; bắt buộc lý do | Sprint này có làm Reject không? |
| 4 | Gửi lại sau Reject | Chưa tự quyết định; cần chốt trả về Draft hay tạo phiên bản mới | Quy tắc sửa và submit lại? |
| 5 | Sửa sau Submit | Đề xuất khóa nội dung trong lúc chờ duyệt | Có cần Withdraw/Recall không? |
| 6 | Publish và `plans.status` | Không tự đồng bộ trước khi có quyết định; phương án đề xuất nêu tại mục 4.3 | Publish có tự chuyển Plan Draft → Effective không? |
| 7 | Validity | Kiểm tra `valid_from`, `valid_to`; quy tắc publish trước ngày hiệu lực cần chốt | Có hỗ trợ công bố trước ngày hiệu lực không? |
| 8 | Vị trí `approved_by`, `approved_at` | Đặt trên `plan_versions`, history vẫn ghi actor/time | Member 2/Leader xác nhận schema và nguồn dữ liệu chuẩn. |
| 9 | Account FK | Dùng bảng và kiểu khóa tài khoản thực tế | Tên bảng/key chính thức nào? |
| 10 | Idempotency/revision | Dùng cơ chế chung hiện có của ERP.Core | Tên trường/header/cách áp dụng nào là chuẩn? |

Các đề xuất trong tài liệu này không tự động trở thành policy G0. Member 3 gửi các điểm cần quyết định cho Leader; Leader là người thống nhất chính sách và hồ sơ chung.

## 11. Bàn giao và phối hợp

### 11.1. Member 3 bàn giao

- Approval State Machine và ý nghĩa từng trạng thái.
- State Transition Matrix, điều kiện hợp lệ và trường hợp bị chặn.
- Permission Matrix và permission keys đề xuất.
- ERD logic cùng schema đề xuất của `plan_approvals`.
- Danh sách quyết định cần Leader xác nhận.

### 11.2. Cần phối hợp

- **Member 2:** xác nhận `plan_versions.id`, `status`, `approved_by`, `approved_at`, quan hệ version và quy tắc bất biến lịch sử.
- **Member 1:** xác nhận trạng thái `plans`, điều kiện gói được phép công bố và cách xử lý khi Publish.
- **Leader:** chốt PHP Enum, tên permission, role assignment, API Contract, policy Reject/resubmit, thời điểm hiệu lực và ERD tổng thể.
- **Member 4:** nhận trạng thái và hành động đã thống nhất để thiết kế nút Submit/Approve/Reject/Publish và hiển thị lịch sử.

**Ghi chú trạng thái:** Tài liệu là bản thiết kế đề xuất của Member 3 để Leader review. Chưa đại diện cho migration/API đã triển khai hoặc policy đã được chủ nghiệp vụ phê duyệt.
