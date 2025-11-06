<?php
/**
 * Configuração dos Planos (Stripe) - Somente ESCORTS
 * Você pode alterar preços aqui ou via variáveis de ambiente (PRICE_*).
 */
$PLAN_DURATIONS = [7, 15, 30];

$PLAN_PRICING = [
    'super_vip' => [
        'label' => 'Super VIP',
        7  => floatval(getenv('PRICE_SUPER_VIP_7') ?: 99.90),
        15 => floatval(getenv('PRICE_SUPER_VIP_15') ?: 199.90),
        30 => floatval(getenv('PRICE_SUPER_VIP_30') ?: 299.90),
    ],
    'vip' => [
        'label' => 'VIP',
        7  => floatval(getenv('PRICE_VIP_7') ?: 79.90),
        15 => floatval(getenv('PRICE_VIP_15') ?: 159.90),
        30 => floatval(getenv('PRICE_VIP_30') ?: 239.90),
    ],
    'top' => [
        'label' => 'Top',
        7  => floatval(getenv('PRICE_TOP_7') ?: 49.90),
        15 => floatval(getenv('PRICE_TOP_15') ?: 99.90),
        30 => floatval(getenv('PRICE_TOP_30') ?: 149.90),
    ],
];

// Flags que controlam os badges/ordem nos cards de escorts
$PLAN_ESCORT_FLAGS = [
    'super_vip' => ['super_vip' => 1, 'vip' => 0, 'top' => 0],
    'vip'       => ['super_vip' => 0, 'vip' => 1, 'top' => 0],
    'top'       => ['super_vip' => 0, 'vip' => 0, 'top' => 1],
];

$STRIPE_CURRENCY = 'eur';
$STRIPE_LOCALE   = 'pt-BR';
