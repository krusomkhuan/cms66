// โหลด YouTube หลังผู้ชมกดเล่นเท่านั้น
document.querySelectorAll('[data-video]').forEach(box => box.querySelector('a').addEventListener('click', e => {
  if (e.ctrlKey || e.metaKey || e.shiftKey) return;
  e.preventDefault();
  const f = document.createElement('iframe');
  f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(box.dataset.video) + '?autoplay=1';
  f.title = document.querySelector('h1').textContent; f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true;
  box.replaceChildren(f); f.focus();
}));

// เมนูมือถือเลื่อนข้างได้: เลื่อนให้เห็นหน้าปัจจุบัน
const now = document.querySelector('.top nav [aria-current]');
if (now) now.parentNode.scrollLeft = now.offsetLeft - now.parentNode.offsetLeft - 40;

// ดูภาพในอัลบั้มแบบเต็มจอ ถ้าปิด JavaScript ลิงก์จะเปิดไฟล์ภาพตามปกติ
const shots = [...document.querySelectorAll('[data-photo]')];
if (shots.length) {
  const make = (t, p) => Object.assign(document.createElement(t), p);
  const view = make('dialog', { className: 'viewer', ariaLabel: 'ดูภาพ' }), img = make('img'), cap = make('p'), count = make('span'), top = make('div'), bottom = make('div');
  const button = (text, f) => { const b = make('button', { type: 'button', className: 'btn line', textContent: text }); b.addEventListener('click', f); return b; };
  let at = 0;
  const show = i => {
    at = (i + shots.length) % shots.length;
    img.src = shots[at].href; img.alt = shots[at].firstElementChild.alt; cap.textContent = shots[at].dataset.photo; count.textContent = `${at + 1} / ${shots.length}`;
  };
  top.append(count, button('ปิด', () => view.close()));
  if (shots.length > 1) bottom.append(button('ก่อนหน้า', () => show(at - 1)), cap, button('ถัดไป', () => show(at + 1))); else bottom.append(cap);
  view.append(top, img, bottom); document.body.append(view);
  view.addEventListener('keydown', e => { if (e.key === 'ArrowRight') show(at + 1); if (e.key === 'ArrowLeft') show(at - 1); });
  view.addEventListener('close', () => shots[at].focus());
  shots.forEach((a, i) => a.addEventListener('click', e => { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); show(i); view.showModal(); }));
}

// หน้าติดตั้งเป็นแอป: แสดงปุ่มเฉพาะเบราว์เซอร์ที่สั่งติดตั้งได้ เบราว์เซอร์อื่นใช้ขั้นตอนในหน้า
const appBtn = document.querySelector('[data-app-install]');
if (appBtn) {
  const note = document.querySelector('[data-app-note]');
  let ask = null;
  const done = () => { appBtn.hidden = true; note.textContent = 'ติดตั้งแล้ว เปิดได้จากไอคอนบนหน้าจอหลัก'; };
  if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) done();
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); ask = e; appBtn.hidden = false; note.textContent = 'โทรศัพท์หรือคอมพิวเตอร์เครื่องนี้ติดตั้งได้ทันที'; });
  addEventListener('appinstalled', done);
  appBtn.addEventListener('click', async () => {
    if (!ask) return;
    const e = ask; ask = null; appBtn.hidden = true;
    e.prompt(); await e.userChoice;
    if (!note.textContent.startsWith('ติดตั้งแล้ว')) note.textContent = 'ถ้ายังไม่ได้ติดตั้ง ทำตามขั้นตอนด้านล่างได้';
  });
}

// ถูกใจโดยไม่โหลดหน้าใหม่ ถ้าปิด JavaScript ฟอร์มจะส่งตามปกติ
document.querySelectorAll('[data-like]').forEach(form => form.addEventListener('submit', async e => {
  e.preventDefault();
  const b = form.querySelector('button');
  if (b.disabled) return;
  b.disabled = true;
  try {
    const r = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' } });
    const d = await r.json();
    if (!r.ok) throw new Error(d.error);
    b.setAttribute('aria-pressed', d.liked); b.querySelector('span').textContent = d.likes;
  } catch (x) { alert('กดถูกใจไม่สำเร็จ กรุณาลองใหม่ภายหลัง'); }
  b.disabled = false;
}));
