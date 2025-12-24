<?php

namespace App\Exports;

use App\Models\Relawan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RelawanExport implements FromCollection, WithHeadings
{
    protected $koordinatorId;

    // Tambahkan constructor
    public function __construct($koordinatorId = null)
    {
        $this->koordinatorId = $koordinatorId;
    }

    public function collection()
    {
        $query = Relawan::with(['user', 'koordinator', 'village'])->whereHas('user');

        // Kalau ada koordinatorId, filter relawan berdasarkan koordinator
        if ($this->koordinatorId) {
            $query->where('koordinator_id', $this->koordinatorId);
        }

        return $query->get()->map(function ($relawan) {
            return [
                'nama_relawan'     => $relawan->nama,
                'email'            => $relawan->user->email,
                'password'         => $relawan->user->plain_password,
                'nama_koordinator' => $relawan->koordinator->nama,
                'kelurahan'        => $relawan->village->village,
            ];
        })->values();
    }

    public function headings(): array
    {
        return ['Nama Relawan','Email','Password','Nama Koordinator','Kelurahan'];
    }
}
