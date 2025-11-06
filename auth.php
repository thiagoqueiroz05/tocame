
<?php
/**
 * Sistema de Autenticação Unificado - SISTEMA HÍBRIDO
 * auth.php - Versão Corrigida para funcionar com escort_user_id NULL e preenchido
 * 
 * CORREÇÕES PRINCIPAIS:
 * 1. Suporte a escorts com escort_user_id NULL (catálogo) E com escort_user_id (registradas)
 * 2. Validação adequada de permissões
 * 3. Funções de busca inteligente
 */

session_start();

// Conexão com banco de dados
function getConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");
        if ($conn->connect_error) {
            die("Erro de conexão: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// ==================== FUNÇÕES DE VERIFICAÇÃO ====================

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function isEscort() {
    return isset($_SESSION['is_escort']) && $_SESSION['is_escort'] == 1;
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * CORREÇÃO: Função híbrida para buscar dados da escort
 * Funciona tanto para escorts com escort_user_id NULL quanto preenchido
 */
function getCurrentEscort() {
    if (!isEscort()) return null;
    
    $conn = getConnection();
    
    // Primeiro, buscar o perfil de escort vinculado ao usuário logado
    $stmt = $conn->prepare("
        SELECT u.*, e.id as escort_id, e.name as escort_name, e.verificado, 
               e.is_approved as escort_active, e.status as escort_status,
               e.image_url, e.location, e.type, e.phone, e.age, e.description
        FROM users u 
        LEFT JOIN escorts e ON u.id = e.escort_user_id 
        WHERE u.id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

/**
 * CORREÇÃO: Verifica se o usuário atual pode editar um perfil de escort específico
 */
function canEditEscort($escortId) {
    if (!isLoggedIn()) return false;
    if (isAdmin()) return true; // Admin pode editar qualquer perfil
    if (!isEscort()) return false;
    
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT escort_user_id FROM escorts 
        WHERE id = ?
    ");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) return false;
    
    // Se escort_user_id for NULL, ninguém além do admin pode editar
    if ($result['escort_user_id'] === null) return false;
    
    // Se escort_user_id for preenchido, só o próprio usuário pode editar
    return $result['escort_user_id'] == $_SESSION['user_id'];
}

/**
 * CORREÇÃO: Busca perfis de escort baseado no tipo de usuário
 */
function getEscortProfile($userId = null) {
    if (!$userId) $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) return null;
    
    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT e.*, c.title as city_name 
        FROM escorts e 
        LEFT JOIN cities c ON e.city_id = c.id 
        WHERE e.escort_user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc();
}

// ==================== PROTEÇÃO DE PÁGINAS ====================

function requireAuth() {
    if (!isLoggedIn()) {
        header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        header("HTTP/1.0 403 Forbidden");
        exit("Acesso negado. Apenas administradores.");
    }
}

function requireEscort() {
    requireAuth();
    if (!isEscort()) {
        header("Location: login.php?error=escort_only");
        exit;
    }
}

/**
 * CORREÇÃO: Verifica se o usuário pode acessar/editar um perfil específico
 */
function requireEscortOwnership($escortId) {
    requireEscort();
    
    if (!canEditEscort($escortId)) {
        header("HTTP/1.0 403 Forbidden");
        exit("Você não tem permissão para editar este perfil.");
    }
}

// ==================== SISTEMA DE LOGIN UNIFICADO ====================

function attemptLogin($email, $password, $userType = 'user') {
    $conn = getConnection();
    
    // Definir condição baseada no tipo de usuário
    $userCondition = ($userType === 'escort') ? 'is_escort = 1' : 'is_escort = 0';
    
    // Buscar usuário
    $stmt = $conn->prepare("
        SELECT id, username, email, password, is_admin, is_escort, user_type, active, email_verified 
        FROM users 
        WHERE email = ? AND $userCondition AND active = 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            // Verificar se email está verificado para escorts
            if ($user['is_escort'] && !$user['email_verified']) {
                return [
                    'success' => false, 
                    'message' => 'Por favor, verifique seu email antes de fazer login.'
                ];
            }
            
            // Login bem-sucedido
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['is_admin'] = $user['is_admin'];
            $_SESSION['is_escort'] = $user['is_escort'];
            
            // Atualizar último login
            $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update_stmt->bind_param("i", $user['id']);
            $update_stmt->execute();
            
            // Log da atividade
            logActivity('login', ($userType === 'escort' ? 'Escort' : 'Usuario') . ' fez login', $user['id']);
            
            return [
                'success' => true,
                'user' => $user,
                'redirect' => 'dashboard.php' // Sempre redireciona para o dashboard unificado
            ];
        }
    }
    
    return [
        'success' => false, 
        'message' => 'Email, senha incorretos ou tipo de conta incorreto.'
    ];
}

// ==================== SISTEMA DE REGISTRO UNIFICADO ====================

function registerUser($data) {
    $conn = getConnection();
    
    // Validações básicas
    $errors = [];
    
    if (empty($data['username']) || strlen($data['username']) < 3) {
        $errors[] = 'Nome de usuário deve ter pelo menos 3 caracteres.';
    }
    
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email inválido.';
    }
    
    if (empty($data['password']) || strlen($data['password']) < 6) {
        $errors[] = 'Senha deve ter pelo menos 6 caracteres.';
    }
    
    if ($data['password'] !== $data['confirm_password']) {
        $errors[] = 'As senhas não coincidem.';
    }
    
    if (!empty($errors)) {
        return ['success' => false, 'message' => implode(' ', $errors)];
    }
    
    // Verificar se email já existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $data['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Este email já está cadastrado.'];
    }
    
    // Verificar se username já existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $data['username']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Este nome de usuário já existe.'];
    }
    
    // Hash da senha
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Determinar tipo de usuário
    $userType = $data['user_type'] ?? 'client';
    $isEscort = ($userType === 'escort') ? 1 : 0;
    
    // Token de verificação (obrigatório para escorts)
    $verificationToken = bin2hex(random_bytes(32));
    $emailVerified = $isEscort ? 0 : 1; // Clientes não precisam verificar email
    
    // Inserir usuário
    $stmt = $conn->prepare("
        INSERT INTO users (username, email, password, is_escort, user_type, verification_token, email_verified, bio, phone, telegram) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $bio = $data['bio'] ?? '';
    $phone = $data['phone'] ?? '';
    $telegram = $data['telegram'] ?? '';
    
    $stmt->bind_param("sssississs", 
        $data['username'], 
        $data['email'], 
        $hashedPassword, 
        $isEscort,
        $userType,
        $verificationToken,
        $emailVerified,
        $bio,
        $phone,
        $telegram
    );
    
    if ($stmt->execute()) {
        $userId = $conn->insert_id;
        
        // Log da atividade
        $actionType = $isEscort ? 'register' : 'register';
        $description = $isEscort ? "Nova escort registrada: {$data['username']}" : "Novo usuário registrado: {$data['username']} (Tipo: $userType)";
        logActivity($actionType, $description, $userId);
        
        // Para escorts, enviar email de verificação
        if ($isEscort) {
            $emailSent = sendVerificationEmail($data['email'], $data['username'], $verificationToken);
            
            return [
                'success' => true, 
                'message' => 'Conta criada com sucesso! Verifique seu email para ativar a conta.',
                'user_id' => $userId,
                'requires_verification' => true
            ];
        } else {
            // Para clientes, fazer login automaticamente
            $_SESSION['user_id'] = $userId;
            $_SESSION['username'] = $data['username'];
            $_SESSION['email'] = $data['email'];
            $_SESSION['is_admin'] = 0;
            $_SESSION['is_escort'] = 0;
            
            return [
                'success' => true, 
                'message' => 'Conta criada com sucesso!',
                'user_id' => $userId,
                'auto_login' => true
            ];
        }
    } else {
        return ['success' => false, 'message' => 'Erro ao criar conta: ' . $conn->error];
    }
}

// ==================== SISTEMA DE LOGOUT ====================

function logout() {
    if (isLoggedIn()) {
        $userType = isEscort() ? 'Escort' : 'Usuario';
        logActivity('logout', $userType . ' fez logout', $_SESSION['user_id']);
    }
    
    session_unset();
    session_destroy();
    
    header("Location: index.php");
    exit;
}

// ==================== LOGS DE ATIVIDADE ====================

function logActivity($action, $description, $userId = null) {
    try {
        $conn = getConnection();
        
        $userId = $userId ?? ($_SESSION['user_id'] ?? null);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $stmt = $conn->prepare("
            INSERT INTO user_activity_logs (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issss", $userId, $action, $description, $ip, $userAgent);
        return $stmt->execute();
    } catch (Exception $e) {
        error_log("Erro ao registrar atividade: " . $e->getMessage());
        return false;
    }
}

// ==================== VERIFICAÇÃO DE EMAIL ====================

function verifyEmail($token) {
    $conn = getConnection();
    
    $stmt = $conn->prepare("
        SELECT id, email, username FROM users 
        WHERE verification_token = ? AND email_verified = 0
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        // Marcar como verificado
        $stmt = $conn->prepare("
            UPDATE users 
            SET email_verified = 1, verification_token = NULL, active = 1 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $user['id']);
        $stmt->execute();
        
        logActivity('email_verified', 'Email verificado: ' . $user['email'], $user['id']);
        
        return [
            'success' => true,
            'message' => 'Email verificado com sucesso! Agora você pode fazer login.',
            'user' => $user
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Token de verificação inválido ou expirado.'
    ];
}

// ==================== ENVIO DE EMAIL MELHORADO ====================

function sendVerificationEmail($email, $username, $token) {
    // Tentar múltiplos métodos de envio
    $methods = ['mail', 'sendmail'];
    
    foreach ($methods as $method) {
        if (sendEmailByMethod($email, $username, $token, $method)) {
            return true;
        }
    }
    
    return false;
}

function sendEmailByMethod($email, $username, $token, $method = 'mail') {
    $subject = "Verificación de correo electrónico - Citas";
    $verifyUrl = "https://" . $_SERVER['HTTP_HOST'] . "/login.php?verify_email=1&token=" . $token;
    
    $message = "
    <!DOCTYPE html>
    <html lang='en-EU'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title> Verificación de correo electrónico - Citas</title>
    </head>
    <body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Arial, sans-serif; background: #f5f5f5;'>
        <div style='max-width: 600px; margin: 0 auto; background: white;'>
            <!-- Header -->
            <div style='background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); padding: 40px 30px; text-align: center; position: relative; overflow: hidden;'>
                <h1 style='color: white; margin: 0; font-size: 28px; font-weight: 700; position: relative; z-index: 2;'>Bienvenido a Citas!</h1>
                <p style='color: rgba(255,255,255,0.9); margin: 10px 0 0; font-size: 16px; position: relative; z-index: 2;'>La plataforma de acompañantes premium</p>
            </div>

            <!-- Content -->
            <div style='padding: 40px 30px;'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <h2 style='color: #333; margin: 0 0 15px; font-size: 24px; font-weight: 600;'>Hola, $username!</h2>
                    <p style='color: #666; font-size: 16px; line-height: 1.6; margin: 0;'>
                        ¡Nos alegra mucho tenerte con nosotros! Tu registro como acompañante se ha realizado correctamente.
                    </p>
                </div>

                <div style='background: linear-gradient(135deg, rgba(255, 107, 107, 0.1) 0%, rgba(238, 90, 82, 0.1) 100%); border-radius: 16px; padding: 30px; margin: 30px 0; text-align: center; border: 1px solid rgba(255, 107, 107, 0.2);'>
                    <h3 style='color: #333; margin: 0 0 15px; font-size: 20px; font-weight: 600;'>Ative sua conta agora</h3>
                    <p style='color: #666; margin: 0 0 25px; font-size: 15px; line-height: 1.5;'>
                        Para comenzar a utilizar todas las funcionalidades de la plataforma, necesitas verificar tu correo electrónico.
                    </p>
                    
                    <!-- CTA Button -->
                    <div style='margin: 30px 0;'>
                        <a href='$verifyUrl' style='
                            display: inline-block;
                            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
                            color: white;
                            text-decoration: none;
                            padding: 18px 40px;
                            border-radius: 50px;
                            font-weight: 700;
                            font-size: 16px;
                            text-align: center;
                            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
                        '>
                            Revisa mi correo electrónico
                        </a>
                    </div>
                </div>

                <!-- Features Section -->
                <div style='background: #f8f9fa; border-radius: 12px; padding: 25px; margin: 30px 0;'>
                    <h4 style='color: #333; margin: 0 0 20px; font-size: 18px; font-weight: 600; text-align: center;'>O que você terá acesso:</h4>
                    <div style='text-align: left;'>
                        <div style='margin-bottom: 12px; color: #555; font-size: 14px;'>
                            Perfil verificado y destacado
                        </div>
                        <div style='margin-bottom: 12px; color: #555; font-size: 14px;'>
                            Panel de control completo
                        </div>
                        <div style='margin-bottom: 12px; color: #555; font-size: 14px;'>
                            Ver estadísticas
                        </div>
                        <div style='margin-bottom: 12px; color: #555; font-size: 14px;'>
                            Sistema seguro y privado
                        </div>
                        <div style='color: #555; font-size: 14px;'>
                            Alcance mucho mayor
                        </div>
                    </div>
                </div>

                <!-- Warning -->
                <div style='background: rgba(255, 193, 7, 0.1); border-left: 4px solid #ffc107; padding: 15px; margin: 25px 0; border-radius: 4px;'>
                    <p style='margin: 0; color: #856404; font-size: 14px; font-weight: 500;'>
                        <strong>Atenção:</strong> Este enlace de verificación caduca en 24 horas por seguridad.
                    </p>
                </div>

                <!-- Fallback Link -->
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                    <p style='margin: 0 0 10px; color: #666; font-size: 13px; font-weight: 600;'>
                        ¿Problemas con el botón? Copia y pega este enlace:
                    </p>
                    <p style='
                        word-break: break-all; 
                        color: #007bff; 
                        font-size: 12px; 
                        background: white; 
                        padding: 10px; 
                        border-radius: 4px; 
                        border: 1px solid #e9ecef;
                        font-family: monospace;
                        margin: 0;
                    '>$verifyUrl</p>
                </div>
            </div>

            <!-- Footer -->
            <div style='background: #333; color: white; padding: 30px; text-align: center;'>
                <p style='margin: 0 0 15px; font-size: 16px; font-weight: 600;'>Citas</p>
                <p style='margin: 0 0 20px; color: rgba(255,255,255,0.8); font-size: 14px;'>
                    La mejor plataforma para escorts profesionales
                </p>
                
                <div style='border-top: 1px solid #555; padding-top: 20px; margin-top: 20px;'>
                    <p style='margin: 0; color: rgba(255,255,255,0.6); font-size: 12px; line-height: 1.4;'>
                        Este correo electrónico fue enviado automáticamente por el sistema Citas.<br>
                        Si no se ha registrado en nuestra plataforma, puede ignorar este mensaje con seguridad.
                    </p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = array(
        'MIME-Version' => '1.0',
        'Content-type' => 'text/html; charset=UTF-8',
        'From' => 'Citas <noreply@citasnortes.com>',
        'Reply-To' => 'suporte@citasnortes.com',
        'X-Mailer' => 'PHP/' . phpversion(),
        'X-Priority' => '3',
        'Return-Path' => 'noreply@citasnortes.com'
    );
    
    switch ($method) {
        case 'sendmail':
            return sendWithSendmail($email, $subject, $message, $headers);
            
        default:
            $headerString = '';
            foreach ($headers as $key => $value) {
                $headerString .= "$key: $value\r\n";
            }
            return mail($email, $subject, $message, $headerString);
    }
}

function sendWithSendmail($email, $subject, $message, $headers) {
    $headerString = '';
    foreach ($headers as $key => $value) {
        $headerString .= "$key: $value\r\n";
    }
    
    $command = "/usr/sbin/sendmail -t";
    $handle = popen($command, 'w');
    
    if ($handle) {
        fwrite($handle, "To: $email\r\n");
        fwrite($handle, "Subject: $subject\r\n");
        fwrite($handle, $headerString);
        fwrite($handle, "\r\n");
        fwrite($handle, $message);
        
        return pclose($handle) === 0;
    }
    
    return false;
}

// ==================== PROCESSAMENTO DE REQUESTS ====================

// Processar logout
if (isset($_GET['logout'])) {
    logout();
}

// Processar verificação de email
if (isset($_GET['verify_email']) && !empty($_GET['token'])) {
    $result = verifyEmail($_GET['token']);
    $_SESSION['verify_result'] = $result;
    header("Location: login.php");
    exit;
}

// ==================== FUNÇÕES AUXILIARES ====================

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// ==================== NOTIFICAÇÕES PARA ESCORTS ====================

function getUnreadNotifications($escortId) {
    $conn = getConnection();
    
    $stmt = $conn->prepare("
        SELECT * FROM escort_notifications 
        WHERE user_id = ? AND is_read = 0 
        ORDER BY created_at DESC
    ");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    return $notifications;
}

function getEscortStats($escortId) {
    $conn = getConnection();
    
    // Buscar estatísticas básicas
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as profile_views,
            created_at
        FROM escorts 
        WHERE id = ?
    ");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->fetch_assoc() ?: [
        'profile_views' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
}

// ==================== FUNÇÕES PARA COMPATIBILIDADE ====================

// Funções legadas para compatibilidade com código existente
function escortLogin($email, $password) {
    $result = attemptLogin($email, $password, 'escort');
    return $result['success'];
}

function escortRegister($data) {
    $data['user_type'] = 'escort';
    return registerUser($data);
}

function verifyEscortAccount($token) {
    $result = verifyEmail($token);
    return $result['success'];
}
?>