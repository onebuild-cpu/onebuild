(function () {
  const wrap = document.getElementById('obWaFloat');
  const toggleBtn = document.getElementById('obWaToggle');
  const form = document.getElementById('obWaForm');
  const nameInput = document.getElementById('obWaName');
  const msgInput = document.getElementById('obWaMsg');

  if (!wrap || !toggleBtn) return;

  const waNumber = (wrap.getAttribute('data-wa-number') || '').replace(/\D+/g, '');
  const defaultMsg = wrap.getAttribute('data-wa-message') || 'Halo Admin, saya ingin konsultasi.';

  function setOpen(isOpen) {
    wrap.classList.toggle('open', isOpen);
    toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (isOpen && msgInput) {
      msgInput.focus();
    }
  }

  toggleBtn.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(!wrap.classList.contains('open'));
  });

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!waNumber) return;
      const sender = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : '';
      const note = (msgInput && msgInput.value.trim()) ? msgInput.value.trim() : defaultMsg;
      const fullText = sender ? `Halo Admin, saya ${sender}. ${note}` : note;
      window.open(`https://wa.me/${waNumber}?text=${encodeURIComponent(fullText)}`, '_blank', 'noopener,noreferrer');
    });
  }

  document.addEventListener('click', function (e) {
    if (wrap.classList.contains('open') && !wrap.contains(e.target)) {
      setOpen(false);
    }
  });
})();