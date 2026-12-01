/* =====================================================================
   ReMobile - Dynamic UI behaviors
   Pairs with the .reveal, .navbar-scrolled, [data-theme], .toast-dynamic
   classes defined in style.css. Include this file with:
   <script src="/js/remobile-dynamic.js" defer></script>
   ===================================================================== */

document.addEventListener('DOMContentLoaded', function () {

  /* ---------- Scroll reveal ---------- */
  const revealEls = document.querySelectorAll('.reveal, .reveal-stagger');
  if (revealEls.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });

    revealEls.forEach((el) => observer.observe(el));
  }

  /* ---------- Sticky shrink navbar ---------- */
  const navbar = document.querySelector('.navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('navbar-scrolled', window.scrollY > 40);
    });
  }

  /* ---------- Dark mode toggle ---------- */
  const themeToggle = document.querySelector('.theme-toggle');
  const root = document.documentElement;
  const saved = localStorage.getItem('remobile-theme');

  function applyTheme(isDark) {
    if (isDark) {
      root.setAttribute('data-theme', 'dark');
      root.setAttribute('data-bs-theme', 'dark'); // tells Bootstrap to switch its own dark-mode colors too
    } else {
      root.removeAttribute('data-theme');
      root.removeAttribute('data-bs-theme');
    }
  }

  applyTheme(saved === 'dark');

  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const isDark = root.getAttribute('data-theme') === 'dark';
      applyTheme(!isDark);
      localStorage.setItem('remobile-theme', isDark ? 'light' : 'dark');
    });
  }
});

/* ---------- Toast helper ---------- */
/* Usage: showToast('Added to cart', 'success') */
function showToast(message, type) {
  const toast = document.createElement('div');
  toast.className = 'toast-dynamic' + (type ? ' ' + type : '');
  toast.textContent = message;
  document.body.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 300);
  }, 2600);
}