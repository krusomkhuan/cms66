// ตัวแก้ไขบทความ: ทำงานบน <textarea data-editor> ถ้า JavaScript ปิดอยู่ยังพิมพ์ HTML ได้
// การกรองฝั่งนี้ช่วยให้ข้อความที่วางสะอาด ส่วนความปลอดภัยจริงอยู่ที่ clean_html() ฝั่งเซิร์ฟเวอร์
document.querySelectorAll('textarea[data-editor]').forEach(src => {
  const KEEP = new Set('H2 H3 P BR HR STRONG B EM I U S SUB SUP A UL OL LI BLOCKQUOTE PRE CODE IMG TABLE THEAD TBODY TR TH TD'.split(' '));
  const el = (t, p = {}) => Object.assign(document.createElement(t), p);
  const bar = el('div', { className: 'ed-bar' }), ed = el('div', { className: 'ed prose', contentEditable: 'true' });
  bar.setAttribute('role', 'toolbar'); bar.setAttribute('aria-label', 'จัดรูปแบบ');
  ed.setAttribute('role', 'textbox'); ed.setAttribute('aria-multiline', 'true'); ed.setAttribute('aria-label', 'เนื้อหา');
  const file = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', hidden: true });

  function scrub(html) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const walk = n => [...n.childNodes].forEach(c => {
      if (c.nodeType === 8) return c.remove();
      if (c.nodeType !== 1) return;
      if (/^(SCRIPT|STYLE|TITLE|META|LINK|TEMPLATE|IFRAME|OBJECT|SVG)$/i.test(c.tagName)) return c.remove();
      walk(c);
      let t = { H1: 'H2', H4: 'H3', H5: 'H3', H6: 'H3', DIV: 'P' }[c.tagName] || c.tagName;
      if (t === 'P' && c.querySelector('p,ul,ol,table,h2,h3,pre,blockquote')) t = '';
      if (!KEEP.has(t)) return c.replaceWith(...c.childNodes);
      if (t === 'IMG' && new URL(c.getAttribute('src') || '', location.href).origin !== location.origin) return c.remove();
      const r = doc.createElement(t);
      ({ A: ['href'], IMG: ['src', 'alt'], TD: ['colspan', 'rowspan'], TH: ['colspan', 'rowspan'], OL: ['start'] }[t] || []).forEach(a => c.hasAttribute(a) && r.setAttribute(a, c.getAttribute(a)));
      if (r.href && !/^(https?|mailto):/.test(r.href)) r.removeAttribute('href');
      r.append(...c.childNodes); c.replaceWith(r);
    });
    walk(doc.body); return doc.body.innerHTML;
  }
  const sync = () => { src.value = ed.innerText.trim() || ed.querySelector('img,table,hr') ? ed.innerHTML : ''; };
  const run = (c, v) => { ed.focus(); document.execCommand(c, false, v); sync(); src.dispatchEvent(new Event('input', { bubbles: true })); };
  const cell = () => getSelection().anchorNode?.parentElement?.closest('.ed td, .ed th') || (getSelection().anchorNode?.closest?.('.ed td, .ed th'));
  let saved; // ตำแหน่งเคอร์เซอร์ก่อนเปิดหน้าต่างเลือกไฟล์
  const keep = () => { const s = getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) saved = s.getRangeAt(0).cloneRange(); };
  const back = () => { ed.focus(); if (saved) { const s = getSelection(); s.removeAllRanges(); s.addRange(saved); } };

  // กล่องใหญ่ เช่น ตาราง ถ้าเคอร์เซอร์อยู่ในรายการหรือตาราง ให้วางต่อท้ายแทนการซ้อนข้างใน
  const block = html => {
    let n = getSelection().anchorNode;
    if (!n || !ed.contains(n) || !n.parentElement.closest('.ed li, .ed td, .ed th, .ed pre, .ed blockquote') && !/^(LI|TD|TH|PRE|BLOCKQUOTE)$/.test(n.nodeName)) return run('insertHTML', html);
    while (n.parentNode !== ed) n = n.parentNode;
    n.insertAdjacentHTML('afterend', html); changed();
  };

  const TOOLS = [
    ['ข้อความ', () => run('formatBlock', 'p')], ['หัวข้อ', () => run('formatBlock', 'h2')], ['หัวข้อย่อย', () => run('formatBlock', 'h3')],
    ['หนา', () => run('bold')], ['เอียง', () => run('italic')], ['รายการ', () => run('insertUnorderedList')], ['ลำดับ', () => run('insertOrderedList')],
    ['อ้างอิง', () => run('formatBlock', 'blockquote')], ['โค้ด', () => run('formatBlock', 'pre')],
    ['ลิงก์', () => { keep(); const u = prompt('ใส่ลิงก์ (เว้นว่างเพื่อเอาลิงก์ออก)', 'https://'); if (u === null) return; back();
      if (!u || u === 'https://') return run('unlink');
      if (!/^(https?:\/\/|mailto:)/i.test(u)) return alert('ลิงก์ต้องขึ้นต้นด้วย https://');
      if (getSelection().isCollapsed) { const a = el('a', { href: u, textContent: u }); run('insertHTML', a.outerHTML); } else run('createLink', u); }],
    ['ภาพ', () => { keep(); file.click(); }],
    ['ตาราง', () => block('<table><thead><tr><th>หัวข้อ</th><th>หัวข้อ</th></tr></thead><tbody><tr><td><br></td><td><br></td></tr></tbody></table><p><br></p>')],
    ['+ แถว', () => { const c = cell(); if (!c) return alert('คลิกในตารางก่อน'); const tr = c.closest('tr'), n = el('tr'); [...tr.cells].forEach(() => { const d = el('td'); d.append(el('br')); n.append(d); }); (tr.closest('thead') ? c.closest('table').tBodies[0] : tr)[tr.closest('thead') ? 'prepend' : 'after'](n); changed(); }],
    ['+ คอลัมน์', () => { const c = cell(); if (!c) return alert('คลิกในตารางก่อน'); const i = c.cellIndex; [...c.closest('table').rows].forEach(r => { const d = el(r.closest('thead') ? 'th' : 'td'); d.append(el('br')); r.cells[i] ? r.cells[i].after(d) : r.append(d); }); changed(); }],
    ['ล้างรูปแบบ', () => { run('removeFormat'); run('formatBlock', 'p'); }], ['เลิกทำ', () => run('undo')], ['ทำซ้ำ', () => run('redo')],
  ];
  const changed = () => { sync(); src.dispatchEvent(new Event('input', { bubbles: true })); };
  TOOLS.forEach(([l, f]) => { const b = el('button', { type: 'button', textContent: l }); b.onmousedown = e => e.preventDefault(); b.onclick = f; bar.append(b); });

  file.onchange = async () => {
    const f = file.files[0]; file.value = ''; if (!f) return;
    const alt = prompt('คำอธิบายภาพ สำหรับผู้ที่มองไม่เห็นภาพ', ''); if (alt === null) return;
    const d = new FormData(); d.append('csrf', src.form.csrf.value); d.append('file', f); d.append('alt', alt);
    ed.setAttribute('aria-busy', 'true');
    try {
      const r = await fetch(src.dataset.upload, { method: 'POST', body: d }), j = await r.json();
      if (!r.ok) throw Error(j.error);
      back(); run('insertHTML', el('img', { src: j.url, alt }).outerHTML + '<p><br></p>');
    } catch (x) { alert(x instanceof SyntaxError ? 'อัปโหลดไม่สำเร็จ อาจหมดเวลาเข้าสู่ระบบ ให้เปิดหน้าเข้าสู่ระบบในแท็บใหม่แล้วลองอีกครั้ง' : x.message || 'อัปโหลดไม่สำเร็จ'); }
    ed.removeAttribute('aria-busy');
  };
  ed.addEventListener('paste', e => {
    const h = e.clipboardData.getData('text/html'); if (!h) return;
    e.preventDefault(); run('insertHTML', scrub(h));
  });
  ed.addEventListener('drop', e => e.preventDefault());
  ed.addEventListener('input', sync);
  ed.addEventListener('keydown', e => { // Enter ใน code ขึ้นบรรทัดใหม่แทนการแยกกล่อง
    if (e.key === 'Enter' && !e.shiftKey && getSelection().anchorNode?.parentElement?.closest('pre')) { e.preventDefault(); run('insertText', '\n'); }
  });
  ed.innerHTML = scrub(src.value) || '<p><br></p>';
  document.execCommand('defaultParagraphSeparator', false, 'p');
  src.before(bar, ed, file); src.hidden = true;
  src.form.addEventListener('submit', sync);
});

// แสดงเฉพาะช่องที่เกี่ยวกับชนิดสื่อ
const type = document.querySelector('select[name=type]');
if (type) {
  const show = () => document.querySelectorAll('[data-for]').forEach(x => x.hidden = !x.dataset.for.split(' ').includes(type.value));
  type.onchange = show; show();
}
