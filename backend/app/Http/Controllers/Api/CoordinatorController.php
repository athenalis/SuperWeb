<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coordinator;
use App\Models\CoordinatorHistory;
use App\Models\User;
use App\Helpers\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Exports\KoordinatorExport;
use App\Exports\KoordinatorDetailExport;
use App\Imports\KoordinatorImport;
use Maatwebsite\Excel\Facades\Excel;


class CoordinatorController extends Controller
{
    public function index(Request $request)
    {
        $query = Coordinator::with([
            'province:province_code,province',
            'city:city_code,city',
            'district:district_code,district',
            'village:village_code,village',
        ]);

        if ($request->city_code) {
            $query->where('city_code', $request->city_code);
        }

        if ($request->district_code) {
            $query->where('district_code', $request->district_code);
        }

        if ($request->village_code) {
            $query->where('village_code', $request->village_code);
        }

        if ($request->nama) {
            $query->where('nama', 'like', '%' . $request->nama . '%');
        }

        if ($request->nik) {
            $query->where('nik', 'like', '%' . $request->nik . '%');
        }

        if ($request->tps) {
            $query->where('tps', 'like', '%' . $request->tps . '%');
        }

        $koordinators = $query->get();

        if ($koordinators->isEmpty()) {
            return response()->json([
                'status'  => true,
                'message' => 'Belum ada data koordinator',
                'data'    => []
            ]);
        }

        return response()->json([
            'status' => true,
            'data' => $koordinators
        ]);
    }

    public function show($id)
    {
        $koordinator = Coordinator::with(['province', 'city', 'district', 'village', 'user'])->find($id);

        if (!$koordinator) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koordinator tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $koordinator
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama'           => 'required|string|max:255',
            'nik'            => 'required|digits:16|unique:koordinators,nik',
            'no_hp'          => 'required|digits_between:10,13|unique:koordinators,no_hp',
            'alamat'         => 'required|string|max:255',
            'tps'            => 'required|string|max:3',
            'province_code'  => 'required|exists:provinces,province_code',
            'city_code'      => 'required|exists:cities,city_code',
            'district_code'  => 'required|exists:districts,district_code',
            'village_code'   => 'required|exists:villages,village_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $countKoordinator = Coordinator::where('village_code', $request->village_code)->count();
        if ($countKoordinator >= 2) {
            return response()->json([
                'status' => false,
                'message' => 'Kelurahan ini sudah memiliki 2 koordinator'
            ], 422);
        }

        $result = DB::transaction(function () use ($request) {

            $nameClean = strtolower(str_replace(' ', '', $request->nama));
            $email = $nameClean . rand(1000, 9999) . '@gmail.com';
            $passwordPlain = $nameClean . rand(1000, 9999);

            $user = User::create([
                'name'           => $request->nama,
                'nik'            => $request->nik,
                'email'          => $email,
                'password'       => Hash::make($passwordPlain),
                'plain_password' => $passwordPlain,
                'role'           => 'koordinator',
                'status'         => 'inactive',
            ]);

            $koordinator = Coordinator::create([
                'user_id'        => $user->id,
                'province_code'  => $request->province_code,
                'city_code'      => $request->city_code,
                'district_code'  => $request->district_code,
                'village_code'   => $request->village_code,
                'nama'           => $request->nama,
                'nik'            => $request->nik,
                'no_hp'          => $request->no_hp,
                'alamat'         => $request->alamat,
                'tps'            => $request->tps,
                'status'         => 'inactive',
            ]);

            $koordinator->load(['province', 'city', 'district', 'village']);

            ActivityLogger::log([
                'action'      => 'CREATE',
                'target_type' => 'koordinator',
                'target_name' => $koordinator->nama,
                'meta' => [
                    'provinsi'  => $koordinator->province->province ?? null,
                    'kota'      => $koordinator->city->city ?? null,
                    'kecamatan' => $koordinator->district->district ?? null,
                    'kelurahan' => $koordinator->village->village ?? null,
                ]
            ]);

            return [
                'koordinator' => $koordinator,
                'email'       => $email,
                'password'    => $passwordPlain,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Koordinator berhasil dibuat',
            'data' => [
                'koordinator' => $result['koordinator'],
                'user' => [
                    'email'    => $result['email'],
                    'password' => $result['password'],
                ]
            ]
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $koordinator = Coordinator::find($id);
        if (!$koordinator) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koordinator tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama'        => 'required|string|max:255',
            'nik'         => 'required|digits:16|unique:koordinators,nik,' . $koordinator->id,
            'no_hp'       => 'required|digits_between:10,13|unique:koordinators,no_hp,' . $koordinator->id,
            'alamat'      => 'required|string|max:255',
            'tps'         => 'required|string|max:3',
            'province_code' => 'required|exists:provinces,province_code',
            'city_code'     => 'required|exists:cities,city_code',
            'district_code' => 'required|exists:districts,district_code',
            'village_code'  => 'required|exists:villages,village_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $oldData = $koordinator->only([
            'nama','nik','no_hp','alamat','tps','province_code','city_code','district_code','village_code'
        ]);

        $koordinator->update([
            'province_code' => $request->province_code,
            'city_code'     => $request->city_code,
            'district_code' => $request->district_code,
            'village_code'  => $request->village_code,
            'nama'        => $request->nama,
            'nik'         => $request->nik,
            'no_hp'       => $request->no_hp,
            'alamat'      => $request->alamat,
            'tps'         => $request->tps,
        ]);

        foreach ($oldData as $field => $oldValue) {
            $newValue = $request->$field;

            if ($oldValue != $newValue) {
                ActivityLogger::log([
                    'action'      => 'UPDATE',
                    'target_type' => 'koordinator',
                    'target_name' => $koordinator->nama,
                    'field'       => $field,
                    'old_value'   => $oldValue,
                    'new_value'   => $newValue,
                ]);
            }
        }

        if ($koordinator->user) {
            $koordinator->user->update([
                'name' => $request->nama,
                'nik'  => $request->nik
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Koordinator berhasil diperbarui',
            'data' => $koordinator
        ]);
    }

    public function destroy($id)
    {
        $koordinator = Coordinator::with(['village','district','city'])->find($id);
        if (!$koordinator) {
            return response()->json([
                'status' => 'error',
                'message' => 'Koordinator tidak ditemukan'
            ], 404);
        }

        $nama = $koordinator->nama;
        $wilayah = [
            'kelurahan' => $koordinator->village->nama ?? null,
            'kecamatan' => $koordinator->district->nama ?? null,
            'kota'      => $koordinator->city->nama ?? null,
        ];

        ActivityLogger::log([
            'action'      => 'DELETE',
            'target_type' => 'koordinator',
            'target_name' => $nama,
            'meta'        => $wilayah,
        ]);

        $koordinator->user?->delete();
        $koordinator->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Koordinator berhasil dihapus'
        ]);
    }

    public function exportAll()
    {
        ActivityLogger::log([
            'action'      => 'EXPORT',
            'target_type' => 'koordinator',
        ]);

        return Excel::download(
            new KoordinatorExport,
            'data-koordinator.xlsx'
        );
    }

public function import(Request $request)
{
    $request->validate([
        'file' => 'required|file|mimes:xls,xlsx'
    ]);

    $import = new KoordinatorImport;

    try {
        Excel::import($import, $request->file('file'));

        return response()->json([
            'status' => true,
            'message' => 'Import selesai',
            'data' => [
                'successCount' => $import->successCount,
                'failed_rows' => $import->failedRows,
                'created_accounts' => $import->createdAccounts,
            ]
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => false,
            'message' => 'Gagal import: ' . $e->getMessage()
        ], 500);
    }
}
}
