(() => {
  const folders = [...document.querySelectorAll('[data-tree-url]')];
  async function load(folder) {
    if (folder.dataset.loaded || folder.dataset.loading) return;
    folder.dataset.loading = '1';
    const target = folder.querySelector('[data-tree-children]');
    try {
      const response = await fetch(folder.dataset.treeUrl, {headers: {Accept: 'text/html'}});
      if (!response.ok || response.redirected) throw Error();
      target.innerHTML = await response.text(); // HTML is server-rendered; user fields are escaped by Blade.
      folder.dataset.loaded = '1';
    } catch {
      target.replaceChildren(document.createTextNode('Không tải được danh sách. '));
      const retry = document.createElement('button'); retry.type = 'button'; retry.className = 'ai-link';
      retry.textContent = 'Thử lại'; retry.onclick = () => load(folder); target.append(retry);
    } finally { delete folder.dataset.loading; }
  }
  folders.forEach(folder => folder.addEventListener('toggle', () => { if (folder.open) load(folder); }));
  document.getElementById('tree-expand')?.addEventListener('click', async () => {
    for (const folder of folders) {
      folder.open = true; await load(folder);
      folder.querySelectorAll('details').forEach(item => { item.open = true; });
    }
  });
  document.getElementById('tree-collapse')?.addEventListener('click', () =>
    folders.forEach(folder => { folder.open = false; folder.querySelectorAll('details').forEach(item => { item.open = false; }); }));
})();
