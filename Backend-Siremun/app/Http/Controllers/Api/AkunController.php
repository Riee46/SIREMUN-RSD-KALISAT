<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    /**
     * Menampilkan daftar seluruh akun pengguna beserta profil pegawainya
     */
    public function index(Request $request)
    {
        $query = Akun::with('pegawai');

        // Filter berdasarkan role (super_admin, ketua_remunerasi, user)
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Pencarian berdasarkan NIK, NIP, atau Nama Pegawai
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                  ->orWhereHas('pegawai', function ($sub) use ($search) {
                      $sub->where('nama_pegawai', 'like', "%{$search}%")
                          ->orWhere('nip', 'like', "%{$search}%");
                  });
            });
        }

        $akunList = $query->orderBy('id_akun', 'asc')->get()->map(function ($akun) {
            return [
                'id_akun' => $akun->id_akun,
                'nik' => $akun->nik,
                'role' => $akun->role,
                'no_wa' => $akun->no_wa ?? $akun->nomor_whatsapp ?? $akun->no_hp ?? null,
                'id_pegawai' => $akun->id_pegawai,
                'pegawai' => $akun->pegawai ? [
                    'id_pegawai' => $akun->pegawai->id_pegawai,
                    'nama_pegawai' => $akun->pegawai->nama_pegawai,
                    'nip' => $akun->pegawai->nip,
                    'profesi' => $akun->pegawai->profesi,
                    'unit_kerja' => $akun->pegawai->unit_kerja,
                ] : null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar akun pengguna berhasil dimuat.',
            'data' => $akunList
        ], 200);
    }

    /**
     * Membuat akun pengguna baru dan menautkannya ke data pegawai
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nik' => 'required|string|size:16|unique:akun,nik',
            'password' => 'required|string|min:6',
            'role' => 'required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai|unique:akun,id_pegawai',
            'no_wa' => 'nullable|string|max:20',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.size' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah terdaftar pada akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
            'role.in' => 'Role harus bernilai super_admin, ketua_remunerasi, atau user.',
            'id_pegawai.exists' => 'Data pegawai tidak ditemukan.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah memiliki akun terdaftar.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        $dataSimpan = [
            'nik' => $request->nik,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'id_pegawai' => $request->id_pegawai,
        ];

        // Isi kolom NIP jika ada constraint di tabel akun
        if (Schema::hasColumn('akun', 'nip')) {
            $pegawai = $request->filled('id_pegawai') ? Pegawai::find($request->id_pegawai) : null;
            $dataSimpan['nip'] = $pegawai->nip ?? $request->nik;
        }

        // Simpan nomor WhatsApp untuk fitur lupa password jika kolom tersedia di tabel akun
        if ($request->filled('no_wa')) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $dataSimpan['nomor_whatsapp'] = $request->no_wa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $dataSimpan['no_wa'] = $request->no_wa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $dataSimpan['no_hp'] = $request->no_wa;
            }
        }

        $akun = Akun::create($dataSimpan);
        $akun->load('pegawai');

        return response()->json([
            'status' => 'success',
            'message' => 'Akun pengguna baru berhasil dibuat.',
            'data' => [
                'id_akun' => $akun->id_akun,
                'nik' => $akun->nik,
                'role' => $akun->role,
                'id_pegawai' => $akun->id_pegawai,
                'pegawai' => $akun->pegawai,
            ]
        ], 201);
    }

    /**
     * Menampilkan detail satu akun pengguna
     */
    public function show($id_akun)
    {
        $akun = Akun::with('pegawai')->find($id_akun);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data akun tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail akun berhasil dimuat.',
            'data' => [
                'id_akun' => $akun->id_akun,
                'nik' => $akun->nik,
                'role' => $akun->role,
                'no_wa' => $akun->no_wa ?? $akun->nomor_whatsapp ?? $akun->no_hp ?? null,
                'id_pegawai' => $akun->id_pegawai,
                'pegawai' => $akun->pegawai,
            ]
        ], 200);
    }

    /**
     * Memperbarui data akun, role, penautan pegawai, atau reset password
     */
    public function update(Request $request, $id_akun)
    {
        $akun = Akun::find($id_akun);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data akun tidak ditemukan.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nik' => ['sometimes', 'required', 'string', 'size:16', Rule::unique('akun', 'nik')->ignore($akun->id_akun, 'id_akun')],
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => ['nullable', 'exists:pegawai,id_pegawai', Rule::unique('akun', 'id_pegawai')->ignore($akun->id_akun, 'id_akun')],
            'no_wa' => 'nullable|string|max:20',
        ], [
            'nik.size' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah digunakan oleh akun lain.',
            'password.min' => 'Password baru minimal terdiri dari 6 karakter.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah tertaut ke akun lain.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        // Cegah Super Admin menurunkan role akunnya sendiri agar tidak terkunci dari sistem
        if ($request->user()->id_akun === $akun->id_akun && $request->filled('role') && $request->role !== 'super_admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat mengubah role akun Anda sendiri.'
            ], 422);
        }

        if ($request->filled('nik')) {
            $akun->nik = $request->nik;
        }
        if ($request->filled('role')) {
            $akun->role = $request->role;
        }
        if ($request->exists('id_pegawai')) {
            $akun->id_pegawai = $request->id_pegawai;
            if (Schema::hasColumn('akun', 'nip') && $request->filled('id_pegawai')) {
                $peg = Pegawai::find($request->id_pegawai);
                if ($peg) {
                    $akun->nip = $peg->nip;
                }
            }
        }
        if ($request->filled('password')) {
            $akun->password = Hash::make($request->password);
        }
        if ($request->filled('no_wa')) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $akun->nomor_whatsapp = $request->no_wa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $akun->no_wa = $request->no_wa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $akun->no_hp = $request->no_wa;
            }
        }

        $akun->save();
        $akun->load('pegawai');

        return response()->json([
            'status' => 'success',
            'message' => 'Data akun pengguna berhasil diperbarui.',
            'data' => [
                'id_akun' => $akun->id_akun,
                'nik' => $akun->nik,
                'role' => $akun->role,
                'id_pegawai' => $akun->id_pegawai,
                'pegawai' => $akun->pegawai,
            ]
        ], 200);
    }

    /**
     * Menghapus akun pengguna
     */
    public function destroy(Request $request, $id_akun)
    {
        $akun = Akun::find($id_akun);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data akun tidak ditemukan.'
            ], 404);
        }

        if ($request->user()->id_akun === $akun->id_akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak dapat menghapus akun yang sedang digunakan login.'
            ], 422);
        }

        // Hapus token akses aktif milik akun sebelum menghapus data akun
        $akun->tokens()->delete();
        $akun->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Akun pengguna berhasil dihapus.'
        ], 200);
    }
}
