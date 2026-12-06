/**
 * assets/js/notifications.js
 * Notification list and mark-read behavior shared by the admin, lecturer and student pages.
 */
document.addEventListener('DOMContentLoaded', () => {
  const page = document.getElementById('notificationsPage');
  if (!page) return;

  const api = page.dataset.api;
  const csrf = page.dataset.csrf;
  const list = document.getElementById('notifList');
  const escapeHtml = window.SC.escapeHtml;

  async function post(action, id) {
    const body = new FormData();
    body.append('csrf_token', csrf);
    body.append('action', action);
    if (id !== undefined) body.append('id', id);
    await fetch(api, { method: 'POST', body });
  }

  async function loadNotifs() {
    const response = await fetch(api);
    const result = await response.json();
    const items = (result.data && result.data.items) || [];
    list.innerHTML = '';

    if (!items.length) {
      list.innerHTML = '<div class="text-muted p-2">No notifications.</div>';
      return;
    }

    items.forEach((item) => {
      const row = document.createElement('div');
      row.className = 'list-group-item d-flex justify-content-between gap-2';
      const unread = Number(item.is_read) !== 1;
      row.innerHTML = `
        <div>
          <div class="${unread ? 'fw-semibold' : ''}">${escapeHtml(item.message)}</div>
          <div class="small text-muted">${escapeHtml(item.created_at)}</div>
        </div>
        ${unread ? `<button class="btn btn-sm btn-outline-secondary" data-id="${escapeHtml(item.id)}">Mark read</button>` : ''}`;
      list.appendChild(row);
    });

    list.querySelectorAll('button[data-id]').forEach((button) => {
      button.addEventListener('click', async () => {
        await post('mark_read', button.dataset.id);
        loadNotifs();
      });
    });
  }

  document.getElementById('markAll').addEventListener('click', async () => {
    await post('mark_all_read');
    loadNotifs();
  });

  loadNotifs();
});
