<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>SIG-AI-02 Playbook Review</title>
  <style>
    body { font-family: system-ui, sans-serif; max-width: 820px; margin: 24px auto; padding: 0 16px; }
    textarea, input, select { width: 100%; padding: 8px; margin: 4px 0 12px; box-sizing: border-box; }
    button { padding: 8px 14px; margin-right: 8px; cursor: pointer; }
    .box { border: 1px solid #ddd; border-radius: 6px; padding: 14px; margin-top: 16px; background: #fafafa; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; background: #e8eefc; font-weight: 600; }
  </style>
</head>
<body>
  <h2>SIG-AI-02 - Doi chieu dieu khoan voi Playbook</h2>
  <form id="reviewForm">
    <label>Dieu khoan hop dong</label>
    <textarea name="clause_text" rows="3" required>Phat vi pham hop dong la 20% gia tri phan nghia vu bi vi pham.</textarea>
    <label>Quy dinh trong Playbook da duyet</label>
    <textarea name="playbook_text" rows="3" required>Muc phat vi pham toi da khong qua 8% gia tri phan nghia vu bi vi pham.</textarea>
    <label>Loai hop dong</label>
    <select name="contract_type">
      <option value="service">service</option>
      <option value="sales">sales</option>
      <option value="purchase">purchase</option>
      <option value="nda">nda</option>
    </select>
    <button type="submit">Phan tich bang AI noi bo</button>
  </form>

  <div id="resultBox" class="box" style="display:none;">
    <p><strong>Nhan de xuat:</strong> <span id="lbl" class="badge"></span></p>
    <p><strong>Do tu tin:</strong> <span id="conf"></span> | <strong>Abstained:</strong> <span id="abs"></span></p>
    <p><strong>Giai thich:</strong> <span id="rat"></span></p>
    <p><strong>Trang thai:</strong> <span id="st"></span></p>
    <button type="button" onclick="sendDecision('accept')">Chap nhan</button>
    <button type="button" onclick="sendDecision('reject')">Tu choi</button>
  </div>

  <script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let currentJobId = null;

    document.getElementById('reviewForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const res = await fetch('/modules/sign/ai/playbook-review/analyze', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(Object.fromEntries(fd.entries()))
      });
      const data = await res.json();
      currentJobId = data.job_id;
      document.getElementById('resultBox').style.display = 'block';
      document.getElementById('lbl').textContent = data.result.predicted_label;
      document.getElementById('conf').textContent = data.result.confidence;
      document.getElementById('abs').textContent = data.result.abstained;
      document.getElementById('rat').textContent = data.result.rationale;
      document.getElementById('st').textContent = data.status;
    });

    async function sendDecision(action) {
      if (!currentJobId) return;
      const res = await fetch(`/modules/sign/ai/playbook-review/${currentJobId}/${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ note: 'Reviewed via UI' })
      });
      const data = await res.json();
      document.getElementById('st').textContent = data.status;
    }
  </script>
</body>
</html>