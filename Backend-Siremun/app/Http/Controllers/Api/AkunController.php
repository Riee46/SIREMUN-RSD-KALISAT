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
    public function index(Request $request)
    {
        $query = Akun::with('pegawai');

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('profesi', 'like', "%{$search}%")
                    ->orWhereHas('pegawai', function ($sub) use ($search) {
                        $sub->where('nama_pegawai', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%")
                            ->orWhere('profesi', 'like', "%{$search}%");
                    });
            });
        }

        $akunList = $query->orderBy('id_akun', 'asc')->get()->map(function (Akun $akun) {
            return $this->formatResponseAkun($akun);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar akun pengguna berhasil dimuat.',
            'data' => $akunList
        ], 200);
    }

    public function store(Request $request)
    {
        // Normalisasi nama field konfirmasi password dari FE
        $konfirmasiPassword = $request->input('konfirmasi_password') ?? $request->input('password_confirmation');

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:150',
            'nik' => 'required|string|max:20|unique:akun,nik',
            'profesi' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:akun,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai|unique:akun,id_pegawai',
            'no_wa' => 'nullable|string|max:20',
        ], [
            'nama.required' => 'Harap Lengkapi Semua Kolom! Nama wajib diisi.',
            'nik.required' => 'Harap Lengkapi Semua Kolom! NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan',
            'profesi.required' => 'Harap Lengkapi Semua Kolom! Profesi wajib diisi.',
            'email.required' => 'Harap Lengkapi Semua Kolom! Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Harap Lengkapi Semua Kolom! Password wajib diisi.',
            'password.min' => 'Password Tidak Valid! Minimal 6 karakter.',
            'role.required' => 'Harap Lengkapi Semua Kolom! Role wajib diisi.',
            'role.in' => 'Role harus bernilai super_admin, ketua_remunerasi, atau user.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah memiliki akun terdaftar.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        // Validasi konfirmasi password sesuai UC28
        if ($konfirmasiPassword !== null && $request->password !== $konfirmasiPassword) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password dan konfirmasi password tidak sama'
            ], 422);
        }

        // Ambil data pegawai jika id_pegawai disertakan
        $pegawai = $request->filled('id_pegawai')
            ? Pegawai::find($request->id_pegawai)
            : null;

        // Tentukan nilai NIP agar tidak memicu error SQL 1364 (Field 'nip' doesn't have a default value)
        $nipValue = $request->input('nip')
            ?? ($pegawai->nip ?? null)
            ?? $request->nik;

        $dataSimpan = [
            'nama' => $request->nama,
            'nik' => $request->nik,
            'nip' => $nipValue,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'id_pegawai' => $request->id_pegawai,
        ];

        if (Schema::hasColumn('akun', 'profesi')) {
            $dataSimpan['profesi'] = $request->profesi;
        }

        // Sesuaikan dengan nama kolom WhatsApp di tabel akun (nomor_whatsapp / no_wa / no_hp)
        $noWa = $request->input('nomor_whatsapp') ?? $request->input('no_wa');
        if (!empty($noWa)) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $dataSimpan['nomor_whatsapp'] = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $dataSimpan['no_wa'] = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $dataSimpan['no_hp'] = $noWa;
            }
        }

        $akun = Akun::create($dataSimpan);

        // Sinkronkan nama & profesi ke tabel pegawai jika tertaut
        if ($request->filled('id_pegawai')) {
            Pegawai::where('id_pegawai', $request->id_pegawai)->update([
                'nama_pegawai' => $request->nama,
                'profesi' => $request->profesi,
            ]);
        }

        $akun->load('pegawai');

        return response()->json([
            'status' => 'success',
            'message' => 'Akun Berhasil Dibuat',
            'data' => $this->formatResponseAkun($akun)
        ], 201);
    }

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
            'data' => $this->formatResponseAkun($akun)
        ], 200);
    }

    public function update(Request $request, $id_akun)
    {
        $akun = Akun::with('pegawai')->find($id_akun);

        if (!$akun) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data akun tidak ditemukan.'
            ], 404);
        }

        // Ambil nilai input password dari berbagai variasi key yang mungkin dikirim FE
        $passwordLama = $request->input('password_lama') ?? $request->input('old_password');
        $passwordBaru = $request->input('password_baru') ?? $request->input('password') ?? $request->input('new_password');
        $konfirmasiPassword = $request->input('konfirmasi_password') ?? $request->input('password_confirmation');

        // 1. ALTERNATIVE FLOW UC30: PASSWORD LAMA KOSONG
        if (empty($passwordLama)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password lama wajib diisi untuk konfirmasi'
            ], 422);
        }

        // 2. ALTERNATIVE FLOW UC30: PASSWORD LAMA TIDAK SESUAI
        if (!Hash::check($passwordLama, $akun->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password lama yang anda masukkan tidak sesuai dengan kata sandi saat ini'
            ], 422);
        }

        // 3. ALTERNATIVE FLOW UC30: PASSWORD BARU & KONFIRMASI PASSWORD TIDAK SESUAI
        if (!empty($passwordBaru) || !empty($konfirmasiPassword)) {
            if ($passwordBaru !== $konfirmasiPassword) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Password dan konfirmasi password tidak sama'
                ], 422);
            }
            if (strlen($passwordBaru) < 6) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Password baru minimal terdiri dari 6 karakter.'
                ], 422);
            }
        }

        // Validasi atribut profil & akun lainnya
        $validator = Validator::make($request->all(), [
            'nama' => 'sometimes|required|string|max:150',
            'nik' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('akun', 'nik')->ignore($akun->id_akun, 'id_akun')],
            'profesi' => 'sometimes|required|string|max:100',
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('akun', 'email')->ignore($akun->id_akun, 'id_akun')],
            'role' => 'sometimes|required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => ['nullable', 'exists:pegawai,id_pegawai', Rule::unique('akun', 'id_pegawai')->ignore($akun->id_akun, 'id_akun')],
            'no_wa' => 'nullable|string|max:20',
        ], [
            'nama.required' => 'Nama pengguna tidak boleh kosong.',
            'nik.unique' => 'NIK sudah digunakan oleh akun lain.',
            'profesi.required' => 'Profesi tidak boleh kosong.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah tertaut ke akun lain.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        if ($request->user()->id_akun === $akun->id_akun && $request->filled('role') && $request->role !== 'super_admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat mengubah role akun Anda sendiri.'
            ], 422);
        }

        if ($request->filled('nama')) {
            $akun->nama = $request->nama;
        }
        if ($request->filled('nik')) {
            $akun->nik = $request->nik;
        }
        if ($request->filled('profesi') && Schema::hasColumn('akun', 'profesi')) {
            $akun->profesi = $request->profesi;
        }
        if ($request->filled('email')) {
            $akun->email = $request->email;
        }
        if ($request->filled('role')) {
            $akun->role = $request->role;
        }
        if ($request->exists('id_pegawai')) {
            $akun->id_pegawai = $request->id_pegawai;
        }
        if (!empty($passwordBaru)) {
            $akun->password = Hash::make($passwordBaru);
        }
        $noWa = $request->input('nomor_whatsapp') ?? $request->input('no_wa');
        if (!empty($noWa)) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $akun->nomor_whatsapp = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $akun->no_wa = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $akun->no_hp = $noWa;
            }
        }

        $akun->save();

        // Sinkronkan pembaruan nama & profesi ke tabel pegawai jika tertaut
        if ($akun->id_pegawai) {
            $updatePegawai = [];
            if ($request->filled('nama')) {
                $updatePegawai['nama_pegawai'] = $request->nama;
            }
            if ($request->filled('profesi')) {
                $updatePegawai['profesi'] = $request->profesi;
            }
            if (!empty($updatePegawai)) {
                Pegawai::where('id_pegawai', $akun->id_pegawai)->update($updatePegawai);
            }
        }

        $akun->load('pegawai');

        return response()->json([
            'status' => 'success',
            'message' => 'Data Akun Berhasil Diperbarui!',
            'data' => $this->formatResponseAkun($akun)
        ], 200);
    }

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

        $akun->tokens()->delete();
        $akun->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data Akun Berhasil Dihapus!'
        ], 200);
    }

    private function formatResponseAkun(Akun $akun): array
    {
        $profesi = $akun->profesi ?? ($akun->pegawai->profesi ?? '-');
        $nama = $akun->nama ?? ($akun->pegawai->nama_pegawai ?? '-');

        return [
            'id_akun' => $akun->id_akun,
            'nama' => $nama,
            'nik' => $akun->nik,
            'profesi' => $profesi,
            'email' => $akun->email ?? null,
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
    }
}
