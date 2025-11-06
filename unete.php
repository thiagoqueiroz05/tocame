<?php include 'auth.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Únete - Escorts en España</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    /* Reset básico */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      background: linear-gradient(135deg, #0f0f0f 0%, #1a1a1a 50%, #0f0f0f 100%);
      color: white;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 2rem;
    }

    /* Header simplificado */
    .header {
      background: rgba(20, 20, 20, 0.95);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding: 1rem 0;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .header-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .logo {
      display: flex;
      align-items: center;
      font-size: 1.8rem;
      font-weight: bold;
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      text-decoration: none;
    }

    .logo-icon {
      margin-right: 0.5rem;
      font-size: 2rem;
    }

    .back-btn {
      color: white;
      text-decoration: none;
      padding: 0.5rem 1rem;
      border-radius: 25px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .back-btn:hover {
      border-color: #ff6b6b;
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      transform: translateY(-2px);
    }

    /* Main Content */
    .main {
      padding: 4rem 0;
      min-height: calc(100vh - 80px);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .unete-container {
      max-width: 900px;
      margin: 0 auto;
      text-align: center;
    }

    .hero-section {
      margin-bottom: 4rem;
    }

    .hero-title {
      font-size: 3.5rem;
      font-weight: bold;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, #ff6b6b, #feca57, #ff9ff3);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      line-height: 1.2;
    }

    .hero-subtitle {
      font-size: 1.3rem;
      color: #aaa;
      margin-bottom: 2rem;
      line-height: 1.5;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
      margin-bottom: 4rem;
    }

    .feature-card {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
      border-radius: 20px;
      padding: 2rem;
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: all 0.3s ease;
      backdrop-filter: blur(10px);
    }

    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 20px 40px rgba(255, 107, 107, 0.2);
      border-color: rgba(255, 107, 107, 0.3);
    }

    .feature-icon {
      font-size: 3rem;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .feature-title {
      font-size: 1.3rem;
      font-weight: bold;
      margin-bottom: 0.5rem;
      color: white;
    }

    .feature-description {
      color: #bbb;
      line-height: 1.6;
    }

    .cta-section {
      background: linear-gradient(135deg, rgba(255, 107, 107, 0.1), rgba(254, 202, 87, 0.1));
      border-radius: 25px;
      padding: 3rem 2rem;
      border: 1px solid rgba(255, 107, 107, 0.2);
      margin-bottom: 3rem;
    }

    .cta-title {
      font-size: 2.2rem;
      font-weight: bold;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .cta-description {
      font-size: 1.1rem;
      color: #ddd;
      margin-bottom: 2rem;
      line-height: 1.6;
    }

    .cta-buttons {
      display: flex;
      gap: 1.5rem;
      justify-content: center;
      flex-wrap: wrap;
    }

    .btn {
      padding: 1rem 2rem;
      border: none;
      border-radius: 30px;
      font-weight: bold;
      font-size: 1.1rem;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      min-width: 200px;
      justify-content: center;
    }

    .btn-primary {
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      color: white;
      box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
    }

    .btn-secondary {
      background: transparent;
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .btn-secondary:hover {
      border-color: #ff6b6b;
      background: rgba(255, 107, 107, 0.1);
      transform: translateY(-2px);
    }

    .stats-section {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 2rem;
      margin-bottom: 3rem;
    }

    .stat-card {
      text-align: center;
      padding: 1.5rem;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 15px;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      background: linear-gradient(135deg, #ff6b6b, #feca57);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      display: block;
    }

    .stat-label {
      color: #aaa;
      font-size: 0.9rem;
      margin-top: 0.5rem;
    }

    .benefits-section {
      margin-bottom: 3rem;
    }

    .benefits-list {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-top: 2rem;
    }

    .benefit-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 1rem;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 15px;
      border-left: 4px solid #ff6b6b;
    }

    .benefit-icon {
      font-size: 1.5rem;
      color: #feca57;
      flex-shrink: 0;
    }

    .benefit-text {
      color: #ddd;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .container {
        padding: 0 1rem;
      }

      .main {
        padding: 2rem 0;
      }

      .hero-title {
        font-size: 2.5rem;
      }

      .hero-subtitle {
        font-size: 1.1rem;
      }

      .features-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }

      .feature-card {
        padding: 1.5rem;
      }

      .cta-section {
        padding: 2rem 1rem;
      }

      .cta-title {
        font-size: 1.8rem;
      }

      .cta-buttons {
        flex-direction: column;
        align-items: center;
      }

      .btn {
        width: 100%;
        max-width: 300px;
      }

      .stats-section {
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
      }

      .stat-card {
        padding: 1rem;
      }

      .stat-number {
        font-size: 2rem;
      }

      .benefits-list {
        grid-template-columns: 1fr;
        gap: 1rem;
      }
    }

    /* Animações */
    .fade-in {
      opacity: 0;
      transform: translateY(30px);
      animation: fadeInUp 0.8s ease forwards;
    }

    .fade-in:nth-child(1) { animation-delay: 0.1s; }
    .fade-in:nth-child(2) { animation-delay: 0.2s; }
    .fade-in:nth-child(3) { animation-delay: 0.3s; }

    @keyframes fadeInUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .floating {
      animation: floating 3s ease-in-out infinite;
    }

    @keyframes floating {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }
  </style>
</head>
<body>
  <!-- Header -->
  <header class="header">
    <div class="container">
      <div class="header-content">
        <a href="index.php" class="logo">
          <span class="logo-icon">🔥</span>
          <span>Citas</span>
        </a>
        <a href="index.php" class="back-btn">
          <i class="fas fa-arrow-left"></i>
          <span>Volver</span>
        </a>
      </div>
    </div>
  </header>

  <!-- Main Content -->
  <main class="main">
    <div class="container">
      <div class="unete-container">
        <!-- Hero Section -->
        <div class="hero-section fade-in">
          <h1 class="hero-title floating">¡Únete a Nosotros!</h1>
          <p class="hero-subtitle">
            Forma parte de la plataforma líder de escorts en España.<br>
            Aumenta tu visibilidad y conecta con miles de clientes potenciales.
          </p>
        </div>

        <!-- Stats Section -->
        <div class="stats-section fade-in">
          <div class="stat-card">
            <div class="stat-number">50K+</div>
            <div class="stat-label">Visitas mensuales</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">500+</div>
            <div class="stat-label">Escorts registradas</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">24/7</div>
            <div class="stat-label">Soporte disponible</div>
          </div>
          <div class="stat-card">
            <div class="stat-number">100%</div>
            <div class="stat-label">Seguro y discreto</div>
          </div>
        </div>

        <!-- Features Grid -->
        <div class="features-grid fade-in">
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-eye"></i>
            </div>
            <h3 class="feature-title">Máxima Visibilidad</h3>
            <p class="feature-description">
              Tu perfil será visto por miles de usuarios diarios. Destacamos tu contenido en las mejores posiciones.
            </p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <h3 class="feature-title">100% Seguro</h3>
            <p class="feature-description">
              Protegemos tu privacidad y datos personales. Ambiente seguro y verificado para todos nuestros usuarios.
            </p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-chart-line"></i>
            </div>
            <h3 class="feature-title">Aumenta tus Ingresos</h3>
            <p class="feature-description">
              Conecta con más clientes y maximiza tus ganancias. Herramientas profesionales para gestionar tu negocio.
            </p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-headset"></i>
            </div>
            <h3 class="feature-title">Soporte 24/7</h3>
            <p class="feature-description">
              Nuestro equipo está disponible las 24 horas para ayudarte con cualquier duda o problema que tengas.
            </p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-mobile-alt"></i>
            </div>
            <h3 class="feature-title">Fácil de Usar</h3>
            <p class="feature-description">
              Plataforma intuitiva y optimizada para móviles. Gestiona tu perfil desde cualquier dispositivo.
            </p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-star"></i>
            </div>
            <h3 class="feature-title">Calidad Premium</h3>
            <p class="feature-description">
              Opciones VIP y Super VIP disponibles. Destaca entre la competencia con nuestros planes premium.
            </p>
          </div>
        </div>

        <!-- Benefits Section -->
        <div class="benefits-section fade-in">
          <h2 style="font-size: 2.2rem; margin-bottom: 2rem; background: linear-gradient(135deg, #ff6b6b, #feca57); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
            ¿Por qué elegir nuestra plataforma?
          </h2>
          
          <div class="benefits-list">
            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Registro rápido y sencillo en menos de 5 minutos</div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Control total sobre tu perfil y contenido</div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Comunicación directa con clientes potenciales</div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Estadísticas detalladas de visualizaciones</div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Múltiples opciones de pago y promociones</div>
            </div>

            <div class="benefit-item">
              <div class="benefit-icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="benefit-text">Comunidad activa en todas las ciudades de España</div>
            </div>
          </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section fade-in">
          <h2 class="cta-title">¡Comienza Ahora!</h2>
          <p class="cta-description">
            Únete a cientos de escorts que ya han transformado su negocio con nosotros.<br>
            El registro es gratuito y puedes empezar a recibir clientes hoy mismo.
          </p>
          
          <div class="cta-buttons">
            <?php if (isLoggedIn()): ?>
              <!-- Usuario logado: redirigir para cadastro de escort -->
              <a href="escort_register.php" class="btn btn-primary">
                <i class="fas fa-user-plus"></i>
                Registrar mi Perfil
              </a>
              <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-tachometer-alt"></i>
                Mi Dashboard
              </a>
            <?php else: ?>
              <!-- Usuario não logado: redirigir para login de escort -->
              <a href="login.php?mode=register&type=escort" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i>
                Registrarme como Escort
              </a>
              <a href="login.php" class="btn btn-secondary">
                <i class="fas fa-user"></i>
                Ya tengo cuenta
              </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Info Section -->
        <div class="fade-in" style="background: rgba(255, 255, 255, 0.03); border-radius: 20px; padding: 2rem; border: 1px solid rgba(255, 255, 255, 0.1);">
          <h3 style="font-size: 1.5rem; margin-bottom: 1rem; color: #ff6b6b;">
            <i class="fas fa-info-circle"></i> Información Importante
          </h3>
          <div style="color: #bbb; line-height: 1.6; text-align: left;">
            <p style="margin-bottom: 1rem;">
              • <strong>Verificación:</strong> Todos los perfiles pasan por un proceso de verificación para garantizar la autenticidad.
            </p>
            <p style="margin-bottom: 1rem;">
              • <strong>Privacidad:</strong> Tu información personal está protegida y nunca será compartida con terceros.
            </p>
            <p style="margin-bottom: 1rem;">
              • <strong>Soporte:</strong> Nuestro equipo está disponible para ayudarte en todo momento.
            </p>
            <p>
              • <strong>Legal:</strong> Cumplimos con todas las normativas legales aplicables en España.
            </p>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script>
    // Animação de scroll
    function animateOnScroll() {
      const elements = document.querySelectorAll('.fade-in');
      
      elements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        const elementVisible = 150;
        
        if (elementTop < window.innerHeight - elementVisible) {
          element.style.opacity = '1';
          element.style.transform = 'translateY(0)';
        }
      });
    }

    // Smooth scroll para botões
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });

    // Efeito de hover nos cards
    document.querySelectorAll('.feature-card').forEach(card => {
      card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-10px) scale(1.02)';
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
      });
    });

    // Parallax effect suave
    window.addEventListener('scroll', function() {
      const scrolled = window.pageYOffset;
      const parallax = document.querySelector('.hero-section');
      
      if (parallax) {
        const speed = scrolled * 0.5;
        parallax.style.transform = `translateY(${speed}px)`;
      }
      
      animateOnScroll();
    });

    // Initialize animations
    document.addEventListener('DOMContentLoaded', function() {
      animateOnScroll();
      
      // Aplicar animação inicial
      const fadeElements = document.querySelectorAll('.fade-in');
      fadeElements.forEach((element, index) => {
        element.style.animationDelay = `${index * 0.1}s`;
      });
    });
  </script>
</body>
</html>