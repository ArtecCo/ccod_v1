<style>
/* Put the Content label above the editor and remove the reserved label column. */
.documentation-rich-editor {
    grid-column: 1 / -1 !important;
    width: 100% !important;
}
.documentation-rich-editor .fi-fo-field-wrp,
.documentation-rich-editor .fi-fo-field-wrp-label-col,
.documentation-rich-editor .fi-fo-field-wrp-content-col {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
}
.documentation-rich-editor .fi-fo-field-wrp-label-col {
    margin-bottom: .5rem !important;
}
.documentation-rich-editor .fi-fo-rich-editor,
.documentation-rich-editor .fi-fo-rich-editor-main,
.documentation-rich-editor .tiptap {
    width: 100% !important;
    max-width: 100% !important;
    font-size: 17px !important;
    line-height: 1.7 !important;
}

.documentation-rich-editor .tiptap p,
.documentation-rich-editor .tiptap li,
.documentation-rich-editor .tiptap td,
.documentation-rich-editor .tiptap th {
    font-size: inherit;
    line-height: inherit;
}
</style>
<style>
/* Comfortable reading size for published documentation. */
.documentation-article-content {
    font-size: 18px !important;
    line-height: 1.8 !important;
}
.documentation-article-content p,
.documentation-article-content li,
.documentation-article-content td,
.documentation-article-content th {
    font-size: inherit;
    line-height: inherit;
}
.documentation-article-content h1 { font-size: 2.1em; line-height: 1.2; }
.documentation-article-content h2 { font-size: 1.7em; line-height: 1.3; }
.documentation-article-content h3 { font-size: 1.35em; line-height: 1.35; }
.documentation-article-content h4 { font-size: 1.15em; line-height: 1.4; }

/* Respect the editor's inline image layout (float/centre) and user-defined size. */
.documentation-rich-editor .tiptap img,
.documentation-article-content img {
    max-width: 100%;
    height: auto;
    object-fit: contain;
}
.documentation-rich-editor .tiptap figure,
.documentation-article-content figure {
    max-width: 100%;
}
.documentation-article-content img { cursor: zoom-in; }
.documentation-article-content figcaption {
    margin-top: .4rem;
    color: var(--fi-color-gray-500, #6b7280);
    font-size: .875rem;
    text-align: center;
}

.documentation-image-lightbox {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4.5rem 1rem 1rem;
    background: rgba(0, 0, 0, .92);
    overflow: hidden;
}
.documentation-image-lightbox[hidden] { display: none; }
.documentation-image-lightbox-stage {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    cursor: grab;
}
.documentation-image-lightbox-stage:active { cursor: grabbing; }
.documentation-image-lightbox img {
    display: block;
    max-width: 92vw;
    max-height: 84vh;
    width: auto;
    height: auto;
    object-fit: contain;
    transform-origin: center center;
    user-select: none;
    -webkit-user-drag: none;
    box-shadow: 0 12px 48px rgba(0, 0, 0, .45);
}
.documentation-image-lightbox-toolbar {
    position: absolute;
    top: 1rem;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    align-items: center;
    gap: .5rem;
    padding: .4rem;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: .65rem;
    background: rgba(25,25,25,.92);
}
.documentation-image-lightbox button {
    border: 0;
    border-radius: .4rem;
    min-width: 2.5rem;
    height: 2.5rem;
    padding: 0 .65rem;
    color: #fff;
    background: rgba(255,255,255,.14);
    font-size: 1rem;
    cursor: pointer;
}
.documentation-image-lightbox button:hover { background: rgba(255,255,255,.26); }
.documentation-image-lightbox .documentation-image-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 2.5rem;
    padding: 0;
    border-radius: 50%;
    font-size: 1.5rem;
}
.documentation-image-zoom-level {
    min-width: 3.5rem;
    color: #fff;
    text-align: center;
    font: 500 .85rem/1 sans-serif;
}
@media (max-width: 640px) {
    .documentation-image-lightbox { padding: 4rem .5rem .5rem; }
    .documentation-image-lightbox img { max-width: 96vw; max-height: 88vh; }
    .documentation-image-lightbox-toolbar { top: .65rem; left: .5rem; transform: none; }
    .documentation-image-lightbox .documentation-image-close { top: .65rem; right: .5rem; }
}
</style>
<script>
(() => {
    if (window.documentationImageLightboxInitialized) return;
    window.documentationImageLightboxInitialized = true;

    let overlay;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let dragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    const image = () => overlay?.querySelector('.documentation-image-lightbox-image');
    const updateImage = () => {
        const target = image();
        if (!target) return;
        target.style.transform = `translate(${offsetX}px, ${offsetY}px) scale(${zoom})`;
        overlay.querySelector('.documentation-image-zoom-level').textContent = `${Math.round(zoom * 100)}%`;
    };
    const setZoom = (nextZoom) => {
        zoom = Math.min(5, Math.max(1, nextZoom));
        if (zoom === 1) {
            offsetX = 0;
            offsetY = 0;
        }
        updateImage();
    };
    const close = () => {
        if (!overlay) return;
        overlay.hidden = true;
        image()?.removeAttribute('src');
        document.body.style.overflow = '';
        zoom = 1;
        offsetX = 0;
        offsetY = 0;
    };

    const open = (src, alt) => {
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'documentation-image-lightbox';
            overlay.hidden = true;
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'Documentation image viewer');

            const stage = document.createElement('div');
            stage.className = 'documentation-image-lightbox-stage';

            const enlargedImage = document.createElement('img');
            enlargedImage.className = 'documentation-image-lightbox-image';
            enlargedImage.draggable = false;

            const toolbar = document.createElement('div');
            toolbar.className = 'documentation-image-lightbox-toolbar';

            const zoomOut = document.createElement('button');
            zoomOut.type = 'button';
            zoomOut.textContent = '−';
            zoomOut.setAttribute('aria-label', 'Zoom out');
            zoomOut.addEventListener('click', () => setZoom(zoom - .25));

            const level = document.createElement('span');
            level.className = 'documentation-image-zoom-level';
            level.textContent = '100%';

            const zoomIn = document.createElement('button');
            zoomIn.type = 'button';
            zoomIn.textContent = '+';
            zoomIn.setAttribute('aria-label', 'Zoom in');
            zoomIn.addEventListener('click', () => setZoom(zoom + .25));

            const reset = document.createElement('button');
            reset.type = 'button';
            reset.textContent = 'Reset';
            reset.addEventListener('click', () => {
                zoom = 1;
                offsetX = 0;
                offsetY = 0;
                updateImage();
            });

            const closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'documentation-image-close';
            closeButton.textContent = '×';
            closeButton.setAttribute('aria-label', 'Close image viewer');
            closeButton.addEventListener('click', close);

            toolbar.append(zoomOut, level, zoomIn, reset);
            stage.appendChild(enlargedImage);
            overlay.append(stage, toolbar, closeButton);

            overlay.addEventListener('click', event => {
                if (event.target === overlay) close();
            });

            stage.addEventListener('wheel', event => {
                event.preventDefault();
                setZoom(zoom + (event.deltaY < 0 ? .2 : -.2));
            }, { passive: false });

            stage.addEventListener('dblclick', () => {
                setZoom(zoom === 1 ? 2 : 1);
            });

            stage.addEventListener('pointerdown', event => {
                if (zoom <= 1) return;
                dragging = true;
                dragStartX = event.clientX - offsetX;
                dragStartY = event.clientY - offsetY;
                stage.setPointerCapture(event.pointerId);
            });
            stage.addEventListener('pointermove', event => {
                if (!dragging) return;
                offsetX = event.clientX - dragStartX;
                offsetY = event.clientY - dragStartY;
                updateImage();
            });
            const stopDragging = () => { dragging = false; };
            stage.addEventListener('pointerup', stopDragging);
            stage.addEventListener('pointercancel', stopDragging);

            document.body.appendChild(overlay);
        }

        zoom = 1;
        offsetX = 0;
        offsetY = 0;
        const target = image();
        target.src = src;
        target.alt = alt || '';
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
        updateImage();
    };

    document.addEventListener('click', event => {
        const target = event.target instanceof Element
            ? event.target.closest('.documentation-article-content img')
            : null;
        if (!target) return;
        event.preventDefault();
        open(target.currentSrc || target.src, target.alt);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && overlay && !overlay.hidden) close();
    });
})();
</script>
