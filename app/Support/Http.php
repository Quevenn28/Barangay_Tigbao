<?php

declare(strict_types=1);

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function json_success(string $message, array $data = []): never
{
    json_response(array_merge(['success' => true, 'message' => $message], $data));
}

function json_error(string $message, int $code = 400): never
{
    json_response(['success' => false, 'message' => $message], $code);
}
