import './bootstrap';
import * as bootstrap from 'bootstrap';
import './penanganan-charts';
import './penanganan';

window.bootstrap = bootstrap;

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------------------------------------------------------------------------
// Global Neo-Bento Toast helper (non-blocking feedback pill)
// ---------------------------------------------------------------------------
let toastStack = null;
const showToast = (message, duration = 2200) => {
    if (!toastStack) {
        toastStack = document.createElement('div');
        toastStack.className = 'hh-toast-stack';
        toastStack.setAttribute('role', 'status');
        toastStack.setAttribute('aria-live', 'polite');
        document.body.appendChild(toastStack);
    }

    const toast = document.createElement('div');
    toast.className = 'hh-toast';
    toast.innerHTML = `<span class="hh-toast-dot" aria-hidden="true"></span><span></span>`;
    toast.querySelector('span:last-child').textContent = message;
    toastStack.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('is-visible'));

    setTimeout(() => {
        toast.classList.remove('is-visible');
        setTimeout(() => toast.remove(), 260);
    }, duration);
};
window.hhToast = showToast;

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
            href.includes('/download') ||
            href.includes('/surat-lapor') ||
            href.includes('/kuitansi') ||
            href.includes('/photo') ||
            href.includes('/ktp/')
        ) {
            return;
        }

        try {
            const targetUrl = new URL(link.href, window.location.href);
            if (targetUrl.origin === window.location.origin && targetUrl.href !== window.location.href) {
                start();
                // Safety auto-reset if a server response streams a download without leaving the page
                setTimeout(reset, 8000);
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
// Back-to-top floating pill button (bottom-left, clear of Teras AI)
// ---------------------------------------------------------------------------
const initScrollToTop = () => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'hh-scroll-top';
    btn.setAttribute('aria-label', 'Kembali ke atas');
    btn.setAttribute('title', 'Kembali ke atas');
    btn.innerHTML = '<i class="bi bi-arrow-up fs-6" aria-hidden="true"></i>';
    document.body.appendChild(btn);

    const onScroll = () => {
        btn.classList.toggle('is-visible', window.scrollY > 320);
    };

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    });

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

        const duration = 560;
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
// Interactive cursor spotlight on Electric Lime Bento cards
// ---------------------------------------------------------------------------
const initLimeSpotlight = () => {
    if (prefersReducedMotion()) return;

    document.querySelectorAll('.bento-lime-card').forEach((card) => {
        let rafId = null;
        card.addEventListener('pointermove', (e) => {
            if (rafId) return;
            rafId = requestAnimationFrame(() => {
                const rect = card.getBoundingClientRect();
                const x = ((e.clientX - rect.left) / rect.width) * 100;
                const y = ((e.clientY - rect.top) / rect.height) * 100;
                card.style.setProperty('--mx', `${x.toFixed(1)}%`);
                card.style.setProperty('--my', `${y.toFixed(1)}%`);
                rafId = null;
            });
        }, { passive: true });
    });
};

// ---------------------------------------------------------------------------
// Silky scroll-reveal for cards/sections below the fold
// ---------------------------------------------------------------------------
const initScrollReveal = () => {
    if (prefersReducedMotion() || !('IntersectionObserver' in window)) return;

    const targets = Array.from(
        document.querySelectorAll('main .card-subtle, main section .saas-card, main .row.g-4 > [class*="col-"] > .saas-card')
    );
    if (!targets.length) return;

    const vh = window.innerHeight || document.documentElement.clientHeight;
    const belowFold = [];

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        // Leave already-visible elements untouched so there is zero flash on load
        if (rect.top > vh * 0.92) {
            el.classList.add('hh-reveal');
            belowFold.push(el);
        }
    });

    if (!belowFold.length) return;

    const observer = new IntersectionObserver(
        (entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.04, rootMargin: '0px 0px 140px 0px' }
    );

    belowFold.forEach((el) => observer.observe(el));

    // Ensure elements revealed inside tabs or modals never stay hidden
    const revealInside = (container) => {
        container?.querySelectorAll('.hh-reveal:not(.is-visible)').forEach((el) => {
            el.classList.add('is-visible');
            observer.unobserve(el);
        });
    };
    document.addEventListener('shown.bs.tab', (e) => {
        const selector = e.target?.getAttribute('data-bs-target') || e.target?.getAttribute('href');
        if (selector) revealInside(document.querySelector(selector));
    });
    document.addEventListener('shown.bs.modal', (e) => revealInside(e.target));
};

// ---------------------------------------------------------------------------
// Smart submit loading spinner (prevents accidental double submits)
// ---------------------------------------------------------------------------
const initSubmitFeedback = () => {
    const activeButtons = new WeakMap();

    const restoreButton = (btn) => {
        if (!btn) return;
        btn.classList.remove('is-loading');
        btn.removeAttribute('aria-busy');
        btn.disabled = false;
        btn.style.minWidth = '';
        if (activeButtons.has(btn)) {
            btn.innerHTML = activeButtons.get(btn);
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (
            form.id === 'terasForm' ||
            form.classList.contains('form-confirm') ||
            form.dataset.noLoading === 'true' ||
            (form.getAttribute('method') || 'get').toLowerCase() === 'get' ||
            form.getAttribute('target') === '_blank'
        ) {
            return;
        }

        const submitBtn = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (!submitBtn || submitBtn.tagName !== 'BUTTON' || submitBtn.disabled) return;

        // Defer until all submit listeners finish so preventDefault() is respected reliably
        setTimeout(() => {
            if (event.defaultPrevented) return;

            if (!activeButtons.has(submitBtn)) {
                activeButtons.set(submitBtn, submitBtn.innerHTML);
            }

            const originalWidth = submitBtn.getBoundingClientRect().width;
            if (originalWidth > 0) {
                submitBtn.style.minWidth = `${originalWidth}px`;
            }

            submitBtn.classList.add('is-loading');
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...`;

            // Safety auto-restore in case a POST responds with a download or no navigation
            setTimeout(() => restoreButton(submitBtn), 12000);
        }, 0);
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button.is-loading').forEach(restoreButton);
    });
};

// ---------------------------------------------------------------------------
// Smooth auto-scroll & focus to the first invalid form field on reload
// ---------------------------------------------------------------------------
const initInvalidFieldFocus = () => {
    const firstInvalid = document.querySelector('main .is-invalid');
    if (!firstInvalid) return;

    setTimeout(() => {
        firstInvalid.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'center' });
        if (typeof firstInvalid.focus === 'function') {
            firstInvalid.focus({ preventScroll: true });
        }
    }, 180);
};

// ---------------------------------------------------------------------------
// Auto-dismiss success alerts gently (pauses on hover)
// ---------------------------------------------------------------------------
const initAutoDismissAlerts = () => {
    document.querySelectorAll('.alert-success.alert-dismissible').forEach((alertEl) => {
        let timer = null;
        const schedule = () => {
            timer = setTimeout(() => {
                try {
                    const instance = bootstrap.Alert.getOrCreateInstance(alertEl);
                    instance.close();
                } catch {
                    alertEl.remove();
                }
            }, 4500);
        };
        alertEl.addEventListener('mouseenter', () => clearTimeout(timer));
        alertEl.addEventListener('mouseleave', schedule);
        schedule();
    });
};

// ---------------------------------------------------------------------------
// One-click copy for [data-copy] & demo account codes in login panel
// ---------------------------------------------------------------------------
const initClickToCopy = () => {
    document.querySelectorAll('.auth-split-panel code').forEach((codeEl) => {
        codeEl.classList.add('hh-copyable');
        codeEl.setAttribute('title', 'Klik untuk menyalin');
        codeEl.setAttribute('data-copy', codeEl.textContent.trim());
    });

    document.addEventListener('click', async (event) => {
        const el = event.target.closest('[data-copy]');
        if (!el) return;

        const text = el.getAttribute('data-copy') || el.textContent.trim();
        if (!text) return;

        try {
            await navigator.clipboard.writeText(text);
            showToast(`Tersalin: ${text}`);
        } catch {
            // Clipboard API blocked; fail gracefully
        }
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
                searchInput.classList.remove('hh-search-ping');
                void searchInput.offsetWidth;
                searchInput.classList.add('hh-search-ping');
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
    initScrollToTop();
    initKpiCountUp();
    initLimeSpotlight();
    initScrollReveal();
    initSubmitFeedback();
    initInvalidFieldFocus();
    initAutoDismissAlerts();
    initClickToCopy();
    initSearchShortcut();
});
