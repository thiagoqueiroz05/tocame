<?php
/**
 * Sistema de Login/Registro Unificado
 * login.php - Otimizado para Performance Android
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'auth.php';

// Verificar se já está logado
if (isLoggedIn()) {
    $redirect = $_GET['redirect'] ?? (isEscort() ? 'escort_dashboard.php' : 'dashboard.php');
    header("Location: $redirect");
    exit;
}

$mode = $_GET['mode'] ?? 'login';
$error = '';
$success = '';

// Verificar resultado da verificação de email
if (isset($_SESSION['verify_result'])) {
    $result = $_SESSION['verify_result'];
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
    unset($_SESSION['verify_result']);
}

// Processar LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $loginType = $_POST['user_type'] ?? 'user';
    
    if (!empty($email) && !empty($password)) {
        $result = attemptLogin($email, $password, $loginType);
        
        if ($result['success']) {
            $redirect = $_GET['redirect'] ?? $result['redirect'];
            header("Location: $redirect");
            exit;
        } else {
            $error = $result['message'];
        }
    } else {
        $error = 'Por favor, preencha todos os campos.';
    }
}

// Processar REGISTRO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $data = [
        'username' => trim($_POST['username'] ?? ''),
        'email' => filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'user_type' => $_POST['user_type'] ?? 'client',
        'bio' => trim($_POST['bio'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'telegram' => trim($_POST['telegram'] ?? '')
    ];
    
    $result = registerUser($data);
    
    if ($result['success']) {
        if (isset($result['auto_login'])) {
            $redirect = $_GET['redirect'] ?? 'dashboard.php';
            header("Location: $redirect");
            exit;
        } else {
            $success = $result['message'];
            $mode = 'login';
        }
    } else {
        $error = $result['message'];
    }
}

$page_title = ($mode === 'register' ? 'Registro' : 'Login') . ' - TócameYA';

// Conexão com banco para carregar cidades (igual ao index.php)
$conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<style id="final-anti-flash">
html, body {
  background-color: #0f0f0f !important;
  min-height: 100%;
  overscroll-behavior: none;
  -webkit-overflow-scrolling: touch;
  color-scheme: dark;
}
/* GPU aceleração simplificada */
.main-container, .cards, .card, .section {
  transform: translateZ(0);
}
*{-webkit-tap-highlight-color: transparent;}
</style>
<meta name="theme-color" content="#0f0f0f">

<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
<link rel="apple-touch-icon" href="/favicon.png">

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo htmlspecialchars($page_title); ?></title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
/* Reset básico */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  background: #0f0f0f;
  color: white;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  min-height: 100vh;
  overflow-x: hidden;
}

/* HEADER - IGUAL AO INDEX.PHP OTIMIZADO */
.header {
  background: rgba(20, 20, 20, 0.95);
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  position: sticky;
  top: 0;
  z-index: 1000;
}

.container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 1rem;
}

.header .container {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  position: relative;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 2rem;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

/* Logo TócameYA - SIMPLIFICADO */
.logo {
  display: flex;
  align-items: center;
  font-size: 1.3rem;
  font-weight: bold;
  text-decoration: none;
  color: white;
}

.logo-text {
  color: white;
}

.logo-ya {
  color: #F06292;
}

.logo-icon {
  margin-right: 0.5rem;
  font-size: 1.5rem;
  color: #ff6b6b;
}

.nav {
  display: flex;
  gap: 2rem;
  align-items: center;
}

/* Nav item - SIMPLIFICADO */
.nav-item {
  position: relative;
  display: flex;
  align-items: center;
}

.nav-link {
  color: white;
  text-decoration: none;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  border-radius: 25px;
  transition: all 0.2s ease;
  border: 2px solid transparent;
  cursor: pointer;
}

.nav-link:hover {
  background: #ff6b6b;
  transform: translateY(-1px);
}

.nav-link.telegram {
  background: rgba(0, 136, 204, 0.2);
  border-color: rgba(0, 136, 204, 0.3);
}

.nav-link.telegram:hover {
  background: #0088cc;
  border-color: transparent;
}

/* Dropdown - OTIMIZADO */
.nav-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  background: #2a2a2a;
  border-radius: 15px;
  padding: 1rem;
  min-width: 250px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: all 0.2s ease;
  z-index: 2000;
  max-height: 350px;
  overflow-y: auto;
}

.nav-item:hover .nav-dropdown {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}

.dropdown-header {
  padding: 0.5rem 0 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  margin-bottom: 0.5rem;
}

.dropdown-title {
  font-size: 1rem;
  font-weight: bold;
  color: #ff6b6b;
  margin-bottom: 0.2rem;
}

.dropdown-subtitle {
  font-size: 0.8rem;
  color: #aaa;
}

.cities-dropdown-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.2rem;
}

.city-dropdown-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.6rem;
  color: white;
  text-decoration: none;
  transition: all 0.2s ease;
  border-radius: 8px;
  font-size: 0.85rem;
}

.city-dropdown-item:hover {
  background: rgba(255, 107, 107, 0.15);
  transform: translateX(3px);
}

.city-dropdown-icon {
  width: 6px;
  height: 6px;
  background: #00ff00;
  border-radius: 50%;
  flex-shrink: 0;
  animation: simplePulse 2s infinite;
}

@keyframes simplePulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.view-all-cities {
  margin: 1rem 0 0.5rem;
  padding: 0.6rem;
  background: rgba(255, 107, 107, 0.1);
  border: 1px solid rgba(255, 107, 107, 0.3);
  border-radius: 8px;
  color: white;
  text-decoration: none;
  text-align: center;
  font-weight: 500;
  transition: all 0.2s ease;
  display: block;
}

.view-all-cities:hover {
  background: rgba(255, 107, 107, 0.2);
  transform: translateY(-1px);
}

.dropdown-arrow {
  margin-left: 0.3rem;
  transition: transform 0.2s ease;
  font-size: 0.7rem;
  cursor: pointer;
  padding: 0.1rem;
}

.nav-item:hover .dropdown-arrow {
  transform: rotate(180deg);
}

/* Mobile actions */
.mobile-actions {
  display: none;
  align-items: center;
  gap: 0.5rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.btn {
  padding: 0.5rem 1.2rem;
  border: none;
  border-radius: 20px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
  text-decoration: none;
  display: inline-block;
}

.btn-outline {
  background: transparent;
  color: white;
  border: 2px solid rgba(255, 255, 255, 0.3);
}

.btn-outline:hover {
  border-color: #ff6b6b;
  background: #ff6b6b;
  transform: translateY(-1px);
}

/* Mobile Menu Button */
.mobile-menu-btn {
  display: none;
  background: none;
  border: none;
  color: white;
  font-size: 1.3rem;
  cursor: pointer;
  padding: 0.5rem;
}

/* Mobile Menu - OTIMIZADO */
.mobile-menu {
  position: fixed;
  top: 0;
  right: -100%;
  width: 280px;
  height: 100vh;
  background: rgba(20, 20, 20, 0.98);
  display: flex;
  flex-direction: column;
  padding: 2rem;
  transition: right 0.2s ease;
  z-index: 9999;
}

.mobile-menu.active {
  right: 0;
}

.mobile-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 9998;
  opacity: 0;
  visibility: hidden;
  transition: all 0.2s ease;
}

.mobile-overlay.active {
  opacity: 1;
  visibility: visible;
}

.mobile-menu-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.mobile-menu-close {
  background: none;
  border: none;
  color: white;
  font-size: 1.3rem;
  cursor: pointer;
}

.mobile-nav-item {
  margin-bottom: 0.5rem;
}

.mobile-nav-header {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 12px;
  overflow: hidden;
}

.mobile-nav-main-link {
  flex: 1;
  color: white;
  text-decoration: none;
  padding: 1rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: all 0.2s ease;
  background: none;
}

.mobile-nav-main-link:hover {
  background: #ff6b6b;
}

.mobile-nav-dropdown-btn {
  background: none;
  border: none;
  color: white;
  padding: 1rem;
  cursor: pointer;
  transition: all 0.2s ease;
  border-left: 1px solid rgba(255, 255, 255, 0.1);
}

.mobile-nav-dropdown-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.mobile-cities-dropdown {
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.2s ease;
  background: rgba(0, 0, 0, 0.3);
  border-radius: 8px;
  margin-top: 0.5rem;
}

.mobile-cities-dropdown.active {
  max-height: 250px;
  overflow-y: auto;
}

.mobile-cities-dropdown a {
  display: block;
  color: white;
  text-decoration: none;
  padding: 0.6rem 1rem;
  font-size: 0.85rem;
  border-radius: 6px;
  transition: all 0.2s ease;
  margin-bottom: 0.1rem;
}

.mobile-cities-dropdown a:hover {
  background: rgba(255, 107, 107, 0.15);
}

/* LOGIN FORM STYLES - OTIMIZADO E MAIS BONITO */
.login-main {
  padding: 3rem 0;
  min-height: calc(100vh - 150px);
  display: flex;
  align-items: center;
  justify-content: center;
}

.login-container {
  max-width: 480px;
  width: 100%;
  margin: 0 auto;
  padding: 0 1rem;
}

.login-card {
  background: #2a2a2a;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 24px;
  padding: 2.5rem;
  position: relative;
  overflow: hidden;
}

.login-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(135deg, #ff6b6b, #feca57);
}

.login-header {
  text-align: center;
  margin-bottom: 2rem;
}

.login-logo {
  font-size: 3rem;
  margin-bottom: 1rem;
  display: block;
}

.login-title {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
  background: linear-gradient(135deg, #ff6b6b, #feca57);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.login-subtitle {
  color: #aaa;
  font-size: 1rem;
  margin-bottom: 1.5rem;
}

/* User Selector - OTIMIZADO */
.user-selector {
  display: flex;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 16px;
  padding: 4px;
  margin-bottom: 2rem;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.user-btn {
  flex: 1;
  padding: 0.7rem;
  border: none;
  border-radius: 12px;
  background: transparent;
  color: #aaa;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.user-btn.active {
  background: #ff6b6b;
  color: white;
}

.user-btn.active.escort {
  background: #667eea;
}

/* Alerts - OTIMIZADOS */
.alert {
  padding: 1rem;
  border-radius: 12px;
  margin-bottom: 1.5rem;
  font-size: 0.9rem;
  line-height: 1.4;
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
}

.alert-success {
  background: rgba(79, 172, 254, 0.15);
  border: 1px solid rgba(79, 172, 254, 0.3);
  color: #4facfe;
}

.alert-error {
  background: rgba(255, 107, 107, 0.15);
  border: 1px solid rgba(255, 107, 107, 0.3);
  color: #ff6b6b;
}

/* Form Groups - OTIMIZADOS */
.form-group {
  margin-bottom: 1.5rem;
}

.form-label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: white;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.form-input {
  width: 100%;
  padding: 0.9rem;
  background: rgba(255, 255, 255, 0.05);
  border: 2px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  color: white;
  font-size: 1rem;
  outline: none;
  transition: all 0.2s ease;
}

.form-input::placeholder {
  color: #666;
}

.form-input:focus {
  border-color: #ff6b6b;
  background: rgba(255, 255, 255, 0.08);
}

.escort-mode .form-input:focus {
  border-color: #667eea;
}

.form-textarea {
  resize: vertical;
  min-height: 90px;
  font-family: inherit;
}

/* Form Button - OTIMIZADO */
.form-btn {
  width: 100%;
  padding: 0.9rem;
  border: none;
  border-radius: 12px;
  font-weight: 600;
  font-size: 1.1rem;
  cursor: pointer;
  transition: all 0.2s ease;
  background: #ff6b6b;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.form-btn:hover {
  transform: translateY(-2px);
}

.form-btn:active {
  transform: translateY(0);
}

.escort-mode .form-btn {
  background: #667eea;
}

/* Escort Fields */
.escort-fields {
  display: none;
}

.escort-fields.active {
  display: block;
}

.form-links {
  text-align: center;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.form-links a {
  color: #ff6b6b;
  text-decoration: none;
  font-weight: 500;
}

.form-links a:hover {
  text-decoration: underline;
}

.escort-mode .form-links a {
  color: #667eea;
}

/* Loading Animation */
.loading {
  width: 18px;
  height: 18px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.verification-note {
  display: none;
  color: #4facfe;
  font-size: 0.8rem;
  margin-top: 0.5rem;
  padding: 0.5rem;
  background: rgba(79, 172, 254, 0.1);
  border-radius: 6px;
  border-left: 3px solid #4facfe;
}

/* Password Strength - OTIMIZADO */
.password-strength {
  margin-top: 0.5rem;
  font-size: 0.8rem;
  display: none;
}

.strength-bar {
  height: 3px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 2px;
  margin-top: 0.3rem;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  width: 0%;
  transition: all 0.2s ease;
}

.strength-weak { background: #ff6b6b; }
.strength-medium { background: #feca57; }
.strength-strong { background: #4facfe; }

/* Filter Checkbox Style */
.filter-checkbox {
  display: flex !important;
  align-items: center !important;
  gap: 0.8rem !important;
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 8px;
  transition: all 0.2s ease;
  flex-direction: row !important;
}

.filter-checkbox:hover {
  background: rgba(255, 255, 255, 0.05);
}

.filter-checkbox input[type="checkbox"] {
  display: none;
}

.checkmark {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 4px;
  position: relative;
  transition: all 0.2s ease;
  flex-shrink: 0;
}

.filter-checkbox input[type="checkbox"]:checked + .checkmark {
  background: #ff6b6b;
  border-color: #ff6b6b;
}

.filter-checkbox input[type="checkbox"]:checked + .checkmark::after {
  content: '';
  position: absolute;
  left: 4px;
  top: 1px;
  width: 3px;
  height: 6px;
  border: solid white;
  border-width: 0 2px 2px 0;
  transform: rotate(45deg);
}

/* FOOTER - IGUAL AO INDEX.PHP OTIMIZADO */
.footer {
  background: #1a1a1a;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding: 2rem 0 1.5rem;
  margin-top: 3rem;
}

.footer-links {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  margin-bottom: 1.5rem;
}

.footer-column a {
  display: block;
  color: #888;
  text-decoration: none;
  padding: 0.3rem 0;
  transition: color 0.2s ease;
  font-size: 0.9rem;
}

.footer-column a:hover {
  color: #ff6b6b;
}

.legal-notice {
  text-align: center;
  color: #666;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 1.5rem;
  font-size: 0.8rem;
}

/* RESPONSIVIDADE - OTIMIZADA */
@media (max-width: 768px) {
  .header .container {
    padding: 0.8rem;
  }

  .nav, .header-actions {
    display: none;
  }

  .mobile-actions {
    display: flex;
  }

  .mobile-menu-btn {
    display: block;
  }

  .login-main {
    padding: 2rem 0;
  }

  .login-card {
    padding: 2rem 1.5rem;
    margin: 1rem;
  }

  .login-logo {
    font-size: 2.5rem;
  }

  .login-title {
    font-size: 1.8rem;
  }

  .login-subtitle {
    font-size: 0.9rem;
  }

  .user-btn {
    padding: 0.6rem;
    font-size: 0.85rem;
  }
}

@media (max-width: 480px) {
  .login-card {
    padding: 1.5rem 1rem;
    margin: 0.5rem;
  }

  .form-input, .form-btn {
    padding: 0.8rem;
  }

  .login-logo {
    font-size: 2rem;
  }

  .login-title {
    font-size: 1.5rem;
  }

  .user-btn {
    padding: 0.5rem;
    font-size: 0.8rem;
  }
}

/* Scrollbar personalizada - SIMPLIFICADO */
.nav-dropdown::-webkit-scrollbar,
.mobile-cities-dropdown::-webkit-scrollbar {
  width: 4px;
}

.nav-dropdown::-webkit-scrollbar-track,
.mobile-cities-dropdown::-webkit-scrollbar-track {
  background: rgba(255, 255, 255, 0.1);
  border-radius: 2px;
}

.nav-dropdown::-webkit-scrollbar-thumb,
.mobile-cities-dropdown::-webkit-scrollbar-thumb {
  background: #ff6b6b;
  border-radius: 2px;
}
</style>
</head>
<body>
  <!-- Mobile Overlay -->
  <div class="mobile-overlay" id="mobileOverlay"></div>

  <!-- Mobile Menu -->
  <div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
      <div style="font-size: 1.2rem; font-weight: bold;">
        <span style="color: white;">Tócame</span><span style="color: #F06292;">YA</span>
      </div>
      <button class="mobile-menu-close" id="mobileMenuClose">
        <i class="fas fa-times"></i>
      </button>
    </div>

    <div class="mobile-nav-item">
      <div class="mobile-nav-header">
        <a href="index.php?type=chica" class="mobile-nav-main-link">
          <i class="fas fa-venus"></i> Chicas
        </a>
        <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('chica')">
          <i class="fas fa-chevron-down dropdown-arrow" id="arrow-chica"></i>
        </button>
      </div>
      <div class="mobile-cities-dropdown" id="mobile-dropdown-chica">
        <!-- Cidades carregadas via JavaScript -->
      </div>
    </div>

    <div class="mobile-nav-item">
      <div class="mobile-nav-header">
        <a href="index.php?type=chico" class="mobile-nav-main-link">
          <i class="fas fa-mars"></i> Chicos
        </a>
        <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('chico')">
          <i class="fas fa-chevron-down dropdown-arrow" id="arrow-chico"></i>
        </button>
      </div>
      <div class="mobile-cities-dropdown" id="mobile-dropdown-chico">
        <!-- Cidades carregadas via JavaScript -->
      </div>
    </div>

    <div class="mobile-nav-item">
      <div class="mobile-nav-header">
        <a href="index.php?type=trans" class="mobile-nav-main-link">
          <i class="fas fa-transgender"></i> Trans
        </a>
        <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('trans')">
          <i class="fas fa-chevron-down dropdown-arrow" id="arrow-trans"></i>
        </button>
      </div>
      <div class="mobile-cities-dropdown" id="mobile-dropdown-trans">
        <!-- Cidades carregadas via JavaScript -->
      </div>
    </div>

    <a href="https://t.me/TocameyaNortes" target="_blank"><i class="fab fa-telegram"></i> Telegram</a>
    
    <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0; padding-top: 1rem;">
      <a href="index.php"><i class="fas fa-home"></i> Voltar ao Início</a>
    </div>
  </div>

  <!-- Header -->
  <header class="header">
    <div class="container">
      <!-- Logo -->
      <a href="index.php" class="logo">
        <span class="logo-icon">🔥</span>
        <span class="logo-text">Tócame</span><span class="logo-ya">YA</span>
      </a>

      <!-- Desktop Navigation -->
      <nav class="nav">
        <div class="nav-item">
          <a href="index.php?type=chica" class="nav-link">
            <i class="fas fa-venus"></i>Chicas
            <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
          </a>
          <div class="nav-dropdown">
            <div class="dropdown-header">
              <div class="dropdown-title">🔥 Chicas Disponibles</div>
              <div class="dropdown-subtitle">Selecciona tu ciudad</div>
            </div>
            <div class="cities-dropdown-grid" id="desktop-dropdown-chica">
              <!-- Cidades carregadas via JavaScript -->
            </div>
            <a href="index.php?type=chica" class="view-all-cities">
              <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
            </a>
          </div>
        </div>

        <div class="nav-item">
          <a href="index.php?type=chico" class="nav-link">
            <i class="fas fa-mars"></i>Chicos
            <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
          </a>
          <div class="nav-dropdown">
            <div class="dropdown-header">
              <div class="dropdown-title">💪 Chicos Disponibles</div>
              <div class="dropdown-subtitle">Selecciona tu ciudad</div>
            </div>
            <div class="cities-dropdown-grid" id="desktop-dropdown-chico">
              <!-- Cidades carregadas via JavaScript -->
            </div>
            <a href="index.php?type=chico" class="view-all-cities">
              <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
            </a>
          </div>
        </div>

        <div class="nav-item">
          <a href="index.php?type=trans" class="nav-link">
            <i class="fas fa-transgender"></i>Trans
            <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
          </a>
          <div class="nav-dropdown">
            <div class="dropdown-header">
              <div class="dropdown-title">✨ Trans Disponibles</div>
              <div class="dropdown-subtitle">Selecciona tu ciudad</div>
            </div>
            <div class="cities-dropdown-grid" id="desktop-dropdown-trans">
              <!-- Cidades carregadas via JavaScript -->
            </div>
            <a href="index.php?type=trans" class="view-all-cities">
              <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
            </a>
          </div>
        </div>

        <a href="https://t.me/TocameyaNortes" target="_blank" class="nav-link telegram"><i class="fab fa-telegram"></i>Telegram</a>
      </nav>

      <!-- Mobile Menu Button -->
      <div class="mobile-actions">
        <button class="mobile-menu-btn" id="mobileMenuBtn">
          <i class="fas fa-bars"></i>
        </button>
      </div>
      
      <!-- Desktop Action Buttons -->
      <div class="header-actions">
        <a href="index.php" class="btn btn-outline">Voltar ao Início</a>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="login-main">
    <div class="login-container">
      <div class="login-card" id="loginCard">
        <div class="login-header">
          <div class="login-logo" id="loginLogo">🔥</div>
          <h1 class="login-title" id="loginTitle">
            <?php echo $mode === 'register' ? 'Crear Cuenta' : 'Iniciar Sesión'; ?>
          </h1>
          <p class="login-subtitle" id="loginSubtitle">
            <?php echo $mode === 'register' ? 'Únete a la mejor plataforma' : 'Accede a tu cuenta'; ?>
          </p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error">
          <i class="fas fa-exclamation-triangle"></i>
          <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        
        <!-- Aviso especial para escort que precisa verificar email -->
        <?php if (strpos($error, 'verifique seu email') !== false): ?>
        <div style="
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        ">
            <div style="font-size: 2rem; margin-bottom: 15px;">📨</div>
            <h4 style="color: #ffc107; margin: 0 0 10px; font-size: 1.1rem;">Verificación de Email Necesaria</h4>
            <p style="color: #aaa; margin: 0 0 15px; font-size: 0.9rem; line-height: 1.4;">
                Tu cuenta de escort fue creada, pero necesitas verificar tu email antes de iniciar sesión.
            </p>
            <div style="background: rgba(255, 255, 255, 0.05); padding: 12px; border-radius: 8px;">
                <p style="color: #aaa; margin: 0; font-size: 0.8rem;">
                    <i class="fas fa-search"></i> Verifica tu bandeja de entrada y carpeta de spam
                </p>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i>
          <span><?php echo htmlspecialchars($success); ?></span>
        </div>
        
        <!-- Seção especial para escorts que precisam verificar email -->
        <?php if (isset($_POST['action']) && $_POST['action'] === 'register' && isset($_POST['user_type']) && $_POST['user_type'] === 'escort'): ?>
        <div style="
            background: rgba(79, 172, 254, 0.1);
            border: 1px solid rgba(79, 172, 254, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        ">
            <div style="font-size: 2rem; margin-bottom: 15px;">📧</div>
            <h4 style="color: #4facfe; margin: 0 0 10px; font-size: 1.1rem;">¡Email de verificación enviado!</h4>
            <p style="color: #aaa; margin: 0 0 15px; font-size: 0.9rem; line-height: 1.4;">
                Verifica tu bandeja de entrada (y también el spam) para activar tu cuenta de escort.
            </p>
            <div style="background: rgba(255, 255, 255, 0.05); padding: 12px; border-radius: 8px; margin-top: 15px;">
                <p style="color: #aaa; margin: 0; font-size: 0.8rem;">
                    <i class="fas fa-clock"></i> El enlace expira en 24 horas
                </p>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <div class="user-selector">
          <button type="button" class="user-btn active" data-type="user">
            <i class="fas fa-user"></i>
            <span>Usuario</span>
          </button>
          <button type="button" class="user-btn" data-type="escort">
            <i class="fas fa-crown"></i>
            <span>Escort</span>
          </button>
        </div>

        <?php if ($mode === 'login'): ?>
        <form method="POST" id="loginForm">
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="user_type" id="loginUserType" value="user">
          
          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-envelope"></i> Email
            </label>
            <input type="email" 
                   name="email" 
                   class="form-input"
                   required 
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                   placeholder="tu@email.com"
                   autocomplete="email">
          </div>

          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-lock"></i> Contraseña
            </label>
            <input type="password" 
                   name="password" 
                   class="form-input"
                   required 
                   placeholder="Ingresa tu contraseña"
                   autocomplete="current-password">
          </div>

          <button type="submit" class="form-btn">
            <span class="btn-text">Iniciar Sesión</span>
          </button>

          <div class="form-links">
            <p>¿No tienes una cuenta? <a href="?mode=register">Crear cuenta</a></p>
          </div>
        </form>

        <?php else: ?>
        <form method="POST" id="registerForm">
          <input type="hidden" name="action" value="register">
          <input type="hidden" name="user_type" id="registerUserType" value="client">
          
          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-user"></i> Nombre de Usuario
            </label>
            <input type="text" 
                   name="username" 
                   class="form-input"
                   required 
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                   placeholder="Tu nombre de usuario"
                   autocomplete="username">
          </div>

          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-envelope"></i> Email
            </label>
            <input type="email" 
                   name="email" 
                   class="form-input"
                   required 
                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                   placeholder="tu@email.com"
                   autocomplete="email">
            <div class="verification-note">
              <i class="fas fa-info-circle"></i> Necesitarás verificar este email
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-lock"></i> Contraseña
            </label>
            <input type="password" 
                   name="password" 
                   class="form-input"
                   id="password"
                   required 
                   placeholder="Mínimo 6 caracteres"
                   autocomplete="new-password">
            <div class="password-strength" id="passwordStrength">
              <div class="strength-text"></div>
              <div class="strength-bar">
                <div class="strength-fill"></div>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">
              <i class="fas fa-lock"></i> Confirmar Contraseña
            </label>
            <input type="password" 
                   name="confirm_password" 
                   class="form-input"
                   required 
                   placeholder="Repite tu contraseña"
                   autocomplete="new-password">
          </div>

          <div class="escort-fields" id="escortFields">
            <div class="form-group">
              <label class="form-label">
                <i class="fab fa-whatsapp"></i> WhatsApp <small>(opcional)</small>
              </label>
              <input type="tel" 
                     name="phone" 
                     class="form-input"
                     value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                     placeholder="+34 666 123 456"
                     autocomplete="tel">
            </div>

            <div class="form-group">
              <label class="form-label">
                <i class="fab fa-telegram"></i> Telegram <small>(opcional)</small>
              </label>
              <input type="text" 
                     name="telegram" 
                     class="form-input"
                     value="<?php echo htmlspecialchars($_POST['telegram'] ?? ''); ?>"
                     placeholder="@tuusuario">
            </div>

            <div class="form-group">
              <label class="form-label">
                <i class="fas fa-user-edit"></i> Descripción <small>(opcional)</small>
              </label>
              <textarea name="bio" 
                        class="form-input form-textarea"
                        placeholder="Cuenta un poco sobre ti..."><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
            </div>
          </div>

          <button type="submit" class="form-btn">
            <span class="btn-text">Crear Cuenta</span>
          </button>

          <div class="form-links">
            <p>¿Ya tienes una cuenta? <a href="?mode=login">Iniciar sesión</a></p>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <div class="footer-links">
        <div class="footer-column">
          <a href="#">Putas maduras en Madrid</a>
          <a href="#">Putas españolas en Madrid</a>
          <a href="#">Masajes eróticos en Madrid</a>
          <a href="#">Putas latinas en Madrid</a>
        </div>
        <div class="footer-column">
          <a href="#">Putas maduras en Barcelona</a>
          <a href="#">Putas chinas en Barcelona</a>
          <a href="#">Putas españolas en Barcelona</a>
          <a href="#">Masajes eróticos en Zaragoza</a>
        </div>
        <div class="footer-column">
          <a href="#">Masajes eróticos en Bilbao</a>
          <a href="#">Masaje erótico en San Sebastián</a>
          <a href="#">Masajes eróticos en Vitoria</a>
          <a href="#">Putas españolas en Pamplona</a>
        </div>
      </div>
      
      <div class="legal-notice">
        AVISO LEGAL: Los menores de edad tienen terminantemente prohibida la entrada a este sitio web.
      </div>
    </div>
  </footer>

  <script>
    // OTIMIZADO: Variáveis globais simplificadas
    var citiesData = [];

    // OTIMIZADO: Carregar dados das cidades
    function loadCitiesData() {
      <?php
      $result_js = $conn->query("SELECT * FROM cities ORDER BY title ASC");
      
      echo "citiesData = [";
      $first = true;
      while ($city = $result_js->fetch_assoc()) {
        if (!$first) echo ",";
        echo json_encode($city);
        $first = false;
      }
      echo "];";
      ?>
    }

    // OTIMIZADO: Popular dropdowns desktop
    function populateDesktopDropdowns() {
      const types = ['chica', 'chico', 'trans'];
      
      types.forEach(type => {
        const container = document.getElementById(`desktop-dropdown-${type}`);
        if (!container) return;
        
        container.innerHTML = '';
        
        citiesData.forEach(city => {
          const cityItem = document.createElement('a');
          cityItem.href = `cidade.php?slug=${city.slug}&type=${type}`;
          cityItem.className = 'city-dropdown-item';
          cityItem.innerHTML = `
            <div class="city-dropdown-icon"></div>
            <span>${city.title}</span>
          `;
          container.appendChild(cityItem);
        });
      });
    }

    // OTIMIZADO: Popular dropdowns mobile
    function populateMobileDropdowns() {
      const types = ['chica', 'chico', 'trans'];
      
      types.forEach(type => {
        const container = document.getElementById(`mobile-dropdown-${type}`);
        if (!container) return;
        
        container.innerHTML = '';
        
        citiesData.forEach(city => {
          const cityItem = document.createElement('a');
          cityItem.href = `cidade.php?slug=${city.slug}&type=${type}`;
          cityItem.innerHTML = `
            <i class="city-dropdown-icon" style="width: 6px; height: 6px; background: #00ff00; border-radius: 50%; display: inline-block; margin-right: 0.8rem;"></i>
            ${city.title}
          `;
          container.appendChild(cityItem);
        });
      });
    }

    // OTIMIZADO: Toggle dropdown mobile
    function toggleMobileCitiesDropdown(type) {
      const dropdown = document.getElementById(`mobile-dropdown-${type}`);
      const arrow = document.getElementById(`arrow-${type}`);
      
      if (!dropdown || !arrow) return;
      
      // Fechar outros dropdowns
      document.querySelectorAll('.mobile-cities-dropdown').forEach(dd => {
        if (dd !== dropdown) dd.classList.remove('active');
      });
      
      document.querySelectorAll('.mobile-nav-dropdown-btn .dropdown-arrow').forEach(arr => {
        if (arr !== arrow) arr.style.transform = 'rotate(0deg)';
      });
      
      // Toggle atual
      dropdown.classList.toggle('active');
      arrow.style.transform = dropdown.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function toggleMobileMenu() {
      const menu = document.getElementById('mobileMenu');
      const overlay = document.getElementById('mobileOverlay');
      
      menu.classList.toggle('active');
      overlay.classList.toggle('active');
      document.body.style.overflow = menu.classList.contains('active') ? 'hidden' : 'auto';
    }

    function closeMobileMenu() {
      document.getElementById('mobileMenu').classList.remove('active');
      document.getElementById('mobileOverlay').classList.remove('active');
      document.body.style.overflow = 'auto';
    }

    // OTIMIZADO: Initialize - usando requestAnimationFrame para performance
    document.addEventListener('DOMContentLoaded', function() {
      requestAnimationFrame(() => {
        loadCitiesData();
        populateDesktopDropdowns();
        populateMobileDropdowns();

        // Event listeners para mobile menu
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        
        const mobileMenuClose = document.getElementById('mobileMenuClose');
        if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeMobileMenu);
        
        const mobileOverlay = document.getElementById('mobileOverlay');
        if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);

        // LOGIN/REGISTER FUNCTIONALITY - OTIMIZADO
        const loginCard = document.getElementById('loginCard');
        const userBtns = document.querySelectorAll('.user-btn');
        const logo = document.getElementById('loginLogo');
        const title = document.getElementById('loginTitle');
        const subtitle = document.getElementById('loginSubtitle');
        const escortFields = document.getElementById('escortFields');
        const verificationNote = document.querySelector('.verification-note');
        const loginUserType = document.getElementById('loginUserType');
        const registerUserType = document.getElementById('registerUserType');

        function updateUserType(type) {
          userBtns.forEach(btn => {
            btn.classList.remove('active', 'escort');
          });

          const activeBtn = document.querySelector('[data-type="' + type + '"]');
          if (activeBtn) {
            activeBtn.classList.add('active');
          }
          
          if (type === 'escort') {
            if (activeBtn) activeBtn.classList.add('escort');
            loginCard.classList.add('escort-mode');
            logo.textContent = '👑';
            
            <?php if ($mode === 'register'): ?>
            title.textContent = 'Registro de Escort';
            subtitle.textContent = 'Únete a la plataforma premium';
            if (escortFields) escortFields.classList.add('active');
            if (verificationNote) verificationNote.style.display = 'block';
            if (registerUserType) registerUserType.value = 'escort';
            <?php else: ?>
            title.textContent = 'Login Escort';
            subtitle.textContent = 'Accede a tu panel exclusivo';
            if (loginUserType) loginUserType.value = 'escort';
            <?php endif; ?>
          } else {
            loginCard.classList.remove('escort-mode');
            logo.textContent = '🔥';
            
            <?php if ($mode === 'register'): ?>
            title.textContent = 'Crear Cuenta';
            subtitle.textContent = 'Únete a la mejor plataforma';
            if (escortFields) escortFields.classList.remove('active');
            if (verificationNote) verificationNote.style.display = 'none';
            if (registerUserType) registerUserType.value = 'client';
            <?php else: ?>
            title.textContent = 'Iniciar Sesión';
            subtitle.textContent = 'Accede a tu cuenta';
            if (loginUserType) loginUserType.value = 'user';
            <?php endif; ?>
          }
        }

        userBtns.forEach(function(btn) {
          btn.addEventListener('click', function() {
            const type = this.getAttribute('data-type');
            updateUserType(type);
          });
        });

        // Password strength - OTIMIZADO
        const passwordInput = document.getElementById('password');
        const strengthDiv = document.getElementById('passwordStrength');
        
        if (passwordInput && strengthDiv) {
          passwordInput.addEventListener('input', function() {
            const password = this.value;
            
            if (!password) {
              strengthDiv.style.display = 'none';
              return;
            }

            strengthDiv.style.display = 'block';
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;

            const fill = strengthDiv.querySelector('.strength-fill');
            const text = strengthDiv.querySelector('.strength-text');

            fill.className = 'strength-fill';
            
            if (strength < 2) {
              fill.classList.add('strength-weak');
              fill.style.width = '25%';
              text.textContent = 'Débil';
            } else if (strength < 4) {
              fill.classList.add('strength-medium');
              fill.style.width = '60%';
              text.textContent = 'Media';
            } else {
              fill.classList.add('strength-strong');
              fill.style.width = '100%';
              text.textContent = 'Fuerte';
            }
          });
        }

        // Form submission - OTIMIZADO
        const forms = document.querySelectorAll('form');
        forms.forEach(function(form) {
          form.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            const btnText = btn.querySelector('.btn-text');
            
            if (btn && btnText) {
              btn.disabled = true;
              btnText.innerHTML = '<div class="loading"></div>';
            }
          });
        });

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('type') === 'escort') {
          setTimeout(function() {
            updateUserType('escort');
          }, 100);
        }

        // Focus first input
        const firstInput = document.querySelector('.form-input');
        if (firstInput && window.innerWidth > 768) {
          firstInput.focus();
        }
      });
    });

    // Close menu on escape
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeMobileMenu();
    });

    // Tornar funções globais
    window.toggleMobileCitiesDropdown = toggleMobileCitiesDropdown;
  </script>
</body>
</html>