// ── Mobile menu ──
function toggleMenu() {
  document.getElementById('mobileMenu').classList.toggle('open');
}

// ── Active nav link on scroll ──
const sections = document.querySelectorAll('section[id]');
const navLinks = document.querySelectorAll('.nav-link');
window.addEventListener('scroll', () => {
  let current = '';
  sections.forEach(s => {
    if (window.scrollY >= s.offsetTop - 80) current = s.id;
  });
  navLinks.forEach(l => {
    l.classList.toggle('active', l.getAttribute('href') === '#' + current);
  });
});

// ── Surahs data ──
const SURAHS = [
  {n:1,  name:'الفاتحة',   ayahs:7,   type:'مكية',  progress:100},
  {n:2,  name:'البقرة',    ayahs:286, type:'مدنية', progress:34},
  {n:3,  name:'آل عمران', ayahs:200, type:'مدنية', progress:0},
  {n:4,  name:'النساء',   ayahs:176, type:'مدنية', progress:0},
  {n:5,  name:'المائدة',  ayahs:120, type:'مدنية', progress:0},
  {n:6,  name:'الأنعام',  ayahs:165, type:'مكية',  progress:0},
  {n:36, name:'يس',       ayahs:83,  type:'مكية',  progress:0},
  {n:55, name:'الرحمن',   ayahs:78,  type:'مدنية', progress:0},
  {n:67, name:'الملك',    ayahs:30,  type:'مكية',  progress:0},
  {n:78, name:'النبأ',    ayahs:40,  type:'مكية',  progress:0},
  {n:112,name:'الإخلاص',  ayahs:4,   type:'مكية',  progress:0},
  {n:113,name:'الفلق',    ayahs:5,   type:'مكية',  progress:0},
  {n:114,name:'الناس',    ayahs:6,   type:'مكية',  progress:0},
];

function toArabicNum(n) {
  return String(n).replace(/\d/g, d => '٠١٢٣٤٥٦٧٨٩'[d]);
}

function renderSurahs() {
  const grid = document.getElementById('surahsGrid');
  if (!grid) return;
  grid.innerHTML = SURAHS.map(s => `
    <div class="surah-card ${s.progress === 100 ? 'done' : ''}">
      <div class="surah-num-badge">${toArabicNum(s.n)}</div>
      <h4>${s.name}</h4>
      <span>${toArabicNum(s.ayahs)} آية · ${s.type}</span>
      <div class="surah-prog-wrap">
        <div class="surah-prog-fill" style="width:${s.progress}%"></div>
      </div>
    </div>
  `).join('');
}
renderSurahs();

// ── Animate counters on hero ──
function animateCounters() {
  document.querySelectorAll('.hstat-n').forEach(el => {
    const text = el.textContent;
    const num = parseInt(text.replace(/[^\d]/g, ''));
    if (!num) return;
    let start = 0;
    const step = num / 40;
    const timer = setInterval(() => {
      start = Math.min(start + step, num);
      el.textContent = text.replace(/\d+/, toArabicNum(Math.round(start)));
      if (start >= num) clearInterval(timer);
    }, 30);
  });
}
window.addEventListener('load', animateCounters);
