<?php
// admin_register.php - Admin registration with approval system
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Registration | JobFind</title>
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
    max-width: 500px;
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

.password-strength {
    margin-top: 8px;
    height: 6px;
    border-radius: 3px;
    background: var(--glass-bg);
    overflow: hidden;
}

.strength-meter {
    height: 100%;
    width: 0;
    border-radius: 3px;
    transition: width 0.3s ease, background 0.3s ease;
}

.strength-text {
    font-size: 0.8rem;
    margin-top: 5px;
    text-align: right;
    color: var(--text-light);
}

.terms {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 20px;
}

.terms input {
    margin-top: 5px;
}

.terms label {
    font-size: 0.9rem;
    color: var(--text-light);
    line-height: 1.4;
}

.terms a {
    color: var(--primary-color);
    text-decoration: none;
}

.terms a:hover {
    text-decoration: underline;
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

.invite-code {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 20px;
}

.invite-code h4 {
    margin-bottom: 10px;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 8px;
}

.invite-code p {
    font-size: 0.9rem;
    color: var(--text-light);
    margin-bottom: 10px;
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
                <i class="fas fa-user-shield"></i>
            </div>
            <h2 class="auth-title">Admin Registration</h2>
            <p class="auth-subtitle">Request access to the JobFind administration panel</p>
        </div>

        <div class="invite-code">
            <h4><i class="fas fa-key"></i> Invitation Code Required</h4>
            <p>Admin registration requires a valid invitation code from an existing administrator.</p>
        </div>

        <form id="registerForm" class="auth-form">
            <div class="form-group">
                <label class="form-label" for="adminName"><i class="fas fa-user-tie"></i> Full Name</label>
                <div class="input-wrapper">
                    <input id="adminName" name="name" placeholder="Enter your full name" required class="form-input" autocomplete="name" />
                    <i class="fas fa-user-tie input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="adminEmail"><i class="fas fa-envelope"></i> Email Address</label>
                <div class="input-wrapper">
                    <input id="adminEmail" name="email" placeholder="Enter your professional email" type="email" required class="form-input" autocomplete="email" />
                    <i class="fas fa-envelope input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="inviteCode"><i class="fas fa-key"></i> Invitation Code</label>
                <div class="input-wrapper">
                    <input id="inviteCode" name="invite_code" placeholder="Enter invitation code" required class="form-input" autocomplete="one-time-code" />
                    <i class="fas fa-key input-icon"></i>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="password"><i class="fas fa-lock"></i> Password</label>
                <div class="input-wrapper">
                    <input name="password" id="password" placeholder="Create a strong password" type="password" required class="form-input" autocomplete="new-password" />
                    <i class="fas fa-lock input-icon"></i>
                </div>
                <div class="password-strength">
                    <div class="strength-meter" id="strengthMeter"></div>
                </div>
                <div class="strength-text" id="strengthText">Password strength</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirmPassword"><i class="fas fa-lock"></i> Confirm Password</label>
                <div class="input-wrapper">
                    <input id="confirmPassword" name="confirm_password" placeholder="Confirm your password" type="password" required class="form-input" autocomplete="new-password" />
                    <i class="fas fa-lock input-icon"></i>
                </div>
            </div>

            <div class="terms">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">I agree to the <a href="#">Admin Terms of Service</a> and <a href="#">Privacy Policy</a></label>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-user-shield"></i> Request Admin Access
            </button>

            <div class="admin-note">
                <i class="fas fa-info-circle"></i> Your registration will be reviewed by a system administrator. You will receive an email once your account is approved.
            </div>

            <div class="auth-footer">
                <p>Already have an admin account? <a href="admin_login.php">Sign in here</a></p>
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

// Password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const meter = document.getElementById('strengthMeter');
    const text = document.getElementById('strengthText');
    
    // Reset
    meter.style.width = '0';
    text.textContent = 'Password strength';
    text.style.color = 'var(--text-light)';
    
    if (password.length === 0) return;
    
    // Check password strength
    let strength = 0;
    
    // Length check
    if (password.length > 7) strength += 1;
    
    // Contains both lower and uppercase characters
    if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength += 1;
    
    // Contains numbers
    if (password.match(/([0-9])/)) strength += 1;
    
    // Contains special characters
    if (password.match(/([!,@,#,$,%,^,&,*,?,_,~])/)) strength += 1;
    
    // Update meter and text
    const width = (strength / 4) * 100;
    meter.style.width = `${width}%`;
    
    if (strength === 0) {
        meter.style.background = 'var(--accent-color)';
        text.textContent = 'Very weak';
        text.style.color = 'var(--accent-color)';
    } else if (strength === 1) {
        meter.style.background = '#ff4d4d';
        text.textContent = 'Weak';
        text.style.color = '#ff4d4d';
    } else if (strength === 2) {
        meter.style.background = '#ffa64d';
        text.textContent = 'Medium';
        text.style.color = '#ffa64d';
    } else if (strength === 3) {
        meter.style.background = '#33cc33';
        text.textContent = 'Strong';
        text.style.color = '#33cc33';
    } else {
        meter.style.background = '#00b300';
        text.textContent = 'Very strong';
        text.style.color = '#00b300';
    }
});

// Form validation
document.getElementById('registerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    // Check if terms are accepted
    if (!document.getElementById('terms').checked) {
        alert('Please accept the Admin Terms of Service and Privacy Policy');
        return;
    }
    
    // Check if passwords match
    const password = document.querySelector('input[name="password"]').value;
    const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
    
    if (password !== confirmPassword) {
        alert('Passwords do not match. Please try again.');
        return;
    }
    
    const fd = new FormData(e.target);
    const formData = Object.fromEntries(fd.entries());
    
    // Add role to the data
    formData.role = 'admin';
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting Request...';
    submitBtn.disabled = true;
    
    try {
        const res = await fetch('/job/api/auth.php?action=admin_register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        let j;
        const ct = res.headers.get('content-type') || '';
        if (ct.includes('application/json')) {
            j = await res.json();
        } else {
            const txt = await res.text();
            throw new Error(txt || 'Unexpected server response');
        }
        
        if (j.ok) {
            submitBtn.innerHTML = '<i class="fas fa-check"></i> Request Submitted!';
            setTimeout(() => {
                alert('Your admin registration request has been submitted for approval. You will receive an email once your account is activated.');
                location.href = 'admin_login.php';
            }, 1000);
        } else {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
            alert(j.error || 'Registration failed. Please check your invitation code and try again.');
        }
    } catch (error) {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        alert('Network error. Please try again. ' + (error && error.message ? ('\n' + error.message) : ''));
    }
});
</script>
</body>
</html>