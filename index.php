<?php include 'auth.php'; ?>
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
  
  <!-- SEO OTIMIZADO -->
  <title>TócameYA | Tocameya - Escorts en España | tocameya.com</title>
  <meta name="description" content="TócameYA (tocameya) - Plataforma líder de escorts en España. Encuentra acompañantes en Madrid, Barcelona y toda España. Tocameya es tu sitio de confianza.">
  <meta name="keywords" content="tocameya, TócameYA, escorts españa, escorts madrid, escorts barcelona, acompañantes españa, tocameyA, tocameya com">
  <meta name="author" content="TócameYA">
  <meta name="robots" content="index, follow">
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="TócameYA | Tocameya - Escorts en España">
  <meta property="og:description" content="TócameYA (tocameya) - Plataforma líder de escorts en España. Encuentra acompañantes verificadas en toda España.">
  <meta property="og:url" content="https://tocameya.com">
  <meta property="og:site_name" content="TócameYA">
  <meta property="og:locale" content="es_ES">
  
  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="TócameYA | Tocameya - Escorts en España">
  <meta name="twitter:description" content="TócameYA (tocameya) - Plataforma líder de escorts en España.">
  
  <!-- Canonical URL -->
  <link rel="canonical" href="https://tocameya.com">
  
  <!-- Hreflang para SEO internacional -->
  <link rel="alternate" hreflang="es" href="https://tocameya.com">
  <link rel="alternate" hreflang="es-ES" href="https://tocameya.com">
  
  <!-- Favicon e manifest -->
  <link rel="icon" href="/favicon.ico" type="image/x-icon">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png">
  
  <!-- DNS Prefetch para performance -->
  <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
  
  <!-- Schema.org JSON-LD para melhor SEO -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "TócameYA",
    "alternateName": ["tocameya", "Tocameya", "TocameyA"],
    "url": "https://tocameya.com",
    "logo": "https://tocameya.com/logo.png",
    "description": "Plataforma líder de escorts en España",
    "foundingDate": "2020",
    "address": {
      "@type": "PostalAddress",
      "addressCountry": "ES"
    },
    "sameAs": [
      "https://t.me/TocameyaNortes"
    ],
    "potentialAction": {
      "@type": "SearchAction",
      "target": {
        "@type": "EntryPoint",
        "urlTemplate": "https://tocameya.com/search?q={search_term_string}"
      },
      "query-input": "required name=search_term_string"
    }
  }
  </script>

  <!-- WebSite Schema para search box -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "WebSite",
    "name": "TócameYA",
    "alternateName": "tocameya",
    "url": "https://tocameya.com",
    "potentialAction": {
      "@type": "SearchAction",
      "target": {
        "@type": "EntryPoint",
        "urlTemplate": "https://tocameya.com/search?q={search_term_string}"
      },
      "query-input": "required name=search_term_string"
    }
  }
  </script>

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

/* Modal de Verificação de Idade - OTIMIZADO */
.age-verification-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.95);
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.age-verification-modal {
  background: #2a2a2a;
  border-radius: 20px;
  padding: 2rem;
  text-align: center;
  max-width: 400px;
  width: 90%;
  border: 1px solid rgba(255, 255, 255, 0.1);
  animation: modalShow 0.3s ease;
}

@keyframes modalShow {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}

.age-verification-icon {
  font-size: 3rem;
  color: #ff6b6b;
  margin-bottom: 1rem;
}

.age-verification-title {
  font-size: 1.5rem;
  font-weight: bold;
  margin-bottom: 1rem;
  color: #ff6b6b;
}

.age-verification-text {
  font-size: 1rem;
  color: #ccc;
  margin-bottom: 2rem;
  line-height: 1.5;
}

.age-verification-buttons {
  display: flex;
  gap: 1rem;
  justify-content: center;
  flex-wrap: wrap;
}

.age-btn {
  padding: 0.8rem 1.5rem;
  border: none;
  border-radius: 25px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 1rem;
  min-width: 120px;
}

.age-btn-yes {
  background: #00d2ff;
  color: white;
}

.age-btn-yes:hover {
  background: #00b8e6;
  transform: translateY(-1px);
}

.age-btn-no {
  background: #ff6b6b;
  color: white;
}

.age-btn-no:hover {
  background: #ff5252;
  transform: translateY(-1px);
}

.age-warning {
  font-size: 0.8rem;
  color: #888;
  margin-top: 1rem;
  font-style: italic;
}

/* Conteúdo principal */
.main-content {
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.3s ease;
}

.main-content.visible {
  opacity: 1;
  visibility: visible;
}

/* Header - OTIMIZADO */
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

.search-container {
  position: relative;
  display: flex;
  align-items: center;
}

.search-input {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 0.5rem 2rem 0.5rem 1rem;
  border-radius: 20px;
  outline: none;
  transition: all 0.2s ease;
  min-width: 180px;
}

.search-input:focus {
  background: rgba(255, 255, 255, 0.15);
  border-color: #ff6b6b;
}

.search-icon {
  position: absolute;
  right: 0.8rem;
  color: #888;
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

/* Botão destacado para Publicar - OTIMIZADO */
.btn-publish {
  background: linear-gradient(135deg, #ff6b6b, #feca57);
  color: white;
  border: 2px solid transparent;
  font-weight: bold;
  position: relative;
  overflow: hidden;
}

.btn-publish:hover {
  transform: translateY(-2px);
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

/* Mobile Publicar Perfil Button */
.mobile-publish-btn {
  display: none;
  background: linear-gradient(135deg, #ff6b6b, #feca57);
  color: white;
  padding: 0.4rem 0.6rem;
  border-radius: 15px;
  text-decoration: none;
  font-weight: bold;
  font-size: 0.6rem;
  transition: all 0.2s ease;
  margin-right: 0.5rem;
  border: none;
  white-space: nowrap;
}

.mobile-publish-btn:hover {
  transform: translateY(-1px);
}

.mobile-publish-btn i {
  margin-right: 0.2rem;
  font-size: 0.6rem;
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

.mobile-menu a {
  color: white;
  text-decoration: none;
  padding: 1rem;
  margin-bottom: 0.5rem;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: all 0.2s ease;
}

.mobile-menu a:hover {
  background: #ff6b6b;
}

/* Mobile dropdown - SIMPLIFICADO */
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

.mobile-nav-link {
  background: none;
  border: none;
  color: white;
  padding: 1rem;
  border-radius: 12px;
  display: flex;
  align-items: center;
  gap: 1rem;
  transition: all 0.2s ease;
  width: 100%;
  text-align: left;
  cursor: pointer;
  text-decoration: none;
  margin-bottom: 0.5rem;
}

.mobile-nav-link:hover {
  background: #ff6b6b;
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
  padding: 0.6rem 1rem;
  margin-bottom: 0.1rem;
  font-size: 0.85rem;
  border-radius: 6px;
}

/* Overlay */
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

/* User Menu - OTIMIZADO */
.user-menu {
  position: relative;
  display: flex;
  align-items: center;
  gap: 1rem;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.user-info:hover {
  background: rgba(255, 255, 255, 0.15);
}

.user-avatar {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #ff6b6b;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 0.8rem;
}

.user-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  background: #2a2a2a;
  border-radius: 12px;
  padding: 0.5rem 0;
  min-width: 180px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: all 0.2s ease;
  z-index: 1000;
}

.user-menu:hover .user-dropdown {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.7rem 1rem;
  color: white;
  text-decoration: none;
  transition: all 0.2s ease;
}

.dropdown-item:hover {
  background: rgba(255, 255, 255, 0.1);
}

.dropdown-item.logout {
  color: #ff6b6b;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.dropdown-item.logout:hover {
  background: rgba(255, 107, 107, 0.2);
}

/* Main Content */
.main {
  padding: 2rem 0;
}

/* Mobile Search - OTIMIZADO */
.mobile-search {
  display: none;
  padding: 1rem;
  background: rgba(255, 255, 255, 0.05);
  margin-bottom: 1rem;
  border-radius: 12px;
}

.mobile-search-input {
  width: 100%;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: white;
  padding: 0.7rem 1rem;
  border-radius: 8px;
  outline: none;
  transition: all 0.2s ease;
  font-size: 0.9rem;
}

.mobile-search-input:focus {
  border-color: #ff6b6b;
  background: rgba(255, 255, 255, 0.15);
}

.mobile-search-input::placeholder {
  color: #aaa;
}

/* Cities Grid - MELHORADO VISUALMENTE */
.cities-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 320px));
  gap: 1.5rem;
  margin-bottom: 3rem;
  justify-content: center;
}

.city-card {
  position: relative;
  border-radius: 20px;
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  text-decoration: none;
  color: white;
  background: linear-gradient(145deg, #2a2a2a, #1e1e1e);
  height: 200px;
  border: 2px solid transparent;
  background-clip: padding-box;
  box-shadow: 
    0 8px 25px rgba(0, 0, 0, 0.4),
    0 4px 15px rgba(0, 0, 0, 0.2);
}

.city-card::before {
  content: '';
  position: absolute;
  inset: -2px;
  padding: 2px;
  background: linear-gradient(135deg, #ff6b6b, #feca57, #48dbfb, #ff9ff3);
  border-radius: inherit;
  z-index: -1;
  opacity: 0;
  transition: opacity 0.4s ease;
}

.city-card:hover::before {
  opacity: 1;
}

.city-card:hover {
  transform: translateY(-8px) scale(1.02);
  box-shadow: 
    0 20px 40px rgba(0, 0, 0, 0.4),
    0 10px 25px rgba(255, 107, 107, 0.2);
}

.city-image {
  position: relative;
  height: 140px;
  overflow: hidden;
  background: linear-gradient(135deg, #333, #222);
}

.city-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: all 0.4s ease;
  filter: brightness(0.9) saturate(1.1);
}

.city-card:hover .city-image img {
  transform: scale(1.08);
  filter: brightness(1.1) saturate(1.3);
}

.city-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, 
    rgba(255, 107, 107, 0.8) 0%, 
    rgba(254, 202, 87, 0.7) 50%,
    rgba(72, 219, 251, 0.8) 100%);
  opacity: 0;
  transition: opacity 0.4s ease;
  backdrop-filter: blur(2px);
}

.city-card:hover .city-overlay {
  opacity: 1;
}

.city-indicator {
  position: absolute;
  top: 15px;
  right: 15px;
  width: 12px;
  height: 12px;
  background: radial-gradient(circle, #00ff88, #00cc66);
  border-radius: 50%;
  animation: cityPulse 2s infinite;
  box-shadow: 
    0 0 10px #00ff88,
    0 0 20px rgba(0, 255, 136, 0.5);
}

@keyframes cityPulse {
  0%, 100% { 
    transform: scale(1);
    box-shadow: 0 0 10px #00ff88, 0 0 20px rgba(0, 255, 136, 0.5);
  }
  50% { 
    transform: scale(1.2);
    box-shadow: 0 0 15px #00ff88, 0 0 30px rgba(0, 255, 136, 0.7);
  }
}

.city-icon {
  position: absolute;
  top: 50%;
  right: 20px;
  transform: translateY(-50%);
  font-size: 2rem;
  color: white;
  opacity: 0.7;
  transition: all 0.4s ease;
  text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
}

.city-card:hover .city-icon {
  transform: translateY(-50%) translateX(-8px) rotate(15deg);
  opacity: 1;
  color: #fff;
  text-shadow: 0 4px 12px rgba(0, 0, 0, 0.8);
}

.city-info {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 1.2rem;
  background: linear-gradient(to top, 
    rgba(0, 0, 0, 0.95) 0%, 
    rgba(0, 0, 0, 0.8) 70%,
    transparent 100%);
  height: 60px;
  display: flex;
  align-items: center;
  backdrop-filter: blur(10px);
}

.city-info h3 {
  font-size: 1.2rem;
  font-weight: 700;
  margin: 0;
  background: linear-gradient(135deg, #fff, #f0f0f0);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
  letter-spacing: 0.5px;
}

.city-card:hover .city-info h3 {
  background: linear-gradient(135deg, #fff, #feca57);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

/* Show More Button */
.show-more-cities {
  display: none;
  width: 100%;
  text-align: center;
  margin: 1rem 0 2rem;
}

.show-more-btn {
  padding: 0.7rem 1.5rem;
  background: #ff6b6b;
  color: white;
  border: none;
  border-radius: 20px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.show-more-btn:hover {
  transform: translateY(-1px);
}

/* Sections */
section {
  margin-bottom: 3rem;
}

section h2 {
  font-size: 2rem;
  text-align: center;
  margin-bottom: 1.5rem;
  position: relative;
}

/* Cores específicas para cada seção com gradientes */
section h2.super-vip-title {
  background: linear-gradient(135deg, #ff0844, #ff6b6b);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

section h2.vip-title {
  background: linear-gradient(135deg, #ff6b6b, #feca57);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

section h2.top-title {
  background: linear-gradient(135deg, #feca57, #ff9ff3);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

section h2.outras-title {
  background: linear-gradient(135deg, #48dbfb, #54a0ff);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

/* After pseudo-elements com cores e tamanhos originais */
section h2.super-vip-title::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 240px;
  height: 3px;
  background: linear-gradient(135deg, #ff0844, #ff6b6b);
  border-radius: 2px;
}

section h2.vip-title::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 140px;
  height: 3px;
  background: linear-gradient(135deg, #ff6b6b, #feca57);
  border-radius: 2px;
}

section h2.top-title::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 140px;
  height: 3px;
  background: linear-gradient(135deg, #feca57, #ff9ff3);
  border-radius: 2px;
}

section h2.outras-title::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 100px;
  height: 3px;
  background: linear-gradient(135deg, #48dbfb, #54a0ff);
  border-radius: 2px;
}

/* Footer - OTIMIZADO */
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

/* Mobile Responsive - OTIMIZADO */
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

  .mobile-publish-btn {
    display: inline-flex;
    align-items: center;
  }

  .container {
    padding: 0 1rem;
  }

  .mobile-search {
    display: block;
  }

  /* Cities Grid Mobile - MELHORADO VISUALMENTE */
  .cities-grid {
    grid-template-columns: repeat(3, 1fr) !important;
    gap: 0.8rem !important;
    margin-bottom: 1.5rem !important;
  }

  .city-card {
    height: 120px !important;
    border-radius: 16px !important;
  }

  .city-card::before {
    inset: -1px;
    padding: 1px;
  }

  .city-image {
    height: 80px !important;
  }

  .city-overlay {
    background: linear-gradient(135deg, 
      rgba(255, 107, 107, 0.9) 0%, 
      rgba(254, 202, 87, 0.8) 100%);
  }

  .city-info {
    padding: 0.6rem !important;
    height: 40px !important;
    background: linear-gradient(to top, 
      rgba(0, 0, 0, 0.95) 0%, 
      rgba(0, 0, 0, 0.7) 100%) !important;
    border-radius: 0 0 16px 16px !important;
  }

  .city-info h3 {
    font-size: 0.75rem !important;
    letter-spacing: 0.2px;
  }

  .city-icon {
    font-size: 1rem !important;
    right: 6px !important;
    top: 6px !important;
    transform: none !important;
    text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
  }

  .city-card:hover .city-icon {
    transform: rotate(10deg) !important;
  }

  .city-indicator {
    width: 8px;
    height: 8px;
    top: 8px;
    right: 8px;
  }

  .mobile-search-input {
    font-size: 0.85rem;
    padding: 0.6rem;
  }

  /* Modal responsivo */
  .age-verification-modal {
    padding: 1.5rem;
    margin: 1rem;
  }

  .age-verification-title {
    font-size: 1.3rem;
  }

  .age-verification-buttons {
    flex-direction: column;
  }

  .age-btn {
    width: 100%;
    margin-bottom: 0.5rem;
  }

  section h2 {
    font-size: 1.5rem;
  }
}

/* Loading Animation - SIMPLIFICADO */
.loading {
  opacity: 0;
  animation: fadeIn 0.3s ease forwards;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

/* Scroll Animations - OTIMIZADO */
.animate-on-scroll {
  opacity: 0;
  transform: translateY(20px);
  transition: all 0.3s ease;
}

.animate-on-scroll.visible {
  opacity: 1;
  transform: translateY(0);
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
  <!-- Modal de Verificação de Idade -->
  <div class="age-verification-overlay" id="ageVerificationOverlay">
    <div class="age-verification-modal">
      <div class="age-verification-icon">
        <i class="fas fa-exclamation-triangle"></i>
      </div>
      <h1 class="age-verification-title">Verificación de Edad</h1>
      <p class="age-verification-text">
        Este sitio web contiene contenido para adultos.<br>
        Debes ser mayor de 18 años para acceder.
      </p>
      <div class="age-verification-buttons">
        <button class="age-btn age-btn-yes" onclick="confirmAge(true)">
          <i class="fas fa-check"></i> Sí, soy mayor de 18 años
        </button>
        <button class="age-btn age-btn-no" onclick="confirmAge(false)">
          <i class="fas fa-times"></i> No, soy menor de 18 años
        </button>
      </div>
      <p class="age-warning">
        Al hacer clic en "Sí", confirmas que eres mayor de edad en tu jurisdicción.
      </p>
    </div>
  </div>

  <!-- Conteúdo principal -->
  <div class="main-content" id="mainContent">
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

      <!-- Mobile nav items -->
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
          <!-- Cidades serão carregadas via JavaScript -->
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
          <!-- Cidades serão carregadas via JavaScript -->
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
          <!-- Cidades serão carregadas via JavaScript -->
        </div>
      </div>

      <a href="https://t.me/TocameyaNortes" target="_blank"><i class="fab fa-telegram"></i> Telegram</a>
      
      <?php if (isLoggedIn()): ?>
        <?php $current_user = getCurrentUser(); ?>
        <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0; padding-top: 1rem;">
          <div style="padding: 1rem; background: rgba(255,255,255,0.05); border-radius: 10px; margin-bottom: 1rem;">
            <strong><?= htmlspecialchars($current_user['username']) ?></strong>
          </div>
          <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
          <?php if (isAdmin()): ?>
          <a href="admin_escorts.php"><i class="fas fa-cog"></i> Admin</a>
          <?php endif; ?>
          <a href="?logout=1" onclick="return confirm('Sair?')"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
      <?php else: ?>
        <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0; padding-top: 1rem;">
          <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
          <a href="login.php?mode=register"><i class="fas fa-user-plus"></i> Registrar</a>
        </div>
      <?php endif; ?>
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
                <!-- Cidades serão carregadas via JavaScript -->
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
                <!-- Cidades serão carregadas via JavaScript -->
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
                <!-- Cidades serão carregadas via JavaScript -->
              </div>
              <a href="index.php?type=trans" class="view-all-cities">
                <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
              </a>
            </div>
          </div>

          <a href="https://t.me/TocameyaNortes" target="_blank" class="nav-link telegram"><i class="fab fa-telegram"></i>Telegram</a>
        </nav>

        <!-- Mobile Menu Button + Publish Button -->
        <div class="mobile-actions">
          <?php if (!isLoggedIn()): ?>
          <a href="login.php?mode=register&type=escort" class="mobile-publish-btn">
            <i class="fas fa-plus-circle"></i>Publicar tu perfil
          </a>
          <?php endif; ?>
          <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
          </button>
        </div>
        
        <!-- Desktop Action Buttons -->
        <div class="header-actions">
          <?php if (isLoggedIn()): ?>
            <?php $current_user = getCurrentUser(); ?>
            <div class="user-menu">
              <div class="user-info">
                <div class="user-avatar">
                  <?= strtoupper(substr($current_user['username'], 0, 1)) ?>
                </div>
                <span><?= htmlspecialchars($current_user['username']) ?></span>
              </div>
              <div class="user-dropdown">
                <a href="dashboard.php" class="dropdown-item">
                  <i class="fas fa-user"></i> Dashboard
                </a>
                <?php if (isAdmin()): ?>
                <a href="admin_escorts.php" class="dropdown-item">
                  <i class="fas fa-cog"></i> Admin
                </a>
                <?php endif; ?>
                <a href="?logout=1" class="dropdown-item logout" onclick="return confirm('Sair?')">
                  <i class="fas fa-sign-out-alt"></i> Sair
                </a>
              </div>
            </div>
          <?php else: ?>
            <a href="login.php?mode=register&type=escort" class="btn btn-publish">Publica tu Perfil</a>
            <a href="login.php" class="btn btn-outline">Login</a>
            <a href="unete.php" class="btn btn-outline">Únete</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="main">
      <div class="container">
        <!-- Mobile Search -->
        <div class="mobile-search">
          <input type="text" class="mobile-search-input" placeholder="🔍 Buscar ciudades..." id="mobileSearchInput">
        </div>

        <!-- Cities Grid -->
        <div class="cities-grid" id="citiesGrid">
          <?php
          $conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");
          $result = $conn->query("SELECT * FROM cities ORDER BY id DESC");

          while ($city = $result->fetch_assoc()):
          ?>
            <a href="cidade.php?slug=<?= $city['slug'] ?>&type=<?= $_GET['type'] ?? 'chica' ?>" class="city-card" data-city-name="<?= strtolower(htmlspecialchars($city['title'])) ?>">
              <div class="city-image">
                <img src="<?= $city['image_url'] ?>" alt="<?= htmlspecialchars($city['title']) ?>" loading="lazy">
                <div class="city-overlay"></div>
                <div class="city-indicator"></div>
                <div class="city-icon"><i class="fas fa-chevron-right"></i></div>
              </div>
              <div class="city-info">
                <h3><?= htmlspecialchars($city['title']) ?></h3>
              </div>
            </a>
          <?php endwhile; ?>
        </div>

        <!-- Show More Cities Button (Mobile Only) -->
        <div class="show-more-cities" id="showMoreCities">
          <button class="show-more-btn" id="showMoreBtn">
            <i class="fas fa-plus"></i>
            <span id="showMoreText">Ver más ciudades</span>
          </button>
        </div>

        <?php
        // Incluir cards das escorts usando o sistema original
        function renderSection($conn, $filter, $title, $emoji, $cssClass) {
          $_GET['filter'] = $filter;
          ob_start();
          include 'cards.php';
          $cards = trim(ob_get_clean());
          if (!empty($cards)) {
            echo "<section class='animate-on-scroll'><h2 class='$cssClass'>$emoji $title</h2>$cards</section>";
          }
        }

        renderSection($conn, 'super_vip', 'Super VIP', '🔥', 'super-vip-title');
        renderSection($conn, 'vip', 'VIP', '💎', 'vip-title');
        renderSection($conn, 'top', 'TOP', '⭐', 'top-title');

        // Outras acompanhantes
        $type = $_GET['type'] ?? 'chica';
        $query = "SELECT * FROM escorts WHERE type = ? AND super_vip = 0 AND vip = 0 AND top = 0 ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $type);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
          echo "<section class='animate-on-scroll'><h2 class='outras-title'>💋 Outras Acompanhantes</h2>";
          
          // Usar o sistema de cards original
          $_GET['filter'] = 'others';
          ob_start();
          include 'cards.php';
          $cards = trim(ob_get_clean());
          echo $cards;
          
          echo "</section>";
        }
        ?>

        <footer class="footer">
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
            AVISO LEGAL=> Los menores de edad tienen terminantemente prohibida la entrada a este sitio web.
          </div>
        </footer>
      </div>
    </main>
  </div>

  <script>
    // OTIMIZADO: Variáveis globais simplificadas
    var showingAllCities = false;
    var citiesData = [];
    var isSearchActive = false;

    // OTIMIZADO: Funções de verificação de idade
    function confirmAge(isAdult) {
      if (isAdult) {
        sessionStorage.setItem('ageVerified', 'true');
        document.getElementById('ageVerificationOverlay').style.display = 'none';
        document.getElementById('mainContent').classList.add('visible');
      } else {
        alert('Você deve ser maior de 18 anos para acessar este site.');
        window.location.href = 'https://www.google.com';
      }
    }

    function checkAgeVerification() {
      const ageVerified = sessionStorage.getItem('ageVerified');
      
      if (ageVerified === 'true') {
        document.getElementById('ageVerificationOverlay').style.display = 'none';
        document.getElementById('mainContent').classList.add('visible');
      } else {
        document.getElementById('ageVerificationOverlay').style.display = 'flex';
        document.getElementById('mainContent').classList.remove('visible');
      }
    }

    // OTIMIZADO: Carregar dados das cidades
    function loadCitiesData() {
      <?php
      $conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");
      $result = $conn->query("SELECT * FROM cities ORDER BY title ASC");
      
      echo "citiesData = [";
      $first = true;
      while ($city = $result->fetch_assoc()) {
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
      
      document.querySelectorAll('.mobile-nav-toggle .dropdown-arrow').forEach(arr => {
        if (arr !== arrow) arr.style.transform = 'rotate(0deg)';
      });
      
      // Toggle atual
      dropdown.classList.toggle('active');
      arrow.style.transform = dropdown.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    // OTIMIZADO: Aplicar visibilidade das cidades
    function applyCityVisibility() {
      const cityCards = document.querySelectorAll('.city-card');
      const isMobile = window.innerWidth <= 768;
      
      cityCards.forEach((card, index) => {
        if (isSearchActive) return;
        
        if (isMobile) {
          card.style.display = (!showingAllCities && index >= 12) ? 'none' : 'block';
        } else {
          card.style.display = 'block';
        }
      });
    }

    // OTIMIZADO: Toggle mais cidades
    function toggleMoreCities() {
      const showMoreBtn = document.getElementById('showMoreBtn');
      const showMoreText = document.getElementById('showMoreText');
      const icon = showMoreBtn.querySelector('i');
      
      if (!showingAllCities) {
        showMoreText.textContent = 'Ver menos ciudades';
        icon.className = 'fas fa-minus';
        showingAllCities = true;
      } else {
        showMoreText.textContent = 'Ver más ciudades';
        icon.className = 'fas fa-plus';
        showingAllCities = false;
        document.getElementById('citiesGrid').scrollIntoView({ behavior: 'smooth' });
      }
      
      if (!isSearchActive) applyCityVisibility();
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

    // OTIMIZADO: Busca mobile
    function initMobileSearch() {
      const searchInput = document.getElementById('mobileSearchInput');
      if (!searchInput) return;
      
      searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        const cityCards = document.querySelectorAll('.city-card');
        const showMoreSection = document.getElementById('showMoreCities');
        
        if (searchTerm === '') {
          isSearchActive = false;
          if (window.innerWidth <= 768 && showMoreSection) {
            showMoreSection.style.display = 'block';
          }
          applyCityVisibility();
        } else {
          isSearchActive = true;
          if (showMoreSection) showMoreSection.style.display = 'none';
          
          cityCards.forEach(function(card) {
            const cityName = card.getAttribute('data-city-name') || '';
            const isMatch = cityName.includes(searchTerm);
            card.style.display = isMatch ? 'block' : 'none';
          });
        }
      });
    }

    // OTIMIZADO: Busca desktop
    function initDesktopSearch() {
      const searchInput = document.querySelector('.search-input');
      if (!searchInput) return;
      
      searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const cards = document.querySelectorAll('.escort-card, .city-card');
        
        cards.forEach(function(card) {
          const isVisible = card.textContent.toLowerCase().includes(searchTerm);
          card.style.display = isVisible ? 'block' : 'none';
        });
      });
    }

    // OTIMIZADO: Animação de scroll
    function animateOnScroll() {
      const elements = document.querySelectorAll('.animate-on-scroll');
      
      elements.forEach(function(element) {
        const elementTop = element.getBoundingClientRect().top;
        if (elementTop < window.innerHeight - 50) {
          element.classList.add('visible');
        }
      });
    }

    // OTIMIZADO: Handle resize
    function handleResize() {
      const showMoreSection = document.getElementById('showMoreCities');
      
      if (window.innerWidth > 768) {
        if (showMoreSection) showMoreSection.style.display = 'none';
        if (!isSearchActive) {
          document.querySelectorAll('.city-card').forEach(card => {
            card.style.display = 'block';
          });
        }
      } else {
        if (showMoreSection && !isSearchActive) {
          showMoreSection.style.display = 'block';
        }
        if (!isSearchActive) applyCityVisibility();
      }
    }

    // OTIMIZADO: Initialize - usando requestAnimationFrame para performance
    document.addEventListener('DOMContentLoaded', function() {
      checkAgeVerification();
      
      requestAnimationFrame(() => {
        loadCitiesData();
        populateDesktopDropdowns();
        populateMobileDropdowns();
        
        // Event listeners
        const showMoreBtn = document.getElementById('showMoreBtn');
        if (showMoreBtn) showMoreBtn.addEventListener('click', toggleMoreCities);
        
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', toggleMobileMenu);
        
        const mobileMenuClose = document.getElementById('mobileMenuClose');
        if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeMobileMenu);
        
        const mobileOverlay = document.getElementById('mobileOverlay');
        if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);
        
        initDesktopSearch();
        initMobileSearch();
        animateOnScroll();
        handleResize();
        
        // OTIMIZADO: Throttled scroll e resize
        let scrollTimeout;
        window.addEventListener('scroll', () => {
          if (scrollTimeout) return;
          scrollTimeout = setTimeout(() => {
            animateOnScroll();
            scrollTimeout = null;
          }, 100);
        });
        
        let resizeTimeout;
        window.addEventListener('resize', () => {
          clearTimeout(resizeTimeout);
          resizeTimeout = setTimeout(handleResize, 200);
        });
      });
    });

    // Close menu on escape
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeMobileMenu();
    });

    // Tornar funções globais
    window.toggleMobileCitiesDropdown = toggleMobileCitiesDropdown;
    window.confirmAge = confirmAge;

  </script>

</body>
</html>