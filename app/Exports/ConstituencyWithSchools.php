<?php

namespace App\Exports;

use App\Models\Constituency;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams the CSV row by row instead of building a spreadsheet in memory:
 * the full export is too big for PhpSpreadsheet within a 128MB memory limit.
 */
class ConstituencyWithSchools
{
    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');

            $this->writeRow($out, $this->headings());

            foreach ($this->query()->lazy(100) as $constituency) {
                foreach ($this->map($constituency) as $row) {
                    $this->writeRow($out, $row);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function query(): Builder
    {
        return Constituency::query()
            ->orderBy('name')
            ->orderBy('id')
            ->with('schools');
    }

    public function map(Constituency $row): array
    {
        $schools = [];

        foreach ($row->schools as $school) {
            $schools[] = [
                $school->name,
                $school->phase_of_education?->getLabel(),
                $school->gender?->getLabel(),
                $row->name,
                $row->gss_code,
            ];
        }

        return $schools;
    }

    public function headings(): array
    {
        return [
            'name',
            'phase_of_education',
            'gender',
            'constituency_name',
            'constituency_gss_code',
        ];
    }

    /**
     * Quote every field, as the Laravel Excel CSV writer did, so the output is unchanged.
     *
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
