/**
 * Stats page — Chart.js rendering
 */
(function () {
    const alias = window.statsAlias;
    if (!alias) return;

    const colors = ['#a78bfa', '#7c3aed', '#c084fc', '#6366f1', '#818cf8', '#4f46e5', '#8b5cf6', '#a855f7', '#d946ef', '#ec4899'];
    const chartOpts = {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { labels: { color: '#94a3b8', font: { family: 'Inter', size: 12 } } } },
        scales: {
            x: { ticks: { color: '#64748b', font: { size: 11 } }, grid: { color: 'rgba(255,255,255,.04)' } },
            y: { ticks: { color: '#64748b', font: { size: 11 } }, grid: { color: 'rgba(255,255,255,.04)' }, beginAtZero: true }
        }
    };
    const doughnutOpts = {
        responsive: true,
        plugins: { legend: { position: 'bottom', labels: { color: '#94a3b8', padding: 16, font: { family: 'Inter', size: 12 } } } }
    };

    fetch('/api/stats/' + alias, { credentials: 'include' })
        .then(r => r.json())
        .then(data => {
            // Timeline
            if (data.timeline?.length) {
                new Chart(document.getElementById('chart-timeline'), {
                    type: 'line',
                    data: {
                        labels: data.timeline.map(d => d.date),
                        datasets: [{ label: 'Clicks', data: data.timeline.map(d => d.count), borderColor: '#a78bfa', backgroundColor: 'rgba(167,139,250,.1)', fill: true, tension: .4, pointRadius: 3 }]
                    },
                    options: chartOpts
                });
            }

            // Browsers
            if (data.browsers?.length) {
                new Chart(document.getElementById('chart-browsers'), {
                    type: 'doughnut',
                    data: { labels: data.browsers.map(b => b.browser), datasets: [{ data: data.browsers.map(b => b.count), backgroundColor: colors }] },
                    options: doughnutOpts
                });
            }

            // OS
            if (data.os?.length) {
                new Chart(document.getElementById('chart-os'), {
                    type: 'doughnut',
                    data: { labels: data.os.map(o => o.os), datasets: [{ data: data.os.map(o => o.count), backgroundColor: colors }] },
                    options: doughnutOpts
                });
            }

            // Devices
            if (data.devices?.length) {
                new Chart(document.getElementById('chart-devices'), {
                    type: 'doughnut',
                    data: { labels: data.devices.map(d => d.device_type), datasets: [{ data: data.devices.map(d => d.count), backgroundColor: colors }] },
                    options: doughnutOpts
                });
            }

            // Referrers
            const refList = document.getElementById('referers-list');
            if (refList && data.referers?.length) {
                data.referers.forEach(r => {
                    refList.innerHTML += `<div class="stat-list-item"><span style="color:#e2e8f0">${r.referer || 'Direct'}</span><span style="color:#a78bfa;font-weight:600">${r.count}</span></div>`;
                });
            } else if (refList) {
                refList.innerHTML = '<p style="color:#64748b;text-align:center;padding:20px">No referrer data yet</p>';
            }

            // Recent clicks
            const tbody = document.getElementById('recent-list');
            if (tbody && data.recent_clicks?.length) {
                document.getElementById('recent-table').style.display = 'table';
                data.recent_clicks.forEach(c => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${new Date(c.clicked_at).toLocaleString()}</td>
                        <td>${c.browser || '—'}</td>
                        <td>${c.os || '—'}</td>
                        <td>${c.device_type || '—'}</td>
                        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${c.referer || ''}">${c.referer || 'Direct'}</td>`;
                    tbody.appendChild(tr);
                });
            }
        })
        .catch(err => console.error('Stats error:', err));
})();
