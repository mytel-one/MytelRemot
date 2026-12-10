<?php

namespace App\MyTel\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * The one response shape of the automation API under /api/v1.
 *
 *   success   {code: 0, data, message}            (HTTP 201 when a row was created)
 *   a list    {code: 0, data: [rows], total, current, total_pages, per_page, message}
 *   an error  {code: <HTTP status>, data: null, message}  with `errors: {field: [message]}` on 422
 *
 * On an error `code` is the HTTP status, so a client may read either. Every
 * controller of the API answers through this class or through AdminApiController,
 * and JsonErrors folds whatever the framework would have answered into it.
 */
final class Envelope
{
    public static function ok(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        return response()->json(['code' => 0, 'data' => $data, 'message' => $message], $status);
    }

    public static function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return self::ok($data, $message, 201);
    }

    /** `code` is the HTTP status; a caller that documents another code for a status passes it. */
    public static function error(int $status, string $message, array $errors = [], array $headers = [], ?int $code = null): JsonResponse
    {
        $body = ['code' => $code ?? $status, 'data' => null, 'message' => $message];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, $headers);
    }

    /** @param  list<array<string, mixed>>  $rows */
    public static function paginated(LengthAwarePaginator $page, array $rows): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'data' => $rows,
            'total' => $page->total(),
            'current' => $page->currentPage(),
            'total_pages' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'message' => '',
        ]);
    }
}
