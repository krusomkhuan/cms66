// ยืนยันก่อนลบ และกันกดบันทึกซ้ำ
document.addEventListener('submit', e => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) return e.preventDefault();
  if (e.target.method === 'post') setTimeout(() => e.target.querySelectorAll('button').forEach(b => b.disabled = true));
});
addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
// เตือนเมื่อออกจากหน้าโดยยังไม่บันทึก
let dirty = false;
document.querySelectorAll('form.form').forEach(f => { f.addEventListener('input', () => dirty = true); f.addEventListener('submit', () => dirty = false); });
addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
// แจ้งไฟล์ใหญ่เกินตั้งแต่ก่อนอัปโหลด
document.querySelectorAll('input[type=file]').forEach(i => i.addEventListener('change', () => {
  i.setCustomValidity([...i.files].some(f => f.size > 20 * 1024 * 1024) ? 'ไฟล์ใหญ่เกิน 20 MB' : ''); i.reportValidity();
}));
// ตารางสอน: ช่องชื่อกิจกรรมใช้เฉพาะเมื่อไม่ได้เลือกวิชา
document.querySelectorAll('[data-activity]').forEach(s => {
  const show = () => { s.form.activity_title.closest('label').hidden = s.value !== ''; };
  s.onchange = show; show();
});
