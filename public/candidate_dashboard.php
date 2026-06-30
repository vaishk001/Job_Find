<?php
// ../public/candidate_dashboard.php
// (Assumes you already have session/auth middleware at the server level for API endpoints.)
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Candidate Dashboard — JobFind</title>

<!-- Fonts / Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!--
  Page-scoped styles only. Nothing merges into your global style.css.
  Glassmorphism + soft gradients, accessible focus rings, responsive grid.
-->
<style>
/* ---------- Design Tokens (dark default) ---------- */
:root{
  --bg: #0e1224;
  --bg2:#141a3a;
  --surface: rgba(255,255,255,0.06);
  --surface-2: rgba(255,255,255,0.08);
  --text: #ecf0ff;
  --muted:#aab2d4;
  --muted-2:#8d96c0;
  --primary:#86a2ff;
  --primary-2:#6e8dff;
  --accent:#ff77c8;
  --success:#86f1a8;
  --warning:#ffd27a;
  --danger:#ff8b8b;
  --border: rgba(255,255,255,0.16);
  --ring: rgba(134,162,255,0.45);
  --shadow-xl: 0 24px 60px rgba(0,0,0,.45);
  --shadow-lg: 0 14px 36px rgba(0,0,0,.38);
  --shadow-md: 0 10px 24px rgba(0,0,0,.32);
  --radius-xl: 20px;
  --radius-lg: 16px;
  --radius: 14px;
  --nav-w: 280px;
  --glass: blur(18px) saturate(120%);
  --glass-2: blur(20px) saturate(140%);
}

/* Light mode vars set via [data-theme="light"] */
body[data-theme="light"]{
  --bg:#f4f6ff;
  --bg2:#e9edff;
  --surface: rgba(255,255,255,0.70);
  --surface-2: rgba(255,255,255,0.82);
  --text:#0f1430;
  --muted:#4b5783;
  --muted-2:#5d6892;
  --border: rgba(10,15,30,0.12);
  --ring: rgba(80,110,255,0.35);
  --shadow-xl: 0 24px 60px rgba(22,28,58,.20);
  --shadow-lg: 0 14px 36px rgba(22,28,58,.18);
  --shadow-md: 0 10px 24px rgba(22,28,58,.14);
}

/* ---------- Reset (scoped) ---------- */
* { box-sizing: border-box; }
html,body { height: 100%; }
body{
  margin:0;
  color:var(--text);
  font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
  line-height: 1.55;
  background:
    radial-gradient(1200px 800px at -10% -10%, #2a2d5a 0%, transparent 60%),
    radial-gradient(900px 600px at 120% 10%, #2a2d5a 0%, transparent 55%),
    linear-gradient(180deg, var(--bg) 0%, var(--bg2) 100%);
  background-attachment: fixed;
}

:focus-visible{
  outline: 0;
  box-shadow: 0 0 0 3px var(--ring), 0 0 0 6px rgba(134,162,255,0.18);
  border-radius: 12px;
}

a { color: inherit; }

/* ---------- Utilities ---------- */
.hidden{display:none !important}
.visually-hidden{
  position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important
}
.badge{
  display:inline-flex;align-items:center;gap:6px;
  padding:4px 10px;border-radius:999px;border:1px solid var(--border);
  background:var(--surface);backdrop-filter: var(--glass);-webkit-backdrop-filter:var(--glass);
  font-size:.78rem;color:var(--muted)
}
.badge.submitted{color:#a8e1ff;border-color:#245d83;background:rgba(33,150,243,.12)}
.badge.shortlisted{color:#b5ffa8;border-color:#2b6e39;background:rgba(76,175,80,.12)}
.badge.rejected{color:#ffb3b3;border-color:#7a2d2d;background:rgba(244,67,54,.12)}

.btn{
  appearance:none;border:1px solid var(--border);
  border-radius:12px; background:linear-gradient(180deg, var(--surface-2), var(--surface));
  color:var(--text); padding:10px 14px; cursor:pointer; font-weight:600;
  transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, background .18s ease;
  backdrop-filter: var(--glass-2); -webkit-backdrop-filter: var(--glass-2);
  box-shadow: inset 0 1px 0 rgba(255,255,255,.10), var(--shadow-md);
}
.btn:hover{ transform:translateY(-1px); box-shadow: inset 0 1px 0 rgba(255,255,255,.15), var(--shadow-lg) }
.btn:active{ transform:translateY(0) scale(.98) }
.btn.primary{
  border-color:rgba(134,162,255,.55);
  background:linear-gradient(180deg, rgba(134,162,255,.35), rgba(134,162,255,.18));
}
.btn.ghost{ background:transparent;border-color:var(--border);opacity:.95 }
.btn.icon{display:inline-flex;align-items:center;gap:8px}
.btn.small{padding:8px 12px;font-size:.92rem}
.btn.pill{border-radius:999px}

.input, .select, .textarea{
  width:100%; color:var(--text); background:rgba(255,255,255,.04);
  border:1px solid var(--border); border-radius:12px;
  padding:11px 12px; outline:none;
  transition:border-color .18s ease, background .18s ease, box-shadow .18s ease;
  backdrop-filter: var(--glass);
}
.input::placeholder, .textarea::placeholder { color: var(--muted-2) }
.input:focus, .select:focus, .textarea:focus{
  border-color: rgba(134,162,255,.55);
  box-shadow: 0 0 0 3px var(--ring);
  background:rgba(255,255,255,.06);
}

/* ---------- App Layout ---------- */
.app{display:grid; grid-template-columns: var(--nav-w) 1fr; min-height:100vh; gap:18px}
@media (max-width: 980px){
  :root{ --nav-w: 84px; }
  .brand .txt{display:none}
  .nav-item .label{display:none}
}

/* ---------- Sidebar ---------- */
.sidebar{
  position:sticky; top:0; height:100dvh; padding:22px 18px;
  border-right:1px solid var(--border);
  background:linear-gradient(180deg, rgba(255,255,255,.08), rgba(255,255,255,.04));
  backdrop-filter: var(--glass-2); -webkit-backdrop-filter: var(--glass-2);
}
.brand{
  display:flex;align-items:center;gap:12px; font-family:'Poppins',sans-serif;
  font-weight:800; letter-spacing:.4px; font-size:1.25rem;
}
.brand:before{
  content:""; width:34px;height:34px;border-radius:12px;
  background: conic-gradient(from 180deg at 50% 50%, var(--accent), var(--primary), var(--primary-2), var(--accent));
  filter: saturate(120%);
  box-shadow: 0 10px 20px rgba(134,162,255,.35), inset 0 1px 0 rgba(255,255,255,.35);
}
nav{margin-top:22px; display:flex; flex-direction:column; gap:8px}
.nav-item{
  display:flex; align-items:center; gap:12px; padding:12px 12px; border-radius:14px;
  color:var(--muted); text-decoration:none; cursor:pointer; border:1px solid transparent;
  transition:.18s ease; position:relative; isolation:isolate;
}
.nav-item .icon{
  display:inline-grid; place-items:center;
  width:28px; height:28px; border-radius:10px;
  background:linear-gradient(180deg, rgba(255,255,255,.08), rgba(255,255,255,.04));
  border:1px solid var(--border);
}
.nav-item.active,.nav-item:hover{
  color:var(--text);
  border-color: var(--border);
  background:linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.06));
  box-shadow: var(--shadow-md);
}
.sidebar-footer{margin-top:auto; display:flex; gap:8px}

/* ---------- Main ---------- */
.main{padding:28px 24px;}
.main-header{
  display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:18px;
}
.search{
  display:flex; gap:10px; align-items:center;
  border:1px solid var(--border); border-radius:16px; padding:10px 12px;
  background:linear-gradient(180deg, var(--surface-2), var(--surface));
  backdrop-filter: var(--glass); box-shadow: var(--shadow-md);
}
.search input{
  background:transparent;border:none; outline:none; color:var(--text);
  width:320px; font-size:1rem;
}
.header-actions{display:flex; gap:10px; align-items:center}
.avatar{
  width:38px;height:38px;border-radius:50%; border:1px solid var(--border);
  background: linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,.03));
  display:inline-grid; place-items:center; font-weight:800; color:var(--primary);
}

/* ---------- Content ---------- */
.main-content{ display:block }
.grid{display:grid; gap:18px}
.grid.two{grid-template-columns: repeat(2, minmax(0,1fr))}
@media (max-width: 980px){ .grid.two{grid-template-columns:1fr} .search input{width:180px} }

.card{
  border:1px solid var(--border); border-radius:var(--radius-xl);
  background:linear-gradient(180deg, var(--surface-2), var(--surface));
  backdrop-filter: var(--glass-2); -webkit-backdrop-filter: var(--glass-2);
  padding:18px; box-shadow:var(--shadow-lg);
}
.card h3{margin:4px 0 12px 0; font-weight:800; letter-spacing:.2px}
.card h4{margin:0 0 8px}

.kpis{display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:12px; margin:8px 0 14px}
.kpi{
  border:1px solid var(--border); border-radius:14px; padding:12px;
  background:linear-gradient(180deg, rgba(134,162,255,.16), rgba(134,162,255,.08));
  display:flex; flex-direction:column; font-weight:700;
  box-shadow: inset 0 1px 0 rgba(255,255,255,.12);
}
.kpi small{color:var(--muted-2); font-weight:600}
.kpi strong{font-size:1.45rem; letter-spacing:.3px}

/* Job items */
.job-item{
  border:1px solid var(--border); border-radius:14px; padding:14px; margin-bottom:12px;
  background:linear-gradient(180deg, rgba(255,255,255,.08), rgba(255,255,255,.05));
  transition:.18s ease; position:relative; overflow:hidden;
}
.job-item:before{
  content:""; position:absolute; inset:-1px; border-radius:inherit; pointer-events:none;
  background:radial-gradient(600px 80px at var(--x,10%) -10%, rgba(134,162,255,.22), transparent 55%);
  opacity:.6; transition:.2s ease;
}
.job-item:hover{ transform: translateY(-2px); box-shadow: var(--shadow-md) }
.job-actions{display:flex; gap:8px; margin-top:10px; flex-wrap:wrap}
.meta{color:var(--muted-2); font-size:.92rem; margin-top:6px}

/* Filters */
.filters{
  border:1px solid var(--border); border-radius:16px; padding:12px; display:flex; gap:10px; flex-wrap:wrap;
  background:linear-gradient(180deg, var(--surface-2), var(--surface));
  box-shadow: var(--shadow-md);
}

/* Tables (applied list uses cards, not table, for consistency) */

/* Toasts */
#toast{
  position:fixed; bottom:22px; right:22px; min-width:260px; max-width:420px; z-index:9999;
  padding:12px 14px; border-radius:16px; border:1px solid var(--border);
  background:linear-gradient(180deg, rgba(0,0,0,.70), rgba(0,0,0,.60));
  color:#fff; box-shadow:var(--shadow-xl); display:none;
}

/* Notification drawer */
#notifPanel{
  position:fixed; right:0; top:0; height:100dvh; width:420px; max-width:92vw;
  background:linear-gradient(180deg, rgba(255,255,255,.98), rgba(255,255,255,.96));
  color:#111; border-left:1px solid rgba(0,0,0,.12);
  box-shadow:-24px 0 64px rgba(0,0,0,.35);
  transform: translateX(100%); transition: transform .28s ease; z-index:1000;
  display:flex; flex-direction:column; will-change: transform;
}
#notifPanel .head{
  padding:16px;border-bottom:1px solid rgba(0,0,0,.10);display:flex;justify-content:space-between;align-items:center;
  position:sticky; top:0; background:#fff; z-index:2;
}
#notifList{ padding:16px; overflow-y:auto; flex:1; }

/* Skeletons */
.skel{
  display:block; border-radius:10px; height:14px; background:linear-gradient(90deg, rgba(255,255,255,.08), rgba(255,255,255,.20), rgba(255,255,255,.08));
  background-size:200% 100%; animation:shimmer 1.15s linear infinite;
}
@keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}
.skel.row{height:48px; margin-bottom:8px}

/* Micro-anim entrance */
@keyframes floatIn { from{ opacity:0; transform: translateY(8px) scale(.99) } to{ opacity:1; transform: translateY(0) scale(1) } }
.card, .job-item, .kpi { animation: floatIn .24s ease both }

/* Reduced motion */
@media (prefers-reduced-motion: reduce){
  * { animation: none !important; transition: none !important }
}

/* Tooltip (tiny helper) */
.tooltip{
  position:relative;
}
.tooltip:hover::after{
  content: attr(data-tip);
  position:absolute; bottom: calc(100% + 8px); left:50%; transform: translateX(-50%);
  white-space:nowrap; font-size:.78rem; color:#0f1430; background:#fff; border:1px solid rgba(0,0,0,.12);
  padding:6px 8px; border-radius:8px; box-shadow: 0 10px 24px rgba(22,28,58,.15);
}
</style>
</head>

<body>
<div class="app">
  <!-- SIDEBAR -->
  <aside class="sidebar" aria-label="Sidebar">
    <div class="brand" aria-label="JobFind Home"><span class="txt">JobFind</span></div>
    <nav aria-label="Primary Navigation">
      <a class="nav-item active" data-page="home"><span class="icon">🏠</span><span class="label">Home</span></a>
      <a class="nav-item" data-page="browse"><span class="icon">🔎</span><span class="label">Browse Jobs</span></a>
      <a class="nav-item" data-page="saved"><span class="icon">💾</span><span class="label">Saved</span></a>
      <a class="nav-item" data-page="applied"><span class="icon">📨</span><span class="label">Applications</span></a>
      <a class="nav-item" data-page="profile"><span class="icon">👤</span><span class="label">Profile</span></a>
      <a class="nav-item" data-page="support"><span class="icon">🛠</span><span class="label">Support</span></a>
      <a class="nav-item" id="logoutBtn"><span class="icon">🔓</span><span class="label">Logout</span></a>
    </nav>
    <div class="sidebar-footer">
      <button id="themeToggle" class="btn small ghost icon tooltip" data-tip="Toggle theme (Light/Dark)" aria-pressed="false"><i class="fa-solid fa-moon"></i> <span class="label">Theme</span></button>
    </div>
  </aside>

  <!-- MAIN -->
  <section class="main">
    <header class="main-header">
      <div class="search" role="search">
        <i class="fa-solid fa-magnifying-glass" style="opacity:.7" aria-hidden="true"></i>
        <input id="searchInput" class="input" placeholder="Search jobs, skills or company…" aria-label="Search jobs">
        <button id="searchBtn" class="btn primary icon"><i class="fa-solid fa-search" aria-hidden="true"></i> Search</button>
      </div>
      <div class="header-actions">
        <button id="notifBtn" class="btn ghost icon">
          <i class="fa-regular fa-bell" aria-hidden="true"></i> <span class="label">Notifications</span>
          <span id="notifCount" class="badge" aria-live="polite">0</span>
        </button>
        <div class="avatar" title="You" aria-hidden="true">U</div>
      </div>
    </header>

    <div class="main-content" id="content">
      <!-- HOME -->
      <section id="homePage" class="page" aria-label="Home">
        <div class="grid two">
          <div class="card">
            <h3>Recommended Jobs</h3>
            <div id="recommendedList">
              <div class="skel row"></div><div class="skel row"></div><div class="skel row"></div>
            </div>
          </div>
          <div class="card">
            <h3>Quick Stats</h3>
            <div class="kpis">
              <div class="kpi"><small>Applied</small> <strong id="statApplied">0</strong></div>
              <div class="kpi"><small>Shortlisted</small> <strong id="statShortlisted">0</strong></div>
              <div class="kpi"><small>Rejected</small> <strong id="statRejected">0</strong></div>
            </div>
            <h4 style="margin-top:10px">Announcements</h4>
            <div id="announcements" class="skel" style="height:36px"></div>
          </div>
        </div>
      </section>

      <!-- BROWSE -->
      <section id="browsePage" class="page" aria-label="Browse Jobs" style="display:none;">
        <div class="filters" role="region" aria-label="Filters">
          <input id="filterQ" class="input" placeholder="Role or company" aria-label="Role or company" />
          <input id="filterLocation" class="input" placeholder="Location" aria-label="Location" />
          <select id="filterCategory" class="select" aria-label="Category">
            <option value="">Category</option>
            <option>Engineering</option><option>Design</option><option>Product</option><option>Marketing</option>
          </select>
          <button id="filterBtn" class="btn small icon"><i class="fa-solid fa-sliders"></i> Apply</button>
        </div>
        <div id="jobsList" style="margin-top:12px">
          <div class="skel row"></div><div class="skel row"></div><div class="skel row"></div>
        </div>
      </section>

      <!-- APPLY -->
      <section id="applyPage" class="page" aria-label="Apply" style="display:none;">
        <div class="card">
          <h3>Job Application</h3>
          <form id="applyForm">
            <div class="grid two">
              <input id="a_fullname" class="input" placeholder="Full Name" required autocomplete="name" />
              <input id="a_email" class="input" type="email" placeholder="Email" required autocomplete="email" />
              <input id="a_phone" class="input" placeholder="Phone" required autocomplete="tel" />
              <input id="a_address" class="input" placeholder="Address" autocomplete="street-address" />
            </div>
            <div class="grid two">
              <textarea id="a_edu" class="textarea" placeholder="Education" rows="3"></textarea>
              <textarea id="a_exp" class="textarea" placeholder="Work Experience" rows="3"></textarea>
            </div>
            <div class="grid two">
              <div>
                <label class="visually-hidden" for="a_resume">Resume Upload (PDF/DOC)</label>
                <div class="badge" style="margin-bottom:6px">Resume Upload (PDF/DOC)</div>
                <input id="a_resume" class="input" type="file" accept=".pdf,.doc,.docx" />
              </div>
              <div>
                <label class="visually-hidden" for="a_resume_link">Or Resume Link</label>
                <div class="badge" style="margin-bottom:6px">Or Resume Link</div>
                <input id="a_resume_link" class="input" placeholder="https://..." />
              </div>
            </div>
            <div>
              <label class="visually-hidden" for="a_skills">Skills</label>
              <div class="badge" style="margin-bottom:6px">Skills (comma separated or add tags)</div>
              <input id="a_skills" class="input" placeholder="e.g., Java, Python, Design" />
            </div>
            <div>
              <label class="visually-hidden" for="a_cover">Cover Letter</label>
              <div class="badge" style="margin-bottom:6px">Cover Letter</div>
              <textarea id="a_cover" class="textarea" rows="4"></textarea>
            </div>
            <div class="grid two" style="align-items:end">
              <select id="a_job" class="select" required aria-label="Select Job">
                <option value="">Select Job</option>
              </select>
              <button class="btn primary icon" type="submit"><i class="fa-solid fa-paper-plane"></i> Submit Application</button>
            </div>
            <div id="a_msg" class="badge submitted" style="display:none; margin-top:10px;">✅ Application Submitted Successfully.</div>
          </form>
        </div>
      </section>

      <!-- APPLIED -->
      <section id="appliedPage" class="page" aria-label="Applied Jobs" style="display:none;">
        <div class="card">
          <h3>My Applications</h3>
          <div id="appliedList">
            <div class="skel row"></div><div class="skel row"></div>
          </div>
        </div>
      </section>

      <!-- PROFILE -->
      <section id="profilePage" class="page" aria-label="Profile" style="display:none;">
        <div class="card">
          <h3>Profile</h3>
          <div class="grid two">
            <input id="p_name" class="input" placeholder="Full Name" />
            <input id="p_email" class="input" type="email" placeholder="Email" />
            <input id="p_phone" class="input" placeholder="Phone" />
            <input id="p_location" class="input" placeholder="Location" />
          </div>
          <div class="grid two">
            <textarea id="p_skills" class="textarea" placeholder="Skills (comma separated)" rows="3"></textarea>
            <textarea id="p_bio" class="textarea" placeholder="Bio" rows="3"></textarea>
          </div>
          <div style="display:flex;align-items:center;gap:10px">
            <button id="p_save" class="btn icon"><i class="fa-regular fa-floppy-disk"></i> Save Profile</button>
            <span id="p_saved" class="badge" style="display:none;">Saved</span>
          </div>
        </div>
      </section>

      <!-- SAVED / SUPPORT -->
      <section id="savedPage" class="page" aria-label="Saved" style="display:none;">
        <div class="card"><h3>Saved</h3><div class="badge">Coming soon</div></div>
      </section>
      <section id="supportPage" class="page" aria-label="Support" style="display:none;">
        <div class="card"><h3>Support</h3><div class="badge">Need help? Email support@jobfind.local</div></div>
      </section>
    </div>
  </section>
</div>

<!-- Toast -->
<div id="toast" role="status" aria-live="polite"></div>

<!-- Notification Drawer (rendered on demand) -->

<script>
/* ====================== Helpers ====================== */
const API = '../api'; // base for /public/* pages

function toast(msg, ms=2400){
  const el = document.getElementById('toast');
  el.textContent = msg; el.style.display='block'; el.style.opacity='0';
  requestAnimationFrame(()=>{ el.style.transition='opacity .2s'; el.style.opacity='1'; });
  setTimeout(()=>{ el.style.opacity='0'; setTimeout(()=>el.style.display='none',180); }, ms);
}

async function fetchJSON(url, init={}){
  const res = await fetch(url, init);
  const ct = res.headers.get('content-type')||'';
  if (!ct.includes('application/json')) {
    const txt = await res.text();
    throw new Error(`Expected JSON from ${url}. Got: ${res.status} ${res.statusText}\n${txt.slice(0,300)}`);
  }
  const data = await res.json();
  if (!res.ok || data.error) throw new Error(data.error || `HTTP ${res.status}`);
  return data;
}

function onHoverGlow(e){
  const r = e.currentTarget.getBoundingClientRect();
  e.currentTarget.style.setProperty('--x', ((e.clientX - r.left) / r.width * 100) + '%');
}

function escapeHTML(s){ return (s||'').replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m])); }

/* ====================== Boot ====================== */
(async function init(){
  try {
    const me = await fetchJSON(`${API}/auth.php?action=me`);
    // Avatar initial
    const av = document.querySelector('.avatar');
    if (me?.user?.name) av.textContent = (me.user.name.trim()[0] || 'U').toUpperCase();
    toast(`Welcome back, ${me.user?.name || 'candidate'}!`);
  } catch (err) {
    location.href = 'candidate_login.php'; return;
  }

  const recommendedList = document.getElementById('recommendedList');
  const notifCount = document.getElementById('notifCount');

  // Load recommended jobs
  try {
    const jobs = await fetchJSON(`${API}/jobs.php?action=list`);
    recommendedList.innerHTML = '';
    (jobs.jobs || []).slice(0,6).forEach(j=>{
      const div = document.createElement('div');
      div.className='job-item'; div.addEventListener('mousemove', onHoverGlow);
      div.innerHTML = `
        <h4>${escapeHTML(j.title)} <small style="opacity:.75">— ${escapeHTML(j.company||'')}</small></h4>
        <div class="meta"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ${escapeHTML(j.location||'Remote / Hybrid')}</div>
        <p style="color:var(--muted); margin:.45rem 0 0">${escapeHTML((j.description||'').slice(0,140))}...</p>
        <div class="job-actions">
          <button class="btn small primary" data-apply="${j.id||j.job_id}"><i class="fa-solid fa-bolt"></i> Apply</button>
          <button class="btn small ghost" data-save="${j.id||j.job_id}"><i class="fa-regular fa-bookmark"></i> Save</button>
        </div>`;
      recommendedList.appendChild(div);
    });
    // handlers
    recommendedList.addEventListener('click', (e)=>{
      const applyId = e.target.closest('[data-apply]')?.getAttribute('data-apply');
      const saveId = e.target.closest('[data-save]')?.getAttribute('data-save');
      if (applyId) applyJob(Number(applyId));
      if (saveId) toast('Saved to wishlist');
    });
    // Fill select
    const sel = document.getElementById('a_job');
    sel.innerHTML = '<option value="">Select Job</option>';
    (jobs.jobs||[]).forEach(j=>{
      const o = document.createElement('option');
      o.value = j.id || j.job_id; o.textContent = `${j.title} — ${j.company}`;
      sel.appendChild(o);
    });
  } catch(e){
    recommendedList.innerHTML = `<div class="badge">Could not load jobs</div>`;
  }

  // Notifications
  try {
    const notf = await fetchJSON(`${API}/notifications.php?action=list`);
    notifCount.textContent = (notf.notifications || []).filter(n=>Number(n.is_read)===0).length;
  } catch {}

  // Logout
  document.getElementById('logoutBtn').addEventListener('click', async ()=>{
    try { await fetchJSON(`${API}/auth.php?action=logout`, { method:'POST' }); } catch {}
    location.href='index.html';
  });

  // Search -> Browse
  document.getElementById('searchBtn').addEventListener('click', ()=>{
    document.querySelector('.nav-item[data-page="browse"]').click();
    document.getElementById('filterQ').value = document.getElementById('searchInput').value.trim();
    document.getElementById('filterBtn').click();
  });

  // Filters
  document.getElementById('filterBtn').addEventListener('click', async()=>{
    const qs = new URLSearchParams();
    const q = document.getElementById('filterQ').value.trim(); if(q) qs.set('q', q);
    const loc = document.getElementById('filterLocation').value.trim(); if(loc) qs.set('location', loc);
    const cat = document.getElementById('filterCategory').value; if(cat) qs.set('category', cat);

    const wrap = document.getElementById('jobsList'); wrap.innerHTML = '<div class="skel row"></div><div class="skel row"></div>';
    try{
      const data = await fetchJSON(`${API}/jobs.php?action=list&${qs.toString()}`);
      wrap.innerHTML='';
      (data.jobs||[]).forEach(j=>{
        const d=document.createElement('div'); d.className='job-item';
        d.addEventListener('mousemove', onHoverGlow);
        d.innerHTML = `
          <h4>${escapeHTML(j.title)} <small style="opacity:.75">— ${escapeHTML(j.company||'')}</small></h4>
          <div class="meta"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ${escapeHTML(j.location||'')}</div>
          <p style="color:var(--muted); margin:.45rem 0 0">${escapeHTML((j.description||'').slice(0,160))}...</p>
          <div class="job-actions">
            <button class="btn small primary" onclick="applyJob(${Number(j.id||j.job_id)})"><i class="fa-solid fa-paper-plane"></i> Apply</button>
          </div>`;
        wrap.appendChild(d);
      });
      if (!wrap.children.length) wrap.innerHTML = '<div class="badge">No jobs match your filters.</div>';
    }catch(e){
      wrap.innerHTML = `<div class="badge">Could not load jobs</div>`;
    }
  });

  // Apply form
  const af = document.getElementById('applyForm');
  if (af) {
    af.addEventListener('submit', async (e)=>{
      e.preventDefault();
      const jobId = Number(document.getElementById('a_job').value||0);
      if (!jobId) { toast('Select a job first'); return; }
      const email = document.getElementById('a_email').value.trim();
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { toast('Enter a valid email'); return; }

      const file = document.getElementById('a_resume').files[0];
      const link = document.getElementById('a_resume_link').value.trim();
      let resume_path = link || '';
      if (file) {
        if (!/(pdf|doc|docx)$/i.test(file.name)) { toast('Resume must be PDF/DOC/DOCX'); return; }
        if (file.size > 5*1024*1024) { toast('File must be ≤ 5MB'); return; }
        const fd = new FormData(); fd.append('resume', file);
        try {
          const upRes = await fetch('upload_resume.php', { method:'POST', body: fd });
          const uj = await upRes.json();
          if (!uj.ok) { toast(uj.error||'Upload failed'); return; }
          resume_path = uj.path;
        } catch { toast('Upload failed'); return; }
      }

      const payload = {
        job_id: jobId,
        cover_letter: document.getElementById('a_cover').value,
        resume_path,
        // (optional) enrich payload with skills/contact if your API accepts it:
        // meta: { phone: document.getElementById('a_phone').value, skills: document.getElementById('a_skills').value }
      };
      try{
        const j = await fetchJSON(`${API}/applications.php?action=apply`, {
          method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
        });
        if (j.ok) {
          document.getElementById('a_msg').style.display='inline-flex';
          setTimeout(()=>document.getElementById('a_msg').style.display='none', 2600);
          toast('Application submitted');
        }
      }catch(err){ toast('Could not submit: ' + err.message); }
    });
  }

  // Applied list
  async function loadApplied(){
    const el = document.getElementById('appliedList'); el.innerHTML='<div class="skel row"></div>';
    try{
      const d = await fetchJSON(`${API}/applications.php?action=list`);
      el.innerHTML='';
      (d.applications||[]).forEach(a=>{
        const s = (a.status||'submitted').toLowerCase();
        const div = document.createElement('div'); div.className='card';
        div.innerHTML = `<strong>${escapeHTML(a.title||a.job_title||'Job')}</strong> — ${escapeHTML(a.company||'')}
          <span class="badge ${s}" style="margin-left:8px">${s.replace('_',' ')}</span>
          <div class="meta"><i class="fa-regular fa-clock"></i> ${(a.created_at||'').toString().slice(0,16)}</div>`;
        el.appendChild(div);
      });
      if(!el.children.length) el.innerHTML = '<div class="badge">No applications yet.</div>';
      // Stats (basic derive)
      document.getElementById('statApplied').textContent = (d.applications||[]).length || 0;
      document.getElementById('statShortlisted').textContent = (d.applications||[]).filter(x=>String(x.status||'').toLowerCase().includes('short')).length;
      document.getElementById('statRejected').textContent = (d.applications||[]).filter(x=>String(x.status||'').toLowerCase().includes('reject')).length;
    }catch{
      el.innerHTML='<div class="badge">Could not load applications.</div>';
    }
  }
  loadApplied();

  // Nav
  document.querySelectorAll('.nav-item[data-page]').forEach(item => {
    item.addEventListener('click', () => {
      const page = item.getAttribute('data-page');
      document.querySelectorAll('.page').forEach(p => p.style.display = 'none');
      document.getElementById(page + 'Page').style.display = 'block';
      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      item.classList.add('active');
      if (page==='applied') loadApplied();
      if (page==='apply') document.getElementById('a_job')?.focus();
    });
  });

  // Profile save
  document.getElementById('p_save').addEventListener('click', async () => {
    const profileData = {
      name: document.getElementById('p_name').value,
      email: document.getElementById('p_email').value,
      phone: document.getElementById('p_phone').value,
      location: document.getElementById('p_location').value,
      skills: document.getElementById('p_skills').value,
      bio: document.getElementById('p_bio').value
    };
    try {
      const result = await fetchJSON(`${API}/profile.php?action=update`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(profileData)
      });
      if (result.ok) { showSaved(); toast('Profile saved'); }
    } catch (e) {
      // Fallback to localStorage
      localStorage.setItem('candidateProfile', JSON.stringify(profileData));
      showSaved(); toast('Saved locally');
    }
  });

  // Load profile
  try {
    const profile = await fetchJSON(`${API}/profile.php?action=get`);
    if (profile.user) fillProfile(profile.user);
  } catch (e) {
    const saved = localStorage.getItem('candidateProfile');
    if (saved) fillProfile(JSON.parse(saved));
  }

  // Theme toggle
  const themeBtn = document.getElementById('themeToggle');
  const themeKey = 'jobfind-theme';
  const current = localStorage.getItem(themeKey) || 'dark';
  setTheme(current);
  themeBtn.setAttribute('aria-pressed', current === 'dark' ? 'true' : 'false');
  themeBtn.addEventListener('click',()=>{
    const next = document.body.dataset.theme==='dark'?'light':'dark';
    setTheme(next); themeBtn.setAttribute('aria-pressed', next==='dark' ? 'true' : 'false');
  });

  // Notifications drawer
  document.getElementById('notifBtn').addEventListener('click', openNotifPanel);
})();

/* ====================== Globals ====================== */
function setTheme(mode){
  document.body.dataset.theme = mode;
  if (mode==='light'){
    // swap to light tokens (we already have body[data-theme="light"] vars)
  } else {
    // back to dark: nothing extra needed
  }
  localStorage.setItem('jobfind-theme', mode);
}

function showSaved(){
  const el = document.getElementById('p_saved');
  el.style.display='inline-flex';
  setTimeout(()=> el.style.display='none', 1800);
}

function fillProfile(u){
  document.getElementById('p_name').value = u.name || '';
  document.getElementById('p_email').value = u.email || '';
  document.getElementById('p_phone').value = u.phone || '';
  document.getElementById('p_location').value = u.location || '';
  document.getElementById('p_skills').value = u.skills || '';
  document.getElementById('p_bio').value = u.bio || '';
}

async function applyJob(jobId){
  if (!confirm('Apply to this job using your resume?')) return;
  try{
    const j = await fetchJSON(`${API}/applications.php?action=apply`,{
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ job_id:jobId, resume_path:null })
    });
    if (j.ok) toast('Applied!');
  }catch(err){ toast('Error: '+err.message); }
}

function openNotifPanel(){
  let p = document.getElementById('notifPanel');
  if (!p){
    p = document.createElement('div'); p.id='notifPanel';
    p.innerHTML = `
      <div class="head">
        <strong>Notifications</strong>
        <div style="display:flex;gap:8px">
          <button id="notifRefresh" class="btn small ghost">Refresh</button>
          <button id="notifClose" class="btn small">Close</button>
        </div>
      </div>
      <div id="notifList"></div>`;
    document.body.appendChild(p);
    document.getElementById('notifClose').addEventListener('click',()=> p.style.transform='translateX(100%)');
    document.getElementById('notifRefresh').addEventListener('click',()=> loadNotifs());
  }
  // load content
  loadNotifs();
  p.style.transform='translateX(0)';
}

async function loadNotifs(){
  const list = document.getElementById('notifList');
  list.innerHTML = '<div style="padding:12px" class="skel"></div><div style="padding:12px" class="skel"></div>';
  try{
    const data = await fetchJSON(`${API}/notifications.php?action=list`);
    list.innerHTML = '';
    (data.notifications||[]).forEach(n=>{
      const item = document.createElement('div');
      item.style.cssText = 'padding:12px;border:1px solid rgba(0,0,0,.10);border-radius:14px;margin:12px;background:#fff;color:#111;box-shadow:0 10px 24px rgba(22,28,58,.12)';
      item.innerHTML = `
        <div style="font-weight:800;margin-bottom:4px">${escapeHTML(n.title||'Update')}</div>
        <div style="color:#333;font-size:.98rem">${escapeHTML(n.message||'')}</div>
        <div style="font-size:.8rem;color:#757a8a;margin-top:6px">${(n.created_at||'').toString().slice(0,16)}</div>`;
      list.appendChild(item);
    });
    if (!list.children.length) list.innerHTML = '<div style="color:#444;padding:16px">No notifications</div>';
  }catch{
    list.innerHTML = '<div style="color:#444;padding:16px">Could not load notifications</div>';
  }
}
</script>
</body>
</html>
