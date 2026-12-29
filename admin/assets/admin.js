(() => {
  const sidebar = document.getElementById('adminSidebar');
  const toggle = document.getElementById('menuToggle');
  const backdrop = document.getElementById('sidebarBackdrop');
  const close = () => { sidebar?.classList.remove('open'); backdrop?.classList.remove('show'); toggle?.setAttribute('aria-expanded','false'); };
  toggle?.addEventListener('click', () => { const open = sidebar?.classList.toggle('open'); backdrop?.classList.toggle('show', Boolean(open)); toggle.setAttribute('aria-expanded', String(Boolean(open))); });
  backdrop?.addEventListener('click', close);
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
  document.querySelectorAll('[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => { if (!window.confirm(form.dataset.confirm || 'Are you sure?')) event.preventDefault(); }));
  const eyeIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.3-6.2 9.5-6.2 9.5 6.2 9.5 6.2-3.3 6.2-9.5 6.2S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg>';
  const eyeOffIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.7a2.7 2.7 0 0 0 3.7 3.7"/><path d="M9.9 5.9A10.8 10.8 0 0 1 12 5.7c6.2 0 9.5 6.3 9.5 6.3a16.5 16.5 0 0 1-3 3.6M6.2 6.4C3.8 8 2.5 12 2.5 12s3.3 6.3 9.5 6.3c.9 0 1.7-.2 2.4-.4"/></svg>';
  document.querySelectorAll('[data-password-toggle]').forEach((button) => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.innerHTML = visible ? eyeOffIcon : eyeIcon;
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', String(visible));
  }));
})();
