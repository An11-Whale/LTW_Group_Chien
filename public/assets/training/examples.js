/* Poll same-origin status only. Không dùng innerHTML với output nghiệp vụ/model. */
(() => {
    const labels = {queued: 'Chờ worker', running: 'Đang kiểm tra', passed: 'Đạt kiểm tra mẫu',
        needs_attention: 'Cần xem lại', expired: 'Hết hiệu lực', failed: 'Thất bại'};
    for (const card of document.querySelectorAll('[data-run-status]')) {
        if (!['queued', 'running'].includes(card.dataset.runStatus)) continue;
        const url = new URL(card.dataset.statusUrl, window.location.href);
        if (url.origin !== window.location.origin) continue;
        let polls = 0;
        const poll = async () => {
            if (++polls > 80) return; // Không poll vô hạn khi worker chưa được bật.
            if (document.hidden) { setTimeout(poll, 3000); return; }
            const abort = new AbortController();
            const timer = setTimeout(() => abort.abort(), 8000);
            try {
                const response = await fetch(url, {credentials: 'same-origin', redirect: 'error',
                    headers: {'Accept': 'application/json'}, signal: abort.signal});
                if (!response.ok) {
                    card.querySelector('[data-state]').textContent = 'Không đọc được trạng thái; kiểm tra phiên đăng nhập/quyền.';
                    return;
                }
                const value = await response.json();
                const suffix = value.revision !== value.current_revision ? ' · bản cũ' : '';
                card.querySelector('[data-state]').textContent = (labels[value.status] || value.status) + suffix;
                card.querySelector('[data-result]').textContent = value.result
                    ? JSON.stringify(value.result, null, 2) : (value.error_code || 'Chưa có kết quả.');
                if (!['queued', 'running'].includes(value.status)) return;
            } catch (_) {
                card.querySelector('[data-state]').textContent = 'Đang chờ kết nối; có thể tải lại trang khi cần.';
            } finally { clearTimeout(timer); }
            setTimeout(poll, 3000);
        };
        setTimeout(poll, 1500);
    }
})();
