<?php
/**
 * Dashboard Unificado - Escort e Cliente
 * NOVO: Sistema VIP com limites de fotos + Vídeo de Apresentação
 * Super VIP: GIF na foto principal + 8 fotos na galeria + 2 vídeos
 * VIP: 6 fotos na galeria + 1 vídeo
 * TOP: 4 fotos na galeria + sem vídeos (precisa upgrade)
 * Todos: Vídeo de apresentação MP4 (15s máximo)
 */

require_once 'auth.php';
require_once 'plans_config.php';

// Verificar autenticação
requireAuth();

$conn = getConnection();
$currentUser = getCurrentUser();

if (!function_exists('_roleFromUser')) {
    function _roleFromUser($u) {
        if (!$u) return 'client';
        if (!empty($u['user_type'])) return $u['user_type'];
        if (!empty($u['is_admin']))  return 'admin';
        if (!empty($u['is_escort'])) return 'escort';
        return 'client';
    }
}
$CURRENT_ROLE = _roleFromUser($currentUser);

// Corrige "Membro desde" quando data nula
$__memberTs = (!empty($currentUser['created_at']) ? strtotime($currentUser['created_at']) : 0);
$__memberFmt = $__memberTs > 0 ? date('M Y', $__memberTs) : '—';

// NOVO: Função para verificar se escort tem plano ativo
function hasActivePlan($user) {
    if (!$user) return false;
    
    $validPlans = ['super_vip', 'vip', 'top'];
    $currentPlan = $user['current_plan'] ?? '';
    $planExpires = $user['plan_expires_at'] ?? null;
    
    // Verificar se tem plano válido e não expirou
    if (in_array($currentPlan, $validPlans)) {
        if (!$planExpires) return true; // Plano sem expiração
        return strtotime($planExpires) > time(); // Verificar se não expirou
    }
    
    return false;
}

// NOVA FUNÇÃO: Obter flags VIP baseadas no plano do usuário
function getVipFlagsFromUserPlan($user) {
    if (!$user) return ['super_vip' => 0, 'vip' => 0, 'top' => 0];
    
    $currentPlan = $user['current_plan'] ?? 'free';
    $planExpires = $user['plan_expires_at'] ?? null;
    
    // Verificar se plano não expirou
    if ($planExpires && strtotime($planExpires) <= time()) {
        return ['super_vip' => 0, 'vip' => 0, 'top' => 0];
    }
    
    // Definir flags baseadas no plano
    switch ($currentPlan) {
        case 'super_vip':
            return ['super_vip' => 1, 'vip' => 0, 'top' => 0];
        case 'vip':
            return ['super_vip' => 0, 'vip' => 1, 'top' => 0];
        case 'top':
            return ['super_vip' => 0, 'vip' => 0, 'top' => 1];
        default:
            return ['super_vip' => 0, 'vip' => 0, 'top' => 0];
    }
}

// NOVO: Função para obter limites baseados no plano
function getGalleryLimit($plan) {
    $limits = [
        'super_vip' => 8,
        'vip' => 6,
        'top' => 4,
        'free' => 0
    ];
    return $limits[$plan] ?? 0;
}

// NOVO: Função para obter limites de vídeos
function getVideoLimit($plan) {
    $limits = [
        'super_vip' => 2,
        'vip' => 1,
        'top' => 0,  // TOP não pode fazer upload de vídeos
        'free' => 0
    ];
    return $limits[$plan] ?? 0;
}

function canUseGif($plan) {
    return $plan === 'super_vip';
}

function canUploadVideos($plan) {
    return in_array($plan, ['super_vip', 'vip']);
}

$userId = $_SESSION['user_id'];

$success = '';
$error = '';

// Determinar tipo de usuário e buscar dados específicos
$isEscort = ($currentUser['is_escort'] == 1);
$escortProfile = null;
$clientStats = null;
$hasActiveEscortPlan = false;

if ($isEscort) {
    // NOVO: Verificar se tem plano ativo
    $hasActiveEscortPlan = hasActivePlan($currentUser);
    
    // Buscar perfil da escort
    $stmt = $conn->prepare("
        SELECT e.*, c.title as city_name 
        FROM escorts e 
        LEFT JOIN cities c ON e.city_id = c.id 
        WHERE e.escort_user_id = ?
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $escortProfile = $result->fetch_assoc();
    
    // Buscar estatísticas da escort (se existir perfil)
    if ($escortProfile) {
        $escortId = $escortProfile['id'];
        
        // Estatísticas de likes
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total_likes 
            FROM likes 
            WHERE target_type = 'escort' AND target_id = ?
        ");
        $stmt->bind_param("i", $escortId);
        $stmt->execute();
        $likesResult = $stmt->get_result()->fetch_assoc();
        
        // Estatísticas de comentários
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total_comments 
            FROM comments 
            WHERE target_type = 'escort' AND target_id = ?
        ");
        $stmt->bind_param("i", $escortId);
        $stmt->execute();
        $commentsResult = $stmt->get_result()->fetch_assoc();
        
        // Fotos na galeria
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total_photos 
            FROM escort_gallery 
            WHERE escort_id = ?
        ");
        $stmt->bind_param("i", $escortId);
        $stmt->execute();
        $photosResult = $stmt->get_result()->fetch_assoc();
        
        // NOVO: Vídeos na galeria
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total_videos 
            FROM escort_presentation_videos 
            WHERE escort_id = ? AND is_active = 1
        ");
        $stmt->bind_param("i", $escortId);
        $stmt->execute();
        $videosResult = $stmt->get_result()->fetch_assoc();
        
        $escortProfile['stats'] = [
            'likes' => $likesResult['total_likes'],
            'comments' => $commentsResult['total_comments'],
            'photos' => $photosResult['total_photos'],
            'videos' => $videosResult['total_videos'],
            'profile_views' => rand(150, 500) // Simulado por enquanto
        ];
    }
} else {
    // Buscar estatísticas do cliente
    $stmt = $conn->prepare("
        SELECT 
            (SELECT COUNT(*) FROM likes WHERE user_id = ?) as likes_given,
            (SELECT COUNT(*) FROM comments WHERE user_id = ?) as comments_made,
            (SELECT COUNT(DISTINCT target_id) FROM likes WHERE user_id = ? AND target_type = 'escort') as escorts_liked
    ");
    $stmt->bind_param("iii", $userId, $userId, $userId);
    $stmt->execute();
    $clientStats = $stmt->get_result()->fetch_assoc();
    
    // Escorts favoritas
    $stmt = $conn->prepare("
        SELECT e.id, e.name, e.image_url, e.location, c.title as city_name
        FROM likes l
        JOIN escorts e ON l.target_id = e.id AND l.target_type = 'escort'
        LEFT JOIN cities c ON e.city_id = c.id
        WHERE l.user_id = ?
        ORDER BY l.created_at DESC
        LIMIT 6
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $favoriteEscorts = $stmt->get_result();
}

// Buscar notificações
$notifications = [];
if ($isEscort && $escortProfile) {
    $stmt = $conn->prepare("
        SELECT * FROM escort_notifications 
        WHERE user_id = ? AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
}

// Processamento de formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_user_profile':
                // Actualizar perfil básico do usuário
                $username = trim($_POST['username']);
                $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';
                $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
                $telegram = isset($_POST['telegram']) ? trim($_POST['telegram']) : '';
                
                if (!empty($username)) {
                    // Verificar se o username já existe
                    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $stmt->bind_param("si", $username, $userId);
                    $stmt->execute();
                    $existing = $stmt->get_result()->fetch_assoc();
                    
                    if ($existing) {
                        $error = 'Este nombre de usuario ya está en uso.';
                    } else {
                        $stmt = $conn->prepare("
                            UPDATE users 
                            SET username = ?, bio = ?, phone = ?, telegram = ?
                            WHERE id = ?
                        ");
                        $stmt->bind_param("ssssi", $username, $bio, $phone, $telegram, $userId);
                        
                        if ($stmt->execute()) {
                            $success = '¡Perfil actualizado exitosamente!';
                            $_SESSION['username'] = $username;
                            $currentUser = getCurrentUser(); // Recarregar dados
                        } else {
                            $error = 'Error al actualizar el perfil.';
                        }
                    }
                } else {
                    $error = 'El nombre de usuario es obligatorio.';
                }
                break;
                
            case 'create_escort_profile':
            case 'update_escort_profile':
                if (!$isEscort) {
                    $error = 'Acceso denegado.';
                    break;
                }
                
                // NOVO: Verificar plano ativo para criação de perfil
                if ($_POST['action'] === 'create_escort_profile' && !$hasActiveEscortPlan) {
                    $error = 'Necesitas un plan activo (Super VIP, VIP o TOP) para crear tu perfil de escort.';
                    break;
                }
                
                // Dados do perfil da escort
                $name = isset($_POST['name']) ? trim($_POST['name']) : '';
                $age = !empty($_POST['age']) ? intval($_POST['age']) : null;
                $type = isset($_POST['type']) ? $_POST['type'] : 'chica';
                $location = isset($_POST['location']) ? trim($_POST['location']) : '';
                $zone = isset($_POST['zone']) ? trim($_POST['zone']) : '';
                $description = isset($_POST['description']) ? trim($_POST['description']) : '';
                $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
                $nationality = isset($_POST['nationality']) ? trim($_POST['nationality']) : '';
                $city_id = !empty($_POST['city_id']) ? intval($_POST['city_id']) : null;
                
                // CORRIGIDO: Usar current_image_url para foto de perfil
                $current_image_url = isset($_POST['current_image_url']) ? trim($_POST['current_image_url']) : '';
                
                // Coordenadas do mapa
                $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
                $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
                $map_address = isset($_POST['map_address']) ? trim($_POST['map_address']) : '';
                
                // NOVO: Obter flags VIP baseadas no plano atual
                $vipFlags = getVipFlagsFromUserPlan($currentUser);
                
                // Validações
                if (empty($name)) {
                    $error = 'El nombre es obligatorio.';
                    break;
                }
                
                // CORRIGIDO: Verificar imagem apenas se não existe perfil ou se foi removida
                if ($_POST['action'] === 'create_escort_profile' && empty($current_image_url)) {
                    $error = 'Una imagen es obligatoria para el perfil.';
                    break;
                }
                
                // Validar Edad se fornecida
                if ($age !== null && ($age < 18 || $age > 99)) {
                    $error = 'La edad debe estar entre 18 y 99 años.';
                    break;
                }
                
                try {
                    $conn->autocommit(false); // Iniciar transação
                    
                    if ($_POST['action'] === 'create_escort_profile') {
                        // Verificar se já existe um perfil para este usuário
                        $stmt = $conn->prepare("SELECT id FROM escorts WHERE escort_user_id = ?");
                        $stmt->bind_param("i", $userId);
                        $stmt->execute();
                        $existing = $stmt->get_result()->fetch_assoc();
                        
                        if ($existing) {
                            $error = 'Ya tienes un perfil de escort.';
                            $conn->rollback();
                            break;
                        }
                        
                        // CORRIGIDO: Criar novo perfil com flags VIP corretas
                        $stmt = $conn->prepare("
                            INSERT INTO escorts 
                            (escort_user_id, name, age, type, location, zone, description, phone, nationality, 
                             city_id, image_url, latitude, longitude, map_address,
                             status, whatsapp, telegram, vip, top, super_vip, verificado, is_approved, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 0, 0, ?, ?, ?, 0, 1, NOW(), NOW())
                        ");
                        
                        $stmt->bind_param("isissssssisddsiii", 
                            $userId,            
                            $name,              
                            $age,               
                            $type,              
                            $location,          
                            $zone,              
                            $description,       
                            $phone,             
                            $nationality,       
                            $city_id,           
                            $current_image_url, 
                            $latitude,          
                            $longitude,         
                            $map_address,
                            $vipFlags['vip'],
                            $vipFlags['top'],
                            $vipFlags['super_vip']
                        );
                        
                        if ($stmt->execute()) {
                            $newEscortId = $conn->insert_id;
                            $conn->commit();
                            $success = '¡Perfil creado y enviado para aprobación!';
                            
                            // Log da atividad
                            if (function_exists('logActivity')) {
                                logActivity('profile_created', "Criou perfil: $name", $userId);
                            }
                            
                            // Criar notificação para a escort
                            $notifStmt = $conn->prepare("
                                INSERT INTO escort_notifications 
                                (user_id, escort_id, type, title, message, created_at) 
                                VALUES (?, ?, 'profile_created', 'Perfil Criado', 
                                        'Su perfil ha sido creado y está pendiente de aprobación.', NOW())
                            ");
                            $notifStmt->bind_param("ii", $userId, $newEscortId);
                            $notifStmt->execute();
                            
                            // Recarregar dados do perfil
                            header("Location: " . $_SERVER['PHP_SELF'] . "?success=profile_created");
                            exit;
                        } else {
                            $conn->rollback();
                            error_log("Erro SQL ao Crear perfil: " . $stmt->error);
                            $error = 'Error al crear el perfil. Inténtalo de nuevo.';
                        }
                    } else {
                        // Actualizar perfil existente
                        if (!$escortProfile) {
                            $error = 'Perfil no encontrado.';
                            $conn->rollback();
                            break;
                        }
                        
                        // CORRIGIDO: Actualizar perfil com flags VIP corretas
                        $stmt = $conn->prepare("
                            UPDATE escorts SET 
                            name = ?, age = ?, type = ?, location = ?, zone = ?, description = ?,
                            phone = ?, nationality = ?, city_id = ?, image_url = ?,
                            latitude = ?, longitude = ?, map_address = ?, status = 'pending',
                            vip = ?, top = ?, super_vip = ?, updated_at = NOW()
                            WHERE escort_user_id = ? AND id = ?
                        ");
                        
                        $stmt->bind_param("sissssssisddsiiiii", 
                            $name,                    
                            $age,                     
                            $type,                    
                            $location,                
                            $zone,                    
                            $description,             
                            $phone,                   
                            $nationality,             
                            $city_id,                 
                            $current_image_url,       
                            $latitude,                
                            $longitude,               
                            $map_address,
                            $vipFlags['vip'],
                            $vipFlags['top'],
                            $vipFlags['super_vip'],
                            $userId,                  
                            $escortProfile['id']      
                        );
                        
                        if ($stmt->execute()) {
                            $conn->commit();
                            $success = '¡Perfil actualizado y enviado para nueva aprobación!';
                            
                            // Log da atividad
                            if (function_exists('logActivity')) {
                                logActivity('profile_updated', "Perfil actualizado: $name", $userId);
                            }
                            
                            // Recarregar dados do perfil - redirect limpo
                            header("Location: dashboard.php?success=profile_updated");
                            exit;
                        } else {
                            $conn->rollback();
                            error_log("Erro SQL ao Actualizar perfil: " . $stmt->error);
                            $error = 'Error al actualizar el perfil. Inténtalo de nuevo.';
                        }
                    }
                } catch (Exception $e) {
                    $conn->rollback();
                    error_log("Exceção ao salvar perfil: " . $e->getMessage());
                    $error = 'Error al guardar el perfil. Inténtalo de nuevo.';
                } finally {
                    $conn->autocommit(true); // Restaurar autocommit
                }
                break;
        }
    }
}

// Verificar mensagens de sucesso da URL
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'profile_created':
            $success = '¡Perfil creado exitosamente y enviado para aprobación!';
            break;
        case 'profile_updated':
            $success = '¡Perfil actualizado exitosamente!';
            break;
    }
}

// Buscar Ciudads para o formulário
$cities = $conn->query("SELECT id, title FROM cities ORDER BY title ASC");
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
/* Aceleração GPU para evitar flash branco em scroll rápido */
.main-container, .cards, .card, .section, header, footer, img, .grid, .escort-card, .profile-card, .stat-card, .welcome-section {
  will-change: transform;
  transform: translateZ(0);
  backface-visibility: hidden;
}
*{-webkit-tap-highlight-color: transparent;}
</style>
<meta name="theme-color" content="#0f0f0f">

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEscort ? 'Panel de acompañantes' : 'Mi perfil' ?> - <?= htmlspecialchars($currentUser['username']) ?> - TócameYA</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <style>
        /* Reset e Variáveis CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #ff6b6b, #feca57);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-bg: #0a0a0a;
            --card-bg: linear-gradient(145deg, #1e1e1e, #2a2a2a);
            --glass-bg: rgba(255, 255, 255, 0.05);
            --border-color: rgba(255, 255, 255, 0.1);
            --text-primary: #ffffff;
            --text-secondary: #b8b8b8;
            --accent-color: #ff6b6b;
        }

        body {
            background: var(--dark-bg);
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(240, 147, 251, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 107, 107, 0.08) 0%, transparent 40%);
            color: var(--text-primary);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            line-height: 1.6;
        }

        /* Header Moderno */
        .header {
            background: rgba(0, 0, 0, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .header-content {
            max-width: 1600px;
            margin: 0 auto;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 2rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .header-nav {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .nav-item {
            color: var(--text-secondary);
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-item:hover, .nav-item.active {
            color: white;
            background: var(--secondary-gradient);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        /* Container */
        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Welcome Section Moderna */
        .welcome-section {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            text-align: center;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--secondary-gradient);
        }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--secondary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .welcome-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .user-type-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-escort {
            background: var(--secondary-gradient);
            color: white;
        }

        .badge-client {
            background: var(--success-gradient);
            color: white;
        }

        /* Stats Grid Modernizado */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem 1.5rem;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--secondary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(255, 107, 107, 0.15);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            background: var(--secondary-gradient);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--secondary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.95rem;
        }

        /* Cards Modernizados */
        .card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--secondary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .card:hover::before {
            transform: scaleX(1);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            background: var(--secondary-gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.25rem;
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* NOVO: Aviso de Plano Requerido */
        .plan-required-warning {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .plan-required-warning::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }

        .plan-required-warning > * {
            position: relative;
            z-index: 1;
        }

        .plan-required-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .plan-required-title {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .plan-required-text {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            opacity: 0.95;
            line-height: 1.6;
        }

        .plan-required-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .plan-required-btn {
            padding: 1rem 2rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .plan-required-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Forms Modernizados */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            background: var(--glass-bg);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
            background: rgba(255, 255, 255, 0.08);
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Select Styling Melhorado */
        .form-group select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23ff6b6b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
            appearance: none;
            cursor: pointer;
        }

        .form-group select option {
            background: #2a2a2a;
            color: white;
            padding: 0.5rem;
        }

        .form-group select option:hover {
            background: var(--accent-color);
        }

        /* Upload de Imagens CSS */
        .image-upload-container {
            position: relative;
            margin-top: 0.5rem;
        }

        .current-image-preview {
            position: relative;
            max-width: 300px;
            margin-bottom: 1rem;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid var(--border-color);
        }

        .current-image-preview img {
            width: 100%;
            height: auto;
            display: block;
        }

        .image-overlay {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .current-image-preview:hover .image-overlay {
            opacity: 1;
        }

        .remove-image-btn {
            background: var(--danger-gradient);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .remove-image-btn:hover {
            transform: scale(1.1);
        }

        .upload-area {
            position: relative;
            border: 2px dashed var(--border-color);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            background: var(--glass-bg);
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .upload-area:hover, .upload-area.dragover {
            border-color: var(--accent-color);
            background: rgba(255, 107, 107, 0.1);
        }

        .upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-placeholder {
            pointer-events: none;
        }

        .upload-placeholder i {
            font-size: 3rem;
            color: var(--accent-color);
            margin-bottom: 1rem;
        }

        .upload-placeholder p {
            font-size: 1.1rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .upload-placeholder small {
            color: var(--text-secondary);
        }

        .upload-preview {
            position: relative;
            max-width: 100%;
            border-radius: 8px;
            overflow: hidden;
        }

        .upload-preview img {
            width: 100%;
            height: auto;
            max-height: 300px;
            object-fit: cover;
        }

        .remove-preview-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .remove-preview-btn:hover {
            background: var(--danger-gradient);
        }

        .upload-progress {
            margin-top: 1rem;
            display: none;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--glass-bg);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--success-gradient);
            width: 0%;
            transition: width 0.3s ease;
        }

        .progress-text {
            text-align: center;
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        /* Galeria */
        .gallery-section {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .gallery-upload {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .gallery-upload input[type="file"] {
            flex: 1;
            min-width: 200px;
            padding: 0.75rem;
            background: var(--glass-bg);
            border: 2px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
        }

        .gallery-upload input[type="file"]:focus {
            border-color: var(--accent-color);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .gallery-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 3/4;
            border: 2px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .gallery-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-item-overlay {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .gallery-item:hover .gallery-item-overlay {
            opacity: 1;
        }

        .remove-gallery-btn {
            background: var(--danger-gradient);
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .remove-gallery-btn:hover {
            transform: scale(1.1);
        }

        /* NOVO: Seção de Vídeo Completa */
        .video-section {
            margin-top: 2rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .video-upload {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1.5rem 0;
            flex-wrap: wrap;
        }

        .video-upload input[type="file"] {
            padding: 0.75rem;
            background: var(--glass-bg);
            border: 2px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
        }

        .video-upload input[type="file"]:focus {
            border-color: var(--accent-color);
        }

        .video-preview {
            position: relative;
            max-width: 600px;
            margin: 1.5rem 0;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid var(--border-color);
            background: rgba(0, 0, 0, 0.1);
        }

        .video-preview video {
            width: 100%;
            height: auto;
            display: block;
            max-height: 400px;
        }

        .video-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .video-info > div {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .video-info > div:last-child {
            margin-bottom: 0;
        }

        .video-info i {
            color: var(--accent-color);
            width: 16px;
            text-align: center;
        }

        /* NOVO: Grid de vídeos */
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .video-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid var(--border-color);
            background: rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .video-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .video-item video {
            width: 100%;
            height: auto;
            display: block;
            max-height: 250px;
        }

        .video-item-info {
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
        }

        .video-item-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .video-item-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .video-item-overlay {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .video-item:hover .video-item-overlay {
            opacity: 1;
        }

        .remove-video-btn {
            background: var(--danger-gradient);
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.25rem;
            transition: all 0.3s ease;
        }

        .remove-video-btn:hover {
            transform: scale(1.1);
        }

        /* Progress bar para vídeo */
        #videoUploadProgress {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 1rem;
        }

        #videoUploadProgress .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        #videoUploadProgress .progress-fill {
            height: 100%;
            background: var(--success-gradient);
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 4px;
        }

        #videoUploadProgress .progress-text {
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        /* Área de drop para vídeos */
        #videoDropArea {
            border: 2px dashed var(--border-color);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            background: var(--glass-bg);
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        #videoDropArea:hover, #videoDropArea.dragover {
            border-color: var(--accent-color);
            background: rgba(255, 107, 107, 0.1);
        }

        #videoDropArea .upload-placeholder {
            pointer-events: none;
        }

        #videoDropArea .upload-placeholder i {
            font-size: 2.5rem;
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }

        #videoDropArea .upload-placeholder p {
            font-size: 1rem;
            color: var(--text-primary);
            margin-bottom: 0.3rem;
        }

        #videoDropArea .upload-placeholder small {
            color: var(--text-secondary);
        }

        .limit-info {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            color: #ffc107;
            font-size: 0.9rem;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }

        /* NOVO: Aviso de upgrade para TOP */
        .upgrade-warning {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .upgrade-warning::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
        }

        .upgrade-warning > * {
            position: relative;
            z-index: 1;
        }

        .upgrade-warning h4 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .upgrade-warning p {
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .upgrade-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .upgrade-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .plan-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .plan-super-vip {
            background: linear-gradient(135deg, #ff0844, #ff6b6b);
            color: white;
        }

        .plan-vip {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            color: white;
        }

        .plan-top {
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            color: white;
        }

        /* Buttons Modernizados */
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: var(--secondary-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-secondary {
            background: var(--glass-bg);
            color: var(--text-secondary);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateY(-2px);
            border-color: var(--accent-color);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn:disabled:hover {
            transform: none;
            box-shadow: none;
        }

        /* Status Indicators */
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-draft { 
            background: rgba(255, 255, 255, 0.1); 
            color: var(--text-secondary); 
        }
        .status-pending { 
            background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); 
            color: white; 
        }
        .status-approved { 
            background: var(--success-gradient); 
            color: white; 
        }
        .status-rejected { 
            background: var(--danger-gradient); 
            color: white; 
        }

        /* Map Section */
        .map-section {
            margin: 2rem 0;
            padding: 1.5rem;
            background: var(--glass-bg);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        #map {
            width: 100%;
            height: 300px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .map-controls {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
            margin-top: 1rem;
        }

        /* Escorts Grid */
        .escorts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .escort-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            position: relative;
        }

        .escort-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--secondary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .escort-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .escort-card:hover::before {
            transform: scaleX(1);
        }

        .escort-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .escort-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .escort-card:hover .escort-image img {
            transform: scale(1.05);
        }

        .escort-info {
            padding: 1.5rem;
        }

        .escort-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .escort-location {
            color: var(--text-secondary);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Alerts Modernizados */
        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
        }

        .alert-success {
            background: rgba(79, 172, 254, 0.1);
            border: 1px solid rgba(79, 172, 254, 0.3);
            color: #4facfe;
        }

        .alert-success::before {
            background: #4facfe;
        }

        .alert-error {
            background: rgba(250, 112, 154, 0.1);
            border: 1px solid rgba(250, 112, 154, 0.3);
            color: #fa709a;
        }

        .alert-error::before {
            background: #fa709a;
        }

        /* Notifications */
        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }

        .notification-item:hover {
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(5px);
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .notification-message {
            color: var(--text-secondary);
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .notification-time {
            color: var(--text-secondary);
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        /* Sistema Híbrido - Avisos especiais */
        .hybrid-warning {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .hybrid-warning-icon {
            width: 40px;
            height: 40px;
            background: #ffc107;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .hybrid-warning-content h4 {
            color: #ffc107;
            margin: 0 0 0.5rem;
            font-size: 1.1rem;
        }

        .hybrid-warning-content p {
            color: var(--text-secondary);
            margin: 0;
            line-height: 1.4;
        }

        /* MELHORIAS MOBILE OTIMIZADAS */
        @media (max-width: 768px) {
            /* Container principal mais responsivo */
            .container { 
                padding: 1rem; 
                max-width: 100%;
                overflow-x: hidden;
            }
            
            /* Header mais compacto */
            .header-content { 
                padding: 0.75rem; 
                flex-direction: column;
                gap: 0.75rem;
            }
            
            .logo {
                font-size: 1.5rem;
                text-align: center;
            }
            
            .header-nav { 
                gap: 0.4rem;
                flex-wrap: wrap;
                justify-content: center;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .nav-item { 
                padding: 0.6rem 1rem; 
                font-size: 0.85rem;
                flex-shrink: 0;
                white-space: nowrap;
                text-align: center;
                min-width: auto;
            }

            /* Welcome section mais compacta */
            .welcome-section {
                padding: 1.5rem 1rem;
                text-align: center;
                overflow-wrap: break-word;
            }
            
            .welcome-title { 
                font-size: 1.75rem; 
                line-height: 1.2;
                margin-bottom: 0.75rem;
                word-break: break-word;
            }

            .welcome-subtitle {
                font-size: 1rem;
                line-height: 1.4;
                margin-bottom: 1.5rem;
                word-wrap: break-word;
            }
            
            /* Stats grid mais responsivo */
            .stats-grid { 
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            
            .stat-card {
                padding: 1.25rem 0.75rem;
                text-align: center;
            }

            .stat-icon {
                width: 45px;
                height: 45px;
                font-size: 1.2rem;
                margin-bottom: 0.75rem;
            }

            .stat-number {
                font-size: 1.8rem;
                margin-bottom: 0.25rem;
                word-break: break-all;
            }

            .stat-label {
                font-size: 0.85rem;
                line-height: 1.3;
                word-wrap: break-word;
                hyphens: auto;
            }
            
            /* Form grid responsivo */
            .form-grid { 
                grid-template-columns: 1fr; 
                gap: 1rem;
            }
            
            /* Cards mais compactos */
            .card {
                padding: 1.25rem;
                margin-bottom: 1.5rem;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
                margin-bottom: 1.5rem;
            }

            .card-icon {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }

            .card-title {
                font-size: 1.25rem;
                line-height: 1.3;
                word-wrap: break-word;
            }

            /* Melhorar botões para touch */
            .btn {
                padding: 0.875rem 1.25rem;
                font-size: 0.9rem;
                min-height: 44px; /* Touch target mínimo iOS */
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
                word-wrap: break-word;
                text-align: center;
            }

            /* Formulários mais touch-friendly */
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 1rem;
                font-size: 16px; /* Evita zoom no iOS */
                min-height: 44px;
                width: 100%;
            }

            .form-group label {
                font-size: 0.95rem;
                margin-bottom: 0.5rem;
                word-wrap: break-word;
                flex-wrap: wrap;
            }

            /* Upload areas mais touch-friendly */
            .upload-area {
                padding: 1.25rem 0.75rem;
                min-height: 120px;
            }
            
            .upload-placeholder i {
                font-size: 1.75rem;
                margin-bottom: 0.75rem;
            }

            .upload-placeholder p {
                font-size: 0.95rem;
                margin-bottom: 0.5rem;
                line-height: 1.4;
                word-wrap: break-word;
            }

            .upload-placeholder small {
                word-wrap: break-word;
                line-height: 1.3;
            }

            /* Gallery mais responsiva */
            .gallery-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            
            .gallery-upload {
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
            }

            .gallery-upload input[type="file"] {
                min-width: auto;
                width: 100%;
            }

            .gallery-upload .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }

            /* Video section responsiva */
            .video-section {
                padding: 1.25rem 0.75rem;
            }
            
            .video-upload {
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
            }
            
            .video-upload .btn {
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }
            
            .video-preview {
                max-width: 100%;
            }
            
            .video-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            #videoDropArea {
                min-height: 100px;
                padding: 1.5rem 0.75rem;
            }
            
            #videoDropArea .upload-placeholder i {
                font-size: 2rem;
            }

            #videoDropArea .upload-placeholder p {
                word-wrap: break-word;
            }

            /* Melhorar maps em mobile */
            .map-controls {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .map-controls input {
                font-size: 16px; /* Evita zoom iOS */
            }

            /* Plan warnings mais responsivos */
            .plan-required-warning {
                padding: 1.5rem 1rem;
                word-wrap: break-word;
            }

            .plan-required-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }

            .plan-required-title {
                font-size: 1.5rem;
                line-height: 1.2;
                word-wrap: break-word;
            }

            .plan-required-text {
                font-size: 1rem;
                line-height: 1.5;
                word-wrap: break-word;
            }

            .plan-required-actions {
                flex-direction: column;
                width: 100%;
            }

            .plan-required-btn {
                width: 100%;
                text-align: center;
            }

            /* Hybrid warning responsivo */
            .hybrid-warning {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }

            .hybrid-warning-content h4,
            .hybrid-warning-content p {
                word-wrap: break-word;
            }

            /* Limit info responsivo */
            .limit-info {
                flex-direction: column;
                gap: 0.75rem;
                text-align: left;
            }

            .limit-info > div {
                word-wrap: break-word;
                line-height: 1.4;
            }

            /* Escorts grid responsivo */
            .escorts-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            /* Status indicators responsivos */
            .status-indicator {
                padding: 0.5rem 1rem;
                font-size: 0.8rem;
                word-wrap: break-word;
            }

            /* Alertas responsivos */
            .alert {
                padding: 1rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
                word-wrap: break-word;
            }

            /* Video item meta responsivo */
            .video-item-meta {
                flex-direction: column;
                gap: 0.25rem;
                align-items: flex-start;
            }

            /* Notification responsivo */
            .notification-item {
                flex-direction: column;
                gap: 0.75rem;
                text-align: left;
            }

            .notification-content {
                word-wrap: break-word;
            }

            /* Current image preview responsivo */
            .current-image-preview {
                max-width: 100%;
                margin: 0 auto 1rem;
            }
        }

        /* Extra pequeno - telefones pequenos */
        @media (max-width: 480px) {
            .container {
                padding: 0.75rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .welcome-section {
                padding: 1.25rem 0.75rem;
            }

            .welcome-title {
                font-size: 1.5rem;
            }

            .welcome-subtitle {
                font-size: 0.95rem;
            }

            .card {
                padding: 1rem;
            }

            .btn {
                padding: 0.75rem 1rem;
                font-size: 0.85rem;
            }

            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 0.875rem;
            }

            .nav-item {
                padding: 0.5rem 0.75rem;
                font-size: 0.8rem;
            }

            .header-nav {
                gap: 0.25rem;
            }

            .upload-area {
                padding: 1rem 0.5rem;
                min-height: 100px;
            }

            .gallery-grid {
                grid-template-columns: 1fr;
            }

            .plan-required-title {
                font-size: 1.25rem;
            }

            .plan-required-text {
                font-size: 0.9rem;
            }
        }

        /* Melhorias específicas para orientação landscape em mobile */
        @media (max-width: 896px) and (orientation: landscape) {
            .welcome-section {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 0.5rem;
            }
            
            .stat-card {
                padding: 0.75rem 0.5rem;
            }
            
            .stat-icon {
                width: 35px;
                height: 35px;
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .stat-label {
                font-size: 0.75rem;
            }
        }

        /* Correções para evitar overflow horizontal */
        .container, .header-content, .card, .form-grid, .gallery-grid, .video-grid, .escorts-grid {
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Melhorar scrollbars em webkit */
        @media (max-width: 768px) {
            .header-nav::-webkit-scrollbar {
                height: 3px;
            }
            
            .header-nav::-webkit-scrollbar-track {
                background: transparent;
            }
            
            .header-nav::-webkit-scrollbar-thumb {
                background: var(--accent-color);
                border-radius: 3px;
            }
        }

        /* Animações touch-friendly */
        @media (hover: none) and (pointer: coarse) {
            .btn:hover::before {
                display: none;
            }
            
            .card:hover {
                transform: none;
                box-shadow: none;
            }
            
            .stat-card:hover {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
<a href="index.php" class="logo">
    <span class="logo-icon">🔥</span>
    <span style="color: white; font-weight: bold;">Tócame</span> <span style="background: linear-gradient(135deg, #F06292, #C2185B); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: bold;">YA</span>
</a>
            
            <nav class="header-nav">
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <?php if ($isEscort && $escortProfile): ?>
                <a href="perfil.php?id=<?= $escortProfile['id'] ?>" class="nav-item" target="_blank">
                    <i class="fas fa-eye"></i>
                    Ver Perfil
                </a>
                <?php endif; ?>
                <a href="index.php" class="nav-item" target="_blank">
                    <i class="fas fa-home"></i>
                    Site
                </a>
                <?php if (isAdmin()): ?>
                <a href="admin_escorts.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    Admin
                </a>
                <?php endif; ?>
                <a href="?logout=1" class="nav-item" onclick="return confirm('Sair?')">
                    <i class="fas fa-sign-out-alt"></i>
                    Sair
                </a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Alerts -->
        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1 class="welcome-title">
                Bienvenido<?= $isEscort ? '' : '' ?>, <?= htmlspecialchars($currentUser['username']) ?>!
            </h1>
            <p class="welcome-subtitle">
                <?= $isEscort 
                    ? 'Gestiona tu perfil de acompañante y realiza un seguimiento de tus estadísticas' 
                    : 'Accede a tu perfil y monitoriza tus actividades en la plataforma' ?>
            </p>
            
            <div class="user-type-badge <?= $isEscort ? 'badge-escort' : 'badge-client' ?>">
                <i class="fas fa-<?= $isEscort ? 'heart' : 'user' ?>"></i>
                <?= $isEscort ? 'Escort' : 'Cliente' ?>
            </div>

            <?php if ($isEscort && $hasActiveEscortPlan): ?>
            <div style="margin-top: 1rem;">
                <span class="plan-badge plan-<?= strtolower(str_replace('_', '-', $currentUser['current_plan'])) ?>">
                    <i class="fas fa-crown"></i>
                    <?= strtoupper(str_replace('_', ' ', $currentUser['current_plan'])) ?>
                </span>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($isEscort): ?>
        <!-- DASHBOARD DA ESCORT -->

        <!-- NOVO: Aviso de Plano Requerido (só mostra se não tem plano e não tem perfil) -->
        <?php if (!$hasActiveEscortPlan && !$escortProfile): ?>
        <div class="plan-required-warning">
            <div class="plan-required-icon">
                <i class="fas fa-crown"></i>
            </div>
            <h3 class="plan-required-title">Se requiere plan Premium</h3>
            <p class="plan-required-text">
                Para crear tu perfil de escort, necesitas un plan activo (Super VIP, VIP o TOP). 
                ¡Elige un plan a continuación y comienza a recibir clientes hoy mismo!
            </p>
            <div class="plan-required-actions">
                <a href="#planos-escort" class="plan-required-btn">
                    <i class="fas fa-star"></i>
                    Elige Plan
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Aviso para escorts sem perfil ainda (só se tiver plano) -->
        <?php if ($hasActiveEscortPlan && !$escortProfile): ?>
        <div class="hybrid-warning">
            <div class="hybrid-warning-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="hybrid-warning-content">
                <h4>Crea tu perfil de escort</h4>
                <p>¡Tienes un plan activo! Completa la información a continuación para crear tu perfil y empezar a recibir clientes.</p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Status do Perfil -->
        <?php if ($escortProfile): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div>
                    <h2 class="card-title">Estado del perfil</h2>
                    <div class="status-indicator status-<?= $escortProfile['status'] ?>">
                        <?php
                        $statusIcons = [
                            'draft' => '📝',
                            'pending' => '⏳',
                            'approved' => '✅',
                            'rejected' => '❌'
                        ];
                        $statusText = [
                            'draft' => 'Bosquejo',
                            'pending' => 'Esperando aprobación',
                            'approved' => 'Aprobado',
                            'rejected' => 'Rechazado'
                        ][$escortProfile['status']] ?? 'Estado desconocido';
                        
                        echo $statusIcons[$escortProfile['status']] . ' ' . $statusText;
                        ?>
                    </div>
                </div>
            </div>
            
            <?php if ($escortProfile['status'] === 'pending'): ?>
            <p style="color: var(--text-secondary);">
                <i class="fas fa-info-circle"></i>
                Nuestro equipo está revisando tu perfil. Recibirás una notificación cuando esté aprobado.
            </p>
            <?php elseif ($escortProfile['status'] === 'rejected'): ?>
            <div style="background: rgba(250, 112, 154, 0.1); padding: 1rem; border-radius: 12px; margin-top: 1rem; border-left: 4px solid #fa709a;">
                <p style="color: #fa709a; margin-bottom: 0.5rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Tu perfil ha sido rechazado.
                </p>
                <?php if (!empty($escortProfile['approval_notes'])): ?>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    <strong>Razón:</strong> <?= htmlspecialchars($escortProfile['approval_notes']) ?>
                </p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Estatísticas da Escort -->
        <?php if ($escortProfile): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?= $escortProfile['stats']['likes'] ?></div>
                <div class="stat-label">Gustos</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-number"><?= $escortProfile['stats']['comments'] ?></div>
                <div class="stat-label">Comentarios</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-images"></i>
                </div>
                <div class="stat-number"><?= $escortProfile['stats']['photos'] ?></div>
                <div class="stat-label">Fotos</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-video"></i>
                </div>
                <div class="stat-number"><?= $escortProfile['stats']['videos'] ?></div>
                <div class="stat-label">Vídeos</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-number"><?= $escortProfile['stats']['profile_views'] ?></div>
                <div class="stat-label">Vistas</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Formulário do Perfil da Escort (só mostra se tiver plano ativo) -->
        <?php if ($hasActiveEscortPlan): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <h2 class="card-title">
                    <?= $escortProfile ? 'Editar Perfil' : 'Crear Perfil' ?>
                </h2>
            </div>

            <form enctype="multipart/form-data" method="POST" id="escortForm">
                <input type="hidden" name="action" value="<?= $escortProfile ? 'update_escort_profile' : 'create_escort_profile' ?>">
                <input type="hidden" id="current_image_url" name="current_image_url" value="<?= htmlspecialchars($escortProfile['image_url'] ?? '') ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i>
                            Nombre Artístico *
                        </label>
                        <input type="text" id="name" name="name" required 
                               value="<?= htmlspecialchars($escortProfile['name'] ?? '') ?>" 
                               placeholder="Tu nombre profesional">
                    </div>
                    
                    <div class="form-group">
                        <label for="age">
                            <i class="fas fa-birthday-cake"></i>
                            Edad
                        </label>
                        <input type="number" id="age" name="age" min="18" max="99" 
                               value="<?= $escortProfile['age'] ?? '' ?>"
                               placeholder="Su Edad">
                    </div>
                    
                    <div class="form-group">
                        <label for="type">
                            <i class="fas fa-user-tag"></i>
                            Tipo *
                        </label>
                        <select id="type" name="type" required>
                            <option value="chica" <?= ($escortProfile['type'] ?? 'chica') === 'chica' ? 'selected' : '' ?>>Chica</option>
                            <option value="chico" <?= ($escortProfile['type'] ?? '') === 'chico' ? 'selected' : '' ?>>Chico</option>
                            <option value="trans" <?= ($escortProfile['type'] ?? '') === 'trans' ? 'selected' : '' ?>>Trans</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="city_id">
                            <i class="fas fa-city"></i>
                            Ciudad
                        </label>
                        <select id="city_id" name="city_id">
                            <option value="">Seleccionar uno Ciudad</option>
                            <?php 
                            if ($cities && $cities->num_rows > 0) {
                                $cities->data_seek(0); 
                                while ($city = $cities->fetch_assoc()): 
                            ?>
                            <option value="<?= $city['id'] ?>" <?= ($escortProfile['city_id'] ?? '') == $city['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['title']) ?>
                            </option>
                            <?php 
                                endwhile; 
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <!-- Upload de Imagem Principal -->
                <div class="form-group">
                    <label for="profile_image">
                        <i class="fas fa-image"></i>
                        Foto Principal *
                        <?php if (canUseGif($currentUser['current_plan'])): ?>
                            <span class="plan-badge plan-super-vip" style="margin-left: 0.5rem; font-size: 0.7rem;">
                                <i class="fas fa-crown"></i>
                                GIF Permitido
                            </span>
                        <?php endif; ?>
                    </label>
                    
                    <div class="image-upload-container">
                        <!-- Preview da imagem atual -->
                        <?php if (!empty($escortProfile['image_url'])): ?>
                        <div class="current-image-preview" id="currentImagePreview">
                            <img src="<?= htmlspecialchars($escortProfile['image_url']) ?>" alt="Imagen actual">
                            <div class="image-overlay">
                                <button type="button" onclick="removeCurrentImage()" class="remove-image-btn">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Upload area -->
                        <div class="gallery-upload">
                            <input type="file" id="profile_image" 
                                   accept="<?= canUseGif($currentUser['current_plan']) ? '.jpg,.jpeg,.png,.gif' : '.jpg,.jpeg,.png' ?>" 
                                   multiple>
                            <label for="profile_image" class="btn btn-primary" style="display:inline-block;margin-top:6px;">
                                Seleccionar foto
                            </label>
                            <button type="button" onclick="uploadProfileImageAndSubmit()" class="btn btn-secondary">
                                <i class="fas fa-plus"></i>
                                Agregar foto principal 
                            </button>
                        </div>
                        
                        <small style="color: var(--text-secondary); margin-top: 0.5rem; display: block;">
                            Formatos aceptados: JPG, JPEG, PNG<?= canUseGif($currentUser['current_plan']) ? ', GIF' : '' ?>. 
                            Tamaño máximo: 5MB
                            <?php if (canUseGif($currentUser['current_plan'])): ?>
                            <br><strong style="color: #ff6b6b;">Super VIP:</strong> ¡GIF animados permitidos!
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
                
                <!-- Restante dos campos -->
                <div class="form-grid">
                    <div class="form-group">
                        <label for="location">
                            <i class="fas fa-map-marker-alt"></i>
                            Ubicación
                        </label>
                        <input type="text" id="location" name="location" 
                               value="<?= htmlspecialchars($escortProfile['location'] ?? '') ?>"
                               placeholder="Ex: Madrid Centro">
                    </div>
                    
                    <div class="form-group">
                        <label for="zone">
                            <i class="fas fa-map-pin"></i>
                            Área/Barrio
                        </label>
                        <input type="text" id="zone" name="zone" 
                               value="<?= htmlspecialchars($escortProfile['zone'] ?? '') ?>"
                               placeholder="Ex: Zona Norte, Centro">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i>
                        Descripción
                    </label>
                    <textarea id="description" name="description" 
                              placeholder="Cuéntenos sobre usted, sus servicios y qué le diferencia..."><?= htmlspecialchars($escortProfile['description'] ?? '') ?></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="phone">
                            <i class="fab fa-whatsapp"></i>
                            Teléfono/WhatsApp
                        </label>
                        <input type="text" id="phone" name="phone" 
                               value="<?= htmlspecialchars($escortProfile['phone'] ?? '') ?>"
                               placeholder="Ex: +34 666 123 456">
                    </div>
                    
                    <div class="form-group">
                        <label for="nationality">
                            <i class="fas fa-flag"></i>
                            Nacionalidad
                        </label>
                        <select id="nationality" name="nationality">
                            <option value="">Seleccionar</option>
                            <?php
                            $nationalities = [
                                'es' => 'España', 'br' => 'Brasil', 'co' => 'Colombia',
                                'ar' => 'Argentina', 've' => 'Venezuela', 'mx' => 'México',
                                'pe' => 'Perú', 'ec' => 'Ecuador', 'cl' => 'Chile',
                                'uy' => 'Uruguay', 'py' => 'Paraguay', 'bo' => 'Bolivia'

                            ];
                            foreach ($nationalities as $code => $name): ?>
                            <option value="<?= $code ?>" <?= ($escortProfile['nationality'] ?? '') === $code ? 'selected' : '' ?>>
                                <?= $name ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- NOVA: Seção de Vídeo de Apresentação -->
                <?php if ($escortProfile): ?>
                <div class="video-section">
                    <?php
                    $videoLimit = getVideoLimit($currentUser['current_plan']);
                    $currentVideoCount = 0;
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_presentation_videos WHERE escort_id = ? AND is_active = 1");
                    $stmt->bind_param("i", $escortProfile['id']);
                    $stmt->execute();
                    $result = $stmt->get_result()->fetch_assoc();
                    $currentVideoCount = $result['count'] ?? 0;
                    ?>
                    
                    <h3 style="margin: 2rem 0 1rem 0; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-video"></i>
                        Vídeos de presentación
                        <span style="color: var(--text-muted); font-size: 0.8rem; margin-left: auto;">
                            (<?= $currentVideoCount ?>/<?= $videoLimit ?> vídeos)
                        </span>
                    </h3>
                    
                    <?php if ($videoLimit > 0): ?>
                    <div class="limit-info">
                        <i class="fas fa-crown"></i>
                        <div>
                            <strong>Tu plan <?= strtoupper(str_replace('_', ' ', $currentUser['current_plan'])) ?>:</strong> 
                            Puedes añadir hasta <?= $videoLimit ?> vídeo<?= $videoLimit > 1 ? 's' : '' ?> MP4/MOV.
                            <br><strong>Duración máxima:</strong> 15 segundos | <strong>Tamaño máximo:</strong> 50MB
                            <?php if ($currentUser['current_plan'] === 'super_vip'): ?>
                                <br><em>¡Como Súper VIP, tienes el límite de video más alto!</em>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Upload para vídeos -->
                    <div class="video-upload">
                        <input type="file" id="presentation_video" accept=".mp4,.mov,video/mp4" style="display: none;">
                        <label for="presentation_video" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 0.5rem; margin-right: 0.5rem;">
                            <i class="fas fa-folder-open"></i>
                            Seleccionar vídeo MP4
                        </label>
                        <button type="button" 
                                onclick="uploadPresentationVideo()" 
                                class="btn btn-primary"
                                <?= $currentVideoCount >= $videoLimit ? 'disabled' : '' ?>>
                            <i class="fas fa-upload"></i>
                            <?= $currentVideoCount >= $videoLimit ? 'Límite alcanzado' : 'Enviar vídeo' ?>
                        </button>
                    </div>

                    <?php if ($currentVideoCount >= $videoLimit): ?>
                    <div style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); border-radius: 8px; padding: 1rem; margin-top: 1rem; color: #ffc107;">
                        <i class="fas fa-info-circle"></i>
                        Has llegado al límite de <?= $videoLimit ?> vídeo<?= $videoLimit > 1 ? 's' : '' ?> para tu plan actual. 
                        <?php if ($currentUser['current_plan'] !== 'super_vip'): ?>
                        <a href="#planos-escort" style="color: #ff6b6b; text-decoration: underline;">¡Actualiza</a> para agregar más videos!
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php elseif ($currentUser['current_plan'] === 'top'): ?>
                    <!-- Aviso de upgrade para TOP -->
                    <div class="upgrade-warning">
                        <h4><i class="fas fa-video-slash"></i> Actualización requerida</h4>
                        <p>Los usuarios TOP no pueden subir videos. ¡Sube a VIP o Super VIP para desbloquear esta función!</p>
                        <a href="#planos-escort" class="upgrade-btn">
                            <i class="fas fa-arrow-up"></i>
                            Mejora
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="limit-info">
                        <i class="fas fa-lock"></i>
                        <div>
                            <strong>Plan GRATIS:</strong> Para agregar videos, debes actualizar a VIP o Super VIP.
                            <br><a href="#planos-escort" style="color: #ff6b6b; text-decoration: underline;">¡Elige tu plan ahora!</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Lista dos vídeos atuais -->
                    <div class="video-grid" id="videoGrid">
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM escort_presentation_videos WHERE escort_id = ? AND is_active = 1 ORDER BY created_at DESC");
                        $stmt->bind_param("i", $escortProfile['id']);
                        $stmt->execute();
                        $videoResult = $stmt->get_result();
                        
                        while ($video = $videoResult->fetch_assoc()): ?>
                        <div class="video-item" data-id="<?= $video['id'] ?>">
                            <video controls preload="metadata">
                                <source src="<?= htmlspecialchars($video['video_url']) ?>" type="video/mp4">
                                Su navegador no soporta vídeo HTML5.
                            </video>
                            <div class="video-item-info">
                                <div class="video-item-title"><?= htmlspecialchars($video['video_title']) ?></div>
                                <div class="video-item-meta">
                                    <span><?= $video['video_duration'] ?? 0 ?>s</span>
                                    <span><?= round(($video['file_size'] ?? 0) / 1024 / 1024, 1) ?>MB</span>
                                </div>
                            </div>
                            <div class="video-item-overlay">
                                <button type="button" onclick="removePresentationVideo(<?= $video['id'] ?>)" 
                                        class="remove-video-btn">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>

                    <!-- Barra de progresso (oculta por padrão) -->
                    <div id="videoUploadProgress" style="display: none; margin-top: 1rem;">
                        <div class="progress-bar">
                            <div class="progress-fill" id="videoProgressFill"></div>
                        </div>
                        <div class="progress-text" id="videoProgressText">Subiendo vídeo...</div>
                    </div>
                    
                    <!-- Validações e dicas -->
                    <div style="margin-top: 1rem;">
                        <small style="color: var(--text-secondary); line-height: 1.5;">
                            <strong>Consejos para el mejor vídeo:</strong><br>
                            • Utilice buena iluminación y calidad HD<br>
                            • Sé natural y preséntate brevemente.<br>
                            • Menciona tus diferencias y ubicación.<br>
                            • Asegúrese de que el audio sea claro<br>
                            • El vídeo debe tener una duración máxima de 15 segundos.
                        </small>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Seção da Galeria -->
                <?php if ($escortProfile): ?>
                <div class="gallery-section">
                    <?php
                    $galleryLimit = getGalleryLimit($currentUser['current_plan']);
                    $currentCount = 0;
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_gallery WHERE escort_id = ?");
                    $stmt->bind_param("i", $escortProfile['id']);
                    $stmt->execute();
                    $result = $stmt->get_result()->fetch_assoc();
                    $currentCount = $result['count'] ?? 0;
                    ?>
                    
                    <h3 style="margin: 2rem 0 1rem 0; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-images"></i>
                        Galería de fotos
                        <span style="color: var(--text-muted); font-size: 0.8rem; margin-left: auto;">
                            (<?= $currentCount ?>/<?= $galleryLimit ?> fotos)
                        </span>
                    </h3>
                    
                    <?php if ($galleryLimit > 0): ?>
                    <div class="limit-info">
                        <i class="fas fa-crown"></i>
                        <div>
                            <strong>Tu plan <?= strtoupper(str_replace('_', ' ', $currentUser['current_plan'])) ?>:</strong> 
                            Puedes añadir hasta <?= $galleryLimit ?> fotos en la galeria.
                            <?php if ($currentUser['current_plan'] === 'super_vip'): ?>
                                <br><em>¡Como Súper VIP, tienes el límite de fotos más alto!</em>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Upload para galeria -->
                    <div class="gallery-upload">
                        <input type="file" id="gallery_image" accept=".jpg,.jpeg,.png" multiple>
                        <label for="gallery_image" class="btn btn-primary" style="display:inline-block;margin-top:6px;">
                            Seleccionar foto
                        </label>
                        <button type="button" onclick="uploadGalleryImage()" class="btn btn-secondary" 
                                <?= $currentCount >= $galleryLimit ? 'disabled' : '' ?>>
                            <i class="fas fa-plus"></i>
                            Agregar fotos a la galería
                            <?= $currentCount >= $galleryLimit ? '(Limite atingido)' : '' ?>
                        </button>
                    </div>
                    
                    <?php if ($currentCount >= $galleryLimit): ?>
                    <div style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); border-radius: 8px; padding: 1rem; margin-top: 1rem; color: #ffc107;">
                        <i class="fas fa-info-circle"></i>
                        Has llegado al límite de <?= $galleryLimit ?> fotos de tu plan actual. 
                        <a href="#planos-escort" style="color: #ff6b6b; text-decoration: underline;">¡Actualiza</a> para agregar más fotos!
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="limit-info">
                        <i class="fas fa-lock"></i>
                        <div>
                            <strong>Plano FREE:</strong> Para agregar fotos a la galería, debes actualizar a TOP, VIP o Super VIP.
                            <br><a href="#planos-escort" style="color: #ff6b6b; text-decoration: underline;">¡Elige tu plan ahora!</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Lista da galeria atual -->
                    <div class="gallery-grid" id="galleryGrid">
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM escort_gallery WHERE escort_id = ? ORDER BY image_order ASC, id ASC");
                        $stmt->bind_param("i", $escortProfile['id']);
                        $stmt->execute();
                        $galleryResult = $stmt->get_result();
                        
                        while ($photo = $galleryResult->fetch_assoc()): ?>
                        <div class="gallery-item" data-id="<?= $photo['id'] ?>">
                            <img src="<?= htmlspecialchars($photo['image_url']) ?>" 
                                 alt="<?= htmlspecialchars($photo['image_title']) ?>">
                            <div class="gallery-item-overlay">
                                <button type="button" onclick="removeGalleryImage(<?= $photo['id'] ?>)" 
                                        class="remove-gallery-btn">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Mapa -->
                <div class="map-section">
                    <h4 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-map-marked-alt"></i>
                        Ubicación en el mapa (Opcional)
                    </h4>
                    <div id="map"></div>
                    <div class="map-controls">
                        <input type="text" id="map_address" name="map_address" 
                               value="<?= htmlspecialchars($escortProfile['map_address'] ?? '') ?>"
                               placeholder="Digite um endereço para buscar"
                               style="background: var(--glass-bg); border: 2px solid var(--border-color); color: var(--text-primary); padding: 0.75rem; border-radius: 8px;">
                        <button type="button" onclick="searchAddress()" class="btn btn-secondary">
                            <i class="fas fa-search"></i>
                            Buscar
                        </button>
                    </div>
                    <input type="hidden" id="latitude" name="latitude" value="<?= $escortProfile['latitude'] ?? '' ?>">
                    <input type="hidden" id="longitude" name="longitude" value="<?= $escortProfile['longitude'] ?? '' ?>">
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i>
                        <?= $escortProfile ? 'Actualizar perfil' : 'Crear perfil' ?>
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <!-- DASHBOARD DO CLIENTE -->
        
        <!-- Estatísticas do Cliente -->
        <?php if ($clientStats): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?= $clientStats['likes_given'] ?? 0 ?></div>
                <div class="stat-label">Me gusta dados</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-number"><?= $clientStats['comments_made'] ?? 0 ?></div>
                <div class="stat-label">Comentarios</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?= $clientStats['escorts_liked'] ?? 0 ?></div>
                <div class="stat-label">A las escorts les gusta</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number"><?= (!empty($currentUser['created_at']) && strtotime($currentUser['created_at'])>0 ? $__memberFmt : '—') ?></div>
                <div class="stat-label">Miembro desde</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Escorts Favoritas -->
        <?php if (isset($favoriteEscorts) && $favoriteEscorts->num_rows > 0): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-star"></i>
                </div>
                <h2 class="card-title">Tus escorts favoritas</h2>
            </div>
            
            <div class="escorts-grid">
                <?php while ($escort = $favoriteEscorts->fetch_assoc()): ?>
                <div class="escort-card">
                    <div class="escort-image">
                        <img src="<?= htmlspecialchars($escort['image_url']) ?>" 
                             alt="<?= htmlspecialchars($escort['name']) ?>"
                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjUwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDI1MCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyNTAiIGhlaWdodD0iMjAwIiBmaWxsPSIjMzMzIi8+Cjx0ZXh0IHg9IjEyNSIgeT0iMTAwIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmaWxsPSIjNjY2IiBmb250LXNpemU9IjE0Ij5TZW0gaW1hZ2VtPC90ZXh0Pgo8L3N2Zz4K'">
                    </div>
                    <div class="escort-info">
                        <div class="escort-name"><?= htmlspecialchars($escort['name']) ?></div>
                        <div class="escort-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($escort['city_name'] ?: $escort['location'] ?: 'Ubicación no proporcionada') ?>
                        </div>
                        <div style="margin-top: 1rem;">
                            <a href="perfil.php?id=<?= $escort['id'] ?>" class="btn btn-primary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">
                                <i class="fas fa-eye"></i>
                                Ver Perfil
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php endif; ?>

        <!-- Perfil do Usuário (Comum para ambos) -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-cog"></i>
                </div>
                <h2 class="card-title">Configuración de perfil</h2>
            </div>

            <form method="POST" id="userForm">
                <input type="hidden" name="action" value="update_user_profile">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">
                            <i class="fas fa-user"></i>
                            Nombre de usuario
                        </label>
                        <input type="text" id="username" name="username" required 
                               value="<?= htmlspecialchars($currentUser['username']) ?>"
                               placeholder="Tu nombre de usuario">
                    </div>
                    
                    <div class="form-group">
                        <label for="user_phone">
                            <i class="fas fa-phone"></i>
                            Teléfono
                        </label>
                        <input type="text" id="user_phone" name="phone" 
                               value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>"
                               placeholder="Tu teléfono personal">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="bio">
                        <i class="fas fa-comment-alt"></i>
                        Biografía
                    </label>
                    <textarea id="bio" name="bio" placeholder="Cuéntanos un poco sobre ti..."><?= htmlspecialchars($currentUser['bio'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="telegram">
                        <i class="fab fa-telegram"></i>
                        Telegram
                    </label>
                    <input type="text" id="telegram" name="telegram" 
                           value="<?= htmlspecialchars($currentUser['telegram'] ?? '') ?>"
                           placeholder="@tu_nombre_de_usuario">
                </div>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Guardar cambios
                    </button>
                </div>
            </form>
        </div>

        <?php if ($isEscort): ?>
        <!-- Incluir seção de planos para escorts -->
        <?php if (file_exists(__DIR__ . '/partials/planos_stripe.php')): ?>
        <?php include __DIR__ . '/partials/planos_stripe.php'; ?>
        <?php endif; ?>
        <?php endif; ?>

    </div>

    <script>
        let map;
        let marker;

        // Inicializar mapa (apenas para escorts)
        <?php if ($isEscort): ?>
        function initMap() {
            const defaultLocation = [40.4168, -3.7038]; // Madrid
            let initialLocation = defaultLocation;
            
            // Se já tem coordenadas, usar elas
            const lat = document.getElementById('latitude').value;
            const lng = document.getElementById('longitude').value;
            
            if (lat && lng) {
                initialLocation = [parseFloat(lat), parseFloat(lng)];
            }
            
            map = L.map('map', {
                center: initialLocation,
                zoom: 13
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            marker = L.marker(initialLocation, { draggable: true }).addTo(map);

            marker.on('dragend', function(e) {
                const position = e.target.getLatLng();
                document.getElementById('latitude').value = position.lat.toFixed(6);
                document.getElementById('longitude').value = position.lng.toFixed(6);
                reverseGeocode(position.lat, position.lng);
            });

            map.on('click', function(e) {
                marker.setLatLng(e.latlng);
                document.getElementById('latitude').value = e.latlng.lat.toFixed(6);
                document.getElementById('longitude').value = e.latlng.lng.toFixed(6);
                reverseGeocode(e.latlng.lat, e.latlng.lng);
            });    
        }

        function reverseGeocode(lat, lng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.display_name) {
                        document.getElementById('map_address').value = data.display_name;
                    }
                })
                .catch(error => console.log('Reverse geocoding error:', error));
        }

        function searchAddress() {
            const address = document.getElementById('map_address').value;
            if (!address) {
                showNotification('Introduzca una dirección para buscar', 'error');
                return;
            }

            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Búsqueda...';
            button.disabled = true;

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    button.innerHTML = originalText;
                    button.disabled = false;

                    if (data && data.length > 0) {
                        const result = data[0];
                        const lat = parseFloat(result.lat);
                        const lng = parseFloat(result.lon);
                        
                        map.setView([lat, lng], 15);
                        marker.setLatLng([lat, lng]);
                        document.getElementById('latitude').value = lat.toFixed(6);
                        document.getElementById('longitude').value = lng.toFixed(6);
                        document.getElementById('map_address').value = result.display_name;
                        
                        showNotification('¡Dirección encontrada!', 'success');
                    } else {
                        showNotification('Dirección no encontrada. Por favor, sea más específico.', 'error');
                    }
                })
                .catch(error => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                    showNotification('Error al recuperar la dirección. Inténtalo de nuevo.', 'error');
                });
        }
        <?php endif; ?>
        
        // JavaScript para Upload de Imagens
        let currentUploadedImageUrl = '';

        // Setup do upload de imagem principal
        function setupImageUpload() {
            const fileInput = document.getElementById('profile_image');
            const uploadArea = document.getElementById('uploadArea');
            const previewContainer = document.getElementById('uploadPreview');
            const previewImage = document.getElementById('previewImage');
            const progressContainer = document.getElementById('uploadProgress');
            
            if (!fileInput || !uploadArea) return;
            
            // Event listeners para drag and drop
            uploadArea.addEventListener('dragover', handleDragOver);
            uploadArea.addEventListener('dragleave', handleDragLeave);
            uploadArea.addEventListener('drop', handleDrop);
            
            // Event listener para seleção de arquivo
            fileInput.addEventListener('change', handleFileSelect);
            
            // Click no upload area para abrir seletor
            uploadArea.addEventListener('click', () => {
                if (!previewContainer || previewContainer.style.display === 'none') {
                    fileInput.click();
                }
            });
        }

        // Handlers para drag and drop
        function handleDragOver(e) {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.add('dragover');
        }

        function handleDragLeave(e) {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.remove('dragover');
        }

        function handleDrop(e) {
            e.preventDefault();
            e.stopPropagation();
            e.currentTarget.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                const fileInput = document.getElementById('profile_image');
                fileInput.files = files;
                handleFileSelect({ target: fileInput });
            }
        }

        // Handler para seleção de arquivo
        function handleFileSelect(e) {
            const files = e.target.files;
            if (files.length === 0) return;
            
            const file = files[0];
            
            // Validações
            if (!validateImageFile(file)) return;
            
            // Mostrar preview
            showImagePreview(file);
        }

        // Validar arquivo de imagem
        function validateImageFile(file) {
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            
            if (file.size > maxSize) {
                showNotification('Archivo demasiado grande. Máximo 5 MB.', 'error');
                return false;
            }
            
            if (!allowedTypes.includes(file.type)) {
                showNotification('Tipo de archivo no permitido. Utilice JPG, JPEG o PNG.', 'error');
                return false;
            }
            
            return true;
        }

        // Mostrar preview da imagem
        function showImagePreview(file) {
            const previewContainer = document.getElementById('uploadPreview');
            const previewImage = document.getElementById('previewImage');
            const uploadPlaceholder = document.querySelector('.upload-placeholder');
            
            if (!previewContainer || !previewImage) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                previewContainer.style.display = 'block';
                if (uploadPlaceholder) uploadPlaceholder.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }

        // Remover preview do upload
        function removeUploadPreview() {
            const fileInput = document.getElementById('profile_image');
            const previewContainer = document.getElementById('uploadPreview');
            const uploadPlaceholder = document.querySelector('.upload-placeholder');
            
            if (fileInput) fileInput.value = '';
            if (previewContainer) previewContainer.style.display = 'none';
            if (uploadPlaceholder) uploadPlaceholder.style.display = 'block';
        }

        // Remover imagem atual do perfil
        function removeCurrentImage() {
            const currentImagePreview = document.getElementById('currentImagePreview');
            const currentImageUrlInput = document.getElementById('current_image_url');
            const uploadArea = document.getElementById('uploadArea');
            const profileImageInput = document.getElementById('profile_image');
            
            if (currentImagePreview) currentImagePreview.style.display = 'none';
            if (currentImageUrlInput) currentImageUrlInput.value = '';
            if (uploadArea) uploadArea.style.display = 'flex';
            if (profileImageInput) profileImageInput.required = true;
            
            showNotification('Imagen actual eliminada. Seleccione una nueva imagen.', 'info');
        }

        // Upload da galeria (separado da foto de perfil)
        function uploadGalleryImage() {
            const fileInput = document.getElementById('gallery_image');
            const files = fileInput.files;
            
            if (files.length === 0) {
                showNotification('Seleccione al menos una imagen', 'error');
                return;
            }
            
            const escortId = <?= $escortProfile['id'] ?? 'null' ?>;
            if (!escortId) {
                showNotification('Erro: ID de acompañante no encontrada', 'error');
                return;
            }
            
            // Upload múltiplas imagens
            Array.from(files).forEach((file, index) => {
                if (!validateImageFile(file)) return;
                
                setTimeout(() => {
                    uploadSingleGalleryImage(file, escortId, index);
                }, index * 500); // Delay entre uploads
            });
            
            fileInput.value = ''; // Limpar input
        }

        // Upload de uma única imagem da galeria
        function uploadSingleGalleryImage(file, escortId, index) {
            const formData = new FormData();
            formData.append('image', file);
            formData.append('upload_type', 'gallery');
            formData.append('escort_id', escortId);
            formData.append('image_title', file.name.split('.')[0]);
            formData.append('image_order', index);
            
            fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addImageToGallery(data);
                    showNotification('Imagen agregada a la galería.!', 'success');
                } else {
                    showNotification('Error al subir: ' + data.error, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Error al cargar la galería', 'error');
            });
        }

        // Adicionar imagem à galeria visual
        function addImageToGallery(imageData) {
            const galleryGrid = document.getElementById('galleryGrid');
            if (!galleryGrid) return;
            
            const galleryItem = document.createElement('div');
            galleryItem.className = 'gallery-item';
            galleryItem.dataset.id = imageData.gallery_id;
            
            galleryItem.innerHTML = `
                <img src="${imageData.url}" alt="${imageData.filename}">
                <div class="gallery-item-overlay">
                    <button type="button" onclick="removeGalleryImage(${imageData.gallery_id})" 
                            class="remove-gallery-btn">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            
            galleryGrid.appendChild(galleryItem);
            
            // Animação de entrada
            setTimeout(() => {
                galleryItem.style.opacity = '0';
                galleryItem.style.transform = 'scale(0.8)';
                galleryItem.style.transition = 'all 0.3s ease';
                
                requestAnimationFrame(() => {
                    galleryItem.style.opacity = '1';
                    galleryItem.style.transform = 'scale(1)';
                });
            }, 100);
        }

        // Remover imagem da galeria
        function removeGalleryImage(galleryId) {
            if (!confirm('¿Estás seguro de que deseas eliminar esta imagen de la galería?')) {
                return;
            }
            
            fetch('remove_gallery_image.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `gallery_id=${galleryId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remover do DOM
                    const galleryItem = document.querySelector(`[data-id="${galleryId}"]`);
                    if (galleryItem) {
                        galleryItem.style.transition = 'all 0.3s ease';
                        galleryItem.style.opacity = '0';
                        galleryItem.style.transform = 'scale(0.8)';
                        setTimeout(() => galleryItem.remove(), 300);
                    }
                    showNotification('Imagen eliminada de la galería.', 'success');
                } else {
                    showNotification('Error al eliminar la imagen: ' + data.error, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Error al eliminar la imagen', 'error');
            });
        }

        // NOVO: Upload de vídeo de apresentação
// CORREÇÕES PARA OS BUGS DE VÍDEO - ADICIONE NO FINAL DO SEU dashboard.php

// CORREÇÃO 1: Upload de vídeo com suporte mobile aprimorado
function uploadPresentationVideo() {
    const input = document.getElementById('presentation_video');
    if (!input || !input.files || input.files.length === 0) {
        showNotification('Primero seleccione un archivo MP4.', 'error');
        return;
    }

    const file = input.files[0];
    
    // Validação de tipo de arquivo melhorada
const isValidVideo = file.type === 'video/mp4' || 
                     file.type === 'video/quicktime' ||
                     file.type === 'video/mpeg' || 
                     /\.(mp4|mov)$/i.test(file.name);
    
if (!isValidVideo) {
    showNotification('Sólo se permiten vídeos MP4/MOV.', 'error');
    return;
}
    
    if (file.size > 50 * 1024 * 1024) {
        showNotification('Vídeo demasiado grande (máx. 50MB).', 'error');
        return;
    }

    const escortId = <?= $escortProfile['id'] ?? 'null' ?>;
    if (!escortId) {
        showNotification('ID de acompañante no encontrada.', 'error');
        return;
    }

    // CORREÇÃO: Verificar limite atual antes do upload
    const currentVideoCount = document.querySelectorAll('.video-item').length;
    const videoLimit = <?= getVideoLimit($currentUser['current_plan'] ?? 'free') ?>;
    
    if (currentVideoCount >= videoLimit) {
        showNotification(`Ya has llegado al límite de ${videoLimit} vídeo(s) para tu plan ${strtoupper('<?= $currentUser['current_plan'] ?? 'free' ?>')}.`, 'error');
        return;
    }

    const formData = new FormData();
    formData.append('media', file);  // Usar 'media' ao invés de 'video'
    formData.append('upload_type', 'video');
    formData.append('escort_id', escortId);
    formData.append('video_title', file.name.replace(/\.[^/.]+$/, ''));

    const btn = document.querySelector('button[onclick="uploadPresentationVideo()"]');
    const originalBtnHtml = btn ? btn.innerHTML : null;
    if (btn) { 
        btn.disabled = true; 
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envío...'; 
    }

    // Mostrar barra de progresso
    const progressContainer = document.getElementById('videoUploadProgress');
    const progressFill = document.getElementById('videoProgressFill');
    const progressText = document.getElementById('videoProgressText');
    
    if (progressContainer) progressContainer.style.display = 'block';
    if (progressText) progressText.textContent = 'Preparando carga...';

    // CORREÇÃO: Usar XMLHttpRequest para melhor controle do upload
    const xhr = new XMLHttpRequest();
    
    // Progress handler
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            if (progressFill) progressFill.style.width = percentComplete + '%';
            if (progressText) progressText.textContent = `Envío... ${Math.round(percentComplete)}%`;
        }
    });
    
    xhr.addEventListener('load', function() {
        if (btn) { 
            btn.disabled = false; 
            btn.innerHTML = originalBtnHtml; 
        }
        if (progressContainer) progressContainer.style.display = 'none';
        
        try {
            const data = JSON.parse(xhr.responseText);
            
            if (data && data.success && data.url) {
                // Adicionar vídeo à grid
                addVideoToGrid(data);
                showNotification('¡Video subido exitosamente!', 'success');
                input.value = ''; // Limpar input
                
                // Atualizar contador e botões
                updateVideoLimitsUI();
            } else {
                showNotification('Error al cargar: ' + (data.error || 'Error desconocido'), 'error');
                console.error('Upload error:', data);
            }
        } catch (e) {
            showNotification('Error al procesar la respuesta del servidor', 'error');
            console.error('Parse error:', e, xhr.responseText);
        }
    });
    
    xhr.addEventListener('error', function() {
        if (btn) { 
            btn.disabled = false; 
            btn.innerHTML = originalBtnHtml; 
        }
        if (progressContainer) progressContainer.style.display = 'none';
        showNotification('Error de red al cargar el vídeo', 'error');
    });
    
    xhr.addEventListener('timeout', function() {
        if (btn) { 
            btn.disabled = false; 
            btn.innerHTML = originalBtnHtml; 
        }
        if (progressContainer) progressContainer.style.display = 'none';
        showNotification('Tiempo de espera: el archivo es demasiado grande o la conexión es demasiado lenta', 'error');
    });
    
    xhr.open('POST', 'upload_handler.php');
    xhr.timeout = 300000; // 5 minutos de timeout
    xhr.send(formData);
}

// CORREÇÃO 2: Função addVideoToGrid atualizada para múltiplos vídeos
function addVideoToGrid(videoData) {
    const videoGrid = document.getElementById('videoGrid');
    if (!videoGrid) {
        console.error('Cuadrícula de vídeo no encontrada');
        return;
    }
    
    const videoItem = document.createElement('div');
    videoItem.className = 'video-item';
    videoItem.dataset.id = videoData.video_id;
    
    videoItem.innerHTML = `
        <video controls preload="metadata">
            <source src="${videoData.url}" type="video/mp4">
            Su navegador no soporta vídeo HTML5.
        </video>
        <div class="video-item-info">
            <div class="video-item-title">${videoData.video_title || 'Vídeo de presentación'}</div>
            <div class="video-item-meta">
                <span>${videoData.duration || 0}s</span>
                <span>${((videoData.file_size || 0) / 1024 / 1024).toFixed(1)}MB</span>
            </div>
        </div>
        <div class="video-item-overlay">
            <button type="button" onclick="removePresentationVideo(${videoData.video_id})" 
                    class="remove-video-btn">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    
    videoGrid.appendChild(videoItem);
    
    // Atualizar UI dos limites após adicionar
    updateVideoLimitsUI();
    
    // Animação de entrada
    setTimeout(() => {
        videoItem.style.opacity = '0';
        videoItem.style.transform = 'scale(0.8)';
        videoItem.style.transition = 'all 0.3s ease';
        
        requestAnimationFrame(() => {
            videoItem.style.opacity = '1';
            videoItem.style.transform = 'scale(1)';
        });
    }, 100);
}

// CORREÇÃO 3: Função updateVideoLimitsUI melhorada
function updateVideoLimitsUI() {
    const currentVideoCount = document.querySelectorAll('.video-item').length;
    const videoLimit = <?= getVideoLimit($currentUser['current_plan'] ?? 'free') ?>;
    
    console.log(`Actualizando la interfaz de usuario: ${currentVideoCount}/${videoLimit} vídeos`);
    
    // Atualizar contador no título
    const counterElement = document.querySelector('.video-section h3 span');
    if (counterElement) {
        counterElement.textContent = `(${currentVideoCount}/${videoLimit} vídeos)`;
    }
    
    // Habilitar/desabilitar botão de upload
    const uploadBtn = document.querySelector('button[onclick="uploadPresentationVideo()"]');
    if (uploadBtn) {
        if (currentVideoCount >= videoLimit) {
            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<i class="fas fa-video-slash"></i> Limite atingido';
            uploadBtn.style.opacity = '0.6';
        } else {
            uploadBtn.disabled = false;
            uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Enviar Vídeo';
            uploadBtn.style.opacity = '1';
        }
    }
    
    // Mostrar/esconder aviso de limite
    let limitWarning = document.querySelector('.video-limit-warning');
    if (currentVideoCount >= videoLimit && videoLimit > 0) {
        if (!limitWarning) {
            limitWarning = document.createElement('div');
            limitWarning.className = 'video-limit-warning';
            limitWarning.style.cssText = `
                background: rgba(255, 193, 7, 0.1);
                border: 1px solid rgba(255, 193, 7, 0.3);
                border-radius: 8px;
                padding: 1rem;
                margin-top: 1rem;
                color: #ffc107;
            `;
            
            const videoSection = document.querySelector('.video-section');
            if (videoSection) {
                videoSection.appendChild(limitWarning);
            }
        }
        
        limitWarning.innerHTML = `
            <i class="fas fa-info-circle"></i>
            Has llegado al límite de ${videoLimit} vídeo${videoLimit > 1 ? 's' : ''} para tu plan actual.
            <?php if ($currentUser['current_plan'] !== 'super_vip'): ?>
            <a href="#planos-escort" style="color: #ff6b6b; text-decoration: underline; margin-left: 0.5rem;">¡Actualiza</a> para agregar más videos!
            <?php endif; ?>
        `;
        limitWarning.style.display = 'block';
    } else if (limitWarning) {
        limitWarning.style.display = 'none';
    }
}

// CORREÇÃO 4: Função removePresentationVideo atualizada
function removePresentationVideo(videoId) {
    if (!confirm('¿Estás seguro que deseas eliminar este vídeo?')) {
        return;
    }
    
    const removeBtn = event.target.closest('.remove-video-btn');
    const originalHtml = removeBtn ? removeBtn.innerHTML : null;
    
    if (removeBtn) {
        removeBtn.disabled = true;
        removeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }
    
    fetch('remove_presentation_video.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `video_id=${videoId}`
    })
    .then(response => response.json())
    .then(data => {
        if (removeBtn) {
            removeBtn.disabled = false;
            removeBtn.innerHTML = originalHtml;
        }
        
        if (data.success) {
            // Remover do DOM
            const videoItem = document.querySelector(`[data-id="${videoId}"]`);
            if (videoItem) {
                videoItem.style.transition = 'all 0.3s ease';
                videoItem.style.opacity = '0';
                videoItem.style.transform = 'scale(0.8)';
                setTimeout(() => videoItem.remove(), 300);
            }
            
            // Atualizar UI após remoção
            setTimeout(() => {
                updateVideoLimitsUI();
            }, 350);
            
            showNotification('Vídeo eliminado correctamente', 'success');
        } else {
            showNotification('Error al eliminar el vídeo: ' + (data.error || 'Error desconocido'), 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        if (removeBtn) {
            removeBtn.disabled = false;
            removeBtn.innerHTML = originalHtml;
        }
        showNotification('Error al eliminar el vídeo', 'error');
    });
}

// CORREÇÃO 5: Melhor detecção de arquivos para mobile
function setupMobileVideoUpload() {
    const videoInput = document.getElementById('presentation_video');
    if (!videoInput) return;
    
    // Permitir seleção múltipla para mobile (mesmo que só use um)
    videoInput.setAttribute('accept', 'video/mp4,video/quicktime,video/*');
    
    // Event listener melhorado para mobile
    videoInput.addEventListener('change', function(e) {
        const files = e.target.files;
        if (files && files.length > 0) {
            const file = files[0];
            
            // Validação prévia
            if (file.size > 50 * 1024 * 1024) {
                showNotification('archivo muy grande (máx. 50MB)', 'error');
                this.value = '';
                return;
            }
            
            // Mostrar preview do nome do arquivo
            const fileInfo = document.getElementById('video-file-info');
            if (fileInfo) {
                fileInfo.textContent = `Archivo seleccionado: ${file.name} (${(file.size / 1024 / 1024).toFixed(1)}MB)`;
                fileInfo.style.color = 'var(--text-secondary)';
                fileInfo.style.fontSize = '0.9rem';
                fileInfo.style.marginTop = '0.5rem';
            } else {
                // Crear elemento de info se não existe
                const info = document.createElement('div');
                info.id = 'video-file-info';
                info.textContent = `Archivo seleccionado: ${file.name} (${(file.size / 1024 / 1024).toFixed(1)}MB)`;
                info.style.cssText = 'color: var(--text-secondary); font-size: 0.9rem; margin-top: 0.5rem;';
                videoInput.parentNode.appendChild(info);
            }
        }
    });
}

// CORREÇÃO 6: Função para debug de uploads
function debugUploadStatus() {
    const escortId = <?= $escortProfile['id'] ?? 'null' ?>;
    const userPlan = '<?= $currentUser['current_plan'] ?? 'free' ?>';
    const videoLimit = <?= getVideoLimit($currentUser['current_plan'] ?? 'free') ?>;
    const currentCount = document.querySelectorAll('.video-item').length;
    
    console.group('🎥 Status do Upload de Vídeos');
    console.log('Escort ID:', escortId);
    console.log('Plano do usuário:', userPlan);
    console.log('Limite de vídeos:', videoLimit);
    console.log('Vídeos atuais:', currentCount);
    console.log('Pode fazer upload:', currentCount < videoLimit);
    console.log('Pode usar vídeos:', <?= canUploadVideos($currentUser['current_plan'] ?? 'free') ? 'true' : 'false' ?>);
    console.groupEnd();
    
    return {
        escortId,
        userPlan,
        videoLimit,
        currentCount,
        canUpload: currentCount < videoLimit
    };
}

// Inicializar melhorias quando DOM carrega
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Aplicando correções para vídeos...');
    
    // Setup mobile
    setupMobileVideoUpload();
    
    // Atualizar UI inicial
    updateVideoLimitsUI();
    
    // Debug status (pode comentar em produção)
    if (typeof console !== 'undefined') {
        setTimeout(() => {
            debugUploadStatus();
        }, 1000);
    }
    
    console.log('✅ Correções de vídeo aplicadas');
});

        // Modificar o envio do formulário principal
        function setupFormSubmission() {
            const escortForm = document.getElementById('escortForm');
            if (!escortForm) return;
            
            escortForm.addEventListener('submit', function(e) {
                const submitBtn = document.getElementById('submitBtn');
                const fileInput = document.getElementById('profile_image');
                
                // Se tem arquivo para upload, fazer upload primeiro
                if (fileInput && fileInput.files.length > 0) {
                    e.preventDefault();
                    uploadProfileImageAndSubmit();
                    return;
                }
                
                // Se não tem arquivo nem URL atual, erro
                const currentImageUrl = document.getElementById('current_image_url').value;
                if (!currentImageUrl && (!fileInput || fileInput.files.length === 0)) {
                    e.preventDefault();
                    showNotification('Selecciona una foto de perfil', 'error');
                    return;
                }
                
                // Loading state
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ahorro...';
                    submitBtn.disabled = true;
                }
            });
        }

        // Upload da imagem do perfil e envio do formulário
        function uploadProfileImageAndSubmit() {
            const escortForm = document.getElementById('escortForm');
            const fileInput = document.getElementById('profile_image');
            const submitBtn = document.getElementById('submitBtn');
            const progressContainer = document.getElementById('uploadProgress');
            const progressText = document.getElementById('progressText');
            
            if (!fileInput || fileInput.files.length === 0) {
                if (escortForm) escortForm.submit();
                return;
            }
            
            const file = fileInput.files[0];
            const escortId = <?= $escortProfile['id'] ?? 'null' ?>;
            
            // UI loading
            if (progressContainer) progressContainer.style.display = 'block';
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-upload"></i> Enviando imagen...';
                submitBtn.disabled = true;
            }
            if (progressText) progressText.textContent = 'Envío...';
            
            const formData = new FormData();
            formData.append('image', file);
            formData.append('upload_type', 'profile');
            if (escortId) formData.append('escort_id', escortId);
            
            fetch('upload_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(resp => resp.json())
            .then(data => {
                if (data && data.success && data.url) {
                    const currentImageUrlInput = document.getElementById('current_image_url');
                    if (currentImageUrlInput) currentImageUrlInput.value = data.url;
                    if (progressText) progressText.textContent = '¡Subida completada!';
                    setTimeout(() => {
                        if (progressContainer) progressContainer.style.display = 'none';
                    }, 600);
                    // Agora envia o formulário principal
                    if (escortForm) escortForm.submit();
                } else {
                    showNotification('Error al enviar la imagen: ' + (data && data.error ? data.error : 'desconhecido'), 'error');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-save"></i> <?= $escortProfile ? "Actualizar perfil" : "Crear perfil" ?>';
                        submitBtn.disabled = false;
                    }
                    if (progressContainer) progressContainer.style.display = 'none';
                }
            })
            .catch(err => {
                console.error(err);
                showNotification('Erro de conexão durante upload', 'error');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-save"></i> <?= $escortProfile ? "Actualizar perfil" : "Crear perfil" ?>';
                    submitBtn.disabled = false;
                }
                if (progressContainer) progressContainer.style.display = 'none';
            });
        }

        function resetSubmitButton() {
            const submitBtn = document.getElementById('submitBtn');
            const progressContainer = document.getElementById('uploadProgress');
            
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-save"></i> <?= $escortProfile ? "Actualizar perfil" : "Crear perfil" ?>';
                submitBtn.disabled = false;
            }
            
            if (progressContainer) {
                progressContainer.style.display = 'none';
            }
        }

        // Função para mostrar notificações
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type} animate-fade-in`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                min-width: 300px;
                max-width: 500px;
            `;
            
            const icon = type === 'success' ? 'check-circle' : 
                        type === 'error' ? 'exclamation-triangle' : 'info-circle';
            
            notification.innerHTML = `
                <i class="fas fa-${icon}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => notification.remove(), 300);
            }, 4000);
        }

        // Validação e envio de formulários
        function setupFormValidation() {
            const forms = document.querySelectorAll('form');
            
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled && submitBtn.id !== 'submitBtn') {
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ahorro...';
                        submitBtn.disabled = true;
                        
                        // Re-enable button after 10 seconds as fallback
                        setTimeout(() => {
                            if (submitBtn.disabled) {
                                submitBtn.innerHTML = originalText;
                                submitBtn.disabled = false;
                                showNotification('Tiempo de espera: inténtelo de nuevo', 'error');
                            }
                        }, 10000);
                    }
                });
            });
        }

        // Auto-hide alerts
        function setupAutoHideAlerts() {
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 300);
                });
            }, 5000);
        }

        // Scroll suave para seção de planos
        function scrollToPlans() {
            const plansSection = document.getElementById('planos-escort');
            if (plansSection) {
                plansSection.scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Destacar seção temporariamente
                plansSection.style.transform = 'scale(1.02)';
                plansSection.style.boxShadow = '0 0 30px rgba(255, 107, 107, 0.3)';
                
                setTimeout(() => {
                    plansSection.style.transform = '';
                    plansSection.style.boxShadow = '';
                }, 2000);
            }
        }

        // Inicializar quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Dashboard carregado - Sistema de Upload Completo com Vídeos');
            
            // Inicializar mapa para escorts
            <?php if ($isEscort): ?>
            setTimeout(() => {
                if (document.getElementById('map')) {
                    initMap();
                }
            }, 100);
            <?php endif; ?>
            
            // Configurar todas as funcionalEdads
            setupImageUpload();
            setupFormSubmission();
            setupFormValidation();
            setupAutoHideAlerts();
            
            // Scroll automático para planos se não tiver plano ativo
            <?php if ($isEscort && !$hasActiveEscortPlan && !$escortProfile): ?>
            setTimeout(() => {
                scrollToPlans();
            }, 1000);
            <?php endif; ?>
            
            console.log('Sistema inicializado - Planos: <?= $hasActiveEscortPlan ? "ATIVO" : "INATIVO" ?>');
            console.log('Limites - Fotos: <?= getGalleryLimit($currentUser['current_plan'] ?? 'free') ?>, Vídeos: <?= getVideoLimit($currentUser['current_plan'] ?? 'free') ?>');
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+S para salvar formulário
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const activeForm = document.activeElement.closest('form');
                if (activeForm) {
                    activeForm.submit();
                    showNotification('Ahorro...', 'info');
                }
            }
            
            // Ctrl+P para ir aos planos (escorts)
            <?php if ($isEscort): ?>
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                scrollToPlans();
            }
            <?php endif; ?>
        });

        document.addEventListener('DOMContentLoaded', function(){
          document.querySelectorAll('form').forEach(function(form){
            if (form.querySelector('input[type="file"]')) {
              if (!form.hasAttribute('enctype')) {
                form.setAttribute('enctype','multipart/form-data');
              }
              if (!form.method) form.method = 'POST';
            }
          });
        });
    </script>

</body>
</html>