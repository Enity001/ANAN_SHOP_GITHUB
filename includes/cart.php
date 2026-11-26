<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function parse_product_sizes(?string $sizesCsv): array {
    $raw = trim((string)$sizesCsv);
    if ($raw === '') {
        return ['Freesize'];
    }
    $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($s) => $s !== ''));
    return $parts ?: ['Freesize'];
}

function parse_product_colors(?string $colorsCsv): array {
    $raw = trim((string)$colorsCsv);
    if ($raw === '') {
        return ['Đen', 'Trắng'];
    }
    $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($c) => $c !== ''));
    return $parts ?: ['Đen', 'Trắng'];
}

function color_swatch_hex(string $colorName): string {
    $c = mb_strtolower(trim($colorName), 'UTF-8');
    if (str_contains($c, 'đen')) return '#222222';
    if (str_contains($c, 'trắng')) return '#ffffff';
    if (str_contains($c, 'navy') || str_contains($c, 'xanh than')) return '#1e3a5f';
    if (str_contains($c, 'xanh đậm')) return '#1d4e89';
    if (str_contains($c, 'xanh nhạt')) return '#7cb5ec';
    if (str_contains($c, 'xanh lá') || str_contains($c, 'rêu')) return '#3b7a57';
    if (str_contains($c, 'xanh')) return '#2b6cb0';
    if (str_contains($c, 'be') || str_contains($c, 'kem')) return '#e6d5b8';
    if (str_contains($c, 'xám') || str_contains($c, 'ghi')) return '#8d949b';
    if (str_contains($c, 'đỏ đô')) return '#75263c';
    if (str_contains($c, 'đỏ')) return '#c53030';
    if (str_contains($c, 'hồng')) return '#e879a0';
    if (str_contains($c, 'vàng')) return '#ecc94b';
    if (str_contains($c, 'nâu')) return '#7b4f36';
    if (str_contains($c, 'tím')) return '#805ad5';
    return '#b33a5b';
}

function cart_key(int $productId, string $size = '', string $color = ''): string {
    return $productId . '|' . trim($size) . '|' . trim($color);
}

function cart_parse_key(string $key): array {
    if (str_contains($key, '|')) {
        $parts = explode('|', $key, 3);
        return [(int)($parts[0] ?? 0), trim($parts[1] ?? ''), trim($parts[2] ?? '')];
    }
    if (str_contains($key, ':')) {
        [$idPart, $sizePart] = explode(':', $key, 2);
        return [(int)$idPart, trim($sizePart), ''];
    }
    return [(int)$key, '', ''];
}

function cart_total_for_product(int $productId, ?string $excludeKey = null): int {
    $sum = 0;
    foreach (($_SESSION['cart'] ?? []) as $k => $qty) {
        if ($excludeKey !== null && (string)$k === $excludeKey) {
            continue;
        }
        [$pid] = cart_parse_key((string)$k);
        if ($pid === $productId) {
            $sum += max(0, (int)$qty);
        }
    }
    return $sum;
}

function cart_count(): int {
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}

function cart_clear(): void {
    $_SESSION['cart'] = [];
}
