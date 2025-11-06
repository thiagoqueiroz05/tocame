<?php
// admin_escort_approvals.php - Painel de aprovações para admin
include 'auth.php';
requireAdmin();

$conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

$success = '';
$error = '';

// Processar ações de aprovação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve_profile':
                $escortId = intval($_POST['escort_id']);
                $stmt = $conn->prepare("
                    UPDATE escorts 
                    SET status = 'approved', is_approved = 1, last_updated_by = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("ii", $_SESSION['user_id'], $escortId);
                
                if ($stmt->execute()) {
                    // Enviar notificação para a escort
                    $stmt2 = $conn->prepare("
                        INSERT INTO escort_notifications (user_id, escort_id, type, title, message)
                        SELECT escort_user_id, id, 'profile_approved', '✅ Perfil Aprovado!', 
                               'Parabéns! Seu perfil foi aprovado e já está disponível no site.'
                        FROM escorts WHERE id = ?
                    ");
                    $stmt2->bind_param("i", $escortId);
                    $stmt2->execute();
                    
                    $success = 'Perfil aprovado com sucesso!';
                    logActivity('escort_approved', "Aprovou perfil ID: $escortId", $_SESSION['user_id']);
                } else {
                    $error = 'Erro ao aprovar perfil.';
                }
                break;
                
            case 'reject_profile':
                $escortId = intval($_POST['escort_id']);
                $reason = trim($_POST['rejection_reason']);
                
                $stmt = $conn->prepare("
                    UPDATE escorts 
                    SET status = 'rejected', is_approved = 0, approval_notes = ?, last_updated_by = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sii", $reason, $_SESSION['user_id'], $escortId);
                
                if ($stmt->execute()) {
                    // Enviar notificação para a escort
                    $stmt2 = $conn->prepare("
                        INSERT INTO escort_notifications (user_id, escort_id, type, title, message)
                        SELECT escort_user_id, id, 'profile_rejected', '❌ Perfil Rejeitado', 
                               CONCAT('Seu perfil foi rejeitado. Motivo: ', ?)
                        FROM escorts WHERE id = ?
                    ");
                    $stmt2->bind_param("si", $reason, $escortId);
                    $stmt2->execute();
                    
                    $success = 'Perfil rejeitado com sucesso!';
                    logActivity('escort_rejected', "Rejeitou perfil ID: $escortId", $_SESSION['user_id']);
                } else {
                    $error = 'Erro ao rejeitar perfil.';
                }
                break;
                
            case 'request_revision':
                $escortId = intval($_POST['escort_id']);
                $notes = trim($_POST['revision_notes']);
                
                $stmt = $conn->prepare("
                    UPDATE escorts 
                    SET status = 'pending', approval_notes = ?, last_updated_by = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sii", $notes, $_SESSION['user_id'], $escortId);
                
                if ($stmt->execute()) {
                    // Enviar notificação para a escort
                    $stmt2 = $conn->prepare("
                        INSERT INTO escort_notifications (user_id, escort_id, type, title, message)
                        SELECT escort_user_id, id, 'profile_revision_requested', '📝 Revisão Solicitada', 
                               CONCAT('Seu perfil precisa de algumas correções. Detalhes: ', ?)
                        FROM escorts WHERE id = ?
                    ");
                    $stmt2->bind_param("si", $notes, $escortId);
                    $stmt2->execute();
                    
                    $success = 'Revisão solicitada com sucesso!';
                    logActivity('escort_revision_requested', "Solicitou revisão do perfil ID: $escortId", $_SESSION['user_id']);
                } else {
                    $error = 'Erro ao solicitar revisão.';
                }
                break;
        }
    }
}

// Buscar perfis pendentes de aprovação
$pendingProfiles = $conn->query("
    SELECT e.*, u.username, u.email, u.created_at as user_registered, c.title as city_name
    FROM escorts e 
    JOIN users u ON e.escort_user_id = u.id 
    LEFT JOIN cities c ON e.city_id = c.id
    WHERE e.status IN ('pending', 'draft')
    ORDER BY e.created_at ASC
");

// Estatísticas de aprovação
$approvalStats = $conn->query("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected,
        COUNT(CASE WHEN status = 'draft' THEN 1 END) as drafts
    FROM escorts
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Aprovações de Escorts | Citas</title>
    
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
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-bg: #0a0a0a;
            --card-bg: linear-gradient(145deg, #1e1e1e, #2a2a2a);
            --glass-bg: rgba(255, 255, 255, 0.05);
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
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .header {
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 1000;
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
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .nav-link {
            color: var(--text-secondary);
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-link:hover,
        .nav-link.active {
            color: white;
            background: var(--primary-gradient);
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            text-align: center;
            border: 1px solid var(--border-color);
        }

        .page-title {
            font-size: 3rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }

        .approval-card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .approval-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .approval-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
        }

        .escort-info h3 {
            font-size: 1.5rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .escort-meta {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: rgba(254, 202, 87, 0.2);
            color: #feca57;
            border: 1px solid rgba(254, 202, 87, 0.3);
        }

        .status-draft {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .escort-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            background: var(--glass-bg);
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .detail-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
            text-transform: uppercase;
            font-weight: 600;
        }

        .detail-value {
            color: var(--text-primary);
            font-weight: 500;
        }

        .approval-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .btn-success {
            background: var(--success-gradient);
            color: white;
        }

        .btn-danger {
            background: var(--danger-gradient);
            color: white;
        }

        .btn-warning {
            background: var(--warning-gradient);
            color: white;
        }

        .btn-secondary {
            background: var(--glass-bg);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            border: 1px solid var(--border-color);
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-group textarea {
            width: 100%;
            padding: 1rem;
            background: var(--glass-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            min-height: 100px;
            resize: vertical;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
            .container {
                padding: 1rem;
            }

            .page-title {
                font-size: 2rem;
            }

            .escort-details {
                grid-template-columns: 1fr;
            }

            .approval-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">
                <i class="fas fa-crown"></i>
                Citas Admin
            </a>
            
            <nav class="nav-links">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="admin_escorts.php" class="nav-link">Escorts</a>
                <a href="admin_escort_approvals.php" class="nav-link active">Aprovações</a>
                <a href="admin_cidades.php" class="nav-link">Cidades</a>
                <a href="?logout=1" class="nav-link">Sair</a>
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

        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-clipboard-check"></i>
                Aprovações de Escorts
            </h1>
            <p style="color: var(--text-secondary); font-size: 1.1rem;">
                Gerencie e aprove perfis de escorts pendentes
            </p>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $approvalStats['total'] ?></div>
                <div class="stat-label">Total de Perfis</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $approvalStats['pending'] ?></div>
                <div class="stat-label">Pendentes</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $approvalStats['approved'] ?></div>
                <div class="stat-label">Aprovados</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $approvalStats['rejected'] ?></div>
                <div class="stat-label">Rejeitados</div>
            </div>
        </div>

        <!-- Pending Approvals -->
        <h2 style="font-size: 1.8rem; margin-bottom: 1.5rem; color: var(--text-primary);">
            <i class="fas fa-hourglass-half"></i>
            Perfis Pendentes de Aprovação (<?= $pendingProfiles->num_rows ?>)
        </h2>

        <?php while ($profile = $pendingProfiles->fetch_assoc()): ?>
        <div class="approval-card">
            <div class="approval-header">
                <div class="escort-info">
                    <h3><?= htmlspecialchars($profile['name']) ?></h3>
                    <div class="escort-meta">
                        <i class="fas fa-user"></i> <?= htmlspecialchars($profile['username']) ?>
                        <span style="margin: 0 1rem;">•</span>
                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($profile['email']) ?>
                        <span style="margin: 0 1rem;">•</span>
                        <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($profile['created_at'])) ?>
                    </div>
                </div>
                <div class="status-badge status-<?= $profile['status'] ?>">
                    <?= ucfirst($profile['status']) ?>
                </div>
            </div>

            <div class="escort-details">
                <div class="detail-item">
                    <div class="detail-label">Tipo</div>
                     <div class="detail-value">
                      <?php if ($profile['type'] === 'chica'): ?>
                       <i class="fas fa-venus"></i> Chica
                       <?php elseif ($profile['type'] === 'chico'): ?>
                        <i class="fas fa-mars"></i> Chico
                       <?php else: ?>
                      <i class="fas fa-transgender"></i> Trans
                     <?php endif; ?>
                  </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Idade</div>
                    <div class="detail-value"><?= $profile['age'] ? $profile['age'] . ' anos' : 'Não informado' ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Cidade</div>
                    <div class="detail-value"><?= htmlspecialchars($profile['city_name'] ?? 'Não informado') ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Localização</div>
                    <div class="detail-value"><?= htmlspecialchars($profile['location'] ?: 'Não informado') ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Telefone</div>
                    <div class="detail-value"><?= htmlspecialchars($profile['phone'] ?: 'Não informado') ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Nacionalidade</div>
                    <div class="detail-value"><?= strtoupper($profile['nationality'] ?: 'N/A') ?></div>
                </div>
            </div>

            <?php if ($profile['description']): ?>
            <div style="background: var(--glass-bg); padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; border: 1px solid var(--border-color);">
                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.5rem; text-transform: uppercase; font-weight: 600;">Descrição</div>
                <div style="color: var(--text-primary);"><?= nl2br(htmlspecialchars($profile['description'])) ?></div>
            </div>
            <?php endif; ?>

            <div class="approval-actions">
                <button onclick="approveProfile(<?= $profile['id'] ?>)" class="btn btn-success">
                    <i class="fas fa-check"></i>
                    Aprovar
                </button>
                <button onclick="openRejectModal(<?= $profile['id'] ?>, '<?= htmlspecialchars($profile['name']) ?>')" class="btn btn-danger">
                    <i class="fas fa-times"></i>
                    Rejeitar
                </button>
                <button onclick="openRevisionModal(<?= $profile['id'] ?>, '<?= htmlspecialchars($profile['name']) ?>')" class="btn btn-warning">
                    <i class="fas fa-edit"></i>
                    Solicitar Revisão
                </button>
                <a href="perfil.php?id=<?= $profile['id'] ?>" target="_blank" class="btn btn-secondary">
                    <i class="fas fa-eye"></i>
                    Visualizar
                </a>
            </div>
        </div>
        <?php endwhile; ?>

        <?php if ($pendingProfiles->num_rows === 0): ?>
        <div style="text-align: center; padding: 4rem; color: var(--text-secondary);">
            <div style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <h3 style="margin-bottom: 0.5rem;">Nenhum perfil pendente</h3>
            <p>Todas as escorts estão com status atualizado!</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-title">
                <i class="fas fa-times-circle" style="color: #fa709a;"></i>
                Rejeitar Perfil
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reject_profile">
                <input type="hidden" name="escort_id" id="rejectEscortId">
                
                <p style="margin-bottom: 1.5rem; color: var(--text-secondary);">
                    Tem certeza que deseja rejeitar o perfil de <strong id="rejectEscortName"></strong>?
                </p>

                <div class="form-group">
                    <label for="rejection_reason">Motivo da Rejeição *</label>
                    <textarea id="rejection_reason" name="rejection_reason" required 
                              placeholder="Explique o motivo da rejeição para que a escort possa corrigir..."></textarea>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" onclick="closeModal('rejectModal')" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i>
                        Rejeitar Perfil
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Revision Modal -->
    <div id="revisionModal" class="modal">
        <div class="modal-content">
            <div class="modal-title">
                <i class="fas fa-edit" style="color: #43e97b;"></i>
                Solicitar Revisão
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="request_revision">
                <input type="hidden" name="escort_id" id="revisionEscortId">
                
                <p style="margin-bottom: 1.5rem; color: var(--text-secondary);">
                    Solicitar revisão do perfil de <strong id="revisionEscortName"></strong>
                </p>

                <div class="form-group">
                    <label for="revision_notes">Observações para Revisão *</label>
                    <textarea id="revision_notes" name="revision_notes" required 
                              placeholder="Especifique o que precisa ser revisado ou melhorado no perfil..."></textarea>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" onclick="closeModal('revisionModal')" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-edit"></i>
                        Solicitar Revisão
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function approveProfile(escortId) {
            if (confirm('Tem certeza que deseja aprovar este perfil?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="approve_profile">
                    <input type="hidden" name="escort_id" value="${escortId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function openRejectModal(escortId, escortName) {
            document.getElementById('rejectEscortId').value = escortId;
            document.getElementById('rejectEscortName').textContent = escortName;
            document.getElementById('rejectModal').style.display = 'flex';
        }

        function openRevisionModal(escortId, escortName) {
            document.getElementById('revisionEscortId').value = escortId;
            document.getElementById('revisionEscortName').textContent = escortName;
            document.getElementById('revisionModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modals when clicking outside
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                }
            });
        });

        // ESC key to close modals
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.style.display = 'none';
                });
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

        // Animate approval cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.approval-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Form submission loading states
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>