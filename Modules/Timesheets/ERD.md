# ERD của phân hệ Timesheets

**Bản thiết kế W4 ngày 24/12/2026** · MySQL · Phạm vi MF-01 đến MF-07

Đây là phương án nhóm có thể dùng để thảo luận trước khi tạo bảng. Các tên bắt đầu bằng `tsh_` là tên đề xuất. Những mã từ phân hệ khác chỉ là tham chiếu cho đến khi các nhóm thống nhất cách kết nối. Xem [khai báo thiết kế](CUSTOMIZATION.md) và [các điểm cần xác nhận](CHO-XAC-NHAN.md).

## Đọc sơ đồ qua một ví dụ

Nhân viên làm từ 22h ngày thứ nhất đến 2h ngày hôm sau. Giả sử hai ngày đều được phép ghi giờ và múi giờ không đổi trong ca.

1. Nhân viên bấm bắt đầu rồi dừng **một bộ đếm**. Nhân viên xác nhận để tạo **một bản ghi gốc**. Nếu hai tab cùng gửi yêu cầu, cả hai nhận lại cùng bản ghi.
2. Bản ghi gốc có **hai dòng theo ngày**. Ngày đầu có 120 phút, ngày sau có 120 phút. Nếu đi qua ranh giới hai kỳ, từng dòng thuộc kỳ chứa ngày của nó.
3. Khi nộp bảng tuần, hệ thống giữ nội dung từng dòng tại thời điểm nộp. Nếu quản lý chấp nhận dòng thứ nhất và từ chối dòng thứ hai, tổng duyệt hiện tại là **120 phút**. Sửa và nộp lại dòng thứ hai không thay đổi quyết định của dòng thứ nhất.
4. Khi dòng thứ hai cũng được duyệt, tổng của cả ca là **240 phút**. Chưa thể kết luận bao nhiêu phút được tính phí khi chưa có quy tắc billable và đơn giá.

**Phân biệt hai khái niệm.** `tsh_entries` cho biết một lần nhập tay hoặc xác nhận Timer đã tạo ra bản ghi nào. `tsh_days` cho biết phần giờ thuộc ngày và kỳ nào. Cách tách này dung hòa câu 6 với TSH-RQ-CORE-02. Cần đối chiếu cách hiểu “một entry” với thầy trước khi tạo migration.

![Quan hệ giữa các bảng Timesheets](ERD.png)

## Quan hệ chính

`PK` là khóa chính. `FK` là khóa ngoại trong Timesheets. `UK` là khóa duy nhất. Ký hiệu `?` trong bảng giải thích là trường có thể trống. Trong Mermaid, `||` là đúng một, `o|` là không hoặc một, `o{` là không hoặc nhiều, `|{` là ít nhất một.

```mermaid
erDiagram
    tsh_timers o|--o| tsh_entries : "tạo sau xác nhận"
    tsh_entries ||--|{ tsh_days : "tách theo ngày"
    tsh_periods ||--o{ tsh_days : "chứa"
    tsh_periods ||--o{ tsh_submissions : "nhận"
    tsh_submissions ||--|{ tsh_reviews : "gồm"
    tsh_days ||--o{ tsh_reviews : "lưu phiên bản"
    tsh_days ||--o{ tsh_adjustments : "điều chỉnh"
    tsh_reviews o|--o{ tsh_adjustments : "tham chiếu nếu đã duyệt"
    tsh_reviews ||--o{ tsh_handoffs : "bàn giao"
    tsh_days ||--o{ tsh_ai_runs : "yêu cầu gợi ý"

    tsh_timers {
        bigint id PK
        string employee_ref
        string task_ref
        datetime started_at
        datetime stopped_at
        string status
    }
    tsh_entries {
        bigint id PK
        bigint timer_id FK, UK
        string employee_ref
        string source
        string timezone
    }
    tsh_periods {
        bigint id PK
        string scope_ref
        date start_date
        date end_date
        string status
    }
    tsh_days {
        bigint id PK
        bigint entry_id FK
        bigint period_id FK
        date work_date
        datetime start_at
        datetime end_at
        int minutes
        string project_ref
        string task_ref
        string note
        boolean billable
        int version
        string status
    }
    tsh_submissions {
        bigint id PK
        bigint period_id FK
        string employee_ref
        int revision
        string status
    }
    tsh_reviews {
        bigint id PK
        bigint submission_id FK
        bigint day_id FK
        int day_version
        json snapshot
        string decision
        string decided_by
    }
    tsh_adjustments {
        bigint id PK
        bigint day_id FK
        bigint review_id FK
        int delta_minutes
        string reason
        string status
        string invoice_ref
    }
    tsh_handoffs {
        bigint id PK
        bigint review_id FK
        int minutes
        string rate_version
        string request_key
        string invoice_ref
        string status
    }
    tsh_ai_runs {
        bigint id PK
        bigint day_id FK
        int day_version
        string task_code
        string model_version
        string status
    }
    tsh_events {
        bigint id PK
        string entity_type
        bigint entity_id
        string actor_ref
        string action
        datetime occurred_at
    }
```

`tsh_events` dùng chung cho mọi loại hồ sơ. Cặp `entity_type, entity_id` chỉ đến đối tượng đã thay đổi. Đây là liên kết do ứng dụng kiểm tra nên sơ đồ không vẽ một khóa ngoại chung trỏ vào nhiều bảng.

## Từ điển dữ liệu vừa đủ để chia việc

Chín bảng phục vụ các luồng và một bảng nhật ký. Sơ đồ chỉ hiển thị các cột chính. Trong thiết kế dưới đây, `id` là BIGINT, khóa ngoại đồng kiểu với khóa chính, số phút là INT, ngày là DATE, thời điểm lưu theo UTC và có thông tin múi giờ để quy đổi. Dùng VARCHAR cho mã và trạng thái, TEXT cho ghi chú, DECIMAL cho giá nếu phải lưu. JSON chỉ giữ bản chụp hoặc kết quả có cấu trúc thay đổi. Các bảng có phạm vi đơn vị `scope_ref` trực tiếp hoặc thông qua bản ghi cha.

| Bảng | Mỗi dòng đại diện cho | Trường và ràng buộc cần lưu ý |
| --- | --- | --- |
| `tsh_timers` | Một lần chạy Timer | `employee_ref, project_ref, task_ref, started_at, stopped_at?, timezone, status, version`. Đề xuất `active_slot` bằng 1 khi chạy và NULL khi dừng. UNIQUE theo phạm vi, nhân viên và active_slot cho phép nhiều lần đã dừng nhưng chỉ một lần đang chạy. |
| `tsh_entries` | Một lần ghi giờ | `employee_ref, source, timer_id?, timezone, version, request_key`. UNIQUE trên `timer_id` khi có giá trị. Nhập tay để NULL. Khóa yêu cầu chống tạo lặp cả với nhập tay. |
| `tsh_periods` | Một tuần thuộc phạm vi quản lý | `scope_ref, start_date, end_date, timezone, status, closed_by?, closed_at?, version`. UNIQUE trên phạm vi và ngày bắt đầu. Kiểm tra các tuần trong cùng phạm vi không giao nhau. Không tự chọn ngày đầu tuần từ hạn nộp bài. |
| `tsh_days` | Phần giờ trong một ngày | `entry_id, period_id, work_date, start_at, end_at, minutes, project_ref?, task_ref?, note, billable?, status, version`. UNIQUE trên `entry_id, work_date`. Chỉ nháp gợi ý chưa hoàn thiện mới có thể thiếu dự án hoặc task. Trước khi nộp phải có đủ thông tin và quyền. `billable = NULL` nghĩa là chưa xác định. |
| `tsh_submissions` | Một lần một nhân viên nộp trong tuần | `period_id, employee_ref, revision, submitted_at, status, request_key`. UNIQUE trên kỳ, nhân viên và revision trong cùng phạm vi. Thu hồi giữ lại lần nộp cũ. |
| `tsh_reviews` | Một dòng thuộc một lần nộp, kèm kết quả duyệt | `submission_id, day_id, day_version, snapshot, decision, assigned_to?, decided_by?, decided_at?, reason?`. UNIQUE trên `submission_id, day_id`. Bản chụp chứa người, dự án, công việc, ngày, phút, ghi chú và phiên bản gốc lúc nộp. Không sửa bản chụp khi thay đổi quyết định. |
| `tsh_adjustments` | Một yêu cầu điều chỉnh | `day_id, review_id?, delta_minutes, reason, requested_by, decided_by?, status, invoice_ref?, version`. Nếu có review_id, kết quả đó phải thuộc chính day_id được điều chỉnh và đã được duyệt. Khoản chênh lệch có dấu, khác với thời lượng làm việc phải dương. Lưu căn cứ và phản hồi từ Invoicing khi có. |
| `tsh_handoffs` | Một phần giờ đề nghị chuyển để tính phí | `review_id, minutes, rate_ref?, rate_version?, request_key, status, invoice_ref?, confirmed_at?`. Lưu phần mô tả đã xác nhận và nguồn nếu dùng MF-07. Giữ nguyên phiên bản giá sau khi chuyển. Thiếu giá thì chờ, chưa tính là đã bàn giao. |
| `tsh_ai_runs` | Một lần yêu cầu AI-01 hoặc AI-02 | `day_id, day_version, task_code, requested_by, cutoff, input_hash, source_refs, model_version, status, output?, decision_by?, reason?`. Bổ sung thời điểm, mã yêu cầu, phiên bản schema, checkpoint, tokenizer, phạm vi quyền, độ tin cậy hoặc lý do từ chối. Lưu quyết định của người dùng tách khỏi kết quả gốc. |
| `tsh_events` | Một thao tác cần truy vết | `scope_ref, entity_type, entity_id, actor_ref, action, before_state, after_state, reason?, occurred_at, request_key, payload_hash`. Chỉ nối thêm lịch sử. Ghi thay đổi cùng giao dịch với hồ sơ, tránh chép dữ liệu nhạy cảm vào nhật ký. |

## Khi hai người thao tác cùng lúc

| Tình huống | Cách giữ dữ liệu đúng |
| --- | --- |
| Hai tab dừng Timer | Khóa bản ghi khi dừng. Nếu đã dừng, trả mốc cũ. Chỉ tạo nháp khi xác nhận. Khóa duy nhất trên `timer_id` ngăn tạo bản gốc thứ hai. |
| Hai lần lưu giờ giao nhau | Kiểm tra theo đúng nhân viên trên cùng phạm vi trong giao dịch có khóa phù hợp. Hai khoảng trùng khi đầu A nhỏ hơn cuối B và đầu B nhỏ hơn cuối A. Hai khoảng tiếp giáp được phép theo mẫu. Khóa UNIQUE một mình không phát hiện khoảng chồng lấn. |
| Bản cũ sửa sau khi nộp | So phiên bản. Trước duyệt, thu hồi rồi mới sửa. Sau khi duyệt một phần, chỉ nộp lại dòng bị từ chối đã sửa. Mỗi dòng chỉ được tính một lần theo quyết định còn hiệu lực. |
| Có nhiều yêu cầu tính phí | Khóa dòng duyệt, kiểm tra tổng số phút đã chuyển và đang giữ chỗ. Chặn chuyển vượt phần đủ điều kiện, kể cả khi mã yêu cầu khác. Gửi lại cùng mã chỉ trả kết quả cũ. Phản hồi chưa rõ thì giữ chờ đối soát. |
| Nguồn AI thay đổi | So `day_version`, phiên bản nguồn và quyền trước khi dùng. Đánh dấu đề xuất hết hiệu lực nếu không còn khớp. |

**Chỉ mục đề xuất.** Tra cứu bản gốc theo nhân viên và phạm vi, dòng ngày theo kỳ và ngày, kết quả theo dòng và phiên bản, các lần bàn giao theo kết quả và trạng thái, AI theo dòng và chức năng. Mã yêu cầu ghi cần duy nhất trong phạm vi thao tác và chủ thể. Gửi lại cùng mã nhưng khác nội dung phải bị từ chối.

## Dữ liệu do phân hệ khác giữ

| Nguồn | Timesheets cần gì? |
| --- | --- |
| Tài khoản ERP và Employees | Đối chiếu người đăng nhập, nhân viên, đơn vị và người có quyền xử lý. Không đồng nhất ID tài khoản với ID nhân viên khi chưa có hợp đồng. |
| Project | Dự án, task, quyền ghi giờ và quản lý phụ trách. |
| Planning | Lịch dự kiến và khả dụng để đối chiếu. |
| Hợp đồng và Invoicing | Nguồn đơn giá cần xác nhận, phần giờ được chấp nhận, mã hóa đơn và kết quả xử lý điều chỉnh. |

Câu 18 chưa chốt cách tích hợp. Các mã `*_ref` trên sơ đồ không tự tạo bảng nhân viên, dự án hay hóa đơn mới và chưa đặt FK vật lý sang bảng của nhóm khác. Không dùng các bảng `training_*` để lưu nghiệp vụ thật.
