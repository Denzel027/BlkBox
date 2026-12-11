<?php
const CART_MAX_QTY = 10;

function cart_start(): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function catalog(): array
{
    static $catalog = null;
    return $catalog ??= require __DIR__ . '/../config/catalog.php';
}

// Checks a panel + size (like "8x10") against the catalog. Returns details, or null if invalid.
function catalog_lookup(string $panel, string $sizeValue): ?array
{
    $c = catalog();
    if (!isset($c['panels'][$panel])) return null;

    foreach ($c['sizes'] as $label => $dim) {
        if ($dim['w'] . 'x' . $dim['h'] !== $sizeValue) continue;
        $price = $c['prices'][$panel][$label] ?? null;
        if ($price === null) return null;
        return [
            'panel'      => $panel,
            'size'       => $sizeValue,
            'panel_name' => $c['panels'][$panel]['name'],
            'size_label' => $label,
            'price'      => $price,
        ];
    }
    return null;
}

function cart_items(): array
{
    cart_start();
    $items = [];
    foreach ($_SESSION['cart'] ?? [] as $key => $line) {
        $info = catalog_lookup($line['panel'], $line['size']); // price always comes from the catalog
        if (!$info) continue;
        $qty = max(1, min(CART_MAX_QTY, (int) $line['qty']));
        $items[$key] = $info + ['key' => $key, 'qty' => $qty, 'subtotal' => $info['price'] * $qty];
    }
    return $items;
}

function cart_count(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) return 0;
    return array_sum(array_column(cart_items(), 'qty'));
}

function cart_total(): int
{
    return array_sum(array_column(cart_items(), 'subtotal'));
}

function cart_add(string $panel, string $size, int $qty = 1): ?string
{
    if (!catalog_lookup($panel, $size)) return 'That panel and size combination is not available.';
    cart_start();
    $key = $panel . '|' . $size;
    $current = $_SESSION['cart'][$key]['qty'] ?? 0;
    $_SESSION['cart'][$key] = [
        'panel' => $panel,
        'size'  => $size,
        'qty'   => min(CART_MAX_QTY, $current + max(1, $qty)),
    ];
    return null;
}

function cart_set_qty(string $key, int $qty): void
{
    cart_start();
    if (!isset($_SESSION['cart'][$key])) return;
    if ($qty < 1) { unset($_SESSION['cart'][$key]); return; }
    $_SESSION['cart'][$key]['qty'] = min(CART_MAX_QTY, $qty);
}

function cart_remove(string $key): void
{
    cart_start();
    unset($_SESSION['cart'][$key]);
}

function csrf_token(): string
{
    cart_start();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_valid(?string $token): bool
{
    cart_start();
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function money(int $n): string
{
    return '$' . number_format($n);
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}