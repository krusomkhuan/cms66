<svg viewBox="0 0 760 640" preserveAspectRatio="xMidYMid slice" role="img" aria-label="<?= $portrait ? 'รูปถ่าย' . e(setting('site_name')) . ' บนจอในห้องปฏิบัติการคอมพิวเตอร์' : 'ภาพวาดห้องปฏิบัติการคอมพิวเตอร์และพานดอกไม้ไหว้ครู' ?>">
 <defs><linearGradient id="wall" x2="1" y2="1"><stop stop-color="#6b459b"/><stop offset="1" stop-color="#4a2874"/></linearGradient>
 <linearGradient id="sky" x2="0" y2="1"><stop stop-color="#ffe08a"/><stop offset="1" stop-color="#ffb98f"/></linearGradient></defs>
 <path fill="url(#wall)" d="M0 0h760v640H0z"/><path fill="#7d57ad" d="M0 0h760v34H0z"/>
 <!-- หน้าต่าง -->
 <g><path fill="#2d1549" d="M628 92h150v270H628z"/><path fill="url(#sky)" d="M638 102h130v250H638z"/><path fill="#d98a6c" d="M638 300q40-34 70-12t60-18v82H638z"/><path stroke="#2d1549" stroke-width="8" d="M703 102v250M638 220h130"/></g>
 <path fill="#ffe08a" opacity=".13" d="M638 102 300 640h330l130-288z"/>
 <!-- จอใหญ่ -->
 <path fill="#2a1244" d="M92 74h500v330H92z"/><path fill="#fff" d="M84 62h500v330H84z"/><path fill="#ffc933" d="M84 62h500v34H84z"/>
 <circle cx="104" cy="79" r="6" fill="#d93025"/><circle cx="124" cy="79" r="6" fill="#fff"/><circle cx="144" cy="79" r="6" fill="#1f6b45"/>
 <path fill="#eadff5" d="M108 118h212v250H108z"/><?php if ($portrait): ?><image href="<?= media_url($portrait) ?>" x="108" y="118" width="212" height="250" preserveAspectRatio="xMidYMin slice"/><?php else: ?><circle cx="214" cy="212" r="46" fill="#b99ad8"/><path fill="#b99ad8" d="M128 368q4-92 86-92t86 92z"/><?php endif ?>
 <g fill="#3b1d5e"><rect x="346" y="126" width="196" height="20" rx="4"/><rect x="346" y="158" width="140" height="20" rx="4"/></g>
 <g fill="#d9cde5"><rect x="346" y="202" width="210" height="10" rx="4"/><rect x="346" y="222" width="190" height="10" rx="4"/><rect x="346" y="242" width="204" height="10" rx="4"/></g>
 <rect x="346" y="276" width="62" height="92" rx="5" fill="#3b1d5e"/><rect x="418" y="276" width="62" height="92" rx="5" fill="#d93025"/><rect x="490" y="276" width="62" height="92" rx="5" fill="#1f6b45"/>
 <!-- โต๊ะครูและพานไหว้ครู -->
 <path fill="#2a1244" d="M470 470h290v40H470z"/><path fill="#b86a3a" d="M456 448h304v28H456z"/><path fill="#8c4a25" d="M480 476h280v164H480z"/>
 <path fill="#2a1244" opacity=".35" d="M540 448h190l20 8H530z"/>
 <path fill="#e2a400" d="M612 448h48l-12-30h-24z"/><path fill="#ffc933" d="M560 388h152q-12 34-76 34t-76-34z"/><path fill="#e2a400" d="M640 422q60-2 72-34h-26q-8 24-46 34z"/>
 <g fill="none" stroke="#3d9c68" stroke-width="5" stroke-linecap="round"><path d="M590 388q-14-50-34-74M606 388q-8-56-14-92M676 388q14-56 30-80M660 388q8-60 12-98M690 388q22-30 38-40"/></g>
 <g id="ix" fill="#f0483e"><circle cx="604" cy="352" r="11"/><circle cx="620" cy="340" r="11"/><circle cx="636" cy="334" r="11"/><circle cx="652" cy="340" r="11"/><circle cx="668" cy="352" r="11"/><circle cx="612" cy="368" r="11"/><circle cx="628" cy="358" r="11"/><circle cx="646" cy="358" r="11"/><circle cx="660" cy="370" r="11"/><circle cx="636" cy="376" r="11"/></g>
 <g fill="#ff8b7e"><circle cx="601" cy="349" r="4"/><circle cx="617" cy="337" r="4"/><circle cx="633" cy="331" r="4"/><circle cx="649" cy="337" r="4"/><circle cx="625" cy="355" r="4"/><circle cx="643" cy="355" r="4"/></g>
 <g fill="#b48be0"><path d="m582 352 8 16 18 0-13 12 5 17-18-9-18 9 5-17-13-12h18z"/><path d="m694 350 8 16 18 0-13 12 5 17-18-9-18 9 5-17-13-12h18z"/></g><circle cx="582" cy="376" r="6" fill="#ffc933"/><circle cx="694" cy="374" r="6" fill="#ffc933"/>
 <!-- นักศึกษาแถวหน้า -->
 <g><path fill="#1b0b2e" d="M30 640v-64q0-46 62-46t62 46v64z"/><path fill="#fff" d="M4 640q4-76 88-76t88 76z"/><path fill="#d8cbe6" d="M92 564q84 0 88 76h-46q0-50-42-76z"/><path fill="#1b0b2e" d="M46 504q0-52 46-52t46 52v22q-8 46-46 46t-46-46z"/></g>
 <g><path fill="#fff" d="M196 640q4-64 92-64t92 64z"/><path fill="#d8cbe6" d="M288 576q88 0 92 64h-48q0-42-44-64z"/><path fill="#e0a27c" d="M268 548h40v34q-20 12-40 0z"/><path fill="#2b1430" d="M242 508q0-50 46-50t46 50q0 56-46 56t-46-56z"/></g>
 <g><path fill="#fff" d="M392 640q4-54 84-54t84 54z"/><path fill="#d8cbe6" d="M476 586q80 0 84 54h-44q0-36-40-54z"/><path fill="#1b0b2e" d="M434 526q0-48 42-48t42 48v66q-42 16-84 0z"/><circle cx="476" cy="478" r="17" fill="#1b0b2e"/><path fill="#ffc933" d="M460 490h32v7h-32z"/></g>
</svg>
