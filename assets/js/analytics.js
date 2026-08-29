// ============================================================
// VISUALLAB — analytics.js
// Handles analytics page interactivity:
//   - Chart type switching (bar/pie/line) via Chart.js
//   - Per-question chart loading via analytics-data API
//   - Study list search filter
//   - Questions accordion expand/collapse
//   - Export CSV trigger
//   - Logout confirmation
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL = window.VL?.baseUrl ?? '';

    // ── Logout confirm ─────────────────────────────────────
    document.getElementById('vlLogoutBtn')?.addEventListener('click', function (e) {
        e.preventDefault();
        const href = this.href;
        if (typeof Swal === 'undefined') { window.location.href = href; return; }
        Swal.fire({
            title: 'Log out?',
            text: 'You will be returned to the login page.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#E8220A',
            cancelButtonColor: '#1a1a1a',
            confirmButtonText: 'Yes, log out',
            cancelButtonText: 'Cancel',
            background: '#0e0e0e',
            color: '#fff',
        }).then(r => { if (r.isConfirmed) window.location.href = href; });
    });

    // ── Study list search filter ───────────────────────────
    document.getElementById('studySearch')?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.study-item').forEach(item => {
            const title = item.querySelector('.study-item-title')?.textContent.toLowerCase() ?? '';
            item.style.display = (!q || title.includes(q)) ? '' : 'none';
        });
    });

    // ── Export CSV ─────────────────────────────────────────
    window.exportCsv = function (studyId) {
        window.open(BASE_URL + '/api/export-csv.php?study_id=' + studyId, '_blank');
    };

    // ── Chart management ───────────────────────────────────
    // chartState is set by analytics.php inline script
    // window.VLChart = { labels, counts, colors, ctx, currentChart }

    window.buildChart = function (type) {
        const cs = window.VLChart;
        if (!cs || !cs.ctx) return;
        if (cs.currentChart) cs.currentChart.destroy();

        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#111',
                    borderColor: '#222',
                    borderWidth: 1,
                    titleColor: '#fff',
                    bodyColor: '#888',
                    callbacks: {
                        label: ctx => ` ${ctx.raw} responses`,
                    },
                },
            },
        };

        const gridColor = '#111';
        const tickStyle = { color: '#444', font: { family: 'Inter', size: 11 } };

        if (type === 'bar') {
            cs.currentChart = new Chart(cs.ctx, {
                type: 'bar',
                data: {
                    labels: cs.labels.map(l => 'Variant ' + l),
                    datasets: [{
                        data: cs.counts,
                        backgroundColor: cs.colors,
                        borderRadius: 6,
                        borderSkipped: false,
                    }],
                },
                options: {
                    ...commonOptions,
                    scales: {
                        x: { grid: { color: gridColor }, ticks: tickStyle },
                        y: { grid: { color: gridColor }, ticks: tickStyle, beginAtZero: true },
                    },
                },
            });

        } else if (type === 'pie') {
            cs.currentChart = new Chart(cs.ctx, {
                type: 'doughnut',
                data: {
                    labels: cs.labels.map(l => 'Variant ' + l),
                    datasets: [{
                        data: cs.counts,
                        backgroundColor: cs.colors,
                        borderWidth: 0,
                        hoverOffset: 6,
                    }],
                },
                options: { ...commonOptions, cutout: '60%' },
            });

        } else if (type === 'line') {
            cs.currentChart = new Chart(cs.ctx, {
                type: 'line',
                data: {
                    labels: cs.labels.map(l => 'Variant ' + l),
                    datasets: [{
                        data: cs.counts,
                        borderColor: cs.colors[0] ?? '#69B900',
                        backgroundColor: 'rgba(105,185,0,0.08)',
                        pointBackgroundColor: cs.colors,
                        pointRadius: 5,
                        tension: 0.3,
                        fill: true,
                    }],
                },
                options: {
                    ...commonOptions,
                    scales: {
                        x: { grid: { color: gridColor }, ticks: tickStyle },
                        y: { grid: { color: gridColor }, ticks: tickStyle, beginAtZero: true },
                    },
                },
            });
        }
    };

    window.setChartType = function (type, btn) {
        document.querySelectorAll('.chart-type-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        window.buildChart(type);
    };

    // ── Per-question chart loading ─────────────────────────
    window.loadQuestionChart = async function (questionId, studyId) {
        try {
            const res  = await fetch(`${BASE_URL}/api/analytics-data.php?study_id=${studyId}&question_id=${questionId}`);
            const data = await res.json();
            if (!data.success || !window.VLChart) return;

            // Update chart data
            window.VLChart.labels = data.chart_data.map(d => d.label.replace('Variant ', ''));
            window.VLChart.counts = data.chart_data.map(d => d.count);

            // Get current chart type
            const activeBtn = document.querySelector('.chart-type-btn.active');
            const type = activeBtn?.dataset?.type ?? 'bar';
            window.buildChart(type);

            // Update question label
            const qLabel = document.querySelector('.chart-q-text');
            if (qLabel) qLabel.textContent = data.question.question_text;

        } catch (e) {
            console.error('Load question chart error:', e);
        }
    };

    // ── Questions accordion ────────────────────────────────
    // allQData is set by analytics.php as window.VLQData
    let qExpanded = false;

    window.toggleAllQ = function () {
        qExpanded = !qExpanded;
        const wrap = document.getElementById('qListInner');
        const btn  = document.getElementById('btnViewAll');
        if (!wrap || !window.VLQData) return;

        if (qExpanded) {
            window.VLQData.forEach((q, i) => {
                if (i < 2) return;
                const row = document.createElement('div');
                row.className = 'q-row';
                row.dataset.qid = q.id;
                row.innerHTML = `
                    <span class="q-row-num">${i + 1}</span>
                    <span class="q-row-text">${escHtml(q.question_text.substring(0, 80))}</span>
                    <span class="q-row-count">${parseInt(q.resp_count || 0).toLocaleString()} Responses</span>`;
                wrap.appendChild(row);
            });
            if (btn) btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;width:12px;height:12px;"><polyline points="18 15 12 9 6 15"/></svg> Show Less`;
        } else {
            const rows = wrap.querySelectorAll('.q-row');
            rows.forEach((r, i) => { if (i >= 2) r.remove(); });
            if (btn) btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;width:12px;height:12px;"><polyline points="6 9 12 15 18 9"/></svg> View All Questions`;
        }
    };

    function escHtml(str) {
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Init chart on load ─────────────────────────────────
    if (window.VLChart?.ctx) {
        window.buildChart('bar');
    }

});