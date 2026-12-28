/**
 * NetMon Pro — Flutter-Grade SPA Engine
 * - Instant 0ms IndexedStack-style warm cache + Stale-While-Revalidate
 * - Directional slide transitions matching bottom-tab order
 * - Pull-to-Refresh gesture for mobile PWA
 * - Safe inline script re-execution (prevents const/let redeclare crashes)
 */
(function () {
    if (window.__spaNavInitialized) return;
    window.__spaNavInitialized = true;

    const pageCache = new Map(); // normalizedUrl -> { html, ts }
    const WARM_TTL = 30000;
    const REVALIDATE_AFTER = 8000;
    const loadedScripts = new Set(
        Array.from(document.querySelectorAll('script[src]')).map(s => s.src)
    );
    let lastTabIndex = getTabIndex(window.location.href);

    // Top slim progress bar
    const bar = document.createElement('div');
    bar.id = 'spa-progress-bar';
    bar.style.cssText = 'position:fixed;top:0;left:0;height:2.5px;width:0;background:var(--accent-blue,#4f46e5);z-index:99999;transition:width 0.16s ease,opacity 0.16s ease;opacity:0;pointer-events:none;';

    // Pull-to-Refresh indicator
    const ptr = document.createElement('div');
    ptr.id = 'ptr-indicator';
    ptr.innerHTML = '<i class="fas fa-sync-alt"></i><span>Pull to refresh</span>';
    ptr.style.cssText = 'position:fixed;top:12px;left:50%;transform:translate(-50%,-70px);z-index:99998;display:flex;align-items:center;gap:8px;padding:8px 16px;border-radius:999px;background:var(--card-bg,#ffffff);border:1px solid var(--border-strong,var(--border-color,#e2e8f0));color:var(--accent-blue,#4f46e5);font-size:0.78rem;font-weight:700;box-shadow:0 4px 14px rgba(9,9,11,0.12);transition:transform 0.16s ease-out,opacity 0.16s ease;opacity:0;pointer-events:none;';

    document.addEventListener('DOMContentLoaded', () => {
        document.body.appendChild(bar);
        document.body.appendChild(ptr);
        hoistPageModals();
        warmMobileTabs();
    });

    function getTabIndex(href) {
        try {
            const path = new URL(href, window.location.origin).pathname;
            const tabs = Array.from(document.querySelectorAll('.mobile-bottom-nav .mobile-nav-item'));
            return tabs.findIndex(a => {
                const aPath = new URL(a.href, window.location.origin).pathname;
                return path === aPath || path.startsWith(aPath + '/');
            });
        } catch {
            return -1;
        }
    }

    function startProgress() {
        bar.style.opacity = '1';
        bar.style.width = '40%';
        setTimeout(() => { if (bar.style.opacity === '1') bar.style.width = '78%'; }, 90);
    }

    function finishProgress() {
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => { bar.style.width = '0'; }, 180);
        }, 90);
    }

    function shouldIntercept(link, event) {
        if (!link || !link.href) return false;
        if (event && (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0)) return false;
        if (link.target && link.target !== '_self') return false;
        if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return false;
        if (link.getAttribute('onclick')) return false;

        const rawHref = link.getAttribute('href') || '';
        if (rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return false;

        let url;
        try { url = new URL(link.href, window.location.origin); } catch { return false; }
        if (url.origin !== window.location.origin) return false;
        if (/\/(logout|download|print|pdf|export|sample)|\/import\/template|\/customer\/(invoice|receipt)|\/billing\/receipt/i.test(url.pathname)) return false;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;

        return true;
    }

    const inFlightFetches = new Map();
    const headScriptPromises = new Map();

    async function loadHeadScriptOnce(rawSrc) {
        let absSrc;
        try { absSrc = new URL(rawSrc, window.location.origin).href; } catch { return; }
        if (/spa-nav\.js|chart\.js/i.test(absSrc)) return;
        if (headScriptPromises.has(absSrc)) {
            return headScriptPromises.get(absSrc);
        }
        const alreadyInDom = Array.from(document.scripts).some(s => s.src === absSrc);
        if (alreadyInDom) return;
        const p = new Promise((resolve) => {
            const s = document.createElement('script');
            s.src = absSrc;
            s.async = false;
            s.onload = () => resolve();
            s.onerror = () => resolve();
            document.head.appendChild(s);
        });
        headScriptPromises.set(absSrc, p);
        return p;
    }

    async function fetchHtml(url) {
        if (inFlightFetches.has(url)) {
            return inFlightFetches.get(url);
        }
        const p = (async () => {
            const res = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'SPA-Nav' }
            });
            const ct = res.headers.get('content-type') || '';
            if (!res.ok || !ct.includes('text/html') || (res.redirected && /\/login/i.test(res.url))) {
                return { redirect: res.url || url, html: null };
            }
            const html = await res.text();
            pageCache.set(url, { html, ts: Date.now() });
            return { redirect: null, html };
        })();
        inFlightFetches.set(url, p);
        try {
            return await p;
        } finally {
            inFlightFetches.delete(url);
        }
    }

    function prefetchUrl(url) {
        const cached = pageCache.get(url);
        if (cached && (Date.now() - cached.ts) < WARM_TTL) return;
        fetchHtml(url).catch(() => {});
    }

    function warmMobileTabs() {
        const tabs = Array.from(document.querySelectorAll('.mobile-bottom-nav .mobile-nav-item'));
        if (!tabs.length) return;
        const schedule = window.requestIdleCallback || (cb => setTimeout(cb, 1200));
        schedule(() => {
            tabs.forEach((a, idx) => {
                if (!a.href || a.href === window.location.href) return;
                // Skip heavy external router/ACS pages during initial idle warm-up
                if (/\/(usage|wifi)(?:$|\?)/i.test(a.href)) return;
                setTimeout(() => prefetchUrl(a.href), idx * 250);
            });
        });
    }

    async function loadExternalScript(src) {
        if (loadedScripts.has(src)) return;
        await new Promise((resolve) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = () => { loadedScripts.add(src); resolve(); };
            s.onerror = resolve;
            document.head.appendChild(s);
        });
    }

    function makeScriptReExecutable(code) {
        // Prevent top-level const/let re-declaration SyntaxErrors across SPA swaps while preserving global functions
        return code.replace(/(^|\n)([ \t]{0,4})(?:const|let)(\s+)(?=[\[{A-Za-z_$])/g, '$1$2var$3');
    }

    async function runContainerScripts(container) {
        const scripts = Array.from(container.querySelectorAll('script'));
        const domReadyCallbacks = [];

        const origAddEvent = document.addEventListener.bind(document);
        document.addEventListener = function (type, listener, options) {
            if (type === 'DOMContentLoaded' && typeof listener === 'function') {
                domReadyCallbacks.push(listener);
                return;
            }
            return origAddEvent(type, listener, options);
        };

        try {
            for (const oldScript of scripts) {
                if (oldScript.src) {
                    await loadExternalScript(oldScript.src);
                } else if (oldScript.textContent.trim()) {
                    const newScript = document.createElement('script');
                    newScript.textContent = makeScriptReExecutable(oldScript.textContent);
                    oldScript.parentNode.replaceChild(newScript, oldScript);
                }
            }
        } finally {
            document.addEventListener = origAddEvent;
        }

        for (const cb of domReadyCallbacks) {
            try { cb(new Event('DOMContentLoaded')); } catch (e) { console.error(e); }
        }
    }

    function syncNavActiveState(targetUrl) {
        const tUrl = new URL(targetUrl, window.location.origin);
        const path = tUrl.pathname;
        document.querySelectorAll('.nav-sidebar a.nav-link, .mobile-bottom-nav .mobile-nav-item, .nav-links a, .desktop-nav-links a').forEach(a => {
            try {
                const aUrl = new URL(a.href, window.location.origin);
                const aPath = aUrl.pathname;
                let isActive = aPath === '/' ? path === '/' : (path === aPath || path.startsWith(aPath + '/'));
                if (isActive && aUrl.search) {
                    const aTab = aUrl.searchParams.get('tab');
                    if (aTab !== null) {
                        const defaultTab = path.startsWith('/hrms') ? 'tracking' : (path.startsWith('/olts/settings') ? 'zones' : '');
                        const tTab = tUrl.searchParams.get('tab') || defaultTab;
                        isActive = tTab === aTab;
                    } else {
                        isActive = aUrl.search === tUrl.search;
                    }
                }
                a.classList.toggle('active', isActive);
                if (isActive) {
                    const subMenu = a.closest('.nav-group > div[id$="Menu"]');
                    if (subMenu) subMenu.style.display = 'block';
                }
            } catch {}
        });
    }

    function clearContainerTransform(el) {
        if (!el) return;
        el.style.animation = 'none';
        el.style.transform = '';
    }

    function animateContainer(el, direction) {
        clearContainerTransform(el);
        void el.offsetWidth;
        const onEnd = () => clearContainerTransform(el);
        el.addEventListener('animationend', onEnd, { once: true });
        if (direction === 'forward') {
            el.style.animation = 'flutterSlideInLeft 0.18s cubic-bezier(0.22, 1, 0.36, 1)';
        } else if (direction === 'back') {
            el.style.animation = 'flutterSlideInRight 0.18s cubic-bezier(0.22, 1, 0.36, 1)';
        } else {
            el.style.animation = 'flutterFadeUp 0.16s cubic-bezier(0.22, 1, 0.36, 1)';
        }
        setTimeout(onEnd, 220);
    }

    function hoistPageModals() {
        const scopes = [
            document.querySelector('.main-content, main.container'),
            document.getElementById('spa-page-extras')
        ].filter(Boolean);

        const selector = '.modal, .hrms-modal-bg, .solt-modal-bg, .acs-modal-backdrop, [id$="Modal"]';
        scopes.forEach(scope => {
            scope.querySelectorAll(selector).forEach(el => {
                if (!el.id && !el.classList.contains('modal') && !el.classList.contains('hrms-modal-bg') && !el.classList.contains('solt-modal-bg') && !el.classList.contains('acs-modal-backdrop')) {
                    return;
                }
                if (el.id === 'appearanceModal') return;
                // Only hoist true overlay elements (fixed positioning / modal backdrops)
                const cs = window.getComputedStyle(el);
                const isOverlay = cs.position === 'fixed' || el.classList.contains('modal') || el.classList.contains('hrms-modal-bg') || el.classList.contains('solt-modal-bg') || el.classList.contains('acs-modal-backdrop');
                if (!isOverlay) return;
                el.setAttribute('data-spa-modal', '1');
                if (el.parentNode !== document.body) {
                    document.body.appendChild(el);
                }
            });
        });
    }

    async function applyHtml(url, html, pushState, direction) {
        const currentMain = document.querySelector('.main-content, main.container');
        if (!currentMain) {
            window.location.href = url;
            return;
        }

        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextMain = doc.querySelector('.main-content, main.container');
        if (!nextMain) {
            window.location.href = url;
            return;
        }

        // Clean up active intervals before swap
        if (window.__portalSpeedTimer) {
            clearInterval(window.__portalSpeedTimer);
            window.__portalSpeedTimer = null;
        }
        document.dispatchEvent(new CustomEvent('spa:before-navigate', { detail: { url } }));

        document.title = doc.title || document.title;
        const curTitle = document.querySelector('.top-navbar .page-title');
        const nextTitle = doc.querySelector('.top-navbar .page-title');
        if (curTitle && nextTitle) curTitle.innerHTML = nextTitle.innerHTML;

        // Remove stale modals hoisted from the previous page
        document.body.querySelectorAll('[data-spa-modal="1"]').forEach(el => el.remove());

        document.querySelectorAll('style[data-spa-page-style], link[data-spa-page-style]').forEach(el => el.remove());
        Array.from(doc.head.querySelectorAll('style')).forEach(st => {
            if (!st.textContent.includes('#mobileMenuBtn')) {
                const clone = document.createElement('style');
                clone.setAttribute('data-spa-page-style', '1');
                clone.textContent = st.textContent;
                document.head.appendChild(clone);
            }
        });
        Array.from(doc.head.querySelectorAll('link[rel="stylesheet"]')).forEach(lk => {
            const href = lk.getAttribute('href');
            if (!href) return;
            const exists = Array.from(document.head.querySelectorAll('link[rel="stylesheet"]')).some(x => x.getAttribute('href') === href);
            if (!exists) {
                const clone = document.createElement('link');
                clone.rel = 'stylesheet';
                clone.href = href;
                clone.setAttribute('data-spa-page-style', '1');
                document.head.appendChild(clone);
            }
        });

        currentMain.innerHTML = nextMain.innerHTML;
        currentMain.style.opacity = '1';
        animateContainer(currentMain, direction);

        // Sync @yield('modals'), @yield('scripts'), and @stack('scripts') container
        const curExtras = document.getElementById('spa-page-extras');
        const nextExtras = doc.getElementById('spa-page-extras');
        if (curExtras && nextExtras) {
            curExtras.innerHTML = nextExtras.innerHTML;
        }

        hoistPageModals();

        document.body.style.overflow = '';

        if (pushState) {
            history.pushState({ spaUrl: url }, '', url);
        }

        syncNavActiveState(url);
        window.scrollTo({ top: 0, behavior: 'instant' });

        if (typeof window.toggleSidebar === 'function' && window.innerWidth <= 900) {
            window.toggleSidebar(false);
        }

        const headSrcEls = Array.from(doc.head.querySelectorAll('script[src]'));
        for (const sc of headSrcEls) {
            const rawSrc = sc.getAttribute('src');
            if (rawSrc) await loadHeadScriptOnce(rawSrc);
        }

        await runContainerScripts(currentMain);
        if (curExtras) {
            await runContainerScripts(curExtras);
        }
        document.dispatchEvent(new CustomEvent('spa:navigated', { detail: { url } }));
    }

    async function navigateTo(url, pushState = true, bypassCache = false) {
        const currentMain = document.querySelector('.main-content, main.container');
        if (!currentMain) {
            window.location.href = url;
            return;
        }

        const nextIdx = getTabIndex(url);
        let direction = 'fade';
        if (lastTabIndex !== -1 && nextIdx !== -1 && nextIdx !== lastTabIndex) {
            direction = nextIdx > lastTabIndex ? 'forward' : 'back';
        }
        lastTabIndex = nextIdx;

        // Instant active state feedback on bottom nav (0ms)
        syncNavActiveState(url);

        const cached = !bypassCache ? pageCache.get(url) : null;
        const isWarm = cached && (Date.now() - cached.ts) < WARM_TTL;

        if (isWarm) {
            await applyHtml(url, cached.html, pushState, direction);
            if ((Date.now() - cached.ts) > REVALIDATE_AFTER) {
                fetchHtml(url).catch(() => {});
            }
            return;
        }

        startProgress();
        try {
            const { redirect, html } = await fetchHtml(url);
            if (redirect || !html) {
                window.location.href = redirect || url;
                return;
            }
            await applyHtml(url, html, pushState, direction);
            finishProgress();
        } catch (err) {
            console.warn('SPA navigation fallback:', err);
            window.location.href = url;
        }
    }

    // Intercept clicks
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!shouldIntercept(link, e)) return;
        e.preventDefault();
        if (navigator.vibrate) navigator.vibrate(8);
        navigateTo(link.href, true, false);
    });

    // Prefetch on touchstart / pointerenter
    let touchPrefetchTimer = null;
    const cancelTouchPrefetch = () => {
        if (touchPrefetchTimer) {
            clearTimeout(touchPrefetchTimer);
            touchPrefetchTimer = null;
        }
    };
    document.addEventListener('touchmove', cancelTouchPrefetch, { passive: true });
    document.addEventListener('touchcancel', cancelTouchPrefetch, { passive: true });
    document.addEventListener('touchstart', (e) => {
        cancelTouchPrefetch();
        const link = e.target.closest ? e.target.closest('a[href]') : null;
        if (shouldIntercept(link, null)) {
            touchPrefetchTimer = setTimeout(() => prefetchUrl(link.href), 90);
        }
    }, { passive: true });
    document.addEventListener('pointerenter', (e) => {
        if (e.pointerType && e.pointerType !== 'mouse') return;
        const link = e.target.closest ? e.target.closest('a[href]') : null;
        if (shouldIntercept(link, null)) prefetchUrl(link.href);
    }, { capture: true, passive: true });

    // Pull-to-Refresh gesture on mobile screens
    let ptrStartX = 0;
    let ptrStartY = 0;
    let ptrPulling = false;
    let ptrTriggered = false;

    document.addEventListener('touchstart', (e) => {
        if (window.scrollY <= 2 && e.touches.length === 1 && !e.target.closest('input, textarea, select, [data-spa-modal="1"], .modal, .sub-table-wrap, [style*="overflow-x"]')) {
            ptrStartX = e.touches[0].clientX;
            ptrStartY = e.touches[0].clientY;
            ptrPulling = true;
            ptrTriggered = false;
        }
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
        if (!ptrPulling) return;
        const dx = e.touches[0].clientX - ptrStartX;
        const dy = e.touches[0].clientY - ptrStartY;
        if (Math.abs(dx) > Math.abs(dy) * 0.6) {
            ptrPulling = false;
            ptrTriggered = false;
            ptr.style.opacity = '0';
            ptr.style.transform = 'translate(-50%, -70px)';
            return;
        }
        if (dy > 16 && window.scrollY <= 2) {
            const clamped = Math.min(dy * 0.55, 76);
            ptr.style.opacity = String(Math.min(1, clamped / 55));
            ptr.style.transform = `translate(-50%, ${clamped - 24}px)`;
            if (clamped >= 52) {
                ptrTriggered = true;
                ptr.querySelector('span').textContent = 'Release to refresh';
                ptr.querySelector('i').classList.add('fa-spin');
            } else {
                ptrTriggered = false;
                ptr.querySelector('span').textContent = 'Pull to refresh';
                ptr.querySelector('i').classList.remove('fa-spin');
            }
        }
    }, { passive: true });

    document.addEventListener('touchend', async () => {
        if (!ptrPulling) return;
        ptrPulling = false;
        if (ptrTriggered) {
            if (navigator.vibrate) navigator.vibrate(14);
            ptr.querySelector('span').textContent = 'Refreshing...';
            ptr.style.transform = 'translate(-50%, 16px)';
            await navigateTo(window.location.href, false, true);
        }
        ptr.style.opacity = '0';
        ptr.style.transform = 'translate(-50%, -70px)';
        ptr.querySelector('i').classList.remove('fa-spin');
    }, { passive: true });

    // Browser back/forward
    window.addEventListener('popstate', () => {
        navigateTo(window.location.href, false, false);
    });
})();
