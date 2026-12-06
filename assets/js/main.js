/**
 * assets/js/main.js
 * Small helpers shared by the role pages.
 */
window.SC = window.SC || {};

window.SC.escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
  '&': '&amp;',
  '<': '&lt;',
  '>': '&gt;',
  '"': '&quot;',
  "'": '&#39;',
}[char]));
