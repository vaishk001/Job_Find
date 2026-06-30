<?php ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login | JobFind</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>
:root {
    --primary-color: #4361ee;
    --secondary-color: #4cc9f0;
    --accent-color: #f72585;
    --text-dark: #1f2937;
    --text-light: #6b7280;
    --background: #ffffff;
    --background-alt: #f8f9fa;
    --card-bg: rgba(255, 255, 255, 0.8);
    --border-color: rgba(255, 255, 255, 0.2);
    --glass-bg: rgba(255, 255, 255, 0.1);
    --glass-border: rgba(255, 255, 255, 0.2);
    --shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
    --shadow-hover: 0 8px 32px 0 rgba(31, 38, 135, 0.2);
    --gradient-primary: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
}

.dark-mode {
    --primary-color: #4cc9f0;
    --secondary-color: #4895ef;
    --accent-color: #f72585;
    --text-dark: #f8f9fa;
    --text-light: #e9ecef;
    --background: #121212;
    --background-alt: #1e1e1e;
    --card-bg: rgba(30, 30, 30, 0.8);
    --border-color: rgba(255, 255, 255, 0.1);
    --glass-bg: rgba(255, 255, 255, 0.05);
    --glass-border: rgba(255, 255, 255, 0.1);
    --shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);
    --shadow-hover: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
    transition: background-color 0.3s, color 0.3s, border-color 0.3s, transform 0.3s, box-shadow 0.3s;
}

body {
    background: var(--background);
    color: var(--text-dark);
    line-height: 1.6;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background-image: 
        radial-gradient(at 47% 33%, hsl(220, 80%, 90%) 0, transparent 59%),
        radial-gradient(at 82% 65%, hsl(200, 80%, 90%) 0, transparent 55%);
}

.dark-mode body {
    background-image: 
        radial-gradient(at 47% 33%, hsl(220, 30%, 15%) 0, transparent 59%),
        radial-gradient(at 82% 65%, hsl(200, 30%, 15%) 0, transparent 55%);
}

.auth-container {
    display: flex;
    min-height: 100vh;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.auth-card {
    background: var(--card-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 40px;
    width: 100%;
    max-width: 450px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
    text-align: center;
}

.auth-header {
    margin-bottom: 30px;
}

.auth-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 2rem;
    color: var(--primary-color);
}

.auth-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 10px;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-family: 'Poppins', sans-serif;
}

.auth-subtitle {
    color: var(--text-light);
    margin-bottom: 30px;
}

.auth-form {
    text-align: left;
}

.form-group {
    margin-bottom: 20px;
    position: relative;
}

.form-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--text-dark);
    display: flex;
    align-items: center;
}

.form-label i {
    margin-right: 10px;
    color: var(--primary-color);
}

.form-input {
    width: 100%;
    padding: 15px 15px 15px 45px;
    border-radius: 12px;
    border: 1px solid var(--border-color);
    background: var(--glass-bg);
    color: var(--text-dark);
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 42px;
    color: var(--text-light);
}

.btn {
    width: 100%;
    padding: 15px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    outline: none;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-primary {
    background: var(--gradient-primary);
    color: white;
    box-shadow: var(--shadow);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.auth-footer {
    margin-top: 25px;
    color: var(--text-light);
}

.auth-footer a {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
}

.auth-footer a:hover {
    text-decoration: underline;
}

.theme-toggle {
    position: fixed;
    top: 20px;
    right: 20px;
    background: var(--card-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 1px solid var(--border-color);
    color: var(--text-dark);
    font-size: 1.2rem;
    box-shadow: var(--shadow);
    z-index: 100;
}

.back-home {
    position: fixed;
    top: 20px;
    left: 20px;
    background: var(--card-bg);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 1px solid var(--border-color);
    color: var(--text-dark);
    font-size: 1.2rem;
    box-shadow: var(--shadow);
    z-index: 100;
    text-decoration: none;
}

.admin-note {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 15px;
    margin-top: 20px;
    font-size: 0.9rem;
    color: var(--text-light);
}

.admin-note i {
    color: var(--accent-color);
    margin-right: 8px;
}

@media (max-width: 768px) {
    .auth-card {
        padding: 30px 25px;
    }
    
    .auth-title {
        font-size: 1.8rem;
    }
}
</style>
</head>
<body class="light">
<a href="index.html" class="back-home" title="Back to Home">
    <i class="fas fa-arrow-left"></i>
</a>

<div class="theme-toggle" onclick="toggleDarkMode()">
    <i class="fas fa-moon"></i>
</div>

<div class="auth-container">
    <div class="auth-card glass">
        <div class="auth-header">
            <div class="auth-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h2 class="auth-title">Admin Login</h2>
            <p class="auth-subtitle">Access the JobFind administration panel</p>
        </div>

        <form id="loginForm" class="auth-form">
            <div class="form-group">
                <label class="form-label" for="adminEmail"><i class="fas fa-envelope"></i> Admin Email</label>
                <div class="input-wrapper">
                    <input id="adminEmail" name="email" placeholder="Admin email address" type="email" required class="form-input" autocomplete="username" />
                    <i class="fas fa-envelope input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="adminPassword"><i class="fas fa-lock"></i> Password</label>
                <div class="input-wrapper">
                    <input id="adminPassword" name="password" placeholder="Admin password" type="password" required class="form-input" autocomplete="current-password" />
                    <i class="fas fa-lock input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="loginInvite"><i class="fas fa-key"></i> Invitation Code (optional)</label>
                <div class="input-wrapper">
                    <input id="loginInvite" name="invite_code" placeholder="If required by policy" class="form-input" autocomplete="one-time-code" />
                    <i class="fas fa-key input-icon"></i>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i> Login to Admin Panel
            </button>

            <div class="admin-note">
                <i class="fas fa-info-circle"></i> Admin access is restricted to authorized personnel only.
            </div>
        </form>
    </div>
</div>

<script>
// Dark Mode Toggle
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const themeToggle = document.querySelector('.theme-toggle i');
    if (document.body.classList.contains('dark-mode')) {
        themeToggle.classList.remove('fa-moon');
        themeToggle.classList.add('fa-sun');
        localStorage.setItem('theme', 'dark');
    } else {
        themeToggle.classList.remove('fa-sun');
        themeToggle.classList.add('fa-moon');
        localStorage.setItem('theme', 'light');
    }
}

// Check for saved theme preference
if (localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark-mode');
    const themeToggle = document.querySelector('.theme-toggle i');
    themeToggle.classList.remove('fa-moon');
    themeToggle.classList.add('fa-sun');
}

// Form submission
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target).entries());
    data.role = 'admin'; // Explicitly set role to admin
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
    submitBtn.disabled = true;
    
    try {
        const res = await fetch('../api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const j = await res.json();
        
        if (j.ok) {
            submitBtn.innerHTML = '<i class="fas fa-check"></i> Login Successful!';
            
            // Check user role and redirect accordingly
            if (j.role === 'admin') {
                setTimeout(() => {
                    location.href = 'admin_dashboard.php'; // Admin dashboard
                }, 1000);
            } else {
                // This shouldn't happen for admin login, but handle it just in case
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                alert('Access denied. Admin credentials required.');
            }
        } else {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
            alert(j.error || 'Invalid admin credentials');
        }
    } catch (error) {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        alert('Network error. Please try again.');
    }
});
</script>
</body>
</html>