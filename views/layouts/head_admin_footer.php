</main></div>
<script>
(() => {
    const sidebar = document.querySelector('.head-admin-sidebar');
    const content = document.querySelector('.head-admin-content');
    if (!sidebar || !content) return;
    let navigationId = 0;
    const basePath = new URL('<?= e(BASE_URL) ?>/head-admin', window.location.origin).pathname;
    const isHeadAdminUrl = (url) => url.origin === window.location.origin &&
        (url.pathname === basePath || url.pathname.startsWith(basePath + '/'));

    const updateActiveLink = () => {
        sidebar.querySelectorAll('a[href]').forEach((link) => {
            const linkUrl = new URL(link.href, window.location.href);
            const currentUrl = new URL(window.location.href);
            link.classList.toggle('active', linkUrl.pathname === currentUrl.pathname);
        });
    };

    const navigate = async (url, updateHistory = true) => {
        const requestId = ++navigationId;
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('Halaman gagal dimuat.');

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextContent = page.querySelector('.head-admin-content');
            if (!nextContent || requestId !== navigationId) return false;

            content.innerHTML = nextContent.innerHTML;
            document.title = page.title;
            if (updateHistory) history.pushState({}, '', url);
            updateActiveLink();
            document.dispatchEvent(new CustomEvent('headadmin:contentloaded', { detail: { url } }));
            return true;
        } catch (error) {
            if (requestId !== navigationId) return;
            content.innerHTML = '<section class="exec-panel exec-empty" role="alert">Halaman gagal dimuat. Silakan coba lagi.</section>';
            return false;
        }
    };

    sidebar.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || !sidebar.contains(link)) return;
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, window.location.href);
        if (!isHeadAdminUrl(url)) return;
        event.preventDefault();
        navigate(url.href);
    });

    content.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || !content.contains(link) || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, window.location.href);
        if (!isHeadAdminUrl(url)) return;
        event.preventDefault();
        navigate(url.href);
    });

    content.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'get') return;
        const url = new URL(form.action || window.location.href, window.location.href);
        if (!isHeadAdminUrl(url)) return;
        event.preventDefault();
        const formData = new FormData(form);
        url.search = new URLSearchParams(formData).toString();
        navigate(url.href);
    });

    window.addEventListener('popstate', () => {
        if (isHeadAdminUrl(new URL(window.location.href))) {
            navigate(window.location.href, false);
        }
    });

    const initializeAdminAccounts = () => {
        const modal = document.getElementById('adminModal');
        if (!modal || modal.dataset.initialized === 'true') return;
        modal.dataset.initialized = 'true';

        const action = document.getElementById('adminAction');
        const id = document.getElementById('adminId');
        const name = document.getElementById('adminName');
        const email = document.getElementById('adminEmail');
        const phone = document.getElementById('adminPhone');
        const active = document.getElementById('adminActive');
        const password = document.getElementById('adminPassword');
        const passwordField = document.getElementById('adminPasswordField');
        const resetField = document.getElementById('adminResetField');
        const resetPassword = document.getElementById('adminResetPassword');
        const title = document.getElementById('adminModalTitle');
        const openButton = content.querySelector('[data-open-create]');
        if (!openButton) return;

        openButton.addEventListener('click', () => {
            action.value = 'create'; id.value = ''; title.textContent = 'Tambah Admin';
            name.value = ''; email.value = ''; phone.value = ''; active.checked = true;
            password.required = true; passwordField.hidden = false; resetField.hidden = true;
            password.value = ''; resetPassword.value = ''; modal.showModal();
        });

        content.querySelectorAll('[data-edit-admin]').forEach(button => button.addEventListener('click', () => {
            const data = JSON.parse(button.dataset.editAdmin);
            action.value = 'update'; id.value = data.id; title.textContent = 'Edit Admin';
            name.value = data.name; email.value = data.email; phone.value = data.phone || '';
            active.checked = data.active === 1; password.required = false;
            passwordField.hidden = true; resetField.hidden = false;
            password.value = ''; resetPassword.value = ''; modal.showModal();
        }));

        modal.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => modal.close()));
        modal.addEventListener('click', event => { if (event.target === modal) modal.close(); });
    };
    document.addEventListener('headadmin:contentloaded', initializeAdminAccounts);
    initializeAdminAccounts();
    updateActiveLink();
})();
</script>
</body></html>