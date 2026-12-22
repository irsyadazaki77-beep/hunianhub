(() => {
    const lightbox = document.getElementById('ticket-lightbox');
    if (lightbox?.showModal) {
        const image = lightbox.querySelector('img');
        document.querySelectorAll('[data-ticket-zoom]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || !link.href) return;
                event.preventDefault();
                image.src = link.href;
                lightbox.showModal();
            });
        });
        lightbox.addEventListener('click', event => {
            if (event.target === lightbox) lightbox.close();
        });
        lightbox.addEventListener('close', () => image.removeAttribute('src'));
    }

    const form = document.getElementById('ticket-form');
    if (!form) return;

    const description = form.elements.deskripsi;
    const count = document.getElementById('ticket-count');
    const updateCount = () => {
        count.textContent = description.value.length + ' / ' + description.maxLength;
        count.hidden = false;
    };
    updateCount();
    description.addEventListener('input', updateCount);

    const input = form.elements.foto_bukti;
    const drop = document.getElementById('ticket-drop');
    const picker = drop.querySelector('.ticket-picker');
    const preview = document.getElementById('ticket-preview');
    const link = preview.querySelector('a');
    const image = preview.querySelector('img');
    const saved = link.getAttribute('href');
    const info = document.getElementById('ticket-file');
    const error = document.getElementById('ticket-error');
    const clear = document.getElementById('ticket-clear');
    const submit = form.querySelector('button[type="submit"]');
    const originalLabel = submit.innerHTML;
    let objectUrl = null;
    let checking = false;
    let sending = false;

    input.classList.add('visually-hidden');
    document.getElementById('ticket-controls').hidden = false;

    // The original, server-side photo stays untouched until a successful PUT.
    function display(file) {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = file ? URL.createObjectURL(file) : null;
        const url = objectUrl || saved;
        picker.hidden = !!url;
        preview.hidden = !url;
        clear.hidden = !file;
        if (url) {
            link.href = url;
            image.src = url;
        } else {
            link.removeAttribute('href');
            image.removeAttribute('src');
        }
        if (!file) {
            info.textContent = saved ? 'Lihat foto saat ini' : '';
            return;
        }
        const size = file.size >= 1048576
            ? (file.size / 1048576).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' MB'
            : Math.ceil(file.size / 1024) + ' KB';
        info.textContent = file.name + ' · ' + size;
    }

    function reset(message = '') {
        checking = false;
        submit.disabled = false;
        input.value = '';
        error.textContent = message ? message + (saved ? ' Foto lama tetap digunakan.' : ' Belum ada foto terlampir.') : '';
        display(null);
    }

    function choosePhoto() {
        const file = input.files[0];
        if (!file) return reset();
        if (!/\.(jpe?g|png|webp)$/i.test(file.name) || (file.type && !/^image\/(jpeg|png|webp)$/i.test(file.type))) {
            return reset('Pilih foto JPG, PNG, atau WebP.');
        }
        if (file.size > 2 * 1024 * 1024) return reset('Ukuran foto melebihi 2 MB. Pilih foto yang lebih kecil.');
        error.textContent = '';
        checking = true;
        submit.disabled = true;
        display(file);
        const candidate = objectUrl;
        // Ignore late results if the user already picked another photo.
        image.decode().then(() => {
            if (objectUrl === candidate) {
                checking = false;
                submit.disabled = false;
            }
        }).catch(() => {
            if (objectUrl === candidate) reset('Foto tidak dapat dibaca. Pilih file lain.');
        });
    }

    input.addEventListener('change', choosePhoto);
    clear.addEventListener('click', () => {
        reset();
        input.focus();
    });
    drop.addEventListener('dragover', event => {
        event.preventDefault();
        if (event.dataTransfer.types.includes('Files')) drop.classList.add('dragging');
    });
    drop.addEventListener('dragleave', () => drop.classList.remove('dragging'));
    drop.addEventListener('drop', event => {
        event.preventDefault();
        drop.classList.remove('dragging');
        if (sending) return;
        const files = event.dataTransfer.files;
        if (files.length !== 1) {
            error.textContent = 'Seret satu foto saja.' + (input.files.length ? ' Foto yang dipilih sebelumnya tetap digunakan.' : '');
            return;
        }
        input.files = files;
        choosePhoto();
    });

    form.addEventListener('submit', event => {
        if (sending || checking || event.defaultPrevented) {
            event.preventDefault();
            return;
        }
        sending = true;
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        submit.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>';
        submit.append(submit.dataset.busy);
    });

    // Restore controls when returning through browser history.
    function initialize() {
        sending = false;
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
        submit.innerHTML = originalLabel;
        updateCount();
        if (input.files.length) choosePhoto();
        else display(null);
    }
    initialize();
    window.addEventListener('pageshow', event => {
        if (event.persisted) initialize();
    });
})();
