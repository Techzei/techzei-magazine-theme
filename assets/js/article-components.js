/* Progressive enhancement: never claim a copy succeeded unless it did. */
document.addEventListener('click', async (event) => {
  const button = event.target.closest('.tz-article-copy-link');
  if (!button) return;
  const status = button.nextElementSibling;
  const url = button.dataset.copyUrl;
  if (!url) return;
  try {
    if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error('Clipboard unavailable');
    await navigator.clipboard.writeText(url);
    if (status) status.textContent = 'Link copied.';
  } catch {
    // Let the reader copy manually when clipboard access is denied.
    if (status) status.textContent = 'Copy the link from the dialog.';
    window.prompt('Copy this link:', url);
  }
});
