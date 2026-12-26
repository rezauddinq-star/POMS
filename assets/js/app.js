document.getElementById('toggle')?.addEventListener('click', () => document.getElementById('side').classList.toggle('open'));
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
