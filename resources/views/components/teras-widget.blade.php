@auth
@php
    $terasPrompts = Auth::user()->role === 'admin'
        ? [
            'Ringkasan hari ini',
            'Siapa belum bayar?',
            'Unit kosong',
            'Rekap keuangan',
            'Rekap RT/RW PDF',
            'Cek pemakaian token',
            'Buatkan draft WA reminder iuran yang sopan',
        ]
        : [
            'Status lapor RT',
            'Tagihan belum lunas',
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
     data-reset-url="{{ route('teras.reset') }}"
     data-csrf="{{ csrf_token() }}"
     data-quota-limit="{{ $terasQuotaLimit }}"
     data-history='@json($terasHistory)'>

    <!-- Popup Panel -->
    <div id="terasPanel" class="teras-panel shadow-lg d-none" role="dialog" aria-label="Teras Asisten HunianHub">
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

    <!-- Floating Trigger Button -->
    <button type="button" id="terasToggleBtn" class="btn btn-primary teras-fab shadow d-inline-flex align-items-center gap-2 rounded-pill ps-2 pe-3 py-2 fw-semibold" aria-expanded="false" aria-controls="terasPanel">
        <img src="{{ asset('images/teras-logo.svg') }}" alt="" width="24" height="24" class="rounded-circle">
        <span>Tanya Teras</span>
    </button>
</div>

<style>
    .teras-widget {
        position: fixed;
        right: 18px;
        bottom: 16px;
        z-index: 1050;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
    }
    .teras-fab {
        background-color: #2f5e4e;
        border-color: #2f5e4e;
        font-size: 0.85rem;
    }
    .teras-fab:hover {
        background-color: #23473b;
        border-color: #23473b;
    }
    .teras-panel {
        width: 390px;
        max-width: calc(100vw - 24px);
        height: 540px;
        max-height: calc(100vh - 105px);
        background: #ffffff;
        border: 1px solid #e5e2dc;
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .teras-header {
        background-color: #1c1917;
    }
    .teras-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #4ade80;
        margin-right: 5px;
    }
    .teras-messages {
        flex: 1;
        overflow-y: auto;
        background-color: #faf9f6;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .teras-bubble {
        max-width: 88%;
        padding: 8px 12px;
        border-radius: 12px;
        font-size: 0.84rem;
        line-height: 1.45;
        word-wrap: break-word;
    }
    .teras-bubble-bot {
        align-self: flex-start;
        background-color: #f3f1ec;
        color: #1c1917;
        border: 1px solid #e5e2dc;
        border-bottom-left-radius: 4px;
    }
    .teras-bubble-user {
        align-self: flex-end;
        background-color: #2f5e4e;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }
    .teras-bubble code {
        background-color: rgba(28, 25, 23, 0.08);
        padding: 1px 5px;
        border-radius: 4px;
        font-size: 0.78rem;
    }
    .teras-meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.67rem;
        color: #78716c;
        margin-top: -4px;
        margin-left: 2px;
    }
    .teras-meta-btn {
        background: none;
        border: none;
        padding: 0;
        font-size: 0.67rem;
        color: #2f5e4e;
        cursor: pointer;
        text-decoration: underline;
    }
    .teras-draft-card {
        align-self: flex-start;
        width: 92%;
        background-color: #ffffff;
        border: 1px solid #c2dccd;
        border-left: 3px solid #2f5e4e;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 0.78rem;
    }
    .teras-chip-bar {
        display: flex;
        gap: 6px;
        overflow-x: auto;
        scrollbar-width: thin;
        scrollbar-color: #d6d3cd transparent;
        padding-bottom: 6px !important;
        padding-right: 18px;
    }
    .teras-chip-bar::-webkit-scrollbar {
        height: 4px;
    }
    .teras-chip-bar::-webkit-scrollbar-thumb {
        background-color: #d6d3cd;
        border-radius: 999px;
    }
    .teras-chip {
        background-color: #ffffff;
        border: 1px solid #d6d3cd;
        color: #2f5e4e;
        border-radius: 999px;
        font-size: 0.72rem;
        padding: 3px 10px;
        white-space: nowrap;
    }
    .teras-chip:hover {
        background-color: #edf5f0;
        border-color: #2f5e4e;
        color: #23473b;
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
            height: 74vh;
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
    const resetUrl = widget.dataset.resetUrl;
    const csrf = widget.dataset.csrf;
    const greetingHtml = `Halo <strong>${@json(Str::before(Auth::user()->name, ' '))}</strong>! Ada yang bisa <strong>Teras</strong> bantu hari ini?`;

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
        messagesEl.scrollTop = messagesEl.scrollHeight;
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

        const body = document.createElement('div');
        body.className = 'text-secondary mb-2';
        body.innerHTML = `
            <div class="fw-semibold text-dark">${escapeHtml(draft.judul)}</div>
            <div class="small text-muted mb-1">${escapeHtml(draft.unit || '')}</div>
            <div class="small">${escapeHtml(draft.deskripsi)}</div>
        `;
        card.appendChild(body);

        const btnWrap = document.createElement('div');
        btnWrap.className = 'd-flex flex-wrap gap-1';

        if (draft.sent_ticket_code) {
            btnWrap.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Terkirim ${escapeHtml(draft.sent_ticket_code)}</span>`;
        } else if (draft.canceled) {
            btnWrap.innerHTML = '<span class="small text-muted fst-italic">Draft dibatalkan.</span>';
        } else {
            const sendDraftBtn = document.createElement('button');
            sendDraftBtn.type = 'button';
            sendDraftBtn.className = 'btn btn-primary btn-sm py-1 px-2 fw-semibold';
            sendDraftBtn.style.fontSize = '0.72rem';
            sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan Sekarang';

            const editLink = document.createElement('a');
            editLink.href = draft.edit_url || '#';
            editLink.className = 'btn btn-light border btn-sm py-1 px-2';
            editLink.style.fontSize = '0.72rem';
            editLink.textContent = 'Edit / Foto';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-link btn-sm text-muted py-1 px-2 text-decoration-none';
            cancelBtn.style.fontSize = '0.72rem';
            cancelBtn.textContent = 'Batal';

            cancelBtn.addEventListener('click', () => {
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
                sendDraftBtn.disabled = true;
                cancelBtn.disabled = true;
                sendDraftBtn.textContent = 'Mengirim...';

                try {
                    const res = await fetch(ticketUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            judul: draft.judul,
                            kategori: draft.kategori,
                            deskripsi: draft.deskripsi,
                            draft_id: draft.draft_id || null,
                            message_index: messageIndex,
                        }),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ticket_code) {
                        btnWrap.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2"><i class="bi bi-check-circle me-1"></i>Terkirim ${escapeHtml(data.ticket_code)}</span>`;
                        appendBubble('bot', data.reply, data.actions || [], 'local');
                    } else if (res.status === 409 && data.ticket_code) {
                        btnWrap.innerHTML = `<span class="badge bg-warning-subtle text-dark border py-1 px-2">${escapeHtml(data.message || 'Laporan serupa sudah dikirim.')}</span>`;
                    } else {
                        sendDraftBtn.disabled = false;
                        cancelBtn.disabled = false;
                        sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan Sekarang';
                        appendBubble('bot', data.message || 'Gagal mengirim laporan. Coba gunakan tombol Edit / Foto.', [], 'offline');
                    }
                } catch {
                    sendDraftBtn.disabled = false;
                    cancelBtn.disabled = false;
                    sendDraftBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan Sekarang';
                    appendBubble('bot', 'Koneksi terganggu saat mengirim laporan.', [], 'offline');
                }
            });

            btnWrap.appendChild(sendDraftBtn);
            btnWrap.appendChild(editLink);
            btnWrap.appendChild(cancelBtn);
        }

        card.appendChild(btnWrap);
        messagesEl.appendChild(card);
        scrollBottom();
    };

    const appendBubble = (role, text, actions = [], mode = '', originalPrompt = '', draft = null, messageIndex = null) => {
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

    // Hydrate persisted session history (including mode & action buttons!)
    let initialHistory = [];
    try { initialHistory = JSON.parse(widget.dataset.history || '[]'); } catch {}
    if (initialHistory.length === 0) {
        const welcome = document.createElement('div');
        welcome.className = 'teras-bubble teras-bubble-bot';
        welcome.innerHTML = greetingHtml;
        messagesEl.appendChild(welcome);
    } else {
        initialHistory.forEach((m, idx) => {
            appendBubble(m.role, m.content, m.actions || [], m.mode || '', m.prompt || '', m.draft || null, idx);
        });
    }

    const openPanel = () => {
        panel.classList.remove('d-none');
        toggleBtn.setAttribute('aria-expanded', 'true');
        scrollBottom();
        setTimeout(() => input.focus(), 50);
    };

    const closePanel = () => {
        panel.classList.add('d-none');
        toggleBtn.setAttribute('aria-expanded', 'false');
    };

    toggleBtn.addEventListener('click', () => {
        if (panel.classList.contains('d-none')) openPanel();
        else closePanel();
    });
    closeBtn.addEventListener('click', closePanel);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panel.classList.contains('d-none')) {
            closePanel();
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
        typing.className = 'teras-bubble teras-bubble-bot text-muted fst-italic';
        typing.textContent = forceAi ? 'Teras meminta jawaban AI...' : 'Teras sedang mengetik...';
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
                appendBubble('bot', data.reply, data.actions || [], data.mode || '', trimmed, data.draft || null, data.message_index ?? null);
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
        messagesEl.innerHTML = `<div class="teras-bubble teras-bubble-bot">Percakapan direset. Ada yang bisa <strong>Teras</strong> bantu?</div>`;
    });
})();
</script>
@endauth
