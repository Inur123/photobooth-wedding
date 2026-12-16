<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * @param  LengthAwarePaginator<int, covariant Model>  $page
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}
     */
    protected function pageInfo(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
        ];
    }

    protected function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /**
     * @param  Builder<Contribution>  $query
     * @return LengthAwarePaginator<int, Contribution>
     */
    protected function paginateContributions(Builder $query, int $perPage): LengthAwarePaginator
    {
        // Page through the index before fetching the messages and media for these IDs.
        $query->latest()->latest('id');
        $page = $this->paginateWithinRange((clone $query)->select(['id', 'created_at']), $perPage);
        if ($page->isNotEmpty()) {
            $page->setCollection($query->whereKey($page->getCollection()->pluck('id'))->get());
        }

        return $page;
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return LengthAwarePaginator<int, T>
     */
    protected function paginateWithinRange(Builder $query, int $perPage): LengthAwarePaginator
    {
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(LengthAwarePaginator::resolveCurrentPage(), $lastPage);

        return $query->paginate($perPage, page: $page, total: $total)->withQueryString();
    }
}
