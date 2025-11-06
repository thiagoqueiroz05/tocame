<?php
require_once 'auth.php';

$success = false;
$error = '';

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    if (verifyEscortAccount($token)) {
        $success = true;
    } else {
        $error = 'Token inválido ou expirado.';
    }
} else {
    $error = 'Token de verificação não fornecido.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificação de Email - Citas</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --error-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-bg: #0a0a0a;
            --card-bg: linear-gradient(145deg, #1e1e1e, #2a2a2a);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #ffffff;
            --text-secondary: #b8b8b8;
        }

        body {
            background: var(--dark-bg);
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(240, 147, 251, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(0, 242, 254, 0.1) 0%, transparent 50%);
            color: var(--text-primary);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .verify-container {
            max-width: 500px;
            width: 100%;
            background: var(--card-bg);
            border-radius: 24px;
            padding: 3rem;
            border: 1px solid var(--border-color);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .verify-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: <?= $success ? 'var(--success-gradient)' : 'var(--error-gradient)' ?>;
        }

        .verify-icon {
            font-size: 4rem;
            margin-bottom: 2rem;
            animation: bounceIn 1s ease-out;
        }

        .verify-icon.success {
            color: #4facfe;
        }

        .verify-icon.error {
            color: #fa709a;
        }

        .verify-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            background: <?= $success ? 'var(--success-gradient)' : 'var(--error-gradient)' ?>;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .verify-message {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 3rem;
            line-height: 1.6;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1.2rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            font-size: 1rem;
            position: relative;
            overflow: hidden;
            margin: 0.5rem;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--success-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateY(-2px);
        }

        .success-features {
            background: rgba(79, 172, 254, 0.1);
            border: 1px solid rgba(79, 172, 254, 0.3);
            border-radius: 16px;
            padding: 2rem;
            margin: 2rem 0;
            text-align: left;
        }

        .success-features h3 {
            color: #4facfe;
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }

        .feature-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .feature-list li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .feature-list li i {
            color: #4facfe;
            width: 20px;
        }

        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                opacity: 1;
                transform: scale(1.1);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        @media (max-width: 768px) {
            .verify-container {
                padding: 2rem;
                margin: 1rem;
            }

            .verify-title {
                font-size: 2rem;
            }

            .verify-icon {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <div class="verify-container fade-in-up">
        <?php if ($success): ?>
            <div class="verify-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1 class="verify-title">Email Verificado!</h1>
            
            <p class="verify-message">
                Parabéns! Seu email foi verificado com sucesso. Sua conta de escort está agora ativa e você pode fazer login para acessar seu painel.
            </p>

            <div class="success-features">
                <h3>
                    <i class="fas fa-rocket"></i>
                    Próximos Passos
                </h3>
                <ul class="feature-list">
                    <li>
                        <i class="fas fa-sign-in-alt"></i>
                        Faça login em sua conta
                    </li>
                    <li>
                        <i class="fas fa-user-edit"></i>
                        Complete seu perfil
                    </li>
                    <li>
                        <i class="fas fa-camera"></i>
                        Adicione suas melhores fotos
                    </li>
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        Configure sua localização
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        Aguarde aprovação (até 24h)
                    </li>
                </ul>
            </div>

            <a href="escort_login.php" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i>
                Fazer Login Agora
            </a>
            
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i>
                Ir para o Site
            </a>

        <?php else: ?>
            <div class="verify-icon error">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            
            <h1 class="verify-title">Erro na Verificação</h1>
            
            <p class="verify-message">
                <?= htmlspecialchars($error) ?>
                <br><br>
                O link pode ter expirado ou já ter sido usado. Tente fazer login ou solicite um novo email de verificação.
            </p>

            <a href="escort_login.php" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i>
                Tentar Login
            </a>
            
            <a href="escort_register.php" class="btn btn-secondary">
                <i class="fas fa-user-plus"></i>
                Criar Nova Conta
            </a>
        <?php endif; ?>
    </div>

    <script>
        // Confetti animation para sucesso
        <?php if ($success): ?>
        function createConfetti() {
            const colors = ['#4facfe', '#00f2fe', '#667eea', '#764ba2'];
            const confettiCount = 50;
            
            for (let i = 0; i < confettiCount; i++) {
                setTimeout(() => {
                    const confetti = document.createElement('div');
                    confetti.style.position = 'fixed';
                    confetti.style.left = Math.random() * 100 + 'vw';
                    confetti.style.top = '-10px';
                    confetti.style.width = '10px';
                    confetti.style.height = '10px';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.borderRadius = '50%';
                    confetti.style.pointerEvents = 'none';
                    confetti.style.zIndex = '9999';
                    confetti.style.animation = `fall 3s linear infinite`;
                    
                    document.body.appendChild(confetti);
                    
                    setTimeout(() => {
                        confetti.remove();
                    }, 3000);
                }, i * 100);
            }
        }

        // CSS para animação de confetti
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fall {
                0% {
                    transform: translateY(-100vh) rotate(0deg);
                    opacity: 1;
                }
                100% {
                    transform: translateY(100vh) rotate(360deg);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Executar confetti após um delay
        setTimeout(createConfetti, 500);
        <?php endif; ?>

        // Auto redirect após 10 segundos se for sucesso
        <?php if ($success): ?>
        let countdown = 10;
        const countdownInterval = setInterval(() => {
            countdown--;
            if (countdown <= 0) {
                clearInterval(countdownInterval);
                window.location.href = 'escort_login.php?verified=1';
            }
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>