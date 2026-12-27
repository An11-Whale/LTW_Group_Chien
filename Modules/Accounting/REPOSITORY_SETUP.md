# ERP.Core – HỒ SƠ CẤU HÌNH KHO MÃ NGUỒN VÀ HƯỚNG DẪN THÀNH VIÊN

## 1. Mục tiêu

Thiết lập môi trường làm việc nhóm cho phân hệ Accounting trên GitHub, bảo đảm mỗi thành viên có một bản sao mã nguồn riêng để phát triển độc lập, hạn chế xung đột mã nguồn và kiểm soát việc tích hợp vào repository chính.

Các mục tiêu cụ thể:

- Thiết lập repository cá nhân (Fork) cho từng thành viên.
- Phân biệt repository cá nhân và repository gốc của dự án.
- Hướng dẫn 4 thành viên tạo bản sao mã nguồn riêng.
- Thiết lập kết nối giữa repository cá nhân (`origin`) và repository gốc (`upstream`).
- Thống nhất quy trình tạo nhánh, commit, push và gửi Pull Request.
- Bảo đảm chỉ nhóm trưởng thực hiện tích hợp và merge vào nhánh chính của repository gốc.

## 2. Thông tin kho mã nguồn

| Nội dung | Thông tin |
|---|---|
| Repository nguồn của giảng viên (Instructor Upstream) | https://github.com/ChienNguyensrdn/project-php-hk1-2026 |
| Repository chung của nhóm (Team Upstream) | https://github.com/Khanhlinhnguyen10/LTW |
| Nhánh tích hợp chính của nhóm | `main` |
| Phân hệ phụ trách | Accounting |
| Số thành viên | 5 (1 nhóm trưởng và 4 thành viên) |
| Hình thức phát triển | Leader đồng bộ repo giảng viên về repo chung của nhóm; thành viên làm trên Fork riêng từ repo chung của nhóm |
| Phương thức tích hợp | Pull Request về `Khanhlinhnguyen10/LTW` (`main`), chỉ Leader merge |

## 3. Nguyên tắc làm việc với GitHub

### 3.1. Phân biệt repository

- **Repo giảng viên (`ChienNguyensrdn/project-php-hk1-2026`):** Nguồn gốc của môn học. **Chỉ Leader** thực hiện kéo cập nhật từ repo giảng viên và đồng bộ về repo chung của nhóm (`Khanhlinhnguyen10/LTW`).
- **Team Upstream (`Khanhlinhnguyen10/LTW`):** Repository chung của nhóm Accounting, nơi chứa mã nguồn tích hợp ổn định trên nhánh `main` và tiếp nhận Pull Request của 4 thành viên.
- **Origin (Fork cá nhân của thành viên):** Repository Fork riêng của từng thành viên từ `Khanhlinhnguyen10/LTW`.
- **Feature branch:** Nhánh chức năng riêng để mỗi thành viên phát triển công việc được giao.

Mỗi thành viên làm việc trên Fork cá nhân của mình (tạo từ `Khanhlinhnguyen10/LTW`), kéo cập nhật mới nhất từ `Khanhlinhnguyen10/LTW` về máy cục bộ và gửi Pull Request về `Khanhlinhnguyen10/LTW`; không tự ý push trực tiếp vào nhánh `main` của repo nhóm hay mở PR nhầm lên repo giảng viên.

### 3.2. Quy định tích hợp mã nguồn

1. Mỗi thành viên phát triển trên repository cá nhân.
2. Mỗi công việc nên được thực hiện trên một nhánh riêng.
3. Thành viên phải kiểm tra mã nguồn trước khi commit.
4. Thành viên gửi Pull Request khi hoàn thành công việc.
5. Pull Request phải mô tả nội dung thay đổi, file bị ảnh hưởng và kết quả kiểm thử.
6. Nhóm trưởng chịu trách nhiệm xem xét, tích hợp và merge vào repository gốc.
7. Không tự ý chỉnh sửa các thành phần dùng chung khi chưa đối chiếu `CUSTOMIZATION_GUIDE.md`.

## 4. Hướng dẫn 4 thành viên tạo bản sao riêng và làm việc

### Bước 1. Fork repository chung của nhóm

Mỗi thành viên thực hiện:

1. Truy cập repository chung của nhóm:
   https://github.com/Khanhlinhnguyen10/LTW
2. Đăng nhập tài khoản GitHub cá nhân.
3. Nhấn nút **Fork**.
4. Chọn tài khoản cá nhân làm nơi lưu bản sao.
5. Nhấn **Create fork**.

Kết quả: Mỗi thành viên có một repository riêng (`https://github.com/<username>/LTW`) thuộc tài khoản GitHub của mình.

### Bước 2. Clone repository cá nhân

Mở PowerShell hoặc Terminal và chạy:

```bash
git clone https://github.com/<username>/LTW.git
```

Di chuyển vào thư mục dự án:

```bash
cd LTW
```

### Bước 3. Kết nối repository chung của nhóm (`upstream`)

Thêm repository chung của nhóm làm `upstream`:

```bash
git remote add upstream https://github.com/Khanhlinhnguyen10/LTW.git
```

Kiểm tra kết nối:

```bash
git remote -v
```

Kết quả cần có:

- `origin`: Repository Fork cá nhân của thành viên (`https://github.com/<username>/LTW.git`).
- `upstream`: Repository chung của nhóm (`https://github.com/Khanhlinhnguyen10/LTW.git`).

### Bước 4. Kéo cập nhật mới nhất từ repo chung của nhóm về local

Trước khi bắt đầu công việc (hoặc sau khi Leader thông báo đã đồng bộ code mới từ giảng viên / merge PR mới), thành viên kéo cập nhật về nhánh `main`:

```bash
git fetch upstream
git switch main
git merge upstream/main
```

Nếu repository cá nhân đã có thay đổi riêng trên `main`, cần kiểm tra và xử lý trước khi đồng bộ, không ghi đè dữ liệu đang làm.

### Bước 5. Tạo nhánh làm việc riêng

Ví dụ thành viên thực hiện công việc liên quan đến Accounting:

```bash
git switch -c feature/accounting-<ten-cong-viec>
```

Mỗi thành viên sử dụng tên nhánh riêng để tránh trùng lặp và thuận tiện quản lý.

### Bước 6. Commit và push mã nguồn

Sau khi hoàn thành công việc:

```bash
git status
git add <file-can-thay-doi>
git commit -m "feat(accounting): <mo-ta-cong-viec>"
git push -u origin feature/accounting-<ten-cong-viec>
```

Không sử dụng `git add .` một cách tùy tiện khi chưa kiểm tra các file nhạy cảm như `.env`, dữ liệu cá nhân và file mật khẩu.

### Bước 7. Tạo Pull Request về repository chung của nhóm

1. Truy cập repository cá nhân trên GitHub.
2. Chọn **Compare & pull request**.
3. Chọn:
   - Base repository: `Khanhlinhnguyen10/LTW` (Repository chung của nhóm).
   - Base branch: `main`.
   - Head repository: Repository Fork cá nhân của thành viên.
   - Compare branch: Nhánh vừa phát triển.
4. Mô tả chi tiết nội dung thay đổi (mã FR/MF/AC, nguồn dẫn chứng, kết quả kiểm thử).
5. Gửi Pull Request để nhóm trưởng xem xét và tích hợp.

## 5. Phân công trách nhiệm

| Thành viên | Trách nhiệm |
|---|---|
| Thành viên 1 – Nhóm trưởng | Thiết lập quy trình GitHub, hướng dẫn 4 thành viên Fork, Clone, quản lý nhánh và tích hợp Pull Request. |
| Thành viên 2 | Tạo Fork riêng, Clone dự án và phát triển phần dữ liệu MF-01, MF-02. |
| Thành viên 3 | Tạo Fork riêng, Clone dự án và phát triển phần dữ liệu MF-03, MF-04. |
| Thành viên 4 | Tạo Fork riêng, Clone dự án và thực hiện công việc chuẩn bị dữ liệu AI-01. |
| Thành viên 5 | Tạo Fork riêng, Clone dự án và thực hiện công việc chuẩn bị dữ liệu AI-02. |

## 6. Checklist kiểm tra hoàn thành

| STT | Công việc | Kết quả cần đạt | Trạng thái |
|---|---|---|---|
| 1 | Xác định repository gốc | Có địa chỉ upstream chính xác | Đã thực hiện |
| 2 | Thiết lập repository cá nhân | Có Fork riêng của nhóm trưởng | Đã thực hiện |
| 3 | Cấu hình `origin` | Trỏ đến repository cá nhân | Đã thực hiện |
| 4 | Cấu hình `upstream` | Trỏ đến repository gốc | Đã thực hiện |
| 5 | Thống nhất nhánh chính | Sử dụng `main` | Đã thực hiện |
| 6 | Soạn hướng dẫn Fork và Clone | Có hướng dẫn cho 4 thành viên | Đã soạn |
| 7 | Hướng dẫn tạo nhánh riêng | Có quy trình thống nhất | Đã soạn |
| 8 | Hướng dẫn commit và push | Có quy trình thực hiện | Đã soạn |
| 9 | Hướng dẫn Pull Request | Có quy trình gửi và tích hợp | Đã soạn |
| 10 | Bốn thành viên tạo Fork riêng | Có đủ 4 repository cá nhân | Chờ xác nhận |
| 11 | Bốn thành viên Clone dự án | Có đủ 4 bản sao trên máy cá nhân | Chờ xác nhận |
| 12 | Kiểm tra kết nối GitHub | Các thành viên cấu hình đúng origin/upstream | Chờ xác nhận |

## 7. Tiêu chí nghiệm thu

Công việc được xem là hoàn thành khi:

- Nhóm trưởng có repository cá nhân và kết nối đúng với repository gốc.
- Bốn thành viên có Fork riêng.
- Bốn thành viên Clone được dự án về máy tính.
- Các thành viên cấu hình đúng `origin` và `upstream`.
- Mỗi thành viên biết cách tạo nhánh, commit và push.
- Các thành viên biết gửi Pull Request về repository gốc.
- Nhóm thống nhất quy định chỉ nhóm trưởng tích hợp và merge vào nhánh chính.

## 8. Kết luận

Việc thiết lập kho mã nguồn và quy trình làm việc trên GitHub giúp nhóm phát triển phân hệ Accounting theo hướng độc lập nhưng vẫn thống nhất. Mỗi thành viên chịu trách nhiệm đối với phần mã nguồn của mình, trong khi nhóm trưởng quản lý quá trình kiểm tra và tích hợp nhằm hạn chế xung đột và bảo đảm tính ổn định của dự án.

**Lưu ý:** Hồ sơ này ghi nhận quy trình và những cấu hình đã có bằng chứng. Những công việc liên quan đến Fork, Clone và kiểm tra trên máy của 4 thành viên chỉ được đánh dấu hoàn thành sau khi có kết quả xác nhận thực tế.