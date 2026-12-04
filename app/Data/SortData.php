<?php

namespace App\Data;

use Illuminate\Http\Request;

/**
 * The sorting a paginated listing was asked for: the key of a column and
 * the direction. Each listing query maps the keys it allows to database
 * columns and falls back to its own order for any other key.
 */
readonly class SortData
{
    /**
     * @param  'asc'|'desc'  $direction
     */
    public function __construct(
        public ?string $column = null,
        public string $direction = 'asc',
    ) {
        //
    }

    /**
     * Read the sorting from the sort and direction query parameters; a
     * direction other than desc means ascending.
     */
    public static function fromRequest(Request $request): self
    {
        $column = $request->string('sort')->trim()->toString();

        return new self(
            $column !== '' ? $column : null,
            $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc',
        );
    }

    /**
     * Get the sorting as the listing filters, for the page to show it.
     *
     * @return array{sort: string|null, direction: string}
     */
    public function toFilters(): array
    {
        return ['sort' => $this->column, 'direction' => $this->direction];
    }
}
