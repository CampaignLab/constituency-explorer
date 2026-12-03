<?php

namespace App\Exports;

use App\Models\Constituency;
use Illuminate\Database\Eloquent\Builder;

class ConstituencyWithSchools extends StreamedCsvExport
{
    public function query(): Builder
    {
        return Constituency::query()
            ->orderBy('name')
            ->orderBy('id')
            ->with('schools');
    }

    public function map($row): array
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
}
