<?php
namespace App\Services\Contracts;

interface CatalogProvider
{
    /** @return array<int, array<string, mixed>> */
    public function search(string $query): array;

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array;
}
