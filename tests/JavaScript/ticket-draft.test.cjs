const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

// Memuat JavaScript agar kompatibel dengan CommonJS dan ES Module
const scriptPath = path.resolve(
    __dirname,
    '../../public/js/ticket-draft.js'
);

const source = fs.readFileSync(scriptPath, 'utf8');

const draftModule = {
    exports: {}
};

const loadDraft = vm.runInThisContext(
    '(function (module, exports) {\n' + source + '\n})',
    { filename: scriptPath }
);

loadDraft(draftModule, draftModule.exports);

const {
    makeStore,
    init,
    keyFor,
    maxAge
} = draftModule.exports;

// Simulasi localStorage
function memory() {
    const items = new Map();

    return {
        getItem: key => items.get(key) ?? null,

        setItem: (key, value) => items.set(key, value),

        removeItem: key => items.delete(key),
    };
}

// Simulasi formulir laporan
function setup({
    storage = memory(),
    old = false,
    initial = {},
    completed = false
} = {}) {

    const control = (name, value) => {

        const el = new EventTarget();

        el.value = value;

        el.tagName = name === 'kategori'
            ? 'SELECT'
            : 'INPUT';

        el.options = ['', 'air', 'listrik'].map(value => ({
            value,
            defaultSelected: value === ''
        }));

        Object.defineProperty(el, 'selectedIndex', {

            set(index) {
                el.value = el.options[index]?.value ?? '';
            }

        });

        return el;
    };

    const controls = {

        judul: control(
            'judul',
            initial.judul ?? ''
        ),

        kategori: control(
            'kategori',
            initial.kategori ?? ''
        ),

        deskripsi: control(
            'deskripsi',
            initial.deskripsi ?? ''
        ),

        foto_bukti: control(
            'foto_bukti',
            'photo.jpg'
        )
    };

    const form = new EventTarget();

    form.elements = {
        namedItem: name => controls[name]
    };

    const status = {
        textContent: ''
    };

    const button = new EventTarget();

    const panel = {

        dataset: {
            ticketDraftPanel: '42',
            ticketDraftOld: old ? '1' : '0'
        },

        querySelector: selector =>
            selector.includes('status')
                ? status
                : button
    };

    const doc = {

        querySelector(sel) {

            if (sel.includes('completed')) {

                return completed
                    ? {
                        dataset: {
                            ticketDraftCompleted: '42'
                        }
                    }
                    : null;
            }

            if (sel.includes('panel')) {
                return completed ? null : panel;
            }

            return completed ? null : form;
        }
    };

    init(doc, storage);

    return {
        controls,
        storage,
        button,
        form,
        status
    };
}

// Data dummy untuk pengujian
const sample = {
    judul: 'Keran bocor',
    kategori: 'air',
    deskripsi: 'Air menetes'
};

// TEST 1
// Memastikan draft hanya menyimpan field yang diizinkan
// dan terpisah berdasarkan akun pengguna
test(
    'draft stores only the three allowed text fields and isolates account IDs',
    () => {

        const storage = memory();

        const a = makeStore(storage, '42');

        assert.equal(
            a.write({
                ...sample,
                foto_bukti: 'test.jpg',
                _token: 'secret'
            }),
            true
        );

        assert.deepEqual(
            a.read().data,
            sample
        );

        assert.equal(
            makeStore(storage, '43').read().data,
            null
        );
    }
);

// TEST 2
// Memastikan draft kedaluwarsa dan draft rusak dihapus
test(
    'expired and corrupt drafts are removed on next read',
    () => {

        const storage = memory();

        makeStore(
            storage,
            '42',
            () => 100
        ).write(sample);

        assert.equal(
            makeStore(
                storage,
                '42',
                () => 101 + maxAge
            ).read().data,
            null
        );

        assert.equal(
            storage.getItem(keyFor('42')),
            null
        );

        storage.setItem(
            keyFor('42'),
            'bad JSON'
        );

        assert.deepEqual(
            makeStore(storage, '42').read(),
            {
                ok: true,
                data: null
            }
        );
    }
);

// TEST 3
// Memastikan draft tersimpan dan dapat dipulihkan
test(
    'typing saves the draft and another form restores it',
    () => {

        const a = setup();

        a.controls.judul.value = sample.judul;

        a.controls.kategori.value = sample.kategori;

        a.controls.deskripsi.value = sample.deskripsi;

        a.controls.deskripsi.dispatchEvent(
            new Event('input')
        );

        const b = setup({
            storage: a.storage
        });

        assert.equal(
            b.controls.judul.value,
            sample.judul
        );

        assert.equal(
            b.controls.kategori.value,
            sample.kategori
        );

        assert.equal(
            b.controls.deskripsi.value,
            sample.deskripsi
        );

        assert.match(
            b.status.textContent,
            /dipulihkan/
        );
    }
);

// TEST 4
// Memastikan input dari validasi server diprioritaskan
// dan draft tidak terhapus saat tombol submit ditekan
test(
    'old validation input takes precedence and submit alone does not delete draft',
    () => {

        const storage = memory();

        makeStore(storage, '42').write(sample);

        const form = setup({

            storage,

            old: true,

            initial: {
                judul: 'Judul revisi'
            }
        });

        form.form.dispatchEvent(
            new Event('submit')
        );

        assert.equal(
            makeStore(storage, '42').read().data.judul,
            'Judul revisi'
        );
    }
);

// TEST 5
// Memastikan tombol hapus draft berfungsi
// tanpa menghapus foto yang sedang dipilih
test(
    'clear button removes draft and leaves the existing photo input untouched',
    () => {

        const storage = memory();

        makeStore(storage, '42').write(sample);

        const form = setup({
            storage
        });

        form.button.dispatchEvent(
            new Event('click')
        );

        assert.equal(
            makeStore(storage, '42').read().data,
            null
        );

        assert.equal(
            form.controls.judul.value,
            ''
        );

        assert.equal(
            form.controls.deskripsi.value,
            ''
        );

        assert.equal(
            form.controls.foto_bukti.value,
            'photo.jpg'
        );
    }
);

// TEST 6
// Memastikan konfirmasi keberhasilan server
// hanya menghapus draft milik akun terkait
test(
    'server-confirmed success clears only the current account draft',
    () => {

        const storage = memory();

        makeStore(storage, '42').write(sample);

        makeStore(storage, '43').write(sample);

        setup({
            storage,
            completed: true
        });

        assert.equal(
            makeStore(storage, '42').read().data,
            null
        );

        assert.deepEqual(
            makeStore(storage, '43').read().data,
            sample
        );
    }
);

// TEST 7
// Memastikan kegagalan localStorage tidak menghalangi
// proses pengiriman formulir laporan
test(
    'unavailable browser storage does not block normal submit',
    () => {

        const disabled = {

            getItem() {
                throw Error();
            },

            setItem() {
                throw Error();
            },

            removeItem() {
                throw Error();
            }
        };

        const form = setup({
            storage: disabled
        });

        form.controls.judul.value = 'New';

        form.controls.judul.dispatchEvent(
            new Event('input')
        );

        assert.match(
            form.status.textContent,
            /tidak dapat disimpan/
        );

        assert.equal(
            form.form.dispatchEvent(
                new Event('submit', {
                    cancelable: true
                })
            ),
            true
        );
    }
);
