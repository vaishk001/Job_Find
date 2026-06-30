<?php
// public/profile.php - Candidate profile edit with resume preview & auto-fill
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Profile — Candidate</title>
<link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body class="light">
<div class="app" style="align-items:flex-start;">
  <aside class="sidebar">
    <div class="brand">JobPortal</div>
    <nav>
      <a class="nav-item" href="candidate_dashboard.php"><span class="icon">🏠</span><span class="label">Dashboard</span></a>
      <a class="nav-item active"><span class="icon">👤</span><span class="label">Profile</span></a>
      <a class="nav-item" id="logoutBtn"><span class="icon">🔓</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <section class="main" style="padding-top:24px">
    <header class="main-header">
      <h2>Edit Profile</h2>
      <div class="header-actions">
        <button id="themeToggle" class="btn ghost">Dark</button>
      </div>
    </header>

    <div class="main-content">
      <div class="grid">
        <div class="card glass">
          <h3>Profile Details</h3>
          <form id="profileForm">
            <input name="name" id="name" placeholder="Full name" required />
            <input name="email" id="email" placeholder="Email" disabled />
            <input name="location" id="location" placeholder="Location" />
            <input name="experience" id="experience" placeholder="Years experience" type="number" />
            <textarea name="skills" id="skills" placeholder="Skills, comma separated" rows="4"></textarea>
            <div style="display:flex;gap:8px">
              <button class="btn primary" type="submit">Save Profile</button>
              <button type="button" id="autofillBtn" class="btn ghost">Auto-fill from saved data</button>
            </div>
          </form>
        </div>

        <div class="card glass">
          <h3>Resume</h3>
          <form id="resumeForm" enctype="multipart/form-data">
            <input type="file" name="resume" id="resumeFile" accept=".pdf,.doc,.docx" />
            <div id="resumePreview" style="margin-top:12px;color:var(--muted)">No resume uploaded</div>
            <div style="display:flex;gap:8px;margin-top:12px">
              <button type="button" id="uploadResumeBtn" class="btn primary">Upload Resume</button>
              <button type="button" id="removeResumeBtn" class="btn outline">Remove</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
</div>

<script src="assets/js/main.js"></script>
<script>
(async function(){
  // guard
  const me = await fetch('/api/auth.php?action=me').then(r=>r.json()).catch(()=>null);
  if(!me || me.error) { location.href='candidate_login.php'; return; }

  // load profile data
  async function loadProfile(){
    const res = await fetch('/api/profile.php?action=me');
    const j = await res.json();
    const u = j.user;
    document.getElementById('name').value = u.name || '';
    document.getElementById('email').value = u.email || me.user.email || '';
    document.getElementById('location').value = u.location || '';
    document.getElementById('experience').value = u.experience || '';
    document.getElementById('skills').value = u.skills || '';
    if (u.resume_path) {
      document.getElementById('resumePreview').innerHTML = `<a href="${u.resume_path}" target="_blank">View Resume</a>`;
    } else {
      document.getElementById('resumePreview').textContent = 'No resume uploaded';
    }
  }

  await loadProfile();

  document.getElementById('profileForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target).entries());
    const res = await fetch('/api/profile.php?action=update',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
    const j = await res.json();
    if (j.ok) alert('Profile updated');
  });

  // Auto-fill simply re-loads stored user info (scaffold for more advanced parsing)
  document.getElementById('autofillBtn').addEventListener('click', async ()=>{
    // In this scaffold, auto-fill pulls stored profile fields (skills/location/experience).
    // For resume parsing, you'd integrate an OCR/text-extraction service.
    await loadProfile();
    alert('Auto-filled from saved profile data.');
  });

  // Upload resume via upload_resume.php endpoint
  document.getElementById('uploadResumeBtn').addEventListener('click', async ()=>{
    const f = document.getElementById('resumeFile').files[0];
    if (!f) return alert('Select a file');
    const fd = new FormData();
    fd.append('resume', f);
    const res = await fetch('/upload_resume.php', {method:'POST', body: fd});
    const j = await res.json();
    if (j.ok) {
      // notify profile API of path
      await fetch('/api/profile.php?action=set_resume', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:j.path})});
      document.getElementById('resumePreview').innerHTML = `<a href="${j.path}" target="_blank">View Resume</a>`;
      alert('Uploaded');
    } else {
      alert('Upload error: ' + (j.error||''));
    }
  });

  document.getElementById('removeResumeBtn').addEventListener('click', async ()=>{
    if (!confirm('Remove saved resume?')) return;
    await fetch('/api/profile.php?action=set_resume',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({path:null})});
    document.getElementById('resumePreview').textContent = 'No resume uploaded';
  });

  document.getElementById('logoutBtn').addEventListener('click', async ()=>{ await fetch('/api/auth.php?action=logout',{method:'POST'}); location.href='index.html'; });

})();
</script>
</body>
</html>