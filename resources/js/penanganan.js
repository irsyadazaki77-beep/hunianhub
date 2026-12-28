import DataTable from 'datatables.net-bs5';
import Swal from 'sweetalert2';

window.DataTable = DataTable;
window.Swal = Swal;

function showFlashMessage() {
    const { flashSuccess, flashError, flashWarning, flashInfo } = document.body.dataset;

    if (flashSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: flashSuccess,
            timer: 2500,
            showConfirmButton: false,
        });
    } else if (flashError) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: flashError,
        });
    } else if (flashWarning) {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: flashWarning,
        });
    } else if (flashInfo) {
        Swal.fire({
            icon: 'info',
            title: 'Informasi',
            text: flashInfo,
        });
    }
}

function bindConfirmForms() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('form-confirm')) {
            return;
        }

        e.preventDefault();

        Swal.fire({
            title: form.dataset.title || 'Yakin melanjutkan?',
            text: form.dataset.text || 'Tindakan ini akan memproses data.',
            icon: form.dataset.icon || 'warning',
            showCancelButton: true,
            confirmButtonColor: form.dataset.confirmColor || '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: form.dataset.confirmText || 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
}

function bindFilterEvents(table, filterIds, resetBtnId) {
    filterIds.forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', () => table.ajax.reload());
        }
    });

    const resetBtn = document.getElementById(resetBtnId);
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            filterIds.forEach((id) => {
                const el = document.getElementById(id);
                if (el) {
                    el.value = '';
                }
            });
            table.ajax.reload();
        });
    }
}

function bindExportUrlSync(exportBtnId, paramMap, filterIds, resetBtnId) {
    const syncExportUrl = () => {
        const exportBtn = document.getElementById(exportBtnId);
        if (!exportBtn) {
            return;
        }

        const baseUrl = exportBtn.dataset.baseUrl || exportBtn.getAttribute('href');
        const params = new URLSearchParams();

        Object.entries(paramMap).forEach(([paramKey, elementId]) => {
            const value = document.getElementById(elementId)?.value || '';
            if (value) {
                params.set(paramKey, value);
            }
        });

        const query = params.toString();
        exportBtn.href = query ? `${baseUrl}?${query}` : baseUrl;
    };

    filterIds.forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', syncExportUrl);
        }
    });

    const resetBtn = document.getElementById(resetBtnId);
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            setTimeout(syncExportUrl, 0);
        });
    }

    syncExportUrl();
}

function initTabelTiket() {
    const tableEl = document.getElementById('tabelTiket');
    if (!tableEl) {
        return;
    }

    const ajaxUrl = tableEl.dataset.ajaxUrl;
    const filterIds = ['filterStatus', 'filterKategori', 'filterUnit', 'filterMulai', 'filterSelesai'];

    const table = new DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: {
            url: ajaxUrl,
            data(d) {
                d.status = document.getElementById('filterStatus')?.value || '';
                d.kategori = document.getElementById('filterKategori')?.value || '';
                d.unit_id = document.getElementById('filterUnit')?.value || '';
                d.tanggal_mulai = document.getElementById('filterMulai')?.value || '';
                d.tanggal_selesai = document.getElementById('filterSelesai')?.value || '';
            },
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'judul', name: 'judul' },
            { data: 'pelapor', name: 'pelapor' },
            { data: 'unit_nama', name: 'unit_nama' },
            { data: 'kategori', name: 'kategori' },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false },
        ],
        order: [[6, 'desc']],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ tiket',
            infoEmpty: 'Tidak ada data tiket',
            zeroRecords: 'Data tidak ditemukan',
            processing: 'Memuat data...',
        },
    });

    bindFilterEvents(table, filterIds, 'btnResetFilter');
    bindExportUrlSync('btnExportTiketExcel', {
        status: 'filterStatus',
        kategori: 'filterKategori',
        unit_id: 'filterUnit',
        tanggal_mulai: 'filterMulai',
        tanggal_selesai: 'filterSelesai',
    }, filterIds, 'btnResetFilter');
    bindExportUrlSync('btnExportTiketPdf', {
        status: 'filterStatus',
        kategori: 'filterKategori',
        unit_id: 'filterUnit',
        tanggal_mulai: 'filterMulai',
        tanggal_selesai: 'filterSelesai',
    }, filterIds, 'btnResetFilter');

    // Sesuaikan lebar kolom DataTables saat tab "Semua Tiket" dibuka
    const semuaTiketTabBtn = document.getElementById('btn-tab-semua-tiket');
    if (semuaTiketTabBtn) {
        semuaTiketTabBtn.addEventListener('shown.bs.tab', () => {
            table.columns.adjust();
        });
    }
}

function initTabelRiwayat() {
    const tableEl = document.getElementById('tabelRiwayat');
    if (!tableEl) {
        return;
    }

    const ajaxUrl = tableEl.dataset.ajaxUrl;
    const filterIds = ['filterStatus', 'filterUnit', 'filterMulai', 'filterSelesai'];

    const table = new DataTable(tableEl, {
        processing: true,
        serverSide: true,
        ajax: {
            url: ajaxUrl,
            data(d) {
                d.status_update = document.getElementById('filterStatus')?.value || '';
                d.unit_id = document.getElementById('filterUnit')?.value || '';
                d.tanggal_mulai = document.getElementById('filterMulai')?.value || '';
                d.tanggal_selesai = document.getElementById('filterSelesai')?.value || '';
            },
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'tiket_judul', name: 'tiket_judul' },
            { data: 'unit_nama', name: 'unit_nama' },
            { data: 'status_update', name: 'status_update' },
            { data: 'catatan', name: 'catatan' },
            { data: 'admin_nama', name: 'admin_nama' },
            { data: 'created_at', name: 'created_at', className: 'text-nowrap small' },
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false, className: 'text-nowrap' },
        ],
        order: [[6, 'desc']],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ riwayat',
            infoEmpty: 'Tidak ada data riwayat',
            zeroRecords: 'Data tidak ditemukan',
            processing: 'Memuat data...',
        },
    });

    bindFilterEvents(table, filterIds, 'btnResetFilter');
    bindExportUrlSync('btnExportExcel', {
        status_update: 'filterStatus',
        unit_id: 'filterUnit',
        tanggal_mulai: 'filterMulai',
        tanggal_selesai: 'filterSelesai',
    }, filterIds, 'btnResetFilter');
    bindExportUrlSync('btnExportPdf', {
        status_update: 'filterStatus',
        unit_id: 'filterUnit',
        tanggal_mulai: 'filterMulai',
        tanggal_selesai: 'filterSelesai',
    }, filterIds, 'btnResetFilter');
}

function bindKpiQuickFilter() {
    const kpiCards = document.querySelectorAll('[data-kpi-filter]');
    const statusSelect = document.getElementById('filterStatus');
    const targetSection = document.getElementById('sectionDaftarTiket');
    const semuaTiketTabBtn = document.getElementById('btn-tab-semua-tiket');

    if (!kpiCards.length || !statusSelect) {
        return;
    }

    const syncActiveCard = () => {
        const current = statusSelect.value || '';
        kpiCards.forEach((card) => {
            card.classList.toggle('is-active', (card.dataset.kpiFilter || '') === current);
        });
    };

    kpiCards.forEach((card) => {
        const applyFilter = () => {
            if (semuaTiketTabBtn && window.bootstrap?.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(semuaTiketTabBtn).show();
            }
            statusSelect.value = card.dataset.kpiFilter || '';
            statusSelect.dispatchEvent(new Event('change'));
            syncActiveCard();
            if (targetSection) {
                setTimeout(() => {
                    targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 150);
            }
        };

        card.addEventListener('click', applyFilter);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                applyFilter();
            }
        });
    });

    statusSelect.addEventListener('change', syncActiveCard);
    document.getElementById('btnResetFilter')?.addEventListener('click', () => {
        setTimeout(syncActiveCard, 0);
    });
}

function bindQuickNotes() {
    document.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-quick-note]');
        if (!chip) {
            return;
        }

        const textarea = document.getElementById('catatan');
        if (textarea) {
            textarea.value = chip.dataset.quickNote || '';
            textarea.focus();
        }

        const statusSelect = document.getElementById('status');
        if (statusSelect && chip.dataset.quickStatus) {
            statusSelect.value = chip.dataset.quickStatus;
        }
    });
}

function bindDashboardTabHash() {
    const tabList = document.getElementById('penangananDashboardTabs');
    if (!tabList) {
        return;
    }

    const tabMap = {
        '#ringkasan': 'btn-tab-ringkasan',
        '#terbaru': 'btn-tab-terbaru',
        '#semua-tiket': 'btn-tab-semua-tiket',
    };

    const reverseMap = Object.fromEntries(
        Object.entries(tabMap).map(([hash, id]) => [id, hash])
    );

    const activateFromHash = () => {
        const targetId = tabMap[window.location.hash];
        if (!targetId) {
            return;
        }
        const btn = document.getElementById(targetId);
        if (btn && window.bootstrap?.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(btn).show();
        }
    };

    tabList.querySelectorAll('[data-bs-toggle="tab"]').forEach((btn) => {
        btn.addEventListener('shown.bs.tab', () => {
            const hash = reverseMap[btn.id];
            if (hash && window.location.hash !== hash) {
                window.history.replaceState(null, '', hash);
            }
        });
    });

    activateFromHash();
}

function bindPhotoLightbox() {
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-lightbox-src]');
        if (!trigger) {
            return;
        }

        const modalEl = document.getElementById('photoLightboxModal');
        const imgEl = document.getElementById('photoLightboxImg');
        const titleEl = document.getElementById('photoLightboxTitle');
        const linkEl = document.getElementById('photoLightboxOpenLink');

        if (!modalEl || !imgEl || !window.bootstrap?.Modal) {
            return;
        }

        const src = trigger.dataset.lightboxSrc || '';
        imgEl.src = src;
        if (titleEl) {
            titleEl.textContent = trigger.dataset.lightboxTitle || 'Preview Foto';
        }
        if (linkEl) {
            linkEl.href = src;
        }

        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    showFlashMessage();
    bindConfirmForms();
    bindQuickNotes();
    bindPhotoLightbox();
    initTabelTiket();
    initTabelRiwayat();
    bindKpiQuickFilter();
    bindDashboardTabHash();
});
