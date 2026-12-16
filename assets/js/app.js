document.addEventListener('DOMContentLoaded', function () {
  const toggleBtn   = document.getElementById('sidebarToggle');
  const collapseBtn = document.getElementById('sidebarCollapseBtn');
  const sidebar     = document.getElementById('appSidebar');
  const backdrop    = document.getElementById('sidebarBackdrop');

  function toggleDesktopSidebar() {
    document.body.classList.toggle('sidebar-collapsed');
    try {
      localStorage.setItem(
        'ps_sidebar_collapsed',
        document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
      );
    } catch (e) {}
  }

  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', function () {
      if (window.innerWidth >= 992) {
        toggleDesktopSidebar();
      } else {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('open');
      }
    });
    backdrop.addEventListener('click', function () {
      sidebar.classList.remove('open');
      backdrop.classList.remove('open');
    });
  }

  if (collapseBtn) {
    collapseBtn.addEventListener('click', function () {
      toggleDesktopSidebar();
    });
  }

  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      const msg = el.getAttribute('data-confirm') || 'Yakin ingin melanjutkan?';
      if (!confirm(msg)) ev.preventDefault();
    });
  });
});
