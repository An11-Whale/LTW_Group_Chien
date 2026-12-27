# Quy trình làm việc nhóm Discuss

## Repository

- Repo nhóm: `https://github.com/chung1602/Lap-trinh-web-1287.git`.
- Thành viên làm việc trên repo nhóm bằng branch riêng; không cùng push trực tiếp vào nhánh tích hợp.
- Trưởng nhóm review PR, tổng hợp tiến độ Chủ nhật và đưa bản đã review lên repo/nhánh của giảng viên theo đúng mã lớp–ca được cấp.
- Không push thẳng vào `main` của repo giảng viên nếu chưa được cho phép.
- Trong workspace hiện tại, `destination` trỏ tới repo nhóm và `origin` trỏ repo ERP.Core. Luôn chạy `git remote -v` và xác nhận nhánh trước khi push; không đổi remote của đồng đội nếu chưa thống nhất.

## Nhánh và phân công tuần 1

Sprint plan, daily meeting và báo cáo nằm trong [kế hoạch Tuần 1](week1/plans/week1-plan.md).

| Người | Nhánh gợi ý | Deliverable |
| --- | --- | --- |
| Nguyễn Minh Chung (Leader) | `docs/discuss-mf-week1` | G0, ERD tích hợp, Docker evidence, review/weekly report |
| Mai Nguyễn Nam Hải | `docs/discuss-mf01-mf02` | [MF01_CHANNELS.md](week1/MF01_CHANNELS.md), [MF02_MESSAGES.md](week1/MF02_MESSAGES.md), kế hoạch AI-01 |
| Phan Đình Phát | `docs/discuss-mf03-mf04` | [MF03_MF04.md](week1/MF03_MF04.md), kế hoạch AI-02 |

Nếu repo nhóm dùng nhánh mặc định khác `main`, lấy tên nhánh từ trưởng nhóm thay vì đoán.

## Luồng cho mỗi thành viên

Khi clone trực tiếp repo nhóm, Git thường đặt remote đó tên `origin`. Trong workspace Leader hiện tại, remote repo nhóm được đặt tên `destination`; kiểm tra bằng `git remote -v` thay vì đoán.

```powershell
git status --short
git remote -v
git fetch origin

# Ví dụ cho Mai Nguyễn Nam Hải; Phát dùng branch/file list của mình trong bảng.
git switch -c docs/discuss-mf01-mf02 origin/main

# Chỉ stage file thuộc đầu việc của mình.
git diff
git add Modules/Discuss/Docs/week1/MF01_CHANNELS.md Modules/Discuss/Docs/week1/MF02_MESSAGES.md
git diff --cached
git commit -m "docs(discuss): thiết kế DSC-MF-01/02"
git push -u origin docs/discuss-mf01-mf02
```

Nếu nhánh tích hợp repo nhóm không tên `main`, thay `origin/main` bằng nhánh do Leader chỉ định. Tạo PR vào nhánh tích hợp repo nhóm, ghi mã DSC-FR/MF/RQ/AC, file thay đổi, test/evidence, phần chưa chốt và tiến độ dựa trên checklist. Không commit `.env`, dữ liệu hội thoại thật, dump database hoặc file ngoài phạm vi.

## Tổng hợp Chủ nhật

1. Thành viên cập nhật PR và nêu deliverable đã xong/chưa xong.
2. Leader review diff, xác nhận bằng chứng, merge PR đạt yêu cầu vào nhánh tích hợp nhóm.
3. Tính tiến độ từng người theo `đầu việc hoàn tất có thể review / tổng đầu việc được giao`; không dùng % chia nhân lực.
4. Leader tạo commit/PR lên repo giảng viên theo mã lớp–ca; không ghi hoàn thành nếu chưa có bằng chứng.
5. Để lại kết quả Docker/test và phần còn mở cho tuần kế tiếp.

Trong workspace hiện tại, nếu bạn muốn tạo branch Leader để review tài liệu trước khi push repo nhóm:

```powershell
git fetch destination
git switch -c docs/discuss-mf-week1 destination/main
git add Modules/Discuss/CUSTOMIZATION.md Modules/Discuss/Docs/
git diff --cached --check
git diff --cached
```

Sau khi review staged diff và sẵn sàng tự push:

```powershell
git commit -m "docs(discuss): nộp tiến độ Tuần 1 - G0"
git push -u destination docs/discuss-mf-week1
```

Các lệnh trên chỉ stage tài liệu Discuss, không stage thay đổi `docker-compose.yml` đang có trong workspace. Chưa push vào nhánh `main`; mở PR vào repo nhóm để thành viên review.

## Commit message tuần 1

```text
docs(discuss): nộp tiến độ Tuần 1 (nhóm 3 thành viên - G0)

- Leader: G0 [x/y], ERD [x/y], Docker [x/y].
- Mai Nguyễn Nam Hải: DSC-MF-01/02, AI-01 plan [x/y].
- Phan Đình Phát: DSC-MF-03/04, AI-02 plan [x/y].
- Mã lớp-ca: <mã chính xác do giảng viên cấp>.
```

Thay `[x/y]` bằng checklist thực tế đã có bằng chứng; không dùng ví dụ làm số liệu thật.
