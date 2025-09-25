// Simple component loader for Navbar & Footer
(function(){
  const navbar = `
  <nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center" href="/php/E-Project/index.php">
        <span class="me-2 text-primary">🩺</span><span>Care Group</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="/php/E-Project/index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="/php/E-Project/assets/diseases.php">Diseases</a></li>
          <li class="nav-item"><a class="nav-link" href="/php/E-Project/assets/preventions.php">Preventions</a></li>
          <li class="nav-item"><a class="nav-link" href="/php/E-Project/assets/cures.php">Cures</a></li>
          <li class="nav-item"><a class="nav-link" href="/php/E-Project/assets/news.php">News</a></li>
          <li class="nav-item ms-lg-3 my-2 my-lg-0" id="nav-auth">
            <a class="btn btn-outline-primary btn-sm me-lg-2" href="/php/E-Project/assets/register.php">Register</a>
            <a class="btn btn-primary btn-sm" href="/php/E-Project/assets/login.php">Login</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>`;

  const year = new Date().getFullYear();
  const footer = `
  <div class="mt-5">
    <div class="container py-4">
      <div class="row">
        <div class="col-md-6">
          <p class="mb-1">&copy; ${year} Care Group</p>
          <p class="small mb-0">For educational purposes only. Always consult a healthcare professional for medical advice.</p>
        </div>
        <div class="col-md-6 text-md-end">
          <a href="/php/E-Project/index.php" class="me-3">Home</a>
          <a href="/php/E-Project/assets/diseases.php" class="me-3">Diseases</a>
          <a href="/php/E-Project/assets/preventions.php" class="me-3">Preventions</a>
          <a href="/php/E-Project/assets/cures.php" class="me-3">Cures</a>
          <a href="/php/E-Project/assets/news.php">News</a>
        </div>
      </div>
    </div>
  </div>`;

  function initComponents(){
    const navEl = document.getElementById('site-navbar');
    const footEl = document.getElementById('site-footer');
    // Only inject navbar if the host element is not explicitly hidden
    if (navEl && !navEl.classList.contains('d-none')) navEl.innerHTML = navbar;
    if (footEl) footEl.innerHTML = footer;

    // Mark active nav link by comparing normalized pathnames
    const current = new URL(location.href).pathname;
    document.querySelectorAll('.navbar .nav-link').forEach(a => {
      const aPath = new URL(a.href, location.origin).pathname;
      if (aPath === current) a.classList.add('active');
    });

    // Swap Register/Login with user menu when authenticated
    (async function(){
      try {
        const res = await fetch('/php/E-Project/assets/whoami.php', { credentials: 'same-origin', cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.authenticated) {
          const user = data.user || {};
          const name = (user.name && user.name.trim()) ? user.name : (user.email || 'Account');
          const role = user.role || '';
          function rolePath(r){
            switch(r){
              case 'admin': return '/php/E-Project/assets/admin/admin.php';
              case 'doctor': return '/php/E-Project/assets/doctor/doctor.php';
              default: return '/php/E-Project/assets/patient/patient.php';
            }
          }
          const authEl = document.getElementById('nav-auth');
          if (authEl) {
            authEl.classList.add('dropdown');
            authEl.innerHTML = `
              <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="me-2">👤</span><span class="d-none d-sm-inline">${name}</span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="${rolePath(role)}">Dashboard</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="/php/E-Project/assets/logout.php">Logout</a></li>
              </ul>
            `;
          }
        }
      } catch (e) {
        // Silent fail
      }
    })();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initComponents);
  } else {
    initComponents();
  }
})();
