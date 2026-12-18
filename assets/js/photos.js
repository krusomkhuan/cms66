// อัปโหลดทีละภาพ จึงเลือกภาพจากมือถือจำนวนมากได้โดยไม่ชนขนาดสูงสุดต่อครั้งของเซิร์ฟเวอร์
const adder = document.getElementById('photos'), note = adder.querySelector('[role=status]'), box = adder.elements;
let albumDirty = false;
document.getElementById('album').addEventListener('input', () => albumDirty = true);
adder.addEventListener('submit', async e => {
  e.preventDefault(); e.stopImmediatePropagation();
  note.hidden = false;
  if (albumDirty) { note.textContent = 'ข้อมูลอัลบั้มด้านบนยังไม่ได้บันทึก กรุณากดบันทึกก่อน แล้วเลือกภาพอีกครั้ง'; return; }
  const files = [...box['files[]'].files], bad = [], btn = adder.querySelector('button'); let ok = 0;
  btn.disabled = true; dirty = true;
  for (const [i, f] of files.entries()) {
    note.textContent = `กำลังอัปโหลดภาพที่ ${i + 1} จาก ${files.length}`;
    const d = new FormData(); d.append('csrf', box.csrf.value); d.append('id', box.id.value); d.append('json', '1'); d.append('files[]', f);
    if (box.consent_new?.checked) d.append('consent_new', '1');
    try {
      const r = await fetch('albums_photos.php', { method: 'POST', body: d }), j = await r.json();
      if (!r.ok) throw Error(j.error); ok++;
    } catch (x) { bad.push(`${f.name}: ${x instanceof SyntaxError || x instanceof TypeError ? 'ส่งไม่สำเร็จ ตรวจอินเทอร์เน็ตหรือเข้าสู่ระบบใหม่' : x.message}`); }
  }
  dirty = false;
  if (!bad.length) return location.reload();
  btn.disabled = false;
  note.textContent = `เพิ่มแล้ว ${ok} ภาพ ไม่สำเร็จ ${bad.length} ภาพ · ${bad.join(' · ')}${ok ? ' · รีเฟรชหน้าเพื่อดูภาพที่เพิ่ม' : ''}`;
}, true);
