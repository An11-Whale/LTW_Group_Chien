# T05 — Thiết kế Use Case Service cho SUB-MF-02

- **Phân hệ:** Subscriptions
- **Task:** T05 — Thiết kế Use Case Service cho SUB-MF-02
- **Luồng:** Ký và kích hoạt hợp đồng đăng ký
- **Truy vết:** SUB-FR-02 → SUB-MF-02 → SUB-RQ-CORE-02 → SUB-AC-02
- **Trạng thái:** Thiết kế đề xuất; các điểm mở ở mục 13 cần được xác nhận trước implementation.

## 1. Mục tiêu

Thiết kế tầng Use Case Service điều phối ba thao tác cốt lõi: tạo hợp đồng, xác nhận/ký hợp đồng và kích hoạt hợp đồng. Thiết kế phải bảo đảm snapshot điều khoản, optimistic locking bằng `revision`, idempotency, audit, phân quyền server-side và điều kiện thu đầu.

Căn cứ: `REQUIREMENTS.md`, `SUB_MF_02_BR_AND_ACTIVITY_DIAGRAM.md`, `SUB_MF_02_SCOPE_AND_PERMISSIONS.md`, `CUSTOMIZATION.md`.

## 2. Phạm vi

### Trong phạm vi
1. Tạo hợp đồng `Draft` từ gói có hiệu lực theo BR-01.
2. Snapshot giá, currency, billing cycle và entitlements theo `plan_version_id`.
3. Ghi nhận xác nhận/ký, kiểm tra revision và ghi audit.
4. Giữ hợp đồng ở trạng thái chờ kích hoạt nếu chưa đạt điều kiện thu đầu.
5. Chỉ kích hoạt khi có xác nhận khoản thu đầu hoặc ủy quyền thanh toán hợp lệ.
6. Chống trùng khi tạo hợp đồng/kích hoạt; không cấp entitlement hoặc lịch thu phí hai lần.

### Ngoài phạm vi
- CRUD/duyệt/publish plan (SUB-MF-01).
- Lập hóa đơn và đối soát thu phí định kỳ (SUB-MF-03).
- Đổi gói/tạm dừng, gia hạn/kết thúc.
- Cổng thanh toán tự động bên ngoài. `CUSTOMIZATION.md` ghi nhận sprint hiện tại chưa triển khai cổng thanh toán ngoài; khoản thu cần đối soát phải giữ trạng thái pending.

Không tự đặt chính sách xác minh khách hàng, phương thức chữ ký điện tử, ủy quyền thanh toán hoặc nguồn chứng cứ thu đầu khi chưa được xác nhận.

## 3. Business rules và truy vết

| Rule | Ràng buộc đưa vào Service |
|---|---|
| BR-01 | Chỉ nhận plan `active`, `active_version_id` trỏ đến version `published`, nằm trong effective window. |
| BR-02 | Chụp snapshot giá, chu kỳ, quyền lợi theo version tại lúc tạo; không đọc lại giá/quyền lợi hiện tại để hiển thị hợp đồng lịch sử. |
| BR-03 | Chuyển trạng thái tuần tự; kiểm tra `revision`; ghi `sub_audits`. |
| BR-04 | Chỉ Active/cấp entitlement/tạo lịch thu phí khi xác nhận khoản thu đầu hoặc ủy quyền hợp lệ. |
| BR-05 | `request_key` và `idempotency_key` chống xử lý lặp; replay không nhân đôi quyền lợi/lịch thu phí. |
| BR-06 | Kiểm tra Spatie permission ở server, kiểm tra ownership và separation of duties. |

## 4. Actors và permission đề xuất

| Actor | View | Create | Confirm | Activate | Điều kiện |
|---|---:|---:|---:|---:|---|
| Customer | Có | Có | Có | Không | Chỉ hợp đồng của mình |
| Contract Staff | Có | Có | Có | Không | Ghi nhận hồ sơ ký theo quy trình được duyệt |
| Approver/Accountant | Có | Không | Có* | Có | Cần làm rõ confirm là ký hay duyệt điều kiện |
| Admin | Có | Có | Có | Có | Vẫn tuân thủ guard nghiệp vụ và audit |
| System/Callback | — | Không | Không | Có | Chỉ khi nguồn callback được xác thực và có idempotency |

Permission đề xuất từ scope:
- `subscriptions.contracts.view`
- `subscriptions.contracts.create`
- `subscriptions.contracts.confirm`
- `subscriptions.contracts.activate`
- `access Subscriptions`

Các permission `subscriptions.contracts.*` chưa được xem là đã triển khai/seed nếu chưa kiểm tra code và DB.

## 5. Use Case specifications

### UC-02-01 — Create contract

**Actor:** Customer hoặc Contract Staff; Admin theo quyền.

**Preconditions**
- Module Subscriptions bật; actor đăng nhập và có permission create.
- Customer đã xác minh theo nguồn authoritative được nhóm chốt.
- Plan active; active version published và còn hiệu lực.

**Input logic:** `customer_id`, `plan_id`, `plan_version_id`, `start_date`, `end_date`, billing terms đã thống nhất, `request_key`.

**Main flow**
1. FormRequest validate định dạng.
2. Service kiểm tra permission và ownership.
3. Kiểm tra customer verification qua adapter/nguồn được chốt.
4. Resolve plan/version và kiểm tra BR-01.
5. Kiểm tra request key và payload fingerprint.
6. Trong DB transaction, tạo contract Draft và snapshot giá/currency/chu kỳ/quyền lợi.
7. Ghi audit, commit và trả kết quả.

**Postconditions:** một contract Draft, revision khởi tạo, snapshot độc lập với thay đổi plan version về sau.

**Replay:** cùng key + payload giống → trả contract cũ; cùng key + payload khác → conflict theo error contract BE-2 chốt.

### UC-02-02 — Confirm/sign contract

**Actor:** Customer hoặc Contract Staff; Approver chỉ khi được xác nhận vai trò.

**Preconditions:** contract tồn tại; actor có quyền/ownership; state cho phép confirm; `expected_revision` khớp; có căn cứ xác nhận/ký.

**Input logic:** `subscription_id`, `expected_revision`, confirmation type và evidence reference (tên trường tạm thời).

**Main flow**
1. Kiểm tra permission/ownership.
2. Mở transaction, load contract.
3. Kiểm tra trạng thái hiện tại và revision.
4. Validate căn cứ xác nhận/ký.
5. Chuyển sang Confirmed, tăng revision.
6. Ghi audit gồm actor, server timestamp, before/after state và evidence reference.
7. Kiểm tra activation condition. Nếu chưa đạt, giữ/chuyển Pending Activation và tuyệt đối chưa cấp entitlement.

### UC-02-03 — Check activation condition

Điều kiện BR-04: đã xác nhận khoản thu đầu **hoặc** có ủy quyền thanh toán hợp lệ. Không được tự trừ tiền chỉ vì contract đã Confirmed.

Nếu chưa đạt:
- Trả kết quả nghiệp vụ pending kèm lý do/điều kiện còn thiếu.
- Không cấp entitlement active.
- Không tạo lịch thu phí active.

Nguồn chứng cứ thu/ủy quyền hiện chưa được xác định; không tự gắn với bảng/module cụ thể.

### UC-02-04 — Activate contract

**Actor:** Approver/Accountant, Admin hoặc System callback đã xác thực.

**Preconditions:** contract Confirmed/Pending Activation; activation condition đạt; actor có quyền activate hoặc callback được xác thực.

**Input logic:** `subscription_id`, `expected_revision` (nếu áp dụng), `idempotency_key`, reference chứng cứ thu/ủy quyền.

**Main flow trong transaction**
1. Kiểm tra idempotency key.
2. Lock contract để ngăn hai worker kích hoạt đồng thời.
3. Nếu đã Active và replay hợp lệ, trả kết quả đã xử lý.
4. Kiểm tra state, revision và activation evidence.
5. Chuyển Active.
6. Provision entitlement đúng một lần.
7. Tạo initial billing schedule đúng một lần.
8. Lưu idempotency result và audit.
9. Commit.

Nếu có side effect sang module khác, dùng outbox/afterCommit và trạng thái retry được; không gọi dịch vụ ngoài giữa transaction.

## 6. Service design

Tên class/method là proposal, chưa khẳng định đã tồn tại trong repository.

| Thành phần | Trách nhiệm |
|---|---|
| `SubscriptionContractService` | Điều phối create/confirm/activate |
| `EffectivePlanResolver` | Kiểm tra plan active, version published, effective window |
| `SubscriptionSnapshotBuilder` | Snapshot plan version và entitlements |
| `CustomerEligibilityChecker` | Kiểm tra customer verification qua nguồn được chốt |
| `ActivationConditionChecker` | Kiểm tra collection/authorization evidence |
| `SubscriptionEntitlementProvisioner` | Cấp entitlement idempotent |
| `InitialBillingScheduleCreator` | Tạo lịch thu phí ban đầu |
| `SubscriptionAuditWriter` | Ghi actor, timestamp, before/after, reason |
| `IdempotencyService` | Quản lý request key, activation key và replay |

Public contract đề xuất:

```php
interface SubscriptionContractService
{
    public function create(
        CreateSubscriptionData $data,
        ActorContext $actor
    ): SubscriptionResult;

    public function confirm(
        int $subscriptionId,
        ConfirmSubscriptionData $data,
        ActorContext $actor
    ): SubscriptionResult;

    public function activate(
        int $subscriptionId,
        ActivateSubscriptionData $data,
        ActorContext $actor
    ): SubscriptionResult;
}
```

DTO logic:
- `CreateSubscriptionData`: customer, plan/version, dates, terms, request key.
- `ConfirmSubscriptionData`: expected revision, confirmation type, evidence reference.
- `ActivateSubscriptionData`: expected revision, idempotency key, collection/authorization reference.
- `ActorContext`: actor id/type, permissions đã xác thực, correlation id; không nhận permission do client tự khai.

Use Case Service điều phối nghiệp vụ; Controller không chứa business logic. Không cần tách mọi collaborator thành class riêng nếu codebase chưa cần, nhưng trách nhiệm phải rõ và test được.

## 7. State machine

Tài liệu hiện có điểm chưa thống nhất:
- BR-03/Activity Diagram: `Draft` → `Confirmed` → (`Pending Activation`) → `Active`.
- `REQUIREMENTS.md` mục 4: Nháp → Chờ xác nhận → Hoạt động.
- Scope: `Pending Confirmation` → `Confirmed`; nếu chưa đủ điều kiện thì `pending_activation / confirmed`.

**Đề xuất cần Leader chốt:** nếu Pending Confirmation là state thật, dùng `draft` → `pending_confirmation` → `confirmed` → `pending_activation` → `active`. Nếu không, bỏ pending_confirmation và dùng `draft` → `confirmed` → `pending_activation` → `active`. Không triển khai enum trước khi state machine được duyệt.

| From | Action | To | Guard |
|---|---|---|---|
| draft | confirm | confirmed | permission, evidence, revision hợp lệ |
| confirmed | activation check fail | pending_activation | thiếu collection/authorization evidence |
| confirmed | activate | active | activation condition đạt |
| pending_activation | activate | active | evidence hợp lệ |
| active | activate replay | active | idempotent; không provision lần hai |

Không cho phép nhảy thẳng Draft → Active.

## 8. Data contract logic-level (chưa phải schema migration)

| Field logic | Mục đích |
|---|---|
| `customer_id` | Customer sở hữu hợp đồng |
| `plan_id`, `plan_version_id` | Nguồn plan/version |
| `status` | State machine đã duyệt |
| `start_date`, `end_date` | Thời hạn |
| `price_snapshot`, `currency_snapshot` | Giá/tiền tệ tại lúc lập |
| `billing_cycle_snapshot` | Chu kỳ tại lúc lập |
| `entitlements_snapshot` | Quyền lợi tại lúc lập |
| `revision` | Optimistic locking |
| `request_key` | Idempotency khi tạo |
| `confirmed_at`, `confirmed_by` | Căn cứ xác nhận |
| `activated_at`, `activated_by` | Căn cứ kích hoạt |
| `activation_evidence_ref` | Chứng cứ thu đầu/ủy quyền |

Unique constraints đề xuất:
- `request_key`: unique trong scope do DB/Leader chốt.
- `idempotency_key`: unique theo action/scope activation.
- Entitlement: unique theo subscription + entitlement code.
- Billing schedule: unique theo subscription + billing period key.

Chưa chốt tên bảng/cột. `CUSTOMIZATION.md` chỉ định hướng các bảng như `sub_subscriptions`, `sub_billing_periods`; cần DB owner xác nhận ERD và schema.

## 9. Validation và error contract đề xuất

| Tình huống | HTTP đề xuất | Error code đề xuất |
|---|---:|---|
| Thiếu permission | 403 | `FORBIDDEN` |
| Customer không thuộc actor | 403/404 | `FORBIDDEN` / `NOT_FOUND` |
| Customer chưa xác minh | 422 | `CUSTOMER_NOT_VERIFIED` |
| Plan không hiệu lực | 422 | `PLAN_NOT_EFFECTIVE` |
| Input sai | 422 | `VALIDATION_ERROR` |
| State transition sai | 409 | `INVALID_STATE_TRANSITION` |
| Revision lệch | 409 | `REVISION_CONFLICT` |
| Chưa đạt activation condition | Pending result; HTTP cần chốt | `ACTIVATION_CONDITION_NOT_MET` |
| Cùng key, payload khác | 409 | `IDEMPOTENCY_KEY_REUSED` |
| Replay cùng key | 200 | Trả kết quả đã xử lý |
| Dependency lỗi | 503/pending | `DEPENDENCY_UNAVAILABLE` |

Đây chưa phải API contract chính thức. `API_CONTRACT.md` hiện tại mô tả Sprint 1/SUB-MF-01.

## 10. API endpoint gợi ý cho BE-2

| Method | Endpoint đề xuất | Permission |
|---|---|---|
| POST | `/modules/subscriptions/api/contracts` | contracts.create |
| GET | `/modules/subscriptions/api/contracts/{contract}` | contracts.view |
| POST | `/modules/subscriptions/api/contracts/{contract}/confirm` | contracts.confirm |
| POST | `/modules/subscriptions/api/contracts/{contract}/activate` | contracts.activate |
| GET | `/modules/subscriptions/api/contracts/{contract}/activation-status` | contracts.view |

BE-2 cần chốt route, method, payload, response envelope, error code, middleware và ownership behavior trước khi code.

## 11. Test scenarios bắt buộc

| ID | Scenario | Expected |
|---|---|---|
| T05-01 | Create từ plan active/published/effective | Draft + snapshot đúng |
| T05-02 | Plan retired/inactive | 422, không tạo |
| T05-03 | Version null/chưa published/hết hiệu lực | 422 |
| T05-04 | Customer chưa xác minh | Từ chối, không tạo |
| T05-05 | Customer thao tác hợp đồng người khác | 403/404 |
| T05-06 | Replay create cùng key/payload | Trả cùng contract |
| T05-07 | Cùng key nhưng payload khác | Conflict, không tạo bản thứ hai |
| T05-08 | Plan version đổi giá sau create | Snapshot cũ không đổi |
| T05-09 | Confirm revision đúng | Confirmed, revision tăng, audit có |
| T05-10 | Confirm revision cũ | 409, không ghi đè |
| T05-11 | Confirm sai state | 409 |
| T05-12 | Thiếu collection/authorization | Pending Activation, không cấp quyền |
| T05-13 | Activate đủ điều kiện | Active + entitlement + schedule một lần |
| T05-14 | Activate chưa đủ điều kiện | Không Active, không cấp quyền |
| T05-15 | Hai activate đồng thời cùng key | Một hiệu ứng, replay còn lại |
| T05-16 | Callback/lệnh activate lặp | Không nhân đôi entitlement/schedule |
| T05-17 | Thiếu activate permission | 403, không đổi dữ liệu |
| T05-18 | Lỗi giữa provision và schedule | Rollback phần cùng DB |
| T05-19 | Audit writer lỗi | Không commit transition nhạy cảm nếu audit bắt buộc |
| T05-20 | Module disabled | Middleware chặn truy cập |

Bổ sung integration tests: transaction rollback, race condition, unique constraints, permission/ownership, snapshot immutability, MySQL/PostgreSQL/SQL Server compatibility và API contract đã duyệt. Không dùng test giả để tuyên bố payment gateway ngoài đã tích hợp.

## 12. Phụ thuộc phối hợp

| Bên | Cần xác nhận/cung cấp |
|---|---|
| Leader/nghiệp vụ | State machine; ý nghĩa confirm; ai ký; policy thu đầu/ủy quyền; separation of duties |
| DB owner | ERD, snapshot representation, FK/index/unique, tenant scope, evidence reference |
| BE-2 | API route/method, request/response, error code, middleware, callback contract |
| FE | UI states, evidence fields, xử lý 409/422, hiển thị pending |
| Invoicing/Payment owner | Nguồn authoritative cho khoản thu đầu/ủy quyền, status và reference ổn định |

## 13. Điểm mở bắt buộc chốt trước implementation

1. State machine có `pending_confirmation` hay không?
2. Customer verification nằm ở CRM hay hồ sơ nào? Field/status authoritative là gì? Không mặc định `users.email_verified_at` là customer verification.
3. Xác nhận/ký do Customer thực hiện hay nhân viên ghi nhận? Evidence là Sign module, file, OTP hay cơ chế khác?
4. Thu đầu/ủy quyền hợp lệ được xác nhận từ đâu? Sprint hiện tại chỉ đối soát thủ công/pending hay có callback nội bộ?
5. Ai được activate: Accountant/Approver hay System? Ma trận quyền và Activity Diagram phải khớp.
6. Snapshot lưu JSON hay bảng con? Có thêm tax/discount/terms không?
7. Lịch thu phí ban đầu gồm một kỳ hay nhiều kỳ? SUB-MF-03 chịu trách nhiệm invoice/collection theo kỳ.
8. Idempotency key unique theo tenant/customer/action hay toàn hệ thống?
9. Permission `subscriptions.contracts.*` đã được duyệt và ai cập nhật seeder?
10. Tenant/business scope lấy từ nguồn nào?

## 14. Definition of Ready

Chỉ bắt đầu implementation khi:
- Leader duyệt state machine và policy.
- Nguồn Customer verification và căn cứ ký/xác nhận đã rõ.
- Nguồn/chứng cứ thu đầu hoặc ủy quyền đã rõ.
- DB owner duyệt ERD, snapshot và unique/idempotency scope.
- BE-2 duyệt API/error contract.
- FE xác nhận UI states và fields.
- Permission/ownership matrix được thống nhất.

## 15. Kết luận

Thiết kế đề xuất ba use case `create`, `confirm`, `activate`. Activation chỉ chạy sau khi condition checker xác nhận khoản thu đầu/ủy quyền hợp lệ. Snapshot được chụp lúc lập hợp đồng; state transition dùng optimistic locking; activation dùng idempotency và transaction để không cấp entitlement/lịch thu phí trùng.

**T05 hoàn thành ở mức bản thiết kế đề xuất, chưa phải implementation.** Tên class, endpoint, error code và field trong tài liệu là proposal cho đến khi các bên liên quan duyệt.
