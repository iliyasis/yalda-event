<?php
function json_out(array $data, int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store'); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
}
function json_error(string $message, int $status=400): never { json_out(['ok'=>false,'error'=>$message],$status); }
function input_json(): array {
    $data=json_decode(file_get_contents('php://input') ?: '{}',true);
    return is_array($data) ? $data : [];
}
function require_method(string $method): void { if (($_SERVER['REQUEST_METHOD'] ?? '')!==$method) json_error('روش درخواست پشتیبانی نمی‌شود.',405); }
function fa_digits(string|int $value): string {
    return strtr((string)$value,['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}
