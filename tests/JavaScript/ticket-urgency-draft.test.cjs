const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const script = path.resolve(__dirname, '../../public/js/ticket-draft.js');
const loaded = { exports: {} };
vm.runInThisContext('(function (module, exports) {\n' + fs.readFileSync(script, 'utf8') + '\n})', { filename: script })(loaded, loaded.exports);
const { makeStore, init, keyFor } = loaded.exports;

function memory() {
    const items = new Map();
    return {
        getItem: key => items.get(key) ?? null,
        setItem: (key, value) => items.set(key, value),
        removeItem: key => items.delete(key),
    };
}

function setup({ storage = memory(), old = false, initial = {}, completed = false } = {}) {
    const control = (name, value) => {
        const el = new EventTarget();
        el.value = value;
        el.tagName = ['kategori', 'urgensi'].includes(name) ? 'SELECT' : 'INPUT';
        el.options = (name === 'urgensi' ? ['rendah', 'sedang', 'tinggi', 'darurat'] : ['', 'air', 'listrik']).map(value => ({ value, defaultSelected: value === (name === 'urgensi' ? 'sedang' : '') }));
        Object.defineProperty(el, 'selectedIndex', { set(index) { el.value = el.options[index]?.value ?? ''; } });
        return el;
    };
    const controls = {
        judul: control('judul', initial.judul ?? ''),
        kategori: control('kategori', initial.kategori ?? ''),
        deskripsi: control('deskripsi', initial.deskripsi ?? ''),
        urgensi: control('urgensi', initial.urgensi ?? 'sedang'),
        foto_bukti: control('foto_bukti', 'photo.jpg')
    };
    const form = new EventTarget();
    form.elements = { namedItem: name => controls[name] };
    const status = { textContent: '' };
    const button = new EventTarget();
    const panel = {
        dataset: { ticketDraftPanel: '42', ticketDraftOld: old ? '1' : '0' },
        querySelector: selector => selector.includes('status') ? status : button
    };
    const doc = { querySelector(sel) {
        if (sel.includes('completed')) return completed ? { dataset: { ticketDraftCompleted: '42' } } : null;
        if (sel.includes('panel')) return completed ? null : panel;
        return completed ? null : form;
    }};
    init(doc, storage);
    return { controls, storage, button, form, status };
}

const sample = { judul: 'Keran bocor', kategori: 'air', deskripsi: 'Air menetes' };


test('urgency is saved and recovered without persisting photos', () => {
    const a = setup();
    a.controls.urgensi.value = 'tinggi';
    a.controls.urgensi.dispatchEvent(new Event('change'));
    const b = setup({ storage: a.storage });
    assert.equal(b.controls.urgensi.value, 'tinggi');
    assert.equal(b.controls.foto_bukti.value, 'photo.jpg');
    assert.equal(makeStore(a.storage, '42').read().data.foto_bukti, undefined);
});

test('existing drafts without urgency remain readable and use the form default', () => {
    const storage = memory();
    makeStore(storage, '42').write(sample);
    const b = setup({ storage });
    assert.equal(b.controls.judul.value, sample.judul);
    assert.equal(b.controls.urgensi.value, 'sedang');
});

test('validation input wins over stored urgency', () => {
    const storage = memory();
    makeStore(storage, '42').write({ ...sample, urgensi: 'tinggi' });
    const b = setup({ storage, old: true, initial: { ...sample, urgensi: 'rendah' } });
    assert.equal(b.controls.urgensi.value, 'rendah');
    assert.equal(makeStore(storage, '42').read().data.urgensi, 'rendah');
});

test('clear restores default urgency and does not remove photos', () => {
    const a = setup();
    a.controls.urgensi.value = 'darurat';
    a.controls.urgensi.dispatchEvent(new Event('change'));
    a.button.dispatchEvent(new Event('click'));
    assert.equal(a.controls.urgensi.value, 'sedang');
    assert.equal(makeStore(a.storage, '42').read().data, null);
    assert.equal(a.controls.foto_bukti.value, 'photo.jpg');
});

test('invalid urgency is not persisted', () => {
    const storage = memory();
    makeStore(storage, '42').write({ ...sample, urgensi: 'bad' });
    assert.deepEqual(makeStore(storage, '42').read().data, sample);
});

test('the default alone does not create a draft', () => {
    const a = setup();
    a.controls.urgensi.dispatchEvent(new Event('change'));
    assert.equal(a.storage.getItem(keyFor('42')), null);
});
