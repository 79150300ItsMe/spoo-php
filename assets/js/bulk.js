/**
 * Bulk Create — logic for bulk modal
 */
(function () {
    const $ = id => document.getElementById(id);
    const bulkModal = $('bulk-modal');
    const resultsModal = $('bulk-results-modal');
    if (!bulkModal) return;

    const textarea = $('b-urls');
    const count = $('bulk-url-count');
    const submitBtn = $('btn-bulk-submit');
    let lastResults = [];

    function getUrls() {
        return textarea.value.split('\n').map(l => l.trim()).filter(l => l.length > 0);
    }

    textarea.addEventListener('input', () => {
        const urls = getUrls();
        count.textContent = urls.length;
        submitBtn.disabled = urls.length === 0 || urls.length > 50;
    });

    // Open
    $('btn-bulk-create')?.addEventListener('click', () => {
        bulkModal.classList.add('active');
        document.body.style.overflow = 'hidden';
        $('bulk-form')?.reset();
        count.textContent = '0';
        submitBtn.disabled = true;
        // Reset tabs
        bulkModal.querySelectorAll('.tab').forEach((t, i) => t.classList.toggle('active', i === 0));
        bulkModal.querySelectorAll('.tab-content').forEach((c, i) => c.classList.toggle('active', i === 0));
        $('b-private-stats').checked = true;
        $('b-block-bots').checked = true;
        setTimeout(() => textarea.focus(), 100);
    });

    // Close
    window.closeBulkModal = () => { bulkModal.classList.remove('active'); document.body.style.overflow = ''; };
    window.closeBulkResultsModal = () => {
        resultsModal.classList.remove('active');
        document.body.style.overflow = '';
        if (typeof window.fetchData === 'function') window.fetchData();
    };
    bulkModal.querySelector('.modal-backdrop')?.addEventListener('click', closeBulkModal);
    resultsModal.querySelector('.modal-backdrop')?.addEventListener('click', closeBulkResultsModal);

    // Submit
    submitBtn.addEventListener('click', async () => {
        const urls = getUrls();
        if (urls.length === 0 || urls.length > 50) return;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ti ti-loader-2" style="animation:spin 1s linear infinite"></i> Processing...';

        const payload = {
            urls: urls.map(u => ({ url: u })),
            password: $('b-password')?.value || null,
            block_bots: $('b-block-bots')?.checked ?? false,
            private_stats: $('b-private-stats')?.checked ?? true,
            max_clicks: $('b-max-clicks')?.value ? parseInt($('b-max-clicks').value) : null,
            expire_after: $('b-expire')?.value ? new Date($('b-expire').value).toISOString() : null,
        };
        if (!payload.password) delete payload.password;
        if (!payload.max_clicks) delete payload.max_clicks;
        if (!payload.expire_after) delete payload.expire_after;

        try {
            const res = await fetch('/api/bulk-shorten', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            lastResults = data.results || [];

            closeBulkModal();

            $('bulk-results-subtitle').textContent = `${data.success_count} succeeded, ${data.error_count} failed out of ${data.total} URLs`;
            const list = $('bulk-results-list');
            list.innerHTML = '';

            lastResults.forEach(r => {
                const row = document.createElement('div');
                row.style.cssText = 'display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:8px;margin-bottom:6px;font-size:13px;' +
                    (r.success ? 'background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.15)' : 'background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.15)');

                if (r.success) {
                    row.innerHTML = `
                        <i class="ti ti-circle-check" style="color:#22c55e;font-size:18px;flex-shrink:0"></i>
                        <div style="flex:1;min-width:0">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                                <a href="${r.short_url}" target="_blank" style="color:#a78bfa;font-weight:600;text-decoration:none">${r.short_url}</a>
                                <span style="color:rgba(255,255,255,.35)">←</span>
                                <span style="color:rgba(255,255,255,.5);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:280px" title="${r.long_url}">${r.long_url}</span>
                            </div>
                        </div>
                        <button class="copy-btn" data-url="${r.short_url}" style="background:none;border:none;color:#a78bfa;cursor:pointer;padding:4px" title="Copy">
                            <i class="ti ti-copy" style="font-size:16px"></i>
                        </button>`;
                } else {
                    row.innerHTML = `
                        <i class="ti ti-circle-x" style="color:#ef4444;font-size:18px;flex-shrink:0"></i>
                        <div style="flex:1;min-width:0">
                            <div style="color:rgba(255,255,255,.7);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${r.long_url}">${r.long_url}</div>
                            <div style="color:#ef4444;font-size:12px;margin-top:2px">${r.error}</div>
                        </div>`;
                }
                list.appendChild(row);
            });

            // Copy buttons
            list.querySelectorAll('.copy-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    navigator.clipboard.writeText(this.dataset.url).then(() => {
                        const i = this.querySelector('i');
                        i.className = 'ti ti-check';
                        setTimeout(() => i.className = 'ti ti-copy', 1500);
                    });
                });
            });

            resultsModal.classList.add('active');
            document.body.style.overflow = 'hidden';
            if (typeof window.showNotification === 'function') {
                showNotification(`${data.success_count} links created!`, 'success');
            }
        } catch (err) {
            if (typeof window.showNotification === 'function') {
                showNotification('Bulk failed: ' + err.message, 'error');
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="ti ti-bolt"></i> Shorten All';
        }
    });

    // Copy all
    $('btn-bulk-copy-all')?.addEventListener('click', function () {
        const urls = lastResults.filter(r => r.success).map(r => r.short_url).join('\n');
        navigator.clipboard.writeText(urls).then(() => {
            const i = this.querySelector('i');
            const s = this.querySelector('span') || this;
            i.className = 'ti ti-check';
            if (s.textContent) s.textContent = 'Copied!';
            setTimeout(() => { i.className = 'ti ti-copy'; if (s.textContent) s.textContent = 'Copy All Short URLs'; }, 2000);
        });
    });
})();
