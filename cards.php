<?php
$conn = new mysqli("localhost", "u333528817_escorts", "At081093@", "u333528817_escorts");

$type = $_GET['type'] ?? 'chica';
$filter = $_GET['filter'] ?? null;

// Condições de aprovação obrigatórias
$where = "type = ? AND status = 'approved' AND is_approved = 1";
$params = [$type];
$types = "s";

if ($filter === "super_vip") {
    $where .= " AND super_vip = 1";
} elseif ($filter === "vip") {
    $where .= " AND vip = 1 AND super_vip = 0";
} elseif ($filter === "top") {
    $where .= " AND top = 1 AND vip = 0 AND super_vip = 0";
} elseif ($filter === "others") {
    $where .= " AND super_vip = 0 AND vip = 0 AND top = 0";
}

$query = "SELECT * FROM escorts WHERE $where ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) return;
?>

<div class="escorts-grid">
<?php while ($row = $result->fetch_assoc()): 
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
?>
  <a href="perfil.php?id=<?= $row['id'] ?>" class="escort-card-link">
    <div class="escort-card <?= $cardClass ?>">
      <div class="escort-image">
        <!-- Imagem principal -->
        <img src="<?= htmlspecialchars($row['image_url']) ?>" 
             alt="<?= htmlspecialchars($row['name']) ?>"
             loading="lazy"
             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjMwMCIgdmlld0JveD0iMCAwIDMwMCAzMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIzMDAiIGhlaWdodD0iMzAwIiBmaWxsPSIjMzMzIi8+Cjx0ZXh0IHg9IjE1MCIgeT0iMTUwIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmaWxsPSIjNjY2IiBmb250LXNpemU9IjE2Ij5JbWFnZW0gbsOjbyBlbmNvbnRyYWRhPC90ZXh0Pgo8L3N2Zz4K'">

        <!-- Bandeira da nacionalidade -->
        <?php if (!empty($row['nationality'])): ?>
        <div class="escort-flag">
          <img src="https://flagcdn.com/w40/<?= strtolower(htmlspecialchars($row['nationality'])) ?>.png" 
               alt="<?= htmlspecialchars($row['nationality']) ?>"
               loading="lazy"
               onerror="this.style.display='none'">
        </div>
        <?php endif; ?>

        <!-- Badges de classificação - SEMPRE EXIBIR APENAS UM EM HIERARQUIA -->
        <?php if (!empty($row['super_vip'])): ?>
          <div class="escort-badge super-vip">SUPER VIP</div>
        <?php elseif (!empty($row['vip'])): ?>
          <div class="escort-badge vip">VIP</div>
        <?php elseif (!empty($row['top'])): ?>
          <div class="escort-badge top">TOP</div>
        <?php endif; ?>

        <!-- Badge de verificação - SEMPRE SEPARADO -->
        <?php if (!empty($row['verificado'])): ?>
          <div class="escort-badge verificado"><i class="fas fa-check-circle"></i></div>
        <?php endif; ?>

        <!-- Badges de contato - SEMPRE SEPARADOS -->
        <?php if (!empty($row['telegram'])): ?>
          <div class="escort-badge telegram"><i class="fab fa-telegram"></i></div>
        <?php endif; ?>

        <?php if (!empty($row['phone'])): ?>
          <div class="escort-badge whatsapp"><i class="fab fa-whatsapp"></i></div>
        <?php endif; ?>
      </div>

      <div class="escort-info">
        <!-- NOME E IDADE SEPARADOS -->
        <div class="escort-title">
          <h3 class="escort-name"><?= htmlspecialchars($row['name']) ?></h3>
          <span class="escort-age"><?= $age ?> años</span>
        </div>
        
        <!-- LOCALIZAÇÃO COMPLETA -->
        <div class="escort-location">
          <i class="fas fa-map-marker-alt"></i>
          <span><?= htmlspecialchars($location) ?></span>
        </div>
        
        <!-- ZONA SEPARADA -->
        <?php if ($zone): ?>
        <div class="escort-zone"><?= htmlspecialchars($zone) ?></div>
        <?php endif; ?>
        
        <!-- TELEFONE -->
        <?php if ($phone): ?>
        <div class="escort-phone">
          <i class="fab fa-whatsapp"></i>
          <span><?= htmlspecialchars($phone) ?></span>
        </div>
        <?php endif; ?>

        <!-- STATUS ONLINE -->
        <div class="escort-status">
          <div class="status-online"></div>
          <span class="status-text">Online</span>
        </div>
      </div>
    </div>
  </a>
<?php endwhile; ?>
</div>

<style>
/* ===============================================
   CSS OTIMIZADO PARA PERFORMANCE MOBILE
   =============================================== */

/* Grid principal - otimizado */
.escorts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 280px));
    gap: 1rem;
    padding: 1rem 0;
    max-width: 1400px;
    margin: 0 auto;
    justify-content: center;
}

/* Link wrapper - garantindo cliques */
.escort-card-link {
    text-decoration: none;
    color: inherit;
    display: block;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

/* Card principal - OTIMIZADO */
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

/* ===== BORDAS COM GRADIENTES CORRESPONDENTES ===== */

/* Super VIP - Gradiente vermelho igual ao título */
.escort-card.super-vip {
    border: 3px solid transparent;
    background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
               linear-gradient(135deg, #ff0844, #ff6b6b) border-box;
    box-shadow: 0 5px 20px rgba(255, 8, 68, 0.3);
}

/* VIP - Gradiente laranja/amarelo igual ao título */
.escort-card.vip {
    border: 3px solid transparent;
    background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
               linear-gradient(135deg, #ff6b6b, #feca57) border-box;
    box-shadow: 0 5px 20px rgba(255, 107, 107, 0.2);
}

/* TOP - Gradiente amarelo/rosa igual ao título */
.escort-card.top {
    border: 3px solid transparent;
    background: linear-gradient(145deg, #2a2a2a, #1e1e1e) padding-box,
               linear-gradient(135deg, #feca57, #ff9ff3) border-box;
    box-shadow: 0 5px 20px rgba(254, 202, 87, 0.2);
}

/* Outras - Gradiente azul igual ao título */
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
.super-vip {
    background: #ff0844;
}

.vip {
    background: #ff6b6b;
}

.top {
    background: #feca57;
    color: #333;
}

.verificado {
    background: #48dbfb;
}

.telegram {
    background: #0088cc;
}

.whatsapp {
    background: #25D366;
}

/* RESPONSIVIDADE - OTIMIZADA */
@media (max-width: 1200px) {
    .escorts-grid {
        grid-template-columns: repeat(auto-fit, minmax(220px, 260px));
        gap: 0.8rem;
    }
    
    .escort-card {
        height: 460px;
    }
}

@media (max-width: 768px) {
    .escorts-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.6rem;
        padding: 0.5rem;
    }
    
    .escort-card {
        height: 420px;
        max-width: none;
    }
    
    .escort-image {
        height: 280px;
    }
    
    .escort-info {
        padding: 0.8rem;
        min-height: 120px;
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
}

@media (max-width: 480px) {
    .escorts-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
        padding: 0.5rem;
    }
    
    .escort-card {
        height: 360px;
        max-width: none;
        margin: 0;
    }
    
    .escort-image {
        height: 240px;
    }
    
    .escort-info {
        padding: 0.6rem;
        min-height: 100px;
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
    }
    
    .escort-location {
        font-size: 0.7rem;
        margin-bottom: 0.2rem;
    }
    
    .escort-zone {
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
}

/* GARANTIR CLIQUES - CRÍTICO */
.escort-card * {
    pointer-events: none;
}

.escort-card-link {
    pointer-events: auto;
}
</style>