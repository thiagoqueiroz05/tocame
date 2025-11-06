<?php
$conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");

$slug = $_GET['slug'] ?? '';
$type = $_GET['type'] ?? 'chica';
$search = $_GET['search'] ?? '';
$page = intval($_GET['page'] ?? 1);
$per_page = 12;
$offset = ($page - 1) * $per_page;

// NOVOS FILTROS
$sort_by = $_GET['sort_by'] ?? 'newest'; // newest, oldest, name_asc, name_desc, age_asc, age_desc
$age_filter = $_GET['age_filter'] ?? 'all'; // all, 18-25, 26-30, 31-35, 36+
$verified_only = $_GET['verified_only'] ?? '';

// Buscar informações da cidade
$stmt = $conn->prepare("SELECT id, title FROM cities WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("HTTP/1.0 404 Not Found");
    echo "Ciudad no encontrada.";
    exit;
}

$city = $result->fetch_assoc();
$city_id = $city['id'];

// FUNÇÃO: Renderizar escorts por categoria com filtros
function renderEscortsByCategory($conn, $city_id, $type, $filter, $search = '', $sort_by = 'newest', $age_filter = 'all', $verified_only = '') {
    $where = "city_id = ? AND type = ? AND status = 'approved' AND is_approved = 1";
    $params = [$city_id, $type];
    $types = "is";

    // Aplicar filtro de categoria
    if ($filter === "super_vip") {
        $where .= " AND super_vip = 1";
    } elseif ($filter === "vip") {
        $where .= " AND vip = 1 AND super_vip = 0";
    } elseif ($filter === "top") {
        $where .= " AND top = 1 AND vip = 0 AND super_vip = 0";
    } elseif ($filter === "others") {
        $where .= " AND super_vip = 0 AND vip = 0 AND top = 0";
    }

    // Aplicar busca se houver
    if (!empty($search)) {
        $where .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
        $types .= "sss";
    }

    // Filtro de idade
    if ($age_filter !== 'all') {
        switch ($age_filter) {
            case '18-25':
                $where .= " AND (age BETWEEN 18 AND 25)";
                break;
            case '26-30':
                $where .= " AND (age BETWEEN 26 AND 30)";
                break;
            case '31-35':
                $where .= " AND (age BETWEEN 31 AND 35)";
                break;
            case '36+':
                $where .= " AND (age >= 36)";
                break;
        }
    }

    // Filtro de verificadas apenas
    if ($verified_only === '1') {
        $where .= " AND verificado = 1";
    }

    // Ordenação
    $order_by = "created_at DESC"; // default
    switch ($sort_by) {
        case 'oldest':
            $order_by = "created_at ASC";
            break;
        case 'name_asc':
            $order_by = "name ASC";
            break;
        case 'name_desc':
            $order_by = "name DESC";
            break;
        case 'age_asc':
            $order_by = "age ASC";
            break;
        case 'age_desc':
            $order_by = "age DESC";
            break;
        case 'newest':
        default:
            $order_by = "created_at DESC";
            break;
    }

    $query = "SELECT * FROM escorts WHERE $where ORDER BY $order_by";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $escorts = $stmt->get_result();

    if ($escorts->num_rows === 0) {
        return false;
    }

    while ($row = $escorts->fetch_assoc()) {
        // Valores padrão se estiverem vazios
        $age = (!empty($row['age']) && $row['age'] > 0) ? $row['age'] : rand(22, 28);
        $location = !empty($row['location']) ? $row['location'] : 'Disponible';
        $zone = !empty($row['zone']) ? $row['zone'] : '';
        $description = !empty($row['description']) ? $row['description'] : 'Hermosa escort disponible para encuentros discretos.';
        $phone = !empty($row['phone']) ? $row['phone'] : '';
        
        // Determinar classe do card baseado no status
        $cardClass = '';
        if (!empty($row['super_vip'])) {
            $cardClass = 'super-vip';
        } elseif (!empty($row['vip'])) {
            $cardClass = 'vip';
        } elseif (!empty($row['top'])) {
            $cardClass = 'top';
        } else {
            $cardClass = 'outras';
        }
        
        echo "<a href='perfil.php?id={$row['id']}' class='escort-card-link'>
                <div class='escort-card $cardClass'>
                    <div class='escort-image'>";

        echo "<img src='" . htmlspecialchars($row['image_url']) . "' 
                     alt='" . htmlspecialchars($row['name']) . "'
                     loading='lazy'
                     onerror=\"this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjMwMCIgdmlld0JveD0iMCAwIDMwMCAzMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIzMDAiIGhlaWdodD0iMzAwIiBmaWxsPSIjMzMzIi8+Cjx0ZXh0IHg9IjE1MCIgeT0iMTUwIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmaWxsPSIjNjY2IiBmb250LXNpemU9IjE2Ij5JbWFnZW0gbsOjbyBlbmNvbnRyYWRhPC90ZXh0Pgo8L3N2Zz4K'\">";

        // Bandeira da nacionalidade
        if (!empty($row['nationality'])) {
            echo "<div class='escort-flag'>
                    <img src='https://flagcdn.com/w40/" . strtolower(htmlspecialchars($row['nationality'])) . ".png' 
                         alt='" . htmlspecialchars($row['nationality']) . "'
                         loading='lazy'
                         onerror=\"this.style.display='none'\">
                  </div>";
        }

        // Badges de classificação
        if (!empty($row['super_vip'])) {
            echo "<div class='escort-badge super-vip'>SUPER VIP</div>";
        } elseif (!empty($row['vip'])) {
            echo "<div class='escort-badge vip'>VIP</div>";
        } elseif (!empty($row['top'])) {
            echo "<div class='escort-badge top'>TOP</div>";
        }

        // Badge de verificação
        if (!empty($row['verificado'])) {
            echo "<div class='escort-badge verificado'><i class='fas fa-check-circle'></i></div>";
        }

        // Badges de contato
        if (!empty($row['telegram'])) {
            echo "<div class='escort-badge telegram'><i class='fab fa-telegram'></i></div>";
        }

        if (!empty($row['phone'])) {
            echo "<div class='escort-badge whatsapp'><i class='fab fa-whatsapp'></i></div>";
        }

        echo "    </div>
                    <div class='escort-info'>
                        <!-- NOME E IDADE SEPARADOS (igual ao cards.php otimizado) -->
                        <div class='escort-title'>
                          <h3 class='escort-name'>" . htmlspecialchars($row['name']) . "</h3>
                          <span class='escort-age'>$age años</span>
                        </div>
                        
                        <div class='escort-location'>
                            <i class='fas fa-map-marker-alt'></i>
                            <span>" . htmlspecialchars($location) . "</span>
                        </div>";
        
        if ($zone) {
            echo "<div class='escort-zone'>" . htmlspecialchars($zone) . "</div>";
        }

        // Adicionar descrição truncada em 32 caracteres
        $truncated_description = mb_strlen($description) > 32 ? mb_substr($description, 0, 32) . '...' : $description;
        echo "<div class='escort-description'>" . htmlspecialchars($truncated_description) . "</div>";
        
        if ($phone) {
            echo "<div class='escort-phone'>
                    <i class='fab fa-whatsapp'></i>
                    <span>" . htmlspecialchars($phone) . "</span>
                  </div>";
        }

        echo "        <div class='escort-status'>
                            <div class='status-online'></div>
                            <span class='status-text'>Online</span>
                        </div>
                    </div>
                </div>
              </a>";
    }
    
    return true;
}

// Estatísticas da cidade
$stats_query = "SELECT COUNT(*) as total FROM escorts WHERE city_id = ? AND type = ? AND status = 'approved' AND is_approved = 1";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("is", $city_id, $type);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Incluir auth.php para verificar login
include_once 'auth.php';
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
/* GPU aceleração simplificada */
.main-container, .cards, .card, .section {
  transform: translateZ(0);
}
*{-webkit-tap-highlight-color: transparent;}
</style>
<meta name="theme-color" content="#0f0f0f">

<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
<link rel="apple-touch-icon" href="/favicon.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($city['title']) ?> - <?= $type === 'trans' ? 'Trans' : ($type === 'chico' ? 'Chicos' : 'Chicas') ?> - TócameYA</title>
    <meta name="description" content="Encuentra las mejores <?= $type === 'trans' ? 'trans' : ($type === 'chico' ? 'chicos' : 'chicas') ?> de <?= htmlspecialchars($city['title']) ?>. <?= $stats['total'] ?> perfiles disponibles.">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* Reset básico */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #0f0f0f;
            color: white;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* HEADER - IGUAL AO INDEX.PHP OTIMIZADO */
        .header {
            background: rgba(20, 20, 20, 0.95);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            position: relative;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Logo TócameYA - SIMPLIFICADO */
        .logo {
            display: flex;
            align-items: center;
            font-size: 1.3rem;
            font-weight: bold;
            text-decoration: none;
            color: white;
        }

        .logo-text {
            color: white;
        }

        .logo-ya {
            color: #F06292;
        }

        .logo-icon {
            margin-right: 0.5rem;
            font-size: 1.5rem;
            color: #ff6b6b;
        }

        .nav {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        /* Nav item - SIMPLIFICADO */
        .nav-item {
            position: relative;
            display: flex;
            align-items: center;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.2s ease;
            border: 2px solid transparent;
            cursor: pointer;
        }

        .nav-link:hover {
            background: #ff6b6b;
            transform: translateY(-1px);
        }

        .nav-link.active {
            background: #ff6b6b;
        }

        .nav-link.telegram {
            background: rgba(0, 136, 204, 0.2);
            border-color: rgba(0, 136, 204, 0.3);
        }

        .nav-link.telegram:hover {
            background: #0088cc;
            border-color: transparent;
        }

        /* Dropdown - OTIMIZADO */
        .nav-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            background: #2a2a2a;
            border-radius: 15px;
            padding: 1rem;
            min-width: 250px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s ease;
            z-index: 2000;
            max-height: 350px;
            overflow-y: auto;
        }

        .nav-item:hover .nav-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 0.5rem 0 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 0.5rem;
        }

        .dropdown-title {
            font-size: 1rem;
            font-weight: bold;
            color: #ff6b6b;
            margin-bottom: 0.2rem;
        }

        .dropdown-subtitle {
            font-size: 0.8rem;
            color: #aaa;
        }

        .cities-dropdown-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.2rem;
        }

        .city-dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .city-dropdown-item:hover {
            background: rgba(255, 107, 107, 0.15);
            transform: translateX(3px);
        }

        .city-dropdown-icon {
            width: 6px;
            height: 6px;
            background: #00ff00;
            border-radius: 50%;
            flex-shrink: 0;
            animation: simplePulse 2s infinite;
        }

        @keyframes simplePulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .view-all-cities {
            margin: 1rem 0 0.5rem;
            padding: 0.6rem;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.3);
            border-radius: 8px;
            color: white;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
            transition: all 0.2s ease;
            display: block;
        }

        .view-all-cities:hover {
            background: rgba(255, 107, 107, 0.2);
            transform: translateY(-1px);
        }

        .dropdown-arrow {
            margin-left: 0.3rem;
            transition: transform 0.2s ease;
            font-size: 0.7rem;
            cursor: pointer;
            padding: 0.1rem;
        }

        .nav-item:hover .dropdown-arrow {
            transform: rotate(180deg);
        }

        /* Mobile actions */
        .mobile-actions {
            display: none;
            align-items: center;
            gap: 0.5rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn {
            padding: 0.5rem 1.2rem;
            border: none;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline {
            background: transparent;
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .btn-outline:hover {
            border-color: #ff6b6b;
            background: #ff6b6b;
            transform: translateY(-1px);
        }

        /* Botão destacado para Publicar - OTIMIZADO */
        .btn-publish {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            color: white;
            border: 2px solid transparent;
            font-weight: bold;
            position: relative;
            overflow: hidden;
        }

        .btn-publish:hover {
            transform: translateY(-2px);
        }

        /* Mobile Menu Button */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 0.5rem;
        }

        /* Mobile Publicar Perfil Button */
        .mobile-publish-btn {
            display: none;
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            color: white;
            padding: 0.4rem 0.6rem;
            border-radius: 15px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.6rem;
            transition: all 0.2s ease;
            margin-right: 0.5rem;
            border: none;
            white-space: nowrap;
        }

        .mobile-publish-btn:hover {
            transform: translateY(-1px);
        }

        .mobile-publish-btn i {
            margin-right: 0.2rem;
            font-size: 0.6rem;
        }

        /* Mobile Menu - OTIMIZADO */
        .mobile-menu {
            position: fixed;
            top: 0;
            right: -100%;
            width: 280px;
            height: 100vh;
            background: rgba(20, 20, 20, 0.98);
            display: flex;
            flex-direction: column;
            padding: 2rem;
            transition: right 0.2s ease;
            z-index: 9999;
        }

        .mobile-menu.active {
            right: 0;
        }

        .mobile-menu-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .mobile-menu-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.3rem;
            cursor: pointer;
        }

        .mobile-menu a {
            color: white;
            text-decoration: none;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.2s ease;
        }

        .mobile-menu a:hover {
            background: #ff6b6b;
        }

        /* Mobile dropdown - SIMPLIFICADO */
        .mobile-nav-item {
            margin-bottom: 0.5rem;
        }

        .mobile-nav-header {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            overflow: hidden;
        }

        .mobile-nav-main-link {
            flex: 1;
            color: white;
            text-decoration: none;
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.2s ease;
            background: none;
        }

        .mobile-nav-main-link:hover {
            background: #ff6b6b;
        }

        .mobile-nav-dropdown-btn {
            background: none;
            border: none;
            color: white;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }

        .mobile-nav-dropdown-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .mobile-cities-dropdown {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.2s ease;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            margin-top: 0.5rem;
        }

        .mobile-cities-dropdown.active {
            max-height: 250px;
            overflow-y: auto;
        }

        .mobile-cities-dropdown a {
            padding: 0.6rem 1rem;
            margin-bottom: 0.1rem;
            font-size: 0.85rem;
            border-radius: 6px;
        }

        /* Overlay */
        .mobile-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
        }

        .mobile-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* User Menu - OTIMIZADO */
        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .user-info:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #ff6b6b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.8rem;
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: #2a2a2a;
            border-radius: 12px;
            padding: 0.5rem 0;
            min-width: 180px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.2s ease;
            z-index: 1000;
        }

        .user-menu:hover .user-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1rem;
            color: white;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .dropdown-item.logout {
            color: #ff6b6b;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dropdown-item.logout:hover {
            background: rgba(255, 107, 107, 0.2);
        }

        /* CONTEÚDO ESPECÍFICO DA CIDADE - OTIMIZADO */
        .main {
            padding: 2rem 0;
        }

        /* BREADCRUMB - OTIMIZADO */
        .breadcrumb {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #888;
            flex-wrap: wrap;
        }

        .breadcrumb a {
            color: #ff6b6b;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* CABEÇALHO DA CIDADE - OTIMIZADO */
        .city-header {
            background: #2a2a2a;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .city-title {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .city-subtitle {
            font-size: 1.1rem;
            color: #ccc;
            margin-bottom: 2rem;
        }

        /* ESTATÍSTICA ÚNICA - OTIMIZADA */
        .stats-container {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid rgba(255, 107, 107, 0.2);
            border-radius: 15px;
            padding: 1.5rem 2rem;
            text-align: center;
            transition: all 0.2s ease;
            min-width: 180px;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 1rem;
            color: #aaa;
            margin-top: 0.5rem;
        }

        /* BUSCA SIMPLES - OTIMIZADA */
        .search-section {
            background: #2a2a2a;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .search-bar {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .search-bar .search-input {
            flex: 1;
            min-width: 280px;
            max-width: 380px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.7rem 1rem;
            border-radius: 12px;
            outline: none;
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .search-bar .search-input:focus {
            border-color: #ff6b6b;
            background: rgba(255, 255, 255, 0.15);
        }

        .search-bar .search-input::placeholder {
            color: #aaa;
        }

        .search-btn {
            padding: 0.7rem 1.2rem;
            background: #ff6b6b;
            border: none;
            color: white;
            border-radius: 12px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s ease;
        }

        .search-btn:hover {
            transform: translateY(-1px);
        }

        .clear-search {
            padding: 0.7rem 1rem;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .clear-search:hover {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        /* FILTROS - NOVO */
        .filters-section {
            background: #2a2a2a;
            border-radius: 20px;
            margin-bottom: 2rem;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .filters-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .filters-header:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .filters-header h3 {
            color: #ff6b6b;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }

        .filters-toggle {
            background: none;
            border: none;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.2s ease;
            padding: 0.5rem;
            border-radius: 8px;
        }

        .filters-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .filters-toggle i {
            transition: transform 0.2s ease;
        }

        .filters-toggle.active i {
            transform: rotate(180deg);
        }

        .filters-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }

        .filters-content.active {
            max-height: 400px;
        }

        .filters-form {
            padding: 1.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-group label {
            color: #ccc;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-group label i {
            color: #ff6b6b;
            font-size: 0.8rem;
        }

        .filter-group select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.6rem;
            border-radius: 8px;
            outline: none;
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .filter-group select:focus {
            border-color: #ff6b6b;
            background: rgba(255, 255, 255, 0.15);
        }

        .filter-group select option {
            background: #2a2a2a;
            color: white;
        }

        .filter-checkbox {
            display: flex !important;
            align-items: center !important;
            gap: 0.8rem !important;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            flex-direction: row !important;
        }

        .filter-checkbox:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .filter-checkbox input[type="checkbox"] {
            display: none;
        }

        .checkmark {
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            position: relative;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .filter-checkbox input[type="checkbox"]:checked + .checkmark {
            background: #ff6b6b;
            border-color: #ff6b6b;
        }

        .filter-checkbox input[type="checkbox"]:checked + .checkmark::after {
            content: '';
            position: absolute;
            left: 5px;
            top: 2px;
            width: 4px;
            height: 8px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        .filter-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .apply-filters-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .apply-filters-btn:hover {
            background: #ff5252;
            transform: translateY(-1px);
        }

        .clear-filters-btn {
            background: transparent;
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .clear-filters-btn:hover {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        /* SEÇÕES DE CATEGORIAS */
        section {
            margin-bottom: 3rem;
        }

        section h2 {
            font-size: 2rem;
            text-align: center;
            margin-bottom: 1.5rem;
            position: relative;
        }

        /* Cores específicas para cada seção com gradientes */
        section h2.super-vip-title {
            background: linear-gradient(135deg, #ff0844, #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        section h2.vip-title {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        section h2.top-title {
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        section h2.outras-title {
            background: linear-gradient(135deg, #48dbfb, #54a0ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* After pseudo-elements com cores e tamanhos originais */
        section h2.super-vip-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 240px;
            height: 3px;
            background: linear-gradient(135deg, #ff0844, #ff6b6b);
            border-radius: 2px;
        }

        section h2.vip-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 140px;
            height: 3px;
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            border-radius: 2px;
        }

        section h2.top-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 140px;
            height: 3px;
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            border-radius: 2px;
        }

        section h2.outras-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(135deg, #48dbfb, #54a0ff);
            border-radius: 2px;
        }

        /* ESCORTS GRID E CARDS - IGUAL AO CARDS.PHP OTIMIZADO */
        .escorts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 280px));
            gap: 1rem;
            padding: 1rem 0;
            max-width: 1400px;
            margin: 0 auto;
            justify-content: center;
        }

        .escort-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .escort-card {
            background: #2a2a2a;
            border-radius: 20px;
            overflow: hidden;
            transition: transform 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            height: 480px;
            width: 100%;
            max-width: 280px;
            display: flex;
            flex-direction: column;
        }

        /* BORDAS COM GRADIENTES CORRESPONDENTES */
        .escort-card.super-vip {
            border: 3px solid transparent;
            background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
                       linear-gradient(135deg, #ff0844, #ff6b6b) border-box;
            box-shadow: 0 5px 20px rgba(255, 8, 68, 0.3);
        }

        .escort-card.vip {
            border: 3px solid transparent;
            background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
                       linear-gradient(135deg, #ff6b6b, #feca57) border-box;
            box-shadow: 0 5px 20px rgba(255, 107, 107, 0.2);
        }

        .escort-card.top {
            border: 3px solid transparent;
            background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
                       linear-gradient(135deg, #feca57, #ff9ff3) border-box;
            box-shadow: 0 5px 20px rgba(254, 202, 87, 0.2);
        }

        .escort-card.outras {
            border: 2px solid transparent;
            background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
                       linear-gradient(135deg, #48dbfb, #54a0ff) border-box;
            box-shadow: 0 5px 20px rgba(72, 219, 251, 0.1);
        }

        /* Efeitos de hover OTIMIZADOS */
        .escort-card:hover {
            transform: translateY(-8px);
            z-index: 2;
        }

        .escort-card.super-vip:hover {
            box-shadow: 0 15px 40px rgba(255, 8, 68, 0.4);
        }

        .escort-card.vip:hover {
            box-shadow: 0 15px 40px rgba(255, 107, 107, 0.3);
        }

        .escort-card.top:hover {
            box-shadow: 0 15px 40px rgba(254, 202, 87, 0.3);
        }

        .escort-card.outras:hover {
            box-shadow: 0 15px 40px rgba(72, 219, 251, 0.2);
        }

        .escort-image {
            position: relative;
            height: 320px;
            overflow: hidden;
            background: #333;
            flex-shrink: 0;
        }

        .escort-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center center;
            transition: transform 0.3s ease;
            display: block;
        }

        .escort-card:hover .escort-image img {
            transform: scale(1.05);
        }

        .escort-info {
            padding: 1rem;
            background: rgba(42, 42, 42, 0.95);
            position: relative;
            z-index: 3;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 160px;
        }

        /* TÍTULO COM NOME E IDADE SEPARADOS - IGUAL AO CARDS.PHP OTIMIZADO */
        .escort-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
        }

        .escort-name {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.2;
            flex: 1;
            min-width: 0;
        }

        .escort-age {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
            letter-spacing: 0.5px;
        }

        /* Idades com gradientes vibrantes correspondentes às categorias */
        .escort-card.super-vip .escort-age {
            background: linear-gradient(135deg, #ff0844, #ff6b6b);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .escort-card.vip .escort-age {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .escort-card.top .escort-age {
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            color: #333;
            border: 1px solid rgba(51, 51, 51, 0.2);
        }

        .escort-card.outras .escort-age {
            background: linear-gradient(135deg, #48dbfb, #54a0ff);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Nomes com gradientes correspondentes às seções */
        .escort-card.super-vip .escort-name {
            background: linear-gradient(135deg, #ff0844, #ff6b6b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .escort-card.vip .escort-name {
            background: linear-gradient(135deg, #ff6b6b, #feca57);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .escort-card.top .escort-name {
            background: linear-gradient(135deg, #feca57, #ff9ff3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .escort-card.outras .escort-name {
            background: linear-gradient(135deg, #48dbfb, #54a0ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .escort-location {
            color: #aaa;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .escort-location i {
            color: #ff6b6b;
            font-size: 0.8rem;
            min-width: 12px;
        }

        .escort-zone {
            color: #ccc;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }

        .escort-description {
            color: #bbb;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
            line-height: 1.3;
            font-style: italic;
        }

        .escort-phone {
            color: #25D366;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .escort-phone i {
            font-size: 0.9rem;
        }

        .escort-status {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-top: auto;
        }

        .status-online {
            width: 6px;
            height: 6px;
            background: #00ff88;
            border-radius: 50%;
            animation: simpleOnlinePulse 2s infinite;
        }

        @keyframes simpleOnlinePulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .status-text {
            color: #00ff88;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }

        /* BADGES - OTIMIZADOS */
        .escort-badge {
            position: absolute;
            z-index: 5;
            font-size: 0.65rem;
            font-weight: bold;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            pointer-events: none;
        }

        /* Posicionamento dos badges */
        .escort-badge.super-vip,
        .escort-badge.vip,
        .escort-badge.top {
            top: 8px;
            right: 8px;
        }

        .escort-badge.verificado {
            top: 40px;
            right: 8px;
        }

        .escort-badge.telegram {
            bottom: 40px;
            right: 8px;
        }

        .escort-badge.whatsapp {
            bottom: 8px;
            right: 8px;
        }

        .escort-flag {
            position: absolute;
            top: 8px;
            left: 8px;
            width: 24px;
            height: 16px;
            border-radius: 3px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
            z-index: 5;
            pointer-events: none;
        }

        .escort-flag img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Cores dos badges - SIMPLIFICADAS */
        .escort-badge.super-vip {
            background: #ff0844;
        }

        .escort-badge.vip {
            background: #ff6b6b;
        }

        .escort-badge.top {
            background: #feca57;
            color: #333;
        }

        .escort-badge.verificado {
            background: #48dbfb;
        }

        .escort-badge.telegram {
            background: #0088cc;
        }

        .escort-badge.whatsapp {
            background: #25D366;
        }

        /* MENSAGEM VAZIA - OTIMIZADA */
        .no-results {
            text-align: center;
            padding: 2rem 1.5rem;
            background: #2a2a2a;
            border-radius: 20px;
            margin: 2rem 0;
        }

        .no-results i {
            font-size: 3rem;
            color: #666;
            margin-bottom: 1rem;
        }

        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #ccc;
            font-weight: 600;
        }

        .no-results p {
            color: #888;
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .no-results .view-all-cities {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.8rem 1.5rem;
            background: #ff6b6b;
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .no-results .view-all-cities:hover {
            transform: translateY(-2px);
        }

        .no-results .view-all-cities i {
            font-size: 1rem;
            margin: 0;
        }

        /* FOOTER - IGUAL AO INDEX.PHP OTIMIZADO */
        .footer {
            background: #1a1a1a;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2rem 0 1.5rem;
            margin-top: 3rem;
        }

        .footer-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .footer-column a {
            display: block;
            color: #888;
            text-decoration: none;
            padding: 0.3rem 0;
            transition: color 0.2s ease;
            font-size: 0.9rem;
        }

        .footer-column a:hover {
            color: #ff6b6b;
        }

        .legal-notice {
            text-align: center;
            color: #666;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.5rem;
            font-size: 0.8rem;
        }

        /* RESPONSIVIDADE - OTIMIZADA */
        @media (max-width: 768px) {
            .header .container {
                padding: 0.8rem;
            }

            .nav, .header-actions {
                display: none;
            }

            .mobile-actions {
                display: flex;
            }

            .mobile-menu-btn {
                display: block;
            }

            .mobile-publish-btn {
                display: inline-flex;
                align-items: center;
            }

            .container {
                padding: 0 1rem;
            }

            .main {
                padding: 1rem 0;
            }

            .breadcrumb {
                font-size: 0.8rem;
                margin-bottom: 1rem;
            }

            .city-header {
                padding: 1.5rem 1rem;
                margin-bottom: 1.5rem;
            }

            .city-title {
                font-size: 1.8rem;
                margin-bottom: 0.8rem;
            }

            .city-subtitle {
                font-size: 1rem;
                margin-bottom: 1.5rem;
            }

            .stat-card {
                padding: 1rem 1.5rem;
                min-width: 150px;
            }

            .stat-number {
                font-size: 2rem;
            }

            .stat-label {
                font-size: 0.9rem;
            }

            .search-section {
                padding: 1rem;
                margin-bottom: 1.5rem;
            }

            .search-bar {
                flex-direction: column;
                align-items: center;
                gap: 0.8rem;
            }

            .search-bar .search-input {
                min-width: 100%;
                max-width: 100%;
                padding: 0.6rem 0.8rem;
                font-size: 0.9rem;
            }

            .search-btn, .clear-search {
                width: 100%;
                justify-content: center;
                padding: 0.6rem 1rem;
            }

            /* Filtros responsivos mobile */
            .filters-section {
                margin-bottom: 1.5rem;
            }

            .filters-header {
                padding: 1rem;
            }

            .filters-header h3 {
                font-size: 1rem;
            }

            .filters-form {
                padding: 1rem;
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .filter-group select {
                padding: 0.6rem;
                font-size: 0.9rem;
            }

            .filter-actions {
                flex-direction: column;
                gap: 0.8rem;
                margin-top: 1rem;
            }

            .apply-filters-btn,
            .clear-filters-btn {
                width: 100%;
                justify-content: center;
                padding: 0.8rem 1rem;
            }

            .escorts-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.6rem;
                padding: 0.5rem 0;
            }

            .escort-card {
                min-height: 420px; /* Mudado para min-height */
                height: auto; /* Permitir crescimento automático */
                max-width: none;
                border-radius: 16px;
            }

            .escort-image {
                height: 260px; /* Reduzido para dar mais espaço ao conteúdo */
            }

            .escort-info {
                padding: 0.8rem;
                min-height: 140px; /* Mudado para min-height */
                flex: 1; /* Permitir que ocupe o espaço restante */
            }

            .escort-title {
                gap: 0.3rem;
                margin-bottom: 0.4rem;
            }

            .escort-name {
                font-size: 0.95rem;
            }

            .escort-age {
                font-size: 0.75rem;
                padding: 0.25rem 0.6rem;
            }

            .escort-location {
                font-size: 0.8rem;
                margin-bottom: 0.3rem;
            }

            .escort-zone {
                font-size: 0.75rem;
                margin-bottom: 0.4rem;
            }

            .escort-description {
                font-size: 0.75rem;
                margin-bottom: 0.4rem;
            }

            .escort-phone {
                font-size: 0.75rem;
                margin-bottom: 0.4rem;
            }

            .escort-badge {
                font-size: 0.6rem;
                padding: 0.2rem 0.4rem;
            }

            .escort-badge.telegram {
                bottom: 35px;
                right: 6px;
            }

            .escort-badge.whatsapp {
                bottom: 6px;
                right: 6px;
            }

            .escort-badge.verificado {
                top: 35px;
                right: 6px;
            }

            section h2 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .city-title {
                font-size: 1.5rem;
            }

            .city-subtitle {
                font-size: 0.9rem;
            }

            .stat-card {
                padding: 0.8rem 1rem;
                min-width: 120px;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .stat-label {
                font-size: 0.8rem;
            }

            .escort-card {
                min-height: 380px; /* Mudado para min-height */
                height: auto; /* Permitir crescimento automático */
                border-radius: 12px;
            }

            .escort-image {
                height: 220px; /* Reduzido para dar mais espaço ao conteúdo */
            }

            .escort-info {
                padding: 0.6rem;
                min-height: 140px; /* Mudado para min-height */
                flex: 1; /* Permitir que ocupe o espaço restante */
            }

            .escort-title {
                gap: 0.2rem;
                margin-bottom: 0.3rem;
                align-items: flex-start;
            }

            .escort-name {
                font-size: 0.85rem;
                line-height: 1.1;
            }

            .escort-age {
                font-size: 0.7rem;
                padding: 0.2rem 0.5rem;
                margin-top: 0.1rem;
            }

            .escort-location {
                font-size: 0.7rem;
                margin-bottom: 0.2rem;
            }

            .escort-zone {
                font-size: 0.65rem;
                margin-bottom: 0.3rem;
            }

            .escort-description {
                font-size: 0.65rem;
                margin-bottom: 0.3rem;
            }

            .escort-phone {
                font-size: 0.7rem;
                margin-bottom: 0.3rem;
            }

            .escort-status {
                gap: 0.3rem;
            }

            .status-text {
                font-size: 0.6rem;
            }

            .escort-badge {
                font-size: 0.55rem;
                padding: 0.15rem 0.3rem;
            }

            .escort-flag {
                width: 18px;
                height: 12px;
                top: 6px;
                left: 6px;
            }

            section h2 {
                font-size: 1.3rem;
            }
        }

        /* GARANTIR CLIQUES - CRÍTICO */
        .escort-card * {
            pointer-events: none;
        }

        .escort-card-link {
            pointer-events: auto;
        }

        /* Animações - SIMPLIFICADO */
        .loading {
            opacity: 0;
            animation: fadeIn 0.3s ease forwards;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Scroll Animations - OTIMIZADO */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Scrollbar personalizada - SIMPLIFICADO */
        .nav-dropdown::-webkit-scrollbar,
        .mobile-cities-dropdown::-webkit-scrollbar {
            width: 4px;
        }

        .nav-dropdown::-webkit-scrollbar-track,
        .mobile-cities-dropdown::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }

        .nav-dropdown::-webkit-scrollbar-thumb,
        .mobile-cities-dropdown::-webkit-scrollbar-thumb {
            background: #ff6b6b;
            border-radius: 2px;
        }
    </style>
</head>
<body>
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" id="mobileOverlay"></div>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <div class="mobile-menu-header">
            <div style="font-size: 1.2rem; font-weight: bold;">
                <span style="color: white;">Tócame</span><span style="color: #F06292;">YA</span>
            </div>
            <button class="mobile-menu-close" id="mobileMenuClose">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="mobile-nav-item">
            <div class="mobile-nav-header">
                <a href="index.php?type=chica" class="mobile-nav-main-link">
                    <i class="fas fa-venus"></i> Chicas
                </a>
                <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('chica')">
                    <i class="fas fa-chevron-down dropdown-arrow" id="arrow-chica"></i>
                </button>
            </div>
            <div class="mobile-cities-dropdown" id="mobile-dropdown-chica">
                <!-- Cidades carregadas via JavaScript -->
            </div>
        </div>

        <div class="mobile-nav-item">
            <div class="mobile-nav-header">
                <a href="index.php?type=chico" class="mobile-nav-main-link">
                    <i class="fas fa-mars"></i> Chicos
                </a>
                <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('chico')">
                    <i class="fas fa-chevron-down dropdown-arrow" id="arrow-chico"></i>
                </button>
            </div>
            <div class="mobile-cities-dropdown" id="mobile-dropdown-chico">
                <!-- Cidades carregadas via JavaScript -->
            </div>
        </div>

        <div class="mobile-nav-item">
            <div class="mobile-nav-header">
                <a href="index.php?type=trans" class="mobile-nav-main-link">
                    <i class="fas fa-transgender"></i> Trans
                </a>
                <button class="mobile-nav-dropdown-btn" onclick="toggleMobileCitiesDropdown('trans')">
                    <i class="fas fa-chevron-down dropdown-arrow" id="arrow-trans"></i>
                </button>
            </div>
            <div class="mobile-cities-dropdown" id="mobile-dropdown-trans">
                <!-- Cidades carregadas via JavaScript -->
            </div>
        </div>

        <a href="https://t.me/TocameyaNortes" target="_blank"><i class="fab fa-telegram"></i> Telegram</a>
        
        <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
            <?php $current_user = getCurrentUser(); ?>
            <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0; padding-top: 1rem;">
                <div style="padding: 1rem; background: rgba(255,255,255,0.05); border-radius: 10px; margin-bottom: 1rem;">
                    <strong><?= htmlspecialchars($current_user['username']) ?></strong>
                </div>
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <?php if (function_exists('isAdmin') && isAdmin()): ?>
                <a href="admin_escorts.php"><i class="fas fa-cog"></i> Admin</a>
                <?php endif; ?>
                <a href="?logout=1" onclick="return confirm('Sair?')"><i class="fas fa-sign-out-alt"></i> Salir</a>
            </div>
        <?php else: ?>
            <div style="border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0; padding-top: 1rem;">
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="login.php?mode=register"><i class="fas fa-user-plus"></i> Registro</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="container">
            <!-- Logo -->
            <a href="index.php" class="logo">
                <span class="logo-icon">🔥</span>
                <span class="logo-text">Tócame</span><span class="logo-ya">YA</span>
            </a>

            <!-- Desktop Navigation -->
            <nav class="nav">
                <div class="nav-item">
                    <a href="index.php?type=chica" class="nav-link <?= $type === 'chica' ? 'active' : '' ?>">
                        <i class="fas fa-venus"></i>Chicas
                        <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
                    </a>
                    <div class="nav-dropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-title">🔥 Chicas Disponibles</div>
                            <div class="dropdown-subtitle">Selecciona tu ciudad</div>
                        </div>
                        <div class="cities-dropdown-grid" id="desktop-dropdown-chica">
                            <!-- Cidades carregadas via JavaScript -->
                        </div>
                        <a href="index.php?type=chica" class="view-all-cities">
                            <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
                        </a>
                    </div>
                </div>

                <div class="nav-item">
                    <a href="index.php?type=chico" class="nav-link <?= $type === 'chico' ? 'active' : '' ?>">
                        <i class="fas fa-mars"></i>Chicos
                        <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
                    </a>
                    <div class="nav-dropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-title">💪 Chicos Disponibles</div>
                            <div class="dropdown-subtitle">Selecciona tu ciudad</div>
                        </div>
                        <div class="cities-dropdown-grid" id="desktop-dropdown-chico">
                            <!-- Cidades carregadas via JavaScript -->
                        </div>
                        <a href="index.php?type=chico" class="view-all-cities">
                            <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
                        </a>
                    </div>
                </div>

                <div class="nav-item">
                    <a href="index.php?type=trans" class="nav-link <?= $type === 'trans' ? 'active' : '' ?>">
                        <i class="fas fa-transgender"></i>Trans
                        <i class="fas fa-chevron-down dropdown-arrow" onclick="event.preventDefault(); event.stopPropagation();"></i>
                    </a>
                    <div class="nav-dropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-title">✨ Trans Disponibles</div>
                            <div class="dropdown-subtitle">Selecciona tu ciudad</div>
                        </div>
                        <div class="cities-dropdown-grid" id="desktop-dropdown-trans">
                            <!-- Cidades carregadas via JavaScript -->
                        </div>
                        <a href="index.php?type=trans" class="view-all-cities">
                            <i class="fas fa-map-marker-alt"></i> Ver todas las ciudades
                        </a>
                    </div>
                </div>

                <a href="https://t.me/TocameyaNortes" target="_blank" class="nav-link telegram"><i class="fab fa-telegram"></i>Telegram</a>
            </nav>

            <!-- Mobile Menu Button + Publish Button -->
            <div class="mobile-actions">
                <?php if (!function_exists('isLoggedIn') || !isLoggedIn()): ?>
                <a href="login.php?mode=register&type=escort" class="mobile-publish-btn">
                    <i class="fas fa-plus-circle"></i>Publicar tu perfil
                </a>
                <?php endif; ?>
                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <!-- Desktop Action Buttons -->
            <div class="header-actions">
                <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                    <?php $current_user = getCurrentUser(); ?>
                    <div class="user-menu">
                        <div class="user-info">
                            <div class="user-avatar">
                                <?= strtoupper(substr($current_user['username'], 0, 1)) ?>
                            </div>
                            <span><?= htmlspecialchars($current_user['username']) ?></span>
                        </div>
                        <div class="user-dropdown">
                            <a href="dashboard.php" class="dropdown-item">
                                <i class="fas fa-user"></i> Dashboard
                            </a>
                            <?php if (function_exists('isAdmin') && isAdmin()): ?>
                            <a href="admin_escorts.php" class="dropdown-item">
                                <i class="fas fa-cog"></i> Admin
                            </a>
                            <?php endif; ?>
                            <a href="?logout=1" class="dropdown-item logout" onclick="return confirm('Sair?')">
                                <i class="fas fa-sign-out-alt"></i> Salir
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="login.php?mode=register&type=escort" class="btn btn-publish">Publica tu Perfil</a>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="unete.php" class="btn btn-outline">Únete</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <!-- BREADCRUMB -->
            <nav class="breadcrumb">
                <a href="index.php"><i class="fas fa-home"></i> Inicio</a>
                <i class="fas fa-chevron-right"></i>
                <a href="index.php?type=<?= $type ?>">
                    <?= $type === 'trans' ? 'Trans' : ($type === 'chico' ? 'Chicos' : 'Chicas') ?>
                </a>
                <i class="fas fa-chevron-right"></i>
                <span><?= htmlspecialchars($city['title']) ?></span>
            </nav>

            <!-- CABEÇALHO DA CIDADE -->
            <div class="city-header">
                <h1 class="city-title">
                    <?= $type === 'trans' ? 'Trans' : ($type === 'chico' ? 'Chicos' : 'Chicas') ?> en <?= htmlspecialchars($city['title']) ?>
                </h1>
                <p class="city-subtitle">
                    Descubre las mejores acompañantes de <?= htmlspecialchars($city['title']) ?>
                </p>

                <!-- ESTATÍSTICA ÚNICA -->
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total'] ?></div>
                        <div class="stat-label">
                            <?= $type === 'trans' ? 'Trans' : ($type === 'chico' ? 'Chicos' : 'Chicas') ?> Disponibles
                        </div>
                    </div>
                </div>
            </div>

            <!-- BUSCA SIMPLES -->
            <div class="search-section">
                <form method="GET" class="search-bar">
                    <input type="hidden" name="slug" value="<?= htmlspecialchars($slug) ?>">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                    
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Buscar por nombre, descripción o zona..." class="search-input">
                    
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    
                    <?php if (!empty($search)): ?>
                    <a href="?slug=<?= $slug ?>&type=<?= $type ?>" class="clear-search">
                        <i class="fas fa-times"></i> Limpiar búsqueda
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- FILTROS -->
            <div class="filters-section">
                <div class="filters-header">
                    <h3><i class="fas fa-filter"></i> Filtros y Ordenación</h3>
                    <button class="filters-toggle" id="filtersToggle">
                        <span>Mostrar filtros</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                
                <div class="filters-content" id="filtersContent">
                    <form method="GET" class="filters-form">
                        <input type="hidden" name="slug" value="<?= htmlspecialchars($slug) ?>">
                        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                        <?php if (!empty($search)): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <?php endif; ?>
                        
                        <div class="filter-group">
                            <label for="sort_by">
                                <i class="fas fa-sort"></i> Ordenar por:
                            </label>
                            <select name="sort_by" id="sort_by">
                                <option value="newest" <?= $sort_by === 'newest' ? 'selected' : '' ?>>Más recientes</option>
                                <option value="oldest" <?= $sort_by === 'oldest' ? 'selected' : '' ?>>Más antiguas</option>
                                <option value="name_asc" <?= $sort_by === 'name_asc' ? 'selected' : '' ?>>Nombre A-Z</option>
                                <option value="name_desc" <?= $sort_by === 'name_desc' ? 'selected' : '' ?>>Nombre Z-A</option>
                                <option value="age_asc" <?= $sort_by === 'age_asc' ? 'selected' : '' ?>>Edad menor a mayor</option>
                                <option value="age_desc" <?= $sort_by === 'age_desc' ? 'selected' : '' ?>>Edad mayor a menor</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="age_filter">
                                <i class="fas fa-birthday-cake"></i> Edad:
                            </label>
                            <select name="age_filter" id="age_filter">
                                <option value="all" <?= $age_filter === 'all' ? 'selected' : '' ?>>Todas las edades</option>
                                <option value="18-25" <?= $age_filter === '18-25' ? 'selected' : '' ?>>18-25 años</option>
                                <option value="26-30" <?= $age_filter === '26-30' ? 'selected' : '' ?>>26-30 años</option>
                                <option value="31-35" <?= $age_filter === '31-35' ? 'selected' : '' ?>>31-35 años</option>
                                <option value="36+" <?= $age_filter === '36+' ? 'selected' : '' ?>>36+ años</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label class="filter-checkbox">
                                <input type="checkbox" name="verified_only" value="1" <?= $verified_only === '1' ? 'checked' : '' ?>>
                                <span class="checkmark"></span>
                                <i class="fas fa-check-circle"></i> Solo verificadas
                            </label>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="apply-filters-btn">
                                <i class="fas fa-check"></i> Aplicar Filtros
                            </button>
                            <a href="?slug=<?= $slug ?>&type=<?= $type ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="clear-filters-btn">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- SEÇÕES DE ESCORTS POR CATEGORIA -->
            <?php
            // Função para renderizar seção por categoria com filtros
            function renderCategorySection($conn, $city_id, $type, $filter, $title, $emoji, $cssClass, $search = '', $sort_by = 'newest', $age_filter = 'all', $verified_only = '') {
                echo "<section class='animate-on-scroll'><h2 class='$cssClass'>$emoji $title</h2>";
                echo "<div class='escorts-grid'>";
                
                $hasResults = renderEscortsByCategory($conn, $city_id, $type, $filter, $search, $sort_by, $age_filter, $verified_only);
                
                echo "</div>";
                
                if (!$hasResults) {
                    echo "<div style='text-align: center; padding: 2rem; color: #888;'>
                            <p>Ninguna acompañante $title encontrada con los filtros aplicados.</p>
                          </div>";
                }
                
                echo "</section>";
                return $hasResults;
            }

            // Renderizar seções por categoria com filtros
            $hasSupervip = renderCategorySection($conn, $city_id, $type, 'super_vip', 'Super VIP', '🔥', 'super-vip-title', $search, $sort_by, $age_filter, $verified_only);
            $hasVip = renderCategorySection($conn, $city_id, $type, 'vip', 'VIP', '💎', 'vip-title', $search, $sort_by, $age_filter, $verified_only);
            $hasTop = renderCategorySection($conn, $city_id, $type, 'top', 'TOP', '⭐', 'top-title', $search, $sort_by, $age_filter, $verified_only);
            $hasOthers = renderCategorySection($conn, $city_id, $type, 'others', 'Outras Acompanhantes', '💋', 'outras-title', $search, $sort_by, $age_filter, $verified_only);

            // Se não há resultados em nenhuma categoria
            if (!$hasSupervip && !$hasVip && !$hasTop && !$hasOthers):
            ?>
            <!-- MENSAGEM QUANDO NÃO HÁ RESULTADOS -->
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Ningún resultado encontrado</h3>
                <p>
                    <?php if (!empty($search)): ?>
                        No encontramos <?= $type === 'trans' ? 'trans' : ($type === 'chico' ? 'chicos' : 'chicas') ?> en <?= htmlspecialchars($city['title']) ?> 
                        que correspondan a "<strong><?= htmlspecialchars($search) ?></strong>".
                    <?php else: ?>
                        No hay <?= $type === 'trans' ? 'trans' : ($type === 'chico' ? 'chicos' : 'chicas') ?> 
                        disponibles en <?= htmlspecialchars($city['title']) ?> en este momento.
                    <?php endif; ?>
                </p>
                <a href="index.php" class="view-all-cities">
                    <i class="fas fa-arrow-left"></i>
                    <span>Ver todas las opciones</span>
                </a>
            </div>
            <?php endif; ?>

            <!-- FOOTER -->
            <footer class="footer">
                <div class="footer-links">
                    <div class="footer-column">
                        <a href="#">Putas maduras en Madrid</a>
                        <a href="#">Putas españolas en Madrid</a>
                        <a href="#">Masajes eróticos en Madrid</a>
                        <a href="#">Putas latinas en Madrid</a>
                    </div>
                    <div class="footer-column">
                        <a href="#">Putas maduras en Barcelona</a>
                        <a href="#">Putas chinas en Barcelona</a>
                        <a href="#">Putas españolas en Barcelona</a>
                        <a href="#">Masajes eróticos en Zaragoza</a>
                    </div>
                    <div class="footer-column">
                        <a href="#">Masajes eróticos en Bilbao</a>
                        <a href="#">Masaje erótico en San Sebastián</a>
                        <a href="#">Masajes eróticos en Vitoria</a>
                        <a href="#">Putas españolas en Pamplona</a>
                    </div>
                </div>
                
                <div class="legal-notice">
                    AVISO LEGAL=> Los menores de edad tienen terminantemente prohibida la entrada a este sitio web.
                </div>
            </footer>
        </div>
    </main>

    <script>
        // OTIMIZADO: Variáveis globais simplificadas
        var citiesData = [];

        // OTIMIZADO: Carregar dados das cidades
        function loadCitiesData() {
            <?php
            $conn_js = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");
            $result_js = $conn_js->query("SELECT * FROM cities ORDER BY title ASC");
            
            echo "citiesData = [";
            $first = true;
            while ($city = $result_js->fetch_assoc()) {
                if (!$first) echo ",";
                echo json_encode($city);
                $first = false;
            }
            echo "];";
            ?>
        }

        // OTIMIZADO: Popular dropdowns desktop
        function populateDesktopDropdowns() {
            const types = ['chica', 'chico', 'trans'];
            
            types.forEach(type => {
                const container = document.getElementById(`desktop-dropdown-${type}`);
                if (!container) return;
                
                container.innerHTML = '';
                
                citiesData.forEach(city => {
                    const cityItem = document.createElement('a');
                    cityItem.href = `cidade.php?slug=${city.slug}&type=${type}`;
                    cityItem.className = 'city-dropdown-item';
                    cityItem.innerHTML = `
                        <div class="city-dropdown-icon"></div>
                        <span>${city.title}</span>
                    `;
                    container.appendChild(cityItem);
                });
            });
        }

        // OTIMIZADO: Popular dropdowns mobile
        function populateMobileDropdowns() {
            const types = ['chica', 'chico', 'trans'];
            
            types.forEach(type => {
                const container = document.getElementById(`mobile-dropdown-${type}`);
                if (!container) return;
                
                container.innerHTML = '';
                
                citiesData.forEach(city => {
                    const cityItem = document.createElement('a');
                    cityItem.href = `cidade.php?slug=${city.slug}&type=${type}`;
                    cityItem.innerHTML = `
                        <i class="city-dropdown-icon" style="width: 6px; height: 6px; background: #00ff00; border-radius: 50%; display: inline-block; margin-right: 0.8rem;"></i>
                        ${city.title}
                    `;
                    container.appendChild(cityItem);
                });
            });
        }

        // OTIMIZADO: Toggle dropdown mobile
        function toggleMobileCitiesDropdown(type) {
            const dropdown = document.getElementById(`mobile-dropdown-${type}`);
            const arrow = document.getElementById(`arrow-${type}`);
            
            if (!dropdown || !arrow) return;
            
            // Fechar outros dropdowns
            document.querySelectorAll('.mobile-cities-dropdown').forEach(dd => {
                if (dd !== dropdown) dd.classList.remove('active');
            });
            
            document.querySelectorAll('.mobile-nav-dropdown-btn .dropdown-arrow').forEach(arr => {
                if (arr !== arrow) arr.style.transform = 'rotate(0deg)';
            });
            
            // Toggle atual
            dropdown.classList.toggle('active');
            arrow.style.transform = dropdown.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const overlay = document.getElementById('mobileOverlay');
            
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = menu.classList.contains('active') ? 'hidden' : 'auto';
        }

        function closeMobileMenu() {
            document.getElementById('mobileMenu').classList.remove('active');
            document.getElementById('mobileOverlay').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // OTIMIZADO: Animação de scroll
        function animateOnScroll() {
            const elements = document.querySelectorAll('.animate-on-scroll');
            
            elements.forEach(function(element) {
                const elementTop = element.getBoundingClientRect().top;
                if (elementTop < window.innerHeight - 50) {
                    element.classList.add('visible');
                }
            });
        }

        // OTIMIZADO: Initialize - usando requestAnimationFrame para performance
        document.addEventListener('DOMContentLoaded', function() {
            requestAnimationFrame(() => {
                loadCitiesData();
                populateDesktopDropdowns();
                populateMobileDropdowns();
                
                // Event listeners
                const mobileMenuBtn = document.getElementById('mobileMenuBtn');
                if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', toggleMobileMenu);
                
                const mobileMenuClose = document.getElementById('mobileMenuClose');
                if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeMobileMenu);
                
                const mobileOverlay = document.getElementById('mobileOverlay');
                if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);
                
                // NOVO: Inicializar filtros
                initializeFilters();
                
                animateOnScroll();
                
                // OTIMIZADO: Throttled scroll
                let scrollTimeout;
                window.addEventListener('scroll', () => {
                    if (scrollTimeout) return;
                    scrollTimeout = setTimeout(() => {
                        animateOnScroll();
                        scrollTimeout = null;
                    }, 100);
                });

                // Scroll para resultados após busca
                if (window.location.search.includes('search=')) {
                    setTimeout(() => {
                        const escortsGrid = document.querySelector('.escorts-grid');
                        if (escortsGrid) {
                            escortsGrid.scrollIntoView({ 
                                behavior: 'smooth', 
                                block: 'start' 
                            });
                        }
                    }, 300);
                }
            });
        });

        // NOVO: Função para inicializar filtros
        function initializeFilters() {
            const filtersToggle = document.getElementById('filtersToggle');
            const filtersContent = document.getElementById('filtersContent');
            
            if (filtersToggle && filtersContent) {
                // Toggle dos filtros
                filtersToggle.addEventListener('click', function() {
                    const isActive = filtersContent.classList.contains('active');
                    
                    if (isActive) {
                        filtersContent.classList.remove('active');
                        filtersToggle.classList.remove('active');
                        filtersToggle.querySelector('span').textContent = 'Mostrar filtros';
                    } else {
                        filtersContent.classList.add('active');
                        filtersToggle.classList.add('active');
                        filtersToggle.querySelector('span').textContent = 'Ocultar filtros';
                    }
                });

                // Auto-aplicar filtros quando mudarem (opcional)
                const filterInputs = filtersContent.querySelectorAll('select, input[type="checkbox"]');
                filterInputs.forEach(input => {
                    input.addEventListener('change', function() {
                        // Auto-submit após delay para melhor UX
                        clearTimeout(window.filterTimeout);
                        window.filterTimeout = setTimeout(() => {
                            this.closest('form').submit();
                        }, 800);
                    });
                });

                // Verificar se há filtros ativos para mostrar a seção aberta
                const urlParams = new URLSearchParams(window.location.search);
                const hasActiveFilters = urlParams.get('sort_by') !== 'newest' && urlParams.get('sort_by') !== null ||
                                       urlParams.get('age_filter') !== 'all' && urlParams.get('age_filter') !== null ||
                                       urlParams.get('verified_only') === '1';

                if (hasActiveFilters) {
                    filtersContent.classList.add('active');
                    filtersToggle.classList.add('active');
                    filtersToggle.querySelector('span').textContent = 'Ocultar filtros';
                }
            }
        }

        // Close menu on escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeMobileMenu();
        });

        // Tornar funções globais
        window.toggleMobileCitiesDropdown = toggleMobileCitiesDropdown;
    </script>
</body>
</html>