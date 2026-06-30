document.addEventListener('DOMContentLoaded', () => {
  const appsGrid = document.getElementById('appsGrid');
  const searchInput = document.getElementById('searchInput');
  const keywordInput = document.getElementById('keywordInput');
  const statusFilter = document.getElementById('statusFilter');
  const applyFilters = document.getElementById('applyFilters');
  const clearFilters = document.getElementById('clearFilters');
  const bulkShortlist = document.getElementById('bulkShortlist');
  const bulkReject = document.getElementById('bulkReject');
  const exportCsv = document.getElementById('exportCsv');
  const pendingBadge = document.getElementById('pendingBadge');
  const openNotif = document.getElementById('openNotif');
  const notifBadge = document.getElementById('notifBadge');

  // Notification slide-out panel
  let notifPanel = document.querySelector('.notif-panel');
  if (!notifPanel) {
    notifPanel = document.createElement('div');
    notifPanel.className = 'notif-panel';
    notifPanel.innerHTML = `
      <div class="notif-header">
        <h3 style="margin:0;">Notifications</h3>
        <div style="display:flex; gap:8px;">
          <button id="markAllRead" class="btn-soft"><i class="fas fa-check-double"></i> Mark all read</button>
          <button id="closeNotif" class="btn-soft"><i class="fas fa-times"></i></button>
        </div>
      </div>
      <div class="notif-list" id="notifList"></div>
    `;
    document.body.appendChild(notifPanel);
  }

  async function fetchJSON(url, options = {}) {
    const res = await fetch(url, options);
    if (!res.ok) throw new Error(await res.text());
    return res.json();
  }

  async function loadNotifications() {
    try {
      const data = await fetchJSON('/job/api/notifications.php?action=count&unread=1');
      const count = Number(data.count ?? data.unread_count ?? 0);
      if (count > 0) {
        notifBadge.textContent = String(count);
        notifBadge.style.display = 'inline-block';
      } else {
        notifBadge.style.display = 'none';
      }
    } catch (_) { /* ignore */ }
  }

  async function openNotificationsPanel() {
    try {
      const data = await fetchJSON('/job/api/notifications.php?action=list');
      const list = document.getElementById('notifList');
      list.innerHTML = '';
      (data.notifications || []).forEach(n => {
        const item = document.createElement('div');
        item.className = 'notif-item';
        item.innerHTML = `
          <div style="display:flex; justify-content:space-between; gap:8px;">
            <div>
              <div style="font-weight:600;">${n.title ?? 'Update'}</div>
              <div style="font-size:0.9rem; opacity:0.8;">${n.message}</div>
            </div>
            <div style="white-space:nowrap; font-size:0.85rem; opacity:0.7;">${(n.created_at || '').toString().slice(0,16)}</div>
          </div>
        `;
        list.appendChild(item);
      });
      notifPanel.classList.add('open');
    } catch (_) {
      notifPanel.classList.add('open');
    }
  }

  function closeNotificationsPanel() {
    notifPanel.classList.remove('open');
  }

  // Applications
  let allApplications = [];

  function renderApplications(apps) {
    appsGrid.innerHTML = '';
    apps.forEach(a => {
      const status = (a.status || '').replace(/\s+/g, '_');
      const skillsRaw = a.skills || a.user_skills || '';
      const skills = Array.isArray(skillsRaw) ? skillsRaw : String(skillsRaw || '').split(',').map(s => s.trim()).filter(Boolean);
      const role = a.title || a.job_title || '—';
      const name = a.candidate_name || a.name || 'Candidate';
      const exp = a.experience || a.user_experience || '';
      const resume = a.resume_path || a.user_resume || '';

      const card = document.createElement('div');
      card.className = 'app-card glass-card';
      card.innerHTML = `
        <input type="checkbox" class="checkbox" data-app-id="${a.id || a.application_id}">
        <div class="app-header">
          <div style="font-weight:700;">${name}</div>
          <span class="status-badge status-${status}">${status.replace(/_/g,' ') || 'submitted'}</span>
        </div>
        <div style="color:#6b7280; font-size:0.95rem;">Role: <strong>${role}</strong></div>
        <div style="color:#6b7280; font-size:0.95rem;">Experience: <strong>${exp || '—'}</strong></div>
        ${skills.length ? `<div class="skills">${skills.map(s => `<span class="skill">${s}</span>`).join('')}</div>` : ''}
        <div class="app-actions">
          <button class="btn-soft" data-status="shortlisted" data-id="${a.id || a.application_id}"><i class="fas fa-check"></i> Shortlist</button>
          <button class="btn-soft" data-status="rejected" data-id="${a.id || a.application_id}"><i class="fas fa-times"></i> Reject</button>
          <button class="btn-soft" data-status="under_review" data-id="${a.id || a.application_id}"><i class="fas fa-hourglass-half"></i> Pending</button>
          ${resume ? `<a class="btn-soft" href="${resume}" target="_blank"><i class="fas fa-file-pdf"></i> Resume</a>` : ''}
        </div>
      `;
      appsGrid.appendChild(card);
    });
  }

  function applyClientFilters() {
    const q = (searchInput.value || '').toLowerCase();
    const kw = (keywordInput.value || '').toLowerCase();
    const st = statusFilter.value;
    const filtered = allApplications.filter(a => {
      const hay = [a.candidate_name, a.name, a.email, a.title, a.job_title].filter(Boolean).join(' ').toLowerCase();
      const okSearch = q ? hay.includes(q) : true;
      const okStatus = st ? (a.status === st) : true;
      const skillsRaw = a.skills || a.user_skills || a.cover_letter || '';
      const okKw = kw ? String(skillsRaw).toLowerCase().includes(kw) : true;
      return okSearch && okStatus && okKw;
    });
    renderApplications(filtered);
  }

  async function loadApplications() {
    try {
      const params = new URLSearchParams();
      if (statusFilter.value) params.set('status', statusFilter.value);
      if (searchInput.value) params.set('search', searchInput.value);
      const data = await fetchJSON(`/job/api/applications.php?action=list&${params.toString()}`);
      const apps = data.applications || [];
      allApplications = apps;
      // Pending badge
      const pending = apps.filter(a => a.status === 'submitted' || a.status === 'under_review').length;
      pendingBadge.textContent = `Pending: ${pending}`;
      // Render
      applyClientFilters();
      // Chart
      drawChart(apps);
    } catch (err) {
      appsGrid.innerHTML = '<div style="opacity:0.7;">Failed to load applications.</div>';
    }
  }

  async function updateStatus(appIds, status) {
    const ids = Array.isArray(appIds) ? appIds : [appIds];
    for (const id of ids) {
      try {
        await fetchJSON('/job/api/applications.php?action=update_status', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ app_id: Number(id), status })
        });
      } catch (_) { /* continue */ }
    }
    await loadApplications();
  }

  function selectedAppIds() {
    return Array.from(document.querySelectorAll('.checkbox:checked')).map(c => c.getAttribute('data-app-id'));
  }

  // Export CSV of filtered list
  function exportToCsv() {
    const rows = [['Name','Role','Status','Email','Skills']];
    const cards = allApplications.filter(a => true);
    cards.forEach(a => {
      rows.push([
        a.candidate_name || a.name || '',
        a.title || a.job_title || '',
        a.status || '',
        a.candidate_email || a.email || '',
        Array.isArray(a.skills) ? a.skills.join('|') : (a.skills || a.user_skills || '')
      ]);
    });
    const csv = rows.map(r => r.map(v => '"' + String(v).replace(/"/g,'""') + '"').join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'applications.csv'; a.click();
    URL.revokeObjectURL(url);
  }

  // Chart.js Pie
  let chart;
  function drawChart(apps) {
    const counts = { submitted:0, under_review:0, shortlisted:0, rejected:0, hired:0 };
    apps.forEach(a => { if (counts[a.status] !== undefined) counts[a.status]++; });
    const ctx = document.getElementById('appsPie');
    if (!ctx) return;
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
      type: 'pie',
      data: {
        labels: ['Submitted','Under Review','Shortlisted','Rejected','Hired'],
        datasets: [{
          data: [counts.submitted, counts.under_review, counts.shortlisted, counts.rejected, counts.hired],
          backgroundColor: ['#eef2ff','#fff7ed','#ecfeff','#fee2e2','#ecfdf5'],
          borderColor: ['#c7d2fe','#fed7aa','#a5f3fc','#fecaca','#a7f3d0']
        }]
      },
      options: { plugins: { legend: { position: 'bottom' } } }
    });
  }

  // Job toggle buttons
  function wireJobToggles() {
    document.querySelectorAll('[data-job-toggle]').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = Number(btn.getAttribute('data-id'));
        const active = Number(btn.getAttribute('data-active'));
        try {
          await fetchJSON('/job/api/jobs.php?action=toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ job_id: id, is_active: active ? 0 : 1 })
          });
          // Update UI label quickly
          btn.setAttribute('data-active', active ? '0' : '1');
          btn.innerHTML = `<i class="fas fa-power-off"></i> ${active ? 'Enable' : 'Disable'}`;
        } catch (_) { /* ignore */ }
      });
    });
  }

  // Events
  applyFilters.addEventListener('click', () => applyClientFilters());
  clearFilters.addEventListener('click', () => { searchInput.value = ''; keywordInput.value=''; statusFilter.value=''; applyClientFilters(); });
  appsGrid.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-status]');
    if (btn) {
      const id = btn.getAttribute('data-id');
      const status = btn.getAttribute('data-status');
      updateStatus(id, status);
    }
  });
  bulkShortlist.addEventListener('click', () => {
    const ids = selectedAppIds(); if (ids.length) updateStatus(ids, 'shortlisted');
  });
  bulkReject.addEventListener('click', () => {
    const ids = selectedAppIds(); if (ids.length) updateStatus(ids, 'rejected');
  });
  exportCsv.addEventListener('click', exportToCsv);

  openNotif.addEventListener('click', openNotificationsPanel);
  document.body.addEventListener('click', (e) => {
    if (e.target.id === 'closeNotif') closeNotificationsPanel();
    if (e.target.id === 'markAllRead') {
      fetch('/job/api/notifications.php?action=mark_read', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: 0 }) })
        .then(() => loadNotifications());
    }
  });

  // Navigation
  document.querySelectorAll('[data-section]').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const section = e.target.closest('a').getAttribute('data-section');
      
      // Hide all sections
      document.querySelectorAll('.admin-section').forEach(s => s.style.display = 'none');
      
      // Show selected section
      if (section === 'dashboard') {
        document.querySelector('.admin-section:not([id$="Section"])').style.display = 'block';
        document.getElementById('analyticsSection').style.display = 'block';
      } else {
        document.getElementById(section + 'Section').style.display = 'block';
      }
      
      // Update active nav
      document.querySelectorAll('.sidebar a').forEach(a => a.parentElement.classList.remove('active'));
      e.target.closest('li').classList.add('active');
      
      // Load section-specific data
      if (section === 'jobs') loadJobs();
      if (section === 'users') loadUsers();
    });
  });

  // Logout
  document.getElementById('logoutBtn').addEventListener('click', async (e) => {
    e.preventDefault();
    try {
      await fetch('/job/api/auth.php?action=logout', { method: 'POST' });
      window.location.href = 'index.html';
    } catch (e) {
      window.location.href = 'index.html';
    }
  });

  // Load jobs for jobs section
  async function loadJobs() {
    try {
      const data = await fetchJSON('/job/api/jobs.php?action=list');
      const jobsList = document.getElementById('jobsList');
      jobsList.innerHTML = '';
      
      (data.jobs || []).forEach(job => {
        const card = document.createElement('div');
        card.className = 'app-card glass-card';
        card.innerHTML = `
          <div class="app-header">
            <div style="font-weight:700;">${job.title}</div>
            <span class="status-badge ${job.status === 'active' ? 'status-shortlisted' : 'status-rejected'}">${job.status}</span>
          </div>
          <div style="color:#6b7280; font-size:0.95rem;">Company: <strong>${job.company}</strong></div>
          <div style="color:#6b7280; font-size:0.95rem;">Location: <strong>${job.location}</strong></div>
          <div class="app-actions">
            <button class="btn-soft" onclick="editJob(${job.id || job.job_id})"><i class="fas fa-edit"></i> Edit</button>
            <button class="btn-soft" data-job-toggle data-id="${job.id || job.job_id}" data-active="${job.status === 'active' ? '1' : '0'}">
              <i class="fas fa-power-off"></i> ${job.status === 'active' ? 'Disable' : 'Enable'}
            </button>
            <button class="btn-soft" onclick="deleteJob(${job.id || job.job_id})"><i class="fas fa-trash"></i> Delete</button>
          </div>
        `;
        jobsList.appendChild(card);
      });
      wireJobToggles();
    } catch (err) {
      document.getElementById('jobsList').innerHTML = '<div style="opacity:0.7;">Failed to load jobs.</div>';
    }
  }

  // Load users
  async function loadUsers() {
    try {
      const search = document.getElementById('userSearch').value.trim();
      const role = document.getElementById('userRole').value;
      
      const params = new URLSearchParams();
      if (search) params.set('search', search);
      if (role) params.set('role', role);
      
      const data = await fetchJSON(`/job/api/users.php?action=list&${params.toString()}`);
      const usersList = document.getElementById('usersList');
      usersList.innerHTML = '';
      
      (data.users || []).forEach(user => {
        const card = document.createElement('div');
        card.className = 'app-card glass-card';
        card.innerHTML = `
          <div class="app-header">
            <div style="font-weight:700;">${user.name}</div>
            <span class="status-badge ${user.role === 'admin' ? 'status-shortlisted' : 'status-submitted'}">${user.role}</span>
          </div>
          <div style="color:#6b7280; font-size:0.95rem;">Email: <strong>${user.email}</strong></div>
          <div style="color:#6b7280; font-size:0.95rem;">Status: <strong>${user.status || 'active'}</strong></div>
          <div class="app-actions">
            <button class="btn-soft" onclick="toggleUserStatus(${user.user_id || user.id})">
              <i class="fas fa-user-${user.status === 'active' ? 'slash' : 'check'}"></i> 
              ${user.status === 'active' ? 'Deactivate' : 'Activate'}
            </button>
          </div>
        `;
        usersList.appendChild(card);
      });
    } catch (err) {
      document.getElementById('usersList').innerHTML = '<div style="opacity:0.7;">Failed to load users.</div>';
    }
  }

  // Settings
  async function saveSettings() {
    const settings = {
      system_name: document.getElementById('sysName').value,
      max_upload: document.getElementById('maxUpload').value,
      auto_approve: document.getElementById('autoApprove').value
    };
    
    try {
      await fetchJSON('/job/api/settings.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(settings)
      });
      alert('Settings saved successfully!');
    } catch (err) {
      alert('Failed to save settings.');
    }
  }

  // Job management functions
  window.showAddJobForm = () => {
    // Simple prompt for demo - in real app, show a modal
    const title = prompt('Job Title:');
    const company = prompt('Company:');
    const location = prompt('Location:');
    const description = prompt('Description:');
    
    if (title && company && location && description) {
      fetchJSON('/job/api/jobs.php?action=create', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, company, location, description })
      }).then(() => {
        loadJobs();
        alert('Job created successfully!');
      }).catch(() => alert('Failed to create job.'));
    }
  };

  window.editJob = (jobId) => {
    alert('Edit job ' + jobId + ' (implement modal form)');
  };

  window.deleteJob = async (jobId) => {
    if (confirm('Are you sure you want to delete this job?')) {
      try {
        await fetchJSON('/job/api/jobs.php?action=delete', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: jobId })
        });
        loadJobs();
        alert('Job deleted successfully!');
      } catch (err) {
        alert('Failed to delete job.');
      }
    }
  };

  window.toggleUserStatus = async (userId) => {
    try {
      await fetchJSON('/job/api/users.php?action=toggle_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId })
      });
      loadUsers();
    } catch (err) {
      alert('Failed to toggle user status.');
    }
  };

  // Init
  loadNotifications();
  loadApplications().then(() => wireJobToggles());
});


