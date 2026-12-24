<?php

namespace App\Livewire\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Sortir kolom dan pagination untuk <x-table>. Kolom yang sah = kunci $columns. */
trait SortsAndPaginates
{
    use WithPagination;

    #[Url(as: 'urut', except: '')]
    public string $sort = '';

    #[Url(as: 'arah', except: 'asc')]
    public string $dir = 'asc';

    public function sortBy(string $column): void
    {
        $this->dir = $this->sort === $column && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->resetPage();
    }

    /** Hook Livewire: filter apa pun yang berubah mengembalikan tabel ke halaman 1. */
    public function updatedSortsAndPaginates(): void
    {
        $this->resetPage();
    }

    /** Apakah salah satu teks memuat isi kotak pencarian ($search). */
    protected function matches(?string ...$texts): bool
    {
        return str_contains(mb_strtolower(implode(' ', $texts)), mb_strtolower(trim($this->search)));
    }

    protected function table(Collection $rows, array $columns, int $perPage = 10): LengthAwarePaginator
    {
        if (isset($columns[$this->sort]) && ($columns[$this->sort]['sort'] ?? true)) {
            // Nilai kosong selalu di akhir, apa pun arahnya.
            [$ada, $kosong] = $rows->partition(fn ($row) => $row['urut'][$this->sort] !== null);
            $rows = $ada->sortBy(fn ($row) => $row['urut'][$this->sort], SORT_REGULAR, $this->dir === 'desc')->concat($kosong);
        }
        $page = min($this->getPage(), max(1, (int) ceil($rows->count() / $perPage)));

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }
}
