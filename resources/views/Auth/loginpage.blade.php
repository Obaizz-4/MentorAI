<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MentorAI · join as student or tutor</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Inter, matches landing) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1e293b;        /* dark navy */
            --secondary: #4f46e5;      /* indigo */
            --accent: #7c3aed;          /* purple */
            --light: #f8fafc;
            --dark: #0f172a;
            --success: #10b981;
            --student: #4f46e5;
            --tutor: #10b981;
            --admin: #8b5cf6;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
            min-height: 100vh;
            color: #1e293b;
            line-height: 1.5;
            overflow-x: hidden;
        }
        
        /* Navbar (MentorAI style) */
        .navbar {
            background-color: rgba(255,255,255,0.75) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 20px rgba(0,20,50,0.05);
            padding: 0.8rem 0;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: #1e293b !important;
        }
        .navbar-brand i {
            color: var(--secondary);
        }
        .nav-link {
            color: #1e293b !important;
            font-weight: 500;
        }
        .nav-link:hover {
            color: var(--secondary) !important;
        }
        .navbar .btn-outline-custom {
            border: 2px solid var(--secondary);
            border-radius: 40px;
            color: #1e293b;
            font-weight: 600;
            padding: 8px 24px;
        }
        .navbar .btn-outline-custom:hover {
            background: var(--secondary);
            color: white;
        }
        
        /* Main auth container */
        .main-container {
            min-height: calc(100vh - 140px);
            display: flex;
            flex-direction: column;
        }
        .auth-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }
        .auth-container {
            width: 100%;
            max-width: 1300px;
            background: white;
            border-radius: 40px;
            box-shadow: 0 30px 60px -15px rgba(79,70,229,0.2);
            overflow: hidden;
            display: flex;
            min-height: 700px;
            max-height: 85vh;
        }
        
        /* Left side — mentorAI branding */
        .auth-left {
            flex: 1;
            background: linear-gradient(145deg, #1e293b, #0f172a);
            color: white;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .auth-left::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: radial-gradient(circle at 70% 30%, rgba(124,58,237,0.15), transparent 60%);
            pointer-events: none;
        }
        .auth-left > * {
            position: relative;
            z-index: 2;
        }
        .auth-left .logo {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        .auth-left .logo i {
            font-size: 2.8rem;
            color: #a78bfa;
            margin-right: 15px;
        }
        .auth-left .logo h1 {
            font-weight: 700;
            font-size: 2.2rem;
            margin: 0;
            background: linear-gradient(135deg, #ffffff, #e0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .auth-left-content h2 {
            font-size: 2.3rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        .auth-left-content p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
            color: #cbd5e1;
        }
        .features-list {
            list-style: none;
            padding: 0;
            margin-bottom: 40px;
        }
        .features-list li {
            margin-bottom: 16px;
            display: flex;
            align-items: center;
        }
        .features-list i {
            color: #a78bfa;
            margin-right: 15px;
            font-size: 1.2rem;
        }
        .stats {
            margin-top: 30px;
        }
        .stats h3 {
            font-size: 2.3rem;
            font-weight: 700;
            margin-bottom: 0;
            color: #a78bfa;
        }
        .stats p {
            color: #94a3b8;
            font-size: 0.9rem;
        }
        
        /* Right side scrollable forms */
        .auth-right {
            flex: 1;
            padding: 50px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            background: white;
        }
        
        /* Tabs */
        .auth-tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #e9eef2;
        }
        .auth-tab {
            padding: 12px 30px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            border-bottom: 3px solid transparent;
            color: #64748b;
        }
        .auth-tab.active {
            color: var(--secondary);
            border-bottom: 3px solid var(--secondary);
        }
        
        .auth-form {
            display: none;
        }
        .auth-form.active {
            display: block;
            animation: fadeSlide 0.4s ease;
        }
        @keyframes fadeSlide {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        
        .form-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: #0f172a;
        }
        .form-subtitle {
            color: #5b6e8c;
            margin-bottom: 30px;
        }
        
        /* user type selector (student / tutor) */
        .user-type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        .user-type-btn {
            flex: 1;
            padding: 16px;
            border: 2px solid #e2e8f0;
            border-radius: 24px;
            background: white;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .user-type-btn i {
            font-size: 2rem;
            margin-bottom: 8px;
        }
        .user-type-btn h5 {
            margin-bottom: 4px;
            font-weight: 600;
        }
        .user-type-btn p {
            font-size: 0.8rem;
            color: #5b6e8c;
            margin: 0;
        }
        .user-type-btn.student i { color: var(--student); }
        .user-type-btn.tutor i { color: var(--tutor); }
        .user-type-btn.active {
            border-color: var(--secondary);
            background: #f5f3ff;
        }
        
        /* form elements */
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 6px;
            color: #1e293b;
            font-size: 0.95rem;
        }
        .form-control {
            border-radius: 40px;
            padding: 12px 20px;
            border: 1px solid #e2e8f0;
            transition: 0.2s;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
        }
        .input-with-icon {
            position: relative;
        }
        .input-icon {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            color: white;
            font-weight: 600;
            padding: 14px;
            border-radius: 60px;
            width: 100%;
            transition: 0.2s;
            box-shadow: 0 10px 25px -8px rgba(79,70,229,0.4);
        }
        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 30px -8px #4f46e5;
        }
        .form-check-input:checked {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        .divider {
            text-align: center;
            margin: 25px 0;
            position: relative;
        }
        .divider:before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e2e8f0;
        }
        .divider span {
            background: white;
            padding: 0 15px;
            color: #64748b;
            font-size: 0.9rem;
        }
        .social-login {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        .social-btn {
            flex: 1;
            padding: 12px;
            border-radius: 40px;
            border: 1px solid #e2e8f0;
            background: white;
            transition: 0.2s;
            font-weight: 500;
            color: #1e293b;
        }
        .social-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        .social-btn i {
            margin-right: 8px;
        }
        .auth-footer a {
            color: var(--secondary);
            text-decoration: none;
            font-weight: 600;
        }
        .error {
            color: #ef4444;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        .alert {
            border-radius: 40px;
            padding: 14px 18px;
        }
        .form-section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #0f172a;
            display: flex;
            align-items: center;
        }
        .section-title i {
            margin-right: 10px;
            color: var(--secondary);
        }
        .footer {
            background: #0c1427;
            color: #b0bcd0;
            padding: 40px 0 20px;
        }
        .footer h5 {
            color: white;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .footer a {
            color: #b0bcd0;
            text-decoration: none;
        }
        .footer a:hover {
            color: white;
        }
        .copyright {
            border-top: 1px solid #1e2b41;
            margin-top: 30px;
            padding-top: 20px;
            text-align: center;
        }
        @media (max-width: 992px) {
            .auth-container {
                flex-direction: column;
                max-height: none;
            }
            .auth-left {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>

<!-- Navbar (MentorAI style, same as landing) -->
<nav class="navbar navbar-expand-lg navbar-light sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="#">
            <i class="bi bi-braces-asterisk me-2" style="color:#4f46e5;"></i>MentorAI
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="#">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Modules</a></li>
                <li class="nav-item"><a class="nav-link" href="#">How it works</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Pricing</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Contact</a></li>
            </ul>
            <div class="d-flex">
                <a href="#" class="btn btn-outline-custom me-2 d-none d-lg-inline-block" onclick="switchToLogin()">Sign In</a>
                <a href="#" class="btn btn-primary-custom d-none d-lg-inline-block" style="padding: 8px 28px;">Join now</a>
            </div>
        </div>
    </div>
</nav>

<!-- Main signup/login area -->
<div class="main-container">
    <div class="auth-wrapper">
        <div class="auth-container">
            <!-- Left static panel (MentorAI branding) -->
            <div class="auth-left">
                <div class="logo">
                    <i class="fas fa-robot"></i>
                    <h1>Mentor<span style="color:#a78bfa;">AI</span></h1>
                </div>
                <div class="auth-left-content">
                    <h2>Smart learning,<br>personalized tutors</h2>
                    <p>Join thousands of students & expert tutors using AI to connect, teach, and grow.</p>
                    <ul class="features-list">
                        <li><i class="fas fa-brain"></i> <span>AI weak‑spot analysis & tutor match</span></li>
                        <li><i class="fas fa-language"></i> <span>Multi‑language & timezone smart sync</span></li>
                        <li><i class="fas fa-video"></i> <span>Live video, recordings & chat</span></li>
                        <li><i class="fas fa-shield-alt"></i> <span>Verified tutors & secure payments</span></li>
                        <li><i class="fas fa-robot"></i> <span>24/7 AI chatbot assistance</span></li>
                    </ul>
                    <div class="stats">
                        <div class="row text-center">
                            <div class="col-4">
                                <h3>800+</h3>
                                <p>Expert Tutors</p>
                            </div>
                            <div class="col-4">
                                <h3>15k+</h3>
                                <p>Students</p>
                            </div>
                            <div class="col-4">
                                <h3>40+</h3>
                                <p>Subjects</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Right side forms (scrollable) -->
            <div class="auth-right">
                <div class="auth-tabs">
                    <div class="auth-tab active" data-tab="register">Register</div>
                    <div class="auth-tab" data-tab="login">Login</div>
                </div>

                <!-- REGISTRATION FORM (student/tutor) -->
                <div class="auth-form active" id="register-form">
                    <h2 class="form-title">Create your account</h2>
                    <p class="form-subtitle">Join as a student or a tutor — it's free to sign up</p>
                    
                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif
                    
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <div class="user-type-selector">
                        <div class="user-type-btn student active" data-type="student">
                            <i class="fas fa-user-graduate"></i>
                            <h5>Student</h5>
                            <p>I want to learn</p>
                        </div>
                        <div class="user-type-btn tutor" data-type="tutor">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <h5>Tutor</h5>
                            <p>I want to teach</p>
                        </div>
                    </div>
                    
                    <form id="registrationForm" method="POST" action="{{ route('user.register') }}">
                        @csrf
                        <input type="hidden" name="role" id="selectedRole" value="student">
                        
                        <div class="form-section">
                            <h4 class="section-title"><i class="fas fa-user-circle"></i> Personal info</h4>
                            <div class="form-group">
                                <label class="form-label">Full name</label>
                                <div class="input-with-icon">
                                    <input type="text" class="form-control" name="name" id="name" placeholder="e.g. Haniya" value="{{ old('name') }}" required>
                                    <i class="fas fa-user input-icon"></i>
                                </div>
                                <div class="error" id="nameError"></div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email address</label>
                                <div class="input-with-icon">
                                    <input type="email" class="form-control" name="email" id="email" placeholder="you@example.com" value="{{ old('email') }}" required>
                                    <i class="fas fa-envelope input-icon"></i>
                                </div>
                                <div class="error" id="emailError"></div>
                            </div>
                        </div>

                        <div class="form-section">
                            <h4 class="section-title"><i class="fas fa-lock"></i> Password</h4>
                            <div class="form-group">
                                <label class="form-label">Password</label>
                                <div class="input-with-icon">
                                    <input type="password" class="form-control" name="password" id="password" placeholder="Min. 8 characters" required>
                                    <i class="fas fa-lock input-icon"></i>
                                </div>
                                <div class="error" id="passwordError"></div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm password</label>
                                <div class="input-with-icon">
                                    <input type="password" class="form-control" name="password_confirmation" id="password_confirmation" placeholder="Re-enter password" required>
                                    <i class="fas fa-lock input-icon"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#">Terms</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary-custom" id="registerBtn">Create account</button>
                    </form>
                    
                    <div class="divider"><span>Or register with</span></div>
                    <div class="social-login">
                        <button class="social-btn" type="button"><i class="fab fa-google text-danger"></i> Google</button>
                        <button class="social-btn" type="button"><i class="fab fa-facebook-f text-primary"></i> Facebook</button>
                    </div>
                    <div class="auth-footer">
                        Already have an account? <a href="#" class="switch-to-login">Login here</a>
                    </div>
                </div>

                <!-- LOGIN FORM -->
                <div class="auth-form" id="login-form">
                    <h2 class="form-title">Welcome back</h2>
                    <p class="form-subtitle">Sign in to your MentorAI account</p>
                    
                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif
                    
                    <form id="loginForm" method="POST" action="{{ route('user.login') }}">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Email address</label>
                            <div class="input-with-icon">
                                <input type="email" class="form-control" name="email" id="loginEmail" placeholder="you@example.com" value="" required>
                                <i class="fas fa-envelope input-icon"></i>
                            </div>
                            <div class="error" id="loginEmailError"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <div class="input-with-icon">
                                <input type="password" class="form-control" name="password" id="loginPassword" placeholder="••••••••" value="" required>
                                <i class="fas fa-lock input-icon"></i>
                            </div>
                            <div class="error" id="loginPasswordError"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="text-decoration-none small">Forgot password?</a>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Sign in</button>
                    </form>
                    
                    <div class="divider"><span>Or login with</span></div>
                    <div class="social-login">
                        <button class="social-btn" type="button"><i class="fab fa-google text-danger"></i> Google</button>
                        <button class="social-btn" type="button"><i class="fab fa-facebook-f text-primary"></i> Facebook</button>
                    </div>
                    <div class="auth-footer">
                        Don't have an account? <a href="#" class="switch-to-register">Register now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer (MentorAI version) -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5><i class="fas fa-robot me-2" style="color:#a78bfa;"></i>MentorAI</h5>
                <p>AI-powered global tutoring, tailored to your brain. Connecting students & tutors worldwide.</p>
                <div class="d-flex gap-3">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-6 mb-4">
                <h5>Platform</h5>
                <ul class="list-unstyled">
                    <li><a href="#">Features</a></li>
                    <li><a href="#">Modules</a></li>
                    <li><a href="#">Pricing</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Support</h5>
                <ul class="list-unstyled">
                    <li><a href="#">Help center</a></li>
                    <li><a href="#">Contact us</a></li>
                    <li><a href="#">Privacy & terms</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Contact</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-envelope me-2"></i> hello@mentorai.education</li>
                    <li><i class="fas fa-globe me-2"></i> mentorai.education</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            <p>© 2025 MentorAI — bridging minds globally.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS & script -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function() {
        // CLEAR LOGIN FIELDS ON PAGE LOAD - Fixes pre-filled email/password issue
        // This ensures that when user navigates to login page, fields are always empty
        const loginEmailInput = document.getElementById('loginEmail');
        const loginPasswordInput = document.getElementById('loginPassword');
        
        if (loginEmailInput) {
            loginEmailInput.value = '';
        }
        if (loginPasswordInput) {
            loginPasswordInput.value = '';
        }
        
        // Also clear registration password fields if needed
        const regPassword = document.getElementById('password');
        const regPasswordConfirm = document.getElementById('password_confirmation');
        if (regPassword) regPassword.value = '';
        if (regPasswordConfirm) regPasswordConfirm.value = '';
        
        // ----- TAB SWITCHING (register / login) -----
        const tabs = document.querySelectorAll('.auth-tab');
        const forms = document.querySelectorAll('.auth-form');
        
        function switchTab(tabId) {
            tabs.forEach(t => t.classList.remove('active'));
            forms.forEach(f => f.classList.remove('active'));
            document.querySelector(`.auth-tab[data-tab="${tabId}"]`).classList.add('active');
            document.getElementById(`${tabId}-form`).classList.add('active');
            clearErrorsAndFields();
            
            // When switching to login tab, ensure login fields are cleared
            if (tabId === 'login') {
                if (loginEmailInput) loginEmailInput.value = '';
                if (loginPasswordInput) loginPasswordInput.value = '';
            }
            // When switching to register tab, clear password fields
            if (tabId === 'register') {
                if (regPassword) regPassword.value = '';
                if (regPasswordConfirm) regPasswordConfirm.value = '';
            }
        }
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function(e) {
                switchTab(this.dataset.tab);
            });
        });
        
        // links inside forms
        document.querySelectorAll('.switch-to-login').forEach(link => {
            link.addEventListener('click', function(e) { 
                e.preventDefault(); 
                switchTab('login'); 
            });
        });
        
        document.querySelectorAll('.switch-to-register').forEach(link => {
            link.addEventListener('click', function(e) { 
                e.preventDefault(); 
                switchTab('register'); 
            });
        });
        
        window.switchToLogin = function() { 
            switchTab('login'); 
        };

        // ----- USER TYPE (student/tutor) -----
        const userTypeBtns = document.querySelectorAll('.user-type-btn');
        const selectedRole = document.getElementById('selectedRole');
        
        userTypeBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                userTypeBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                const type = this.dataset.type;
                selectedRole.value = type;
            });
        });

        // ----- CLIENT VALIDATION (registration) -----
        const registrationForm = document.getElementById('registrationForm');
        if (registrationForm) {
            registrationForm.addEventListener('submit', function(e) {
                let hasErrors = false;
                
                // clear old errors
                document.querySelectorAll('.error').forEach(el => el.innerHTML = '');
                
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const pwd = document.getElementById('password').value;
                const pwd2 = document.getElementById('password_confirmation').value;
                const terms = document.getElementById('terms').checked;

                if (name.length < 3) { 
                    document.getElementById('nameError').innerText = 'Name at least 3 characters'; 
                    hasErrors = true;
                }
                
                if (!email.includes('@') || !email.includes('.')) { 
                    document.getElementById('emailError').innerText = 'Valid email required'; 
                    hasErrors = true;
                }
                
                if (pwd.length < 8) { 
                    document.getElementById('passwordError').innerText = 'Password min 8 characters'; 
                    hasErrors = true;
                }
                
                if (pwd !== pwd2) { 
                    document.getElementById('passwordError').innerText = 'Passwords do not match'; 
                    hasErrors = true;
                }
                
                if (!terms) { 
                    alert('You must agree to the terms and conditions'); 
                    hasErrors = true;
                }

                if (hasErrors) {
                    e.preventDefault();
                }
            });
        }

        // login validation
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                let hasErrors = false;
                document.querySelectorAll('.error').forEach(el => el.innerHTML = '');
                
                const email = document.getElementById('loginEmail').value.trim();
                const pwd = document.getElementById('loginPassword').value;
                
                if (!email.includes('@')) { 
                    document.getElementById('loginEmailError').innerText = 'Valid email needed'; 
                    hasErrors = true;
                }
                
                if (pwd.length < 1) { 
                    document.getElementById('loginPasswordError').innerText = 'Enter password'; 
                    hasErrors = true;
                }
                
                if (hasErrors) {
                    e.preventDefault();
                }
            });
        }

        // social buttons dummy
        document.querySelectorAll('.social-btn').forEach(b => {
            b.addEventListener('click', () => alert('Social auth would be integrated here.'));
        });

        function clearErrorsAndFields() {
            // clear any visible error boxes
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if(!alert.innerHTML.includes('session')) {
                    alert.style.display = 'none';
                }
            });
        }
        
        // Check for session error and show appropriate tab
        @if(session('form_type') && session('form_type') == 'login')
            switchTab('login');
        @endif
    })();
</script>
<!-- Bootstrap Icons for navbar (optional) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html>