<?php

namespace App\Http\Controllers;

use Illuminate\Pagination\LengthAwarePaginator;

abstract class Controller
{
    /**
     * Meta paginator untuk props Inertia (PaginatorMeta di frontend).
     * Jangan pakai $paginator->only(...) — method itu tidak ada di paginator,
     * jatuh ke __call dan mengembalikan collection kosong.
     */
    protected function paginatorMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'per_page' => $paginator->perPage(),
        ];
    }
}
