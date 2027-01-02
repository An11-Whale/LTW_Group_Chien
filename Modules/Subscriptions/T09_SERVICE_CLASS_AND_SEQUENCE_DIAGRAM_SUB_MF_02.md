# T09 — Service Class Diagram và Sequence Diagram cho SUB-MF-02

- **Phân hệ:** Subscriptions
- **Task:** T09 — Thiết kế Service Class Diagram và Sequence Diagram
- **Luồng:** SUB-MF-02 — Ký và kích hoạt hợp đồng đăng ký
- **Truy vết:** SUB-FR-02 → SUB-MF-02 → SUB-RQ-CORE-02 → SUB-AC-02
- **Phạm vi:** Thiết kế kiến trúc và luồng xử lý; không triển khai runtime, migration hoặc API.
- **Trạng thái:** Bản thiết kế đề xuất, kế thừa T05. Các điểm phụ thuộc T07/T08 và quyết định nghiệp vụ được đánh dấu rõ.

## 1. Mục tiêu và căn cứ

Tài liệu cụ thể hóa T05 thành:
1. Service Class Diagram thể hiện trách nhiệm, dependency và ranh giới persistence.
2. Sequence Diagram cho Create, Confirm và Activate contract.
3. Quy tắc transaction, concurrency, idempotency, audit và xử lý lỗi.
4. Ma trận truy vết BR/AC đến thành phần và ca kiểm thử.

Căn cứ hiện có:
- Modules/Subscriptions/T05_USE_CASE_SERVICE_SUB_MF_02.md
- Modules/Subscriptions/SUB_MF_02_BR_AND_ACTIVITY_DIAGRAM.md
- Modules/Subscriptions/SUB_MF_02_SCOPE_AND_PERMISSIONS.md
- Modules/Subscriptions/REQUIREMENTS.md
- Modules/Subscriptions/CUSTOMIZATION.md
- Modules/Subscriptions/Examples/README.md
- CUSTOMIZATION_GUIDE.md và STUDENT_EXAMPLES.md

T05 xác định các collaborator ở mức proposal; T09 giữ nguyên tính chất proposal đó. Chưa có T07 DB Design và T08 State Machine được xác nhận trong nhánh làm việc. Vì vậy T09 không chốt tên bảng/cột, foreign key, unique index, trạng thái cuối cùng, payload API hoặc permission seeder.

## 2. Phạm vi và nguyên tắc thiết kế

### 2.1. Trong phạm vi
- Tạo hợp đồng từ Plan/Plan Version có hiệu lực và tạo snapshot điều khoản.
- Xác nhận/ký hợp đồng, kiểm tra revision và lưu audit/evidence reference.
- Kiểm tra điều kiện kích hoạt từ nguồn evidence được phê duyệt.
- Kích hoạt hợp đồng, provision entitlement và tạo lịch thu phí ban đầu đúng một lần.
- Replay idempotent, concurrency control, rollback và lỗi dependency.

### 2.2. Ngoài phạm vi
- CRUD, phê duyệt và publish Plan (SUB-MF-01).
- Phát hành invoice, thu và đối soát phí định kỳ (SUB-MF-03).
- Thay gói, tạm dừng, gia hạn và kết thúc (SUB-MF-04/05).
- Tích hợp cổng thanh toán ngoài hoặc tự động trừ tiền. T05/CUSTOMIZATION không cho phép giả định đã có gateway.
- Quyết định pháp lý về chữ ký điện tử, customer verification hoặc chính sách thu phí.

### 2.3. Nguyên tắc kiến trúc
- Tuân thủ luồng hiện hữu: **Controller → Use Case Service → Repository → Model**.
- Controller/FormRequest chỉ xác thực input và điều phối HTTP; không chứa business rule.
- Use Case Service điều phối nghiệp vụ và transaction; không trả Eloquent Model thô ra HTTP.
- Repository che giấu truy vấn/persistence. Model giữ mapping, cast và quan hệ; không chứa quy trình use case.
- Authorization và ownership phải được kiểm tra ở server. Không tin actor, permission, tenant hoặc evidence reference do client tự khai.
- Snapshot là dữ liệu lịch sử; sau trạng thái xác nhận theo state machine được duyệt thì không sửa nội dung snapshot tại chỗ.
- Không gọi hệ thống ngoài trong transaction DB. Tích hợp bất đồng bộ phải dùng cơ chế được duyệt (outbox/after-commit + retry), có idempotency.
- Không phụ thuộc cú pháp SQL riêng DBMS; migration/schema phải theo chuẩn Multi-DBMS và không dùng DB ENUM.

## 3. Bản đồ thành phần

### 3.1. Service Class Diagram

~~~mermaid
classDiagram
direction TB

class SubscriptionContractController {
  +store(CreateContractRequest)
  +confirm(ConfirmContractRequest, id)
  +activate(ActivateContractRequest, id)
}

class SubscriptionContractService {
  +create(data, actor) SubscriptionResult
  +confirm(id, data, actor) SubscriptionResult
  +activate(id, data, actor) SubscriptionResult
}

class EffectivePlanResolver {
  +resolve(planId, versionId, at) EffectivePlan
}

class CustomerEligibilityChecker {
  +assertEligible(customerId, actor) EligibilityResult
}

class SubscriptionSnapshotBuilder {
  +build(effectivePlan, agreedTerms) ContractSnapshot
}

class ActivationConditionChecker {
  +check(contract, evidenceRef) ActivationCheckResult
}

class ConfirmationEvidenceChecker {
  +validate(contract, confirmationData) EvidenceCheckResult
}

class SubscriptionEntitlementProvisioner {
  +provisionOnce(contract) ProvisioningResult
}

class InitialBillingScheduleCreator {
  +createOnce(contract) ScheduleResult
}

class SubscriptionAuditWriter {
  +record(event) void
}

class IdempotencyService {
  +begin(scope, key, fingerprint) Decision
  +complete(key, result) void
}

class ContractRepository {
  <<interface>>
  +find(id)
  +create(data)
  +saveWithRevision(contract, expectedRevision)
  +lockForActivation(id)
}

class PlanReadRepository {
  <<interface>>
  +findEffectivePlan(planId, versionId, at)
}

class EvidenceRepository {
  <<interface>>
  +findAuthoritativeEvidence(reference)
}

class EntitlementRepository {
  <<interface>>
  +provisionUnique(contractId, snapshot)
}

class BillingScheduleRepository {
  <<interface>>
  +createInitialUnique(contractId, scheduleData)
}

class IdempotencyRepository {
  <<interface>>
  +claim(scope, key, fingerprint)
  +storeResult(key, result)
}

class AuditRepository {
  <<interface>>
  +append(event)
}

class DBTransactionManager {
  +transaction(callback)
}

SubscriptionContractController --> SubscriptionContractService
SubscriptionContractService --> EffectivePlanResolver
SubscriptionContractService --> CustomerEligibilityChecker
SubscriptionContractService --> SubscriptionSnapshotBuilder
SubscriptionContractService --> ActivationConditionChecker
SubscriptionContractService --> ConfirmationEvidenceChecker
SubscriptionContractService --> SubscriptionEntitlementProvisioner
SubscriptionContractService --> InitialBillingScheduleCreator
SubscriptionContractService --> SubscriptionAuditWriter
SubscriptionContractService --> IdempotencyService
SubscriptionContractService --> ContractRepository
SubscriptionContractService --> DBTransactionManager

EffectivePlanResolver --> PlanReadRepository
ActivationConditionChecker --> EvidenceRepository
ConfirmationEvidenceChecker --> EvidenceRepository
SubscriptionEntitlementProvisioner --> EntitlementRepository
InitialBillingScheduleCreator --> BillingScheduleRepository
SubscriptionAuditWriter --> AuditRepository
IdempotencyService --> IdempotencyRepository
~~~

**Diễn giải:** Diagram mô tả dependency logic, không bắt buộc tạo một class riêng cho mọi node. Nếu codebase hoặc T07 cho thấy collaborator có thể gộp an toàn vào service/repository hiện hữu, giữ số class tối thiểu nhưng không trộn trách nhiệm. Interface repository và tên bảng thực tế phải chờ T07.

### 3.2. Trách nhiệm và ranh giới

| Thành phần | Trách nhiệm | Không được làm |
|---|---|---|
| Controller + FormRequest | HTTP input validation, gọi use case, map result sang response envelope | Không tự chuyển trạng thái, provision quyền hoặc truy vấn policy rải rác |
| SubscriptionContractService | Điều phối create/confirm/activate, transaction và kết quả use case | Không chứa SQL/HTTP response formatting |
| EffectivePlanResolver | Xác minh plan active, version published và effective window theo BR-01 | Không tự publish hoặc sửa Plan |
| CustomerEligibilityChecker | Đọc nguồn xác minh khách hàng authoritative đã được chốt | Không suy diễn từ users.email_verified_at |
| SubscriptionSnapshotBuilder | Tạo snapshot bất biến từ Plan Version và terms được duyệt | Không đọc lại giá hiện tại để tái dựng hợp đồng lịch sử |
| ConfirmationEvidenceChecker | Kiểm tra evidence xác nhận/ký theo policy đã duyệt | Không tự định nghĩa chữ ký điện tử hoặc chấp nhận evidence không authoritative |
| ActivationConditionChecker | Xác minh evidence thu đầu/ủy quyền theo BR-04 | Không tự thu tiền hoặc coi pending là success |
| SubscriptionEntitlementProvisioner | Cấp quyền theo snapshot, bảo đảm một lần | Không cấp quyền trước activation gate |
| InitialBillingScheduleCreator | Tạo lịch ban đầu đúng một lần theo ranh giới SUB-MF-03 | Không tự phát hành invoice/thu tiền nếu chưa thuộc contract tích hợp |
| IdempotencyService | Claim key, fingerprint, replay result và xử lý trạng thái in-progress | Không chỉ check-then-insert mà thiếu unique constraint ở persistence |
| SubscriptionAuditWriter | Ghi actor, event, before/after, reason, evidence reference và correlation | Không ghi secret/token hoặc dữ liệu nhạy cảm không cần thiết |
| Repository | Đóng gói truy vấn, locking và persistence | Không quyết định policy nghiệp vụ |
| Transaction Manager | Bao transaction DB cho thay đổi atomic | Không bao network call hoặc chờ callback bên ngoài |

### 3.3. DTO và result contract ở mức logic

Tên dưới đây là proposal, không phải class đã tồn tại:
- CreateSubscriptionData: customer reference, plan/version reference, thời hạn/terms đã thống nhất, request_key.
- ConfirmSubscriptionData: expected_revision, confirmation type và evidence reference.
- ActivateSubscriptionData: expected_revision nếu áp dụng, idempotency_key, evidence reference.
- ActorContext: actor id/type, correlation id và context xác thực lấy từ server.
- SubscriptionResult: contract identifier, state hiện tại, revision và outcome (created/confirmed/pending/activated/replayed); không chứa Eloquent Model nội bộ.
- ActivationCheckResult: eligible/pending/rejected cùng reason code và evidence metadata tối thiểu.

Không đưa permission vào ActorContext từ request body. Permission phải được middleware/Policy/Gate xác thực ở server.

## 4. Sequence Diagram — Create Contract

### 4.1. Luồng thành công

~~~mermaid
sequenceDiagram
autonumber
actor Caller as Customer / Contract Staff
participant HTTP as Controller + FormRequest
participant S as SubscriptionContractService
participant E as CustomerEligibilityChecker
participant P as EffectivePlanResolver
participant I as IdempotencyService
participant TX as Transaction Manager
participant R as ContractRepository
participant SNAP as SubscriptionSnapshotBuilder
participant AUD as SubscriptionAuditWriter

Caller->>HTTP: POST create contract + request_key
HTTP->>HTTP: Authenticate, authorize create, validate input/ownership
HTTP->>S: create(data, trusted ActorContext)
S->>E: assertEligible(customer, actor)
E-->>S: EligibilityResult
S->>P: resolve(plan, version, server time)
P-->>S: EffectivePlan
S->>I: claim(create scope, request_key, fingerprint)
I-->>S: New request / Replay / Conflict
Note over S,I: Claim phải có unique constraint; trạng thái in-progress có recovery policy
S->>TX: transaction begin
S->>SNAP: build(EffectivePlan, agreed terms)
SNAP-->>S: Immutable snapshot DTO
S->>R: create contract aggregate + snapshot + initial revision
R-->>S: Contract
S->>AUD: record(Created, actor, snapshot reference)
AUD-->>S: Recorded
S->>I: complete(request_key, stored result)
I-->>S: Result stored
S->>TX: commit
S-->>HTTP: SubscriptionResult(created)
HTTP-->>Actor: 201 + data envelope
~~~

### 4.2. Replay và lỗi
- Cùng request_key + cùng payload fingerprint: trả kết quả hợp đồng đã tạo; không tạo contract/snapshot/audit trùng.
- Cùng key + fingerprint khác: trả conflict theo error contract BE-2/Leader duyệt.
- Plan không hiệu lực hoặc customer không đủ điều kiện: từ chối trước khi tạo contract.
- Nếu transaction thất bại: rollback contract, snapshot, audit và idempotency result/association nếu cùng DB transaction. Nếu claim được commit độc lập, phải có trạng thái in-progress có lease/timeout và recovery job; không để request retry treo vĩnh viễn.
- Claim idempotency và insert contract phải có ràng buộc unique phù hợp ở DB; scope key (tenant/customer/action/global) chờ T07/Leader chốt.

## 5. Sequence Diagram — Confirm Contract

~~~mermaid
sequenceDiagram
autonumber
actor Caller as Customer / Authorized Staff
participant HTTP as Controller + FormRequest
participant S as SubscriptionContractService
participant R as ContractRepository
participant TX as Transaction Manager
participant CE as ConfirmationEvidenceChecker
participant AC as ActivationConditionChecker
participant AUD as SubscriptionAuditWriter

Caller->>HTTP: POST confirm + expected_revision + evidence_ref
HTTP->>HTTP: Authenticate, authorize confirm, validate ownership/input
HTTP->>S: confirm(contractId, data, trusted ActorContext)
S->>TX: transaction begin
S->>R: find contract
R-->>S: Contract + current revision/state
S->>S: Check allowed transition and expected_revision
S->>CE: validate(contract, confirmation data)
CE-->>S: EvidenceCheckResult
S->>R: saveWithRevision(expected_revision, Confirmed)
R-->>S: Updated contract or conflict
S->>AC: check(contract, collection/authorization evidence)
AC-->>S: ActivationCheckResult
alt Activation condition not met
  S->>R: save next state Pending Activation + revision
  R-->>S: Updated contract
  S->>AUD: record(Confirmed/Pending Activation, actor, before/after, evidence)
else Activation condition met
  S->>AUD: record(Confirmed, actor, before/after, evidence)
end
AUD-->>S: Recorded
S->>TX: commit
S-->>HTTP: SubscriptionResult(confirmed/pending_activation)
HTTP-->>Actor: 200 + data envelope
~~~

**Concurrency:** cập nhật phải có điều kiện revision nguyên tử (ví dụ update where id + expected_revision, sau đó tăng revision và kiểm tra affected rows). Không chỉ đọc revision rồi update không điều kiện. Có thể dùng row lock trong transaction nếu T07/DBMS và team chọn; không trộn hai chiến lược mà không định nghĩa rõ.

**State guard:** sơ đồ tách rõ kết quả `Confirmed` và `Pending Activation` theo BR-03/BR-04; việc chuyển từ `Confirmed` sang `Pending Activation` chỉ xảy ra khi activation condition chưa đạt. Nếu T08 được duyệt khác, phải cập nhật sequence và test mapping đồng bộ trước implementation.

## 6. Sequence Diagram — Activate Contract

~~~mermaid
sequenceDiagram
autonumber
actor Caller as Approver / Accountant / Trusted System
participant HTTP as Controller / Verified Callback Adapter
participant S as SubscriptionContractService
participant I as IdempotencyService
participant TX as Transaction Manager
participant R as ContractRepository
participant C as ActivationConditionChecker
participant E as EvidenceRepository
participant ENT as SubscriptionEntitlementProvisioner
participant BILL as InitialBillingScheduleCreator
participant AUD as SubscriptionAuditWriter

Caller->>HTTP: POST activate + idempotency_key + evidence_ref
HTTP->>HTTP: Authenticate callback or authorize activate; validate ownership/scope
HTTP->>S: activate(contractId, data, trusted ActorContext)
S->>I: claim(activation scope, key, fingerprint)
I-->>S: New request / Replay / Conflict
alt Replay
  S-->>HTTP: Stored result
  HTTP-->>Actor: Existing result; no repeated side effects
else New request
  S->>TX: transaction begin
  S->>R: lockForActivation(contractId)
  R-->>S: Locked contract
  S->>S: Check current state and revision
  S->>C: check(contract, evidence_ref)
  C->>E: find authoritative evidence
  E-->>C: Evidence status/reference
  C-->>S: ActivationCheckResult
  alt Condition not met
    S->>I: complete(key, Pending result)
    S->>AUD: record(ActivationPending, reason)
    S->>TX: commit pending outcome only
    S-->>HTTP: Pending result; no entitlement/schedule
    HTTP-->>Actor: Pending response
  else Condition met
    S->>R: transition to Active + increment revision
    S->>ENT: provisionOnce(contract snapshot)
    ENT-->>S: ProvisioningResult
    S->>BILL: createOnce(initial schedule)
    BILL-->>S: ScheduleResult
    S->>I: complete(key, Active result)
    S->>AUD: record(Activated, evidence, actor)
    S->>TX: commit
    S-->>HTTP: SubscriptionResult(active)
    HTTP-->>Actor: 200/201 + data envelope
  end
end
~~~

### 6.1. Activation atomicity
Nếu contract state, entitlement và initial schedule cùng DB/transaction boundary, tất cả phải commit hoặc rollback cùng nhau. Nếu một phần nằm ở module/database khác:
- Không giả định distributed transaction.
- Không gọi remote service khi đang giữ DB transaction.
- Chỉ dùng outbox/after-commit nếu kiến trúc lõi và owner module chấp thuận.
- Theo dõi delivery status, retry và deduplicate bằng business key; không trả Active như thể side effect ngoài đã hoàn tất nếu contract nghiệp vụ yêu cầu xác nhận đồng bộ.

### 6.2. Lock và idempotency
- Idempotency key được claim bằng unique constraint theo scope đã duyệt; fingerprint phân biệt cùng key/cùng payload với cùng key/khác payload.
- Activation lock được lấy trong transaction trước khi đọc state để serialize hai request activate cùng contract.
- Sau lock, luôn đọc lại state/revision và evidence; không tin kết quả check trước lock.
- Unique business key ở entitlement và billing schedule là lớp bảo vệ cuối cùng khi retry hoặc worker chạy at-least-once.
- Nếu đã Active: chỉ replay kết quả tương ứng; không provision hoặc tạo schedule lần nữa.
- Nếu key đang in-progress: trả conflict/pending/retry response theo API contract đã duyệt; không tự tạo key mới.
- Nếu activation trả Pending vì thiếu evidence, replay cùng key phải trả lại Pending result; khi evidence được bổ sung, request activate mới phải dùng key mới theo policy idempotency được duyệt.

## 7. Transaction, failure và recovery

| Use case | Phần atomic trong DB | Khi lỗi | Không được làm |
|---|---|---|---|
| Create | contract + snapshot + audit + idempotency result/association | rollback toàn bộ phần đã ghi; cho phép retry an toàn | tạo contract trước rồi snapshot/audit thất bại mà vẫn báo thành công |
| Confirm | transition + revision + confirmation evidence reference + activation-condition outcome + audit | rollback nếu audit/persistence bắt buộc thất bại | ghi đè revision mới hơn hoặc bỏ qua activation gate BR-04 |
| Activate | transition + entitlement + initial schedule + audit + idempotency result, nếu cùng DB | rollback toàn bộ khi một bước bắt buộc thất bại | giữ Active khi provisioning/schedule bắt buộc chưa hoàn tất |
| External integration | outbox/event record trong transaction nội bộ | retry có kiểm soát, deduplicate, quan sát được | network call trong transaction hoặc giả lập callback thành công |

Audit bắt buộc cho thao tác nhạy cảm theo yêu cầu truy vết. Nếu audit nằm cùng database, nên cùng transaction với thay đổi nghiệp vụ. Nếu audit sink độc lập, cần chính sách durability/retry được Leader duyệt; không được âm thầm bỏ audit.

## 8. Authorization và ownership

| Operation | Permission đề xuất từ T05 | Guard bổ sung |
|---|---|---|
| View | subscriptions.contracts.view | ownership/tenant scope |
| Create | subscriptions.contracts.create | customer eligibility và actor được phép tạo cho customer |
| Confirm | subscriptions.contracts.confirm | ownership, state guard, evidence/signing policy |
| Activate | subscriptions.contracts.activate | separation of duties, activation evidence hoặc trusted callback |

Các permission trên chưa được xác nhận đã seed. Middleware access Subscriptions không thay thế permission nghiệp vụ. Không suy diễn tenant từ created_by; tenant/business source phải do owner xác định.

## 9. Error/result mapping ở mức thiết kế

| Condition | Kết quả logic | HTTP dự kiến (chờ BE-2 chốt) |
|---|---|---:|
| Permission thiếu | Forbidden | 403 |
| Ownership/tenant mismatch | Forbidden hoặc not found theo policy | 403/404 |
| Customer chưa verified | Eligibility rejected | 422 |
| Plan/version không effective | Plan rejected | 422 |
| State không cho phép action | Invalid transition | 409 |
| Revision mismatch | Concurrency conflict | 409 |
| Same idempotency key, different fingerprint | Key reused conflict | 409 |
| Same key, same fingerprint, completed | Replay stored result | 200 |
| Activation evidence chưa đạt | Pending; không cấp entitlement/schedule | Chờ API contract chốt |
| Repository/dependency tạm thời lỗi | Retryable failure | 503/5xx theo chuẩn lõi |
| Input sai | Validation error | 422 |

Không coi bảng này là API contract đã duyệt. Response phải theo envelope chuẩn dự án (data, và meta khi phân trang).

## 10. Test mapping và tiêu chí kiểm tra thiết kế

| ID | Scenario | Expected |
|---|---|---|
| T09-01 | Create với Plan active/version published/effective | Một contract Draft và snapshot đúng version |
| T09-02 | Plan inactive, version unpublished hoặc ngoài effective window | Không tạo contract |
| T09-03 | Customer verification không đạt | Không tạo contract |
| T09-04 | Create gửi lại cùng key và fingerprint | Replay contract cũ, không duplicate |
| T09-05 | Create cùng key nhưng payload khác | Conflict |
| T09-06 | Confirm với revision cũ | 409, không ghi đè |
| T09-07 | Hai confirm đồng thời cùng revision | Chỉ một transition thành công |
| T09-08 | Confirm thiếu evidence bắt buộc | Không transition |
| T09-09 | Activate khi activation condition chưa đạt | Pending; không cấp entitlement/schedule |
| T09-10 | Activate với evidence hợp lệ | Active và side effects đúng một lần |
| T09-11 | Hai activate đồng thời | Một activation; không duplicate side effects |
| T09-12 | Activate replay cùng idempotency key | Trả stored result |
| T09-13 | Cùng key nhưng fingerprint khác | Conflict |
| T09-14 | Entitlement provisioning lỗi trong transaction | Rollback state và các thay đổi cùng transaction |
| T09-15 | Billing schedule creation lỗi | Không để Active nếu schedule là điều kiện atomic |
| T09-16 | Audit persistence lỗi | Rollback nếu audit là phần bắt buộc cùng transaction |
| T09-17 | Actor không có permission/ownership | 403/404 theo policy, không lộ dữ liệu |
| T09-18 | Callback giả mạo hoặc lặp | Reject unauthenticated; replay không side effect |
| T09-19 | Worker retry sau timeout | Unique business keys ngăn duplicate |
| T09-20 | MySQL/PostgreSQL/SQL Server | Lock/index/transaction behavior tương thích theo DB design đã duyệt |

Các ca trên là test design, chưa phải kết quả test đã chạy. Chỉ đánh dấu PASS khi có runtime evidence.

## 11. Traceability

| Requirement | Thành phần/luồng | Test |
|---|---|---|
| BR-01 | EffectivePlanResolver, Create | T09-01, T09-02 |
| BR-02 | SubscriptionSnapshotBuilder, Create | T09-01 và kiểm tra snapshot immutability |
| BR-03 | ContractRepository, Confirm/Activate, AuditWriter | T09-06, T09-07, T09-10 |
| BR-04 | ActivationConditionChecker, Confirm/Activate | T09-08, T09-09, T09-10 |
| BR-05 | IdempotencyService, EntitlementProvisioner, BillingScheduleCreator | T09-04, T09-05, T09-11 đến T09-15 |
| BR-06 | Controller middleware/Policy, ActorContext | T09-17, T09-18 |
| SUB-AC-02 | Create → Confirm → Activate | Toàn bộ T09-01 đến T09-20 |

## 12. Dependency và điểm cần xác nhận

| Dependency | Cần có trước implementation | Ảnh hưởng nếu chưa chốt |
|---|---|---|
| T07 — DB Design | Contract/snapshot/evidence/idempotency schema; FK, unique keys, indexes; tenant scope; transaction boundary | Không thể chốt repository methods, lock strategy và atomicity |
| T08 — State Machine | State, transition, guard, actor/action, terminal/pending states | Không thể chốt transition code hoặc response status |
| Leader/business owner | Customer verification source; meaning of confirm/sign; evidence type; collection/authorization rule; separation of duties | Không thể hoàn thiện guards |
| BE-2 | Route, request/response, permission middleware, error contract, callback contract | Không thể chốt controller/API contract |
| Invoicing/Payment owner | Initial schedule ownership, evidence source, invoice/payment boundary | Không thể khẳng định lịch phí hoặc payment đã tích hợp |
| FE | UI states, evidence input, conflict/pending/replay behavior | Không thể hoàn thiện end-to-end acceptance |

### 12.1. Các câu hỏi cần chốt
1. State machine chính thức có pending_confirmation không?
2. Confirm là khách ký/xác nhận, nhân viên ghi nhận, hay bước phê duyệt?
3. Nguồn authoritative cho customer verification là gì?
4. Evidence ký và evidence thu đầu/ủy quyền lưu ở đâu, ai xác thực?
5. Ai được activate; có bắt buộc creator khác activator không?
6. Snapshot JSON hay bảng con; fields nào được đóng băng?
7. Initial billing schedule thuộc SUB-MF-02 hay SUB-MF-03; khi nào được coi là tạo thành công?
8. Idempotency scope và retention/recovery policy là gì?
9. Tenant/business scope lấy từ đâu?
10. Audit phải cùng transaction hay có durable outbox/audit sink?

## 13. Definition of Ready cho implementation

Chỉ chuyển từ thiết kế sang code khi:
- T07 được DB owner duyệt, bao gồm unique/idempotency keys và concurrency strategy.
- T08 được Leader/owner duyệt state machine và transition guards.
- Customer verification và signing/evidence source đã xác định.
- Initial collection/authorization và initial billing schedule boundary đã thống nhất.
- Permission, ownership, tenant và separation-of-duties matrix đã duyệt.
- BE-2 chốt API/error contract; FE xác nhận pending/conflict/replay behavior.
- Có test database và test cases cho concurrency/idempotency trên DBMS mục tiêu.

## 14. Kết luận

T09 đề xuất một Use Case Service điều phối ba thao tác create, confirm và activate; các collaborator chịu trách nhiệm riêng cho effective plan, customer eligibility, snapshot, activation evidence, entitlement, initial billing schedule, idempotency và audit. Repository là ranh giới persistence; transaction bảo vệ thay đổi atomic; optimistic revision dùng cho cập nhật cạnh tranh; row lock kết hợp idempotency và unique business keys dùng cho activation.

Đây là **thiết kế kiến trúc/sequence ở mức đề xuất**, không xác nhận các class, bảng, API, permission hoặc payment integration đã tồn tại. Các phần phụ thuộc T07/T08 và quyết định nghiệp vụ phải được duyệt trước implementation.
