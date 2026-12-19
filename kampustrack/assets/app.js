// KampusTrack — Minimal JS (Modal Tambah/Edit + Konfirmasi Hapus)
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-open-modal]');
    if (addBtn) {
        const modal = document.getElementById(addBtn.dataset.openModal);
        if (!modal) return;
        const form = modal.querySelector('form');
        if (form) form.reset();
        const title = modal.querySelector('[data-modal-title]');
        if (title && addBtn.dataset.title) title.textContent = addBtn.dataset.title;
        openModal(modal.id);
    }

    const editBtn = e.target.closest('[data-edit-modal]');
    if (editBtn) {
        const modal = document.getElementById(editBtn.dataset.editModal);
        if (!modal) return;
        const title = modal.querySelector('[data-modal-title]');
        if (title && editBtn.dataset.title) title.textContent = editBtn.dataset.title;
        Object.entries(editBtn.dataset).forEach(([key, val]) => {
            if (!key.startsWith('field')) return;
            const name = key.slice(5).replace(/^./, (c) => c.toLowerCase());
            const input = modal.querySelector(`[name="${name}"]`);
            if (input) input.value = val;
        });
        openModal(modal.id);
    }

    if (e.target.closest('[data-close-modal]')) {
        closeModal(e.target.closest('.modal').id);
    } else if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
});
