@auth
@php
    $terasPrompts = Auth::user()->role === 'admin'
        ? [
            'Ringkasan kondisi hunian hari ini',
            'Berapa penghuni menunggu verifikasi RT?',
            'Cek tiket laporan aktif',
            'Tagihan perlu verifikasi',
        ]
        : [
            'Cek status lapor RT saya',
            'Ada tagihan belum lunas nggak?',
            'Bantu tulis draft laporan kerusakan',
            'Cara cetak kuitansi PDF',
        ];
    $terasHistory = session('teras_chat_history', []);
@endphp

<div id="terasWidget" class="teras-widget" data-chat-url="{{ route('teras.chat') }}" data-reset-url="{{ route('teras.reset') }}" data-csrf="{{ csrf_token() }}">
    <!-- Popup Panel -->
    <div id="terasPanel" class="teras-panel shadow-lg d-none" role="dialog" aria-label="Teras Asisten HunianHub">
        <div class="teras-header d-flex align-items-center justify-content-between px-3 py-2">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/teras-logo.svg') }}" alt="Logo Teras" width="32" height="32" class="rounded-circle flex-shrink-0" style="border: 1px solid rgba(255,255,255,0.2);">
                <div>
                    <div class="fw-bold text-white small lh-sm">Teras</div>
                    <div class="text-white-50" style="font-size: 0.7rem;">
                        <span class="teras-dot"></span>Teman Cerdas HunianHub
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

        <div id="terasMessages" class="teras-messages p-3">
            @if (empty($terasHistory))
                <div class="teras-bubble teras-bubble-bot">
                    Halo <strong>{{ Str::before(Auth::user()->name, ' ') }}</strong>! Ada yang bisa <strong>Teras</strong> bantu hari ini?
                </div>
                <div id="terasQuickPrompts" class="d-flex flex-wrap gap-1 mt-2">
                    @foreach ($terasPrompts as $prompt)
                        <button type="button" class="btn btn-sm teras-chip" data-prompt="{{ $prompt }}">{{ $prompt }}</button>
                    @endforeach
                </div>
            @else
                @foreach ($terasHistory as $msg)
                    <div class="teras-bubble {{ $msg['role'] === 'user' ? 'teras-bubble-user' : 'teras-bubble-bot' }}" data-raw="{{ $msg['content'] }}">
                        {{ $msg['content'] }}
                    </div>
                @endforeach
            @endif
        </div>

        <form id="terasForm" class="teras-footer border-top bg-white p-2 d-flex align-items-center gap-2">
            <input type="text" id="terasInput" class="form-control form-control-sm border-0 bg-light rounded-pill px-3" placeholder="Tanya Teras sesuatu..." maxlength="500" autocomplete="off" required>
            <button type="submit" id="terasSendBtn" class="btn btn-primary btn-sm rounded-circle flex-shrink-0 d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;" aria-label="Kirim pesan">
                <i class="bi bi-send-fill" style="font-size: 0.8rem;"></i>
            </button>
        </form>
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
        right: 20px;
        bottom: 20px;
        z-index: 1050;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
    }
    .teras-fab {
        background-color: #2f5e4e;
        border-color: #2f5e4e;
    }
    .teras-fab:hover {
        background-color: #23473b;
        border-color: #23473b;
    }
    .teras-panel {
        width: 380px;
        max-width: calc(100vw - 24px);
        height: 500px;
        max-height: calc(100vh - 110px);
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
    .teras-avatar {
        width: 32px;
        height: 32px;
        background-color: #2f5e4e;
        color: #ffffff;
        font-size: 0.9rem;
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
        max-width: 85%;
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
    .teras-mode-badge {
        font-size: 0.65rem;
        color: #78716c;
        margin-top: -4px;
        margin-left: 2px;
    }
    .teras-chip {
        background-color: #ffffff;
        border: 1px solid #d6d3cd;
        color: #2f5e4e;
        border-radius: 999px;
        font-size: 0.74rem;
        padding: 4px 10px;
        text-align: left;
    }
    .teras-chip:hover {
        background-color: #edf5f0;
        border-color: #2f5e4e;
        color: #23473b;
    }
    @media (max-width: 575.98px) {
        .teras-widget {
            right: 12px;
            bottom: 12px;
        }
        .teras-panel {
            width: calc(100vw - 24px);
            height: 70vh;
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

    const chatUrl = widget.dataset.chatUrl;
    const resetUrl = widget.dataset.resetUrl;
    const csrf = widget.dataset.csrf;

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const formatMarkdown = (str) => escapeHtml(str)
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|\n)- (.+)/g, '$1&bull; $2')
        .replace(/\n/g, '<br>');

    // Format pre-rendered history safely
    messagesEl.querySelectorAll('.teras-bubble[data-raw]').forEach(el => {
        el.innerHTML = formatMarkdown(el.dataset.raw);
        el.removeAttribute('data-raw');
    });

    const scrollBottom = () => {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    const modeLabel = (mode) => {
        if (mode === 'local') return 'Cepat (0 token)';
        if (mode === 'ai') return 'AI · Class AI';
        if (mode === 'quota') return 'Mode Hemat (kuota habis)';
        if (mode === 'offline') return 'Mode Offline';
        return '';
    };

    const appendBubble = (role, text, actions = [], mode = '') => {
        const div = document.createElement('div');
        div.className = `teras-bubble ${role === 'user' ? 'teras-bubble-user' : 'teras-bubble-bot'}`;
        div.innerHTML = formatMarkdown(text);
        messagesEl.appendChild(div);

        if (role !== 'user' && modeLabel(mode)) {
            const meta = document.createElement('div');
            meta.className = 'teras-mode-badge';
            meta.textContent = modeLabel(mode);
            messagesEl.appendChild(meta);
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

    const sendMessage = async (text) => {
        const trimmed = text.trim();
        if (!trimmed) return;

        const quick = document.getElementById('terasQuickPrompts');
        if (quick) quick.remove();

        appendBubble('user', trimmed);
        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;

        const typing = document.createElement('div');
        typing.className = 'teras-bubble teras-bubble-bot text-muted fst-italic';
        typing.textContent = 'Teras sedang mengetik...';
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
                body: JSON.stringify({ message: trimmed }),
            });

            typing.remove();

            if (!res.ok) {
                const err = await res.json().catch(() => ({}));
                appendBubble('bot', err.message || 'Maaf, Teras belum bisa memproses pesanmu saat ini. Coba lagi sebentar ya.');
            } else {
                const data = await res.json();
                appendBubble('bot', data.reply, data.actions || [], data.mode || '');
            }
        } catch (e) {
            typing.remove();
            appendBubble('bot', 'Koneksi sedang terganggu. Coba kirim ulang sebentar lagi ya.');
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    };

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
        await fetch(resetUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });
        messagesEl.innerHTML = '<div class="teras-bubble teras-bubble-bot">Percakapan direset. Ada yang bisa <strong>Teras</strong> bantu?</div>';
    });
})();
</script>
@endauth
