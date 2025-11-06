# Integração Stripe + Correções de Dashboard

- Seção de planos (Super VIP, VIP, Top) com durações 7/15/30 **apenas para escorts** (`partials/planos_stripe.php`).
- Checkout seguro: `stripe_checkout.php` (preço calculado no servidor).
- Pós-pagamento: `stripe_success.php` atualiza `users.current_plan`, `users.plan_expires_at` e flags em `escorts`.
- Dashboard corrigida: cálculo de papel (escort/client/admin) com fallback, correção de "Membro desde".

## Configuração
1. Em `stripe_checkout.php` e `stripe_success.php`, troque `sk_test_TROQUE_SUA_CHAVE_AQUI` pela sua chave da Stripe.
2. PHP recomendado: 8.1+ com curl/json ativas.
3. Se precisar, personalize preços em `plans_config.php` ou via variáveis PRICE_* (se seu ambiente suportar).

Qualquer dúvida, me fale o erro exato que aparece na tela (ative display_errors temporariamente).
