@auth
@php
    $terasContext = app(\App\Services\TerasContextService::class);
    $terasGreeting = $terasContext->buildProactiveGreeting(Auth::user());
    $terasPrompts = Auth::user()->role === 'admin'
        ? [
            'Prioritas hari ini',
            'Ringkasan hari ini',
            'Siapa belum bayar?',
            'Unit kosong',
            'Rekap keuangan',
            'Rekap & export',
            'Cek pemakaian token',
            'Buatkan draft WA reminder iuran yang sopan',
        ]
        : [
            'Status lapor RT',
            'Tagihan belum lunas',
            'Status tiket',
            'Unit & fasilitas saya',
            'Kontak darurat',
            'Cara cetak kuitansi PDF',
        ];
    $terasHistory = session('teras_chat_history', []);
    $terasQuotaLimit = max(1, (int) (Auth::user()->role === 'admin'
        ? config('services.class_ai.admin_daily_quota', 50)
        : config('services.class_ai.daily_quota', 20)));
    $terasQuotaUsed = (int) \Illuminate\Support\Facades\Cache::get('teras_quota:' . Auth::id() . ':' . now()->toDateString(), 0);
    $terasQuotaRemaining = max(0, $terasQuotaLimit - $terasQuotaUsed);
@endphp

<div id="terasWidget"
     class="teras-widget"
     data-chat-url="{{ route('teras.chat') }}"
     data-ticket-url="{{ route('teras.tickets.store') }}"
     data-cancel-draft-url="{{ route('teras.drafts.cancel') }}"
     data-admin-riwayat-url="{{ route('teras.admin.riwayat') }}"
     data-admin-verify-rt-url-base="{{ url('/teras/admin/verifikasi-rt') }}"
     data-reset-url="{{ route('teras.reset') }}"
     data-csrf="{{ csrf_token() }}"
     data-quota-limit="{{ $terasQuotaLimit }}"
     data-greeting='@json($terasGreeting)'
     data-history='@json($terasHistory)'>

    <!-- Popup Panel -->
    <div id="terasPanel" class="teras-panel shadow-lg" role="dialog" aria-label="Teras Asisten HunianHub" aria-hidden="true">
        <div class="teras-header d-flex align-items-center justify-content-between px-3 py-2">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/teras-logo.svg') }}" alt="Logo Teras" width="32" height="32" class="rounded-circle flex-shrink-0" style="border: 1px solid rgba(255,255,255,0.2);">
                <div>
                    <div class="fw-bold text-white small lh-sm">Teras</div>
                    <div class="text-white-50" style="font-size: 0.7rem;">
                        <span class="teras-dot"></span>Sisa AI: <span id="terasQuotaText">{{ $terasQuotaRemaining }}/{{ $terasQuotaLimit }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" id="terasResetBtn" class="btn btn-sm text-white-50 border-0 p-1" title="Reset Chat" aria-label="Reset percakapan">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
                <button type="button" id="terasCloseBtn" class="btn btn-sm text-white-50 border-0 p-1" title="Tutup" aria-label="Tutup Teras">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div id="terasMessages" class="teras-messages p-3"></div>

        <!-- Persistent compact quick-prompt bar -->
        <div class="teras-chip-bar px-2 pt-2 pb-1 border-top bg-white">
            @foreach ($terasPrompts as $prompt)
                <button type="button" class="btn btn-sm teras-chip flex-shrink-0" data-prompt="{{ $prompt }}">{{ $prompt }}</button>
            @endforeach
        </div>

        <form id="terasForm" class="teras-footer bg-white px-2 pb-1 pt-1 d-flex align-items-end gap-2">
            <textarea id="terasInput" rows="1" class="form-control form-control-sm border-0 bg-light rounded-3 px-3 py-2" placeholder="Tanya Teras... (Shift+Enter baris baru)" maxlength="500" required></textarea>
            <button type="submit" id="terasSendBtn" class="btn btn-primary btn-sm rounded-circle flex-shrink-0 d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" aria-label="Kirim pesan">
                <i class="bi bi-send-fill" style="font-size: 0.8rem;"></i>
            </button>
        </form>
        <div class="bg-white px-3 pb-1 d-flex justify-content-end">
            <span id="terasCharCount" class="text-muted" style="font-size: 0.65rem;">0/500</span>
        </div>
    </div>

    <!-- Floating Trigger Button (Electric Lime Neo-Bento Pill) -->
    <button type="button" id="terasToggleBtn" class="btn btn-lime teras-fab shadow-sm d-inline-flex align-items-center gap-2 rounded-pill ps-2 pe-3 py-2 fw-bold" aria-expanded="false" aria-controls="terasPanel" title="Buka Teras AI (Alt+T)">
        <img src="{{ asset('images/teras-logo.svg') }}" alt="" width="24" height="24" class="rounded-circle">
        <span>Tanya Teras</span>
    </button>
</div>

<style>
    .teras-widget {
        position: fixed;
        right: 18px;
        bottom: 16px;
        z-index: 1030;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
        pointer-events: none;
    }
    .teras-fab {
        background-color: #b8f35b;
        border: 1px solid #9fd940;
        color: #111111;
        font-size: 0.85rem;
        pointer-events: auto;
        box-shadow: 0 8px 24px rgba(17, 17, 17, 0.14) !important;
        transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.15s ease, box-shadow 0.2s ease;
    }
    .teras-fab:hover {
        background-color: #a7e642;
        border-color: #8cc92d;
        color: #111111;
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(17, 17, 17, 0.18) !important;
    }
    .teras-fab:active {
        transform: scale(0.96);
    }
    .teras-panel {
        width: 400px;
        max-width: calc(100vw - 24px);
        height: 550px;
        max-height: calc(100vh - 105px);
        background: #ffffff;
        border: 1px solid #e6e6e2;
        border-radius: 20px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(14px) scale(0.95);
        transform-origin: bottom right;
        transition: opacity 0.22s ease, transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.22s ease;
    }
    .teras-panel.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
        transform: translateY(0) scale(1);
    }
    @keyframes terasBubbleIn {
        from {
            opacity: 0;
            transform: translateY(6px) scale(0.98);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    @keyframes terasDotWave {
        0%, 60%, 100% {
            transform: translateY(0);
            opacity: 0.45;
        }
        30% {
            transform: translateY(-4px);
            opacity: 1;
        }
    }
    .teras-typing-dots {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 2px;
        vertical-align: middle;
    }
    .teras-typing-dots span {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background-color: #6b6b66;
        display: inline-block;
        animation: terasDotWave 1.2s ease-in-out infinite;
    }
    .teras-typing-dots span:nth-child(2) { animation-delay: 0.16s; }
    .teras-typing-dots span:nth-child(3) { animation-delay: 0.32s; }
    .teras-header {
        background-color: #111111;
    }
    .teras-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #b8f35b;
        margin-right: 5px;
        animation: hhDotPulse 2.2s ease-in-out infinite;
    }
    .teras-messages {
        flex: 1;
        overflow-y: auto;
        background-color: #f6f6f3;
        display: flex;
        flex-direction: column;
        gap: 8px;
        scroll-behavior: smooth;
    }
    .teras-bubble {
        max-width: 90%;
        padding: 9px 13px;
        border-radius: 14px;
        font-size: 0.84rem;
        line-height: 1.48;
        word-wrap: break-word;
        animation: terasBubbleIn 0.22s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    .teras-bubble-bot {
        align-self: flex-start;
        background-color: #ffffff;
        color: #111111;
        border: 1px solid #e6e6e2;
        border-bottom-left-radius: 4px;
    }
    .teras-bubble-user {
        align-self: flex-end;
        background-color: #111111;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }
    .teras-bubble code {
        display: inline-block;
        background-color: #ece8ff;
        color: #4c1d95;
        border: 1px solid #ddd6fe;
        padding: 0 5px;
        border-radius: 5px;
        font-size: 0.74rem;
        font-weight: 600;
        white-space: nowrap;
        font-family: inherit;
    }
    .teras-bubble-user code {
        background-color: rgba(184, 243, 91, 0.25);
        color: #eefad5;
        border-color: rgba(184, 243, 91, 0.4);
    }
    .teras-meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.67rem;
        color: #6b6b66;
        margin-top: -4px;
        margin-left: 2px;
    }
    .teras-meta-btn {
        background: none;
        border: none;
        padding: 0;
        font-size: 0.67rem;
        color: #111111;
        font-weight: 600;
        cursor: pointer;
        text-decoration: underline;
    }
    .teras-draft-card {
        align-self: flex-start;
        width: 94%;
        background-color: #ffffff;
        border: 1px solid #e6e6e2;
        border-left: 3px solid #b8f35b;
        border-radius: 14px;
        padding: 10px 12px;
        font-size: 0.78rem;
    }
    .teras-chip-bar {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: #d4d4ce transparent;
        padding-bottom: 6px !important;
        padding-right: 18px;
    }
    .teras-chip-bar::-webkit-scrollbar {
        height: 4px;
    }
    .teras-chip-bar::-webkit-scrollbar-thumb {
        background-color: #d4d4ce;
        border-radius: 999px;
    }
    .teras-chip {
        background-color: #f6f6f3;
        border: 1px solid #e6e6e2;
        color: #111111;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 500;
        padding: 3px 10px;
        white-space: nowrap;
    }
    .teras-chip:hover {
        background-color: #b8f35b;
        border-color: #9fd940;
        color: #111111;
    }
    .teras-wa-btn {
        background-color: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
        font-size: 0.72rem;
    }
    .teras-wa-btn:hover {
        background-color: #15803d;
        border-color: #15803d;
        color: #ffffff;
    }
    #terasInput {
        resize: none;
        max-height: 96px;
        overflow-y: auto;
        line-height: 1.4;
    }
    @media (max-width: 575.98px) {
        .teras-widget {
            right: 12px;
            bottom: 12px;
        }
        .teras-panel {
            width: calc(100vw - 24px);
            height: 76vh;
        }
    }
</style>

<script>
(() => {
    const widget = document.getElementById('terasWidget');
    if (!widget) return;

    const panel = document.getElementById('terasPanel');
    const toggleBtn = document.getElementById('terasToggleBtn');
    const closeBtn = document.getElementById('terasCloseBtn');
    const resetBtn = document.getElementById('terasResetBtn');
    const messagesEl = document.getElementById('terasMessages');
    const form = document.getElementById('terasForm');
    const input = document.getElementById('terasInput');
    const sendBtn = document.getElementById('terasSendBtn');
    const quotaText = document.getElementById('terasQuotaText');
    const charCount = document.getElementById('terasCharCount');

    const chatUrl = widget.dataset.chatUrl;
    const ticketUrl = widget.dataset.ticketUrl;
    const cancelDraftUrl = widget.dataset.cancelDraftUrl;
    const adminRiwayatUrl = widget.dataset.adminRiwayatUrl;
    const adminVerifyRtBase = widget.dataset.adminVerifyRtUrlBase;
    const resetUrl = widget.dataset.resetUrl;
    const csrf = widget.dataset.csrf;
    let initialGreeting = 'Halo! Ada yang bisa **Teras** bantu hari ini?';
    try { initialGreeting = JSON.parse(widget.dataset.greeting || '""') || initialGreeting; } catch {}

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const formatMarkdown = (str) => escapeHtml(str)
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^\*])\*([^\*\n]+?)\*(?!\*)/g, '$1<em>$2</em>')
        .replace(/(^|\n)- (.+)/g, '$1&bull; $2')
        .replace(/\n/g, '<br>');

    const modeLabel = (mode) => {
        if (mode === 'local') return 'Cepat (0 token)';
        if (mode === 'ai') return 'AI · Class AI';
        if (mode === 'quota') return 'Mode Hemat (kuota habis)';
        if (mode === 'offline') return 'Mode Offline';
        return '';
    };

    const scrollBottom = () => {
        requestAnimationFrame(() => {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        });
    };

    const autoGrow = () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 96) + 'px';
        if (charCount) {
            charCount.textContent = `${input.value.length}/500`;
        }
    };

    const renderDraftCard = (draft, messageIndex = null) => {
        if (!draft || !draft.judul || !draft.kategori || !draft.deskripsi) return;

        const card = document.createElement('div');
        card.className = 'teras-draft-card shadow-sm mt-1';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center gap-2 mb-1';
        header.innerHTML = `<span class="fw-bold text-dark"><i class="bi bi-clipboard2-check text-primary me-1"></i>Konfirmasi Laporan</span><span class="badge bg-light text-dark border text-uppercase">${escapeHtml(draft.kategori)}</span>`;
        card.appendChild(header);

        const viewBody = document.createElement('div');
        viewBody.className = 'text-secondary mb-2';
        viewBody.innerHTML = `
            <div class="fw-semibold text-dark">${escapeHtml(draft.judul)}</div>
            <div class="small text-muted mb-1">${escapeHtml(draft.unit || '')}</div>
            <div class="small">${escapeHtml(draft.deskripsi)}</div>
        `;
        card.appendChild(viewBody);

        // Inline editable fields (hidden until user clicks "Edit")
        const editBox = document.createElement('div');
        editBox.className = 'd-none mb-2';
        editBox.innerHTML = `
            <input type="text" class="form-control form-control-sm mb-1 teras-draft-judul" maxlength="255" placeholder="Judul laporan" value="${escapeHtml(draft.judul)}">
            <select class="form-select form-select-sm mb-1 teras-draft-kategori" style="min-height: 31px;">
                ${['air', 'listrik', 'wifi', 'kebersihan', 'lainnya'].map(k => `<option value="${k}" ${draft.kategori === k ? 'selected' : ''}>${k.toUpperCase()}</option>`).join('')}
            </select>
            <textarea rows="2" class="form-control form-control-sm mb-1 teras-draft-deskripsi" maxlength="5000" placeholder="Deskripsi kendala">${escapeHtml(draft.deskripsi)}</textarea>
            <div class="small text-muted mb-1">Foto bukti (opsional, maks. 2 MB):</div>
            <input type="file" class="form-control form-control-sm teras-draft-foto" accept=".jpg,.jpeg,.png,.webp">
        `;
        card.appendChild(editBox);

        const btnWrap = document.createElement('div');
        btnWrap.className = 'd-flex flex-wrap gap-1 align-items-center';

        if (draft.sent_ticket_code) {
            btnWrap.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Terkirim ${escapeHtml(draft.sent_ticket_code)}</span>`;
        } else if (draft.canceled) {
            btnWrap.innerHTML = '<span class="small text-muted fst-italic">Draft dibatalkan.</span>';
        } else {
            const sendDraftBtn = document.createElement('button');
            sendDraftBtn.type = 'button';
            sendDraftBtn.className = 'btn btn-primary btn-sm py-1 px-2 fw-semibold';
            sendDraftBtn.style.fontSize = '0.72rem';
            sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan';

            const editToggleBtn = document.createElement('button');
            editToggleBtn.type = 'button';
            editToggleBtn.className = 'btn btn-light border btn-sm py-1 px-2';
            editToggleBtn.style.fontSize = '0.72rem';
            editToggleBtn.textContent = 'Edit / Foto';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-link btn-sm text-muted py-1 px-2 text-decoration-none';
            cancelBtn.style.fontSize = '0.72rem';
            cancelBtn.textContent = 'Batal';

            editToggleBtn.addEventListener('click', () => {
                const isEditing = !editBox.classList.contains('d-none');
                editBox.classList.toggle('d-none', isEditing);
                viewBody.classList.toggle('d-none', !isEditing);
                editToggleBtn.textContent = isEditing ? 'Edit / Foto' : 'Tutup Edit';
                scrollBottom();
            });

            cancelBtn.addEventListener('click', () => {
                editBox.classList.add('d-none');
                viewBody.classList.remove('d-none');
                btnWrap.innerHTML = '<span class="small text-muted fst-italic">Draft dibatalkan.</span>';
                fetch(cancelDraftUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        draft_id: draft.draft_id || null,
                        message_index: messageIndex,
                    }),
                }).catch(() => {});
            });

            sendDraftBtn.addEventListener('click', async () => {
                const judulVal = editBox.querySelector('.teras-draft-judul').value.trim();
                const kategoriVal = editBox.querySelector('.teras-draft-kategori').value;
                const deskripsiVal = editBox.querySelector('.teras-draft-deskripsi').value.trim();
                const fotoInput = editBox.querySelector('.teras-draft-foto');
                const fotoFile = fotoInput.files?.[0] || null;

                if (!judulVal || !deskripsiVal) {
                    appendBubble('bot', 'Judul dan deskripsi laporan tidak boleh kosong.', [], 'offline');
                    return;
                }

                sendDraftBtn.disabled = true;
                cancelBtn.disabled = true;
                sendDraftBtn.textContent = 'Mengirim...';

                const formData = new FormData();
                formData.append('judul', judulVal);
                formData.append('kategori', kategoriVal);
                formData.append('deskripsi', deskripsiVal);
                if (draft.draft_id) formData.append('draft_id', draft.draft_id);
                if (messageIndex !== null) formData.append('message_index', messageIndex);
                if (fotoFile) formData.append('foto_bukti', fotoFile);

                try {
                    const res = await fetch(ticketUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: formData,
                    });

                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ticket_code) {
                        editBox.classList.add('d-none');
                        viewBody.classList.remove('d-none');
                        btnWrap.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Terkirim ${escapeHtml(data.ticket_code)}</span>`;
                        appendBubble('bot', data.reply, data.actions || [], 'local');
                    } else if (res.status === 409 && data.ticket_code) {
                        btnWrap.innerHTML = `<span class="badge bg-warning-subtle text-dark border py-1 px-2">${escapeHtml(data.message || 'Laporan serupa sudah dikirim.')}</span>`;
                    } else {
                        sendDraftBtn.disabled = false;
                        cancelBtn.disabled = false;
                        sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan';
                        appendBubble('bot', data.message || 'Gagal mengirim laporan. Periksa kembali isian atau ukuran foto.', [], 'offline');
                    }
                } catch {
                    sendDraftBtn.disabled = false;
                    cancelBtn.disabled = false;
                    sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan';
                    appendBubble('bot', 'Koneksi terganggu saat mengirim laporan.', [], 'offline');
                }
            });

            btnWrap.appendChild(sendDraftBtn);
            btnWrap.appendChild(editToggleBtn);
            btnWrap.appendChild(cancelBtn);
        }

        card.appendChild(btnWrap);
        messagesEl.appendChild(card);
        scrollBottom();
    };

    const renderAdminCard = (cardData) => {
        if (!cardData || !cardData.type) return;

        const card = document.createElement('div');
        card.className = 'teras-draft-card shadow-sm mt-1';

        if (cardData.type === 'verify_rt') {
            const ktpBadge = cardData.has_ktp
                ? `<a href="${escapeHtml(cardData.ktp_url || '#')}" target="_blank" class="text-primary text-decoration-none small"><i class="bi bi-image me-1"></i>Lihat KTP</a>`
                : `<span class="text-muted small fst-italic">KTP belum diunggah</span>`;
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold text-dark"><i class="bi bi-person-check text-primary me-1"></i>Verifikasi RT/RW</span>
                    <span class="badge bg-light text-dark border">${escapeHtml(cardData.unit || '-')}</span>
                </div>
                <div class="small text-dark fw-semibold">${escapeHtml(cardData.nama || '-')}</div>
                <div class="small text-muted mb-2">Asal: ${escapeHtml(cardData.asal_daerah || '-')} &middot; ${ktpBadge}</div>
            `;
            const actionArea = document.createElement('div');
            if (cardData.done_label) {
                actionArea.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>${escapeHtml(cardData.done_label)}</span>`;
            } else {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-primary btn-sm py-1 px-2 fw-semibold';
                btn.style.fontSize = '0.72rem';
                btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tandai Tercatat RT';
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    btn.textContent = 'Menyimpan...';
                    try {
                        const res = await fetch(`${adminVerifyRtBase}/${cardData.user_id}`, {
                            method: 'PATCH',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                            body: JSON.stringify({ card_id: cardData.card_id }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok) {
                            actionArea.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Tercatat RT</span>`;
                            appendBubble('bot', data.reply, data.actions || [], 'local');
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tandai Tercatat RT';
                            appendBubble('bot', data.message || 'Gagal memverifikasi penghuni.', [], 'offline');
                        }
                    } catch {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tandai Tercatat RT';
                    }
                });
                actionArea.appendChild(btn);
            }
            card.appendChild(actionArea);
        } else if (cardData.type === 'riwayat') {
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold text-dark"><i class="bi bi-tools text-primary me-1"></i>Catat Progres ${escapeHtml(cardData.ticket_code)}</span>
                    <span class="badge bg-light text-dark border">${escapeHtml(cardData.unit || '-')}</span>
                </div>
                <div class="small fw-semibold text-dark mb-2">${escapeHtml(cardData.judul || '')}</div>
                <select class="form-select form-select-sm mb-1 teras-rw-status" style="min-height: 31px;">
                    ${['pending', 'proses', 'selesai'].map(s => `<option value="${s}" ${cardData.status_update === s ? 'selected' : ''}>Status: ${s.toUpperCase()}</option>`).join('')}
                </select>
                <textarea rows="2" class="form-control form-control-sm mb-2 teras-rw-catatan" maxlength="500">${escapeHtml(cardData.catatan || '')}</textarea>
            `;
            const actionArea = document.createElement('div');
            if (cardData.done_label) {
                actionArea.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>${escapeHtml(cardData.done_label)}</span>`;
            } else {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-primary btn-sm py-1 px-2 fw-semibold';
                btn.style.fontSize = '0.72rem';
                btn.innerHTML = '<i class="bi bi-save me-1"></i>Simpan Progres';
                btn.addEventListener('click', async () => {
                    const statusVal = card.querySelector('.teras-rw-status').value;
                    const noteVal = card.querySelector('.teras-rw-catatan').value.trim();
                    if (!noteVal) return;
                    btn.disabled = true;
                    btn.textContent = 'Menyimpan...';
                    try {
                        const res = await fetch(adminRiwayatUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                            body: JSON.stringify({
                                tiket_id: cardData.tiket_id,
                                status_update: statusVal,
                                catatan: noteVal,
                                card_id: cardData.card_id,
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok) {
                            actionArea.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Tersimpan (${escapeHtml(statusVal)})</span>`;
                            appendBubble('bot', data.reply, data.actions || [], 'local');
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="bi bi-save me-1"></i>Simpan Progres';
                            appendBubble('bot', data.message || 'Gagal mencatat progres tiket.', [], 'offline');
                        }
                    } catch {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="bi bi-save me-1"></i>Simpan Progres';
                    }
                });
                actionArea.appendChild(btn);
            }
            card.appendChild(actionArea);
        }

        messagesEl.appendChild(card);
        scrollBottom();
    };

    const appendBubble = (role, text, actions = [], mode = '', originalPrompt = '', draft = null, messageIndex = null, waLinks = [], adminCards = []) => {
        const div = document.createElement('div');
        div.className = `teras-bubble ${role === 'user' ? 'teras-bubble-user' : 'teras-bubble-bot'}`;
        div.innerHTML = formatMarkdown(text);
        messagesEl.appendChild(div);

        if (role !== 'user') {
            const meta = document.createElement('div');
            meta.className = 'teras-meta-row';

            const label = modeLabel(mode);
            if (label) {
                const span = document.createElement('span');
                span.textContent = label;
                meta.appendChild(span);
            }

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'teras-meta-btn';
            copyBtn.textContent = 'Salin';
            copyBtn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(text);
                    copyBtn.textContent = 'Tersalin!';
                    setTimeout(() => { copyBtn.textContent = 'Salin'; }, 1500);
                } catch {}
            });
            meta.appendChild(copyBtn);

            if (mode === 'local' && originalPrompt) {
                const askAiBtn = document.createElement('button');
                askAiBtn.type = 'button';
                askAiBtn.className = 'teras-meta-btn';
                askAiBtn.textContent = 'Tanya AI';
                askAiBtn.addEventListener('click', () => {
                    sendMessage(originalPrompt, true);
                });
                meta.appendChild(askAiBtn);
            }

            messagesEl.appendChild(meta);
        }

        if (draft) {
            renderDraftCard(draft, messageIndex);
        }

        if (adminCards && adminCards.length > 0) {
            adminCards.forEach(c => renderAdminCard(c));
        }

        if (waLinks && waLinks.length > 0) {
            const waWrap = document.createElement('div');
            waWrap.className = 'd-flex flex-wrap gap-1 mt-1';
            waLinks.forEach(w => {
                const a = document.createElement('a');
                a.href = w.url;
                a.target = '_blank';
                a.rel = 'noopener';
                a.className = 'btn btn-sm rounded-pill py-0 px-2 teras-wa-btn';
                a.innerHTML = `<i class="bi bi-whatsapp me-1"></i>${escapeHtml(w.label)}`;
                waWrap.appendChild(a);
            });
            messagesEl.appendChild(waWrap);
        }

        if (actions && actions.length > 0) {
            const actionWrap = document.createElement('div');
            actionWrap.className = 'd-flex flex-wrap gap-1 mt-1';
            actions.forEach(a => {
                const link = document.createElement('a');
                link.href = a.url;
                link.className = 'btn btn-outline-primary btn-sm rounded-pill py-0 px-2';
                link.style.fontSize = '0.72rem';
                link.textContent = a.label + ' →';
                actionWrap.appendChild(link);
            });
            messagesEl.appendChild(actionWrap);
        }

        scrollBottom();
        return div;
    };

    // Hydrate persisted session history (including mode, action buttons, WA links, & admin cards)
    let initialHistory = [];
    try { initialHistory = JSON.parse(widget.dataset.history || '[]'); } catch {}
    if (initialHistory.length === 0) {
        const welcome = document.createElement('div');
        welcome.className = 'teras-bubble teras-bubble-bot';
        welcome.innerHTML = formatMarkdown(initialGreeting);
        messagesEl.appendChild(welcome);
    } else {
        initialHistory.forEach((m, idx) => {
            appendBubble(m.role, m.content, m.actions || [], m.mode || '', m.prompt || '', m.draft || null, idx, m.wa_links || [], m.admin_cards || []);
        });
    }

    const openPanel = () => {
        panel.classList.add('is-open');
        panel.setAttribute('aria-hidden', 'false');
        toggleBtn.setAttribute('aria-expanded', 'true');
        scrollBottom();
        setTimeout(() => input.focus(), 140);
    };

    const closePanel = () => {
        panel.classList.remove('is-open');
        panel.setAttribute('aria-hidden', 'true');
        toggleBtn.setAttribute('aria-expanded', 'false');
    };

    toggleBtn.addEventListener('click', () => {
        if (!panel.classList.contains('is-open')) openPanel();
        else closePanel();
    });
    closeBtn.addEventListener('click', closePanel);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel.classList.contains('is-open')) {
            closePanel();
        } else if (e.altKey && e.key.toLowerCase() === 't') {
            e.preventDefault();
            if (!panel.classList.contains('is-open')) openPanel();
            else closePanel();
        }
    });

    const sendMessage = async (text, forceAi = false) => {
        const trimmed = text.trim();
        if (!trimmed) return;

        appendBubble('user', trimmed);
        input.value = '';
        autoGrow();
        input.disabled = true;
        sendBtn.disabled = true;

        const typing = document.createElement('div');
        typing.className = 'teras-bubble teras-bubble-bot d-inline-flex align-items-center gap-2 text-muted';
        typing.innerHTML = `<span class="teras-typing-dots" aria-hidden="true"><span></span><span></span><span></span></span><span class="small">${forceAi ? 'Meminta jawaban AI...' : 'Teras sedang mengetik'}</span>`;
        messagesEl.appendChild(typing);
        scrollBottom();

        try {
            const res = await fetch(chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ message: trimmed, force_ai: forceAi }),
            });

            typing.remove();

            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                appendBubble('bot', err.message || 'Maaf, Teras belum bisa memproses pesanmu saat ini. Coba lagi sebentar ya.', [], 'offline');
            } else {
                const data = await res.json();
                if (typeof data.quota_remaining !== 'undefined' && typeof data.quota_limit !== 'undefined' && quotaText) {
                    quotaText.textContent = `${data.quota_remaining}/${data.quota_limit}`;
                }
                appendBubble(
                    'bot',
                    data.reply,
                    data.actions || [],
                    data.mode || '',
                    trimmed,
                    data.draft || null,
                    data.message_index ?? null,
                    data.wa_links || [],
                    data.admin_cards || []
                );
            }
        } catch (e) {
            typing.remove();
            appendBubble('bot', 'Koneksi sedang terganggu. Coba kirim ulang sebentar lagi ya.', [], 'offline');
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    };

    input.addEventListener('input', autoGrow);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(input.value);
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage(input.value);
    });

    widget.addEventListener('click', (e) => {
        const chip = e.target.closest('.teras-chip');
        if (chip && chip.dataset.prompt) {
            sendMessage(chip.dataset.prompt);
        }
    });

    resetBtn.addEventListener('click', async () => {
        let confirmed = true;
        if (window.Swal) {
            const result = await Swal.fire({
                title: 'Reset obrolan Teras?',
                text: 'Riwayat percakapan saat ini akan dihapus.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal',
            });
            confirmed = result.isConfirmed;
        } else {
            confirmed = window.confirm('Reset riwayat percakapan Teras?');
        }
        if (!confirmed) return;

        await fetch(resetUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        messagesEl.innerHTML = `<div class="teras-bubble teras-bubble-bot">${formatMarkdown(initialGreeting)}</div>`;
    });
})();
</script>
@endauth
