# ERP.Core — Hướng dẫn tính năng mẫu cho 24 phân hệ

Ngày triển khai: 15/12/2026. **Bắt buộc đọc trước khi sửa mẫu.**

Mỗi module có một bài thực hành nghiệp vụ riêng, chạy được với ba nhóm tính năng: tạo/list/sửa bản nháp; kiểm tra đặc thù qua queue; xem kết quả theo revision, snapshot bất biến và audit. Mẫu có comment tại điểm quyết định kỹ thuật và README đọc code theo từng bước.

Đây là vùng học tập trong các bảng `training_*`. Không ghi sổ, trừ tồn, thu/hoàn tiền, gửi email hoặc ký hợp đồng thật. Không có model giả được gắn nhãn “AI hoàn thành”. Hai task AI của mỗi module vẫn phải tự huấn luyện theo [chuẩn AI](AI_REQUIREMENTS_STANDARD.md).

Có [Tài khoản và dữ liệu lớp học](STUDENT_ACCOUNTS.md): 2 SV/module, 3 bản nháp/SV, mật khẩu riêng ở file private.

## 1. Chạy và mở giao diện

Với cấu hình MySQL hiện có:

```bash
docker compose --profile mysql up -d --no-build db_mysql app examples-worker scheduler
docker compose --profile mysql exec -T app php artisan migrate
docker compose --profile mysql exec -T app php artisan optimize:clear
docker compose --profile mysql exec -T app php artisan modules:list
```

Nếu chưa có image `erp-app:latest`, build theo [README](README.md) trước. Khi thay dependency phải build đồng bộ image cho các worker. Không cần tải model để chạy validator mẫu.

Đăng nhập tại [localhost:8080](http://localhost:8080). Trong 23 module ngoài AI, launcher dẫn tới trang mẫu. Module AI giữ trang RAG hiện có và thêm tab **Thực hành có chú thích**; đường trực tiếp là `/modules/ai/examples`.

Tài khoản cần `access <TênModule>`. Leader/quản trị có shell có thể cấp cho **user đã tồn tại**:

```bash
docker compose --profile mysql exec -T app php artisan examples:grant student@example.invalid Sales
```

Thay email mẫu bằng user thật đã có trên môi trường của nhóm. Quyền này mở cả module, không chỉ sandbox; không cấp hàng loạt để né RBAC. Lệnh không tự tạo tài khoản và không nâng thành Super Admin. Tạo quản trị ban đầu theo README chỉ dành cho môi trường của nhóm.

Thử giao diện:

1. Mở module, đọc **Cách làm mẫu**, **Yêu cầu phân hệ**, **Quy trình kỹ thuật** và **Chuẩn tự build model**.
2. Giữ JSON mẫu hợp lệ, nhập tên, lưu bản nháp.
3. Bấm đưa revision vào queue; quan sát chờ → đang kiểm tra → đạt/cần xem lại.
4. Đổi dữ kiện theo `Examples/fixtures.json → needs_attention`, lưu revision mới và chạy lại.
5. Mở hai tab cùng record, sửa một tab rồi gửi tab cũ: server trả 409. Không sửa revision ở client để né kiểm tra.
6. Xem run, mở từng snapshot lịch sử và audit. Snapshot chỉ đọc; muốn dùng lại phải tạo revision mới. Run của revision cũ không áp vào bản mới.

Các trang mẫu chỉ dùng CSS/JS nội bộ, có CSP same-origin và no-store. Polling cập nhật text, không dùng `innerHTML` và không reload làm mất dữ liệu đang sửa.

## 2. Bản đồ tính năng mẫu theo module

| Module | Logic đặc thù chạy trong job | Code và chú thích riêng |
| --- | --- | --- |
| Accounting | Cân Nợ/Có bằng integer minor units, kiểm tra dòng hai phía và lệch tổng | [Hướng dẫn](Modules/Accounting/Examples/README.md) |
| Invoicing | Tổng nhiều dòng, tham số tax basis points, làm tròn khai báo và đối chiếu tổng | [Hướng dẫn](Modules/Invoicing/Examples/README.md) |
| CRM | Chuẩn hóa email, tìm trùng exact-match, không tự merge | [Hướng dẫn](Modules/CRM/Examples/README.md) |
| Sales | Báo giá, chiết khấu theo dòng và hiệu lực snapshot | [Hướng dẫn](Modules/Sales/Examples/README.md) |
| Purchase | Đặt–nhận–hóa đơn, partial receipt và lượng vượt nhận | [Hướng dẫn](Modules/Purchase/Examples/README.md) |
| Inventory | Khả dụng sau đặt giữ, phát hiện thiếu lượng; không đổi tồn thật | [Hướng dẫn](Modules/Inventory/Examples/README.md) |
| POS | Tiền cần thu/tiền đưa/tiền thừa, không gọi payment | [Hướng dẫn](Modules/POS/Examples/README.md) |
| Ecommerce | Giá thay đổi, thiếu tồn, SKU trùng trước checkout | [Hướng dẫn](Modules/Ecommerce/Examples/README.md) |
| Subscriptions | Kỳ phí, business key và phát hiện kỳ đã có invoice trong snapshot | [Hướng dẫn](Modules/Subscriptions/Examples/README.md) |
| Employees | Checklist onboarding có policy fixture và bước chưa hoàn tất | [Hướng dẫn](Modules/Employees/Examples/README.md) |
| Timesheets | Thời lượng, khoảng nửa mở và giờ chồng lấn | [Hướng dẫn](Modules/Timesheets/Examples/README.md) |
| Planning | Ca ngoài khả dụng và xung đột cùng resource/ngày | [Hướng dẫn](Modules/Planning/Examples/README.md) |
| Project | Dependency thiếu node, vòng và topological order | [Hướng dẫn](Modules/Project/Examples/README.md) |
| Manufacturing | Nhu cầu nguyên liệu theo BoM một cấp và thiếu hụt | [Hướng dẫn](Modules/Manufacturing/Examples/README.md) |
| Helpdesk | Deadline elapsed theo policy rõ ràng, không giả lịch giờ hành chính | [Hướng dẫn](Modules/Helpdesk/Examples/README.md) |
| Documents | Cây thư mục có parent tồn tại và không cycle | [Hướng dẫn](Modules/Documents/Examples/README.md) |
| Knowledge | Tham chiếu nguồn, version hiện hành và trạng thái công bố snapshot | [Hướng dẫn](Modules/Knowledge/Examples/README.md) |
| Discuss | Mention có trong thành viên snapshot, không tự giao task | [Hướng dẫn](Modules/Discuss/Examples/README.md) |
| Sign | Thứ tự tuyến ký và dữ kiện hồ sơ; không xác minh chữ ký thật | [Hướng dẫn](Modules/Sign/Examples/README.md) |
| Website | Slug/block allowlist, plain-text content, không public trang | [Hướng dẫn](Modules/Website/Examples/README.md) |
| EmailMarketing | Consent/suppression/deduplicate audience, không gửi mail | [Hướng dẫn](Modules/EmailMarketing/Examples/README.md) |
| Dashboard | KPI tổng từ dòng nguồn, tỷ lệ gộp và mẫu số 0 | [Hướng dẫn](Modules/Dashboard/Examples/README.md) |
| Studio | Kiểu field allowlist, tên trùng/field hệ thống, không eval/SQL | [Hướng dẫn](Modules/Studio/Examples/README.md) |
| AI | Citation ID, quote nguyên văn và version; chưa kiểm chứng semantic entailment | [Hướng dẫn](Modules/AI/Examples/README.md) |

Fixtures chỉ phục vụ kiểm thử code, không phải dataset train/test đạt DATA-04. Các policy/giá/tồn/quyền nguồn trong fixture không được tin nếu lấy từ client khi làm nghiệp vụ thật.

## 3. Cấu trúc và thứ tự đọc code

```text
Modules/<Code>/Examples/
├── Workflow.php        # Rules + fixture + domain evaluation; có comment ranh giới riêng
├── fixtures.json       # Ca hợp lệ và ca cần xem lại; dữ liệu giả
├── ai_contract.json    # Hai task AI: input/target/model/output, CHƯA IMPLEMENT
└── README.md           # Hướng dẫn riêng, điều phải xây tiếp

app/Training/
├── Routes.php          # Khai báo route từ module, auth/can; scanner bọc module.active
├── ProtectExamples.php # CSP local/no-store; không thay ACL hoặc firewall server
├── Controller.php      # HTTP validation, response allowlist, docs path allowlist
├── Workflow.php        # Interface/base + root/nested key whitelist
├── Drafts.php          # Row ACL, transaction, unique key, revision, audit, afterCommit
├── CheckDraft.php      # Worker: lease/token, kiểm lại quyền/version, tính ngoài lock
├── FixedPoint.php      # Decimal bằng integer, miền số học/làm tròn khai báo
├── DependencyGraph.php # Kahn DAG: duplicate/missing/cycle, không đệ quy vô hạn
├── Record.php
├── Revision.php
├── Run.php
└── Audit.php
```

Shared runtime chỉ gom quy trình kỹ thuật giống nhau. Logic nghiệp vụ ở từng `Modules/.../Examples/Workflow.php`, không tạo một “God service” gom rule của mọi module. Khi làm đầy đủ, entity/migration/services của nghiệp vụ phải thuộc module sở hữu dữ liệu.

## 4. Những quyết định kỹ thuật không được bỏ qua

### Quyền và dữ liệu tin cậy

Route mặc định module phía server; payload không được chọn class/namespace/owner/status. `auth` và `can:access ...` chỉ bảo vệ cấp module; mọi query record/status phải thêm owner/module scope. Vùng thực hành cố ý không cho Super Admin bỏ qua owner scope.

Khi mở rộng thành nghiệp vụ thật, giá, tồn, membership, published/readable, consent và lịch sử chứng từ phải query từ server có ACL. Các field cùng tên trong fixture chỉ mô phỏng đầu vào, không phải bằng chứng quyền hoặc số dư.

### Transaction, idempotency và revision

- Create có unique index owner–module–key, audit cùng transaction. Bắt unique violation sau rollback để xử lý race.
- `creation_hash` bất biến bảo vệ request tạo ban đầu; `payload_hash` thay theo revision. Không dùng hash mutable để quyết định replay của create cũ.
- Snapshot title/payload/hash được lưu ở `training_revisions` cùng transaction; API lịch sử chỉ đọc qua parent có quyền. Guard model chặn sửa/xóa riêng; không dùng bulk SQL để bypass. Migration nâng cấp chỉ chụp bản hiện tại và ghi origin legacy, không bịa lại dữ liệu cũ.
- Update nhận expected revision, khóa record rồi so sánh; conflict trả 409. Không tự retry ghi đè bằng revision mới mà không cho người dùng xem lại.
- Queue request có unique key trên record–request key. Cùng key khác revision bị chặn; duplicate delivery không tạo thêm audit kết quả.
- Thứ tự lock khi chạm cả hai bảng là **record → run**, tránh deadlock do hai luồng đảo thứ tự.

### Queue và lỗi giữa các bước

Job nhận ID, không nhận token/file/user object; input được lấy từ snapshot revision bất biến. Dispatch sau commit; tính toán ngoài lock; kiểm tra lại quyền/source/hash/revision trước và sau. Token bảo vệ kết quả thuộc lần chạy; source đổi làm run expired.

`examples-worker` chỉ nghe queue `examples`, timeout 60s; lease 120s; retry-after 1500s. Scheduler đánh dấu running >3 phút hoặc queued >30 phút thành failed; người dùng yêu cầu lại bằng key mới sau khi xem nguyên nhân.

Mẫu có xử lý dispatch lỗi và tác vụ bỏ dở, **không cung cấp exactly-once delivery**. Production với hiệu ứng ngoài DB cần transactional outbox/inbox, unique business key và reconciliation theo yêu cầu phân hệ. Không đặt charge/ghi sổ/gửi thư thật vào `evaluate()` rồi nghĩ token là đủ.

Run table giữ trạng thái/kết quả/lỗi; audit riêng ghi các thay đổi nháp và các mốc kiểm tra. Không dump payload/PII vào log. Lỗi UI có mã, không trả stack trace; môi trường công bố phải cấu hình `APP_DEBUG=false`.

### Tiền, thời gian và hiển thị

`FixedPoint` mẫu chỉ dùng 2 số lẻ, lượng nguyên, rounding half-up và miền số học giới hạn đã khai báo. Không mặc định đây là policy tiền/thuế của mọi doanh nghiệp; quantity phân số và currency precision khác phải có giải pháp riêng.

Timesheets/Planning fixture dùng phút trong một ngày UTC, chưa giải bài toán DST/qua ngày. Helpdesk chỉ xử lý clock_type elapsed; chưa phải business calendar SLA. Không đổi nhãn để tuyên bố đã hỗ trợ các ca chưa có code.

Blade escape text/JSON; polling dùng `textContent`. Guide chỉ đọc file từ allowlist, không nhận đường dẫn tự do. Nếu sau này render Markdown/HTML/model output, phải dùng sanitizer/allowlist đã kiểm chứng, không tự viết regex XSS rồi render raw.

## 5. Xây tiếp hai task AI đúng quy trình

Mỗi `ai_contract.json` ghi đúng hai AI-01/02 của [bộ yêu cầu](REQUIREMENTS.md). Nó là tài liệu thiết kế, **không phải implementation**, model registry hay một cờ chứng nhận chất lượng. Không đổi `implementation_status` thành ready để thay huấn luyện.

1. Chốt G0: nguồn, policy, dữ liệu hợp pháp, feature/cutoff, metric/hardware.
2. Xây dataset/nhãn/split chống leakage, tối thiểu DATA-04.
3. Viết train/eval/infer, học tham số thực, nộp checkpoints, hai baseline, hai ablation và error analysis.
4. Tích hợp model server do nhóm tự vận hành; validate schema/output, snapshot và confidence; giữ model registry/checksum.
5. Gợi ý có trạng thái riêng và người duyệt; không tự áp vào chứng từ.
6. Module AI cấm API bên thứ ba ở tất cả nhánh. Nộp allowlist/deny-egress và chạy offline với trace theo LOCAL-01..03. CSP trên trang mẫu không thay network policy server; hệ thống RAG hiện hữu vẫn có các gap ghi tại [audit](IMPLEMENTATION_AUDIT.md).

Validator/citation quote matching/exact email match trong mẫu là baseline hoặc guardrail, không tính thành model AI đã tự build. Hoàn thành các mẫu chưa đạt 7 flows và 2 AI của một phân hệ.

## 6. Kiểm tra và đưa thay đổi lên repo

```bash
# Fixture rollback, kiểm tra toàn bộ 24 workflow và ranh giới kỹ thuật:
docker compose --profile mysql exec -T app php tests/Training/verify.php

# Queue/worker và HTTP thật; tạo user .invalid tạm rồi tự dọn đúng fixture:
docker compose --profile mysql exec -T app php tests/Training/live.php
```

Chạy trên môi trường phát triển của nhóm. Bộ kiểm tra không chứng minh multi-DB production, tính đúng mọi nghiệp vụ hay model quality; không thay test matrix/30 ca mỗi chức năng AI theo chuẩn chung.

SV sửa tại fork, nộp PR có nguồn, FR/MF/RQ, migration và kết quả kiểm tra. Chỉ Leader tích hợp repo gốc và chạy thay đổi trên môi trường chung. Không dùng `migrate:fresh`, `down -v` hoặc reset database để làm các mẫu chạy được.
