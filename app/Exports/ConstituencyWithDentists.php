<?php

namespace App\Exports;

use App\Models\Constituency;
use Illuminate\Database\Eloquent\Builder;

class ConstituencyWithDentists extends StreamedCsvExport
{
    public function query(): Builder
    {
        return Constituency::query()
            ->orderBy('name')
            ->with('dentists');
    }

    public function map($row): array
    {
        $dentists = [];

        foreach ($row->dentists as $dentist) {
            $dentists[] = [
                $dentist->name,
                $dentist->formattedAddress(),
                $row->name,
                $row->gss_code,
            ];
        }

        return $dentists;
    }

    public function headings(): array
    {
        return [
            'name',
            'address',
            'constituency_name',
            'constituency_gss_code',
        ];
    }
}
