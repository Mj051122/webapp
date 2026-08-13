const topbarDate = document.getElementById('topbarDate');
if (topbarDate) {
  topbarDate.textContent = new Date().toLocaleString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('.admin-sidebar');
  const toggle = document.getElementById('sidebarToggle');

  if (!sidebar || !toggle) return;

  const setSidebarState = isCollapsed => {
    sidebar.classList.toggle('collapsed', isCollapsed);
    toggle.setAttribute('aria-expanded', String(!isCollapsed));
    toggle.setAttribute('aria-label', isCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
    localStorage.setItem('adminSidebarCollapsed', isCollapsed ? '1' : '0');
  };

  setSidebarState(localStorage.getItem('adminSidebarCollapsed') === '1');

  toggle.addEventListener('click', () => {
    setSidebarState(!sidebar.classList.contains('collapsed'));
  });
});

function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;

  modal.style.display = 'flex';
  requestAnimationFrame(() => modal.classList.add('active'));
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;

  modal.classList.remove('active');
  setTimeout(() => {
    if (!modal.classList.contains('active')) {
      modal.style.display = '';
    }
  }, 300);
}

document.addEventListener('click', event => {
  if (event.target.classList?.contains('modal-overlay')) {
    closeModal(event.target.id);
  }
});

document.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return;

  document.querySelectorAll('.modal-overlay.active').forEach(modal => {
    closeModal(modal.id);
  });
});

function showToast(msg, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  const icon = document.createElement('i');
  icon.className = `fas ${icons[type] || icons.info}`;
  const message = document.createElement('span');
  message.className = 'toast-msg';
  message.textContent = msg;
  toast.append(icon, message);
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(60px)';
    toast.style.transition = 'all .3s ease';
  }, 2200);
  setTimeout(() => toast.remove(), 2700);
}
