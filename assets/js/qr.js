// ============================================================
// VISUALLAB — qr.js
// QR Code generation helper using QRCode.js (CDN)
// Used in create-study.php Step 4 — Publish
//
// Requires: <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
// ============================================================

window.VLQr = (function () {

    let _instance = null;
    let _url      = null;

    /**
     * Generate QR code into a container element
     * @param {string} containerId - DOM element ID to render QR into
     * @param {string} url         - URL to encode in QR
     * @param {object} options     - Optional: { width, height, colorDark, colorLight }
     */
    function generate(containerId, url, options = {}) {
        const el = document.getElementById(containerId);
        if (!el) { console.warn('VLQr: container not found:', containerId); return; }
        if (typeof QRCode === 'undefined') { console.warn('VLQr: QRCode.js not loaded'); return; }

        // Clear previous
        el.innerHTML = '';
        _instance = null;
        _url      = url;

        const opts = {
            text:        url,
            width:       options.width      ?? 180,
            height:      options.height     ?? 180,
            colorDark:   options.colorDark  ?? '#ffffff',
            colorLight:  options.colorLight ?? '#000000',
            correctLevel: QRCode.CorrectLevel.H,
        };

        try {
            _instance = new QRCode(el, opts);
        } catch (e) {
            console.error('VLQr generate error:', e);
        }
    }

    /**
     * Download QR code as PNG
     * @param {string} filename - download filename (without extension)
     */
    function download(filename = 'visuallab-qr') {
        if (!_instance) { console.warn('VLQr: no QR generated yet'); return; }

        // QRCode.js renders a canvas + img — get the canvas
        const canvas = _instance._el?.querySelector('canvas');
        if (!canvas) {
            // Fallback: get the img tag
            const img = _instance._el?.querySelector('img');
            if (img) {
                const a = document.createElement('a');
                a.href     = img.src;
                a.download = filename + '.png';
                a.click();
            }
            return;
        }

        canvas.toBlob(blob => {
            const a   = document.createElement('a');
            a.href     = URL.createObjectURL(blob);
            a.download = filename + '.png';
            a.click();
            URL.revokeObjectURL(a.href);
        }, 'image/png');
    }

    /**
     * Share QR — uses Web Share API if available, else copies link
     * @param {string} title - share title
     */
    async function share(title = 'VisualLab Survey') {
        const url = _url;
        if (!url) { console.warn('VLQr: no URL set'); return; }

        if (navigator.share) {
            try {
                await navigator.share({ title, url, text: 'Participate in our survey: ' + url });
                return true;
            } catch (e) {
                if (e.name !== 'AbortError') console.error('Share error:', e);
            }
        }

        // Fallback: copy to clipboard
        try {
            await navigator.clipboard.writeText(url);
            return 'copied';
        } catch (e) {
            console.error('Clipboard error:', e);
            return false;
        }
    }

    /**
     * Get the current QR URL
     */
    function getUrl() { return _url; }

    return { generate, download, share, getUrl };

})();