// ============================================================
// VISUALLAB — dashboard.js
// Handles all dashboard interactivity:
//   - Live search filter
//   - Logout confirmation (SweetAlert2)
//   - Date filter UI (visual only — page reloads with param)
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL   = window.VL?.baseUrl   ?? '';
    const LOGOUT_URL = window.VL?.logoutUrl ?? BASE_URL + '/auth/logout.php';

    // ── LIVE SEARCH ─────────────────────────────────────────
    const searchInput = document.getElementById('searchInput');
    const expGrid     = document.getElementById('expGrid');

    if (searchInput && expGrid) {
        searchInput.addEventListener('input', function () {
            const q     = this.value.toLowerCase().trim();
            const cards = expGrid.querySelectorAll('.exp-card');
            let visible = 0;

            cards.forEach(card => {
                const title = card.dataset.title ?? '';
                const show  = !q || title.includes(q);
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            let noResult = expGrid.querySelector('.no-results-msg');
            if (visible === 0 && q) {
                if (!noResult) {
                    noResult = document.createElement('p');
                    noResult.className = 'no-results-msg';
                    noResult.style.cssText = 'color:#333;font-size:12px;padding:20px 0;grid-column:1/-1;';
                    noResult.textContent = 'No experiments match your search.';
                    expGrid.appendChild(noResult);
                }
            } else if (noResult) {
                noResult.remove();
            }
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                this.value = '';
                this.dispatchEvent(new Event('input'));
            }
        });
    }

    // ── DATE FILTER ─────────────────────────────────────────
    const dateFilter = document.getElementById('dateFilter');
    if (dateFilter) {
        const params = new URLSearchParams(window.location.search);
        const range  = params.get('range');
        if (range) dateFilter.value = range;

        dateFilter.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('range', this.value);
            window.location.href = url.toString();
        });
    }

    // ── LOGOUT CONFIRMATION ─────────────────────────────────
    const logoutBtn = document.getElementById('vlLogoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Log out?',
                text: 'You will be returned to the login page.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E8220A',
                cancelButtonColor: '#141414',
                confirmButtonText: 'Yes, log out',
                cancelButtonText: 'Cancel',
                background: '#0e0e0e',
                color: '#ffffff',
                customClass: {
                    popup:         'vl-swal-popup',
                    title:         'vl-swal-title',
                    htmlContainer: 'vl-swal-text',
                    confirmButton: 'vl-swal-confirm',
                    cancelButton:  'vl-swal-cancel',
                    icon:          'vl-swal-icon',
                },
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.href = LOGOUT_URL;
                }
            });
        });
    }

});

/* ── SWEETALERT2 CUSTOM STYLES ── */
(function injectSwalStyles() {
    const style = document.createElement('style');
    style.textContent = `
        .vl-swal-popup {
            background: #0e0e0e !important;
            border: 1px solid #1e1e1e !important;
            border-radius: 12px !important;
            padding: 32px 28px 24px !important;
            font-family: 'Inter', sans-serif !important;
            max-width: 360px !important;
            box-shadow: 0 24px 64px rgba(0,0,0,0.9) !important;
        }
        .vl-swal-title {
            font-size: 17px !important;
            font-weight: 700 !important;
            letter-spacing: -0.02em !important;
            color: #fff !important;
            margin-bottom: 6px !important;
        }
        .vl-swal-text {
            font-size: 13px !important;
            color: #555 !important;
            line-height: 1.5 !important;
        }
        .vl-swal-icon.swal2-warning {
            border-color: #E8220A !important;
            color: #E8220A !important;
            width: 48px !important;
            height: 48px !important;
            margin-bottom: 18px !important;
        }
        .vl-swal-confirm {
            font-family: 'Inter', sans-serif !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
            padding: 10px 22px !important;
            border-radius: 7px !important;
            letter-spacing: -0.01em !important;
            background: #E8220A !important;
        }
        .vl-swal-cancel {
            font-family: 'Inter', sans-serif !important;
            font-size: 12.5px !important;
            font-weight: 600 !important;
            padding: 10px 22px !important;
            border-radius: 7px !important;
            letter-spacing: -0.01em !important;
            background: #141414 !important;
            border: 1px solid #222 !important;
            color: #888 !important;
        }
        .vl-swal-cancel:hover { background: #1c1c1c !important; color: #ccc !important; }
        .swal2-actions { gap: 8px !important; margin-top: 24px !important; }
    `;
    document.head.appendChild(style);
})();