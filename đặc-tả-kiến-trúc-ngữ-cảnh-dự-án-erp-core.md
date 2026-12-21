# DỰ ÁN: ERP.CORE (MODULAR ENTERPRISE RESOURCE PLANNING)

## 1. Tổng quan Dự án (Project Overview)

**ERP.Core** là hệ thống hoạch định nguồn lực doanh nghiệp lõi, được thiết kế theo kiến trúc **Modular Monolith** (hoặc Micro-modules trong Laravel). Hệ thống cung cấp nền tảng vững chắc để bật/tắt, cấu hình và phát triển độc lập từng phân hệ nghiệp vụ mà không làm ảnh hưởng đến lõi hệ thống.

### Mục tiêu cốt lõi:

* **Tính linh hoạt CSDL (Database Agnostic):** Dễ dàng chuyển đổi giữa MySQL, PostgreSQL, MS SQL Server thông qua cấu hình môi trường.
* **Kiến trúc Module hóa (Modular Architecture):** Mỗi tính năng là một module độc lập, dễ dàng thêm mới, bảo trì và mở rộng.
* **Quản trị tập trung (Super User Config):** Cho phép tài khoản Super User cấu hình hiển thị, bật/tắt và sắp xếp các module trên trang Tổng quan (Dashboard/App Launcher).
* **Triển khai chuẩn hóa (Containerization):** Đóng gói và triển khai hoàn toàn bằng Docker.

---

## 2. Công nghệ Sử dụng (Tech Stack)

* **Backend Framework:** PHP 8.3+ / Laravel 11.x (hoặc bản LTS mới nhất).
* **Modular Package:** `nwidart/laravel-modules` (quản lý cấu trúc thư mục và vòng đời từng module).
* **Database Support:**
  * MySQL 8.0+
  * PostgreSQL 15+
  * Microsoft SQL Server 2019+ (cài đặt sẵn PHP extensions `pdo_sqlsrv`, `sqlsrv` trong Docker).
* **Frontend / UI:** Blade / Livewire / Vue.js hoặc React (Inertia.js) + Tailwind CSS (thiết kế giao diện App Switcher hiện đại dạng lưới icon như Odoo).
* **Authentication & Authorization:** Laravel Sanctum / Fortify + `spatie/laravel-permission` (Phân quyền chi tiết tới từng Module và Role Super User).
* **Infrastructure & Deployment:** Docker & Docker Compose (Nginx, PHP-FPM, Redis, Queue Worker, Scheduler).

---

## 3. Kiến trúc Hệ thống & Cơ sở dữ liệu

### 3.1. Hỗ trợ Đa Hệ Quản Trị CSDL (Multi-DBMS Compatibility)

Để đảm bảo source code tương thích 100% khi chuyển đổi `DB_CONNECTION` (`mysql`, `pgsql`, `sqlsrv`) trong file `.env`:

1. **Eloquent ORM & Query Builder:** Tuyệt đối sử dụng Eloquent và Query Builder của Laravel. Hạn chế tối đa Raw SQL. Nếu bắt buộc dùng Raw SQL, phải viết adapter xử lý riêng theo từng driver.
2. **Migrations chuẩn hóa:**
   * Sử dụng các kiểu dữ liệu chuẩn của Laravel Schema Builder.
   * Tránh các kiểu dữ liệu đặc thù của riêng một DBMS (ví dụ: hạn chế dùng `ENUM` ở tầng DB, thay bằng `string` kết hợp PHP Enum).
   * Đặt tên Index và Foreign Key tường minh, ngắn gọn (dưới 64 ký tự) để tránh lỗi giới hạn ký tự trên SQL Server/Oracle/MySQL.
3. **Phân trang & Tìm kiếm:** Chú ý sự khác biệt về `CASE SENSITIVE` (phân biệt hoa thường) khi dùng `LIKE` trên PostgreSQL (`ILIKE`) so với MySQL/SQL Server. Sử dụng macro hoặc scope chung trong `Core` để xử lý tìm kiếm.

### 3.2. Cấu trúc Thư mục Dự án (Modular Structure)

```text
erp.core/
├── app/                        # Core logic (Auth, Base Controller, Core Services, Helpers)
├── config/                     # Cấu hình hệ thống
├── docker/                     # Cấu hình Docker (Nginx, PHP-FPM, SQLSRV drivers, Supervisor)
├── Modules/                    # Thư mục chứa toàn bộ các Module nghiệp vụ
│   ├── Accounting/             # Module Kế toán
│   ├── Knowledge/              # Module Kiến thức
│   ├── Sign/                   # Module Ký tên
│   ├── CRM/                    # Module CRM
│   ├── Studio/                 # Module Studio (Tùy biến giao diện/form)
│   ├── Subscriptions/          # Module Gói đăng ký
│   ├── AI/                     # Module AI Assistant
│   ├── POS/                    # Module Điểm bán hàng (POS)
│   ├── Discuss/                # Module Thảo luận / Chat nội bộ
│   ├── Documents/              # Module Quản lý Tài liệu
│   ├── Project/                # Module Quản lý Dự án
│   ├── Timesheets/             # Module Bảng chấm công
│   ├── Invoicing/              # Module Hóa đơn
│   ├── Planning/               # Module Kế hoạch
│   ├── Helpdesk/               # Module Hỗ trợ khách hàng
│   ├── Ecommerce/              # Module Thương mại điện tử
│   ├── Website/                # Module Trang web
│   ├── EmailMarketing/         # Module Marketing qua email
│   ├── Purchase/               # Module Mua hàng
│   ├── Inventory/              # Module Tồn kho
│   ├── Manufacturing/          # Module Sản xuất
│   ├── Sales/                  # Module Bán hàng
│   ├── Employees/              # Module Nhân sự
│   └── Dashboard/              # Module Báo cáo tổng quan
├── resources/                  # Views lõi (Trang App Launcher, Trang Super Admin Config)
├── docker-compose.yml          # Orchestration cho App, Webserver, DB, Redis
├── Dockerfile                  # Build image PHP-FPM đầy đủ driver (mysql, pgsql, sqlsrv)
└── context.md                  # Tài liệu ngữ cảnh dự án
```

---

## 4. Danh sách Các Module Hệ thống (App Launcher)

Dựa trên thiết kế giao diện chuẩn, hệ thống bao gồm **24 phân hệ (modules)** chính hiển thị trên màn hình App Launcher:

| STT | Tên hiển thị (VI) | Mã Module (Code) | Nhóm nghiệp vụ | Mô tả chức năng chính |
| :---: | --- | --- | --- | --- |
| 1 | **Kế toán** | `Accounting` | Tài chính | Sổ cái, công nợ, báo cáo tài chính, thuế. |
| 2 | **Kiến thức** | `Knowledge` | Vận hành | Cơ sở tri thức nội bộ, Wiki, tài liệu hướng dẫn. |
| 3 | **Ký tên** | `Sign` | Hành chính | Ký số, quản lý luồng phê duyệt văn bản điện tử. |
| 4 | **CRM** | `CRM` | Kinh doanh | Quản lý khách hàng tiềm năng, cơ hội bán hàng, pipeline. |
| 5 | **Studio** | `Studio` | Hệ thống | Công cụ tùy biến trường dữ liệu, giao diện không cần code. |
| 6 | **Gói đăng ký** | `Subscriptions` | Kinh doanh | Quản lý hợp đồng định kỳ, gia hạn tự động. |
| 7 | **AI** | `AI` | Công nghệ | Trợ lý ảo, tự động hóa tác vụ, phân tích dữ liệu thông minh. |
| 8 | **POS** | `POS` | Bán lẻ | Bán hàng tại quầy, đồng bộ tồn kho và thanh toán. |
| 9 | **Thảo luận** | `Discuss` | Giao tiếp | Nhắn tin nội bộ, kênh thảo luận nhóm, thông báo hệ thống. |
| 10 | **Tài liệu** | `Documents` | Hành chính | Lưu trữ, phân loại, chia sẻ và số hóa chứng từ. |
| 11 | **Dự án** | `Project` | Vận hành | Quản lý tiến độ dự án, công việc (Kanban/Gantt). |
| 12 | **Bảng chấm công** | `Timesheets` | Nhân sự | Ghi nhận thời gian làm việc theo dự án/nhiệm vụ. |
| 13 | **Hóa đơn** | `Invoicing` | Tài chính | Xuất hóa đơn, theo dõi thanh toán khách hàng/nhà cung cấp. |
| 14 | **Kế hoạch** | `Planning` | Vận hành | Phân bổ nguồn lực, xếp ca làm việc, lịch trình. |
| 15 | **Hỗ trợ** | `Helpdesk` | Dịch vụ | Quản lý ticket hỗ trợ khách hàng, SLA. |
| 16 | **Thương mại điện tử** | `Ecommerce` | Kinh doanh | Cửa hàng trực tuyến, giỏ hàng, cổng thanh toán. |
| 17 | **Trang web** | `Website` | Marketing | Xây dựng và quản trị nội dung website doanh nghiệp (CMS). |
| 18 | **Marketing qua email** | `EmailMarketing` | Marketing | Thiết kế chiến dịch email, automation, thống kê tỷ lệ mở. |
| 19 | **Mua hàng** | `Purchase` | Chuỗi cung ứng | Yêu cầu báo giá (RFQ), đơn mua hàng (PO), quản lý NCC. |
| 20 | **Tồn kho** | `Inventory` | Chuỗi cung ứng | Quản lý kho bãi, nhập/xuất/chuyển kho, kiểm kê, mã vạch. |
| 21 | **Sản xuất** | `Manufacturing` | Chuỗi cung ứng | Định mức nguyên vật liệu (BOM), lệnh sản xuất, MRP. |
| 22 | **Bán hàng** | `Sales` | Kinh doanh | Báo giá, đơn bán hàng (SO), chính sách giá & chiết khấu. |
| 23 | **Nhân sự** | `Employees` | Nhân sự | Hồ sơ nhân viên, phòng ban, chức vụ, hợp đồng lao động. |
| 24 | **Báo cáo tổng quan** | `Dashboard` | Quản trị | Biểu đồ phân tích KPI đa chiều từ tất cả các module. |

---

## 5. Yêu cầu Chức năng Lõi (Core Specifications)

### 5.1. Trang Tổng Quát (App Launcher / Home)

* Giao diện lưới (Grid Layout) hiển thị danh sách các module đang ở trạng thái **Kích hoạt (Active)** và người dùng hiện tại có **Quyền truy cập**.
* Mỗi module hiển thị gồm: **Icon nhận diện riêng**, **Tên Module**, và đường dẫn trỏ trực tiếp vào route chính của module đó.
* Hỗ trợ thanh tìm kiếm nhanh (Quick Search) để lọc module ngay trên màn hình chính.

### 5.2. Trang Cấu Hình Dành Cho Super User (`/admin/system-config`)

* **Bảo mật:** Chỉ tài khoản có cờ `is_super_admin = true` (hoặc role `Super Admin`) mới có quyền truy cập route này.
* **Tính năng quản lý Module:**
  * Bảng danh sách toàn bộ các module được quét tự động từ thư mục `Modules/` kết hợp với dữ liệu lưu trong bảng `system_modules`.
  * **Bật / Tắt (Enable/Disable):** Cho phép ẩn/hiện module trên trang Tổng quát và vô hiệu hóa route của module đó khi tắt.
  * **Sắp xếp thứ tự (Drag & Drop / Sort Order):** Thay đổi vị trí hiển thị của các icon trên trang Tổng quát.
  * **Tùy chỉnh thông tin hiển thị:** Cho phép Super User đổi tên hiển thị (Label), tải lên Icon mới hoặc đổi màu sắc chủ đạo của module.
  * **Cấu hình DB & Hệ thống:** Xem trạng thái kết nối CSDL hiện tại, chạy lệnh migrate/seed cho từng module riêng biệt trực tiếp từ giao diện hoặc CLI.

### 5.3. Quy chuẩn Phát triển Module Độc lập

Mỗi module trong `Modules/<ModuleName>` phải tuân thủ cấu trúc chuẩn của Laravel Module:

* `Config/config.php`: Khai báo metadata mặc định của module (Tên, Icon, Route mặc định, thứ tự ưu tiên, quyền mặc định).
* `Database/Migrations/`: Chỉ chứa migration của module đó.
* `Database/Seeders/`: Dữ liệu mẫu và khai báo Permissions của module.
* `Http/Controllers/`, `Models/`, `Services/`, `Repositories/`: Đóng gói nghiệp vụ bên trong namespace `Modules\<ModuleName>\...`.
* `Routes/web.php` & `Routes/api.php`: Tự động đăng ký qua `RouteServiceProvider` của module, có gắn middleware kiểm tra trạng thái Active của module (`middleware('module.active:Accounting')`).

---

## 6. Triển khai & Vận hành với Docker (Docker Deployment)

### 6.1. Yêu cầu Dockerfile (PHP-FPM)

Image PHP phải được build kèm đầy đủ các extensions cần thiết để kết nối đa CSDL:

* `pdo_mysql`, `mysqli` (cho MySQL/MariaDB)
* `pdo_pgsql`, `pgsql` (cho PostgreSQL)
* `pdo_sqlsrv`, `sqlsrv` + Microsoft ODBC Driver for SQL Server (cho MS SQL Server)
* `redis`, `gd`, `zip`, `bcmath`, `intl`, `pcntl` (cho Laravel queue & xử lý ảnh/excel).

### 6.2. Cấu trúc `docker-compose.yml`

Hệ thống bao gồm các services:

1. `app`: Container chạy PHP-FPM chứa source code `erp.core`.
2. `webserver`: Nginx làm reverse proxy phục vụ HTTP/HTTPS.
3. `db_mysql` / `db_pgsql` / `db_mssql`: Các profile database tương ứng (có thể bật/tắt bằng Docker Compose Profiles, ví dụ: `docker compose --profile mysql up -d`).
4. `redis`: Lưu trữ Cache, Session và Queue.
5. `worker`: Container chạy `php artisan queue:work` và `php artisan schedule:run`.

---

## 7. Hướng dẫn Dành cho AI Assistant / Developer khi Code

Khi tiếp nhận yêu cầu phát triển thêm tính năng hoặc tạo module mới trong dự án này, cần tuân thủ các nguyên tắc sau:

1. **Không viết code nghiệp vụ vào thư mục `app/` chính**, mọi nghiệp vụ phải nằm trong `Modules/<TenModule>/`.
2. **Kiểm tra tính tương thích SQL:** Mọi truy vấn Eloquent phải chạy tốt trên cả MySQL, PostgreSQL và SQL Server.
3. **Đăng ký Module:** Mọi module mới tạo ra phải có file cấu hình metadata để trang quản trị của `Super User` tự động nhận diện và hiển thị lên giao diện cấu hình.
4. **Phân quyền:** Mọi controller/action đều phải kiểm tra quyền thông qua middleware hoặc Policy chuẩn của hệ thống.