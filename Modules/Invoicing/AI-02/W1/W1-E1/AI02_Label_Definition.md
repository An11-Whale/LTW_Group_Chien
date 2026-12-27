# AI02_Label_Definition.md

# W1-E1 – Đề xuất định nghĩa nhãn AI-02

| Thông tin | Nội dung |
|---|---|
| Phân hệ | Invoicing |
| Chức năng | AI-02 – Dự đoán thời điểm thanh toán hóa đơn |
| Mã công việc | W1-E1 |
| Người thực hiện | Thành viên E |
| Trạng thái | Đề xuất – chờ Leader xác nhận tại G0 |
| Phiên bản | 1.0 |

---

## 1. Mục tiêu bài toán

AI-02 dự đoán một hóa đơn sẽ thuộc nhóm thời gian thanh toán nào, dựa trên thông tin có sẵn tại thời điểm hệ thống tạo dự đoán.

Bài toán sử dụng 3 nhãn:

1. **On-time (Đúng hạn):** Hóa đơn được thanh toán đầy đủ không muộn hơn ngày đến hạn.
2. **Late (Trễ):** Hóa đơn được thanh toán đầy đủ sau ngày đến hạn, nhưng số ngày trễ không vượt quá ngưỡng Very late.
3. **Very late (Rất trễ):** Hóa đơn được thanh toán đầy đủ quá ngưỡng Very late; hoặc vẫn chưa được thanh toán đầy đủ khi kết thúc cửa sổ quan sát, theo quy tắc đề xuất tại mục 5.

**Đối tượng dự đoán:** Một hóa đơn (invoice) có ngày phát hành, ngày đến hạn và trạng thái thanh toán xác định được.

**Thời điểm tạo dự đoán (T0):** Thời điểm hệ thống tạo ra dự đoán. Chỉ sử dụng dữ liệu đã có trước hoặc tại T0 làm dữ liệu đầu vào; không sử dụng thông tin phát sinh sau T0 để dự đoán.

## 2. Định nghĩa 3 nhãn

Ngày thanh toán được hiểu là ngày hóa đơn được thanh toán **đầy đủ**. Với hóa đơn thanh toán nhiều lần, sử dụng ngày giao dịch làm số dư phải thu của hóa đơn về 0 (ngày tất toán đầy đủ).

| Nhãn | Mã nhãn đề xuất | Điều kiện |
|---|---|---|
| Đúng hạn (On-time) | `ON_TIME` | Hóa đơn được thanh toán đầy đủ vào hoặc trước ngày đến hạn. |
| Trễ (Late) | `LATE` | Hóa đơn được thanh toán đầy đủ sau ngày đến hạn từ 1 đến 30 ngày. |
| Rất trễ (Very late) | `VERY_LATE` | Hóa đơn được thanh toán đầy đủ muộn hơn ngày đến hạn trên 30 ngày; hoặc chưa thanh toán đầy đủ khi hết cửa sổ quan sát 90 ngày sau ngày đến hạn, nếu quy tắc này được Leader phê duyệt. |

Quy ước tính số ngày trễ:

`Số ngày trễ = Ngày thanh toán đầy đủ - Ngày đến hạn`

- Số ngày trễ nhỏ hơn hoặc bằng 0: On-time.
- Số ngày trễ từ 1 đến 30: Late.
- Số ngày trễ lớn hơn 30: Very late.

Tính theo ngày lịch (calendar days), không tự loại trừ ngày cuối tuần hoặc ngày lễ, trừ khi Leader thống nhất quy tắc khác.

## 3. Ngưỡng phân loại đề xuất

### 3.1. Ngưỡng Trễ và Rất trễ

**Đề xuất: 30 ngày sau ngày đến hạn.**

| Khoảng thời gian thanh toán | Nhãn |
|---|---|
| Trước hoặc đúng ngày đến hạn | On-time |
| Trễ 1–30 ngày | Late |
| Trễ từ 31 ngày trở lên | Very late |

### 3.2. Căn cứ đề xuất

- Mốc 30 ngày tạo ra ranh giới dễ hiểu giữa chậm thanh toán ngắn hạn và chậm thanh toán kéo dài.
- Số ngày trễ có thể tính trực tiếp từ ngày đến hạn và ngày thanh toán đầy đủ, thuận tiện cho việc tạo nhãn và kiểm tra dữ liệu.
- Ba nhóm có thứ tự rõ ràng theo mức độ chậm thanh toán, phù hợp với mục tiêu phân loại của AI-02.

**Lưu ý:** Mốc 30 ngày là đề xuất ban đầu phục vụ G0, chưa phải quy định chính thức. Cần Leader xác nhận trước khi dùng để gán nhãn dữ liệu huấn luyện.

## 4. Cửa sổ quan sát (Observation Window)

### 4.1. Đề xuất

Cửa sổ quan sát kết quả thanh toán kéo dài từ ngày đến hạn đến hết **90 ngày lịch sau ngày đến hạn**.

- Ngày bắt đầu: Ngày đến hạn (Due Date).
- Ngày kết thúc: Ngày đến hạn + 90 ngày.
- Mục đích: Có đủ thời gian quan sát để xác định hóa đơn thanh toán đúng hạn, trễ, rất trễ hoặc vẫn chưa thanh toán.

Cửa sổ này là đề xuất và cần Leader phê duyệt. Khi triển khai, cần thống nhất cách tính ngày bắt đầu/kết thúc và múi giờ áp dụng.

### 4.2. Ví dụ

| Thông tin | Giá trị |
|---|---|
| Ngày phát hành hóa đơn | 01/01/2026 |
| Ngày đến hạn | 15/01/2026 |
| Ngày bắt đầu quan sát | 15/01/2026 |
| Ngày kết thúc quan sát | 15/04/2026 |
| Ngày thanh toán đầy đủ | 25/01/2026 |
| Số ngày trễ | 10 ngày |
| Nhãn | `LATE` |

Trong ví dụ trên, hóa đơn được thanh toán đầy đủ sau ngày đến hạn 10 ngày, nên thuộc nhóm Late.

## 5. Quy tắc xử lý Censoring

### 5.1. Khái niệm

Censoring là trường hợp chưa có đủ thông tin hoặc chưa đủ thời gian quan sát để xác định nhãn cuối cùng của hóa đơn. Không được tự động gán nhãn chỉ dựa trên trạng thái hiện tại khi thời gian quan sát chưa hoàn tất.

### 5.2. Quy tắc đề xuất

| Trường hợp | Cách xử lý đề xuất | Lý do |
|---|---|---|
| Hóa đơn chưa đến ngày đến hạn | Chưa gán nhãn cuối cùng; đánh dấu `CENSORED` hoặc `PENDING_OBSERVATION`. | Chưa đến thời điểm đánh giá kết quả thanh toán. |
| Đã đến hạn nhưng chưa thanh toán, chưa hết 90 ngày quan sát | Chưa gán nhãn cuối cùng; tiếp tục theo dõi. | Chưa biết hóa đơn sẽ được thanh toán trễ bao nhiêu ngày. |
| Đã thanh toán đầy đủ đúng hạn hoặc trước hạn | Gán `ON_TIME`. | Đã xác định được kết quả thanh toán. |
| Đã thanh toán đầy đủ trễ 1–30 ngày | Gán `LATE`. | Đã xác định được số ngày trễ. |
| Đã thanh toán đầy đủ trễ trên 30 ngày | Gán `VERY_LATE`. | Đã vượt ngưỡng Very late. |
| Hết 90 ngày sau ngày đến hạn nhưng vẫn chưa thanh toán đầy đủ | Đề xuất gán `VERY_LATE` (unpaid at observation horizon), nếu Leader phê duyệt. | Hóa đơn đã vượt toàn bộ thời gian quan sát mà vẫn chưa tất toán. |
| Chỉ thanh toán một phần, chưa tất toán đầy đủ | Tiếp tục theo dõi; nếu hết 90 ngày vẫn chưa tất toán thì xử lý như trường hợp chưa thanh toán đầy đủ, theo phê duyệt của Leader. | Một phần thanh toán chưa đồng nghĩa hóa đơn đã được thanh toán đầy đủ. |
| Hóa đơn bị hủy, xóa hoặc điều chỉnh về 0 | Loại khỏi tập dữ liệu gán nhãn hoặc xử lý theo trạng thái nghiệp vụ riêng; không tự gán một trong ba nhãn. | Không còn là trường hợp thanh toán thông thường. |

### 5.3. Lưu ý quan trọng

- `CENSORED`/`PENDING_OBSERVATION` là trạng thái dữ liệu tạm thời, **không phải nhãn dự đoán thứ tư**.
- Không đưa các hóa đơn chưa đủ thời gian quan sát vào tập dữ liệu huấn luyện như thể đã có nhãn cuối cùng.
- Chỉ gán `VERY_LATE` cho hóa đơn chưa tất toán sau 90 ngày nếu Leader đồng ý xem đây là quy tắc nhãn chính thức.
- Cần phân biệt hóa đơn chưa thanh toán với hóa đơn không có dữ liệu thanh toán do lỗi đồng bộ hoặc thiếu dữ liệu. Trường hợp thiếu dữ liệu cần được kiểm tra, không mặc định là Very late.

## 6. Ví dụ minh họa

Giả sử ngày đến hạn của cả 5 hóa đơn đều là **15/01/2026**, ngưỡng Very late là trên 30 ngày và cửa sổ quan sát kết thúc ngày **15/04/2026**.

| Hóa đơn | Ngày thanh toán đầy đủ / trạng thái | Số ngày trễ | Kết quả đề xuất |
|---|---|---:|---|
| INV001 | 14/01/2026 | -1 | `ON_TIME` |
| INV002 | 15/01/2026 | 0 | `ON_TIME` |
| INV003 | 25/01/2026 | 10 | `LATE` |
| INV004 | 20/02/2026 | 36 | `VERY_LATE` |
| INV005 | Chưa tất toán đến 15/04/2026 | Chưa xác định ngày tất toán | `VERY_LATE` nếu quy tắc gán nhãn tại cuối cửa sổ được Leader duyệt |

**Ví dụ censoring:**

- Tại ngày 20/01/2026, INV005 đã quá hạn nhưng chưa thanh toán. Vì cửa sổ quan sát chưa kết thúc nên chưa thể kết luận nhãn cuối cùng.
- Nếu đến hết ngày 15/04/2026, INV005 vẫn chưa thanh toán đầy đủ, đề xuất gán `VERY_LATE` theo quy tắc tại mục 5. Quy tắc này cần Leader xác nhận.

## 7. Những vấn đề cần Leader xác nhận

| STT | Nội dung cần xác nhận | Đề xuất của thành viên E | Trạng thái |
|---:|---|---|---|
| 1 | Ngưỡng phân biệt Late và Very late | Trễ 1–30 ngày là Late; trên 30 ngày là Very late. | Chờ duyệt |
| 2 | Độ dài Observation Window | 90 ngày lịch kể từ ngày đến hạn. | Chờ duyệt |
| 3 | Hóa đơn chưa tất toán khi hết Observation Window | Gán Very late nếu vẫn chưa thanh toán đầy đủ. | Chờ duyệt |
| 4 | Cách xác định ngày thanh toán | Dùng ngày hóa đơn được thanh toán đầy đủ; nếu trả nhiều lần, dùng ngày tất toán. | Chờ duyệt |
| 5 | Thanh toán một phần | Chưa xem là đã thanh toán; tiếp tục theo dõi đến khi tất toán hoặc hết cửa sổ. | Chờ duyệt |
| 6 | Hóa đơn hủy hoặc điều chỉnh về 0 | Loại khỏi tập nhãn thanh toán thông thường hoặc xử lý riêng. | Chờ duyệt |
| 7 | Cách tính ngày | Dùng ngày lịch; cần thống nhất múi giờ và quy tắc ngày biên. | Chờ duyệt |

### Kết luận và đề nghị

Thành viên E đề xuất bộ quy tắc ban đầu cho AI-02 như sau:

- **On-time:** Thanh toán đầy đủ không muộn hơn ngày đến hạn.
- **Late:** Thanh toán đầy đủ trễ từ 1 đến 30 ngày.
- **Very late:** Thanh toán đầy đủ trễ trên 30 ngày; hoặc chưa tất toán khi kết thúc 90 ngày quan sát, nếu được Leader phê duyệt.
- **Observation Window:** 90 ngày lịch sau ngày đến hạn.
- **Censoring:** Không gán nhãn cuối cùng khi hóa đơn chưa đủ thời gian quan sát.

**Đề nghị Leader xem xét và xác nhận các nội dung tại mục 7 trước khi chốt G0 và sử dụng bộ quy tắc này để tạo nhãn dữ liệu cho AI-02.**

---

*Tài liệu này là đề xuất định nghĩa nhãn W1-E1, không phải quy định nghiệp vụ đã được phê duyệt.*
