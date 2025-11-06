<?php
/**
 * Admin Escorts - Sistema de Gestão Administrativa COMPLETO
 * Permite criar, editar, aprovar e gerenciar escorts com upload de mídia
 * NOVO: Upload de fotos de galeria, vídeos de apresentação e foto principal
 * Baseado na lógica do dashboard.php com funcionalidades administrativas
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

// Funções auxiliares (mesmas do dashboard.php)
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
               (SELECT COUNT(*) FROM escort_presentation_videos WHERE escort_id = e.id AND is_active = 1) as video_count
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
               (SELECT COUNT(*) FROM escort_presentation_videos WHERE escort_id = e.id AND is_active = 1) as video_count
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

        /* Header */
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

        /* Admin Header */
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

        /* Action Buttons */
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

        /* Cards */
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

        /* Escorts Table */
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

        /* Forms */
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

        /* Plan Selection */
        .plan-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .plan-option {
            position: relative;
            cursor: pointer;
        }

        .plan-option input[type="radio"] {
            display: none;
        }

        .plan-card {
            padding: 1.5rem;
            border: 2px solid var(--border-color);
            border-radius: 16px;
            background: var(--glass-bg);
            transition: all 0.3s ease;
            text-align: center;
        }

        .plan-option input[type="radio"]:checked + .plan-card {
            border-color: var(--accent-color);
            background: rgba(255, 107, 107, 0.1);
            transform: translateY(-2px);
        }

        .plan-name {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .plan-features {
            font-size: 0.9rem;
            color: var(--text-secondary);
            line-height: 1.4;
        }

        /* NOVO: Upload de Imagens CSS */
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

        /* NOVO: Galeria */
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

        /* Alerts */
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

        /* Map */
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

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .container { padding: 1rem; }
            .header-content { padding: 0.75rem; flex-direction: column; gap: 0.75rem; }
            .action-buttons { flex-direction: column; }
            .form-grid { grid-template-columns: 1fr; }
            .plan-selection { grid-template-columns: 1fr; }
            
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
    <!-- Header -->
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
                <a href="admin_escorts.php" class="nav-item active">
                    <i class="fas fa-users"></i>
                    Escorts
                </a>
                <a href="admin_escorts_actions.php" class="nav-item">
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

        <!-- Admin Header -->
        <div class="admin-header">
            <h1 class="admin-title">Administración de Escorts</h1>
            <p class="admin-subtitle">Gestiona perfiles, planes y configuraciones de escorts</p>
        </div>

        <!-- Action Buttons -->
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
        <!-- Lista de Escorts -->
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

        <?php elseif ($action === 'create'): ?>
        <!-- Criar Nova Escort -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h2 class="card-title">Crear Nueva Escort</h2>
            </div>

            <form method="POST" id="createEscortForm">
                <input type="hidden" name="action" value="create_escort">
                
                <!-- Seleção de Plano -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-crown"></i>
                        Plan Requerido *
                    </label>
                    <div class="plan-selection">
                        <div class="plan-option">
                            <input type="radio" name="selected_plan" value="top" id="plan_top">
                            <label for="plan_top" class="plan-card">
                                <div class="plan-name" style="color: #feca57;">TOP</div>
                                <div class="plan-features">
                                    4 fotos en galería<br>
                                    Sin videos<br>
                                    Perfil básico
                                </div>
                            </label>
                        </div>
                        
                        <div class="plan-option">
                            <input type="radio" name="selected_plan" value="vip" id="plan_vip">
                            <label for="plan_vip" class="plan-card">
                                <div class="plan-name" style="color: #ff6b6b;">VIP</div>
                                <div class="plan-features">
                                    6 fotos en galería<br>
                                    1 video de presentación<br>
                                    Perfil destacado
                                </div>
                            </label>
                        </div>
                        
                        <div class="plan-option">
                            <input type="radio" name="selected_plan" value="super_vip" id="plan_super_vip">
                            <label for="plan_super_vip" class="plan-card">
                                <div class="plan-name" style="color: #ff0844;">SUPER VIP</div>
                                <div class="plan-features">
                                    8 fotos en galería<br>
                                    2 videos de presentación<br>
                                    GIF en foto principal<br>
                                    Máxima visibilidad
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Seleção de Usuário -->
                <div class="form-group">
                    <label for="user_id">
                        <i class="fas fa-user"></i>
                        Usuario *
                    </label>
                    <select id="user_id" name="user_id" required>
                        <option value="">Seleccionar usuario</option>
                        <?php foreach ($users as $user): ?>
                        <option value="<?= $user['id'] ?>">
                            <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Dados do Perfil -->
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i>
                            Nombre Artístico *
                        </label>
                        <input type="text" id="name" name="name" required placeholder="Nombre profesional">
                    </div>
                    
                    <div class="form-group">
                        <label for="age">
                            <i class="fas fa-birthday-cake"></i>
                            Edad
                        </label>
                        <input type="number" id="age" name="age" min="18" max="99" placeholder="Edad">
                    </div>
                    
                    <div class="form-group">
                        <label for="type">
                            <i class="fas fa-user-tag"></i>
                            Tipo *
                        </label>
                        <select id="type" name="type" required>
                            <option value="chica">Chica</option>
                            <option value="chico">Chico</option>
                            <option value="trans">Trans</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="city_id">
                            <i class="fas fa-city"></i>
                            Ciudad
                        </label>
                        <select id="city_id" name="city_id">
                            <option value="">Seleccionar ciudad</option>
                            <?php 
                            if ($cities && $cities->num_rows > 0) {
                                $cities->data_seek(0); 
                                while ($city = $cities->fetch_assoc()): 
                            ?>
                            <option value="<?= $city['id'] ?>">
                                <?= htmlspecialchars($city['title']) ?>
                            </option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="image_url">
                        <i class="fas fa-image"></i>
                        URL de Foto Principal
                    </label>
                    <input type="url" id="image_url" name="image_url" placeholder="https://...">
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="location">
                            <i class="fas fa-map-marker-alt"></i>
                            Ubicación
                        </label>
                        <input type="text" id="location" name="location" placeholder="Ej: Madrid Centro">
                    </div>
                    
                    <div class="form-group">
                        <label for="zone">
                            <i class="fas fa-map-pin"></i>
                            Área/Barrio
                        </label>
                        <input type="text" id="zone" name="zone" placeholder="Ej: Zona Norte, Centro">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i>
                        Descripción
                    </label>
                    <textarea id="description" name="description" placeholder="Descripción del perfil..."></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="phone">
                            <i class="fab fa-whatsapp"></i>
                            Teléfono/WhatsApp
                        </label>
                        <input type="text" id="phone" name="phone" placeholder="Ej: +34 666 123 456">
                    </div>
                    
                    <div class="form-group">
                        <label for="nationality">
                            <i class="fas fa-flag"></i>
                            Nacionalidad
                        </label>
                        <select id="nationality" name="nationality">
                            <option value="">Seleccionar</option>
                            <option value="es">España</option>
                            <option value="br">Brasil</option>
                            <option value="co">Colombia</option>
                            <option value="ar">Argentina</option>
                            <option value="ve">Venezuela</option>
                            <option value="mx">México</option>
                            <option value="pe">Perú</option>
                            <option value="ec">Ecuador</option>
                            <option value="cl">Chile</option>
                            <option value="uy">Uruguay</option>
                            <option value="py">Paraguay</option>
                            <option value="bo">Bolivia</option>
                        </select>
                    </div>
                </div>

                <!-- Mapa -->
                <div class="map-section">
                    <h4 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-map-marked-alt"></i>
                        Ubicación en el mapa (Opcional)
                    </h4>
                    <div id="map"></div>
                    <div class="map-controls">
                        <input type="text" id="map_address" name="map_address" 
                               placeholder="Escriba una dirección para buscar"
                               style="background: var(--glass-bg); border: 2px solid var(--border-color); color: var(--text-primary); padding: 0.75rem; border-radius: 8px;">
                        <button type="button" onclick="searchAddress()" class="btn btn-secondary">
                            <i class="fas fa-search"></i>
                            Buscar
                        </button>
                    </div>
                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">
                </div>

                <div style="text-align: center; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Crear Escort
                    </button>
                </div>
            </form>
        </div>

        <?php elseif ($action === 'edit' && $selectedEscort): ?>
        <!-- Editar Escort -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <h2 class="card-title">Editar Escort: <?= htmlspecialchars($selectedEscort['name']) ?></h2>
            </div>

            <form method="POST" id="editEscortForm">
                <input type="hidden" name="action" value="update_escort">
                <input type="hidden" id="current_image_url" name="current_image_url" value="<?= htmlspecialchars($selectedEscort['image_url'] ?? '') ?>">
                
                <!-- Info del Plan Actual -->
                <div class="alert alert-success">
                    <i class="fas fa-crown"></i>
                    Plan actual: <strong><?= strtoupper(str_replace('_', ' ', $selectedUser['current_plan'] ?? 'FREE')) ?></strong>
                    <?php if ($selectedUser['plan_expires_at']): ?>
                    • Expira: <?= date('d/m/Y H:i', strtotime($selectedUser['plan_expires_at'])) ?>
                    <?php endif; ?>
                </div>

                <!-- Upload de Imagem Principal -->
                <div class="form-group">
                    <label for="profile_image">
                        <i class="fas fa-image"></i>
                        Foto Principal
                        <?php if (canUseGif($selectedUser['current_plan'])): ?>
                            <span class="plan-badge plan-super-vip" style="margin-left: 0.5rem; font-size: 0.7rem;">
                                <i class="fas fa-crown"></i>
                                GIF Permitido
                            </span>
                        <?php endif; ?>
                    </label>
                    
                    <div class="image-upload-container">
                        <!-- Preview da imagem atual -->
                        <?php if (!empty($selectedEscort['image_url'])): ?>
                        <div class="current-image-preview" id="currentImagePreview">
                            <img src="<?= htmlspecialchars($selectedEscort['image_url']) ?>" alt="Imagen actual">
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
                                   accept="<?= canUseGif($selectedUser['current_plan']) ? '.jpg,.jpeg,.png,.gif' : '.jpg,.jpeg,.png' ?>" 
                                   multiple>
                            <label for="profile_image" class="btn btn-secondary" style="display:inline-block;margin-top:6px;">
                                Seleccionar foto
                            </label>
                            <button type="button" onclick="uploadProfileImageAndSubmit()" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Actualizar foto principal 
                            </button>
                        </div>
                        
                        <small style="color: var(--text-secondary); margin-top: 0.5rem; display: block;">
                            Formatos aceptados: JPG, JPEG, PNG<?= canUseGif($selectedUser['current_plan']) ? ', GIF' : '' ?>. 
                            Tamaño máximo: 5MB
                            <?php if (canUseGif($selectedUser['current_plan'])): ?>
                            <br><strong style="color: #ff6b6b;">Super VIP:</strong> ¡GIF animados permitidos!
                            <?php endif; ?>
                        </small>
                    </div>
                </div>

                <!-- Dados do Perfil -->
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">
                            <i class="fas fa-user"></i>
                            Nombre Artístico *
                        </label>
                        <input type="text" id="name" name="name" required 
                               value="<?= htmlspecialchars($selectedEscort['name']) ?>" 
                               placeholder="Nombre profesional">
                    </div>
                    
                    <div class="form-group">
                        <label for="age">
                            <i class="fas fa-birthday-cake"></i>
                            Edad
                        </label>
                        <input type="number" id="age" name="age" min="18" max="99" 
                               value="<?= $selectedEscort['age'] ?? '' ?>" placeholder="Edad">
                    </div>
                    
                    <div class="form-group">
                        <label for="type">
                            <i class="fas fa-user-tag"></i>
                            Tipo *
                        </label>
                        <select id="type" name="type" required>
                            <option value="chica" <?= $selectedEscort['type'] === 'chica' ? 'selected' : '' ?>>Chica</option>
                            <option value="chico" <?= $selectedEscort['type'] === 'chico' ? 'selected' : '' ?>>Chico</option>
                            <option value="trans" <?= $selectedEscort['type'] === 'trans' ? 'selected' : '' ?>>Trans</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="city_id">
                            <i class="fas fa-city"></i>
                            Ciudad
                        </label>
                        <select id="city_id" name="city_id">
                            <option value="">Seleccionar ciudad</option>
                            <?php 
                            if ($cities && $cities->num_rows > 0) {
                                $cities->data_seek(0); 
                                while ($city = $cities->fetch_assoc()): 
                            ?>
                            <option value="<?= $city['id'] ?>" <?= $selectedEscort['city_id'] == $city['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($city['title']) ?>
                            </option>
                            <?php endwhile; } ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="location">
                            <i class="fas fa-map-marker-alt"></i>
                            Ubicación
                        </label>
                        <input type="text" id="location" name="location" 
                               value="<?= htmlspecialchars($selectedEscort['location'] ?? '') ?>" 
                               placeholder="Ej: Madrid Centro">
                    </div>
                    
                    <div class="form-group">
                        <label for="zone">
                            <i class="fas fa-map-pin"></i>
                            Área/Barrio
                        </label>
                        <input type="text" id="zone" name="zone" 
                               value="<?= htmlspecialchars($selectedEscort['zone'] ?? '') ?>" 
                               placeholder="Ej: Zona Norte, Centro">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i>
                        Descripción
                    </label>
                    <textarea id="description" name="description" placeholder="Descripción del perfil..."><?= htmlspecialchars($selectedEscort['description'] ?? '') ?></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="phone">
                            <i class="fab fa-whatsapp"></i>
                            Teléfono/WhatsApp
                        </label>
                        <input type="text" id="phone" name="phone" 
                               value="<?= htmlspecialchars($selectedEscort['phone'] ?? '') ?>" 
                               placeholder="Ej: +34 666 123 456">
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
                            <option value="<?= $code ?>" <?= $selectedEscort['nationality'] === $code ? 'selected' : '' ?>>
                                <?= $name ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Estado y Aprobación -->
                <div class="form-grid">
                    <div class="form-group">
                        <label for="status">
                            <i class="fas fa-check-circle"></i>
                            Estado
                        </label>
                        <select id="status" name="status">
                            <option value="draft" <?= $selectedEscort['status'] === 'draft' ? 'selected' : '' ?>>Borrador</option>
                            <option value="pending" <?= $selectedEscort['status'] === 'pending' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="approved" <?= $selectedEscort['status'] === 'approved' ? 'selected' : '' ?>>Aprobada</option>
                            <option value="rejected" <?= $selectedEscort['status'] === 'rejected' ? 'selected' : '' ?>>Rechazada</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="approval_notes">
                            <i class="fas fa-sticky-note"></i>
                            Notas de Aprobación
                        </label>
                        <textarea id="approval_notes" name="approval_notes" 
                                  placeholder="Notas internas..."><?= htmlspecialchars($selectedEscort['approval_notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- NOVA: Seção de Vídeo de Apresentação -->
                <div class="video-section">
                    <?php
                    $videoLimit = getVideoLimit($selectedUser['current_plan']);
                    $currentVideoCount = 0;
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_presentation_videos WHERE escort_id = ? AND is_active = 1");
                    $stmt->bind_param("i", $selectedEscort['id']);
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
                            <strong>Plan <?= strtoupper(str_replace('_', ' ', $selectedUser['current_plan'])) ?>:</strong> 
                            Puedes añadir hasta <?= $videoLimit ?> vídeo<?= $videoLimit > 1 ? 's' : '' ?> MP4/MOV.
                            <br><strong>Duración máxima:</strong> 15 segundos | <strong>Tamaño máximo:</strong> 50MB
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
                        Has llegado al límite de <?= $videoLimit ?> vídeo<?= $videoLimit > 1 ? 's' : '' ?> para este plan. 
                    </div>
                    <?php endif; ?>
                    
                    <?php elseif ($selectedUser['current_plan'] === 'top'): ?>
                    <!-- Aviso de upgrade para TOP -->
                    <div style="background: linear-gradient(135deg, #ff6b6b, #feca57); border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; color: white; text-align: center;">
                        <h4><i class="fas fa-video-slash"></i> Actualización requerida</h4>
                        <p>Los usuarios TOP no pueden subir videos. ¡Sube a VIP o Super VIP para desbloquear esta función!</p>
                    </div>
                    <?php else: ?>
                    <div class="limit-info">
                        <i class="fas fa-lock"></i>
                        <div>
                            <strong>Plan GRATIS:</strong> Para agregar videos, debe actualizar a VIP o Super VIP.
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Lista dos vídeos atuais -->
                    <div class="video-grid" id="videoGrid">
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM escort_presentation_videos WHERE escort_id = ? AND is_active = 1 ORDER BY created_at DESC");
                        $stmt->bind_param("i", $selectedEscort['id']);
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
                        <div style="width: 100%; height: 8px; background: rgba(255, 255, 255, 0.1); border-radius: 4px; overflow: hidden; margin-bottom: 0.5rem;">
                            <div id="videoProgressFill" style="height: 100%; background: var(--success-gradient); width: 0%; transition: width 0.3s ease; border-radius: 4px;"></div>
                        </div>
                        <div id="videoProgressText" style="text-align: center; font-size: 0.9rem; color: var(--text-secondary);">Subiendo vídeo...</div>
                    </div>
                </div>

                <!-- Seção da Galeria -->
                <div class="gallery-section">
                    <?php
                    $galleryLimit = getGalleryLimit($selectedUser['current_plan']);
                    $currentCount = 0;
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_gallery WHERE escort_id = ?");
                    $stmt->bind_param("i", $selectedEscort['id']);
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
                            <strong>Plan <?= strtoupper(str_replace('_', ' ', $selectedUser['current_plan'])) ?>:</strong> 
                            Puedes añadir hasta <?= $galleryLimit ?> fotos en la galeria.
                        </div>
                    </div>
                    
                    <!-- Upload para galeria -->
                    <div class="gallery-upload">
                        <input type="file" id="gallery_image" accept=".jpg,.jpeg,.png" multiple>
                        <label for="gallery_image" class="btn btn-secondary" style="display:inline-block;margin-top:6px;">
                            Seleccionar foto
                        </label>
                        <button type="button" onclick="uploadGalleryImage()" class="btn btn-primary" 
                                <?= $currentCount >= $galleryLimit ? 'disabled' : '' ?>>
                            <i class="fas fa-plus"></i>
                            Agregar fotos a la galería
                            <?= $currentCount >= $galleryLimit ? '(Limite atingido)' : '' ?>
                        </button>
                    </div>
                    
                    <?php if ($currentCount >= $galleryLimit): ?>
                    <div style="background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); border-radius: 8px; padding: 1rem; margin-top: 1rem; color: #ffc107;">
                        <i class="fas fa-info-circle"></i>
                        Has llegado al límite de <?= $galleryLimit ?> fotos de este plan.
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="limit-info">
                        <i class="fas fa-lock"></i>
                        <div>
                            <strong>Plano FREE:</strong> Para agregar fotos a la galería, debe actualizar a TOP, VIP o Super VIP.
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Lista da galeria atual -->
                    <div class="gallery-grid" id="galleryGrid">
                        <?php
                        $stmt = $conn->prepare("SELECT * FROM escort_gallery WHERE escort_id = ? ORDER BY image_order ASC, id ASC");
                        $stmt->bind_param("i", $selectedEscort['id']);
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

                <!-- Mapa -->
                <div class="map-section">
                    <h4 style="margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-map-marked-alt"></i>
                        Ubicación en el mapa (Opcional)
                    </h4>
                    <div id="map"></div>
                    <div class="map-controls">
                        <input type="text" id="map_address" name="map_address" 
                               value="<?= htmlspecialchars($selectedEscort['map_address'] ?? '') ?>"
                               placeholder="Digite um endereço para buscar"
                               style="background: var(--glass-bg); border: 2px solid var(--border-color); color: var(--text-primary); padding: 0.75rem; border-radius: 8px;">
                        <button type="button" onclick="searchAddress()" class="btn btn-secondary">
                            <i class="fas fa-search"></i>
                            Buscar
                        </button>
                    </div>
                    <input type="hidden" id="latitude" name="latitude" value="<?= $selectedEscort['latitude'] ?? '' ?>">
                    <input type="hidden" id="longitude" name="longitude" value="<?= $selectedEscort['longitude'] ?? '' ?>">
                </div>

                <div style="text-align: center; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Actualizar Escort
                    </button>
                    
                    <a href="?action=list" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Volver a Lista
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <script>
        let map;
        let marker;

        // Inicializar mapa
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
                .catch(error => console.log('Error de geocodificación inversa:', error));
        }

        function searchAddress() {
            const address = document.getElementById('map_address').value;
            if (!address) {
                showNotification('Introduzca una dirección para buscar', 'error');
                return;
            }

            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando...';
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
                        showNotification('Dirección no encontrada. Sea más específico.', 'error');
                    }
                })
                .catch(error => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                    showNotification('Error al buscar la dirección. Inténtalo de nuevo.', 'error');
                });
        }

        // UPLOAD FUNCTIONS - Same logic as dashboard.php

        // Remover imagem atual do perfil
        function removeCurrentImage() {
            const currentImagePreview = document.getElementById('currentImagePreview');
            const currentImageUrlInput = document.getElementById('current_image_url');
            
            if (currentImagePreview) currentImagePreview.style.display = 'none';
            if (currentImageUrlInput) currentImageUrlInput.value = '';
            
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
            
            const escortId = <?= $selectedEscort['id'] ?? 'null' ?>;
            if (!escortId) {
                showNotification('Error: ID de acompañante no encontrada', 'error');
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
                    showNotification('Imagen agregada a la galería!', 'success');
                } else {
                    showNotification('Error al subir: ' + data.error, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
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
                console.error('Error:', error);
                showNotification('Error al eliminar la imagen', 'error');
            });
        }

        // Upload de vídeo de apresentação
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

            const escortId = <?= $selectedEscort['id'] ?? 'null' ?>;
            if (!escortId) {
                showNotification('ID de acompañante no encontrada.', 'error');
                return;
            }

            // Verificar limite atual antes do upload
            const currentVideoCount = document.querySelectorAll('.video-item').length;
            const videoLimit = <?= getVideoLimit($selectedUser['current_plan'] ?? 'free') ?>;
            
            if (currentVideoCount >= videoLimit) {
                showNotification(`Ya has llegado al límite de ${videoLimit} vídeo(s) para este plan.`, 'error');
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

            // Usar XMLHttpRequest para melhor controle do upload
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

        // Função addVideoToGrid atualizada para múltiplos vídeos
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

        // Função updateVideoLimitsUI melhorada
        function updateVideoLimitsUI() {
            const currentVideoCount = document.querySelectorAll('.video-item').length;
            const videoLimit = <?= getVideoLimit($selectedUser['current_plan'] ?? 'free') ?>;
            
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
                    Has llegado al límite de ${videoLimit} vídeo${videoLimit > 1 ? 's' : ''} para este plan.
                `;
                limitWarning.style.display = 'block';
            } else if (limitWarning) {
                limitWarning.style.display = 'none';
            }
        }

        // Função removePresentationVideo atualizada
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
                console.error('Error:', error);
                if (removeBtn) {
                    removeBtn.disabled = false;
                    removeBtn.innerHTML = originalHtml;
                }
                showNotification('Error al eliminar el vídeo', 'error');
            });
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

        // Upload da imagem do perfil e envio do formulário
        function uploadProfileImageAndSubmit() {
            const escortForm = document.getElementById('editEscortForm');
            const fileInput = document.getElementById('profile_image');
            const submitBtn = document.querySelector('#editEscortForm button[type="submit"]');
            
            if (!fileInput || fileInput.files.length === 0) {
                if (escortForm) escortForm.submit();
                return;
            }
            
            const file = fileInput.files[0];
            const escortId = <?= $selectedEscort['id'] ?? 'null' ?>;
            
            // UI loading
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-upload"></i> Enviando imagen...';
                submitBtn.disabled = true;
            }
            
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
                    
                    showNotification('¡Imagen subida exitosamente!', 'success');
                    
                    // Agora envia o formulário principal
                    setTimeout(() => {
                        if (escortForm) escortForm.submit();
                    }, 1000);
                } else {
                    showNotification('Error al enviar la imagen: ' + (data && data.error ? data.error : 'desconocido'), 'error');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-save"></i> Actualizar Escort';
                        submitBtn.disabled = false;
                    }
                }
            })
            .catch(err => {
                console.error(err);
                showNotification('Error de conexión durante upload', 'error');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-save"></i> Actualizar Escort';
                    submitBtn.disabled = false;
                }
            });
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

        // Setup do formulário para upload de imagem principal
        function setupFormSubmission() {
            const editForm = document.getElementById('editEscortForm');
            if (!editForm) return;
            
            editForm.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                const fileInput = document.getElementById('profile_image');
                
                // Se tem arquivo para upload, fazer upload primeiro
                if (fileInput && fileInput.files.length > 0) {
                    e.preventDefault();
                    uploadProfileImageAndSubmit();
                    return;
                }
                
                // Loading state normal
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
                    submitBtn.disabled = true;
                }
            });
        }

        // Validação de formulários
        function setupFormValidation() {
            const createForm = document.getElementById('createEscortForm');
            if (createForm) {
                createForm.addEventListener('submit', function(e) {
                    const selectedPlan = document.querySelector('input[name="selected_plan"]:checked');
                    const selectedUser = document.getElementById('user_id').value;
                    const name = document.getElementById('name').value.trim();
                    
                    if (!selectedPlan) {
                        e.preventDefault();
                        showNotification('Selecciona un plan antes de continuar', 'error');
                        return;
                    }
                    
                    if (!selectedUser) {
                        e.preventDefault();
                        showNotification('Selecciona un usuario válido', 'error');
                        return;
                    }
                    
                    if (!name) {
                        e.preventDefault();
                        showNotification('El nombre artístico es obligatorio', 'error');
                        return;
                    }
                    
                    // Loading state
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';
                        submitBtn.disabled = true;
                    }
                });
            }
        }

        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Inicializar quando a página carregar
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Admin Escorts - Sistema de Upload Completo com Vídeos carregado');
            
            // Inicializar mapa
            if (document.getElementById('map')) {
                setTimeout(() => {
                    initMap();
                }, 100);
            }
            
            // Configurar upload de mídia
            setupFormSubmission();
            setupFormValidation();
            
            // Atualizar UI inicial se estiver editando
            <?php if ($action === 'edit' && $selectedEscort): ?>
            setTimeout(() => {
                updateVideoLimitsUI();
            }, 500);
            <?php endif; ?>
            
            console.log('Sistema Admin Escorts inicializado');
        });
        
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