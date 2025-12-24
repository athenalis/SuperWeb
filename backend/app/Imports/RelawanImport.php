<?php

namespace App\Imports;

use App\Models\Relawan;
use App\Models\User;
use App\Models\Ormas;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;

class RelawanImport implements ToCollection, WithHeadingRow
{
    public int $successCount = 0;
    public array $failedRows = [];
    public array $createdAccounts = [];

    public function collection(Collection $rows)
    {
        $user = auth()->user();
        $koordinator = $user->koordinator;

        if (!$koordinator) {
            throw new \Exception('Akun koordinator tidak valid');
        }

        $expectedHeaders = ['nama', 'nik', 'no_hp', 'alamat', 'tps', 'ormas'];

        // normalisasi header
        $excelHeaders = collect($rows->first()->keys())
            ->map(fn($h) => strtolower(trim($h)))
            ->toArray();

        // cek missing header
        $missingHeaders = array_diff($expectedHeaders, $excelHeaders);
        if (!empty($missingHeaders)) {
            throw new \Exception("Header Excel tidak lengkap atau typo: " . implode(', ', $missingHeaders));
        }

        // loop data
        foreach ($rows as $index => $row) {
            $excelRowNumber = $index + 2;
            $errors = [];

            $row = collect($row)->mapWithKeys(function($value, $key) {
                return [strtolower(trim($key)) => trim($value)];
            })->toArray();

            // validasi
            if (empty($row['nama'])) $errors[] = 'Nama wajib diisi';
            if (empty($row['nik'])) $errors[] = 'NIK wajib diisi';
            if (empty($row['no_hp'])) $errors[] = 'No HP wajib diisi';
            if (empty($row['alamat'])) $errors[] = 'Alamat wajib diisi';
            if (empty($row['tps'])) $errors[] = 'TPS wajib diisi';

            // nik unique
            if (!empty($row['nik']) && User::where('nik', $row['nik'])->exists()) {
                $errors[] = 'NIK sudah terdaftar';
            }

            // ormas
            $ormasId = null;
            if (!empty($row['ormas'])) {
                $ormasName = strtoupper($row['ormas']);
                $ormas = Ormas::whereRaw('UPPER(nama_ormas) = ?', [$ormasName])->first();
                if (!$ormas) {
                    $errors[] = "Ormas '{$row['ormas']}' tidak ditemukan";
                } else {
                    $ormasId = $ormas->id;
                }
            }

            // Ntps 3 digit
            $tpsNormalized = !empty($row['tps']) ? str_pad($row['tps'], 3, '0', STR_PAD_LEFT) : null;

            // skip jika ada error
            if (!empty($errors)) {
                $this->failedRows[] = [
                    'row'    => $excelRowNumber,
                    'nama'   => $row['nama'] ?? '-',
                    'errors' => $errors,
                ];
                continue;
            }

            // simpan ke db
            DB::beginTransaction();
            try {
                $nameClean = strtolower(str_replace(' ', '', $row['nama']));
                $email = $nameClean . rand(1000, 9999) . '@gmail.com';
                $passwordPlain = $nameClean . rand(1000, 9999);

                $userRelawan = User::create([
                    'name'           => $row['nama'],
                    'nik'            => $row['nik'],
                    'email'          => $email,
                    'password'       => Hash::make($passwordPlain),
                    'plain_password' => $passwordPlain,
                    'role'           => 'relawan',
                    'status'         => 'inactive',
                ]);

                Relawan::create([
                    'user_id'        => $userRelawan->id,
                    'koordinator_id' => $koordinator->id,
                    'ormas_id'       => $ormasId,
                    'province_code'  => $koordinator->province_code,
                    'city_code'      => $koordinator->city_code,
                    'district_code'  => $koordinator->district_code,
                    'village_code'   => $koordinator->village_code,
                    'nama'           => $row['nama'],
                    'nik'            => $row['nik'],
                    'no_hp'          => $row['no_hp'],
                    'alamat'         => $row['alamat'],
                    'tps'            => $tpsNormalized,
                    'status'         => 'inactive',
                ]);

                DB::commit();

                $this->successCount++;
                $this->createdAccounts[] = [
                    'nama'     => $row['nama'],
                    'email'    => $email,
                    'password' => $passwordPlain,
                ];

            } catch (\Throwable $e) {
                DB::rollBack();
                $this->failedRows[] = [
                    'row'    => $excelRowNumber,
                    'nama'   => $row['nama'] ?? '-',
                    'errors' => [$e->getMessage()],
                ];
            }
        }
    }
}
