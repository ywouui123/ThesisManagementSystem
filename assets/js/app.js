document.addEventListener('DOMContentLoaded', function(){
  var toggle = document.getElementById('sidebarToggle');
  var collapseToggle = document.getElementById('collapseToggle');
  var backdrop = document.createElement('div');
  backdrop.className = 'sidebar-backdrop';
  document.body.appendChild(backdrop);

  function openSidebar(){
    // preserve previous collapsed state so we can restore on close
    var prev = document.body.classList.contains('sidebar-collapsed');
    document.body.dataset.prevCollapsed = prev ? '1' : '0';
    // opening should always show labels on mobile even if collapsed on desktop
    document.body.classList.remove('sidebar-collapsed');
    document.body.classList.add('sidebar-open');
  }
  function closeSidebar(){
    document.body.classList.remove('sidebar-open');
    // restore previous collapsed state if any
    if (document.body.dataset.prevCollapsed === '1') {
      document.body.classList.add('sidebar-collapsed');
    }
    delete document.body.dataset.prevCollapsed;
  }
  if (toggle){
    toggle.addEventListener('click', function(e){
      e.preventDefault();
      if (document.body.classList.contains('sidebar-open')) closeSidebar(); else openSidebar();
    });
  }
  // Desktop collapse toggle
  if (collapseToggle){
    collapseToggle.addEventListener('click', function(e){
      e.preventDefault();
      document.body.classList.toggle('sidebar-collapsed');
      // remember preference
      if (document.body.classList.contains('sidebar-collapsed')) localStorage.setItem('sidebar-collapsed','1'); else localStorage.removeItem('sidebar-collapsed');
    });
  }

  // Auto-collapse when an active link exists (compact view) on larger screens
  try {
    var active = document.querySelector('.nav-link.active');
    if (active && window.innerWidth >= 768) {
      document.body.classList.add('sidebar-collapsed');
      // if user preference exists, respect it
      if (localStorage.getItem('sidebar-collapsed')) document.body.classList.add('sidebar-collapsed');
    }
  } catch (e) {}

  // Allow hover to expand when collapsed
  var sidebar = document.querySelector('.sidebar');
  if (sidebar) {
    sidebar.addEventListener('mouseenter', function(){ if (document.body.classList.contains('sidebar-collapsed')) sidebar.classList.add('hover-expand'); });
    sidebar.addEventListener('mouseleave', function(){ sidebar.classList.remove('hover-expand'); });
  }

  backdrop.addEventListener('click', function(){ closeSidebar(); });

  // Close sidebar on Escape
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeSidebar(); });

  // Close sidebar when any sidebar link is clicked (helps on mobile and prevents overlay staying)
  document.querySelectorAll('#sidebarMenu a.nav-link').forEach(function(a){
    a.addEventListener('click', function(){
      // close the overlay on small screens
      if (window.innerWidth < 768) closeSidebar();
      // on larger screens keep collapsed state as-is
      // but ensure overlay/backdrop removed
      var backdrop = document.querySelector('.sidebar-backdrop'); if (backdrop) backdrop.style.display = 'none';
    });
  });

  // Ensure overlay not left open on larger screens or on load/resize
  function normalizeSidebarOnResize(){
    if (window.innerWidth >= 768) {
      closeSidebar();
      var backdrop = document.querySelector('.sidebar-backdrop'); if (backdrop) backdrop.style.display = 'none';
    }
  }
  window.addEventListener('resize', normalizeSidebarOnResize);
  // Run once on load
  normalizeSidebarOnResize();

  // Small helper to confirm destructive actions (used for delete)
  document.querySelectorAll('form[data-confirm]').forEach(function(form){
    form.addEventListener('submit', function(e){
      var msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(msg)) e.preventDefault();
    });
  });
});