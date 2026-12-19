<?php
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function require_csrf(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) json_error('درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.', 419);
}
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function answer_digest(string $answer, string $mode): string {
    return hash_hmac('sha256', normalize_answer($answer, $mode), $GLOBALS['app']['answer_pepper']);
}
function rate_limit(string $key, int $max = 12, int $window = 60): void {
    $now = time(); $_SESSION['rates'][$key] = array_values(array_filter($_SESSION['rates'][$key] ?? [], fn($t)=>$t>$now-$window));
    if (count($_SESSION['rates'][$key]) >= $max) json_error('درخواست‌های زیادی ارسال شده؛ کمی بعد دوباره تلاش کنید.', 429);
    $_SESSION['rates'][$key][] = $now;
}
