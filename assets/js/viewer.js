// Standalone FREE PDF.js page reader; Book View code lives only in the separate PRO plugin.
// Mozilla PDF.js and its worker are bundled locally. No third-party executable CDN.
const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

class PassPdfViewer {
    constructor(root, pdfjsLib) {
        this.root = root;
        this.pdfjsLib = pdfjsLib;
        this.pdfUrl = root.dataset.pdfUrl || '';
        this.canvas = root.querySelector('[data-pass-canvas]');
        this.canvasWrap = root.querySelector('[data-pass-canvas-wrap]');
        this.stage = root.querySelector('[data-pass-stage]');
        this.status = root.querySelector('[data-pass-status]');
        this.progress = root.querySelector('[data-pass-progress]');
        this.progressValue = root.querySelector('[data-pass-progress-value]');
        this.statusText = root.querySelector('[data-pass-status-text]');
        this.fallback = root.querySelector('[data-pass-fallback]');
        this.pageInput = root.querySelector('[data-pass-page-input]');
        this.pageCount = root.querySelector('[data-pass-page-count]');
        this.pageAnnouncement = root.querySelector('[data-pass-page-announcement]');
        this.zoomLabel = root.querySelector('[data-pass-zoom-label]');
        this.prevButton = root.querySelector('[data-pass-prev]');
        this.nextButton = root.querySelector('[data-pass-next]');
        this.zoomInButton = root.querySelector('[data-pass-zoom-in]');
        this.zoomOutButton = root.querySelector('[data-pass-zoom-out]');
        this.fitButton = root.querySelector('[data-pass-fit]');
        this.fitHeightButton = root.querySelector('[data-pass-fit-height]');
        this.fullscreenButton = root.querySelector('[data-pass-fullscreen]');

        this.pdf = null;
        this.loadingTask = null;
        this.currentPage = null;
        this.pageNumber = 1;
        this.zoom = 1;
        this.fitMode = 'width';
        this.renderTask = null;
        this.renderToken = 0;
        this.touchStartX = null;
        this.resizeTimer = null;
        this.initialLoadComplete = false;
        this.lastAnnouncedPage = 0;

        this.fitLabel = root.dataset.labelFit || 'Fit';
        this.fullscreenLabel = root.dataset.labelFullscreen || 'Full screen';
        this.exitFullscreenLabel = root.dataset.labelExitFullscreen || 'Exit full screen';
        this.pageStatusTemplate = root.dataset.labelPageStatus || 'Page %1$d of %2$d';
    }

    async init() {
        if (!this.pdfUrl || !this.canvas || !this.stage) {
            this.showFallback();
            return;
        }

        this.bindEvents();

        try {
            this.updateLoadProgress(0);
            this.loadingTask = this.pdfjsLib.getDocument({
                url: this.pdfUrl,
                cMapUrl: this.root.dataset.pdfjsCmapsUrl,
                cMapPacked: true,
                standardFontDataUrl: this.root.dataset.pdfjsFontsUrl,
                iccUrl: this.root.dataset.pdfjsIccsUrl,
                wasmUrl: this.root.dataset.pdfjsWasmUrl,
            });
            this.loadingTask.onProgress = ({ loaded = 0, total = 0 } = {}) => {
                if (total > 0) {
                    this.updateLoadProgress(Math.round((loaded / total) * 100));
                }
            };
            this.pdf = await this.loadingTask.promise;
            this.updateLoadProgress(100);
            this.pageCount.textContent = String(this.pdf.numPages);
            this.pageInput.max = String(this.pdf.numPages);
            await this.renderPage(1, 'none');
            this.initialLoadComplete = true;
        } catch (error) {
            console.error('PDF Archive viewer:', error);
            this.showFallback();
        }
    }

    bindEvents() {
        this.prevButton?.addEventListener('click', () => this.goPrevious());
        this.nextButton?.addEventListener('click', () => this.goNext());

        this.zoomInButton?.addEventListener('click', () => this.changeZoom(0.15));
        this.zoomOutButton?.addEventListener('click', () => this.changeZoom(-0.15));
        this.fitButton?.addEventListener('click', () => {
            this.fitMode = 'width';
            this.updateFitButtons();
            this.renderPage(this.pageNumber, 'none');
        });
        this.fitHeightButton?.addEventListener('click', () => {
            this.fitMode = 'height';
            this.updateFitButtons();
            this.renderPage(this.pageNumber, 'none');
        });


        this.pageInput?.addEventListener('change', () => {
            const requested = Number.parseInt(this.pageInput.value, 10);
            if (Number.isFinite(requested)) {
                this.goTo(requested, requested > this.pageNumber ? 'next' : 'prev');
            }
        });

        this.pageInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.pageInput.blur();
            }
        });

        this.fullscreenButton?.addEventListener('click', async () => {
            try {
                if (!document.fullscreenElement) {
                    await this.root.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            } catch (error) {
                console.warn('PDF Archive fullscreen:', error);
            }
        });

        document.addEventListener('fullscreenchange', () => this.handleFullscreenChange());

        this.root.addEventListener('keydown', (event) => {
            if (event.target === this.pageInput) return;
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.goPrevious();
            }
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.goNext();
            }
        });

        this.stage.addEventListener('touchstart', (event) => {
            if (event.touches.length === 1) {
                this.touchStartX = event.touches[0].clientX;
            }
        }, { passive: true });

        this.stage.addEventListener('touchend', (event) => {
            if (this.touchStartX === null || !event.changedTouches.length) return;
            const delta = event.changedTouches[0].clientX - this.touchStartX;
            this.touchStartX = null;
            if (Math.abs(delta) < 45) return;
            if (delta < 0) this.goNext();
            else this.goPrevious();
        }, { passive: true });

        window.addEventListener('resize', () => {
            if (!this.pdf) return;
            window.clearTimeout(this.resizeTimer);
            this.resizeTimer = window.setTimeout(() => {
                if (this.fitMode) {
                    this.renderPage(this.pageNumber, 'none');
                }
            }, 160);
        });
    }

    handleFullscreenChange() {
        const isFullscreen = document.fullscreenElement === this.root;
        if (this.fullscreenButton) {
            this.fullscreenButton.textContent = isFullscreen ? this.exitFullscreenLabel : this.fullscreenLabel;
        }
        window.setTimeout(() => {
            if (this.pdf) this.renderPage(this.pageNumber, 'none');
        }, 120);
    }

    async goPrevious() {
        if (this.pdf) await this.goTo(this.pageNumber - 1, 'prev');
    }

    async goNext() {
        if (this.pdf) await this.goTo(this.pageNumber + 1, 'next');
    }

    async goTo(pageNumber, direction = 'none') {
        if (!this.pdf) return;
        const nextPage = clamp(pageNumber, 1, this.pdf.numPages);
        if (nextPage === this.pageNumber && direction !== 'none') return;
        await this.renderPage(nextPage, direction);
    }

    changeZoom(delta) {
        if (!this.pdf) return;
        this.fitMode = null;
        this.updateFitButtons();
        this.zoom = clamp(this.zoom + delta, 0.4, 3);
        this.renderPage(this.pageNumber, 'none');
    }

    async renderPage(pageNumber, direction = 'none') {
        if (!this.pdf) return;

        const token = ++this.renderToken;
        if (this.renderTask) {
            try {
                this.renderTask.cancel();
            } catch (_) {}
            this.renderTask = null;
        }

        this.setBusy(true);

        try {
            const page = await this.pdf.getPage(pageNumber);
            if (token !== this.renderToken) {
                page.cleanup();
                return;
            }

            const baseViewport = page.getViewport({ scale: 1 });
            const availableWidth = Math.max(260, this.stage.clientWidth - this.stagePadding());
            const availableHeight = Math.max(260, this.stage.clientHeight - this.stageVerticalPadding());
            let cssScale = this.zoom;

            if (this.fitMode === 'width') {
                cssScale = clamp(availableWidth / baseViewport.width, 0.35, 2.35);
            } else if (this.fitMode === 'height') {
                cssScale = clamp(availableHeight / baseViewport.height, 0.35, 2.35);
            }

            this.zoom = cssScale;
            const viewport = page.getViewport({ scale: cssScale });
            const outputScale = clamp(window.devicePixelRatio || 1, 1, 2);
            const context = this.canvas.getContext('2d', { alpha: false });

            this.canvas.width = Math.floor(viewport.width * outputScale);
            this.canvas.height = Math.floor(viewport.height * outputScale);
            this.canvas.style.width = `${Math.floor(viewport.width)}px`;
            this.canvas.style.height = `${Math.floor(viewport.height)}px`;

            const renderContext = {
                canvasContext: context,
                viewport,
                transform: outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null,
                background: '#ffffff',
            };

            this.renderTask = page.render(renderContext);
            await this.renderTask.promise;
            this.renderTask = null;

            if (token !== this.renderToken) return;

            if (this.currentPage && this.currentPage !== page) {
                try {
                    this.currentPage.cleanup();
                } catch (_) {}
            }

            this.currentPage = page;
            this.pageNumber = pageNumber;
            this.pageInput.value = String(pageNumber);
            this.zoomLabel.textContent = this.fitMode ? this.fitLabel : `${Math.round(cssScale * 100)}%`;
            this.updateFitButtons();
            this.updateButtons();
            this.announcePage();
            this.canvasWrap.hidden = false;
            this.animate(direction);
            this.setBusy(false);
        } catch (error) {
            if (error?.name === 'RenderingCancelledException') return;
            console.error('PDF Archive page render:', error);
            this.showFallback();
        }
    }

    updateFitButtons() {
        if (this.fitButton) {
            this.fitButton.setAttribute('aria-pressed', this.fitMode === 'width' ? 'true' : 'false');
        }
        if (this.fitHeightButton) {
            this.fitHeightButton.setAttribute('aria-pressed', this.fitMode === 'height' ? 'true' : 'false');
        }
    }

    stagePadding() {
        const style = window.getComputedStyle(this.stage);
        return (Number.parseFloat(style.paddingLeft) || 0) + (Number.parseFloat(style.paddingRight) || 0);
    }

    stageVerticalPadding() {
        const style = window.getComputedStyle(this.stage);
        return (Number.parseFloat(style.paddingTop) || 0) + (Number.parseFloat(style.paddingBottom) || 0);
    }

    animate(direction) {
        const className = direction === 'next'
            ? 'is-turning-next'
            : direction === 'prev'
                ? 'is-turning-prev'
                : '';

        this.canvasWrap.classList.remove('is-turning-next', 'is-turning-prev');
        if (!className) return;
        void this.canvasWrap.offsetWidth;
        this.canvasWrap.classList.add(className);
    }

    updateButtons() {
        const atFirst = this.pageNumber <= 1;
        const atLast = this.pdf && this.pageNumber >= this.pdf.numPages;
        if (this.prevButton) this.prevButton.disabled = atFirst;
        if (this.nextButton) this.nextButton.disabled = Boolean(atLast);
    }

    announcePage() {
        if (!this.pageAnnouncement || !this.pdf || this.lastAnnouncedPage === this.pageNumber) return;
        this.lastAnnouncedPage = this.pageNumber;
        const text = this.pageStatusTemplate
            .replace('%1$d', String(this.pageNumber))
            .replace('%2$d', String(this.pdf.numPages));
        this.pageAnnouncement.textContent = text;
    }

    updateLoadProgress(value) {
        const progress = clamp(Number(value) || 0, 0, 100);
        if (this.progress) {
            this.progress.style.setProperty('--pass-load-progress', String(progress));
            this.progress.setAttribute('aria-valuenow', String(progress));
        }
        if (this.progressValue) {
            this.progressValue.textContent = `${progress}%`;
        }
    }

    setBusy(isBusy) {
        this.root.classList.toggle('is-loading', isBusy);
        if (this.status) this.status.hidden = !(isBusy && !this.initialLoadComplete);
        const activeRegion = this.canvasWrap;
        if (activeRegion) {
            if (isBusy) activeRegion.setAttribute('aria-busy', 'true');
            else activeRegion.removeAttribute('aria-busy');
        }
    }

    showFallback() {
        this.root.classList.add('has-error');
        if (this.status) this.status.hidden = true;
        if (this.canvasWrap) this.canvasWrap.hidden = true;
        if (this.fallback) this.fallback.hidden = false;
    }

    destroy() {
        try {
            this.renderTask?.cancel();
        } catch (_) {}
        try {
            this.currentPage?.cleanup();
        } catch (_) {}
        try {
            const destroyPromise = this.pdf ? this.pdf.destroy() : this.loadingTask?.destroy();
            destroyPromise?.catch?.(() => {});
        } catch (_) {}
    }
}

let pdfjsPromise = null;
const liveViewers = new Set();

async function loadPdfJs(root) {
    const pdfJsUrl = root.dataset.pdfjsUrl;
    const workerUrl = root.dataset.pdfjsWorkerUrl;
    if (!pdfJsUrl || !workerUrl) {
        throw new Error('Local PDF.js assets are not configured.');
    }

    if (!pdfjsPromise) {
        pdfjsPromise = import(pdfJsUrl).then((pdfjsLib) => {
            pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;
            return pdfjsLib;
        });
    }
    return pdfjsPromise;
}


function showRootFallback(root) {
    root.querySelector('[data-pass-status]')?.setAttribute('hidden', 'hidden');
    root.querySelector('[data-pass-fallback]')?.removeAttribute('hidden');
    root.classList.add('has-error');
}

async function initRoot(root) {
    if (root.dataset.passViewerInitialized === '1') return;
    root.dataset.passViewerInitialized = '1';

    try {
        const pdfjsLib = await loadPdfJs(root);
        const viewer = new PassPdfViewer(root, pdfjsLib);
        liveViewers.add(viewer);
        await viewer.init();
    } catch (error) {
        console.error('PDF Archive PDF.js load:', error);
        showRootFallback(root);
    }
}

function boot() {
    const roots = [...document.querySelectorAll('[data-pass-pdf-viewer]')];
    if (!roots.length) return;

    if (!('IntersectionObserver' in window)) {
        roots.forEach((root) => initRoot(root));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            initRoot(entry.target);
        });
    }, { rootMargin: '900px 0px' });

    roots.forEach((root) => observer.observe(root));
}

window.addEventListener('pagehide', () => {
    liveViewers.forEach((viewer) => viewer.destroy());
    liveViewers.clear();
}, { once: true });

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
