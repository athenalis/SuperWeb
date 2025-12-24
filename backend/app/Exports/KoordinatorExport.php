<?php

namespace App\Exports;

use App\Models\Coordinator;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class KoordinatorExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Coordinator::with(['user', 'village'])
            ->whereHas('user')
            ->get()
            ->map(function ($koor) {
                return [
                    'nama_koordinator' => $koor->nama,
                    'email' => $koor->user->email,
                    'password' => $koor->user->plain_password,
                    'kelurahan' => $koor->village?->village,
                ];
            })
            ->values();
    }

    public function headings(): array
    {
        return ['Nama','Email', 'Password', 'Kelurahan'];
    }
}
