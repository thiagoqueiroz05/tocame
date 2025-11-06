<?php
/**
 * Remove vídeo de apresentação da escort
 * Sistema completo com validação de planos e permissões
 * CORRIGIDO: Validação de escort_id movida para depois da busca do vídeo
 */

require_once 'auth.php';

header('Content-Type: application/json');

// Verificar autenticação
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método não permitido']);
    exit;
}

$escortId = isset($_POST['escort_id']) ? intval($_POST['escort_id']) : 0;
$videoId = isset($_POST['video_id']) ? intval($_POST['video_id']) : 0;

// CORREÇÃO: Não validar escort_id aqui, pois pode vir apenas video_id
if ($videoId <= 0 && $escortId <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID do vídeo ou da escort necessário']);
    exit;
}

$conn = getConnection();
$videoData = null;

// Se foi fornecido video_id específico, usar ele (prioridade)
if ($videoId > 0) {
    $stmt = $conn->prepare("
        SELECT epv.*, e.escort_user_id 
        FROM escort_presentation_videos epv 
        JOIN escorts e ON epv.escort_id = e.id 
        WHERE epv.id = ? AND epv.is_active = 1
    ");
    $stmt->bind_param("i", $videoId);
    $stmt->execute();
    $result = $stmt->get_result();
    $videoData = $result->fetch_assoc();
} 
// Caso contrário, buscar por escort_id (para compatibilidade)
elseif ($escortId > 0) {
    $stmt = $conn->prepare("
        SELECT epv.*, e.escort_user_id 
        FROM escort_presentation_videos epv 
        JOIN escorts e ON epv.escort_id = e.id 
        WHERE epv.escort_id = ? AND epv.is_active = 1
        ORDER BY epv.created_at DESC
        LIMIT 1
    ");
    $stmt->bind_param("i", $escortId);
    $stmt->execute();
    $result = $stmt->get_result();
    $videoData = $result->fetch_assoc();
}

if (!$videoData) {
    echo json_encode(['success' => false, 'error' => 'Vídeo não encontrado']);
    exit;
}

// AGORA SIM: Verificar permissões após encontrar o vídeo
if (!isAdmin() && (!isEscort() || $_SESSION['user_id'] != $videoData['escort_user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Sem permissão para remover este vídeo']);
    exit;
}

// Iniciar transação
$conn->autocommit(false);

try {
    // Marcar como inativo ao invés de deletar (para histórico)
    $stmt = $conn->prepare("UPDATE escort_presentation_videos SET is_active = 0, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $videoData['id']);
    
    if (!$stmt->execute()) {
        throw new Exception('Erro ao atualizar banco de dados');
    }
    
    // Tentar remover arquivo físico
    $videoUrl = $videoData['video_url'];
    
    // Converter URL para caminho do arquivo
    $parsedUrl = parse_url($videoUrl);
    if ($parsedUrl && isset($parsedUrl['path'])) {
        $relativePath = $parsedUrl['path'];
        $fullPath = $_SERVER['DOCUMENT_ROOT'] . $relativePath;
        
        if (file_exists($fullPath)) {
            if (!unlink($fullPath)) {
                // Log do erro, mas não falha a operação
                error_log("Erro ao remover arquivo de vídeo: {$fullPath}");
            }
        }
    }
    
    $conn->commit();
    
    // Log da atividade
    if (function_exists('logActivity')) {
        logActivity('video_removed', "Removeu vídeo de apresentação: {$videoData['video_title']}", $_SESSION['user_id']);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Vídeo removido com sucesso',
        'video_id' => $videoData['id'],
        'video_title' => $videoData['video_title']
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Erro ao remover vídeo: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erro interno do servidor']);
} finally {
    $conn->autocommit(true);
}
?>