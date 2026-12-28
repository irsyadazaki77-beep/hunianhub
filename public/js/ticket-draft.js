(function () {
    'use strict';

    const fields = ['judul', 'kategori', 'deskripsi'];
    const urgencies = ['rendah', 'sedang', 'tinggi', 'darurat'];
    const maxAge = 7 * 24 * 60 * 60 * 1000;
    const keyFor = (userId) => 'hunianhub:ticket-draft:v1:' + userId;

    function makeStore(storage, userId, now = Date.now) {
        const key = keyFor(userId);
        function clear() {
            try {
                storage.removeItem(key);
                return true;
            } catch {
                return false;
            }
        }
        return {
            clear,
            read() {
                try {
                    const raw = storage.getItem(key);
                    if (raw === null) return { ok: true, data: null };
                    let record;
                    try {
                        record = JSON.parse(raw);
                    } catch {
                        return { ok: clear(), data: null };
                    }
                    if (!record || typeof record.savedAt !== 'number'
                        || !Number.isFinite(record.savedAt)
                        || record.savedAt > now() || now() - record.savedAt > maxAge
                        || !record.fields || !fields.every(name => typeof record.fields[name] === 'string')) {
                        return { ok: clear(), data: null };
                    }
                    const data = Object.fromEntries(fields.map(name => [name, record.fields[name]]));
                    if (urgencies.includes(record.fields.urgensi)) data.urgensi = record.fields.urgensi;
                    return { ok: true, data };
                } catch {
                    return { ok: false, data: null };
                }
            },
            write(values) {
                try {
                    const data = Object.fromEntries(fields.map(name => [name, String(values[name] ?? '')]));
                    if (urgencies.includes(values.urgensi)) data.urgensi = values.urgensi;
                    if (!data.judul.trim() && !data.deskripsi.trim() && !data.kategori && (!data.urgensi || data.urgensi === 'sedang')) return clear();
                    storage.setItem(key, JSON.stringify({ savedAt: now(), fields: data }));
                    return true;
                } catch {
                    return false;
                }
            }
        };
    }

    function init(doc, storage, notifyEvent = name => new Event(name, { bubbles: true })) {
        // Only a server-confirmed successful creation can automatically remove a draft.
        const completed = doc.querySelector('[data-ticket-draft-completed]');
        if (completed?.dataset.ticketDraftCompleted) {
            makeStore(storage, completed.dataset.ticketDraftCompleted).clear();
        }

        const panel = doc.querySelector('[data-ticket-draft-panel]');
        const form = doc.querySelector('form[data-ticket-draft-form]');
        if (!panel || !form || !panel.dataset.ticketDraftPanel) return;

        const status = panel.querySelector('[data-ticket-draft-status]');
        const clearButton = panel.querySelector('[data-ticket-draft-clear]');
        const activeFields = form.elements.namedItem('urgensi') ? [...fields, 'urgensi'] : fields;
        const controls = Object.fromEntries(activeFields.map(name => [name, form.elements.namedItem(name)]));
        if (!status || !clearButton || activeFields.some(name => !controls[name] || typeof controls[name].value !== 'string')) return;

        // Storage exceptions never prevent normal form submission.
        const store = makeStore(storage, panel.dataset.ticketDraftPanel);
        const values = () => Object.fromEntries(activeFields.map(name => [name, controls[name].value]));
        const setStatus = message => { status.textContent = message; };
        const report = (ok, success) => {
            setStatus(ok ? success : 'Draft tidak dapat disimpan di browser ini. Formulir tetap bisa dikirim.');
            return ok;
        };
        let restoring = false;
        const save = () => {
            if (restoring) return;
            const data = values();
            const ok = store.write(data);
            const hasContent = data.judul.trim() || data.deskripsi.trim() || data.kategori || (data.urgensi && data.urgensi !== 'sedang');
            report(ok, hasContent ? 'Draft tersimpan otomatis di browser ini.' : 'Belum ada draft yang tersimpan.');
        };

        const initial = store.read();
        if (!initial.ok) {
            report(false);
        } else if (panel.dataset.ticketDraftOld === '1') {
            // Server validation input has precedence over older browser drafts.
            save();
        } else if (initial.data) {
            restoring = true;
            for (const name of activeFields) {
                const control = controls[name];
                const value = initial.data[name];
                if (typeof value !== 'string') continue;
                if (control.tagName === 'SELECT' && !Array.from(control.options).some(option => option.value === value)) continue;
                control.value = value;
                control.dispatchEvent(notifyEvent('input'));
                control.dispatchEvent(notifyEvent('change'));
            }
            restoring = false;
            setStatus('Draft dipulihkan. Pilih kembali foto bukti jika diperlukan.');
        }

        for (const name of activeFields) {
            controls[name].addEventListener('input', save);
            controls[name].addEventListener('change', save);
        }
        form.addEventListener('submit', save);

        clearButton.addEventListener('click', () => {
            // Do not alter file input or the existing photo preview.
            if (!store.clear()) {
                report(false);
                return;
            }
            restoring = true;
            for (const name of activeFields) {
                const control = controls[name];
                if (control.tagName === 'SELECT') {
                    control.selectedIndex = Array.from(control.options).findIndex(option => option.defaultSelected);
                    if (control.selectedIndex < 0) control.selectedIndex = 0;
                } else {
                    control.value = '';
                }
                control.dispatchEvent(notifyEvent('input'));
                control.dispatchEvent(notifyEvent('change'));
            }
            restoring = false;
            setStatus('Draft dihapus. Foto yang sudah dipilih tidak diubah.');
        });
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { makeStore, init, keyFor, maxAge };
    }
    if (typeof document !== 'undefined') {
        const start = () => {
            let storage;
            try {
                storage = window.localStorage;
            } catch {
                storage = undefined;
            }
            init(document, storage);
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
        else start();
    }
})();
