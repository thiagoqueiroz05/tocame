<?php
/**
 * Sistema de Upload COMPLETO - CORRIGIDO
 * BUG FIXES:
 * 1. Limite de vídeos Super VIP corrigido (2 vídeos permitidos)
 * 2. Upload mobile corrigido com melhor detecção de arquivos
 */

// Aumentar limites para upload
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '50M');
ini_set('max_execution_time', 300);
ini_set('memory_limit', '256M');

require_once 'auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

function debugLog($message) {
    error_log(date('[Y-m-d H:i:s] ') . "UPLOAD DEBUG: " . $message);
}

debugLog("Upload iniciado - POST data: " . print_r($_POST, true));
debugLog("Files data: " . print_r($_FILES, true));

// Verificar autenticação
if (!isLoggedIn()) {
    debugLog("Usuário não autenticado");
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    debugLog("Método não é POST: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'error' => 'Método não permitido']);
    exit;
}

if (empty($_FILES)) {
    debugLog("Nenhum arquivo recebido");
    echo json_encode(['success' => false, 'error' => 'Nenhum arquivo enviado']);
    exit;
}

// Configurações
$uploadDir = 'uploads/';
$profileDir = $uploadDir . 'profiles/';
$galleryDir = $uploadDir . 'gallery/';
$videoDir = $uploadDir . 'videos/';
$maxImageSize = 5 * 1024 * 1024; // 5MB para imagens
$maxVideoSize = 50 * 1024 * 1024; // 50MB para vídeos
$maxVideoDuration = 15; // 15 segundos

// Tipos permitidos
$allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png'];
$allowedImageExtensions = ['jpg', 'jpeg', 'png'];
$allowedGifTypes = ['image/gif'];
$allowedGifExtensions = ['gif'];
$allowedVideoTypes = ['video/mp4', 'video/quicktime'];
$allowedVideoExtensions = ['mp4', 'mov'];

// Criar diretórios se não existirem
foreach ([$uploadDir, $profileDir, $galleryDir, $videoDir] as $dir) {
    if (!file_exists($dir)) {
        if (!mkdir($dir, 0755, true)) {
            debugLog("Erro ao criar diretório: " . $dir);
            echo json_encode(['success' => false, 'error' => 'Erro ao criar diretório']);
            exit;
        }
    }
    
    if (!is_writable($dir)) {
        debugLog("Diretório não tem permissão de escrita: " . $dir);
        echo json_encode(['success' => false, 'error' => 'Sem permissão de escrita']);
        exit;
    }
}

function getUserPlan($userId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT current_plan, plan_expires_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) return 'free';
    
    $currentPlan = $result['current_plan'] ?? 'free';
    $planExpires = $result['plan_expires_at'] ?? null;
    
    if ($planExpires && strtotime($planExpires) <= time()) {
        return 'free';
    }
    
    return $currentPlan;
}

function getGalleryPhotoLimit($plan) {
    switch ($plan) {
        case 'super_vip':
            return 8;
        case 'vip':
            return 6;
        case 'top':
            return 4;
        default:
            return 0;
    }
}

// CORREÇÃO 1: Função de limite de vídeos corrigida
function getVideoLimit($plan) {
    switch ($plan) {
        case 'super_vip':
            return 2; // Super VIP pode ter 2 vídeos
        case 'vip':
            return 1; // VIP pode ter 1 vídeo
        case 'top':
            return 0; // TOP não pode ter vídeos
        default:
            return 0;
    }
}

function canUseGif($plan) {
    return $plan === 'super_vip';
}

function canUploadVideos($plan) {
    return in_array($plan, ['super_vip', 'vip']);
}

function getCurrentGalleryCount($escortId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_gallery WHERE escort_id = ?");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'] ?? 0;
}

// CORREÇÃO 2: Função de contagem de vídeos corrigida
function getCurrentVideoCount($escortId) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM escort_presentation_videos WHERE escort_id = ? AND is_active = 1");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $count = $result['count'] ?? 0;
    
    debugLog("Contagem atual de vídeos para escort {$escortId}: {$count}");
    return $count;
}

function getVideoDuration($filePath) {
    debugLog("Verificando duração do vídeo: " . $filePath);
    
    // Método 1: Tentar usar ffprobe
    if (function_exists('shell_exec')) {
        $command = "ffprobe -v error -show_entries format=duration -of csv=p=0 " . escapeshellarg($filePath) . " 2>/dev/null";
        $duration = shell_exec($command);
        if ($duration && is_numeric(trim($duration))) {
            $result = (int)round(floatval(trim($duration)));
            debugLog("Duração detectada via ffprobe: " . $result . "s");
            return $result;
        }
    }
    
    // Método 2: Usar getID3 se disponível
    if (class_exists('getID3')) {
        try {
            $getID3 = new getID3();
            $fileInfo = $getID3->analyze($filePath);
            if (isset($fileInfo['playtime_seconds'])) {
                $result = (int)round($fileInfo['playtime_seconds']);
                debugLog("Duração detectada via getID3: " . $result . "s");
                return $result;
            }
        } catch (Exception $e) {
            debugLog("Erro no getID3: " . $e->getMessage());
        }
    }
    
    debugLog("Não foi possível detectar duração, assumindo 10s");
    return 10;
}

function optimizeImage($imagePath, $imageType) {
    $maxWidth = 1200;
    $maxHeight = 1600;
    $quality = 85;
    
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($imagePath);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($imagePath);
            break;
        default:
            return false;
    }
    
    if (!$image) return false;
    
    $width = imagesx($image);
    $height = imagesy($image);
    
    if ($width > $maxWidth || $height > $maxHeight) {
        $ratio = min($maxWidth / $width, $maxHeight / $height);
        $newWidth = round($width * $ratio);
        $newHeight = round($height * $ratio);
        
        $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
        
        if ($imageType == IMAGETYPE_PNG) {
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);
        }
        
        imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                imagejpeg($resizedImage, $imagePath, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($resizedImage, $imagePath, 9);
                break;
        }
        
        imagedestroy($resizedImage);
    }
    
    imagedestroy($image);
    return true;
}

function uploadMedia($file, $type = 'profile', $escortId = null) {
    global $profileDir, $galleryDir, $videoDir, $maxImageSize, $maxVideoSize, $maxVideoDuration;
    global $allowedImageTypes, $allowedImageExtensions, $allowedVideoTypes, $allowedVideoExtensions;
    global $allowedGifTypes, $allowedGifExtensions;
    
    $userId = $_SESSION['user_id'];
    $userPlan = getUserPlan($userId);
    
    debugLog("Upload type: {$type}, User plan: {$userPlan}, Escort ID: {$escortId}");
    
    // Verificar erro do upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Arquivo muito grande (limite do servidor)',
            UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande (limite do formulário)',
            UPLOAD_ERR_PARTIAL => 'Upload incompleto',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo selecionado',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado',
            UPLOAD_ERR_CANT_WRITE => 'Erro de escrita no servidor'
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Erro desconhecido'];
    }
    
    if (!file_exists($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Arquivo temporário não encontrado'];
    }
    
    // Determinar se é imagem ou vídeo
    $isVideo = in_array($file['type'], $allowedVideoTypes);
    $isImage = in_array($file['type'], $allowedImageTypes);
    $isGif = in_array($file['type'], $allowedGifTypes);
    
    debugLog("Arquivo - Tipo: {$file['type']}, É vídeo: " . ($isVideo ? 'sim' : 'não') . ", É imagem: " . ($isImage ? 'sim' : 'não') . ", É GIF: " . ($isGif ? 'sim' : 'não'));
    
    // VALIDAÇÕES PARA VÍDEOS - CORREÇÃO 3: Lógica de limite corrigida
    if ($type === 'video') {
        if (!$isVideo) {
            return ['success' => false, 'error' => 'Apenas vídeos MP4 são permitidos'];
        }
        
        if (!canUploadVideos($userPlan)) {
            $planName = $userPlan === 'top' ? 'TOP' : strtoupper($userPlan);
            return ['success' => false, 'error' => "Usuários {$planName} não podem fazer upload de vídeos. Faça upgrade para VIP ou Super VIP!"];
        }
        
        if (!$escortId) {
            return ['success' => false, 'error' => 'ID da escort necessário para upload de vídeo'];
        }
        
        $videoLimit = getVideoLimit($userPlan);
        $currentVideoCount = getCurrentVideoCount($escortId);
        
        debugLog("Verificação de limite - Plano: {$userPlan}, Limite: {$videoLimit}, Atual: {$currentVideoCount}");
        
        // CORREÇÃO: Permitir upload se ainda não atingiu o limite
        if ($currentVideoCount >= $videoLimit) {
            return ['success' => false, 'error' => "Limite de {$videoLimit} vídeo(s) atingido para o plano {$userPlan}. Você já tem {$currentVideoCount} vídeos."];
        }
        
        if ($file['size'] > $maxVideoSize) {
            return ['success' => false, 'error' => 'Vídeo muito grande. Máximo 50MB'];
        }
        
        $duration = getVideoDuration($file['tmp_name']);
        if ($duration > $maxVideoDuration) {
            return ['success' => false, 'error' => "Vídeo muito longo. Máximo {$maxVideoDuration} segundos"];
        }
    }
    
    // VALIDAÇÕES PARA IMAGENS
    elseif ($isImage || $isGif) {
        if ($file['size'] > $maxImageSize) {
            return ['success' => false, 'error' => 'Imagem muito grande. Máximo 5MB'];
        }
        
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = array_merge($allowedImageExtensions, $allowedGifExtensions);
        
        if (!in_array($fileExtension, $allowedExts)) {
            return ['success' => false, 'error' => 'Extensão não permitida'];
        }
        
        // Verificar se é imagem válida (exceto GIFs)
        if (!$isGif) {
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                return ['success' => false, 'error' => 'Arquivo não é uma imagem válida'];
            }
        }
        
        // Verificar permissões específicas
        if ($type === 'profile' && $isGif && !canUseGif($userPlan)) {
            return ['success' => false, 'error' => 'Apenas usuários Super VIP podem usar GIF na foto principal'];
        }
        
        if ($type === 'gallery') {
            if (!$escortId) {
                return ['success' => false, 'error' => 'ID da escort necessário para galeria'];
            }
            
            $galleryLimit = getGalleryPhotoLimit($userPlan);
            if ($galleryLimit === 0) {
                return ['success' => false, 'error' => 'Seu plano não permite adicionar fotos na galeria. Faça upgrade para TOP, VIP ou Super VIP'];
            }
            
            $currentCount = getCurrentGalleryCount($escortId);
            if ($currentCount >= $galleryLimit) {
                return ['success' => false, 'error' => "Limite de {$galleryLimit} fotos atingido para o plano {$userPlan}"];
            }
        }
    }
    
    // Tipo não suportado
    else {
        return ['success' => false, 'error' => 'Tipo de arquivo não suportado'];
    }
    
    // Gerar nome único
    $timestamp = time();
    $randomString = bin2hex(random_bytes(8));
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($type === 'video' && $escortId) {
        $fileName = "video_{$escortId}_{$timestamp}_{$randomString}.{$fileExtension}";
        $targetDir = $videoDir;
    } elseif ($type === 'gallery' && $escortId) {
        $fileName = "gallery_{$escortId}_{$timestamp}_{$randomString}.{$fileExtension}";
        $targetDir = $galleryDir;
    } else {
        $fileName = "profile_{$userId}_{$timestamp}_{$randomString}.{$fileExtension}";
        $targetDir = $profileDir;
    }
    
    $targetPath = $targetDir . $fileName;
    
    debugLog("Movendo arquivo para: " . $targetPath);
    
    // Mover arquivo
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        debugLog("Erro ao mover arquivo");
        return ['success' => false, 'error' => 'Erro ao salvar arquivo'];
    }
    
    // Otimizar apenas imagens (não vídeos nem GIFs animados)
    if ($isImage && !$isGif && isset($imageInfo)) {
        optimizeImage($targetPath, $imageInfo[2]);
    }
    
    // Retornar URL relativa
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    $relativePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', realpath($targetPath));
    
    $result = [
        'success' => true,
        'url' => $baseUrl . $relativePath,
        'path' => $targetPath,
        'filename' => $fileName,
        'type' => $isVideo ? 'video' : 'image'
    ];
    
    // Adicionar dados específicos para vídeos
    if ($isVideo && isset($duration)) {
        $result['duration'] = $duration;
        $result['file_size'] = $file['size'];
        $result['video_duration'] = $duration;
    }
    
    debugLog("Upload concluído com sucesso: " . $result['url']);
    return $result;
}

try {
    $uploadType = $_POST['upload_type'] ?? 'profile';
    $escortId = isset($_POST['escort_id']) ? intval($_POST['escort_id']) : null;
    
    debugLog("Upload type: {$uploadType}, Escort ID: {$escortId}");
    
    // CORREÇÃO 4: Melhor detecção de arquivos para mobile
    $file = null;
    if (isset($_FILES['media']) && $_FILES['media']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['media'];
        debugLog("Arquivo detectado via 'media'");
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        debugLog("Arquivo detectado via 'image'");
    } else {
        // Tentar detectar qualquer arquivo enviado (para compatibilidade mobile)
        foreach ($_FILES as $key => $fileData) {
            if ($fileData['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $fileData;
                debugLog("Arquivo detectado via '{$key}'");
                break;
            }
        }
    }
    
    if (!$file) {
        debugLog("Nenhum arquivo encontrado em _FILES");
        echo json_encode(['success' => false, 'error' => 'Arquivo não encontrado']);
        exit;
    }
    
    debugLog("Arquivo recebido: " . $file['name'] . ", Tamanho: " . $file['size'] . ", Tipo: " . $file['type']);
    
    // Verificar permissões
    if (in_array($uploadType, ['gallery', 'video'])) {
        if (!$escortId) {
            echo json_encode(['success' => false, 'error' => 'ID da escort necessário']);
            exit;
        }
        
        if (!isEscort() && !isAdmin()) {
            echo json_encode(['success' => false, 'error' => 'Apenas escorts podem fazer upload']);
            exit;
        }
        
        if (!isAdmin() && !canEditEscort($escortId)) {
            echo json_encode(['success' => false, 'error' => 'Sem permissão para editar este perfil']);
            exit;
        }
    }
    
    $result = uploadMedia($file, $uploadType, $escortId);
    
    // Salvar no banco de dados conforme o tipo
    if ($result['success'] && $escortId) {
        $conn = getConnection();
        
        if ($uploadType === 'gallery') {
            $imageTitle = $_POST['image_title'] ?? '';
            $imageOrder = intval($_POST['image_order'] ?? 0);
            
            $stmt = $conn->prepare("
                INSERT INTO escort_gallery (escort_id, image_url, image_title, image_order) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("issi", $escortId, $result['url'], $imageTitle, $imageOrder);
            
            if (!$stmt->execute()) {
                unlink($result['path']);
                echo json_encode(['success' => false, 'error' => 'Erro ao salvar no banco de dados']);
                exit;
            }
            
            $result['gallery_id'] = $conn->insert_id;
            
        } elseif ($uploadType === 'video') {
            $videoTitle = $_POST['video_title'] ?? 'Vídeo de Apresentação';
            $duration = $result['duration'] ?? 0;
            $fileSize = $result['file_size'] ?? 0;

            // Verificar se tabela existe
            $tableCheck = $conn->query("SHOW TABLES LIKE 'escort_presentation_videos'");
            if (!$tableCheck || $tableCheck->num_rows === 0) {
                debugLog("Tabela escort_presentation_videos não existe");
                echo json_encode(['success' => false, 'error' => 'Tabela de vídeos não encontrada']);
                exit;
            }

            // CORREÇÃO 5: Sempre inserir novo vídeo ao invés de atualizar
            // Permitir múltiplos vídeos até o limite do plano
            $stmt = $conn->prepare("
                INSERT INTO escort_presentation_videos (escort_id, video_url, video_title, video_duration, file_size)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issii", $escortId, $result['url'], $videoTitle, $duration, $fileSize);

            if (!$stmt->execute()) {
                debugLog("Erro ao salvar vídeo no banco: " . $stmt->error);
                unlink($result['path']);
                echo json_encode(['success' => false, 'error' => 'Erro ao salvar vídeo no banco de dados']);
                exit;
            }

            $result['video_id'] = $conn->insert_id;
            $result['video_title'] = $videoTitle;
            debugLog("Vídeo salvo no banco com sucesso. ID: " . $result['video_id']);
        }
    }
    
    debugLog("Upload completo com sucesso");
    echo json_encode($result);
    
} catch (Exception $e) {
    debugLog("Exceção capturada: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erro interno: ' . $e->getMessage()]);
} catch (Error $e) {
    debugLog("Erro fatal capturado: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erro fatal: ' . $e->getMessage()]);
}
?>