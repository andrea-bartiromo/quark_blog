<script>
document.querySelectorAll('[data-dialog-open]').forEach((opener) => {
  const dialog = document.getElementById(opener.dataset.dialogOpen);
  const receipt = dialog.querySelector('[data-dialog-receipt]');
  let acknowledged = false;
  let jumping = false;

  function open() {
    if (dialog.open) return;
    dialog.showModal();
    dialog.querySelector('[data-dialog-heading]')?.focus();

    if (receipt && !acknowledged) {
      acknowledged = true;
      fetch(receipt.dataset.dialogReceipt, {
        method: 'POST',
        body: new FormData(receipt),
        keepalive: true
      }).then((response) => {
        if (!response.ok) acknowledged = false;
      }).catch(() => { acknowledged = false; });
    }
  }

  opener.addEventListener('click', open);
  dialog.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab') return;
    const controls = [...dialog.querySelectorAll('a[href], button, input, select, textarea')]
      .filter((element) => element.tabIndex >= 0 && !element.disabled && element.getClientRects().length);
    const first = controls[0];
    const last = controls.at(-1);
    const active = document.activeElement;
    if (event.shiftKey && (active === first || active.hasAttribute('data-dialog-heading'))) {
      event.preventDefault();
      last?.focus();
    } else if (!event.shiftKey && active === last) {
      event.preventDefault();
      first?.focus();
    }
  });
  dialog.addEventListener('close', () => {
    if (!jumping) opener.focus();
    jumping = false;
  });
  dialog.querySelectorAll('[data-dialog-jump]').forEach((link) => {
    link.addEventListener('click', () => {
      const current = new URL(window.location.href);
      const destination = new URL(link.href);
      if (destination.pathname !== current.pathname || destination.search !== current.search || !destination.hash) return;
      jumping = true;
      dialog.close();
      if (destination.hash === current.hash) window.dispatchEvent(new HashChangeEvent('hashchange'));
    });
  });
  dialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => dialog.close());
  });
  if (opener.hasAttribute('data-dialog-auto')) open();
});
</script>
