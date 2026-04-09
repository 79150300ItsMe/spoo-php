/**
 * Dashboard — Links management logic
 */
(function () {
    const hostUrl = (window.appConfig?.hostUrl || '').replace(/\/+$/, '');
    const state = { page: 1, pageSize: 20 };

    const $ = id => document.getElementById(id);
    function showNotification(msg, type = 'success') {
        const el = $('notification');
        el.textContent = msg;
        el.className = 'notification ' + type + ' show';
        setTimeout(() => el.classList.remove('show'), 3500);
    }
    window.showNotification = showNotification;

    // ── Tab switching (generic) ──────────────────────────
    document.querySelectorAll('.tabs').forEach(tabGroup => {
        const tabs = tabGroup.querySelectorAll('.tab[data-tab]');
        const modal = tabGroup.closest('.modal') || tabGroup.closest('.modal-body')?.parentElement || document;
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const target = tab.dataset.tab;
                modal.querySelectorAll('.tab-content[data-tab]').forEach(c => {
                    c.classList.toggle('active', c.dataset.tab === target);
                });
            });
        });
    });

    // ── Fetch links ──────────────────────────────────────
    async function fetchData() {
        $('list-loading').style.display = 'block';
        $('list-empty').style.display = 'none';
        try {
            const params = new URLSearchParams();
            params.set('page', state.page);
            params.set('pageSize', $('f-pagesize')?.value || state.pageSize);
            params.set('sortBy', $('f-sortby')?.value || 'created_at');
            params.set('sortOrder', $('f-order')?.value || 'desc');
            const search = $('f-search')?.value?.trim();
            const status = $('f-status')?.value;
            const filter = {};
            if (search) filter.search = search;
            if (status) filter.status = status;
            if (Object.keys(filter).length) params.set('filter', JSON.stringify(filter));

            const res = await fetch('/api/urls?' + params.toString(), { credentials: 'include' });
            const data = await res.json();
            state.page = data.page;
            state.pageSize = data.pageSize;

            const tbody = $('links-list');
            tbody.innerHTML = '';
            if (!data.items || data.items.length === 0) {
                $('list-empty').style.display = 'block';
                $('links-table').style.display = 'none';
                $('pagination').style.display = 'none';
                return;
            }
            $('links-table').style.display = 'table';

            data.items.forEach(it => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><span class="link-alias">${hostUrl.replace(/^https?:\/\//, '')}/${it.alias}</span></td>
                    <td><span class="link-dest" title="${esc(it.long_url)}">${esc(it.long_url)}</span></td>
                    <td>${formatDate(it.created_at)}</td>
                    <td>${it.total_clicks}</td>
                    <td><span class="badge badge-${it.status.toLowerCase()}">${it.status}</span></td>
                    <td>
                        <div class="action-btns">
                            <button class="action-btn" title="Stats" onclick="openStats('${it.alias}')"><i class="ti ti-chart-bar"></i></button>
                            <button class="action-btn" title="Copy" onclick="copyUrl('${hostUrl}/${it.alias}', this)"><i class="ti ti-copy"></i></button>
                            <button class="action-btn" title="Edit" onclick='openEditModal(${JSON.stringify(it).replace(/'/g,"&#39;")})'><i class="ti ti-edit"></i></button>
                        </div>
                    </td>`;
                tbody.appendChild(tr);
            });

            // Pagination
            const total = data.total;
            const totalPages = Math.ceil(total / data.pageSize);
            if (totalPages <= 1) { $('pagination').style.display = 'none'; return; }
            $('pagination').style.display = 'flex';
            const start = (data.page - 1) * data.pageSize + 1;
            const end = Math.min(total, data.page * data.pageSize);
            $('pagination').innerHTML = `
                <div class="pagination-info">Showing ${start}–${end} of ${total}</div>
                <div class="pagination-controls">
                    <button class="btn btn-sm btn-secondary" ${data.page <= 1 ? 'disabled' : ''} onclick="goPage(${data.page - 1})">Prev</button>
                    <button class="btn btn-sm btn-secondary" ${!data.hasNext ? 'disabled' : ''} onclick="goPage(${data.page + 1})">Next</button>
                </div>`;
        } catch (err) {
            $('links-table').style.display = 'none';
            $('list-empty').style.display = 'block';
        } finally {
            $('list-loading').style.display = 'none';
        }
    }
    window.fetchData = fetchData;
    window.goPage = p => { state.page = p; fetchData(); };

    // ── Options toggle ───────────────────────────────────
    $('btn-options')?.addEventListener('click', () => $('options-dropdown').classList.toggle('show'));
    $('btn-apply')?.addEventListener('click', () => { state.page = 1; fetchData(); $('options-dropdown').classList.remove('show'); });
    $('btn-reset')?.addEventListener('click', () => {
        ['f-search', 'f-status'].forEach(id => { if ($(id)) $(id).value = ''; });
        if ($('f-sortby')) $('f-sortby').value = 'created_at';
        if ($('f-order')) $('f-order').value = 'desc';
        if ($('f-pagesize')) $('f-pagesize').value = '20';
        state.page = 1; fetchData(); $('options-dropdown').classList.remove('show');
    });
    $('f-search')?.addEventListener('keydown', e => { if (e.key === 'Enter') { state.page = 1; fetchData(); } });

    // ── Create Link Modal ────────────────────────────────
    $('btn-create-link')?.addEventListener('click', () => {
        $('create-modal').classList.add('active');
        document.body.style.overflow = 'hidden';
        $('create-form')?.reset();
        // Reset tabs
        $('create-modal').querySelectorAll('.tab').forEach((t, i) => t.classList.toggle('active', i === 0));
        $('create-modal').querySelectorAll('.tab-content').forEach((c, i) => c.classList.toggle('active', i === 0));
        $('c-private-stats').checked = true;
        $('c-block-bots').checked = true;
        setTimeout(() => $('c-url')?.focus(), 100);
    });
    window.closeCreateModal = () => { $('create-modal').classList.remove('active'); document.body.style.overflow = ''; };
    $('create-modal')?.querySelector('.modal-backdrop')?.addEventListener('click', closeCreateModal);

    $('btn-create-submit')?.addEventListener('click', async () => {
        const url = $('c-url').value.trim();
        if (!url) return;
        const btn = $('btn-create-submit');
        btn.disabled = true;
        btn.innerHTML = '<i class="ti ti-loader-2" style="animation:spin 1s linear infinite"></i> Creating...';

        const payload = {
            long_url: url,
            alias: $('c-alias')?.value.trim() || null,
            password: $('c-password')?.value || null,
            private_stats: $('c-private-stats')?.checked ?? true,
            block_bots: $('c-block-bots')?.checked ?? true,
            max_clicks: $('c-max-clicks')?.value ? parseInt($('c-max-clicks').value) : null,
            expire_after: $('c-expire')?.value ? new Date($('c-expire').value).toISOString() : null,
        };
        if (!payload.alias) delete payload.alias;
        if (!payload.password) delete payload.password;
        if (!payload.max_clicks) delete payload.max_clicks;
        if (!payload.expire_after) delete payload.expire_after;

        try {
            const res = await fetch('/api/shorten', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                credentials: 'include', body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Error');
            closeCreateModal();
            showNotification('Link created: ' + data.short_url, 'success');
            fetchData();
        } catch (err) {
            showNotification(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ti ti-plus"></i> Create Link';
        }
    });

    // ── Edit Modal ───────────────────────────────────────
    window.openEditModal = (url) => {
        $('edit-modal').classList.add('active');
        document.body.style.overflow = 'hidden';
        $('e-id').value = url.id;
        $('e-url').value = url.long_url;
        $('e-status').value = url.status;
        $('e-max-clicks').value = url.max_clicks || '';
        $('e-expire').value = url.expire_after ? url.expire_after.slice(0, 16) : '';
        $('e-block-bots').checked = !!url.block_bots;
        $('e-private-stats').checked = !!url.private_stats;
    };
    window.closeEditModal = () => { $('edit-modal').classList.remove('active'); document.body.style.overflow = ''; };
    $('edit-modal')?.querySelector('.modal-backdrop')?.addEventListener('click', closeEditModal);

    $('btn-save-edit')?.addEventListener('click', async () => {
        const id = $('e-id').value;
        const payload = {
            long_url: $('e-url').value,
            status: $('e-status').value,
            max_clicks: $('e-max-clicks').value ? parseInt($('e-max-clicks').value) : 0,
            expire_after: $('e-expire').value || null,
            block_bots: $('e-block-bots').checked,
            private_stats: $('e-private-stats').checked,
        };
        try {
            const res = await fetch('/api/urls/' + id, {
                method: 'PATCH', headers: { 'Content-Type': 'application/json' },
                credentials: 'include', body: JSON.stringify(payload)
            });
            if (!res.ok) { const d = await res.json(); throw new Error(d.error); }
            closeEditModal();
            showNotification('Link updated!', 'success');
            fetchData();
        } catch (err) { showNotification(err.message, 'error'); }
    });

    $('btn-delete-link')?.addEventListener('click', async () => {
        if (!confirm('Delete this link permanently?')) return;
        const id = $('e-id').value;
        try {
            const res = await fetch('/api/urls/' + id, { method: 'DELETE', credentials: 'include' });
            if (!res.ok) { const d = await res.json(); throw new Error(d.error); }
            closeEditModal();
            showNotification('Link deleted', 'success');
            fetchData();
        } catch (err) { showNotification(err.message, 'error'); }
    });

    // ── Helpers ──────────────────────────────────────────
    window.copyUrl = (url, btn) => {
        navigator.clipboard.writeText(url).then(() => {
            const i = btn.querySelector('i');
            i.className = 'ti ti-check';
            setTimeout(() => i.className = 'ti ti-copy', 1500);
        });
    };
    window.openStats = alias => { window.location.href = '/dashboard/stats/' + alias; };

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function formatDate(iso) {
        if (!iso) return '—';
        const d = new Date(iso);
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Initial load
    fetchData();
})();
