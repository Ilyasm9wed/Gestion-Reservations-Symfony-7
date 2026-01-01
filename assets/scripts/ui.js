// Ripple effect for .btn-ripple
document.addEventListener('click', function (e) {
  const target = e.target.closest('.btn-ripple');
  if (!target) return;

  const rect = target.getBoundingClientRect();
  const ripple = document.createElement('span');
  ripple.className = 'ripple';
  ripple.style.left = (e.clientX - rect.left) + 'px';
  ripple.style.top = (e.clientY - rect.top) + 'px';
  target.appendChild(ripple);
  setTimeout(() => ripple.remove(), 600);
});

// Simple toast helper
window.appToast = function(message, type = 'info'){
  const toastContainerId = 'app-toast-container';
  let container = document.getElementById(toastContainerId);
  if (!container) {
    container = document.createElement('div');
    container.id = toastContainerId;
    container.style.position = 'fixed';
    container.style.right = '20px';
    container.style.top = '20px';
    container.style.zIndex = 1050;
    document.body.appendChild(container);
  }

  const el = document.createElement('div');
  el.className = `toast-custom toast-${type}`;
  el.textContent = message;
  container.appendChild(el);
  setTimeout(() => el.classList.add('show'), 20);
  setTimeout(() => el.classList.remove('show'), 3800);
  setTimeout(() => el.remove(), 4200);
};