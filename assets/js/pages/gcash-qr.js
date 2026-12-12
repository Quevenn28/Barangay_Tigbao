document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.getElementById('gcash-qr-dialog');
  if (!dialog) return;
  const open = () => { if (!dialog.open) dialog.showModal(); };
  document.querySelectorAll('select[name="payment_method"]').forEach(select => {
    select.addEventListener('change', () => { if (select.value === 'gcash') open(); });
  });
  document.querySelectorAll('[data-show-gcash-qr]').forEach(button => button.addEventListener('click', open));
  if (document.querySelector('[data-gcash-auto-open]')) open();
});
