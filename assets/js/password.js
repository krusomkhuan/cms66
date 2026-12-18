// ปุ่มรูปตา: แสดงหรือซ่อนรหัสผ่าน ถ้าปิด JavaScript ช่องรหัสผ่านยังใช้ได้ตามปกติ
(() => {
  const open = '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>';
  const icon = off => `<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${open}${off ? '<path d="M4 4l16 16"/>' : ''}</svg>`;
  document.querySelectorAll('input[type=password]').forEach(input => {
    const name = input.closest('label')?.textContent.trim() || 'รหัสผ่าน';
    const box = document.createElement('span'), btn = document.createElement('button');
    box.className = 'pw'; btn.type = 'button'; btn.className = 'eye';
    input.setAttribute('aria-label', name);
    const show = on => {
      input.type = on ? 'text' : 'password';
      btn.innerHTML = icon(on);
      btn.title = on ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน';
      btn.setAttribute('aria-label', `${btn.title}: ${name}`);
    };
    const focused = document.activeElement === input;
    input.before(box); box.append(input, btn);
    if (focused) input.focus();
    input.autocapitalize = 'none'; input.spellcheck = false;
    btn.addEventListener('click', () => show(input.type === 'password'));
    // ซ่อนกลับก่อนส่ง เพื่อไม่ให้เบราว์เซอร์จำเป็นข้อความธรรมดา
    input.form?.addEventListener('submit', () => show(false));
    show(false);
  });
})();
