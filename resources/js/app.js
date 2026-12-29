import './bootstrap';
import * as bootstrap from 'bootstrap';
import './penanganan-charts';
import './penanganan';

window.bootstrap = bootstrap;

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------------------------------------------------------------------------
// Password visibility toggle
// ---------------------------------------------------------------------------
document.addEventListener('click', (event) => {
    const toggleBtn = event.target.closest('[data-toggle-password]');
    if (!toggleBtn) return;

    const targetId = toggleBtn.getAttribute('data-toggle-password');
    const input = document.getElementById(targetId);
    if (!input) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';

    const icon = toggleBtn.querySelector('i');
    if (icon) {
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
    }
    toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
});

// ---------------------------------------------------------------------------
// Top-edge Electric Lime navigation progress bar
// ---------------------------------------------------------------------------
const initNavProgressBar = () => {
    if (prefersReducedMotion()) return;

    const bar = document.createElement('div');
    bar.className = 'hh-nav-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    let timer = null;

    const start = () => {
        clearTimeout(timer);
        bar.style.width = '0%';
        bar.classList.add('is-active');
        requestAnimationFrame(() => {
            bar.style.width = '68%';
        });
        timer = setTimeout(() => {
            bar.style.width = '88%';
        }, 450);
    };

    const reset = () => {
        clearTimeout(timer);
        bar.classList.remove('is-active');
        bar.style.width = '0%';
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }
        const link = event.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href') || '';
        if (
            !href ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            href.startsWith('mailto:') ||
            href.startsWith('tel:') ||
            link.hasAttribute('download') ||
            link.getAttribute('target') === '_blank' ||
            link.dataset.bsToggle ||
            href.includes('/export') ||
            href.includes('/pdf') ||
            href.includes('/download')
        ) {
            return;
        }

        try {
            const targetUrl = new URL(link.href, window.location.href);
            if (targetUrl.origin === window.location.origin && targetUrl.href !== window.location.href) {
                start();
            }
        } catch {
            // Ignore malformed URLs
        }
    });

    window.addEventListener('pageshow', reset);
};

// ---------------------------------------------------------------------------
// Sticky topbar subtle elevation on scroll
// ---------------------------------------------------------------------------
const initTopbarScroll = () => {
    const topbar = document.querySelector('.topbar-light');
    if (!topbar) return;

    const onScroll = () => {
        topbar.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
};

// ---------------------------------------------------------------------------
// Smooth count-up for clean integer KPI numbers
// ---------------------------------------------------------------------------
const initKpiCountUp = () => {
    if (prefersReducedMotion()) return;

    const candidates = document.querySelectorAll('.bento-lime-card .tabular-nums, .saas-card .tabular-nums');
    candidates.forEach((el) => {
        const raw = el.textContent.trim();
        if (!/^\d+$/.test(raw)) return;

        const target = parseInt(raw, 10);
        if (Number.isNaN(target) || target <= 0 || target > 99999) return;

        const duration = 520;
        const startTime = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = raw;
            }
        };

        el.textContent = '0';
        requestAnimationFrame(tick);
    });
};

// ---------------------------------------------------------------------------
// Smart submit loading spinner (prevents accidental double submits)
// ---------------------------------------------------------------------------
const initSubmitFeedback = () => {
    const activeButtons = new WeakMap();

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (event.defaultPrevented) return;
        if (form.id === 'terasForm' || form.dataset.noLoading === 'true') return;
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        if (form.getAttribute('target') === '_blank') return;

        const submitBtn = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitBtn || submitBtn.tagName !== 'BUTTON' || submitBtn.disabled) return;

        if (!activeButtons.has(submitBtn)) {
            activeButtons.set(submitBtn, submitBtn.innerHTML);
        }

        const originalWidth = submitBtn.getBoundingClientRect().width;
        if (originalWidth > 0) {
            submitBtn.style.minWidth = `${originalWidth}px`;
        }

        submitBtn.classList.add('is-loading');
        submitBtn.setAttribute('aria-busy', 'true');

        // Delay disabling slightly so browser still submits button name/value
        requestAnimationFrame(() => {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...`;
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button.is-loading').forEach((btn) => {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
            btn.disabled = false;
            btn.style.minWidth = '';
            if (activeButtons.has(btn)) {
                btn.innerHTML = activeButtons.get(btn);
            }
        });
    });
};

// ---------------------------------------------------------------------------
// Ctrl+K / Cmd+K quick focus to the first visible search input
// ---------------------------------------------------------------------------
const initSearchShortcut = () => {
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            const searchInput = document.querySelector(
                'input[type="search"]:not([disabled]), .dt-search input, input[name="q"], input[name="search"]'
            );
            if (searchInput && searchInput.offsetParent !== null) {
                event.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        }
    });
};

// ---------------------------------------------------------------------------
// Boot all UX enhancements
// ---------------------------------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    initNavProgressBar();
    initTopbarScroll();
    initKpiCountUp();
    initSubmitFeedback();
    initSearchShortcut();
});
