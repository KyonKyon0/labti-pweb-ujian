// KampusTrack — JS Minim (Modal Tambah/Edit + Konfirmasi Hapus)
document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-open-modal]');
    if (open) {
        const m = document.getElementById(open.dataset.openModal);
        m.querySelector('form').reset();
        m.querySelector('[data-modal-title]').textContent = open.dataset.title;
        m.classList.add('open');
    }

    const edit = e.target.closest('[data-edit-modal]');
    if (edit) {
        const m = document.getElementById(edit.dataset.editModal);
        m.querySelector('[data-modal-title]').textContent = edit.dataset.title;
        for (const [k, v] of Object.entries(edit.dataset)) {
            if (!k.startsWith('field')) continue;
            const input = m.querySelector(`[name="${k[5].toLowerCase() + k.slice(6)}"]`);
            if (input) input.value = v;
        }
        m.classList.add('open');
    }

    if (e.target.closest('[data-close-modal]')) e.target.closest('.modal').classList.remove('open');
    else if (e.target.classList.contains('modal')) e.target.classList.remove('open');
});

document.addEventListener('submit', (e) => {
    if (e.target.dataset.confirm && !confirm(e.target.dataset.confirm)) e.preventDefault();
});
