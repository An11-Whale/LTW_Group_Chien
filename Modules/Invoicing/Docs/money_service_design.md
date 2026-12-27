# Thiết kế bộ tính tiền/thuế – Services/Money

- **Nguyên tắc số học:** Lưu tiền tệ bằng `DECIMAL` trong DB; tính toán dùng `bcmath` hoặc integer minor units. Cấm dùng `float` và cấm hard-code thuế/làm tròn trong service.
- **Đọc cấu hình:** `invoicing_money.money.scale`, `rounding_mode`, `default_tax_rate_bps`.
- **Interface / hàm dự kiến:**
  - `calculateLineAmount(string $quantity, string $unitPrice, int $scale): string`
  - `calculateTax(string $amount, int $taxRateBps, string $roundingMode, int $scale): string`
  - `calculateTotals(array $lines, array $config): array`
  - `allocatePayment(string $paymentAmount, array $targets): array`
- **Điểm ghi "chưa xác nhận" (G0):**
  - Thuế suất theo từng nhóm hàng/dịch vụ: chưa xác nhận.
  - Làm tròn theo dòng hay theo tổng hóa đơn: chưa xác nhận.
  - Xử lý tiền thừa / trả trước khi phân bổ: chưa xác nhận.