/* ═══════════════════════════════════════════════
   منارة — Manara Frontend JS
   ═══════════════════════════════════════════════ */

const API = (() => {
  const BASE = window.MANARA_API_URL || 'http://localhost:8000';

  const getToken = () => localStorage.getItem('manara_token');

  const headers = (extra = {}) => ({
    'Content-Type': 'application/json',
    ...(getToken() ? { Authorization: `Bearer ${getToken()}` } : {}),
    ...extra,
  });

  const handle = async (res) => {
    const data = await res.json();
    if (!data.success && res.status >= 400) throw new Error(data.message || 'خطأ غير متوقع');
    return data;
  };

  return {
    get:  (path) => fetch(`${BASE}${path}`, { headers: headers() }).then(handle),
    post: (path, body) => fetch(`${BASE}${path}`, { method:'POST', headers: headers(), body: JSON.stringify(body) }).then(handle),
    upload: (path, form) => fetch(`${BASE}${path}`, { method:'POST', headers: { ...(getToken() ? {Authorization:`Bearer ${getToken()}`}:{}) }, body: form }).then(handle),
    setToken: (t) => localStorage.setItem('manara_token', t),
    clearToken: () => localStorage.removeItem('manara_token'),
    isLoggedIn: () => !!getToken(),
  };
})();

/* ── Toast ── */
const Toast = {
  show(msg, type = 'info') {
    const t = document.createElement('div');
    t.className = `toast toast-${type}`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3000);
  },
  success: (m) => Toast.show(m, 'success'),
  error:   (m) => Toast.show(m, 'error'),
  info:    (m) => Toast.show(m, 'info'),
};

/* ── Recorder ── */
const Recorder = (() => {
  let mediaRecorder, chunks = [], stream;

  return {
    async start() {
      stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      mediaRecorder = new MediaRecorder(stream);
      chunks = [];
      mediaRecorder.ondataavailable = e => chunks.push(e.data);
      mediaRecorder.start();
    },
    stop() {
      return new Promise(resolve => {
        mediaRecorder.onstop = () => {
          const blob = new Blob(chunks, { type: 'audio/wav' });
          stream.getTracks().forEach(t => t.stop());
          resolve(blob);
        };
        mediaRecorder.stop();
      });
    },
    get isRecording() { return mediaRecorder?.state === 'recording'; },
  };
})();

/* ── Waveform animation ── */
const Waveform = {
  start(el) {
    this._iv = setInterval(() => {
      el.querySelectorAll('span').forEach(s => {
        s.style.height = (6 + Math.random() * 20) + 'px';
      });
    }, 120);
  },
  stop(el) {
    clearInterval(this._iv);
    el.querySelectorAll('span').forEach(s => s.style.height = '4px');
  },
};

/* ── Auth ── */
const Auth = {
  async login(identifier, password) {
    const r = await API.post('/auth/login', { identifier, password });
    API.setToken(r.data.access_token);
    return r.data;
  },
  async verifyOtp(identifier, otp_code) {
    const r = await API.post('/auth/otp/verify', { identifier, otp_code });
    API.setToken(r.data.access_token);
    return r.data;
  },
  async register(name, email, phone, password) {
    return await API.post('/auth/register', { name, email, phone, password });
  },
  async resendOtp(identifier) {
    return await API.post('/auth/otp/resend', { identifier });
  },
  logout() { API.clearToken(); window.location.href = '/login.html'; },
};

/* ── Quran ── */
const Quran = {
  listSurahs:  ()     => API.get('/quran/surahs'),
  getSurah:    (id)   => API.get(`/quran/surahs/${id}`),
  getAyahs:    (id, start, end) => API.get(`/quran/ayahs?surah_id=${id}&start=${start}&end=${end}`),
  getStages:   (id)   => API.get(`/quran/surahs/${id}/stages`),
  getStage:    (id)   => API.get(`/quran/stages/${id}`),
  getProgress: ()     => API.get('/quran/progress'),
};

/* ── Recitation ── */
const Recitation = {
  async analyze(surahId, ayahStart, ayahEnd, audioBlob) {
    const form = new FormData();
    form.append('surah_id',   surahId);
    form.append('ayah_start', ayahStart);
    form.append('ayah_end',   ayahEnd);
    form.append('audio', audioBlob, 'recitation.wav');
    return API.upload('/recitation/analyze', form);
  },
  getFeedback: (id)   => API.get(`/recitation/feedback/${id}`),
  getSessions: ()     => API.get('/recitation/sessions'),
  getMistakes: ()     => API.get('/recitation/mistakes'),
};

/* ── Gamification ── */
const Gamification = {
  getQuizzes:     (stageId) => API.get(`/gamification/stages/${stageId}/quizzes`),
  submitQuiz:     (answers) => API.post('/gamification/quiz/submit', { answers }),
  getBadges:      ()        => API.get('/gamification/badges'),
  getChallenges:  ()        => API.get('/gamification/challenges'),
  joinChallenge:  (id)      => API.post(`/gamification/challenges/${id}/join`, {}),
  getStats:       ()        => API.get('/gamification/stats'),
};

/* ── UI Helpers ── */
const UI = {
  badge(type, label, description, earned) {
    const icons = {
      first_recitation: 'ti-star',
      streak_3:         'ti-flame',
      streak_7:         'ti-award',
      streak_30:        'ti-crown',
      perfect_score:    'ti-diamond',
      surah_complete:   'ti-book',
      quiz_master:      'ti-school',
    };
    return `
      <div class="badge-item ${earned ? '' : 'locked'}">
        <i class="ti ${icons[type] || 'ti-award'}"></i>
        <div class="badge-title">${label}</div>
        <div class="badge-sub">${description}</div>
      </div>`;
  },

  surahItem(s, progress) {
    const pct = progress?.best_score ? Math.round(progress.best_score * 100) : 0;
    const done = progress?.is_completed;
    return `
      <div class="surah-item" onclick="window.location='/surah.html?id=${s.id}'">
        <div class="surah-num">${s.number}</div>
        <div class="surah-info">
          <div class="surah-name">${s.name_ar}</div>
          <div class="surah-meta">${s.total_ayahs} آية · ${s.revelation_type === 'makki' ? 'مكية' : 'مدنية'}</div>
          <div class="surah-progress"><div class="surah-progress-fill" style="width:${pct}%"></div></div>
        </div>
        <i class="ti ${done ? 'ti-check text-gold' : 'ti-chevron-left'}" style="font-size:16px;color:var(--gold-mid)"></i>
      </div>`;
  },

  feedbackItem(diff) {
    if (diff.status === 'correct') {
      return `<div class="fb-item fb-correct">
        <i class="ti ti-check"></i>
        <div><div class="fb-word">${diff.word}</div><div class="fb-detail">صحيحة</div></div>
      </div>`;
    }
    if (diff.status === 'missing') {
      return `<div class="fb-item fb-wrong">
        <i class="ti ti-x"></i>
        <div><div class="fb-word">${diff.word}</div><div class="fb-detail">كلمة ناقصة</div></div>
      </div>`;
    }
    if (diff.status === 'wrong') {
      return `<div class="fb-item fb-wrong">
        <i class="ti ti-x"></i>
        <div><div class="fb-word">${diff.word}</div><div class="fb-detail">قلت: "${diff.recited || '؟'}"</div></div>
      </div>`;
    }
    return '';
  },

  challengeCard(c) {
    const pct = c.target_value > 0 ? Math.min(100, Math.round(c.current_value / c.target_value * 100)) : 0;
    return `
      <div class="challenge-card">
        <div class="challenge-header">
          <span class="challenge-name">${c.title}</span>
          <span class="challenge-pts">${c.points_reward} نقطة</span>
        </div>
        <div class="challenge-bar"><div class="challenge-fill" style="width:${pct}%"></div></div>
        <div class="challenge-sub">${c.description} · ${pct}٪</div>
        ${!c.joined ? `<button class="btn btn-outline mt-8" onclick="joinChallenge(${c.id})">انضمام</button>` : ''}
      </div>`;
  },
};

window.ManaraApp = { API, Auth, Quran, Recitation, Gamification, UI, Toast, Recorder, Waveform };
