(function () {
    'use strict';

    function init() {
        const panel = document.querySelector('[data-ticket-extra-input]');
        if (!panel) return;

        const input = panel.querySelector('input[type="file"]');
        const preview = panel.querySelector('[data-ticket-extra-preview]');
        const error = panel.querySelector('#ticket-extra-error');
        const remove = panel.querySelector('#hapus_foto_tambahan');
        if (!input || !preview || !error) return;

        let objectUrls = [];
        const resetPreview = () => {
            for (const url of objectUrls) URL.revokeObjectURL(url);
            objectUrls = [];
            preview.replaceChildren();
        };

        function render() {
            resetPreview();
            const files = Array.from(input.files || []);
            let message = '';

            if (files.length > 4) {
                message = 'Maksimal empat foto tambahan.';
            } else if (files.some(file => file.size > 2 * 1024 * 1024)) {
                message = 'Setiap foto tambahan maksimal 2 MB.';
            } else if (files.some(file => !/\.(jpe?g|png|webp)$/i.test(file.name))) {
                message = 'Gunakan foto JPG, PNG, atau WebP.';
            } else if (files.length && remove?.checked) {
                message = 'Jangan pilih penggantian foto dan hapus semua secara bersamaan.';
            }

            input.setCustomValidity(message);
            error.textContent = message;
            if (message) return;

            for (const file of files) {
                const col = document.createElement('div');
                col.className = 'col-6';
                const img = document.createElement('img');
                const url = URL.createObjectURL(file);
                objectUrls.push(url);
                img.src = url;
                img.alt = 'Pratinjau foto tambahan';
                img.className = 'img-fluid rounded border';
                img.style.aspectRatio = '4 / 3';
                img.style.objectFit = 'cover';
                img.style.width = '100%';
                const label = document.createElement('div');
                label.className = 'small text-muted text-truncate';
                label.textContent = file.name;
                col.append(img, label);
                preview.append(col);
            }
        }

        input.addEventListener('change', render);
        remove?.addEventListener('change', render);
        window.addEventListener('pagehide', event => {
            if (!event.persisted) resetPreview();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
