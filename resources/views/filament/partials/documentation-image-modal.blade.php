<style>
/* Keep inserted documentation images at one consistent display size. */
.documentation-rich-editor .tiptap img,
.documentation-article-content img {
    display: block;
    width: 320px !important;
    height: 220px !important;
    max-width: 100% !important;
    object-fit: contain !important;
    margin: 1rem auto !important;
}
.documentation-article-content img {
    cursor: zoom-in;
}
.documentation-image-lightbox {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background: rgba(0, 0, 0, .88);
}
.documentation-image-lightbox[hidden] { display: none; }
.documentation-image-lightbox img {
    display: block;
    max-width: 92vw;
    max-height: 90vh;
    width: auto;
    height: auto;
    object-fit: contain;
    box-shadow: 0 12px 48px rgba(0, 0, 0, .45);
}
.documentation-image-lightbox button {
    position: absolute;
    top: 1rem;
    right: 1.25rem;
    border: 0;
    border-radius: 999px;
    width: 2.75rem;
    height: 2.75rem;
    color: #fff;
    background: rgba(255,255,255,.16);
    font-size: 1.8rem;
    line-height: 1;
    cursor: pointer;
}
@media (max-width: 640px) {
    .documentation-rich-editor .tiptap img,
    .documentation-article-content img {
        width: min(320px, 100%) !important;
        height: 200px !important;
    }
    .documentation-image-lightbox { padding: .75rem; }
}
</style>
<script>
(() => {
    if (window.documentationImageLightboxInitialized) return;
    window.documentationImageLightboxInitialized = true;

    let overlay;

    const close = () => {
        if (!overlay) return;
        overlay.hidden = true;
        overlay.querySelector('img').removeAttribute('src');
        document.body.style.overflow = '';
    };

    const open = (src, alt) => {
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'documentation-image-lightbox';
            overlay.hidden = true;
            overlay.setAttribute('role', 'dialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-label', 'Enlarged documentation image');

            const image = document.createElement('img');
            image.alt = '';
            const button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('aria-label', 'Close image');
            button.innerHTML = '&times;';
            button.addEventListener('click', close);
            overlay.addEventListener('click', event => {
                if (event.target === overlay) close();
            });
            overlay.append(image, button);
            document.body.appendChild(overlay);
        }

        const image = overlay.querySelector('img');
        image.src = src;
        image.alt = alt || '';
        overlay.hidden = false;
        document.body.style.overflow = 'hidden';
    };

    document.addEventListener('click', event => {
        const image = event.target.closest('.documentation-article-content img');
        if (!image) return;
        event.preventDefault();
        open(image.currentSrc || image.src, image.alt);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && overlay && !overlay.hidden) close();
    });
})();
</script>
