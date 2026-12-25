<?php

namespace App\Livewire\Concerns;

use App\Support\Format;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Sortir kolom, pagination, dan dropdown filter untuk halaman daftar. Kolom yang sah = kunci $columns. */
trait SortsAndPaginates
{
    use WithPagination;

    #[Url(as: 'urut', except: '')]
    public string $sort = '';

    #[Url(as: 'arah', except: 'asc')]
    public string $dir = 'asc';

    /** Baris per halaman. */
    #[Url(except: '10')]
    public string $tampil = '10';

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

    protected function perPage(): int
    {
        return in_array($this->tampil, ['25', '50'], true) ? (int) $this->tampil : 10;
    }

    /** Baris yang cocok dengan semua dropdown. $row['saring']: nama properti dropdown => nilai baris itu. $kecuali: dropdown yang diabaikan. */
    protected function saring(Collection $rows, string $kecuali = ''): Collection
    {
        return $rows->filter(function (array $row) use ($kecuali) {
            foreach ($row['saring'] as $filter => $nilai) {
                if ($filter !== $kecuali && $this->$filter !== '' && (string) $nilai !== $this->$filter) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Pilihan satu dropdown beserta jumlahnya, atau [] bila tidak ada yang bisa dipilih. Jumlah mengikuti filter lain, jadi sama dengan isi tabel bila pilihannya diambil.
     *
     * @param  Collection<array-key, int>  $jumlah  nilai => jumlah baris
     * @param  iterable<array-key, string>  $nama  nilai => teks
     */
    protected function pilihan(string $filter, Collection $jumlah, iterable $nama): array
    {
        $nama = collect($nama);
        if ($nama->count() < 2 && $this->$filter === '') {
            return [];
        }

        return ['' => __('Semua').' ('.Format::angka($jumlah->sum()).')']
            + $nama->map(fn (string $teks, $nilai) => $teks.' ('.Format::angka($jumlah[$nilai] ?? 0).')')->all();
    }

    /** Pilihan dropdown $filter dari baris tabel yang sudah dicari tetapi belum disaring. */
    protected function pilihanDari(Collection $rows, string $filter, iterable $nama): array
    {
        return $this->pilihan($filter, $this->saring($rows, $filter)->countBy(fn (array $row) => (string) $row['saring'][$filter]), $nama);
    }

    protected function table(Collection $rows, array $columns, ?int $perPage = null): LengthAwarePaginator
    {
        $perPage ??= $this->perPage();
        if (isset($columns[$this->sort]) && ($columns[$this->sort]['sort'] ?? true)) {
            // Nilai kosong selalu di akhir, apa pun arahnya.
            [$ada, $kosong] = $rows->partition(fn ($row) => $row['urut'][$this->sort] !== null);
            $rows = $ada->sortBy(fn ($row) => $row['urut'][$this->sort], SORT_REGULAR, $this->dir === 'desc')->concat($kosong);
        }
        $page = min($this->getPage(), max(1, (int) ceil($rows->count() / $perPage)));

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }
}
