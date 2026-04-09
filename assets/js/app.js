/**
 * Landing page — shorten form logic
 */
(function () {
    const form = document.getElementById('shorten-form');
    const inputUrl = document.getElementById('input-url');
    const inputAlias = document.getElementById('input-alias');
    const btnShorten = document.getElementById('btn-shorten');
    const resultContainer = document.getElementById('result-container');
    const resultLink = document.getElementById('result-link');
    const btnCopy = document.getElementById('btn-copy');
    const btnAnother = document.getElementById('btn-another');

    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const url = inputUrl.value.trim();
        if (!url) return;

        btnShorten.disabled = true;
        btnShorten.innerHTML = '<i class="ti ti-loader-2" style="animation:spin 1s linear infinite"></i> <span>Shortening...</span>';

        try {
            const payload = { long_url: url };
            if (inputAlias.value.trim()) payload.alias = inputAlias.value.trim();

            const res = await fetch('/api/shorten', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();

            if (!res.ok) throw new Error(data.error || 'Failed to shorten URL');

            resultLink.href = data.short_url;
            resultLink.textContent = data.short_url;
            form.style.display = 'none';
            resultContainer.style.display = 'block';

        } catch (err) {
            alert(err.message);
        } finally {
            btnShorten.disabled = false;
            btnShorten.innerHTML = '<i class="ti ti-bolt"></i> <span>Shorten</span>';
        }
    });

    btnCopy.addEventListener('click', () => {
        navigator.clipboard.writeText(resultLink.href).then(() => {
            btnCopy.innerHTML = '<i class="ti ti-check"></i>';
            setTimeout(() => btnCopy.innerHTML = '<i class="ti ti-copy"></i>', 1500);
        });
    });

    btnAnother.addEventListener('click', () => {
        form.style.display = 'block';
        resultContainer.style.display = 'none';
        inputUrl.value = '';
        inputAlias.value = '';
        inputUrl.focus();
    });
})();
