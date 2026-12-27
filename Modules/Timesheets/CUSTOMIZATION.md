# Khai báo thay đổi phân hệ Timesheets

**W4 · 24/12/2026 · Bản để nhóm và giảng viên xem xét**

Nhóm em triển khai đủ **5 luồng nghiệp vụ cùng 2 luồng AI**. Mục tiêu điểm là định hướng của nhóm. Kết quả chấm và nghiệm thu do giảng viên quyết định.

**Trạng thái hiện tại.** Cả bốn thành viên đã mở được trang mẫu. Bản mã nguồn nhóm được đối chiếu ở commit `54394d0`. [Route hiện có](Routes/web.php) dẫn tới `/modules/timesheets/examples`. Màn hình dùng dữ liệu thực hành `training_*`, chưa chứng minh các luồng thật hoặc hai mô hình đã chạy. Tài liệu này mô tả thiết kế, chưa có migration hay kết quả nghiệm thu kèm theo.

**Cách đọc.** “Theo đề” là nội dung trong tài liệu ERP.Core. “Nhóm chọn” là đáp án tô màu trong `CAUHOI_NGHIEPVU(1).docx` và xác nhận của nhóm trưởng ngày 24/12. Dấu x cũ ở lựa chọn khác không thay đáp án tô màu. “Đề xuất” là phương án kỹ thuật để review. “Chờ xác nhận” giữ nguyên những điểm chưa đủ căn cứ. G0 là bước chốt bài toán trước khi hiện thực chính sách hoặc huấn luyện AI.

## 1. Mã thay đổi và người phụ trách

Dùng luôn mã MF để theo dõi thay đổi. Phân công theo bảng W4. Nhóm trưởng điều phối dữ liệu chung, phân quyền, tích hợp và báo cáo.

| Phụ trách | Mã | Phần bàn giao cho nhóm |
| --- | --- | --- |
| Huỳnh Gia Huy (nhóm trưởng) | MF-03 | Kỳ tuần, lần nộp, kết quả duyệt từng dòng và tổng đã duyệt cho MF-04/05. |
| Trần Hữu Nam | MF-02, MF-04 | Bộ đếm trả bản ghi cho MF-01. Phiếu điều chỉnh giữ liên kết tới giờ gốc và hóa đơn nếu có. |
| Phan Cảnh Hậu | MF-01, MF-06 | Ghi giờ, tách theo ngày và gợi ý task. Bàn giao dòng đủ dữ liệu để nộp. |
| Lâm Minh Phú | MF-05, MF-07 | Phần giờ đủ điều kiện chuyển phí, mô tả có nguồn và kết quả bàn giao. |

## 2. Truy vết yêu cầu

Đối chiếu [đề Timesheets](REQUIREMENTS.md), bản 2.0 rà soát ngày 15/12/2026, mục 3–7 và 9–13. Mỗi dòng trong bảng nối yêu cầu chức năng, luồng thực hiện, điều kiện nghiệm thu và ràng buộc tương ứng.

| Chức năng | Luồng | Nghiệm thu | Ràng buộc | Phỏng vấn |
| --- | --- | --- | --- | --- |
| TSH-FR-01 | TSH-MF-01 | TSH-AC-01 | TSH-RQ-CORE-01 | C2–6, C30 |
| TSH-FR-02 | TSH-MF-02 | TSH-AC-02 | TSH-RQ-CORE-02 | C5–8, C30 |
| TSH-FR-03 | TSH-MF-03 | TSH-AC-03 | TSH-RQ-CORE-03 | C1, C9–12, C27–29 |
| TSH-FR-04 | TSH-MF-04 | TSH-AC-04 | TSH-RQ-CORE-04 | C13–14, C29b |
| TSH-FR-05 | TSH-MF-05 | TSH-AC-05 | TSH-RQ-CORE-05 | C14–16 |
| TSH-FR-06 | TSH-MF-06 | TSH-AC-06 | TSH-AI-01-RQ-01 đến 10 | C19–23 |
| TSH-FR-07 | TSH-MF-07 | TSH-AC-07 | TSH-AI-02-RQ-01 đến 10 | C19–20, C24–26, C31a–b |

C17–18 là vấn đề tích hợp dùng chung. C19–20 ghi nhận thông tin thầy đã cung cấp và phạm vi tính điểm. C22 và C31a đi sâu vào từng nguồn dữ liệu.

## 3. Phần mềm tham khảo và giới hạn bằng chứng

Dẫn theo [danh mục nguồn của dự án](../../REFERENCE_SOURCES.md) và mục 11, 13 của đề. Các trang tài liệu trực tuyến không ghi số bản phát hành cụ thể trong danh mục. Nhóm dùng mốc rà soát của tài liệu ERP.Core, không suy ra phiên bản sản phẩm.

| Mã nguồn và trang | Luồng | Hành vi có căn cứ |
| --- | --- | --- |
| ERPNEXT-TIME, [ERPNext Timesheet](https://docs.frappe.io/erpnext/timesheets), tài liệu trực tuyến được dự án kiểm tra 15/12/2026 | 01, 02, 03, 05 | Ghi giờ theo dự án và task, Timer, nộp, thông tin đơn giá và lập hóa đơn từ giờ tính phí. Không xác định tuyến duyệt của lớp. |
| ERPNEXT-AMEND, [Edit Submitted Document](https://docs.frappe.io/erpnext/edit-submitted-document) | 04 | Điều chỉnh và gửi lại hồ sơ theo quyền, có xét phụ thuộc. Không tự hủy hóa đơn cũ. |
| D365-TIME, [Dynamics 365 Project Operations, Use Copilot in time entry](https://learn.microsoft.com/en-us/dynamics365/project-operations/time/copilot-in-time-entry) | 06, 07 | Gợi ý bản ghi nháp và diễn đạt mô tả từ dữ liệu công việc. |
| D365-TIME-FAQ, [Copilot in time entry responsible AI FAQ](https://learn.microsoft.com/en-us/dynamics365/project-operations/responsible-ai/copilot-in-time-entry-faqs) | 06 | Gợi ý theo phân công, tránh nháp trùng và để người dùng quyết định. |

## 4. Quyết định từ phỏng vấn và phần cần xác nhận

Các lựa chọn của nhóm dưới đây làm căn cứ thiết kế. Với các chính sách cần xác nhận theo mục 9 và 11, nhóm trình thầy trước khi áp dụng làm quy tắc bắt buộc. file phỏng vấn thành viên nhóm: https://docs.google.com/document/d/1ZdqyTSZEmmOqE51T2qElc44FX9ejJY9pexfgEc_L9yY/edit?usp=drive_link

| Câu | Nhóm chọn | Cách xử lý trong thiết kế |
| --- | --- | --- |
| 1A, 2B | Ba vai trò chính. Nhân viên được ghi giờ cho task thuộc dự án họ được phép tham gia và có quyền ghi giờ. | Kiểm tra cả quyền trên việc cụ thể. Việc gán quyền điều chỉnh, chốt kỳ và lập hóa đơn còn chờ thầy. |
| 3C, 5A, 30C | Nhập bắt đầu và kết thúc, hoặc bắt đầu và thời lượng. Đơn vị tối thiểu 1 phút. | Nhập tay chỉ nhận số phút nguyên dương. Câu bổ sung sau C5 có chọn làm tròn gần nhất, nhưng nhóm trưởng chưa chốt cách xử lý giây lẻ của Timer. Giữ mốc gốc, chưa áp dụng làm tròn. |
| 4C | Nhóm muốn cho phép làm thêm giờ. | Chưa có ngưỡng hoặc quy tắc vượt giờ từ thầy. Ghi giờ thực tế và tính tổng theo ngày. Chưa tự phân loại OT, áp giới hạn hoặc tính tiền làm thêm. |
| 6A, 7A, 8A | Tách ca qua ngày. Mỗi nhân viên chạy một Timer tại một thời điểm. Dừng xong phải xác nhận. | Phải dừng A trước khi bắt đầu B. Một lần chạy có tối đa một bản ghi gốc và có thể có hai phần theo ngày. |
| 9B, 10A, 11A, 12A | Nộp hằng tuần, duyệt một cấp, được thu hồi trước khi quản lý duyệt và người có quyền chủ động chốt kỳ. | Lưu phiên bản từng lần nộp. Không lấy lịch nộp bài của nhóm làm lịch khóa bảng giờ. |
| 27A, 28a–b | Dòng đã duyệt giữ nguyên. Chỉ gửi lại dòng bị từ chối đã sửa. Cấp trên duyệt giờ của quản lý. Khi đổi quản lý, người thay thế phải có quyền. | Mỗi dòng chỉ có một người duyệt hợp lệ tại một lần xử lý. Cấp trên duyệt thay cho trường hợp giờ của quản lý, không thêm bước duyệt thứ hai. |
| 13A, 14A, 29a–b | Người có quyền chốt trong phạm vi quản lý. Kỳ đã chốt không mở lại. Nhân viên yêu cầu điều chỉnh và quản lý xem xét. | Giữ nguyên giờ gốc và lý do. Nếu có hóa đơn, chuyển yêu cầu sang Invoicing và chờ kết quả. |
| 15X, 16X | Chưa quyết định căn cứ chọn đơn giá và ai xác định tính phí. | Theo đề phải giữ phiên bản giá và tuân thủ hợp đồng. Chưa rõ điều kiện thì để chờ. Không tự mặc định mọi giờ đều tính phí hoặc giá bằng 0. |
| 17A, 18X | Cùng nền ERP, mỗi nhóm làm trên repo riêng. | Chưa có xác nhận về cơ sở dữ liệu chung, bảng nguồn hay API. Xem mục 12. |
| 19X, 20 | Chưa rõ nguồn dữ liệu do thầy cung cấp. Thông tin trên lớp về điểm cộng khác nội dung repo. | Nhóm chọn đủ hai AI. Đề nghị thầy xác nhận tiêu chí chấm. Không lược bỏ MF-06/07. |
| 21A, 22X, 23C | Bấm nút để gợi ý. Khi chưa đủ chắc chắn, cho bổ sung ghi chú hoặc tự chọn. | Chỉ sử dụng task có quyền. Nguồn huấn luyện AI-01 chưa xác định. |
| 24C, 25A, 26A | Nhân viên và quản lý có thể yêu cầu sinh mô tả trong phạm vi quyền, từng dòng một. | Quản lý dự án xác nhận trước bàn giao. Không tự sửa số giờ hoặc kết quả duyệt. |
| 31aX, 31bX | Chưa có nguồn cặp ghi chú và mô tả đã duyệt, chưa có danh sách nội dung cấm. | Chưa đủ căn cứ để chấp nhận đầu ra AI-02 gửi khách. Không gửi ghi chú nội bộ ra ngoài. |

## 5. Phạm vi đợt W4

Đợt này nhóm đối chiếu yêu cầu, thiết kế dữ liệu, chia trách nhiệm và chuẩn bị ca kiểm tra. Phần tiếp theo là triển khai các màn hình ghi giờ, Timer, nộp và duyệt, điều chỉnh, bàn giao và hai chức năng AI có người xác nhận. Ghi giờ thực tế thuộc Timesheets. Lịch dự kiến thuộc Planning. Tính lương, chấm công sinh trắc học và tự phát hành hóa đơn nằm ngoài phạm vi hiện tại.

**Ưu tiên trước khi viết code.** Nhóm trưởng cùng TV2 và TV3 thống nhất cách nhận diện bản ghi gốc và dòng ngày. TV4 đối chiếu phiên bản giờ được duyệt cần dùng để bàn giao. TV3 và TV4 đánh giá khả năng tiếp cận dữ liệu cho từng AI ngay từ W4.

## 6. Màn hình, route và phản hồi đề xuất

Giữ đường dẫn mẫu hiện tại. Bảng sau là thiết kế mới, chưa đăng ký trong Laravel. Ghép đường dẫn với `/modules/timesheets` và tên route với `modules.timesheets.`. Mọi thao tác ghi nhận mã yêu cầu. Khi thay đổi hồ sơ có sẵn, gửi kèm phiên bản đang xem.

| MF | Method và đường dẫn | Tên rút gọn | Dữ liệu gửi và kết quả |
| --- | --- | --- | --- |
| 01 | GET `/entries` | `entries.index` | Kỳ và dự án. Trả danh sách theo quyền, tổng cá nhân, tổng dự án và form nhập. |
| 01 | POST `/entries` | `entries.store` | Dự án, task, ngày, múi giờ, giờ bắt đầu, kết thúc hoặc phút, ghi chú. Trả mã gốc và các dòng ngày. |
| 01, 03 | PATCH `/days/{day}` | `days.update` | Dòng nháp hoặc bị trả lại được phép sửa. Trả phiên bản mới. |
| 02 | POST `/timers` | `timers.start` | Task hợp lệ. Trả mã Timer và mốc bắt đầu của máy chủ. |
| 02 | POST `/timers/{timer}/stop` | `timers.stop` | Trả khoảng thời gian để xác nhận. Gửi lại không cộng giờ. |
| 02 | POST `/timers/{timer}/confirm` | `timers.confirm` | Lưu nháp một lần. Trả cùng mã gốc nếu đã xác nhận. |
| 03 | GET `/periods/{period}` | `periods.show` | Xem bảng cá nhân hoặc hàng chờ duyệt trong phạm vi quyền. |
| 03 | POST `/periods/{period}/submissions` | `submissions.store` | Danh sách mã dòng và phiên bản hợp lệ. Trả lần nộp và kết quả kiểm tra. |
| 03 | POST `/submissions/{submission}/withdraw` | `submissions.withdraw` | Thu hồi trước khi duyệt. Giữ lịch sử và đưa dòng về nháp. |
| 03 | POST `/reviews/{review}/decision` | `reviews.decide` | Duyệt hoặc từ chối một dòng, nêu lý do từ chối. Trả trạng thái và tổng được duyệt. |
| 03 | POST `/periods/{period}/close` | `periods.close` | Kiểm tra quyền và phiên bản. Lưu người chốt, thời điểm và trạng thái. |
| 04 | POST `/days/{day}/adjustments` | `adjustments.store` | Số phút điều chỉnh và lý do. Máy chủ lấy hồ sơ gốc cùng tham chiếu hóa đơn. |
| 04 | POST `/adjustments/{adjustment}/decision` | `adjustments.decide` | Người có quyền xem xét, lưu quyết định, lý do và tình trạng đối soát. |
| 05 | GET `/billing` | `billing.index` | Xem phần giờ đã duyệt, được tính phí, đang chờ và đã bàn giao theo dự án, kỳ. |
| 05 | POST `/handoffs` | `handoffs.store` | Chọn phần giờ đủ điều kiện. Máy chủ đối chiếu giá, quyết định duyệt và phần đã chuyển. Trả mã bàn giao và trạng thái. |
| 06, 07 | POST `/days/{day}/ai-runs` | `ai.store` | AI-01 hoặc AI-02. Kiểm tra quyền nguồn, tạo yêu cầu và trả 202 kèm mã theo dõi. |
| 06, 07 | GET `/ai-runs/{run}` | `ai.show` | Trả trạng thái, nguồn được xem, đề xuất và cảnh báo. |
| 06, 07 | POST `/ai-runs/{run}/decision` | `ai.decide` | Xác nhận hoặc từ chối, kiểm tra lại phiên bản và quyền trước khi áp dụng. |

Đề xuất phản hồi API gồm 200 khi đọc hoặc sửa, 201 khi tạo, 202 khi chờ xử lý. Với giao diện Blade, có thể chuyển hướng về chi tiết sau lưu. Từ chối truy cập trái quyền, 404 khi module tắt, 409 khi xung đột phiên bản hoặc mã yêu cầu khác nội dung, 422 cho dữ liệu sai. Phản hồi nêu rõ trường cần sửa hoặc lý do phải tải lại.

## 7. Vai trò và phạm vi

| Vai trò chính | Được làm trong phạm vi quyền | Không tự suy rộng |
| --- | --- | --- |
| Nhân viên | Ghi giờ của mình, quản lý Timer, nộp và thu hồi hợp lệ, yêu cầu điều chỉnh, yêu cầu gợi ý AI. | Không tự duyệt hoặc sửa dòng đã khóa. |
| Quản lý dự án | Duyệt hoặc trả từng dòng thuộc dự án phụ trách, xem xét điều chỉnh, xác nhận mô tả cho khách. | Không suy ra quyền duyệt chính mình, quyền chốt kỳ hay quyền lập hóa đơn. |
| Người tổng hợp | Xem tổng và xuất giờ theo phạm vi được cấp. | Không mặc định có quyền điều chỉnh, chốt kỳ hoặc ghi nhận hóa đơn. |

Kiểm tra module đang bật, đăng nhập, quyền `access Timesheets` và quyền cấp bản ghi trên máy chủ. Kiểm tra lại khi xuất, chạy nền và trả kết quả. Xác định người, đơn vị và quyền từ phiên đăng nhập cùng dữ liệu gốc. Cách cấp quyền bổ sung đang chờ xác nhận. Không tạo thêm vai trò chỉ vì có thêm tên tác nhân trong luồng.

## 8. Dữ liệu và trạng thái

Xem [ERD và từ điển khóa](ERD.md) hoặc [ảnh sơ đồ](ERD.png). Đề xuất một bản ghi gốc cho một lần nhập, tách thành dòng ngày để duyệt. Bảng duyệt liên kết dòng với lần nộp và giữ bản chụp. Chỉ cộng quyết định còn hiệu lực của mỗi dòng, không cộng toàn bộ lịch sử.

| Hồ sơ | Vòng đời chính |
| --- | --- |
| Timer | Đang chạy → Đã dừng → Đã xác nhận tạo nháp. |
| Dòng ngày | Nháp → Gửi duyệt → Duyệt hoặc Từ chối. Dòng bị từ chối có thể sửa và gửi lại. Sau khóa dùng phiếu điều chỉnh. |
| Kỳ tuần | Mở → Chờ duyệt → Chốt. Theo dõi riêng từng lần nộp của từng nhân viên. Không khóa cả kỳ chỉ vì một người gửi. |
| Bàn giao | Chờ điều kiện → Chờ phản hồi → Đã xác nhận hoặc Lỗi cần đối soát. Chỉ khóa phần đã chuyển. |
| Đề xuất AI | Yêu cầu → Xếp hàng → Đang chạy → Có đề xuất, thiếu căn cứ hoặc lỗi. Lưu tiếp quyết định chấp nhận, từ chối hoặc hết hiệu lực riêng. |

## 9. Migration và phục hồi dữ liệu

1. Kiểm tra bảng, khóa, provider và trạng thái migration hiện tại. Dùng MySQL theo ghi chú lớp. Các tên bảng và khóa trong ERD cần nhóm review trước khi viết migration.
2. Tạo migration mới trong `Modules/Timesheets/Database/Migrations/`. Đăng ký qua `Providers/ModuleServiceProvider.php` của module bằng `loadMigrationsFrom` theo mục 5 và 7 [hướng dẫn custom](../../CUSTOMIZATION_GUIDE.md). Dùng Schema Builder, tránh SQL đặc thù và tránh sửa migration đã chạy.
3. Đề xuất tạo kỳ, Timer, bản ghi gốc, dòng ngày, lần nộp, kết quả duyệt, phiếu điều chỉnh, bàn giao, lần chạy AI và nhật ký theo thứ tự phụ thuộc. Bổ sung index theo ERD. Không đổi tên hoặc chuyển dữ liệu `training_*` thành dữ liệu nghiệp vụ.
4. Chạy thử bản cài mới và bản nâng cấp trên môi trường riêng có sao lưu. Đối chiếu số bản ghi, khóa và tổng phút trước/sau. Nếu lỗi, ngừng phần ghi bị ảnh hưởng, quay lại mã tương thích và phục hồi bản sao đã kiểm tra khi cần. Không tự xóa volume hoặc chạy `migrate:fresh` trên môi trường chung.

## 10. Xử lý nghiệp vụ và tác vụ nền

Các tên dưới đây là gợi ý phân tách trách nhiệm. Tận dụng thành phần có sẵn khi phù hợp.

| Xử lý | Phần chịu trách nhiệm | Kiểm soát chính |
| --- | --- | --- |
| Nhập giờ và Timer | `TimeEntryService`, `TimerService` | Giao dịch khi xác nhận, kiểm tra kỳ và trùng giờ, khóa Timer, UNIQUE trên tham chiếu Timer và mã yêu cầu. Giữ nguyên mốc máy chủ khi mất mạng. |
| Nộp và duyệt | `SubmissionService` | Khóa phiên bản khi nộp, lưu bản chụp và kiểm tra quyền từng dự án. Trả kết quả cho nhân viên. Không ghi đè quyết định cũ. |
| Điều chỉnh và tính phí | `AdjustmentService`, `HandoffService` | Giữ bản gốc, lý do, liên kết hóa đơn. Khóa phần giờ trước khi giữ chỗ, gửi cùng mã yêu cầu khi thử lại. Dùng tác vụ nền nếu cần chờ hệ thống khác. |
| AI và xuất báo cáo dài | `RunSuggestionJob` và tác vụ xuất khi có | Sau khi giao dịch thành công mới gửi mã hồ sơ vào queue. Kiểm tra lại quyền, nguồn và phiên bản trước và sau xử lý. Ghi trạng thái lỗi để tra cứu. |

**Cấu hình đang có.** Theo [Docker Compose](../../docker-compose.yml), worker chung nghe `ai-chat,ai,default` với `--timeout=1200`, `--tries=1` và `DB_QUEUE_RETRY_AFTER=1500` giây. Có thể dùng `default` cho tác vụ thường và `ai` cho tác vụ AI khi được nhóm trưởng review. Không dùng queue mẫu `examples` cho nghiệp vụ. Giới hạn thực tế của từng job cần đo trên máy chạy, luôn thấp hơn thời gian cấp lại công việc. Không tự động gửi lại yêu cầu tính phí khi chưa biết trạng thái bên nhận.

## 11. Cấu hình

Chưa đề xuất thêm biến môi trường bắt buộc. Giữ metadata [Config/config.php](Config/config.php) và cơ chế nạp module hiện hành. Theo ghi chú lớp, thêm bảng cần bổ sung vào Config. Đợi thầy chỉ rõ file và mẫu khai báo. Không tự tạo quy ước đăng ký bảng thay cho migration. Không đưa khóa bí mật vào tài liệu, mã nguồn hay PR.

## 12. Hợp đồng bàn giao và phụ thuộc

Mỗi bên dùng mã hồ sơ nguồn, phạm vi được phép, phiên bản, mã yêu cầu và trạng thái phản hồi. Các trường dưới đây mô tả thông tin cần trao đổi, chưa xác nhận tên cột hoặc endpoint của nhóm khác.

| Bên giao và bên nhận | Thông tin tối thiểu | Khi thiếu hoặc có thay đổi |
| --- | --- | --- |
| Employees, Project, Planning và MF-01/02 | Mã nhân viên, dự án, task, quyền, lịch dự kiến và thời điểm hiệu lực. | Không suy ra quyền theo tên hoặc tự tạo người dùng giả. Ngày ngoài phạm vi cần giải trình theo MF-01. Nếu nguồn chưa dùng được, hiển thị lý do. |
| MF-02 sang MF-01 | Mã Timer, người, công việc, mốc bắt đầu và dừng, múi giờ, xác nhận. | Chỉ một bản gốc. Nếu gửi lại, trả kết quả cũ. Khi ca đi qua ngày, từng phần được kiểm tra theo kỳ tương ứng. |
| MF-01 sang MF-03 | Dòng ngày, người, dự án, task, phút, ghi chú, phiên bản, kỳ. | Kiểm tra giờ âm, trùng, kỳ đã khóa, Timer chưa dừng và quyền. Khi xung đột, yêu cầu tải bản mới. |
| MF-03 sang MF-04/05 | Dòng đã duyệt, bản chụp, số phút được chấp nhận, người duyệt và trạng thái khóa. | Không đưa dòng bị từ chối vào tổng. Điều chỉnh tạo liên kết về nguồn. |
| MF-04/05 và Invoicing | Mã dòng được duyệt, số phút, bản giá, phần đã chuyển, mô tả được xác nhận nếu dùng, tham chiếu hóa đơn và điều chỉnh. | Thiếu giá, thiếu quyền hoặc phản hồi chưa rõ thì giữ chờ đối soát. Thay đổi giá sau này không sửa quá khứ. |
| MF-06 sang MF-01 | Mã dòng nháp, phiên bản, task có quyền và nguồn gợi ý. | Chỉ điền task hoặc dự án sau xác nhận, không sửa thời lượng. |
| MF-07 sang MF-03/05 | Mã dòng, phiên bản, mô tả, mã nguồn ghi chú, cảnh báo và quyết định quản lý. | Không xuất ghi chú nội bộ. Đề xuất cũ hết hiệu lực khi nguồn hoặc quyền thay đổi. |

Dùng dữ liệu giả để kiểm tra hợp đồng khi chưa có đầu nối thực tế. Ghi rõ `pending` cho phần chưa liên thông theo mục 12 của đề. Kết quả giả lập không chứng minh đã chạy xuyên phân hệ.

## 13. Kế hoạch kiểm tra theo AC

Các con số là dữ liệu thử. **Tất cả ca trong bảng đang ở trạng thái chưa chạy trên nghiệp vụ thật.** Khi thực hiện, ghi kết quả, người thử, phiên bản và đường dẫn bằng chứng trong PR hoặc báo cáo tuần.

| AC | Tình huống | Mong đợi |
| --- | --- | --- |
| TSH-AC-01 | Nhập 9h–10h rồi 10h–11h. Đổi dòng đầu thành 9h–10h10. Thử phút âm, thiếu quyền, kỳ khóa, phút lẻ khi nhập tay. | Hai khoảng liền nhau hợp lệ theo mẫu. Khi trùng 10 phút phải sửa trước khi gửi. Không nhận thời lượng âm, phút lẻ nhập tay, task không quyền hoặc kỳ khóa. |
| TSH-AC-02 | Hai tab cùng dừng rồi xác nhận một phiên 22h–2h. Mở lại sau mất kết nối. | Một bản ghi gốc. Hai dòng 120 phút nếu không đổi múi giờ hay độ lệch UTC. Không tăng tổng khi gửi lại. |
| TSH-AC-03 | Nộp 60 và 30 phút. Duyệt 60, trả 30. Sửa 30 thành 20, gửi và duyệt lại. Thử riêng thao tác thu hồi trước khi có quyết định. | Tổng lần lượt là 60 và 80. Không đếm lại 60. Giữ lịch sử lần nộp và chặn duyệt ngoài dự án. |
| TSH-AC-04 | Giảm 15 phút của dòng 60 phút đã dùng cho hóa đơn. | Giữ 60 phút gốc, lý do, phần chênh lệch và tham chiếu hóa đơn. Chờ Invoicing xử lý, không tự mở kỳ hoặc sửa hóa đơn cũ. |
| TSH-AC-05 | Có 60 phút đủ điều kiện và 30 phút nội bộ. Gửi lại cùng yêu cầu, thử gửi trùng bằng mã khác và thử thiếu giá. | Tối đa 60 phút được chuyển một lần. Thiếu giá thì giữ chờ. Không đổi lịch sử đã tính khi giá thay đổi. |
| TSH-AC-06 | Task trùng tên ở hai dự án, một quyền đã hết hạn. Thử ghi chú thiếu và model ngừng hoạt động. | Không lộ task ngoài quyền. Cho bổ sung mô tả hoặc chọn tay. Chấp nhận không làm thay đổi giờ. Cần đủ 10 RQ và bằng chứng mục 15. |
| TSH-AC-07 | Ghi chú thiếu nguồn, chứa thông tin nội bộ hoặc mâu thuẫn số giờ. Thử từ chối mô tả. | Chặn nội dung bị cấm, cảnh báo hoặc từ chối khi thiếu căn cứ. Quản lý xác nhận trước bàn giao. Giữ nguyên giờ. Cần đủ 10 RQ và bằng chứng mục 15. |

Kiểm tra bổ sung quyền từng dòng, truy cập ngoài phạm vi, tắt module, thao tác đồng thời và xử lý lại yêu cầu. Với trang mẫu, dùng [fixtures](Examples/fixtures.json) và [hướng dẫn thử](Examples/README.md). Kết quả mong đợi của `valid` là 120 phút và 60 phút tính phí. `needs_attention` cảnh báo trùng. Lưu phiên bản cũ sau khi tab khác sửa phải gặp xung đột. Báo cáo riêng các ca mẫu.

## 14. Triển khai và kiểm tra nhanh

Trên máy phát triển, đối chiếu cấu hình Docker với [README](../../README.md). Dùng profile MySQL. Sau khi đã có code và đã duyệt migration, kiểm tra trước khi triển khai bằng các lệnh đọc trạng thái sau.

```text
docker compose --profile mysql ps
docker compose --profile mysql exec -T app php artisan migrate:status
docker compose --profile mysql exec -T app php artisan route:list --path=modules/timesheets
```

Nhóm trưởng xem thay đổi, sao lưu và thử phục hồi trước khi cập nhật môi trường chung. Đồng bộ app và worker sau cập nhật. Đăng nhập bằng tài khoản đúng quyền, thử một dòng nháp, nộp, duyệt, kiểm tra tổng và hàng đợi. Khi lỗi, giữ mã yêu cầu để đối soát, dừng phần ghi bị ảnh hưởng và theo quy trình phục hồi mục 9. Nếu chỉ thay tài liệu thì không cần khởi tạo lại database.

## 15. Hai chức năng AI trong mục tiêu 9–10

Theo [chuẩn AI](../../AI_REQUIREMENTS_STANDARD.md) và [mô tả hai tác vụ](Examples/ai_contract.json). Đây là kế hoạch kiểm chứng. Chưa xác nhận nguồn dữ liệu, chưa có checkpoint và chưa đo chỉ số.

| RQ trong từng mục 13.1 / 13.2 | MF-06, TSH-AI-01 | MF-07, TSH-AI-02 |
| --- | --- | --- |
| 01. Dữ liệu và nhãn | Ghi chú, task được phép và lịch sử của chính người đó trước thời điểm dự đoán. Nhãn là task hoặc dự án người dùng chọn khi nộp. | Ghi chú và task có quyền, danh sách nội dung cấm. Nhãn là mô tả gửi khách đã được người phụ trách duyệt, có nguồn. |
| 02. Phần phải học | Tự huấn luyện mô hình xếp hạng ghi chú và task. Cho phép từ chối khi hai lựa chọn sát nhau. | Tinh chỉnh mô hình sinh mô tả có kiểm soát tiết lộ. Kiểm tra lại thời gian, tên và mốc công việc. |
| 03. Dữ liệu tối thiểu | 500 ngữ cảnh, 2.000 ứng viên, 5.000 cặp có nhãn, 100 ngữ cảnh kiểm thử. Ít nhất 30% mẫu âm là mẫu khó. Chia theo người, phiên và thời gian. | 500 cặp đã review, 100 đầu vào kiểm thử độc lập, ít nhất 20% ca thiếu hoặc mâu thuẫn nguồn. Nhóm các biến thể cùng nguồn vào một tập. |
| 04. Đầu ra | Tối đa 3 task được phép cùng nguồn phân công và mức chắc chắn. | Mô tả cho từng dòng, mã ghi chú nguồn và cảnh báo. |
| 05. Ca khó | Task trùng tên, hết quyền, việc nội bộ, ghi chú thiếu và kỳ khóa. | Thông tin cấm, sai khách, mâu thuẫn giờ, thiếu ghi chú và việc chưa hoàn tất. |
| 06. Đối chứng | BM25 và task dùng gần nhất. Đề xuất thử bỏ lịch sử rồi bỏ mẫu âm khó trong hai thí nghiệm riêng. | Mẫu câu cố định và mô hình nền chưa tinh chỉnh. Đề xuất thử bỏ ngữ cảnh task và tắt phần tinh chỉnh trong hai thí nghiệm riêng. Giữ kiểm soát dữ liệu ở mọi lần thử. |
| 07. Ngưỡng ban đầu | NDCG@5 ≥ 0,65 và Recall@5 ≥ 0,80. Báo cáo MRR và trường hợp không khớp. Đánh giá top 5 riêng với giao diện chỉ hiện top 3. | ≥95% phát biểu thực tế được chấp nhận có nguồn, ≥90% ca thiếu nguồn được cảnh báo hoặc từ chối đúng, ≥80% đầu vào trả lời được có kết quả đủ ý. |
| 08. Tích hợp | Người dùng bấm gợi ý và chọn task cho nháp. | Nhân viên hoặc quản lý tạo đề xuất. Quản lý duyệt mô tả trước khi chuyển phí. |
| 09. Vận hành | Kiểm tra quyền và phiên bản khi yêu cầu, khi chạy và trước khi áp dụng. Model lỗi vẫn chọn task thủ công. | Xử lý nội bộ, kiểm tra quyền nguồn, lưu mã phiên bản và quyết định. Lỗi AI không tự thay đổi hồ sơ. |
| 10. Nghiệm thu | Ít nhất 30 ca tích hợp và phân tích 20 lỗi mô hình thực. Có bằng chứng train và đánh giá tách riêng. | Ít nhất 30 ca tích hợp và phân tích 20 lỗi mô hình thực. Có đánh giá độc lập trên dữ liệu giữ lại. |

**Điều kiện qua từng bước.** G0 xác nhận nguồn, quyền, chính sách, cách đo, ngưỡng và phần cứng. Thiếu dữ liệu hợp lệ thì dừng phần huấn luyện ở G0. G1 lưu danh mục dữ liệu, quy tắc nhãn, checksum và cách tách tập trước huấn luyện. G2 nộp mã, cấu hình, seed, checkpoint, so sánh đối chứng và hai thí nghiệm loại bỏ thành phần cho mỗi task. G3 kiểm thử tích hợp. G4 trình diễn đủ bảy luồng và tái lập trên môi trường sạch.

Thực hiện chuẩn DATA, EXP, SYS và LOCAL đầy đủ. Với nhãn chủ quan, ít nhất 20% mẫu kiểm tra có hai người đánh giá độc lập. Đối chiếu mức cải thiện với phương pháp đối chứng mạnh nhất theo mục 5 của chuẩn AI. Với chỉ số từ 0 đến 1, mức cải thiện ban đầu là ít nhất 5 điểm phần trăm. Báo cáo khoảng tin cậy 95% và từng nhóm ca khó. Tự vận hành train, suy luận, đánh giá và dự phòng trên hạ tầng nội bộ. Không gọi API AI bên thứ ba. Giữ bằng chứng chạy ngoại tuyến, model lỗi, thử lại và phục hồi. Dữ liệu riêng và trọng số lớn lưu ngoài Git.

## 16. Review, tích hợp và báo cáo

| Mục | Trạng thái |
| --- | --- |
| Người phụ trách | TV1–TV4 theo mục 1. Từng thành viên đối chiếu lại phần của mình trước khi code. |
| Người review và tích hợp | Nhóm trưởng kiểm tra theo mục 11 hướng dẫn custom. Chưa ghi nhận phê duyệt hoặc PR cho bản thiết kế này. |
| Điểm còn chờ | [Danh sách cần thầy xác nhận](CHO-XAC-NHAN.md). Cập nhật quyết định và nguồn ngay khi có phản hồi. |
| Nộp tuần | Hạn nội bộ 23h59 thứ Bảy, họp 21h Chủ nhật. 22h nhóm trưởng đẩy source và báo cáo Markdown vào đúng repo lớp, nhánh `012012103107-ca2` theo ghi chú lớp. Xác minh tên file và thư mục `report/` do thầy cung cấp. |

Báo cáo ghi việc đã làm, commit hoặc PR, dữ liệu thử, kết quả thực tế và việc còn vướng. Không dùng thiết kế thay bằng chứng chạy. Chỉ nhóm trưởng ghi vào repo gốc.
