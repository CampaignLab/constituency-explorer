<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A CSV export that is written to the response row by row, so memory use stays flat
 * however many rows there are. Laravel Excel builds the whole file in memory first,
 * which runs out of memory on the bigger site-wide exports.
 *
 * Subclasses define query(), headings() and map() as they would for Laravel Excel,
 * and the output is the same: every field quoted, one "\n" per row.
 */
abstract class StreamedCsvExport
{
    abstract public function query(): Builder;

    abstract public function headings(): array;

    /**
     * One row as an array, or several rows as an array of arrays (none if empty).
     */
    abstract public function map($row): array;

    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');

            $this->writeRow($out, $this->headings());

            foreach ($this->query()->lazy(100) as $model) {
                foreach ($this->rows($this->map($model)) as $row) {
                    $this->writeRow($out, $row);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Treat map()'s result as several rows when every value is an array, as Laravel Excel does.
     */
    private function rows(array $mapped): array
    {
        return count($mapped) === count(array_filter($mapped, 'is_array')) ? $mapped : [$mapped];
    }

    /**
     * @param  resource  $out
     */
    private function writeRow($out, array $fields): void
    {
        fwrite($out, implode(',', array_map(
            fn ($value) => '"'.str_replace('"', '""', (string) $value).'"',
            $fields,
        ))."\n");
    }
}
