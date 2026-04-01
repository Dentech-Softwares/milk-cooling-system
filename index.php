<?php
session_start();
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Dairy - Milk Cooling Plant Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #F5F5DC; }

        header {
            position: fixed; top: 0; left: 0; right: 0;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(46,125,50,0.08);
            z-index: 1000;
            padding: 16px 0;
        }
        .header-inner {
            max-width: 1200px; margin: 0 auto; padding: 0 40px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .logo {
            display: flex; align-items: center; gap: 12px;
            font-size: 1.6rem; font-weight: 800; color: #1B5E20;
        }
        .logo-icon {
            width: 46px; height: 46px;
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; color: white;
        }
        .nav-buttons {
            display: flex; gap: 14px;
        }
        .nav-btn {
            padding: 12px 26px; border-radius: 10px; font-weight: 600;
            text-decoration: none; transition: all 0.25s; font-size: 14px;
        }
        .nav-btn-login {
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            color: white;
            box-shadow: 0 4px 15px rgba(46,125,50,0.3);
        }
        .nav-btn-login:hover {
            transform: translateY(-2px); box-shadow: 0 6px 20px rgba(46,125,50,0.4);
        }
        .nav-btn-register {
            background: white; color: #2E7D32;
            border: 2px solid #2E7D32;
        }
        .nav-btn-register:hover {
            background: #2E7D32; color: white;
        }

        .hero {
            padding: 180px 40px 120px;
            text-align: center;
            background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 30%, #FFF8E1 60%, #FFECB3 100%);
            position: relative; overflow: hidden;
        }
        .hero::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M50 0 L60 40 L100 50 L60 60 L50 100 L40 60 L0 50 L40 40 Z' fill='%232E7D32' fill-opacity='0.03'/%3E%3C/svg%3E");
        }
        .hero-content {
            max-width: 800px; margin: 0 auto; position: relative; z-index: 1;
        }
        .hero h1 {
            font-size: 3.6rem; font-weight: 800; color: #1B5E20;
            margin-bottom: 20px; line-height: 1.15;
        }
        .hero h1 span {
            background: linear-gradient(135deg, #2E7D32, #FF8F00);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .hero-subtitle {
            font-size: 1.2rem; color: #37474F;
            margin-bottom: 42px; line-height: 1.7; max-width: 620px; margin-left: auto; margin-right: auto;
        }
        .hero-buttons {
            display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;
        }
        .hero-btn {
            padding: 16px 42px; border-radius: 12px; font-weight: 600;
            text-decoration: none; transition: all 0.3s; font-size: 1rem;
            display: inline-flex; align-items: center; gap: 10px;
        }
        .hero-btn-primary {
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            color: white; box-shadow: 0 8px 25px rgba(46,125,50,0.35);
        }
        .hero-btn-primary:hover {
            transform: translateY(-3px); box-shadow: 0 12px 35px rgba(46,125,50,0.45);
        }
        .hero-btn-secondary {
            background: white; color: #2E7D32; border: 2px solid #2E7D32;
        }
        .hero-btn-secondary:hover {
            background: #2E7D32; color: white;
        }

        .features { padding: 90px 40px; max-width: 1200px; margin: 0 auto; }
        .section-title { text-align: center; margin-bottom: 56px; }
        .section-title h2 {
            font-size: 2.4rem; color: #1B5E20; margin-bottom: 14px; font-weight: 700;
        }
        .section-title p { color: #607D8B; font-size: 1.1rem; }
        .features-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 28px;
        }
        .feature-card {
            background: white; border-radius: 18px; padding: 36px;
            box-shadow: 0 8px 30px rgba(46,125,50,0.08);
            transition: all 0.3s; border: 1px solid #E0E0E0;
        }
        .feature-card:hover {
            transform: translateY(-8px); box-shadow: 0 16px 45px rgba(46,125,50,0.15);
            border-color: #4CAF50;
        }
        .feature-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, #E8F5E9, #C8E6C9);
            border-radius: 16px; display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; margin-bottom: 22px;
        }
        .feature-card h3 { font-size: 1.25rem; color: #1B5E20; margin-bottom: 12px; font-weight: 600; }
        .feature-card p { color: #607D8B; line-height: 1.65; font-size: 0.95rem; }

        .about { background: linear-gradient(135deg, #FFF8E1, #FFECB3); padding: 90px 40px; }
        .about-inner {
            max-width: 1200px; margin: 0 auto;
            display: grid; grid-template-columns: 1fr 1fr; gap: 70px; align-items: center;
        }
        .about-content h2 {
            font-size: 2.4rem; color: #1B5E20; margin-bottom: 22px; font-weight: 700;
        }
        .about-content p { color: #37474F; font-size: 1.05rem; line-height: 1.8; margin-bottom: 24px; }
        .about-stats { display: flex; gap: 50px; margin-top: 34px; }
        .stat { text-align: center; }
        .stat-number { font-size: 2.8rem; font-weight: 800; color: #2E7D32; }
        .stat-label { color: #607D8B; font-size: 0.9rem; font-weight: 500; margin-top: 4px; }
        .about-image {
            background: linear-gradient(135deg, #2E7D32, #4CAF50, #FF8F00);
            border-radius: 24px; height: 420px;
            display: flex; align-items: center; justify-content: center;
            font-size: 6rem; color: white; position: relative; overflow: hidden;
        }
        .about-image::after {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .services { padding: 90px 40px; max-width: 1200px; margin: 0 auto; }
        .services-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 22px;
        }
        .service-item {
            background: white; border-radius: 14px; padding: 28px;
            border: 1px solid #E0E0E0; display: flex; align-items: flex-start; gap: 16px;
            transition: all 0.25s;
        }
        .service-item:hover { border-color: #4CAF50; transform: translateY(-3px); }
        .service-icon {
            width: 50px; height: 50px; background: linear-gradient(135deg, #FFF8E1, #FFECB3);
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; flex-shrink: 0;
        }
        .service-content h4 { color: #1B5E20; margin-bottom: 8px; font-size: 1.1rem; font-weight: 600; }
        .service-content p { color: #607D8B; font-size: 0.9rem; line-height: 1.5; }

        .cta {
            background: linear-gradient(135deg, #2E7D32, #4CAF50, #FF8F00);
            padding: 90px 40px; text-align: center;
        }
        .cta h2 { color: white; font-size: 2.6rem; margin-bottom: 16px; font-weight: 700; }
        .cta p { color: rgba(255,255,255,0.9); font-size: 1.15rem; margin-bottom: 34px; }
        .cta .hero-btn-primary { background: white; color: #2E7D32; }

        footer { background: #1B5E20; color: white; padding: 50px 40px 24px; }
        .footer-inner { max-width: 1200px; margin: 0 auto; text-align: center; }
        .footer-logo { font-size: 1.6rem; font-weight: 800; margin-bottom: 14px; }
        .footer-text { color: rgba(255,255,255,0.7); font-size: 0.95rem; }
        .footer-bottom { margin-top: 30px; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.15); }

        @media (max-width: 768px) {
            .hero h1 { font-size: 2.4rem; }
            .about-inner { grid-template-columns: 1fr; }
            .about-image { height: 300px; }
            .header-inner { padding: 0 20px; }
            .hero, .features, .about, .services, .cta { padding-left: 20px; padding-right: 20px; }
            .about-stats { gap: 30px; justify-content: center; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-inner">
            <div class="logo">
                <div class="logo-icon">🥛</div>
                <span>Smart Dairy</span>
            </div>
            <div class="nav-buttons">
                <a href="auth/login.php" class="nav-btn nav-btn-login">Sign In</a>
                <a href="auth/register.php" class="nav-btn nav-btn-register">Register</a>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="hero-content">
            <h1>Smart <span>Dairy</span> Management System</h1>
            <p class="hero-subtitle">Complete solution for milk cooling plants. Track collections, manage farmers, process payments & generate reports - all in one powerful platform.</p>
            <div class="hero-buttons">
                <a href="auth/login.php" class="hero-btn hero-btn-primary">🚀 Get Started</a>
                <a href="#features" class="hero-btn hero-btn-secondary">Learn More</a>
            </div>
        </div>
    </section>

    <section class="features" id="features">
        <div class="section-title">
            <h2>Powerful Features</h2>
            <p>Everything you need to run your dairy business efficiently</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Real-time Dashboard</h3>
                <p>Monitor daily collections, sales, farmer contributions and key metrics at a glance with live updates.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">👨‍🌾</div>
                <h3>Farmer Management</h3>
                <p>Complete farmer profiles with contact details, delivery history and payment tracking per farmer.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🥛</div>
                <h3>Milk Records</h3>
                <p>Record collections with liters, fat/SNF tests, quality grades and automatic price calculations.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>Payment Processing</h3>
                <p>Automated farmer payments based on quality & quantity. Track pending and completed payments.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📈</div>
                <h3>Detailed Reports</h3>
                <p>Comprehensive reports on collections, payments, revenue summaries and export capabilities.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔐</div>
                <h3>Role-based Access</h3>
                <p>Secure multi-user system with separate admin and attendant roles and permissions.</p>
            </div>
        </div>
    </section>

    <section class="about">
        <div class="about-inner">
            <div class="about-content">
                <h2>Built for Modern Dairy Plants</h2>
                <p>Smart Dairy streamlines your daily operations, reduces manual work and provides valuable insights. Whether you manage a small cooperative or large cooling plant, our system scales to your needs.</p>
                <p>Trusted by hundreds of dairy businesses to manage their milk collection and payment operations efficiently.</p>
                <div class="about-stats">
                    <div class="stat">
                        <div class="stat-number">500+</div>
                        <div class="stat-label">Active Farmers</div>
                    </div>
                    <div class="stat">
                        <div class="stat-number">50K+</div>
                        <div class="stat-label">Monthly Records</div>
                    </div>
                    <div class="stat">
                        <div class="stat-number">99.9%</div>
                        <div class="stat-label">System Uptime</div>
                    </div>
                </div>
            </div>
            <div class="about-image">🥛🌾</div>
        </div>
    </section>

    <section class="services">
        <div class="section-title">
            <h2>Complete Feature Set</h2>
            <p>All the tools you need in one package</p>
        </div>
        <div class="services-grid">
            <div class="service-item">
                <div class="service-icon">⚙️</div>
                <div class="service-content">
                    <h4>System Settings</h4>
                    <p>Configure milk rates, payment cycles and business preferences.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">📋</div>
                <div class="service-content">
                    <h4>Attendance</h4>
                    <p>Track staff attendance and shift schedules.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">💵</div>
                <div class="service-content">
                    <h4>Financial Tracking</h4>
                    <p>Complete expense and revenue management.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">📱</div>
                <div class="service-content">
                    <h4>Mobile Ready</h4>
                    <p>Access from any device - phone, tablet or desktop.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">🔒</div>
                <div class="service-content">
                    <h4>Secure & Reliable</h4>
                    <p>Your data is protected with industry standards.</p>
                </div>
            </div>
            <div class="service-item">
                <div class="service-icon">🛠️</div>
                <div class="service-content">
                    <h4>Easy Setup</h4>
                    <p>Get started in minutes with our intuitive interface.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cta">
        <h2>Ready to Transform Your Dairy Operations?</h2>
        <p>Join hundreds of dairy plants already using Smart Dairy to manage their business.</p>
        <a href="auth/register.php" class="hero-btn hero-btn-primary">Create Free Account</a>
    </section>

    <footer>
        <div class="footer-inner">
            <div class="footer-logo">🥛 Smart Dairy</div>
            <p class="footer-text">Milk Cooling Plant Management System</p>
            <p class="footer-text" style="margin-top: 10px;">&copy; 2026 Smart Dairy. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>