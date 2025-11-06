<?php
session_start();
require 'vendor/autoload.php';
require 'config.php'; // conexão com banco e stripe keys

// Verifica se é escort
if (empty($_SESSION['is_escort']) || $_SESSION['is_escort'] != 1) {
    header("Location: dashboard.php");
    exit;
}

// Planos disponíveis
$plans = [
    ["name" => "Plan de 7 días", "price" => 10, "days" => 7],   // €10
    ["name" => "Plan de 15 días", "price" => 18, "days" => 15], // €18
    ["name" => "Plan de 30 díass", "price" => 30, "days" => 30], // €30
];
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Planos de Assinatura</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="container">
        <h2>Escolha seu plano</h2>
        <div class="planos">
            <?php foreach ($plans as $plan): ?>
                <div class="plano-card">
                    <h3><?= $plan['name'] ?></h3>
                    <p><strong><?= $plan['days'] ?> dias</strong></p>
                    <p>Preço: €<?= $plan['price'] ?></p>
                    <form action="stripe_checkout.php" method="POST">
                        <input type="hidden" name="plan_name" value="<?= $plan['name'] ?>">
                        <input type="hidden" name="price" value="<?= $plan['price'] ?>">
                        <input type="hidden" name="days" value="<?= $plan['days'] ?>">
                        <button type="submit" class="btn">Assinar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
