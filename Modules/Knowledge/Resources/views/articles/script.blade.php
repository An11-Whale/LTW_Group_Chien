<script>
(() => {
    const byId = id => document.getElementById(id);
    const form = byId('editor'), body = byId('content'), topic = byId('topic_id'), parent = byId('parent_id');
    const issue = byId('issue'), vault = byId('vault'), upload = byId('upload');
    const input = byId('file'), target = byId('target'), feedback = byId('feedback');
    const templates = {
        heading: ['## ', 'Đề mục', ''],
        bullet: ['- ', 'Mục thứ nhất', '\n- Mục thứ hai'],
        number: ['1. ', 'Bước đầu tiên', '\n2. Bước tiếp theo'],
        table: ['| ', 'Hạng mục', ' | Nội dung |\n| --- | --- |\n| A | Chi tiết |'],
        sample: ['> **Ví dụ** — ', 'Nội dung minh họa', ''],
        link: ['[', 'Tên nguồn', '](https://example.org)']
    };
    function filterParents() {
        for (const option of parent.querySelectorAll('[data-topic]')) {
            option.disabled = option.hidden = option.dataset.topic !== topic.value;
            if (option.disabled && option.selected) parent.value = '';
        }
    }
    filterParents();
    topic.onchange = filterParents;
    form.querySelectorAll('[data-tool]').forEach(button => button.onclick = () => {
        const key = button.dataset.tool;
        const [prefix, sample, suffix] = templates[key];
        const start = body.selectionStart, end = body.selectionEnd;
        const value = body.value.slice(start, end) || sample;
        const before = (start && key !== 'link' ? '\n\n' : '') + prefix;
        body.setRangeText(before + value + suffix, start, end);
        body.focus();
        body.setSelectionRange(start + before.length, start + before.length + value.length);
    });
    async function send(url, data) {
        const response = await fetch(url, {method:'POST', headers:{Accept:'application/json'}, body:data, redirect:'error'});
        if (response.ok) return response;
        const json = await response.json().catch(() => ({}));
        const messages = {
            403:'Bạn không còn quyền. Hãy kiểm tra tài khoản.',
            404:'Không còn truy cập được hồ sơ hoặc phân hệ. Hãy kiểm tra lại.',
            409:'Phiên bản hoặc mã yêu cầu đã thay đổi. Hãy sao chép nội dung trước khi tải lại.',
            419:'Phiên đăng nhập đã hết. Hãy sao chép nội dung trước khi đăng nhập lại.'
        };
        throw new Error(Object.values(json.errors || {}).flat()[0] || messages[response.status] || 'Không thể xử lý. Hãy thử lại.');
    }
    async function attempt(element, work) {
        element.textContent = '';
        element.hidden = false;
        const controls = [...form.querySelectorAll('button:not(:disabled)')];
        controls.forEach(b => b.disabled = true);
        try { await work(); }
        catch (e) {
            element.textContent = e instanceof TypeError ? 'Mất kết nối. Hãy thử lại.' : e.message;
            element.scrollIntoView({block:'nearest'});
        } finally {
            if (!element.textContent) element.hidden = true;
            controls.forEach(b => b.disabled = false);
        }
    }
    byId('preview').onclick = () => {
        if (!form.reportValidity()) return;
        attempt(issue, async () => {
            const response = await send(form.dataset.preview, new FormData(form));
            if (!(response.headers.get('Content-Type') || '').includes('text/html')) throw new Error('Không thể xem trước.');
            byId('rendered').innerHTML = await response.text();
            byId('result').showModal();
            byId('result').scrollTop = 0;
        });
    };
    form.addEventListener('submit', event => {
        if (input?.files.length) {
            event.preventDefault();
            feedback.textContent = 'Hãy tải tệp lên trước khi lưu, hoặc bỏ chọn tệp.';
            input.focus();
        }
    });
    if (!upload) return;
    // getRandomValues cũng hoạt động trên môi trường HTTP nội bộ của lớp.
    const newKey = () => crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g,
        digit => (Number(digit) ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (Number(digit) / 4)))).toString(16));
    let key = newKey();
    function refresh() {
        key = newKey();
        byId('revoke-panel').hidden = !target.value;
        byId('revoke-panel').open = false;
        byId('why').value = '';
    }
    input.onchange = target.onchange = refresh;
    function requestData() {
        const data = new FormData();
        data.append('_token', form.elements._token.value);
        data.append('idempotency_key', key);
        return data;
    }
    upload.onclick = () => attempt(feedback, async () => {
        const file = input.files[0];
        if (!file || file.size > 1048576) throw new Error('Chọn một tệp tối đa 1 MiB.');
        const data = requestData();
        data.append('file', file);
        if (target.value) {
            data.append('attachment_id', target.value);
            data.append('base', target.selectedOptions[0].dataset.base);
        }
        const response = await send(vault.dataset.url, data);
        const row = await response.json();
        const label = document.createElement('label');
        label.className = 'check';
        label.dataset.attachment = row.attachment_id;
        const check = document.createElement('input');
        Object.assign(check, {type:'checkbox', name:'files[]', value:row.id, checked:true});
        label.append(check, document.createTextNode(row.filename + ' · v' + row.revision));
        byId('versions').prepend(label);
        const option = new Option('#' + row.attachment_id + ' · ' + row.filename + ' (v' + row.revision + ')', row.attachment_id);
        option.dataset.base = row.revision;
        const old = [...target.options].find(o => o.value === String(row.attachment_id));
        if (old) old.remove();
        target.add(option);
        target.value = input.value = '';
        refresh();
        feedback.textContent = 'Đã gắn v' + row.revision + '. Kiểm tra các phiên bản đã chọn trước khi lưu.';
    });
    byId('revoke').onclick = () => attempt(feedback, async () => {
        const reason = byId('why').value.trim(), id = target.value;
        if (!reason || !id) throw new Error('Chọn tài liệu và nhập lý do thu hồi.');
        if (!confirm('Thu hồi tất cả phiên bản của ' + target.selectedOptions[0].text + '?')) return;
        const data = requestData();
        data.append('reason', reason);
        await send(vault.dataset.url + '/' + id + '/revoke', data);
        for (const item of byId('versions').querySelectorAll('label')) {
            if (item.dataset.attachment === id) item.remove();
        }
        [...target.options].find(option => option.value === id)?.remove();
        target.value = '';
        refresh();
        feedback.textContent = 'Đã thu hồi mọi phiên bản. Hãy kiểm tra lại nguồn trước khi lưu.';
    });
})();
</script>
