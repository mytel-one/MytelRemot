<?php

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use App\MyTel\Api\Envelope;
use App\MyTel\Api\TenantApi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Shared base for the admin automation REST API. Responses follow one shape
 * (App\MyTel\Api\Envelope): {"code": 0, "data": ..., "message": ""} on success,
 * and on failure {"code": <HTTP status>, "data": null, "message": ...}, with
 * "errors" on 422. List endpoints add total, current, total_pages and per_page.
 */
abstract class AdminApiController extends Controller
{
    /** Standard page size cap for list endpoints. */
    protected const MAX_PAGE_SIZE = 200;

    protected const DEFAULT_PAGE_SIZE = 50;

    protected function ok(mixed $data = null, string $message = ''): JsonResponse
    {
        return Envelope::ok($data, $message);
    }

    protected function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return Envelope::created($data, $message);
    }

    /**
     * An error in the envelope; `code` is the HTTP status. Not for a 422: a
     * payload a route cannot accept goes through refuse(), so that every 422
     * of the API names its field in `errors`.
     */
    protected function fail(string $message, int $status = 400, ?int $code = null): JsonResponse
    {
        if ($status === 422) {
            throw new LogicException('A 422 goes through refuse(), which names its field in errors.');
        }

        return Envelope::error($status, $message, code: $code);
    }

    /** A payload the route cannot accept: 422 on one field, in the one validation shape. */
    protected function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /** Envelope a paginator into {code,data,total,current,total_pages,per_page,message}. */
    protected function paginated(LengthAwarePaginator $page, callable $transform): JsonResponse
    {
        return Envelope::paginated($page, collect($page->items())->map($transform)->values()->all());
    }

    /** A list page in the one shape: the query and one row mapper. */
    protected function paginate(Request $request, Builder|Relation $query, callable $transform): JsonResponse
    {
        return $this->paginated($query->paginate($this->perPage($request)), $transform);
    }

    /** Rows per page: page_size or per_page, 50 unless given, never below 1 or above the cap. */
    protected function perPage(Request $request): int
    {
        $raw = $request->query('page_size', $request->query('per_page', self::DEFAULT_PAGE_SIZE));

        return is_numeric($raw) ? max(1, min((int) $raw, self::MAX_PAGE_SIZE)) : self::DEFAULT_PAGE_SIZE;
    }

    /** The account behind the request's token (guaranteed present once the token check, ApiAuth, has passed). */
    protected function actor(Request $request): User
    {
        return TenantApi::actor($request);
    }

    /** The `organization` list filter; a platform administrator's choice only. */
    protected function organizationFilter(Request $request, Builder $query): Builder
    {
        return TenantApi::organizationFilter($request, $query);
    }

    /**
     * The validated fields an update sends, as sent. A field that was left out
     * is absent here too, so the row keeps its value; an explicit null is kept
     * as the null that clears it. (`$data['x'] ?? $row->x` would not tell the
     * two apart.)
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    protected function changes(array $data, array $fields): array
    {
        return array_intersect_key($data, array_flip($fields));
    }

    /** The ApiToken behind this request (guaranteed present once the token check, ApiAuth, has passed). */
    protected function token(Request $request): ApiToken
    {
        return $request->attributes->get('api_token');
    }
}
