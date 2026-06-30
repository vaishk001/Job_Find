<?php
// public/manage_jobs.php - Admin Manage Jobs UI
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Manage Jobs — Admin</title>
<link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body class="light">
<div class="app">
  <aside class="sidebar">
    <div class="brand">JobPortal Admin</div>
    <nav>
      <a class="nav-item active" data-page="manage-jobs"><span class="icon">📝</span><span class="label">Manage Jobs</span></a>
      <a class="nav-item" data-page="applications"><span class="icon">📨</span><span class="label">Applications</span></a>
      <a class="nav-item" id="logoutBtn"><span class="icon">🔓</span><span class="label">Logout</span></a>
    </nav>
  </aside>

  <section class="main">
    <header class="main-header">
      <h2>Manage Jobs</h2>
      <div class="header-actions">
        <button id="newJobBtn" class="btn primary">+ New Job</button>
        <button id="themeToggle" class="btn ghost">Dark</button>
      </div>
    </header>

    <div class="main-content">
      <div id="jobsContainer" class="grid"></div>

      <!-- Modal / Form -->
      <div id="jobModal" class="glass" style="position:fixed;left:50%;top:50%;transform:translate(-50%,-50%) scale(0.9);min-width:320px;display:none;z-index:999;">
        <form id="jobForm" style="padding:16px">
          <input type="hidden" name="id" id="job_id" />
          <h3 id="jobFormTitle">New Job</h3>
          <input name="title" id="title" placeholder="Title" required />
          <input name="company" id="company" placeholder="Company" required />
          <textarea name="description" id="description" placeholder="Description" rows="6"></textarea>
          <input name="category" id="category" placeholder="Category" />
          <input name="location" id="location" placeholder="Location" />
          <input name="salary_min" id="salary_min" placeholder="Salary min" type="number" />
          <input name="salary_max" id="salary_max" placeholder="Salary max" type="number" />
          <input name="experience_required" id="experience_required" placeholder="Experience required (years)" type="number" />
          <div style="display:flex;gap:8px;margin-top:8px">
            <button type="submit" class="btn primary">Save</button>
            <button type="button" id="cancelJob" class="btn ghost">Cancel</button>
          </div>
        </form>
      </div>

    </div>
  </section>
</div>

<script src="assets/js/main.js"></script>
<script>
(async function(){
  // simple guard
  const me = await fetch('/api/auth.php?action=me').then(r=>r.json()).catch(()=>null);
  if(!me || me.error || me.user.role !== 'admin'){ location.href='admin_login.php'; return; }

  const jobsContainer = document.getElementById('jobsContainer');
  async function loadJobs(){
    jobsContainer.innerHTML = '<div class="card glass">Loading jobs...</div>';
    const res = await fetch('/api/jobs.php?action=list');
    const j = await res.json();
    jobsContainer.innerHTML = '';
    (j.jobs || []).forEach(job => {
      const div = document.createElement('div');
      div.className = 'card glass';
      div.innerHTML = `<h4>${job.title} <small>${job.company}</small></h4>
        <p>${job.description.slice(0,150)}...</p>
        <p><strong>${job.location}</strong> • ${job.category} • Exp: ${job.experience_required}y</p>
        <div style="display:flex;gap:8px">
          <button class="btn" onclick="editJob(${job.id})">Edit</button>
          <button class="btn ghost" onclick="toggleJob(${job.id},${job.is_active?0:1})">${job.is_active? 'Disable' : 'Enable'}</button>
          <button class="btn outline" onclick="deleteJob(${job.id})">Delete</button>
        </div>`;
      jobsContainer.appendChild(div);
    });
  }

  window.editJob = async function(id){
    const res = await fetch('/api/jobs.php?action=get&id='+id);
    const j = await res.json();
    if(!j.job) return alert('Not found');
    document.getElementById('jobFormTitle').textContent = 'Edit Job';
    document.getElementById('job_id').value = j.job.id;
    document.getElementById('title').value = j.job.title;
    document.getElementById('company').value = j.job.company;
    document.getElementById('description').value = j.job.description;
    document.getElementById('category').value = j.job.category;
    document.getElementById('location').value = j.job.location;
    document.getElementById('salary_min').value = j.job.salary_min;
    document.getElementById('salary_max').value = j.job.salary_max;
    document.getElementById('experience_required').value = j.job.experience_required;
    showModal();
  }

  window.toggleJob = async function(id, to){
    await fetch('/api/jobs.php?action=toggle',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({job_id:id,is_active:to})});
    await loadJobs();
  }

  window.deleteJob = async function(id){
    if(!confirm('Delete job?')) return;
    await fetch('/api/jobs.php?action=delete',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id})});
    await loadJobs();
  }

  // modal helpers
  const modal = document.getElementById('jobModal');
  function showModal(){ modal.style.display='block'; setTimeout(()=>modal.style.transform='translate(-50%,-50%) scale(1)',10);}
  function hideModal(){ modal.style.transform='translate(-50%,-50%) scale(0.9)'; setTimeout(()=>modal.style.display='none',200); }

  document.getElementById('newJobBtn').addEventListener('click', () => {
    document.getElementById('jobFormTitle').textContent = 'New Job';
    document.getElementById('jobForm').reset();
    document.getElementById('job_id').value = '';
    showModal();
  });
  document.getElementById('cancelJob').addEventListener('click', hideModal);

  document.getElementById('jobForm').addEventListener('submit', async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd.entries());
    if (data.id) {
      await fetch('/api/jobs.php?action=edit',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
    } else {
      await fetch('/api/jobs.php?action=create',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
    }
    hideModal();
    await loadJobs();
  });

  // initial load
  await loadJobs();

  // handle logout
  document.getElementById('logoutBtn').addEventListener('click', async ()=>{ await fetch('/api/auth.php?action=logout',{method:'POST'}); location.href='index.html'; });

  // listen for realtime updates via pusher (in main.js)
  window.addEventListener('job-updated', (e)=> { loadJobs(); });

})();
</script>
</body>
</html>