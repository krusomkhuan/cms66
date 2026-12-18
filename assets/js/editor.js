// ตัวแก้ไขบทความ: ทำงานบน <textarea data-editor> ถ้า JavaScript ปิดอยู่ยังพิมพ์ HTML ได้
// การกรองฝั่งนี้ช่วยให้ข้อความที่วางสะอาด ส่วนความปลอดภัยจริงอยู่ที่ clean_html() ฝั่งเซิร์ฟเวอร์
document.querySelectorAll('textarea[data-editor]').forEach(src => {
  const KEEP = new Set('H2 H3 P BR HR STRONG B EM I U S SUB SUP A UL OL LI BLOCKQUOTE PRE CODE IMG TABLE THEAD TBODY TR TH TD'.split(' '));
  const el = (t, p = {}) => Object.assign(document.createElement(t), p);
  const ed = el('div', { className: 'ed prose', contentEditable: 'true' });
  ed.setAttribute('role', 'textbox'); ed.setAttribute('aria-multiline', 'true'); ed.setAttribute('aria-label', 'เนื้อหา');

  function scrub(html) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const walk = n => [...n.childNodes].forEach(c => {
      if (c.nodeType === 8) return c.remove();
      if (c.nodeType !== 1) return;
      if (/^(SCRIPT|STYLE|TITLE|META|LINK|TEMPLATE|IFRAME|OBJECT|SVG)$/i.test(c.tagName)) return c.remove();
      if (c.tagName === 'PRE') c.querySelectorAll('br').forEach(b => b.replaceWith('\n'));
      walk(c);
      let t = { H1: 'H2', H4: 'H3', H5: 'H3', H6: 'H3', DIV: 'P', STRIKE: 'S', DEL: 'S' }[c.tagName] || c.tagName;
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

  // ---------- ตำแหน่งเคอร์เซอร์ ----------
  const range = () => { const s = getSelection(); return s.rangeCount && ed.contains(s.getRangeAt(0).commonAncestorContainer) ? s.getRangeAt(0) : null; };
  const pick = r => { const s = getSelection(); s.removeAllRanges(); s.addRange(r); };
  const caret = (n, end) => { const r = document.createRange(); r.selectNodeContents(n); r.collapse(!end); pick(r); };
  const up = sel => { const r = range(); if (!r) return null; const n = r.startContainer, x = (n.nodeType === 1 ? n : n.parentElement).closest(sel); return x && x !== ed && ed.contains(x) ? x : null; };
  let saved = null; // จำตำแหน่งไว้ระหว่างเปิดหน้าต่าง
  const keep = () => { const r = range(); if (r) saved = r.cloneRange(); };
  const back = () => { ed.focus(); if (saved && ed.contains(saved.startContainer)) pick(saved); else caret(ed, true); };
  const blank = () => { const p = el('p'); p.append(el('br')); return p; };

  // ---------- ประวัติเลิกทำ: เก็บเอง เพราะการแก้ตารางโดยตรงไม่อยู่ในประวัติของเบราว์เซอร์ ----------
  const spot = () => {
    const r = range(); if (!r) return null;
    const path = (n, o) => { const p = [o]; for (; n !== ed; n = n.parentNode) p.unshift([...n.parentNode.childNodes].indexOf(n)); return p; };
    return [path(r.startContainer, r.startOffset), path(r.endContainer, r.endOffset)];
  };
  const goTo = at => {
    if (!at) return caret(ed, true);
    const find = p => { let n = ed; for (const i of p.slice(0, -1)) n = n.childNodes[i] || n; return [n, Math.min(p.at(-1), n.nodeType === 3 ? n.length : n.childNodes.length)]; };
    const r = document.createRange(); r.setStart(...find(at[0])); r.setEnd(...find(at[1])); pick(r);
  };
  let past = [], next = [], timer = 0;
  const snap = () => {
    clearTimeout(timer);
    const h = ed.innerHTML, last = past.at(-1);
    if (last?.h === h) { last.at = spot() || last.at; return; }
    past.push({ h, at: spot() }); next = [];
    if (past.length > 120) past.shift();
  };
  const jump = (from, to, least) => {
    if (from.length < least) return;
    to.push(from.pop());
    const now = past.at(-1); ed.innerHTML = now.h; ed.focus(); goTo(now.at); push();
  };
  const undo = () => { snap(); jump(past, next, 2); }, redo = () => { snap(); jump(next, past, 1); };

  // ---------- บันทึกลง textarea ----------
  const bar = el('div', { className: 'ed-bar' }), wrap = el('div', { className: 'ed-wrap' }), top = el('div', { className: 'ed-top' });
  const menu = el('div', { className: 'ed-menu', hidden: true }), tips = el('div', { className: 'ed-tips', hidden: true }), foot = el('div', { className: 'ed-foot' }), count = el('span'), note = el('span');
  bar.setAttribute('role', 'toolbar'); bar.setAttribute('aria-label', 'เครื่องมือเขียนเนื้อหา'); note.setAttribute('role', 'status'); foot.append(count, note);
  const say = t => { note.textContent = t; clearTimeout(say.t); say.t = setTimeout(() => { note.textContent = ''; }, 5000); };
  const BOX = /^(UL|OL|TABLE|PRE|BLOCKQUOTE|H2|H3|HR|P)$/;
  const tidy = () => {
    [...ed.childNodes].forEach(n => { // ข้อความหรือกล่องที่หลุดไปอยู่ผิดที่
      if (n.nodeType === 3 && n.data.trim()) { const p = el('p'); n.replaceWith(p); p.append(n); }
      if (n.nodeName !== 'P') return;
      const inner = [...n.children].filter(c => BOX.test(c.nodeName)); if (!inner.length) return;
      n.after(...inner); if (!n.textContent.trim() && !n.querySelector('img')) n.remove();
    });
    if (!ed.lastElementChild || /^(TABLE|PRE|BLOCKQUOTE|HR)$/.test(ed.lastElementChild.nodeName)) ed.append(blank());
  };
  const tally = () => {
    const n = ed.innerText.trim().replace(/\s+/g, ' ').length;
    count.textContent = n ? `${n.toLocaleString('th-TH')} ตัวอักษร · อ่านประมาณ ${Math.max(1, Math.round(n / 900))} นาที` : 'ยังไม่มีเนื้อหา';
  };
  const push = () => {
    src.value = ed.innerText.trim() || ed.querySelector('img,table,hr') ? ed.innerHTML.replace(/<(\/?)strike>/g, '<$1s>').replace(/\n+<\/pre>/g, '</pre>').replace(/(<p>(<br>|\s)*<\/p>\s*)+$/, '') : '';
    tally(); src.dispatchEvent(new Event('input', { bubbles: true })); state();
  };
  const changed = () => { const at = range()?.cloneRange(); tidy(); if (at && ed.contains(at.startContainer)) pick(at); snap(); push(); };
  const act = f => { ed.focus(); if (!range()) caret(ed, true); snap(); if (f() !== false) changed(); };
  const cmd = (c, v) => {
    // ยังไม่ได้เลือกข้อความ: ตั้งรูปแบบไว้สำหรับตัวที่จะพิมพ์ต่อ ถ้าขยับเคอร์เซอร์เบราว์เซอร์จะลืมค่านี้
    if (/^(bold|italic|underline|strikeThrough)$/.test(c) && range()?.collapsed) { document.execCommand(c); return state(); }
    act(() => { document.execCommand(c, false, v); });
  };

  // ---------- รูปแบบย่อหน้า ----------
  const kind = () => ({ H2: 'h2', H3: 'h3', PRE: 'pre', BLOCKQUOTE: 'blockquote' }[up('h2,h3,pre,blockquote')?.nodeName] || 'p');
  const rename = (n, t) => { const x = el(t); x.append(...n.childNodes); n.replaceWith(x); return x; };
  const split = n => { // แตกกล่องเดิมเป็นย่อหน้าก่อนเปลี่ยนรูปแบบ
    if (n.nodeName === 'PRE') {
      const c = n.textContent.replace(/\n+$/, '').split('\n').map(t => { const p = el('p'); p.append(t || el('br')); return p; });
      n.replaceWith(...c); return c;
    }
    if (n.nodeName !== 'BLOCKQUOTE') return [n];
    if (![...n.children].some(c => BOX.test(c.nodeName))) return [rename(n, 'p')];
    const c = [...n.children]; n.replaceWith(...c); return c;
  };
  const setBlock = to => act(() => {
    const r = range(), hold = [r.startContainer, r.startOffset, r.endContainer, r.endOffset];
    const list = [...ed.children].filter(n => r.intersectsNode(n) && /^(P|H2|H3|PRE|BLOCKQUOTE)$/.test(n.nodeName));
    if (!list.length) { say('รูปแบบนี้ใช้กับย่อหน้าปกติ ไม่ใช่ในรายการหรือตาราง'); state(); return false; }
    if (list.length === 1 && kind() === to) return false;
    const lines = list.flatMap(split); let made;
    if (to === 'pre') {
      const x = el('pre'), t = lines.map(n => n.innerText.replace(/\n+$/, '')).join('\n');
      x.append(t || el('br')); lines[0].before(x); lines.forEach(n => n.remove()); made = [x];
    } else if (to === 'blockquote') {
      const x = el('blockquote'); lines[0].before(x); x.append(...lines); [...x.children].forEach(n => /^H[23]$/.test(n.nodeName) && rename(n, 'p')); made = [x];
    } else made = lines.map(n => /^(P|H2|H3)$/.test(n.nodeName) ? rename(n, to) : n);
    const n = document.createRange(), ok = x => x !== ed && ed.contains(x);
    if (ok(hold[0]) && ok(hold[2])) { n.setStart(hold[0], hold[1]); n.setEnd(hold[2], hold[3]); pick(n); }
    else if (made.length === 1) caret(made[0], true);
    else { n.setStart(made[0], 0); n.setEnd(made.at(-1), made.at(-1).childNodes.length); pick(n); }
  });

  // วางกล่องใหม่ต่อจากย่อหน้าปัจจุบันเสมอ จึงไม่ซ้อนในรายการหรือตาราง
  const put = (html, inside) => act(() => {
    const r = range(); let at = r.endContainer;
    if (at === ed) at = ed.children[Math.max(0, r.endOffset - 1)] || ed.lastElementChild; else while (at.parentNode !== ed) at = at.parentNode;
    const add = [...el('template', { innerHTML: html }).content.children];
    at.after(...add);
    if (at.nodeName === 'P' && !at.textContent.trim() && !at.querySelector('img')) at.remove();
    const end = add.at(-1); if (!end.nextElementSibling) end.after(blank());
    const aim = inside && add.map(x => x.matches(inside) ? x : x.querySelector(inside)).find(Boolean);
    if (aim) { const s = document.createRange(); s.selectNodeContents(aim); pick(s); } else caret(end.nextElementSibling);
    (aim || end).scrollIntoView({ block: 'nearest' });
  });

  // ---------- ตาราง ----------
  const cell = () => up('td,th');
  const table = (r, c) => `<table><thead><tr>${'<th>หัวข้อ</th>'.repeat(c)}</tr></thead><tbody>${`<tr>${'<td><br></td>'.repeat(c)}</tr>`.repeat(r - 1)}</tbody></table>`;
  const make = t => { const d = el(t); d.append(el('br')); return d; };
  const drop = n => { const a = n.nextElementSibling || n.previousElementSibling; n.remove(); if (a) caret(a); else { ed.append(blank()); caret(ed.lastElementChild); } };
  const addRow = () => {
    const c = cell(), tr = c.closest('tr'), n = el('tr'), i = c.cellIndex; [...tr.cells].forEach(() => n.append(make('td')));
    if (tr.closest('thead')) { const t = c.closest('table'); (t.tBodies[0] || t.appendChild(el('tbody'))).prepend(n); } else tr.after(n);
    caret(n.cells[i]);
  };
  const TABLE = [
    ['เพิ่มแถว', addRow],
    ['เพิ่มคอลัมน์', () => { const c = cell(), i = c.cellIndex; [...c.closest('table').rows].forEach(r => { const d = make(r.closest('thead') ? 'th' : 'td'); r.cells[i] ? r.cells[i].after(d) : r.append(d); }); caret(c.nextElementSibling); }],
    ['ลบแถว', () => { const c = cell(), t = c.closest('table'), i = c.cellIndex, k = c.closest('tr').rowIndex; if (t.rows.length < 2) return drop(t); t.rows[k].remove(); const to = t.rows[Math.min(k, t.rows.length - 1)]; caret(to.cells[i] || to.cells[0]); }],
    ['ลบคอลัมน์', () => { const c = cell(), t = c.closest('table'), i = c.cellIndex, tr = c.closest('tr'); if (tr.cells.length < 2) return drop(t); [...t.rows].forEach(r => r.cells[i]?.remove()); caret(tr.cells[Math.min(i, tr.cells.length - 1)]); }],
    ['ลบตาราง', () => drop(cell().closest('table'))],
  ];

  // ---------- หน้าต่างกรอกข้อมูล (อยู่นอกฟอร์มหลัก) ----------
  function ask(title, fields, label, save, extra) {
    const d = el('dialog', { className: 'ed-dialog' }), f = el('form', { className: 'form', noValidate: true }), err = el('p', { className: 'alert bad', hidden: true }), box = {}; let done = false;
    const shutBy = then => { done = true; d.close(); back(); then(); };
    err.setAttribute('role', 'alert'); d.setAttribute('aria-label', title); f.append(el('h2', { textContent: title }), err);
    fields.forEach(([k, text, p, hint]) => { const l = el('label', { textContent: text }); box[k] = el('input', { className: 'field', ...p }); l.append(box[k]); if (hint) l.append(el('small', { textContent: hint })); f.append(l); });
    const go = el('button', { className: 'btn', textContent: label }), no = el('button', { type: 'button', className: 'btn line', textContent: 'ยกเลิก' }), r = el('div', { className: 'row' });
    no.onclick = () => d.close(); r.append(go, no); f.append(r);
    if (extra) { const b = el('button', { type: 'button', className: 'btn line', textContent: extra[0] }); b.onclick = () => shutBy(extra[1]); r.append(b); }
    f.onsubmit = async e => {
      e.preventDefault(); go.disabled = true; err.hidden = true;
      try { const then = await save(box); if (d.open) shutBy(then); } catch (x) { err.textContent = x.message; err.hidden = false; }
      go.disabled = false;
    };
    d.addEventListener('close', () => { d.remove(); if (!done) back(); });
    d.append(f); document.body.append(d); d.showModal(); return box;
  }
  const link = () => {
    if (!range()) back(); keep();
    const a = up('a'), text = a ? a.textContent : saved.toString();
    ask(a ? 'แก้ไขลิงก์' : 'ใส่ลิงก์', [['url', 'ที่อยู่ลิงก์', { value: a ? a.getAttribute('href') || '' : '', placeholder: 'https://', inputMode: 'url' }], ['text', 'ข้อความที่แสดง', { value: text }, 'เว้นว่างเพื่อแสดงที่อยู่ลิงก์']], a ? 'บันทึก' : 'ใส่ลิงก์', b => {
      let u = b.url.value.trim(); if (/^[\w-]+(\.[\w-]+)+([/?#]|$)/.test(u)) u = 'https://' + u;
      if (!/^(https?:\/\/[^\s/]+|mailto:\S+@)/i.test(u)) throw Error('ลิงก์ต้องขึ้นต้นด้วย https:// เช่น https://krusomkhuan.com');
      const t = b.text.value.trim() || u;
      return () => act(() => {
        if (a) { a.href = u; if (a.textContent !== t) a.textContent = t; return caret(a, true); }
        const r = range();
        if (!r.collapsed && t === text.trim()) { document.execCommand('createLink', false, u); return; }
        const n = el('a', { href: u, textContent: t }), s = document.createTextNode('\u00a0'); r.deleteContents(); r.insertNode(n); n.after(s); caret(s, true);
      });
    }, a && ['เอาลิงก์ออก', () => act(() => { const t = [...a.childNodes]; a.replaceWith(...t); if (t.length) caret(t.at(-1), true); })]);
  };
  const send = async (f, alt) => {
    const d = new FormData(); d.append('csrf', src.form.csrf.value); d.append('file', f); d.append('alt', alt); let r, j;
    try { r = await fetch(src.dataset.upload, { method: 'POST', body: d }); } catch { throw Error('ติดต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตแล้วลองใหม่'); }
    try { j = await r.json(); } catch { throw Error('อัปโหลดไม่สำเร็จ อาจหมดเวลาเข้าสู่ระบบ ให้เปิดหน้าเข้าสู่ระบบในแท็บใหม่แล้วลองอีกครั้ง'); }
    if (!r.ok) throw Error(j.error || 'อัปโหลดไม่สำเร็จ'); return j.url;
  };
  const ALT = 'อ่านให้ผู้ที่มองไม่เห็นภาพฟัง';
  const image = given => {
    if (!range()) back(); keep();
    const b = ask('แทรกภาพ', [...(given ? [] : [['file', 'ไฟล์ภาพ', { type: 'file', accept: 'image/jpeg,image/png,image/webp' }, 'JPG, PNG หรือ WebP ไม่เกิน 20 MB']]), ['alt', 'ในภาพมีอะไร', { maxLength: 200 }, ALT], ['cap', 'คำบรรยายใต้ภาพ (ไม่ใส่ก็ได้)', { maxLength: 200 }]], 'แทรกภาพ', async x => {
      const f = given || x.file.files[0]; if (!f) throw Error('เลือกไฟล์ภาพก่อน');
      const alt = x.alt.value.trim(), cap = x.cap.value.trim(), p = el('p'), c = el('p'); p.append(el('img', { src: await send(f, alt), alt })); c.append(el('em', { textContent: cap }));
      return () => put(p.outerHTML + (cap ? c.outerHTML : ''));
    });
    if (given) b.alt.focus();
  };
  let img = null; // ภาพที่คลิกเลือกอยู่
  const IMAGE = [
    ['แก้คำอธิบายภาพ', () => { const i = img; keep(); ask('คำอธิบายภาพ', [['alt', 'ในภาพมีอะไร', { value: i.alt, maxLength: 200 }, ALT]], 'บันทึก', x => () => act(() => { i.alt = x.alt.value.trim(); })); return false; }],
    ['เอาภาพออก', () => { const p = img.closest('p'); img.remove(); img = null; if (p && !p.textContent.trim() && !p.querySelector('img')) drop(p); }],
  ];

  // ---------- แถบเครื่องมือ ----------
  const svg = d => `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
  const I = {
    ul: '<path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
    ol: '<path d="M10 6h11M10 12h11M10 18h11M3.5 4.5 5 4v5M3.5 15.5c0-2 3-2 3 0 0 1.5-3 2-3 4h3"/>',
    link: '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.700 1.700M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.700-1.700"/>',
    image: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 18 5-5 3.5 3.5L16 13l5 5"/>',
    table: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M10 4v16"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    clear: '<path d="M5 5h13M11.5 5 9 19M14 14l6 6M20 14l-6 6"/>',
    undo: '<path d="M8 5 4 9l4 4M4 9h10a5.5 5.5 0 0 1 0 11h-3"/>',
    redo: '<path d="m16 5 4 4-4 4M20 9H10a5.5 5.5 0 0 0 0 11h3"/>',
    full: '<path d="M9 4H4v5M15 4h5v5M9 20H4v-5M15 20h5v-5"/>',
  };
  const still = b => { b.type = 'button'; b.onmousedown = e => e.preventDefault(); return b; }; // ไม่ให้เคอร์เซอร์หลุดจากเนื้อหา
  const group = (...b) => { const g = el('span', { className: 'ed-group' }); g.append(...b); return g; };
  const button = (html, name, f, hint) => { const b = still(el('button', { innerHTML: html, title: name + (hint ? ` (${hint})` : '') })); b.setAttribute('aria-label', name); b.onclick = () => { if (!b.hasAttribute('aria-expanded')) shut(); f(b); }; return b; };
  let opener = null;
  const shut = () => { menu.hidden = true; opener?.setAttribute('aria-expanded', 'false'); opener = null; };
  const open = (b, fill) => {
    if (opener === b) return shut();
    shut(); opener = b; b.setAttribute('aria-expanded', 'true'); menu.replaceChildren(...fill()); menu.hidden = false;
    menu.style.left = Math.max(0, Math.min(b.offsetLeft - bar.scrollLeft, top.clientWidth - menu.offsetWidth - 4)) + 'px'; menu.style.top = b.offsetTop + b.offsetHeight + 4 + 'px';
  };
  const sizes = () => {
    const t = el('p', { textContent: 'เลือกขนาดตาราง' }), g = el('div', { className: 'ed-grid' }), all = [];
    for (let r = 1; r <= 5; r++) for (let c = 1; c <= 5; c++) {
      const b = still(el('button')); all.push(b); b.setAttribute('aria-label', `${r + 1} แถว ${c} คอลัมน์`);
      b.onmouseenter = b.onfocus = () => { all.forEach((x, i) => x.classList.toggle('on', Math.floor(i / 5) < r && i % 5 < c)); t.textContent = `${r + 1} แถว (รวมหัวตาราง) ${c} คอลัมน์`; };
      b.onclick = () => { shut(); put(table(r + 1, c), 'th'); }; g.append(b);
    }
    return [t, g];
  };
  const READY = [
    ['ขั้นตอน', 'หัวข้อและรายการ 1 2 3', '<h2>ขั้นตอน</h2><ol><li>ขั้นแรก</li><li>ขั้นต่อไป</li><li>ขั้นสุดท้าย</li></ol>', 'li'],
    ['ตารางเปรียบเทียบ', '3 คอลัมน์ พร้อมหัวตาราง', '<table><thead><tr><th>เรื่องที่เทียบ</th><th>แบบที่ 1</th><th>แบบที่ 2</th></tr></thead><tbody><tr><td>ข้อดี</td><td><br></td><td><br></td></tr><tr><td>ข้อจำกัด</td><td><br></td><td><br></td></tr></tbody></table>', 'th'],
    ['ตัวอย่างคำสั่งหรือโค้ด', 'ข้อความนำและกล่องสีเข้ม', '<p>ตัวอย่าง</p><pre>พิมพ์คำสั่งหรือโค้ดที่นี่</pre>', 'pre'],
    ['ถามและตอบ', 'คำถามเป็นหัวข้อย่อย ตามด้วยคำตอบ', '<h3>คำถาม</h3><p>คำตอบ</p>', 'h3'],
    ['กิจกรรมลองทำ', 'เป้าหมายและสิ่งที่ผู้เรียนต้องทำ', '<h2>ลองทำ</h2><p>เป้าหมายของกิจกรรม</p><ol><li>สิ่งที่ต้องทำ</li><li>สิ่งที่ต้องส่ง</li></ol>', 'p'],
    ['ข้อควรจำ', 'กล่องเน้นข้อความสำคัญ', '<blockquote><p><strong>ข้อควรจำ:</strong> พิมพ์ข้อความที่นี่</p></blockquote>', 'p'],
    ['เส้นคั่น', 'แบ่งเนื้อหาเป็นช่วง', '<hr>'],
  ];
  const ready = () => READY.map(([title, desc, html, aim]) => { const b = still(el('button', { className: 'ed-item' })); b.append(el('b', { textContent: title }), el('span', { textContent: desc })); b.onclick = () => { shut(); put(html, aim); }; return b; });

  const style = el('select'); style.setAttribute('aria-label', 'รูปแบบย่อหน้า');
  [['p', 'ข้อความ'], ['h2', 'หัวข้อ'], ['h3', 'หัวข้อย่อย'], ['blockquote', 'กล่องเน้น'], ['pre', 'กล่องโค้ด']].forEach(([v, l]) => style.append(new Option(l, v)));
  style.onmousedown = style.onfocus = () => { keep(); shut(); };
  style.onchange = () => { const v = style.value; back(); setBlock(v); };
  const toggles = {
    bold: button('<b>B</b>', 'ตัวหนา', () => cmd('bold'), 'Ctrl+B'), italic: button('<i>I</i>', 'ตัวเอียง', () => cmd('italic'), 'Ctrl+I'),
    underline: button('<u>U</u>', 'ขีดเส้นใต้', () => cmd('underline'), 'Ctrl+U'), strikeThrough: button('<s>S</s>', 'ขีดฆ่า', () => cmd('strikeThrough')),
    insertUnorderedList: button(svg(I.ul), 'รายการ', () => cmd('insertUnorderedList')), insertOrderedList: button(svg(I.ol), 'รายการลำดับเลข', () => cmd('insertOrderedList')),
  };
  const full = on => { const v = wrap.classList.toggle('full', on); document.documentElement.style.overflow = v ? 'hidden' : ''; fullBtn.setAttribute('aria-pressed', v); ed.focus(); };
  const linkBtn = button(svg(I.link), 'ใส่ลิงก์', link, 'Ctrl+K'), imageBtn = button(svg(I.image), 'แทรกภาพ', () => image());
  const tableBtn = button(svg(I.table), 'แทรกตาราง', b => open(b, sizes)), readyBtn = button(svg(I.plus) + '<span>แบบสำเร็จ</span>', 'แทรกแบบสำเร็จ', b => open(b, ready));
  const clearBtn = button(svg(I.clear), 'ล้างรูปแบบตัวอักษร', () => cmd('removeFormat')), undoBtn = button(svg(I.undo), 'เลิกทำ', undo, 'Ctrl+Z'), redoBtn = button(svg(I.redo), 'ทำซ้ำ', redo, 'Ctrl+Y'), fullBtn = button(svg(I.full), 'เขียนเต็มจอ', () => full(), 'กด Esc เพื่อออก');
  [tableBtn, readyBtn].forEach(b => b.setAttribute('aria-expanded', 'false')); undoBtn.disabled = redoBtn.disabled = true;
  bar.append(group(style), group(toggles.bold, toggles.italic, toggles.underline, toggles.strikeThrough, clearBtn), group(toggles.insertUnorderedList, toggles.insertOrderedList), group(linkBtn, imageBtn, tableBtn, readyBtn), group(undoBtn, redoBtn, fullBtn));

  // แสดงว่าเคอร์เซอร์อยู่ในอะไร และแสดงเครื่องมือของตารางหรือภาพเมื่อใช้ได้เท่านั้น
  let shown = '';
  function state() {
    if (img && !img.isConnected) img = null;
    undoBtn.disabled = past.length < 2 && past[0]?.h === ed.innerHTML; redoBtn.disabled = !next.length;
    if (!range()) return;
    for (const k in toggles) toggles[k].setAttribute('aria-pressed', document.queryCommandState(k));
    linkBtn.setAttribute('aria-pressed', !!up('a')); style.value = kind();
    const want = img ? 'ภาพ' : cell() ? 'ตาราง' : ''; if (want === shown) return;
    shown = want; tips.hidden = !want;
    tips.replaceChildren(el('b', { textContent: want }), ...(img ? IMAGE : TABLE).map(([l, f]) => { const b = still(el('button', { textContent: l, className: /^(ลบ|เอา)/.test(l) ? 'del' : '' })); b.onclick = () => act(f); return b; }));
  }
  document.addEventListener('selectionchange', () => { if (range()) state(); });

  // ---------- การพิมพ์ วาง และลาก ----------
  const later = () => { push(); clearTimeout(timer); timer = setTimeout(snap, 500); };
  ed.addEventListener('click', e => {
    if (e.target.closest('a')) e.preventDefault();
    img = e.target.nodeName === 'IMG' ? e.target : null;
    if (img) { const r = document.createRange(); r.selectNode(img); pick(r); } state();
  });
  ed.addEventListener('paste', e => {
    const c = e.clipboardData, h = c.getData('text/html'), f = [...c.files].find(x => /^image\//.test(x.type));
    if (up('pre')) { e.preventDefault(); const t = c.getData('text/plain').replace(/\r/g, ''); return act(() => { const r = range(), n = document.createTextNode(t); r.deleteContents(); r.insertNode(n); caret(n, true); }); }
    if (!h && f) { e.preventDefault(); return image(f); }
    if (h) { e.preventDefault(); cmd('insertHTML', scrub(h)); }
  });
  ed.addEventListener('dragover', e => e.preventDefault());
  ed.addEventListener('drop', e => {
    e.preventDefault(); const f = [...e.dataTransfer.files].find(x => /^image\//.test(x.type)); if (!f) return;
    const r = document.caretRangeFromPoint?.(e.clientX, e.clientY); if (r && ed.contains(r.startContainer)) pick(r); image(f);
  });
  ed.addEventListener('beforeinput', e => { if (e.inputType === 'historyUndo') { e.preventDefault(); undo(); } if (e.inputType === 'historyRedo') { e.preventDefault(); redo(); } });
  ed.addEventListener('input', e => { if (e.isComposing) return; img = null; if (!ed.firstElementChild) { const p = blank(); if (ed.textContent) tidy(); else { ed.replaceChildren(p); caret(p); } } later(); });
  ed.addEventListener('compositionend', later);
  ed.addEventListener('keydown', e => {
    if (e.ctrlKey || e.metaKey) { // ใช้ e.code เพื่อให้ทำงานแม้แป้นพิมพ์เป็นภาษาไทย
      const f = { KeyK: link, KeyZ: e.shiftKey ? redo : undo, KeyY: redo, KeyB: () => cmd('bold'), KeyI: () => cmd('italic'), KeyU: () => cmd('underline') }[e.code];
      if (f && !e.altKey) { e.preventDefault(); f(); } return;
    }
    if (e.key === 'Tab' && cell()) {
      const all = [...cell().closest('table').querySelectorAll('td,th')], i = all.indexOf(cell()) + (e.shiftKey ? -1 : 1);
      if (i < 0) return; e.preventDefault();
      if (all[i]) caret(all[i], true); else act(() => { addRow(); caret(cell().closest('tr').cells[0]); }); return;
    }
    if (e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
    const pre = up('pre'), quote = up('blockquote'), p = up('p');
    if (pre) { // Enter ขึ้นบรรทัดใหม่ในกล่องเดิม กดซ้ำบนบรรทัดว่างท้ายกล่องเพื่อออก
      e.preventDefault(); act(() => {
        const r = range(); r.deleteContents();
        const a = document.createRange(), z = document.createRange(); a.selectNodeContents(pre); a.setEnd(r.startContainer, r.startOffset); z.selectNodeContents(pre); z.setStart(r.startContainer, r.startOffset);
        const before = a.toString(), after = z.toString(), end = !after.replace(/\n/g, '');
        if (end && before.endsWith('\n')) { const n = blank(); pre.textContent = pre.textContent.replace(/\n+$/, ''); pre.after(n); return caret(n); }
        const t = document.createTextNode('\n'); r.insertNode(t); if (!after) t.after('\n');
        const n = document.createRange(); n.setStartAfter(t); n.collapse(true); pick(n);
      });
    } else if (quote && p && !p.textContent.trim() && !p.querySelector('img')) { e.preventDefault(); act(() => { const n = blank(); quote.after(n); p.remove(); if (!quote.children.length) quote.remove(); caret(n); }); }
  });
  wrap.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (opener) { const b = opener; shut(); b.focus(); } else if (wrap.classList.contains('full')) full(false);
  });
  document.addEventListener('mousedown', e => { if (opener && !menu.contains(e.target) && !opener.contains(e.target)) shut(); });

  ed.innerHTML = scrub(src.value) || '<p><br></p>'; tidy();
  document.execCommand('defaultParagraphSeparator', false, 'p');
  top.append(bar, tips, menu); src.before(wrap); wrap.append(top, ed, foot); src.hidden = true;
  past.push({ h: ed.innerHTML, at: null }); tally();
  src.form.addEventListener('submit', push);
});

// แสดงเฉพาะช่องที่เกี่ยวกับชนิดสื่อ
const type = document.querySelector('select[name=type]');
if (type) {
  const show = () => document.querySelectorAll('[data-for]').forEach(x => x.hidden = !x.dataset.for.split(' ').includes(type.value));
  type.onchange = show; show();
}
