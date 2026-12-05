<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AuditLogQueryService
{
    /**
     * Retrieve filtered and paginated audit logs.
     *
     * @param array{
     *     user_id?: int|string|null,
     *     module?: string|null,
     *     event?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     */
    public function paginated(
        array $filters,
        int $perPage = 15
    ): LengthAwarePaginator {
        $normalizedFilters = $this->normalizeFilters($filters);

        // Prevent invalid or excessively large pagination requests.
        $perPage = max(1, min($perPage, 100));

        $query = AuditLog::query()
            ->with('user');

        if ($normalizedFilters['user_id'] !== null) {
            $query->where(
                'user_id',
                $normalizedFilters['user_id']
            );
        }

        if ($normalizedFilters['module'] !== null) {
            $query->where(
                'module',
                $normalizedFilters['module']
            );
        }

        if ($normalizedFilters['event'] !== null) {
            $query->where(
                'event',
                $normalizedFilters['event']
            );
        }

        if ($normalizedFilters['date_from'] !== null) {
            $dateFrom = Carbon::parse(
                $normalizedFilters['date_from']
            )->startOfDay();

            $query->where('created_at', '>=', $dateFrom);
        }

        if ($normalizedFilters['date_to'] !== null) {
            $dateTo = Carbon::parse(
                $normalizedFilters['date_to']
            )->endOfDay();

            $query->where('created_at', '<=', $dateTo);
        }

        return $query
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->appends($this->filledFilters($normalizedFilters));
    }

    /**
     * Retrieve users available for audit-log filtering.
     *
     * @return EloquentCollection<int, User>
     */
    public function users(): EloquentCollection
    {
        return User::query()
            ->orderBy('name')
            ->orderBy('email')
            ->get();
    }

    /**
     * Retrieve distinct audit-log modules.
     *
     * @return Collection<int, string>
     */
    public function modules(): Collection
    {
        return AuditLog::query()
            ->select('module')
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');
    }

    /**
     * Retrieve distinct audit-log events.
     *
     * @return Collection<int, string>
     */
    public function events(): Collection
    {
        return AuditLog::query()
            ->select('event')
            ->whereNotNull('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');
    }

    /**
     * Normalize supported audit-log filters.
     *
     * Unsupported filter keys are deliberately excluded.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     user_id: int|string|null,
     *     module: string|null,
     *     event: string|null,
     *     date_from: string|null,
     *     date_to: string|null
     * }
     */
    public function normalizeFilters(array $filters): array
    {
        return [
            'user_id' => $this->normalizeValue(
                $filters['user_id'] ?? null
            ),

            'module' => $this->normalizeString(
                $filters['module'] ?? null
            ),

            'event' => $this->normalizeString(
                $filters['event'] ?? null
            ),

            'date_from' => $this->normalizeString(
                $filters['date_from'] ?? null
            ),

            'date_to' => $this->normalizeString(
                $filters['date_to'] ?? null
            ),
        ];
    }

    /**
     * Normalize a filter value.
     */
    private function normalizeValue(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value;
    }

    /**
     * Normalize optional string filters.
     */
    private function normalizeString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Remove empty filters before appending them to pagination links.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function filledFilters(array $filters): array
    {
        return array_filter(
            $filters,
            static fn (mixed $value): bool =>
                $value !== null && $value !== ''
        );
    }
}
