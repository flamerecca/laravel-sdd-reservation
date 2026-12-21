<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RFC 9457 Problem Details responses, matching docs/api/governance.md.
 */
final class Problem
{
    public const TYPE_BASE = 'https://reservation.example.com/problems/';

    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, string|int>  $headers
     */
    public static function make(Request $request, string $type, string $title, int $status, string $detail, array $extensions = [], array $headers = []): JsonResponse
    {
        return response()->json([
            'type' => self::TYPE_BASE.$type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $request->getPathInfo(),
            ...$extensions,
        ], $status, [...$headers, 'Content-Type' => 'application/problem+json']);
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public static function validation(Request $request, array $errors): JsonResponse
    {
        return self::make($request, 'validation-failed', '請求資料驗證失敗', 422, '有 '.count($errors).' 個欄位未通過驗證。', ['errors' => $errors]);
    }

    /**
     * @param  array<string, string|int>  $headers
     */
    public static function tooManyRequests(Request $request, array $headers): JsonResponse
    {
        return self::make($request, 'too-many-requests', '請求過於頻繁', 429, '請求次數超過限制，請依 Retry-After 標頭稍後再試。', headers: $headers);
    }

    public static function internalError(Request $request): JsonResponse
    {
        return self::make($request, 'internal-error', '伺服器發生錯誤', 500, '伺服器發生未預期的錯誤，請稍後再試。');
    }

    public static function notFound(Request $request): JsonResponse
    {
        return self::make($request, 'not-found', '找不到資源', 404, '找不到符合的資源。');
    }
}
