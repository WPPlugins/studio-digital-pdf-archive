(() => {
    'use strict';

    const main = document.querySelector('.pass-single');
    if (!main) return;

    const headerSelectors = [
        'header[role="banner"]',
        'body > header',
        '#masthead',
        '#header',
        '.site-header',
        '.ct-header',
        '.ct-sticky-container',
        '.elementor-location-header',
        '.wp-site-blocks > header',
        '[data-sticky*="yes"]',
        '[data-sticky*="top"]',
    ];

    const isVisible = (node) => {
        if (!(node instanceof Element)) return false;
        const style = window.getComputedStyle(node);
        return style.display !== 'none' && style.visibility !== 'hidden' && Number.parseFloat(style.opacity || '1') > 0;
    };

    const isHeaderLike = (node) => {
        let current = node instanceof Element ? node : null;
        while (current && current !== document.body) {
            if (current.matches?.('header, nav, [role="banner"], #header, #masthead, .site-header, .ct-header, .ct-sticky-container, .elementor-location-header')) {
                return true;
            }

            const marker = `${current.id || ''} ${current.className || ''}`.toLowerCase();
            if (/(^|\s|[-_])(site[-_ ]?)?(header|masthead|navbar|navigation|sticky[-_ ]?header)(\s|[-_]|$)/.test(marker)) {
                return true;
            }
            current = current.parentElement;
        }
        return false;
    };

    const candidateNodes = () => {
        const nodes = [];
        headerSelectors.forEach((selector) => {
            document.querySelectorAll(selector).forEach((node) => {
                if (!nodes.includes(node)) nodes.push(node);
            });
        });
        return nodes;
    };

    const headerObstructionBottom = () => {
        let bottom = 0;
        const minWidth = window.innerWidth * 0.5;

        candidateNodes().forEach((node) => {
            if (!isVisible(node)) return;
            const rect = node.getBoundingClientRect();
            if (rect.width < minWidth || rect.height < 18 || rect.bottom <= 0 || rect.top > 24) return;

            const style = window.getComputedStyle(node);
            const positioned = style.position === 'fixed' || style.position === 'sticky';
            if (positioned || isHeaderLike(node)) {
                bottom = Math.max(bottom, rect.bottom);
            }
        });

        // Some themes expose a zero-height sticky wrapper while the painted row
        // lives deeper in the DOM. Sample the top-centre area so we measure the
        // visible obstruction rather than relying only on theme class names.
        const xSamples = [0.2, 0.5, 0.8].map((ratio) => Math.round(window.innerWidth * ratio));
        const maxY = Math.min(360, Math.round(window.innerHeight * 0.48));

        for (let y = 1; y <= maxY; y += 4) {
            let rowIsHeader = false;
            for (const x of xSamples) {
                const painted = document.elementFromPoint(x, y);
                if (painted && isHeaderLike(painted)) {
                    rowIsHeader = true;
                    break;
                }
            }
            if (rowIsHeader) bottom = Math.max(bottom, y + 4);
        }

        return bottom;
    };

    // IMPORTANT: keep the publication offset independent of scrolling.
    // getBoundingClientRect().top is viewport-relative; using it directly while a
    // sticky mobile header changes size makes the calculated padding grow with
    // scrollY, which visually makes the entire publication/reader "float".
    let mainDocumentTop = main.getBoundingClientRect().top + window.scrollY;
    let appliedOverlap = 0;
    let lastViewportWidth = window.innerWidth;
    let timer = null;

    const syncHeaderOverlap = (allowDecrease = false) => {
        const obstructionBottom = headerObstructionBottom();
        const measuredOverlap = Math.max(0, obstructionBottom - mainDocumentTop);
        const nextOverlap = allowDecrease ? measuredOverlap : Math.max(appliedOverlap, measuredOverlap);

        if (Math.abs(nextOverlap - appliedOverlap) < 1) return;

        appliedOverlap = nextOverlap;
        main.style.setProperty('--pass-header-overlap', `${Math.ceil(appliedOverlap)}px`);
    };

    const scheduleWidthRefresh = () => {
        const width = window.innerWidth;

        // Mobile browsers fire resize events while their address bar expands or
        // collapses during a vertical scroll. Height-only changes must not alter
        // publication spacing. Recalculate only for a real layout-width change.
        if (Math.abs(width - lastViewportWidth) < 3) return;

        lastViewportWidth = width;
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            mainDocumentTop = main.getBoundingClientRect().top + window.scrollY;
            appliedOverlap = 0;
            syncHeaderOverlap(true);
        }, 80);
    };

    // Establish one stable offset during initial layout/font/header settling.
    // The value may grow if the final header is taller, but it never shrinks as
    // the sticky header switches variants while the visitor is scrolling.
    syncHeaderOverlap(true);
    requestAnimationFrame(() => syncHeaderOverlap(false));

    window.addEventListener('load', () => {
        syncHeaderOverlap(false);
        window.setTimeout(() => syncHeaderOverlap(false), 180);
        window.setTimeout(() => syncHeaderOverlap(false), 650);
    }, { once: true });

    window.addEventListener('resize', scheduleWidthRefresh, { passive: true });
    window.addEventListener('orientationchange', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            lastViewportWidth = window.innerWidth;
            mainDocumentTop = main.getBoundingClientRect().top + window.scrollY;
            appliedOverlap = 0;
            syncHeaderOverlap(true);
        }, 180);
    }, { passive: true });


    const shareButton = document.querySelector('[data-pass-share]');
    if (shareButton) {
        const shareUrl = shareButton.dataset.shareUrl || window.location.href.split('#')[0];
        const shareTitle = shareButton.dataset.shareTitle || document.title;
        const defaultLabel = shareButton.dataset.shareDefaultLabel || shareButton.textContent.trim() || 'Share';
        const copiedLabel = shareButton.dataset.shareCopiedLabel || 'Link copied';
        let labelTimer = null;

        const setTemporaryLabel = (label) => {
            shareButton.textContent = label;
            window.clearTimeout(labelTimer);
            labelTimer = window.setTimeout(() => {
                shareButton.textContent = defaultLabel;
            }, 1800);
        };

        const copyLink = async () => {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(shareUrl);
                return;
            }

            const textarea = document.createElement('textarea');
            textarea.value = shareUrl;
            textarea.setAttribute('readonly', 'readonly');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            const copied = document.execCommand('copy');
            textarea.remove();
            if (!copied) throw new Error('Copy command failed.');
        };

        shareButton.addEventListener('click', async () => {
            try {
                if (navigator.share) {
                    await navigator.share({ title: shareTitle, url: shareUrl });
                    return;
                }

                await copyLink();
                setTemporaryLabel(copiedLabel);
            } catch (error) {
                if (error && error.name === 'AbortError') return;
                try {
                    await copyLink();
                    setTemporaryLabel(copiedLabel);
                } catch (_) {
                    window.prompt(defaultLabel, shareUrl);
                }
            }
        });
    }
})();
