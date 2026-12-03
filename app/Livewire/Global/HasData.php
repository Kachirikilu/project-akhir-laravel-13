<?php

namespace App\Livewire\Global;

trait HasData
{
    protected const ALLOWED_SORT_DIRECTIONS = ['asc', 'desc'];

    public function mountHasData(): void
    {
        $this->sanitizeSortDirection();
        $this->sanitizeSortField();
    }

    public function updatedHasData(string $property, mixed $value): void
    {
        if ($property === 'sortDirection') {
            $this->sanitizeSortDirection((string) $value);
        }

        if ($property === 'sortField') {
            $this->sanitizeSortField($value);
        }
    }

    protected function sanitizeSortDirection(?string $value = null): void
    {
        $default = property_exists($this, 'sortDirectionDefault')
            ? $this->sortDirectionDefault
            : 'asc';

        $normalized = strtolower(trim((string) ($value ?? $this->sortDirection ?? $default)));

        $this->sortDirection = in_array($normalized, self::ALLOWED_SORT_DIRECTIONS, true)
            ? $normalized
            : $default;
    }

    protected function sanitizeSortField(mixed $value = null): void
    {
        if (! property_exists($this, 'sortField')) {
            return;
        }

        $allowedFields = $this->resolveAllowedSortFields();

        // Jika komponen tidak mendefinisikan daftar kolom, biarkan apa adanya
        if (empty($allowedFields)) {
            return;
        }

        $default = property_exists($this, 'sortFieldDefault')
            ? $this->sortFieldDefault
            : 'id';

        $rawField = $value ?? $this->sortField ?? $default;

        // Izinkan angka index kolom (1..N) jika komponen memakai index numerik
        if (is_numeric($rawField)) {
            $this->sortField = (int) $rawField;
            return;
        }

        $candidate = trim((string) $rawField);

        $this->sortField = in_array($candidate, $allowedFields, true)
            ? $candidate
            : $default;
    }

    /**
     * Mengumpulkan seluruh nama kolom & alias yang diizinkan dari komponen.
     */
    protected function resolveAllowedSortFields(): array
    {
        if (defined('static::ALLOWED_SORT_FIELDS') && is_array(static::ALLOWED_SORT_FIELDS)) {
            return static::ALLOWED_SORT_FIELDS;
        }

        $fields = [];

        if (defined('static::SORT_COLUMNS') && is_array(static::SORT_COLUMNS)) {
            foreach (static::SORT_COLUMNS as $cols) {
                if (is_array($cols)) {
                    $fields = array_merge($fields, array_values($cols));
                } else {
                    $fields[] = $cols;
                }
            }
        }

        if (defined('static::SORT_ALIASES') && is_array(static::SORT_ALIASES)) {
            $fields = array_merge($fields, array_keys(static::SORT_ALIASES));
            foreach (static::SORT_ALIASES as $aliasTargets) {
                if (is_array($aliasTargets)) {
                    $fields = array_merge($fields, $aliasTargets);
                }
            }
        }

        return array_values(array_unique($fields));
    }
}