/**
 * assets/js/messages.js
 * Send form and inbox polling shared by the admin, lecturer and student pages.
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('msgForm');
  if (!form) return;

  const api = form.dataset.api;
  const status = document.getElementById('msgStatus');
  const inbox = document.getElementById('inbox');
  const escapeHtml = window.SC.escapeHtml;

  async function loadInbox() {
    const response = await fetch(api);
    const result = await response.json();
    const messages = result.data || [];
    inbox.innerHTML = '';

    if (!messages.length) {
      inbox.innerHTML = '<div class="text-muted p-2">No messages.</div>';
      return;
    }

    messages.forEach((message) => {
      const item = document.createElement('div');
      item.className = 'list-group-item';
      item.innerHTML = `
        <div class="d-flex justify-content-between">
          <strong>${escapeHtml(message.sender_name)}</strong>
          <small class="text-muted">${escapeHtml(message.sent_at)}</small>
        </div>
        <div>${escapeHtml(message.body)}</div>`;
      inbox.appendChild(item);
    });
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const response = await fetch(api, { method: 'POST', body: new FormData(form) });
    const result = await response.json();
    status.textContent = result.message || '';
    if (result.success) {
      form.reset();
      loadInbox();
    }
  });

  document.getElementById('refreshMsgs').addEventListener('click', loadInbox);
  loadInbox();
});
