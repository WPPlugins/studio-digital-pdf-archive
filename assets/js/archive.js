(() => {
    'use strict';

    const config = window.StudioDigitalPdfArchiveFree || {};

    if (!config.restUrl) {
        return;
    }

    let activeController = null;

    const interactiveLinkSelector = [
        '.pass-filter-chip',
        '.pass-issue-card__categories a',
        '.pass-active-filters__clear',
        '.pass-archive-search .pass-button--ghost',
        '.pass-empty-state__actions a',
        '.pass-pagination a',
    ].join(',');

    const reducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const normalizePageUrl = (urlLike) => {
        const url = new URL(urlLike, window.location.href);
        const clean = new URL(url.pathname + url.search + url.hash, window.location.origin);
        return clean;
    };

    const buildRestUrl = (archive, pageUrl) => {
        const endpoint = new URL(config.restUrl, window.location.origin);
        const source = new URL(pageUrl, window.location.href);
        const keys = ['pass_q', 'pass_year', 'pass_category', 'pass_page'];

        keys.forEach((key) => {
            const value = source.searchParams.get(key);
            if (value) {
                endpoint.searchParams.set(key, value);
            }
        });

        endpoint.searchParams.set('title', archive.dataset.passTitle || '');
        endpoint.searchParams.set('per_page', archive.dataset.passPerPage || '12');
        endpoint.searchParams.set('context_id', archive.dataset.passContextId || '0');

        return endpoint;
    };

    const htmlToArchive = (html) => {
        const template = document.createElement('template');
        template.innerHTML = String(html || '').trim();
        return template.content.querySelector('.pass-archive');
    };

    const setLoading = (archive, isLoading) => {
        if (!archive) {
            return;
        }

        archive.classList.toggle('pass-archive--loading', isLoading);
        archive.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    };

    const focusResults = (archive) => {
        const summary = archive.querySelector('.pass-archive__summary');
        if (summary) {
            summary.focus({ preventScroll: true });
        }
    };

    const loadArchive = async (archive, destination, options = {}) => {
        const { pushHistory = true, focus = true, scrollToTop = false, fallbackUrl = destination } = options;
        const pageUrl = normalizePageUrl(destination);

        if (activeController) {
            activeController.abort();
        }

        activeController = new AbortController();
        const controller = activeController;

        setLoading(archive, true);

        try {
            const response = await fetch(buildRestUrl(archive, pageUrl), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Archive request failed with status ${response.status}`);
            }

            const payload = await response.json();
            const replacement = htmlToArchive(payload && payload.html);

            if (!replacement) {
                throw new Error('Archive response did not contain a valid archive block.');
            }

            archive.replaceWith(replacement);

            if (pushHistory) {
                const relative = `${pageUrl.pathname}${pageUrl.search}${pageUrl.hash}`;
                window.history.pushState({ passArchive: true }, '', relative);
            }

            if (scrollToTop) {
                replacement.scrollIntoView({
                    behavior: reducedMotion() ? 'auto' : 'smooth',
                    block: 'start',
                });
            } else if (focus) {
                focusResults(replacement);
            }
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return;
            }

            window.location.assign(fallbackUrl);
        } finally {
            if (controller === activeController) {
                activeController = null;
            }

            if (archive.isConnected) {
                setLoading(archive, false);
            }
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('.pass-archive-search');
        if (!form) {
            return;
        }

        const archive = form.closest('.pass-archive');
        if (!archive) {
            return;
        }

        event.preventDefault();

        const target = new URL(form.action, window.location.href);
        const data = new FormData(form);

        ['pass_q', 'pass_year', 'pass_category', 'pass_page'].forEach((key) => target.searchParams.delete(key));

        ['pass_q', 'pass_year', 'pass_category'].forEach((key) => {
            const value = String(data.get(key) || '').trim();
            if (value) {
                target.searchParams.set(key, value);
            }
        });

        loadArchive(archive, target.href, {
            pushHistory: true,
            focus: true,
            scrollToTop: false,
            fallbackUrl: target.href,
        });
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest(interactiveLinkSelector);
        if (!link) {
            return;
        }

        const archive = link.closest('.pass-archive');
        if (!archive) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href) {
            return;
        }

        const target = new URL(href, window.location.href);
        if (target.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();

        loadArchive(archive, target.href, {
            pushHistory: true,
            focus: !link.closest('.pass-pagination'),
            scrollToTop: Boolean(link.closest('.pass-pagination')),
            fallbackUrl: target.href,
        });
    });

    window.addEventListener('popstate', () => {
        const archives = document.querySelectorAll('.pass-archive');
        archives.forEach((archive) => {
            loadArchive(archive, window.location.href, {
                pushHistory: false,
                focus: false,
                scrollToTop: false,
                fallbackUrl: window.location.href,
            });
        });
    });
})();
