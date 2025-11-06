<?php
/**
 * Remove imagem da galeria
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

$galleryId = isset($_POST['gallery_id']) ? intval($_POST['gallery_id']) : 0;

if ($galleryId <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID inválido']);
    exit;
}

$conn = getConnection();

// Buscar informações da imagem
$stmt = $conn->prepare("
    SELECT eg.*, e.escort_user_id 
    FROM escort_gallery eg 
    JOIN escorts e ON eg.escort_id = e.id 
    WHERE eg.id = ?
");
$stmt->bind_param("i", $galleryId);
$stmt->execute();
$result = $stmt->get_result();
$galleryImage = $result->fetch_assoc();

if (!$galleryImage) {
    echo json_encode(['success' => false, 'error' => 'Imagem não encontrada']);
    exit;
}

// Verificar permissões
if (!isAdmin() && (!isEscort() || $_SESSION['user_id'] != $galleryImage['escort_user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Sem permissão para remover esta imagem']);
    exit;
}

// Remover do banco de dados
$stmt = $conn->prepare("DELETE FROM escort_gallery WHERE id = ?");
$stmt->bind_param("i", $galleryId);

if ($stmt->execute()) {
    // Remover arquivo físico
    $imageUrl = $galleryImage['image_url'];
    
    // Converter URL para caminho do arquivo
    $parsedUrl = parse_url($imageUrl);
    $relativePath = $parsedUrl['path'];
    $fullPath = $_SERVER['DOCUMENT_ROOT'] . $relativePath;
    
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
    
    echo json_encode(['success' => true, 'message' => 'Imagem removida com sucesso']);
} else {
    echo json_encode(['success' => false, 'error' => 'Erro ao remover do banco de dados']);
}
?>