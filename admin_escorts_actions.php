<?php
/**
 * Admin Escorts - Sistema de Gestão Administrativa COMPLETO
 * Permite criar, editar, aprovar e gerenciar escorts com upload de mídia
 * NOVO: Gestão de Curtidas e Comentários
 */

require_once 'auth.php';
require_once 'plans_config.php';

// Verificar se é admin
requireAuth();
$currentUser = getCurrentUser();

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$conn = getConnection();

// Funções auxiliares
function getVipFlagsFromPlan($plan) {
    switch ($plan) {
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

function getGalleryLimit($plan) {
    $limits = ['super_vip' => 8, 'vip' => 6, 'top' => 4, 'free' => 0];
    return $limits[$plan] ?? 0;
}

function getVideoLimit($plan) {
    $limits = ['super_vip' => 2, 'vip' => 1, 'top' => 0, 'free' => 0];
    return $limits[$plan] ?? 0;
}

function canUseGif($plan) {
    return $plan === 'super_vip';
}

function canUploadVideos($plan) {
    return in_array($plan, ['super_vip', 'vip']);
}

// Variáveis
$success = '';
$error = '';
$action = $_GET['action'] ?? 'list';
$escortId = $_GET['id'] ?? null;
$selectedEscort = null;
$selectedUser = null;

// Buscar escort para edição
if ($action === 'edit' && $escortId) {
    $stmt = $conn->prepare("
        SELECT e.*, u.username, u.email, u.current_plan, u.plan_expires_at, c.title as city_name,
               (SELECT COUNT(*) FROM escort_gallery WHERE escort_id = e.id) as photo_count,
               (SELECT COUNT(*) FROM escort_presentation_videos WHERE escort_id = e.id AND is_active = 1) as video_count,
               (SELECT COUNT(*) FROM likes WHERE target_type = 'escort' AND target_id = e.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE target_type = 'escort' AND target_id = e.id) as comment_count
        FROM escorts e 
        LEFT JOIN users u ON e.escort_user_id = u.id
        LEFT JOIN cities c ON e.city_id = c.id 
        WHERE e.id = ?
    ");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result();
    $selectedEscort = $result->fetch_assoc();
    
    if ($selectedEscort) {
        $selectedUser = [
            'id' => $selectedEscort['escort_user_id'],
            'username' => $selectedEscort['username'],
            'email' => $selectedEscort['email'],
            'current_plan' => $selectedEscort['current_plan'],
            'plan_expires_at' => $selectedEscort['plan_expires_at']
        ];
    }
}

// Processar formulários
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($_POST['action']) {
        // NOVO: Ações para gestão de likes e comentários
        case 'add_like':
            $escortId = $_POST['escort_id'] ?? 0;
            $userId = $_POST['user_id'] ?? 0;
            
            if ($escortId && $userId) {
                // Verificar se já existe
                $stmt = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND target_type = 'escort' AND target_id = ?");
                $stmt->bind_param("ii", $userId, $escortId);
                $stmt->execute();
                
                if (!$stmt->get_result()->fetch_assoc()) {
                    // Adicionar like
                    $stmt = $conn->prepare("INSERT INTO likes (user_id, target_type, target_id, created_at) VALUES (?, 'escort', ?, NOW())");
                    $stmt->bind_param("ii", $userId, $escortId);
                    
                    if ($stmt->execute()) {
                        // Atualizar estatísticas
                        $stmt = $conn->prepare("
                            INSERT INTO like_stats (target_type, target_id, total_likes, updated_at) 
                            VALUES ('escort', ?, 1, NOW()) 
                            ON DUPLICATE KEY UPDATE total_likes = total_likes + 1, updated_at = NOW()
                        ");
                        $stmt->bind_param("i", $escortId);
                        $stmt->execute();
                        
                        $success = 'Curtida adicionada com sucesso!';
                    } else {
                        $error = 'Erro ao adicionar curtida.';
                    }
                } else {
                    $error = 'Este usuário já curtiu esta escort.';
                }
            }
            break;
            
        case 'remove_like':
            $likeId = $_POST['like_id'] ?? 0;
            
            if ($likeId) {
                // Buscar dados do like antes de deletar
                $stmt = $conn->prepare("SELECT target_id FROM likes WHERE id = ? AND target_type = 'escort'");
                $stmt->bind_param("i", $likeId);
                $stmt->execute();
                $likeData = $stmt->get_result()->fetch_assoc();
                
                if ($likeData) {
                    // Remover like
                    $stmt = $conn->prepare("DELETE FROM likes WHERE id = ?");
                    $stmt->bind_param("i", $likeId);
                    
                    if ($stmt->execute()) {
                        // Atualizar estatísticas
                        $stmt = $conn->prepare("
                            UPDATE like_stats 
                            SET total_likes = GREATEST(0, total_likes - 1), updated_at = NOW() 
                            WHERE target_type = 'escort' AND target_id = ?
                        ");
                        $stmt->bind_param("i", $likeData['target_id']);
                        $stmt->execute();
                        
                        $success = 'Curtida removida com sucesso!';
                    } else {
                        $error = 'Erro ao remover curtida.';
                    }
                } else {
                    $error = 'Curtida não encontrada.';
                }
            }
            break;
            
        case 'add_comment':
            $escortId = $_POST['escort_id'] ?? 0;
            $userId = $_POST['user_id'] ?? 0;
            $content = trim($_POST['content'] ?? '');
            $isHighlighted = isset($_POST['is_highlighted']) ? 1 : 0;
            
            if ($escortId && $userId && $content) {
                $stmt = $conn->prepare("
                    INSERT INTO comments (user_id, target_type, target_id, content, is_highlighted, user_plan, created_at) 
                    VALUES (?, 'escort', ?, ?, ?, 'platinum', NOW())
                ");
                $stmt->bind_param("iisi", $userId, $escortId, $content, $isHighlighted);
                
                if ($stmt->execute()) {
                    // Atualizar estatísticas
                    $stmt = $conn->prepare("
                        INSERT INTO comment_stats (target_type, target_id, total_comments, updated_at) 
                        VALUES ('escort', ?, 1, NOW()) 
                        ON DUPLICATE KEY UPDATE total_comments = total_comments + 1, updated_at = NOW()
                    ");
                    $stmt->bind_param("i", $escortId);
                    $stmt->execute();
                    
                    $success = 'Comentário adicionado com sucesso!';
                } else {
                    $error = 'Erro ao adicionar comentário.';
                }
            } else {
                $error = 'Todos os campos são obrigatórios.';
            }
            break;
            
        case 'edit_comment':
            $commentId = $_POST['comment_id'] ?? 0;
            $content = trim($_POST['content'] ?? '');
            $isHighlighted = isset($_POST['is_highlighted']) ? 1 : 0;
            
            if ($commentId && $content) {
                $stmt = $conn->prepare("UPDATE comments SET content = ?, is_highlighted = ?, updated_at = NOW() WHERE id = ?");
                $stmt->bind_param("sii", $content, $isHighlighted, $commentId);
                
                if ($stmt->execute()) {
                    $success = 'Comentário atualizado com sucesso!';
                } else {
                    $error = 'Erro ao atualizar comentário.';
                }
            }
            break;
            
        case 'delete_comment':
            $commentId = $_POST['comment_id'] ?? 0;
            
            if ($commentId) {
                // Buscar dados do comentário antes de deletar
                $stmt = $conn->prepare("SELECT target_id FROM comments WHERE id = ? AND target_type = 'escort'");
                $stmt->bind_param("i", $commentId);
                $stmt->execute();
                $commentData = $stmt->get_result()->fetch_assoc();
                
                if ($commentData) {
                    // Remover comentário
                    $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
                    $stmt->bind_param("i", $commentId);
                    
                    if ($stmt->execute()) {
                        // Atualizar estatísticas
                        $stmt = $conn->prepare("
                            UPDATE comment_stats 
                            SET total_comments = GREATEST(0, total_comments - 1), updated_at = NOW() 
                            WHERE target_type = 'escort' AND target_id = ?
                        ");
                        $stmt->bind_param("i", $commentData['target_id']);
                        $stmt->execute();
                        
                        $success = 'Comentário removido com sucesso!';
                    } else {
                        $error = 'Erro ao remover comentário.';
                    }
                } else {
                    $error = 'Comentário não encontrado.';
                }
            }
            break;

        case 'create_escort':
            $selectedPlan = $_POST['selected_plan'] ?? '';
            $userId = $_POST['user_id'] ?? '';
            
            if (empty($selectedPlan) || !in_array($selectedPlan, ['super_vip', 'vip', 'top'])) {
                $error = 'Selecciona un plan válido (Super VIP, VIP o TOP).';
                break;
            }
            
            if (empty($userId)) {
                $error = 'Selecciona un usuario válido.';
                break;
            }
            
            // Verificar se o usuário já tem perfil de escort
            $stmt = $conn->prepare("SELECT id FROM escorts WHERE escort_user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $error = 'Este usuario ya tiene un perfil de escort.';
                break;
            }
            
            // Dados do perfil
            $name = trim($_POST['name']);
            $age = !empty($_POST['age']) ? intval($_POST['age']) : null;
            $type = $_POST['type'] ?? 'chica';
            $location = trim($_POST['location'] ?? '');
            $zone = trim($_POST['zone'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $nationality = $_POST['nationality'] ?? '';
            $city_id = !empty($_POST['city_id']) ? intval($_POST['city_id']) : null;
            $image_url = trim($_POST['image_url'] ?? '');
            
            // Coordenadas
            $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
            $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
            $map_address = trim($_POST['map_address'] ?? '');
            
            // Validações
            if (empty($name)) {
                $error = 'El nombre es obligatorio.';
                break;
            }
            
            if ($age !== null && ($age < 18 || $age > 99)) {
                $error = 'La edad debe estar entre 18 y 99 años.';
                break;
            }
            
            try {
                $conn->autocommit(false);
                
                // Atualizar plano do usuário
                $planExpires = date('Y-m-d H:i:s', strtotime('+30 days'));
                $stmt = $conn->prepare("
                    UPDATE users 
                    SET current_plan = ?, plan_expires_at = ?, is_escort = 1, user_type = 'escort'
                    WHERE id = ?
                ");
                $stmt->bind_param("ssi", $selectedPlan, $planExpires, $userId);
                $stmt->execute();
                
                // Obter flags VIP
                $vipFlags = getVipFlagsFromPlan($selectedPlan);
                
                // Criar perfil da escort
                $stmt = $conn->prepare("
                    INSERT INTO escorts 
                    (escort_user_id, name, age, type, location, zone, description, phone, nationality, 
                     city_id, image_url, latitude, longitude, map_address,
                     status, whatsapp, telegram, vip, top, super_vip, verificado, is_approved, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', 0, 0, ?, ?, ?, 1, 1, NOW(), NOW())
                ");
                
                $stmt->bind_param("isissssssisddsiii", 
                    $userId, $name, $age, $type, $location, $zone, $description, $phone, $nationality,
                    $city_id, $image_url, $latitude, $longitude, $map_address,
                    $vipFlags['vip'], $vipFlags['top'], $vipFlags['super_vip']
                );
                
                if ($stmt->execute()) {
                    $newEscortId = $conn->insert_id;
                    $conn->commit();
                    
                    // Log da atividade
                    logActivity('escort_created', "Admin criou escort: $name", $currentUser['id']);
                    
                    $success = "¡Escort creada exitosamente con plan $selectedPlan!";
                    $action = 'list'; // Voltar para lista
                } else {
                    $conn->rollback();
                    $error = 'Error al crear el perfil.';
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error al crear el perfil: ' . $e->getMessage();
            } finally {
                $conn->autocommit(true);
            }
            break;
            
        case 'update_escort':
            if (!$selectedEscort) {
                $error = 'Escort no encontrada.';
                break;
            }
            
            $name = trim($_POST['name']);
            $age = !empty($_POST['age']) ? intval($_POST['age']) : null;
            $type = $_POST['type'] ?? 'chica';
            $location = trim($_POST['location'] ?? '');
            $zone = trim($_POST['zone'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $nationality = $_POST['nationality'] ?? '';
            $city_id = !empty($_POST['city_id']) ? intval($_POST['city_id']) : null;
            $image_url = trim($_POST['current_image_url'] ?? '');
            $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
            $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
            $map_address = trim($_POST['map_address'] ?? '');
            $status = $_POST['status'] ?? 'approved';
            $approval_notes = trim($_POST['approval_notes'] ?? '');
            
            // Obter flags VIP baseadas no plano atual do usuário
            $vipFlags = getVipFlagsFromPlan($selectedUser['current_plan']);
            
            try {
                $stmt = $conn->prepare("
                    UPDATE escorts SET 
                    name = ?, age = ?, type = ?, location = ?, zone = ?, description = ?,
                    phone = ?, nationality = ?, city_id = ?, image_url = ?,
                    latitude = ?, longitude = ?, map_address = ?, status = ?, approval_notes = ?,
                    vip = ?, top = ?, super_vip = ?, last_updated_by = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->bind_param("sissssssisddsssiiiii", 
                    $name, $age, $type, $location, $zone, $description, $phone, $nationality,
                    $city_id, $image_url, $latitude, $longitude, $map_address, $status, $approval_notes,
                    $vipFlags['vip'], $vipFlags['top'], $vipFlags['super_vip'], $currentUser['id'], $escortId
                );
                
                if ($stmt->execute()) {
                    logActivity('escort_updated', "Admin atualizó escort: $name", $currentUser['id']);
                    $success = 'Escort actualizada exitosamente!';
                    
                    // Recarregar dados
                    header("Location: admin_escorts.php?action=edit&id=$escortId&success=updated");
                    exit;
                } else {
                    $error = 'Error al actualizar la escort.';
                }
            } catch (Exception $e) {
                $error = 'Error al actualizar: ' . $e->getMessage();
            }
            break;
            
        case 'delete_escort':
            $deleteId = $_POST['escort_id'] ?? 0;
            if ($deleteId) {
                try {
                    $conn->autocommit(false);
                    
                    // Buscar nome da escort para log
                    $stmt = $conn->prepare("SELECT name FROM escorts WHERE id = ?");
                    $stmt->bind_param("i", $deleteId);
                    $stmt->execute();
                    $escort = $stmt->get_result()->fetch_assoc();
                    
                    // Deletar galeria
                    $stmt = $conn->prepare("DELETE FROM escort_gallery WHERE escort_id = ?");
                    $stmt->bind_param("i", $deleteId);
                    $stmt->execute();
                    
                    // Deletar vídeos
                    $stmt = $conn->prepare("DELETE FROM escort_presentation_videos WHERE escort_id = ?");
                    $stmt->bind_param("i", $deleteId);
                    $stmt->execute();
                    
                    // Deletar escort
                    $stmt = $conn->prepare("DELETE FROM escorts WHERE id = ?");
                    $stmt->bind_param("i", $deleteId);
                    $stmt->execute();
                    
                    $conn->commit();
                    
                    logActivity('escort_deleted', "Admin deletou escort: " . ($escort['name'] ?? "ID: $deleteId"), $currentUser['id']);
                    $success = 'Escort eliminada exitosamente.';
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Error al eliminar la escort.';
                } finally {
                    $conn->autocommit(true);
                }
            }
            break;
            
        case 'approve_escort':
            $approveId = $_POST['escort_id'] ?? 0;
            if ($approveId) {
                $stmt = $conn->prepare("
                    UPDATE escorts 
                    SET status = 'approved', is_approved = 1, last_updated_by = ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("ii", $currentUser['id'], $approveId);
                if ($stmt->execute()) {
                    logActivity('escort_approved', "Admin aprovou escort ID: $approveId", $currentUser['id']);
                    $success = 'Escort aprovada exitosamente.';
                } else {
                    $error = 'Error al aprobar la escort.';
                }
            }
            break;
            
        case 'reject_escort':
            $rejectId = $_POST['escort_id'] ?? 0;
            $rejectReason = trim($_POST['reject_reason'] ?? '');
            if ($rejectId) {
                $stmt = $conn->prepare("
                    UPDATE escorts 
                    SET status = 'rejected', is_approved = 0, approval_notes = ?, last_updated_by = ? 
                    WHERE id = ?
                ");
                $stmt->bind_param("sii", $rejectReason, $currentUser['id'], $rejectId);
                if ($stmt->execute()) {
                    logActivity('escort_rejected', "Admin rejeitou escort ID: $rejectId", $currentUser['id']);
                    $success = 'Escort rechazada.';
                } else {
                    $error = 'Error al rechazar la escort.';
                }
            }
            break;
    }
}

// Buscar escorts para listagem
$escorts = [];
if ($action === 'list') {
    $stmt = $conn->query("
        SELECT e.*, u.username, u.email, u.current_plan, u.plan_expires_at, c.title as city_name,
               (SELECT COUNT(*) FROM escort_gallery WHERE escort_id = e.id) as photo_count,
               (SELECT COUNT(*) FROM escort_presentation_videos WHERE escort_id = e.id AND is_active = 1) as video_count,
               (SELECT COUNT(*) FROM likes WHERE target_type = 'escort' AND target_id = e.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE target_type = 'escort' AND target_id = e.id) as comment_count
        FROM escorts e 
        LEFT JOIN users u ON e.escort_user_id = u.id
        LEFT JOIN cities c ON e.city_id = c.id 
        ORDER BY e.updated_at DESC
    ");
    $escorts = $stmt->fetch_all(MYSQLI_ASSOC);
}

// Buscar usuários para criar nova escort
$users = [];
if ($action === 'create') {
    $stmt = $conn->query("
        SELECT id, username, email, current_plan 
        FROM users 
        WHERE active = 1 
        AND id NOT IN (SELECT escort_user_id FROM escorts WHERE escort_user_id IS NOT NULL)
        ORDER BY username ASC
    ");
    $users = $stmt->fetch_all(MYSQLI_ASSOC);
}

// Buscar cidades
$cities = $conn->query("SELECT id, title FROM cities ORDER BY title ASC");

// Buscar todos os usuários para likes e comentários
$allUsers = [];
if ($action === 'edit') {
    $stmt = $conn->query("SELECT id, username, email FROM users WHERE active = 1 ORDER BY username ASC");
    $allUsers = $stmt->fetch_all(MYSQLI_ASSOC);
}

// Verificar mensagens de sucesso da URL
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'updated':
            $success = '¡Escort actualizada exitosamente!';
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Escorts - TócameYA</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
            color: var(--text-primary);
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            line-height: 1.6;
        }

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

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 2rem;
        }

        .admin-header {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--secondary-gradient);
        }

        .admin-title {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--secondary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        .admin-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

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

        .btn-primary {
            background: var(--secondary-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-secondary {
            background: var(--glass-bg);
            color: var(--text-secondary);
            border: 2px solid var(--border-color);
        }

        .btn-success {
            background: var(--success-gradient);
            color: white;
        }

        .btn-danger {
            background: var(--danger-gradient);
            color: white;
        }

        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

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

        .escorts-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .escorts-table th,
        .escorts-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .escorts-table th {
            background: rgba(255, 255, 255, 0.05);
            font-weight: 600;
            color: var(--text-primary);
        }

        .escorts-table td {
            color: var(--text-secondary);
        }

        .escort-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-approved { background: var(--success-gradient); color: white; }
        .status-pending { background: var(--warning-gradient); color: white; }
        .status-rejected { background: var(--danger-gradient); color: white; }
        .status-draft { background: var(--glass-bg); color: var(--text-secondary); }

        .plan-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .plan-super-vip { background: linear-gradient(135deg, #ff0844, #ff6b6b); color: white; }
        .plan-vip { background: linear-gradient(135deg, #ff6b6b, #feca57); color: white; }
        .plan-top { background: linear-gradient(135deg, #feca57, #ff9ff3); color: white; }
        .plan-free { background: var(--glass-bg); color: var(--text-secondary); }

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

        .interactions-section {
            margin-top: 2rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }

        .interaction-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--glass-bg);
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--border-color);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent-color);
        }

        .stat-label {
            color: var(--text-secondary);
            margin-top: 0.5rem;
        }

        .likes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .like-item {
            background: var(--glass-bg);
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .like-user {
            font-weight: 500;
        }

        .like-date {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .comments-list {
            max-height: 400px;
            overflow-y: auto;
            margin-top: 1rem;
        }

        .comment-item {
            background: var(--glass-bg);
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .comment-item:hover {
            border-color: var(--accent-color);
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .comment-user {
            font-weight: 600;
            color: var(--text-primary);
        }

        .comment-date {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .comment-content {
            margin: 1rem 0;
            line-height: 1.6;
        }

        .comment-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .comment-highlighted {
            border-left: 4px solid var(--accent-color);
            background: rgba(255, 107, 107, 0.1);
        }

        .highlight-badge {
            background: var(--accent-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
            text-transform: uppercase;
        }

        .alert {
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(79, 172, 254, 0.1);
            border: 1px solid rgba(79, 172, 254, 0.3);
            color: #4facfe;
        }

        .alert-error {
            background: rgba(250, 112, 154, 0.1);
            border: 1px solid rgba(250, 112, 154, 0.3);
            color: #fa709a;
        }

        @media (max-width: 768px) {
            .container { padding: 1rem; }
            .header-content { padding: 0.75rem; flex-direction: column; gap: 0.75rem; }
            .action-buttons { flex-direction: column; }
            .form-grid { grid-template-columns: 1fr; }
            
            .escorts-table {
                font-size: 0.8rem;
            }
            
            .escorts-table th,
            .escorts-table td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">
                <span class="logo-icon">🔥</span>
                <span style="color: white; font-weight: bold;">Tócame</span> 
                <span style="background: linear-gradient(135deg, #F06292, #C2185B); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: bold;">YA</span>
            </a>
            
            <nav class="header-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="admin_escorts.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    Escorts
                </a>
                <a href="admin_escorts_actions.php" class="nav-item active">
                    <i class="fas fa-users"></i>
                    Curtidas/Comentarios
                </a>
                <a href="admin_escort_approvals.php" class="nav-item">
                    <i class="fas fa-check-circle"></i>
                    Aprobar
                </a>
                <a href="index.php" class="nav-item" target="_blank">
                    <i class="fas fa-home"></i>
                    Site
                </a>
                <a href="?logout=1" class="nav-item" onclick="return confirm('¿Salir?')">
                    <i class="fas fa-sign-out-alt"></i>
                    Salir
                </a>
            </nav>
        </div>
    </header>

    <div class="container">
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

        <div class="admin-header">
            <h1 class="admin-title">Administración de Escorts</h1>
            <p class="admin-subtitle">Gestiona perfiles, planes, interacciones y configuraciones de escorts</p>
        </div>

        <div class="action-buttons">
            <a href="?action=list" class="btn btn-secondary <?= $action === 'list' ? 'active' : '' ?>">
                <i class="fas fa-list"></i>
                Listar Escorts
            </a>
            <a href="?action=create" class="btn btn-primary <?= $action === 'create' ? 'active' : '' ?>">
                <i class="fas fa-plus"></i>
                Nueva Escort
            </a>
        </div>

        <?php if ($action === 'list'): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h2 class="card-title">Escorts Registradas (<?= count($escorts) ?>)</h2>
            </div>

            <?php if (empty($escorts)): ?>
                <p style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                    No hay escorts registradas.
                </p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="escorts-table">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Plan</th>
                                <th>Estado</th>
                                <th>Ciudad</th>
                                <th>Fotos</th>
                                <th>Videos</th>
                                <th>Likes</th>
                                <th>Comentários</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($escorts as $escort): ?>
                            <tr>
                                <td>
                                    <?php if ($escort['image_url']): ?>
                                        <img src="<?= htmlspecialchars($escort['image_url']) ?>" alt="<?= htmlspecialchars($escort['name']) ?>" class="escort-image">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: var(--glass-bg); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-user" style="color: var(--text-secondary);"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($escort['name']) ?></strong>
                                    <br>
                                    <small><?= htmlspecialchars($escort['type']) ?> • <?= $escort['age'] ?? 'N/A' ?> años</small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($escort['username'] ?? 'Sin usuario') ?>
                                    <br>
                                    <small><?= htmlspecialchars($escort['email'] ?? '') ?></small>
                                </td>
                                <td>
                                    <span class="plan-badge plan-<?= strtolower(str_replace('_', '-', $escort['current_plan'] ?? 'free')) ?>">
                                        <?= strtoupper(str_replace('_', ' ', $escort['current_plan'] ?? 'free')) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $escort['status'] ?>">
                                        <?= ucfirst($escort['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($escort['city_name'] ?? $escort['location'] ?? 'N/A') ?></td>
                                <td><?= $escort['photo_count'] ?></td>
                                <td><?= $escort['video_count'] ?></td>
                                <td>
                                    <span style="color: var(--accent-color); font-weight: 600;">
                                        <i class="fas fa-heart"></i> <?= $escort['like_count'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="color: var(--text-primary); font-weight: 600;">
                                        <i class="fas fa-comment"></i> <?= $escort['comment_count'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <a href="?action=edit&id=<?= $escort['id'] ?>" class="btn btn-secondary" style="padding: 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <?php if ($escort['status'] === 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve_escort">
                                            <input type="hidden" name="escort_id" value="<?= $escort['id'] ?>">
                                            <button type="submit" class="btn btn-success" style="padding: 0.5rem; font-size: 0.8rem;" 
                                                    onclick="return confirm('¿Aprobar esta escort?')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_escort">
                                            <input type="hidden" name="escort_id" value="<?= $escort['id'] ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 0.5rem; font-size: 0.8rem;"
                                                    onclick="return confirm('¿Eliminar esta escort? Esta acción no se puede deshacer.')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif ($action === 'edit' && $selectedEscort): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <h2 class="card-title">Editar Escort: <?= htmlspecialchars($selectedEscort['name']) ?></h2>
            </div>

            <!-- Gestão de Likes e Comentários -->
            <div class="interactions-section">
                <h3 style="margin-bottom: 1.5rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-chart-bar"></i>
                    Gestão de Interações
                </h3>

                <!-- Estatísticas -->
                <div class="interaction-stats">
                    <div class="stat-card">
                        <div class="stat-number"><?= $selectedEscort['like_count'] ?></div>
                        <div class="stat-label">
                            <i class="fas fa-heart"></i>
                            Curtidas
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $selectedEscort['comment_count'] ?></div>
                        <div class="stat-label">
                            <i class="fas fa-comment"></i>
                            Comentários
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $selectedEscort['photo_count'] ?></div>
                        <div class="stat-label">
                            <i class="fas fa-images"></i>
                            Fotos
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $selectedEscort['video_count'] ?></div>
                        <div class="stat-label">
                            <i class="fas fa-video"></i>
                            Videos
                        </div>
                    </div>
                </div>

                <!-- Gestão de Likes -->
                <div style="margin-bottom: 3rem;">
                    <h4 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-heart"></i>
                        Gestão de Curtidas
                    </h4>

                    <!-- Adicionar Like -->
                    <form method="POST" style="display: flex; gap: 1rem; align-items: end; margin-bottom: 1.5rem; flex-wrap: wrap;">
                        <input type="hidden" name="action" value="add_like">
                        <input type="hidden" name="escort_id" value="<?= $selectedEscort['id'] ?>">
                        
                        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 200px;">
                            <label for="like_user_id">Selecionar Usuário</label>
                            <select name="user_id" id="like_user_id" required>
                                <option value="">Escolha um usuário</option>
                                <?php foreach ($allUsers as $user): ?>
                                <option value="<?= $user['id'] ?>">
                                    <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-heart"></i>
                            Adicionar Curtida
                        </button>
                    </form>

                    <!-- Lista de Likes -->
                    <div class="likes-grid">
                        <?php
                        $stmt = $conn->prepare("
                            SELECT l.id, l.created_at, u.username, u.email 
                            FROM likes l 
                            JOIN users u ON l.user_id = u.id 
                            WHERE l.target_type = 'escort' AND l.target_id = ? 
                            ORDER BY l.created_at DESC
                        ");
                        $stmt->bind_param("i", $selectedEscort['id']);
                        $stmt->execute();
                        $likes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        
                        if (empty($likes)): ?>
                            <p style="color: var(--text-secondary); grid-column: 1 / -1; text-align: center; padding: 2rem;">
                                Nenhuma curtida ainda.
                            </p>
                        <?php else:
                            foreach ($likes as $like): ?>
                            <div class="like-item">
                                <div>
                                    <div class="like-user"><?= htmlspecialchars($like['username']) ?></div>
                                    <div class="like-date"><?= date('d/m/Y H:i', strtotime($like['created_at'])) ?></div>
                                </div>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="remove_like">
                                    <input type="hidden" name="like_id" value="<?= $like['id'] ?>">
                                    <button type="submit" class="btn btn-danger" style="padding: 0.5rem; font-size: 0.8rem;"
                                            onclick="return confirm('¿Remover esta curtida?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>

                <!-- Gestão de Comentários -->
                <div>
                    <h4 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-comment"></i>
                        Gestão de Comentários
                    </h4>

                    <!-- Adicionar Comentário -->
                    <form method="POST" style="margin-bottom: 2rem;">
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="escort_id" value="<?= $selectedEscort['id'] ?>">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="comment_user_id">Usuário</label>
                                <select name="user_id" id="comment_user_id" required>
                                    <option value="">Escolha um usuário</option>
                                    <?php foreach ($allUsers as $user): ?>
                                    <option value="<?= $user['id'] ?>">
                                        <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="is_highlighted" style="width: auto; margin-right: 0.5rem;">
                                    Comentário Destacado
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="comment_content">Conteúdo do Comentário</label>
                            <textarea name="content" id="comment_content" rows="3" placeholder="Escreva o comentário..." required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-comment"></i>
                            Adicionar Comentário
                        </button>
                    </form>

                    <!-- Lista de Comentários -->
                    <div class="comments-list">
                        <?php
                        $stmt = $conn->prepare("
                            SELECT c.*, u.username, u.email 
                            FROM comments c 
                            JOIN users u ON c.user_id = u.id 
                            WHERE c.target_type = 'escort' AND c.target_id = ? 
                            ORDER BY c.created_at DESC
                        ");
                        $stmt->bind_param("i", $selectedEscort['id']);
                        $stmt->execute();
                        $comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        
                        if (empty($comments)): ?>
                            <p style="color: var(--text-secondary); text-align: center; padding: 2rem;">
                                Nenhum comentário ainda.
                            </p>
                        <?php else:
                            foreach ($comments as $comment): ?>
                            <div class="comment-item <?= $comment['is_highlighted'] ? 'comment-highlighted' : '' ?>">
                                <div class="comment-header">
                                    <div>
                                        <span class="comment-user"><?= htmlspecialchars($comment['username']) ?></span>
                                        <?php if ($comment['is_highlighted']): ?>
                                        <span class="highlight-badge">Destacado</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="comment-date"><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></span>
                                </div>
                                
                                <div class="comment-content">
                                    <?= nl2br(htmlspecialchars($comment['content'])) ?>
                                </div>
                                
                                <div class="comment-actions">
                                    <button onclick="editComment(<?= $comment['id'] ?>, '<?= addslashes($comment['content']) ?>', <?= $comment['is_highlighted'] ?>)" 
                                            class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">
                                        <i class="fas fa-edit"></i>
                                        Editar
                                    </button>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete_comment">
                                        <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                                        <button type="submit" class="btn btn-danger" style="padding: 0.5rem 1rem; font-size: 0.8rem;"
                                                onclick="return confirm('¿Eliminar este comentário?')">
                                            <i class="fas fa-trash"></i>
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>
            </div>

            <div style="text-align: center; margin-top: 2rem;">
                <a href="?action=list" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Volver a Lista
                </a>
            </div>
        </div>
        
        <?php endif; ?>
    </div>

    <!-- Modal para editar comentário -->
    <div id="editCommentModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: var(--card-bg); border-radius: 16px; padding: 2rem; max-width: 600px; width: 90%; margin: 2rem;">
            <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">Editar Comentário</h3>
            
            <form method="POST" id="editCommentForm">
                <input type="hidden" name="action" value="edit_comment">
                <input type="hidden" name="comment_id" id="editCommentId">
                
                <div class="form-group">
                    <label for="editCommentContent">Conteúdo</label>
                    <textarea name="content" id="editCommentContent" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_highlighted" id="editCommentHighlighted" style="width: auto; margin-right: 0.5rem;">
                        Comentário Destacado
                    </label>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: end;">
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Função para editar comentário
        function editComment(commentId, content, isHighlighted) {
            document.getElementById('editCommentId').value = commentId;
            document.getElementById('editCommentContent').value = content;
            document.getElementById('editCommentHighlighted').checked = isHighlighted == 1;
            document.getElementById('editCommentModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editCommentModal').style.display = 'none';
        }

        // Fechar modal clicando fora
        document.getElementById('editCommentModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });

        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Style para selects
        document.addEventListener('DOMContentLoaded', function() {
            const style = document.createElement('style');
            style.textContent = `
                select option {
                    background: #2a2a2a !important;
                    color: #ffffff !important;
                    padding: 8px !important;
                }
                select {
                    background: rgba(255, 255, 255, 0.05) !important;
                    color: #ffffff !important;
                }
            `;
            document.head.appendChild(style);
        });
    </script>

</body>
</html>