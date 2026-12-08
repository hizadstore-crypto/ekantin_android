<?php

namespace App\Imports;

use App\Models\Santri;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Illuminate\Support\Facades\DB;

class SantriImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError, SkipsOnFailure
{
    use SkipsErrors, SkipsFailures;

    public $imported = 0;
    public $skipped = 0;

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Skip jika nomor induk kosong
        if (empty($row['nomor_induk'])) {
            $this->skipped++;
            return null;
        }

        // Cek apakah nomor induk sudah ada
        $exists = Santri::where('nomor_induk', $row['nomor_induk'])->exists();
        if ($exists) {
            $this->skipped++;
            return null;
        }

        $this->imported++;

        // Map status_hutang: diizinkan, belum_diizinkan, diblokir
        $statusHutang = 'belum_diizinkan';
        if (isset($row['status_hutang'])) {
            $val = strtolower(trim($row['status_hutang']));
            if (in_array($val, ['diizinkan', 'boleh', 'ya', 'yes'])) {
                $statusHutang = 'diizinkan';
            } elseif (in_array($val, ['diblokir', 'blokir', 'block'])) {
                $statusHutang = 'diblokir';
            }
        }

        return new Santri([
            'nomor_induk' => $row['nomor_induk'],
            'nama' => $row['nama'],
            'kelas_kamar' => $row['kelas_kamar'] ?? null,
            'nama_orang_tua' => $row['nama_orang_tua'] ?? null,
            'no_hp_orang_tua' => $row['no_hp_orang_tua'] ?? null,
            'saldo' => $row['saldo'] ?? 0,
            'status_hutang' => $statusHutang,
            'batas_hutang' => $row['batas_hutang'] ?? 0,
            'is_active' => !isset($row['status']) || strtolower($row['status']) != 'nonaktif',
        ]);
    }

    public function rules(): array
    {
        return [
            'nomor_induk' => 'required|unique:santri,nomor_induk',
            'nama' => 'required|string|max:255',
            'saldo' => 'nullable|numeric',
            'batas_hutang' => 'nullable|numeric',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nomor_induk.required' => 'Nomor induk wajib diisi',
            'nomor_induk.unique' => 'Nomor induk sudah terdaftar',
            'nama.required' => 'Nama wajib diisi',
        ];
    }
}
