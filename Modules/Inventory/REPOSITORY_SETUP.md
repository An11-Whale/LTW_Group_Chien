# Tuần 1 · Chạy ERP.Core trên Windows

Chạy PowerShell ở thư mục có artisan, composer.json và docker-compose.yml của nhánh ca 2. Inventory.zip chỉ là một module. Căn cứ vào README.md, STUDENT_EXAMPLES.md, STUDENT_ACCOUNTS.md, Dockerfile và docker-compose.yml tại gốc. Dùng Docker Desktop với Linux containers, Git, Python 3.10+ cho công cụ dữ liệu. Image của dự án cài PHP 8.3 và Composer cho Laravel 13.

## 1. Kiểm tra máy và nguồn

~~~powershell
git status -sb
git remote -v
git branch -a
docker version
docker compose version
Test-Path .\Modules\Inventory\REQUIREMENTS.md
Test-Path .env
Test-Path .env.example
~~~

Repo và các fork chứa mã lớp phải để riêng tư. Bản ca 2 của thầy là nguồn chuẩn. Leader review khác biệt giới hạn trong Modules/Inventory và gửi PR về 012012103107-ca2 theo CUSTOMIZATION_GUIDE.md. Không push thẳng develop vào nhánh lớp. Đọc yêu cầu chung, đặc tả kiến trúc, chuẩn AI, tài liệu mẫu và CUSTOMIZATION.md trước khi làm.

## 2. Cấu hình riêng cho máy mới

Nếu đã có .env và DB hoạt động thì giữ nguyên APP_KEY cùng thông tin DB, bỏ qua bước tạo khóa. Nếu có .env.example và chưa có .env thì sao chép rồi kiểm tra APP_ENV=local, APP_KEY=, DB_HOST=db_mysql, DB_CONNECTION=mysql, DB_PORT=3306 và QUEUE_CONNECTION=database.

~~~powershell
if (!(Test-Path .env) -and (Test-Path .env.example)) { Copy-Item .env.example .env }
~~~

Bản ZIP ca 2 dùng đối chiếu thiếu .env.example. Chỉ khi thiếu cả hai, trên bản clone mới và DB mới, chạy khối sau. Mật khẩu ngẫu nhiên chỉ nằm trên máy. Port 3306 và 8080 phải trống. Nếu có MySQL của XAMPP đang dùng cổng 3306 thì dừng dịch vụ đó khi phù hợp hoặc dùng cấu hình local riêng.

~~~powershell
if (!(Test-Path .env)) {
    @(
        'APP_NAME="ERP Core"','APP_ENV=local','APP_KEY=','APP_DEBUG=false',
        'APP_URL=http://localhost:8080','APP_PORT=8080',
        'DB_CONNECTION=mysql','DB_HOST=db_mysql','DB_PORT=3306',
        'DB_DATABASE=erp_core','DB_USERNAME=erp',
        ('DB_PASSWORD=' + [guid]::NewGuid().ToString('N')),
        ('DB_ROOT_PASSWORD=' + [guid]::NewGuid().ToString('N')),
        'SESSION_DRIVER=database','QUEUE_CONNECTION=database','CACHE_STORE=file'
    ) | Set-Content -Encoding ascii .env
}
git check-ignore .env
~~~

Phải thấy .env được Git bỏ qua. Dockerfile có COPY . . nên kiểm tra .dockerignore cục bộ loại trừ .env, .git và storage/app/private trước build. Không đẩy image học tập lên registry. Nếu thiếu, thêm các dòng sau chỉ trên máy riêng.

~~~powershell
@("",".env",".git","storage/app/private") | Add-Content -Encoding ascii .dockerignore
docker compose --profile mysql config --quiet
docker compose --profile mysql up -d --build db_mysql app
~~~

Chỉ khi APP_KEY trống trên môi trường mới, chạy lệnh sau đúng một lần. Không thay khóa cũ vì có dữ liệu mã hóa.

~~~powershell
docker compose --profile mysql exec app php artisan key:generate
~~~

## 3. Khởi chạy trên DB local dành cho học tập

~~~powershell
docker compose --profile mysql up -d --no-build --force-recreate app
docker compose --profile mysql exec app php artisan config:clear
docker compose --profile mysql exec app php artisan migrate --seed
docker compose --profile mysql exec app php artisan modules:list
docker compose --profile mysql exec app php artisan route:list --path=modules/inventory
docker compose --profile mysql exec app php artisan examples:seed-students --per-module=2
docker compose --profile mysql up -d --no-build examples-worker scheduler
docker compose --profile mysql ps
~~~

Lệnh tạo tài khoản demo áp dụng cho các module, chỉ dùng local/testing. Đăng nhập tại http://localhost:8080/login bằng tài khoản Inventory trong storage/app/private/training-students/student_accounts.md. Mở http://localhost:8080/modules/inventory/examples. Không đưa bảng mật khẩu, .env, log nhạy cảm, vendor hoặc dữ liệu riêng vào Git. Không dùng migrate:fresh trên DB đang có dữ liệu.

## 4. Phiếu kiểm tra cho máy nhóm

| Thử nghiệm | Kết quả mong đợi | Quan sát tại máy |
|---|---|---|
| Xem ps, modules:list và route:list | MySQL healthy, app và examples-worker chạy, có Inventory | Chờ chạy |
| Lưu nháp với fixtures.json / valid và đưa vào queue | 10 − 5 = 5, yêu cầu 4, còn 1, passed | Chờ chạy |
| Sửa sang needs_attention và chạy lại | Yêu cầu 6 lớn hơn 5, needs_attention | Chờ chạy |
| Mở hai tab cùng nháp, sửa tab 1 rồi lưu tab 2 cũ | Conflict 409, không ghi đè | Chờ chạy |
| Tài khoản Inventory khác mở URL nháp của người đầu | 404, không lộ dữ liệu | Chờ chạy |
| Chưa đăng nhập, sai quyền hoặc module tắt trên máy thử | Lần lượt chuyển đăng nhập, từ chối và 404 | Chờ chạy |

Nếu job chờ lâu, xem docker compose --profile mysql logs --tail=40 examples-worker. Nếu lỗi DB, kiểm tra db_mysql healthy và giá trị DB_HOST trong container. Không gửi log chứa bí mật lên PR. Tắt môi trường bằng docker compose --profile mysql stop. Không xóa volume.

Chỉ ghi PASS sau khi quan sát. Lưu ngày, mã commit, phiên bản Docker, ảnh đã che thông tin đăng nhập và lỗi còn tồn tại trong PR. Các ca trên chỉ kiểm tra mẫu có sẵn.
