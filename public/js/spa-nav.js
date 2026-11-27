/**
 * NetMon Pro — Lightweight SPA Navigation & Prefetch Engine
 * Makes Laravel Blade navigation feel instant (React/Turbo-like) on mobile & desktop.
 */
(function () {
    if (window.__spaNavInitialized) return;
    window.__spaNavInitialized = true;

    const prefetchCache = new Map(); // url -> { html, ts }
    const PREFETCH_TTL = 15000;
    const loadedScripts = new Set(
        Array.from(document.querySelectorAll('script[src]')).map(s => s.src)
    );

    // Top progress bar
    const bar = document.createElement('div');
    bar.id = 'spa-progress-bar';
    bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;background:var(--accent-blue,#3b82f6);z-index:99999;transition:width 0.22s ease,opacity 0.2s ease;opacity:0;pointer-events:none;box-shadow:0 0 8px var(--accent-blue,#3b82f6);';
    document.addEventListener('DOMContentLoaded', () => document.body.appendChild(bar));

    function startProgress() {
        bar.style.opacity = '1';
        bar.style.width = '35%';
        setTimeout(() => { if (bar.style.opacity === '1') bar.style.width = '75%'; }, 120);
    }

    function finishProgress() {
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => { bar.style.width = '0'; }, 200);
        }, 120);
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
        if (/\/(logout|download|print|pdf|export)/i.test(url.pathname)) return false;

        return true;
    }

    function prefetchUrl(url) {
        const now = Date.now();
        const cached = prefetchCache.get(url);
        if (cached && (now - cached.ts) < PREFETCH_TTL) return;

        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'SPA-Prefetch' }
        })
        .then(res => {
            const ct = res.headers.get('content-type') || '';
            if (!res.ok || res.redirected || !ct.includes('text/html')) return null;
            return res.text();
        })
        .then(html => {
            if (html) prefetchCache.set(url, { html, ts: Date.now() });
        })
        .catch(() => {});
    }

    async function loadExternalScript(src) {
        if (loadedScripts.has(src)) return;
        await new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = () => { loadedScripts.add(src); resolve(); };
            s.onerror = resolve;
            document.head.appendChild(s);
        });
    }

    async function runContainerScripts(container) {
        const scripts = Array.from(container.querySelectorAll('script'));
        const domReadyCallbacks = [];

        // Temporarily intercept DOMContentLoaded listeners registered by swapped scripts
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
                    newScript.textContent = oldScript.textContent;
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
        const path = new URL(targetUrl, window.location.origin).pathname;
        document.querySelectorAll('.nav-sidebar a.nav-link, .mobile-bottom-nav .mobile-nav-item, .nav-links a, .desktop-nav-links a').forEach(a => {
            try {
                const aPath = new URL(a.href, window.location.origin).pathname;
                const isActive = aPath === '/' ? path === '/' : (path === aPath || path.startsWith(aPath + '/'));
                a.classList.toggle('active', isActive);
            } catch {}
        });
    }

    async function navigateTo(url, pushState = true) {
        const currentMain = document.querySelector('.main-content, main.container');
        if (!currentMain) {
            window.location.href = url;
            return;
        }

        startProgress();
        currentMain.style.opacity = '0.65';
        currentMain.style.transition = 'opacity 0.1s ease';

        try {
            let html = null;
            const cached = prefetchCache.get(url);
            if (cached && (Date.now() - cached.ts) < PREFETCH_TTL) {
                html = cached.html;
                prefetchCache.delete(url);
            } else {
                const res = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'SPA-Nav' }
                });
                const ct = res.headers.get('content-type') || '';
                if (!res.ok || !ct.includes('text/html') || (res.redirected && /\/login/i.test(res.url))) {
                    window.location.href = res.url || url;
                    return;
                }
                html = await res.text();
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextMain = doc.querySelector('.main-content, main.container');
            if (!nextMain) {
                window.location.href = url;
                return;
            }

            // Update title & topbar page title
            document.title = doc.title || document.title;
            const curTitle = document.querySelector('.top-navbar .page-title');
            const nextTitle = doc.querySelector('.top-navbar .page-title');
            if (curTitle && nextTitle) curTitle.innerHTML = nextTitle.innerHTML;

            // Sync page-specific <style> blocks from @yield('head')
            document.querySelectorAll('style[data-spa-page-style]').forEach(el => el.remove());
            const nextHeadStyles = Array.from(doc.head.querySelectorAll('style'));
            nextHeadStyles.forEach(st => {
                if (!st.textContent.includes('#mobileMenuBtn')) {
                    const clone = document.createElement('style');
                    clone.setAttribute('data-spa-page-style', '1');
                    clone.textContent = st.textContent;
                    document.head.appendChild(clone);
                }
            });

            // Swap main content
            currentMain.innerHTML = nextMain.innerHTML;
            currentMain.style.opacity = '1';

            if (pushState) {
                history.pushState({ spaUrl: url }, '', url);
            }

            syncNavActiveState(url);
            window.scrollTo({ top: 0, behavior: 'instant' });

            if (typeof window.toggleSidebar === 'function' && window.innerWidth <= 900) {
                window.toggleSidebar(false);
            }

            await runContainerScripts(currentMain);
            document.dispatchEvent(new CustomEvent('spa:navigated', { detail: { url } }));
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
        navigateTo(link.href, true);
    });

    // Prefetch on touchstart / pointerenter for instant feel
    const handlePrefetch = (e) => {
        const link = e.target.closest ? e.target.closest('a[href]') : null;
        if (shouldIntercept(link, null)) prefetchUrl(link.href);
    };
    document.addEventListener('touchstart', handlePrefetch, { passive: true });
    document.addEventListener('pointerenter', handlePrefetch, { capture: true, passive: true });

    // Handle browser back/forward
    window.addEventListener('popstate', () => {
        navigateTo(window.location.href, false);
    });
})();
