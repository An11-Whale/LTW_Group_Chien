# ERP.Core — Hướng dẫn kỹ thuật custom hệ thống

Phiên bản 1.0 · Ngày 14/12/2026 · **Bắt buộc đọc trước khi nhận việc hoặc sửa code.**

Tài liệu này là phụ lục bắt buộc của [Bộ yêu cầu nghiệp vụ ERP.Core](REQUIREMENTS.md), áp dụng cho cả 24 phân hệ, code lõi, cấu hình Docker, migration và mô hình AI. Leader chịu trách nhiệm phổ biến tài liệu và kiểm tra checklist trước khi tích hợp.

**Bổ sung bắt buộc ngày 15/12/2026:** đọc [Chuẩn yêu cầu AI bắt buộc](AI_REQUIREMENTS_STANDARD.md), [dẫn chứng phần mềm](REFERENCE_SOURCES.md) và mục 11–13 của bộ yêu cầu phân hệ. Mỗi phân hệ có 2 task AI, dữ liệu/nhãn, model học được, baseline, ablation và nghiệm thu riêng; policy chưa có căn cứ phải chốt trước code.

**[Mẫu chạy được cho 24 module](STUDENT_EXAMPLES.md):** bắt buộc đọc workflow và comment riêng trước khi mở rộng; mẫu dùng vùng `training_*`, queue `examples` và row ACL, chưa phải business entities/models AI hoàn chỉnh.

## 1. Quy định bắt buộc

1. **Chỉ Leader team được ghi vào repository gốc:** tạo/cập nhật nhánh, push commit, merge PR, tạo tag và phát hành. Thành viên commit trên fork của mình, gửi PR để Leader xem xét.
2. Trước khi code, đọc tài liệu này, [đặc tả kiến trúc ERP.Core](đặc-tả-kiến-trúc-ngữ-cảnh-dự-án-erp-core.md), [bộ yêu cầu chung](REQUIREMENTS.md) và `Modules/<TênModule>/REQUIREMENTS.md`. PR phải xác nhận đã đọc.
3. Mỗi thay đổi phải truy vết tới FR/MF/AC, phần mềm tham khảo và dẫn chứng cụ thể. Nếu yêu cầu chưa có nguồn hoặc chưa chốt, ghi rõ điểm thiếu và làm rõ trước khi hiện thực quy tắc nghiệp vụ đó. Không tự đặt quy trình duyệt, thuế, chấm công, kế toán hoặc chính sách nhân sự.
4. Khai báo phạm vi, dữ liệu, quyền, migration, tác vụ nền và cách kiểm tra trước khi triển khai. Mẫu ở mục 4.
5. Code nghiệp vụ đặt trong phân hệ sở hữu dữ liệu. Thay đổi `app/`, `bootstrap/`, cấu hình dùng chung, dependency hoặc Docker phải được Leader review cùng ảnh hưởng tới các phân hệ khác.
6. Kiểm tra quyền tại máy chủ và cấp bản ghi; không dùng việc ẩn menu làm cơ chế bảo vệ.
7. Migration phải có phương án nâng cấp, phục hồi dữ liệu và xử lý bản cài cũ. Không sửa migration đã chạy ở môi trường chung.
8. Tác vụ tốn thời gian phải chạy qua queue và có trạng thái, giới hạn thời gian, xử lý lỗi và chống thực thi trùng.
9. Hai chức năng AI của mỗi phân hệ phải có mô hình do sinh viên tự xây dựng/huấn luyện, mã huấn luyện và bằng chứng đánh giá. Chỉ nối một model tải sẵn hoặc viết prompt không đủ điều kiện.
10. **Module AI không được gọi API của bên thứ ba**, kể cả inference, embedding, rerank, OCR, đánh giá hoặc fallback. Dịch vụ do nhóm tự triển khai trong Docker/mạng nội bộ được phép; phải đáp ứng mục 9.
11. Không commit mật khẩu, `.env`, dữ liệu cá nhân, tài liệu khách hàng, log nhạy cảm, database dump, thư mục `vendor` hoặc bộ trọng số dung lượng lớn vào repo.
12. Chỉ Leader tích hợp và triển khai lên môi trường chung sau khi có diff, kết quả kiểm tra và kế hoạch migration cụ thể. Thành viên được build và kiểm tra trên môi trường phát triển riêng.

## 2. Hiện trạng và điểm mở rộng thực tế

Hướng dẫn bám vào mã nguồn hiện có; các đoạn ghi “ví dụ” là mẫu phát triển, chưa được thêm vào ứng dụng.

| Thành phần | Hiện trạng / nơi kiểm tra |
| --- | --- |
| Framework và autoload | [composer.json](composer.json): Laravel ^13.0, PHP ^8.3; namespace `Modules\\` ánh xạ vào `Modules/`. |
| Nạp module | [ModuleServiceProvider lõi](app/Providers/ModuleServiceProvider.php): quét provider và metadata; tự nạp `Routes/web.php`. |
| Metadata và cấu hình runtime | [ModuleRegistry](app/Services/ModuleRegistry.php): metadata là mặc định; một số giá trị trong `system_modules` ghi đè khi chạy. |
| Bật/tắt module | [EnsureModuleIsActive](app/Http/Middleware/EnsureModuleIsActive.php): kiểm tra trạng thái và trả 404 khi tắt. |
| Quyền | `access <TênModule>` được tạo bởi [DatabaseSeeder](database/seeders/DatabaseSeeder.php). [AppServiceProvider](app/Providers/AppServiceProvider.php) có Super Admin bypass qua Gate. |
| Nghiệp vụ | 23 phân hệ ngoài AI mở trang thực hành có chú thích qua `app/Training`; nghiệp vụ đầy đủ vẫn là yêu cầu chưa hoàn thành. Xem `STUDENT_EXAMPLES.md`. |
| AI | [README AI](Modules/AI/README.md), [routes AI](Modules/AI/Routes/web.php): tài liệu, quyền đọc, phiên bản, Markdown, đồ thị và RAG có trích dẫn. Chưa phải bằng chứng đã có các model do sinh viên huấn luyện. |
| Queue và Docker | [config/queue.php](config/queue.php), [docker-compose.yml](docker-compose.yml): database queue; worker thường và worker đồ thị riêng. |
| Git hosting | Bản thư mục được kiểm tra chưa có `.git`; chưa xác định remote hoặc kiểm tra quyền trên repository gốc. Mục 3 là cấu hình Leader phải áp dụng, chưa phải quyền đã được bật. |

Mặc dù có dependency `nwidart/laravel-modules`, cơ chế nạp hiện tại là scanner của dự án. Không mặc định rằng cấu trúc sinh bởi một lệnh `module:make` bất kỳ sẽ tương thích với scanner này.

## 3. Repository gốc: chỉ Leader được ghi

### 3.1. Phân công và cách thực thi

| Vai trò | Repository gốc | Fork riêng |
| --- | --- | --- |
| Leader | Quản lý quyền, review, tích hợp, push, tag và phát hành. | Có thể phát triển ở fork/nhánh riêng. |
| Thành viên | Đọc, tạo issue, mở PR từ fork, trao đổi review; không được push hoặc merge. | Commit, push nhánh chức năng và sửa theo review. |
| Bot / CI | Mặc định chỉ đọc; không được tự push code hoặc tự merge. | Chạy kiểm tra theo quyền tối thiểu. |

Nên đặt repo gốc trong GitHub Organization để cấp thành viên quyền **Read**, chỉ Leader có quyền ghi/quản trị cần thiết. Kiểm tra cả quyền kế thừa từ team, organization base permission, token, GitHub App và deploy key; gỡ đường ghi ngoài Leader. Quyền Read và Write có khả năng push khác nhau theo [tài liệu vai trò GitHub](https://docs.github.com/en/organizations/managing-user-access-to-your-organizations-repositories/managing-repository-roles/repository-roles-for-an-organization).

Leader phải cấu hình và lưu bằng chứng:

- Bật chính sách fork phù hợp với độ riêng tư của repo; private repo phải cho phép thành viên tạo fork trước khi giao việc. Không đưa code riêng tư sang public fork.
- Trên repo gốc, áp dụng quy tắc hạn chế tạo/cập nhật nhánh và tag cho toàn bộ tên nhánh/tag. Nếu dùng rulesets, danh sách được phép vượt quy tắc hạn chế ghi chỉ chứa team Leader; không cấp chung cho vai trò Write hoặc mọi admin.
- Có bộ quy tắc chất lượng riêng cho nhánh tích hợp: bắt buộc PR, giải quyết thảo luận, chặn force push và xóa nhánh. Chỉ bật required status checks khi job tương ứng đã tồn tại và chạy thành công. Không cho quyền vượt quy tắc hạn chế ghi đồng thời bỏ qua bộ quy tắc chất lượng.
- Leader review và tích hợp PR của thành viên. Nếu bật số approval bắt buộc, kiểm tra người review có quyền được GitHub tính và xử lý trước trường hợp PR do chính Leader tạo để tránh khóa luồng tích hợp.
- Không dùng token của Leader trong máy thành viên hoặc workflow của PR từ fork. Không chạy code PR chưa tin cậy với secret hay quyền ghi repo gốc.
- Thử bằng tài khoản thành viên: clone/fetch được, mở PR được, push vào nhánh mới/nhánh hiện có/tag trên repo gốc đều bị từ chối; Leader tích hợp qua PR được.

Các lựa chọn `Restrict creations`, `Restrict updates`, bypass và phạm vi nhánh/tag được mô tả trong [GitHub rulesets](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets). Tính khả dụng phụ thuộc gói và loại repo; xem [protected branches](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches). Nếu tài khoản hiện tại không hỗ trợ, Leader phải chọn cách hosting/quyền phù hợp và kiểm chứng trước khi tuyên bố đã khóa repo.

Tài liệu, CODEOWNERS hoặc Git hook ở máy cá nhân không tự chặn push. Cơ chế bắt buộc nằm ở quyền máy chủ Git. Owner/quản trị nền tảng vẫn có khả năng đổi chính sách; phải ghi nhận danh tính và mọi ngoại lệ.

### 3.2. Luồng làm việc của thành viên

Các URL dưới đây là placeholder, phải thay bằng URL do Leader cung cấp.

```bash
git clone <URL_FORK_CUA_THANH_VIEN> ERP
cd ERP
git remote add upstream <URL_REPOSITORY_GOC>
git remote -v
git fetch upstream
git switch -c feat/sales-SAL-MF-01 upstream/main

# Sau khi sửa và kiểm tra: chỉ stage các file thuộc phạm vi.
git diff
git add Modules/Sales/
git diff --cached
git commit -m "feat(sales): implement SAL-MF-01"
git push -u origin feat/sales-SAL-MF-01
```

`origin` phải là fork; `upstream` là repo gốc. Nếu nhánh tích hợp không tên `main`, dùng tên Leader chỉ định. Mở PR từ nhánh fork về nhánh tích hợp repo gốc, ghi mã FR/MF/AC, nguồn nghiệp vụ, phạm vi, migration và kết quả kiểm tra. Dùng [mẫu PR](.github/PULL_REQUEST_TEMPLATE.md).

Khi cần cập nhật nền, fetch và merge nhánh tích hợp vào nhánh chức năng trên fork, giải quyết xung đột rồi kiểm tra lại. Không push vào `upstream`, không chia sẻ credential Leader và không tự force push repo gốc.

### 3.3. Luồng tích hợp của Leader

1. Kiểm tra khai báo custom, nguồn nghiệp vụ, giới hạn triển khai và checklist bắt buộc đọc.
2. Review code, quyền, migration, queue, dependency và ảnh hưởng tới module khác; yêu cầu sửa tại fork.
3. Kiểm tra bản diff cuối cùng và chạy kiểm tra phù hợp trên môi trường cô lập.
4. Leader thực hiện squash merge PR, đặt nội dung commit tích hợp rõ ràng và giữ thông tin đóng góp trong PR/co-author khi phù hợp.
5. Ghi phiên bản phát hành, migration đã chạy, kết quả smoke test và phương án khôi phục.

“Chỉ Leader commit repo gốc” ở đây nghĩa là chỉ Leader được thực hiện thao tác ghi/tích hợp lên máy chủ. Git vẫn lưu danh tính tác giả đóng góp; tên/email author không phải cơ chế phân quyền. Không sửa giả danh tính để làm bằng chứng tuân thủ. Nếu cần quy định committer của commit tích hợp, Leader kiểm tra metadata và chữ ký commit theo chính sách nhóm.

## 4. Trước khi code: khai báo những gì?

Lưu `Modules/<TênModule>/CUSTOMIZATION.md` cùng PR; một file có thể chứa nhiều thay đổi theo mã yêu cầu. Đây là hồ sơ thiết kế cho review, không phải file ứng dụng tự nạp.

```markdown
# Khai báo custom <TênModule>

- Mã thay đổi / người phụ trách:
- FR, MF, AC liên quan:
- Phần mềm tham khảo, phiên bản, URL, mục/trang và hành vi được dẫn chứng:
- Phần giữ nguyên từ nguồn / phần cần chủ nghiệp vụ xác nhận:
- Phạm vi triển khai đợt này; phần chưa triển khai:
- Route, method, tên route, request/response và lỗi:
- Vai trò, permission, phạm vi doanh nghiệp/bản ghi:
- Bảng dữ liệu, khóa, trạng thái, unique/index, dữ liệu gốc thuộc module nào:
- Migration mới, chuyển đổi dữ liệu cũ, phục hồi và tương thích phiên bản:
- Service, event/job, queue, timeout, retry, idempotency:
- Config/env mới, giá trị mặc định; không ghi secret:
- Module/API nội bộ phụ thuộc; hợp đồng tích hợp:
- Kiểm tra ánh xạ từng AC, dữ liệu kiểm tra và kết quả:
- Cách triển khai, smoke test và khôi phục:
- Nếu có AI: hai chức năng, dữ liệu/nhãn, huấn luyện, checkpoint,
  metric/baseline, môi trường chạy nội bộ, kiểm tra không gọi API bên thứ ba:
- Người review / Leader tích hợp / PR:
```

Mỗi hành vi nghiệp vụ phải có dẫn chứng hỗ trợ chính hành vi đó; link tới trang giới thiệu phần mềm không đủ chứng minh một quy tắc duyệt hoặc công thức tính. Ngưỡng, mức chiết khấu, điều kiện pháp lý chưa có bằng chứng phải được ghi là chưa xác nhận.

## 5. Cấu trúc code và khai báo module

```text
Modules/<TênModule>/
├── REQUIREMENTS.md
├── CUSTOMIZATION.md          # Thêm khi bắt đầu thay đổi
├── Config/
│   ├── config.php            # Metadata cho scanner/launcher
│   └── options.php           # Tùy chọn riêng, nếu cần
├── Providers/ModuleServiceProvider.php
├── Routes/web.php
├── Http/Controllers/
├── Http/Requests/
├── Models/
├── Services/
├── Jobs/
├── Database/
│   ├── Migrations/
│   └── Seeders/
├── Resources/views/
└── Tests/
```

Các thư mục mở rộng chỉ tạo khi sử dụng. Giữ đúng chữ hoa/thường vì container Linux phân biệt tên. Namespace phải khớp đường dẫn PSR-4; tên module lấy từ tên thư mục, ví dụ `Sales`, không phải nhãn hiển thị “Bán hàng”.

### 5.1. Metadata

Ví dụ cấu hình Sales đang có trong [Config/config.php](Modules/Sales/Config/config.php):

```php
<?php
return [
    'label' => 'Bán hàng',
    'icon' => '📈',
    'color' => '#6366f1',
    'enabled' => true,
    'sort_order' => 220,
    'group' => 'Kinh doanh',
    'route' => '/modules/sales',
];
```

Metadata không chứa mật khẩu hoặc logic nghiệp vụ. Giá trị `label/icon/color/enabled/sort_order` đã lưu trong database có thể ghi đè mặc định. Sửa metadata không tự cập nhật giá trị runtime cũ. Thay đổi runtime qua màn hình Super Admin hoặc migration cấu hình có kiểm soát; không ghi ngược file PHP từ request.

### 5.2. Provider, view, migration và config riêng

Ví dụ provider mới `Modules/Sales/Providers/ModuleServiceProvider.php`, chỉ thêm khi Sales thực sự có các thư mục tương ứng:

```php
<?php
namespace Modules\Sales\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/options.php', 'sales_options');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sales');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
```

Ví dụ `Config/options.php`: `<?php return ['page_size' => 20];`. Đọc bằng `config('sales_options.page_size')`. Dùng namespace cấu hình riêng để tránh đè module khác. Chỉ đọc `env()` trong file cấu hình; khai báo biến mới với giá trị mẫu an toàn trong `.env.example`.

Scanner tự đăng ký provider theo đường dẫn trên. Không đăng ký trùng trong `bootstrap/providers.php`. Scanner không tự nạp view, migration, seeder hoặc `Routes/api.php`: provider phải khai báo phần cần dùng. Provider vẫn được đăng ký khi module tắt; không chạy ghi dữ liệu hoặc tác vụ nghiệp vụ trong `boot()`.

Nếu cần API, khai báo tải route và middleware `api`, `auth:sanctum`, `module.active:<TênModule>` cùng permission trong provider theo thiết kế được review. Chỉ tạo file `Routes/api.php` chưa tạo ra endpoint.

## 6. Ví dụ custom nhỏ: endpoint trạng thái Sales

Ví dụ này minh họa cách nối route–controller–permission trên module đang có, không định nghĩa thêm nghiệp vụ bán hàng và không phải thay đổi đã cài vào app.

### 6.1. Khai báo route

Sales hiện có route mẫu qua `ExampleRoutes::register`. Đoạn dưới chỉ minh họa cách bảo vệ endpoint trạng thái; nếu áp dụng, chỉ thêm endpoint cần thiết, **không ghi đè hoặc đăng ký trùng route thực hành hiện có**:

```php
<?php
use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\ModuleStatusController;

Route::prefix('modules/sales')->name('modules.sales.')
    ->middleware(['auth', 'can:access Sales'])
    ->group(function () {
        Route::view('/', 'modules.placeholder', [
            'module' => require __DIR__.'/../Config/config.php',
        ])->name('index');
        Route::get('/status', ModuleStatusController::class)->name('status');
    });
```

Scanner đã bọc `web` và `module.active:Sales`, không cần thêm lặp lại. Trạng thái tắt ở runtime phải chặn cả endpoint mới. Route thực hành hiện có đã bọc auth/permission; khi thêm endpoint nghiệp vụ riêng vẫn phải kiểm tra module và quyền bản ghi như ví dụ.

### 6.2. Controller

File `Modules/Sales/Http/Controllers/ModuleStatusController.php`:

```php
<?php
namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleStatusController
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'module' => 'Sales',
            'available' => true,
        ]);
    }
}
```

Endpoint không trả secret, thông tin kết nối hoặc dữ liệu khách hàng. Controller xử lý HTTP; tính toán nghiệp vụ đặt trong service. Chỉ thêm dữ liệu khi có yêu cầu và kiểm tra quyền bản ghi phù hợp.

### 6.3. Permission và seeder

`access Sales` đã được seeder lõi tạo khi chạy seed. Nếu thêm permission thao tác riêng, tạo seeder trong module và gọi rõ ràng; không giả định mọi seeder module tự chạy.

```php
<?php
namespace Modules\Sales\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SalesPermissionSeeder extends Seeder
{
    public function run(): void
    {
        Permission::firstOrCreate([
            'name' => 'access Sales',
            'guard_name' => 'web',
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
```

```bash
docker compose --profile mysql exec -T app php artisan db:seed \
  --class='Modules\Sales\Database\Seeders\SalesPermissionSeeder'
```

Tạo permission không tự cấp cho người dùng. Leader/quản trị phân quyền theo vai trò đã xác nhận; không tự cấp mọi permission cho mọi tài khoản. Không chạy lại seeder lõi trên môi trường chung để “sửa nhanh”: seeder hiện tại có cập nhật cấu hình module trong database.

## 7. Khi thêm dữ liệu, giao dịch và migration

1. Tìm module sở hữu dữ liệu gốc trong [ranh giới dữ liệu chung](REQUIREMENTS.md#ranh-giới-dữ-liệu-dùng-chung); không tạo thêm bảng khách hàng/tồn kho riêng để né tích hợp.
2. Validate request bằng whitelist trường; lấy chủ sở hữu/phạm vi từ người dùng đã xác thực, không tin `owner_id` hoặc trạng thái do client tự gửi.
3. Kiểm tra quyền hồ sơ trước khi đọc, sửa, tải file hoặc xuất dữ liệu. Dùng query scope hoặc policy; phân trang và lọc quyền ngay ở query.
4. Đặt thay đổi liên quan trong `DB::transaction()`; dùng khóa/unique/idempotency phù hợp khi đồng thời hoặc retry.
5. Migration mới đặt trong `Database/Migrations` và được provider nạp. Dùng tiền tố bảng/module, index và khóa ngoại có tên gọn; tránh tên trùng giữa phân hệ.
6. Dùng Schema Builder/Eloquent; xác nhận driver đích. Có cấu hình MySQL/PostgreSQL/SQL Server không có nghĩa mọi migration đã được kiểm thử đa hệ.
7. Với dữ liệu tiền dùng decimal và quy tắc làm tròn được dẫn chứng; không dùng float. Với trạng thái, khai báo danh sách chuyển hợp lệ trong service thay vì nhận tùy ý từ request.
8. Schema nên mở rộng tương thích trước, backfill có kiểm soát, chuyển code rồi mới loại bỏ trường cũ. File `down()` không thay cho kế hoạch phục hồi dữ liệu đã mất.

Ví dụ thật về kiểm tra quyền cấp hồ sơ:

```php
// Trong controller AI hiện tại, sau route binding và middleware:
$collection->authorizeRead($request->user());   // Đọc bộ tài liệu
$collection->authorizeManage($request->user()); // Chỉ khi cần thao tác quản lý
```

Tham khảo [KnowledgeCollection](Modules/AI/Models/KnowledgeCollection.php) và [CollectionController](Modules/AI/Http/Controllers/CollectionController.php). Không sao chép hai dòng để mặc định mọi thao tác đều đòi quyền quản lý. Global Gate hiện cho Super Admin bypass; quy tắc hạn chế thêm phải tính cả cơ chế này và được review.

Migration đang có như [thêm Markdown](Modules/AI/Database/Migrations/2026_12_14_020000_add_markdown_documents.php) là ví dụ tổ chức Schema. Không sao chép để chạy lại cùng các cột trên database đã nâng cấp.

## 8. Bất đồng bộ: viết job và chọn queue

Không gọi model, parse tài liệu lớn, xuất báo cáo nặng hoặc gửi hàng loạt trong request chờ kết quả. Request ghi trạng thái, dispatch và trả mã tác vụ; giao diện đọc trạng thái theo quyền.

Mẫu đang dùng tại [CollectionController](Modules/AI/Http/Controllers/CollectionController.php):

```php
// $version được tạo trong transaction; chỉ dispatch sau khi commit thành công.
IndexDocument::dispatch($version->id)->afterCommit();
```

Job nên nhận ID, đọc lại hồ sơ và trạng thái, không serialize file hoặc credential vào payload. Kiểm tra phạm vi được phép xử lý và tình trạng nguồn khi chạy; chống job cũ ghi đè phiên bản mới. Tham khảo [IndexDocument](Modules/AI/Jobs/IndexDocument.php) với token lần chạy và khóa bản ghi.

| Queue | Worker hiện tại | Công việc |
| --- | --- | --- |
| `ai-chat` | `worker` | Trả lời hỏi đáp bất đồng bộ. |
| `ai` | `worker` | Lập chỉ mục, chuyển Markdown và dọn vector. |
| `ai-graph` | `ai-graph-worker` | Trích xuất đồ thị. |
| `default` | `worker` | Job thông thường chưa phân luồng. |

Nếu thêm queue mới, phải khai báo worker tiêu thụ nó trong Compose; đặt tên queue trong code chưa đủ. Database queue hiện đáp ứng bất đồng bộ, không bắt buộc có Redis hay RabbitMQ.

Worker hiện dùng `--timeout=1200`, `--tries=1`, `DB_QUEUE_RETRY_AFTER=1500`. Timeout phải nhỏ hơn retry-after; retry HTTP bên trong job cũng phải nằm trong ngân sách thời gian. Cấu hình mặc định ngoài Compose có thể khác, phải kiểm tra môi trường chạy. Đặt retry có giới hạn, giữ trạng thái thất bại dễ hiểu và không tự gửi lại chứng từ/thanh toán khi chưa có idempotency.

Sau thay đổi code worker, thực hiện `queue:restart` hoặc tạo lại worker ở môi trường phát triển. Không đổi trạng thái job trực tiếp trong database để che lỗi.

## 9. Custom AI: tự build model, chạy nội bộ

Đây là yêu cầu nghiệm thu phát triển, không phải xác nhận hệ thống hiện đã có mô hình sinh viên huấn luyện hoặc đã khóa mọi kết nối ra ngoài.

Mỗi phân hệ phải khai báo hai chức năng AI có nguồn tham khảo, dữ liệu vào/ra và tiêu chí riêng. Sinh viên phải nộp mã tiền xử lý/huấn luyện, cấu hình, seed, phiên bản thư viện, dataset manifest và checksum, checkpoint học được, model card, mã suy luận và lệnh tái lập. Hai chức năng dùng chung backbone được phép nếu từng tác vụ có huấn luyện/đầu ra và đánh giá riêng, không tách hai nút gọi cùng model để tính thành hai chức năng.

- Dữ liệu huấn luyện phải có quyền sử dụng, nguồn và quy tắc gán nhãn. Chia train/validation/test theo thời gian hoặc đối tượng phù hợp để tránh cùng chứng từ/khách hàng/tài liệu rò sang tập test.
- Xây kiến trúc và huấn luyện hoặc fine-tune trọng số model nền bằng mã của nhóm; ghi rõ phần kế thừa. Chỉ cài Qwen, viết prompt, tạo embedding hoặc cấu hình RAG chưa đạt yêu cầu tự build model.
- Chọn baseline và metric phù hợp trước khi chạy đánh giá: F1 cho phân loại, MAE cho hồi quy, Recall@k/MRR cho truy xuất, cùng tiêu chí trích dẫn cho RAG. Ngưỡng nghiệm thu phải được thống nhất trên dữ liệu đại diện; không tự công bố accuracy hoặc tốc độ chưa đo.
- Tác vụ ảnh hưởng nghiệp vụ phải cho người dùng kiểm tra gợi ý và ghi nhận chấp nhận/từ chối; không tự duyệt bút toán, tín dụng, nhân sự hoặc hợp đồng bằng kết quả model chưa được xác nhận.
- Trọng số lớn và dữ liệu riêng lưu ngoài Git; repo có manifest/checksum và hướng dẫn chuẩn bị. Tải dependency/model nền lúc chuẩn bị phải được ghi rõ, không trở thành phụ thuộc dịch vụ bên ngoài lúc chạy.

**Ranh giới API:** Laravel gọi Ollama/model server do nhóm vận hành trong Docker là giao tiếp nội bộ được phép. Gọi OpenAI, Gemini, dịch vụ OCR/embedding/rerank hoặc endpoint inference do bên khác vận hành là không được phép trong Module AI; cũng không được gửi dữ liệu qua fallback hoặc telemetry của thư viện.

Cấu hình tham khảo hiện tại ở [Config/rag.php](Modules/AI/Config/rag.php): `http://ollama:11434`, `http://qdrant:6333`, Qwen 2.5 và bge-m3. Không thay URL bằng nhà cung cấp ngoài. Cần có kiểm tra allowlist đích kết nối, cấu hình mạng chặn egress khi vận hành và kiểm thử runtime không có Internet; biến `OLLAMA_NO_CLOUD` một mình không chứng minh mọi code đã tuân thủ. Settings hiện có URL cấu hình được, vì vậy đây còn là hạng mục cần kiểm soát khi phát triển.

RAG phải giữ liên kết tài liệu–phiên bản–chunk–trích dẫn, kiểm tra quyền cả lúc truy xuất lẫn mở nguồn, từ chối kết luận khi thiếu bằng chứng và làm mất hiệu lực nguồn đã xóa/thu hồi. Không cho nội dung tài liệu trở thành lệnh hệ thống hoặc thực thi tool tùy ý.

## 10. Build, kiểm tra và đưa thay đổi lên môi trường chung

Các lệnh dưới đây dành cho cấu hình MySQL và AI của dự án. Khi chỉ sửa tài liệu không cần rebuild app. Không ghi secret hoặc nội dung `.env` vào log/PR.

Trên môi trường phát triển riêng, sau khi chuẩn bị `.env` theo [README](README.md):

```bash
docker compose --profile mysql --profile ai build app
docker compose --profile mysql --profile ai up -d --no-build --renew-anon-volumes
docker compose --profile mysql exec -T app php artisan optimize:clear
docker compose --profile mysql exec -T app php artisan migrate:status
docker compose --profile mysql exec -T app php artisan migrate
docker compose --profile mysql exec -T app php artisan modules:list
docker compose --profile mysql exec -T app php artisan route:list --path=modules/sales
docker compose --profile mysql exec -T app php artisan queue:restart
```

Thay `sales` bằng module đang làm. Lệnh `up` sẽ tạo lại các anonymous volume, gồm vendor của app/workers; dữ liệu database nằm ở named volume. Khi thay dependency, phải cập nhật `composer.lock` và build đồng bộ các service dùng chung image. Không chạy `down -v`, `migrate:fresh` hoặc rollback phá dữ liệu ở môi trường chung.

Kiểm tra trước PR theo phạm vi thay đổi:

- PHP syntax, autoload, route không trùng và provider khởi động được.
- Từng AC được truy vết tới dữ liệu/kịch bản/kết quả; cả nhánh thành công, đầu vào lỗi và xung đột có liên quan.
- Tài khoản có quyền, không quyền, quyền khác chủ sở hữu; truy cập URL trực tiếp, tải file và export; tắt module phải chặn endpoint.
- Migration trên bản cài mới và nâng cấp bản cũ; không mất dữ liệu ngoài kế hoạch.
- Queue nhận và hoàn thành job; retry/job cũ không tạo kết quả trùng hoặc lộ dữ liệu.
- Nếu thay AI, chạy bộ kiểm tra phù hợp, đánh giá model có dữ liệu giữ lại và bằng chứng không gọi API bên thứ ba.

AI có script kiểm tra hiện hữu:

```bash
docker compose --profile mysql --profile ai exec -T app php Modules/AI/Tests/verify.php
```

Script dùng fixture và giả lập HTTP cho các kiểm tra của nó; không thay cho đánh giá model thật hoặc chứng minh cấm egress. Xem [hướng dẫn kiểm tra AI](Modules/AI/README.md) trước khi chạy script live; dùng môi trường/dữ liệu thử riêng.

Leader triển khai môi trường chung theo checklist: sao lưu và kiểm tra khả năng phục hồi → chốt diff/version → build → migration đã review → đồng bộ app/workers/scheduler → xóa cache/restart worker → smoke test theo quyền → ghi nhận kết quả. Với môi trường production, Leader chọn thời điểm chuyển đổi và `migrate --force` sau khi đã kiểm tra kế hoạch; không cho thành viên chạy trực tiếp.

Nếu có lỗi sau phát hành, Leader quyết định khôi phục image/code tương thích schema và dữ liệu đã sao lưu; không mặc định rollback migration là an toàn.

## 11. Checklist bắt buộc trước khi Leader tích hợp

- [ ] Đã đọc tài liệu custom, kiến trúc, bộ yêu cầu chung và yêu cầu phân hệ.
- [ ] Có khai báo custom; mọi nghiệp vụ có dẫn chứng, mã FR/MF/AC và phạm vi triển khai.
- [ ] Code đặt đúng module; thay đổi lõi/dependency có phân tích ảnh hưởng.
- [ ] Metadata, provider, route, view, migration, seeder và permission được khai báo đúng cơ chế thực tế.
- [ ] Đã kiểm tra quyền cấp module/bản ghi, tắt module và tác vụ nền.
- [ ] Có kết quả kiểm tra, migration/phục hồi và hướng dẫn vận hành đủ tái lập.
- [ ] Nếu có AI: hai chức năng được truy vết riêng, có model tự huấn luyện và bằng chứng đánh giá; Module AI không dùng API bên thứ ba.
- [ ] Không có secret, dữ liệu riêng hoặc trọng số lớn trong diff.
- [ ] PR xuất phát từ fork; người tích hợp/push lên repo gốc là Leader.
- [ ] Leader đã kiểm tra quyền hosting thực sự; không chỉ dựa vào cam kết trong tài liệu.

**Điều kiện bắt đầu:** thành viên xác nhận đã đọc và hoàn thành khai báo ở mục 4 trước khi code. **Điều kiện hoàn tất:** Leader review và tích hợp sau khi kiểm tra bằng chứng; số lượng file/code không thay cho kết quả nghiệp vụ được chứng minh.
