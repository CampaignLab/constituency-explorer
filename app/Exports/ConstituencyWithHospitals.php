<?php

namespace App\Exports;

use App\Models\Constituency;
use Illuminate\Database\Eloquent\Builder;

class ConstituencyWithHospitals extends StreamedCsvExport
{
    public function query(): Builder
    {
        return Constituency::query()
            ->orderBy('name')
            ->with('hospitals');
    }

    public function map($row): array
    {
        $hospitals = [];

        foreach ($row->hospitals as $hospital) {
            $hospitals[] = [
                $hospital->name,
                $hospital->formattedAddress(),
                $row->name,
                $row->gss_code,
            ];
        }

        return $hospitals;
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
