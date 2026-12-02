document.addEventListener('DOMContentLoaded', () => {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  // Responsive dashboard sidebar toggle
  const toggleBtn = document.getElementById('mxSidebarToggle');
  const sidebar = document.getElementById('mxSidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => sidebar.classList.toggle('show'));
  }

  // Confirmation modal / SweetAlert2 handler for destructive actions
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (typeof Swal !== 'undefined') {
        e.preventDefault();
        Swal.fire({
          title: 'Confirm Action',
          text: msg,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#101828',
          cancelButtonColor: '#64748B',
          confirmButtonText: 'Yes, proceed',
        }).then((result) => {
          if (result.isConfirmed) {
            form.submit();
          }
        });
      } else if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Quick copy buttons (referral code, lab payloads, SHA-256 hashes)
  document.querySelectorAll('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const text = btn.getAttribute('data-copy') || '';
      if (!text) return;
      try {
        await navigator.clipboard.writeText(text);
        const orig = btn.innerHTML;
        btn.textContent = 'Copied!';
        setTimeout(() => { btn.innerHTML = orig; }, 1400);
      } catch {
        // Fallback ignored
      }
    });
  });
});

