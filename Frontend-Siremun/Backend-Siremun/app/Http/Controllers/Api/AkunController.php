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
                  ->orWhere('nip', 'like', "%{$search}%")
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
        $konfirmasiPassword = $request->input('konfirmasi_password')
            ?? $request->input('password_baru_confirmation')
            ?? $request->input('password_confirmation');
        $noWa = $request->input('nomor_whatsapp') ?? $request->input('no_wa');

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:150',
            'nik' => 'required|string|max:20|unique:akun,nik',
            'nip' => 'nullable|string|max:30',
            'profesi' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:akun,email',
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).{8,}$/'],
            'role' => 'required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai|unique:akun,id_pegawai',
        ], [
            'nama.required' => 'Harap Lengkapi Semua Kolom! Nama wajib diisi.',
            'nik.required' => 'Harap Lengkapi Semua Kolom! NIK wajib diisi.',
            'nik.unique' => 'NIK sudah digunakan.',
            'profesi.required' => 'Harap Lengkapi Semua Kolom! Profesi wajib diisi.',
            'email.required' => 'Harap Lengkapi Semua Kolom! Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Harap Lengkapi Semua Kolom! Password wajib diisi.',
            'password.min' => 'Password Baru minimal 8 karakter, termasuk huruf dan angka.',
            'password.regex' => 'Password Baru minimal 8 karakter, termasuk huruf dan angka.',
            'role.required' => 'Harap Lengkapi Semua Kolom! Role wajib diisi.',
            'role.in' => 'Role harus bernilai super_admin, ketua_remunerasi, atau user.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah memiliki akun terdaftar.',
        ]);

        $errors = $validator->errors()->toArray();

        if ($noWa !== null && $noWa !== '' && !preg_match('/^[0-9]{10,15}$/', (string) $noWa)) {
            $errors['nomor_whatsapp'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
            if ($request->has('no_wa')) {
                $errors['no_wa'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
            }
        }

        if ($konfirmasiPassword !== null && $request->password !== $konfirmasiPassword) {
            $errors['konfirmasi_password'] = ['Konfirmasi Password tidak sesuai.'];
        }

        if (!empty($errors)) {
            return response()->json([
                'status' => 'error',
                'message' => collect($errors)->flatten()->first(),
                'errors' => $errors
            ], 422);
        }

        $pegawai = $request->filled('id_pegawai')
            ? Pegawai::find($request->id_pegawai)
            : null;

        // NIP bersifat opsional (nullable): ambil dari input nip jika diisi, atau dari pegawai tertaut, atau null
        $nipValue = $request->filled('nip')
            ? $request->nip
            : ($pegawai->nip ?? null);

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

        // Sinkronkan nama, profesi, dan NIP (jika diisi) ke tabel pegawai jika tertaut
        if ($request->filled('id_pegawai')) {
            $updatePegawai = [
                'nama_pegawai' => $request->nama,
                'profesi' => $request->profesi,
            ];
            if ($request->filled('nip')) {
                $updatePegawai['nip'] = $request->nip;
            }
            Pegawai::where('id_pegawai', $request->id_pegawai)->update($updatePegawai);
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

        $passwordLama = $request->input('password_lama') ?? $request->input('old_password');
        $passwordBaru = $request->input('password_baru') ?? $request->input('password') ?? $request->input('new_password');
        $konfirmasiPassword = $request->input('konfirmasi_password')
            ?? $request->input('password_baru_confirmation')
            ?? $request->input('password_confirmation');
        $noWa = $request->input('nomor_whatsapp') ?? $request->input('no_wa');

        $validator = Validator::make($request->all(), [
            'nama' => 'sometimes|required|string|max:150',
            'nik' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('akun', 'nik')->ignore($akun->id_akun, 'id_akun')],
            'nip' => 'nullable|string|max:30',
            'profesi' => 'sometimes|required|string|max:100',
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('akun', 'email')->ignore($akun->id_akun, 'id_akun')],
            'role' => 'sometimes|required|in:super_admin,ketua_remunerasi,user',
            'id_pegawai' => ['nullable', 'exists:pegawai,id_pegawai', Rule::unique('akun', 'id_pegawai')->ignore($akun->id_akun, 'id_akun')],
        ], [
            'nama.required' => 'Nama pengguna tidak boleh kosong.',
            'nik.unique' => 'NIK sudah digunakan oleh akun lain.',
            'profesi.required' => 'Profesi tidak boleh kosong.',
            'email.required' => 'Format email tidak valid.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'id_pegawai.unique' => 'Pegawai tersebut sudah tertaut ke akun lain.',
        ]);

        $errors = $validator->errors()->toArray();

        // Validasi Nomor WhatsApp (10-15 digit)
        if ($noWa !== null && $noWa !== '' && !preg_match('/^[0-9]{10,15}$/', (string) $noWa)) {
            $errors['nomor_whatsapp'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
            if ($request->has('no_wa')) {
                $errors['no_wa'] = ['Nomor WhatsApp tidak valid. Gunakan 10–15 digit.'];
            }
        }

        // Validasi Password Lama (Wajib diisi & harus sesuai)
        if (empty($passwordLama) || !Hash::check($passwordLama, $akun->password)) {
            $errors['password_lama'] = ['Password Lama salah atau wajib diisi.'];
        }

        // Validasi Password Baru & Konfirmasi Password (Jika diisi)
        if (!empty($passwordBaru) || !empty($konfirmasiPassword)) {
            if (empty($passwordBaru) || !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', (string) $passwordBaru)) {
                $errors['password_baru'] = ['Password Baru minimal 8 karakter, termasuk huruf dan angka.'];
                if ($request->has('password') && !$request->has('password_baru')) {
                    $errors['password'] = ['Password Baru minimal 8 karakter, termasuk huruf dan angka.'];
                }
            }
            if ($passwordBaru !== $konfirmasiPassword) {
                $errors['konfirmasi_password'] = ['Konfirmasi Password tidak sesuai.'];
            }
        }

        if ($request->user()->id_akun === $akun->id_akun && $request->filled('role') && $request->role !== 'super_admin') {
            $errors['role'] = ['Anda tidak dapat mengubah role akun Anda sendiri.'];
        }

        if (!empty($errors)) {
            return response()->json([
                'status' => 'error',
                'message' => collect($errors)->flatten()->first(),
                'errors' => $errors
            ], 422);
        }

        if ($request->filled('nama')) {
            $akun->nama = $request->nama;
        }
        if ($request->filled('nik')) {
            $akun->nik = $request->nik;
        }
        if ($request->exists('nip')) {
            $akun->nip = $request->nip; // Boleh kosong (null) atau diisi string NIP baru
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
        if ($noWa !== null) {
            if (Schema::hasColumn('akun', 'nomor_whatsapp')) {
                $akun->nomor_whatsapp = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_wa')) {
                $akun->no_wa = $noWa;
            } elseif (Schema::hasColumn('akun', 'no_hp')) {
                $akun->no_hp = $noWa;
            }
        }

        $akun->save();

        // Sinkronkan pembaruan ke tabel pegawai jika tertaut
        if ($akun->id_pegawai) {
            $updatePegawai = [];
            if ($request->filled('nama')) {
                $updatePegawai['nama_pegawai'] = $request->nama;
            }
            if ($request->filled('profesi')) {
                $updatePegawai['profesi'] = $request->profesi;
            }
            if ($request->filled('nip')) {
                $updatePegawai['nip'] = $request->nip;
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
        $nip = $akun->nip ?? ($akun->pegawai->nip ?? null);

        return [
            'id_akun' => $akun->id_akun,
            'nama' => $nama,
            'nik' => $akun->nik,
            'nip' => $nip,
            'profesi' => $profesi,
            'email' => $akun->email ?? null,
            'role' => $akun->role,
            'nomor_whatsapp' => $akun->nomor_whatsapp ?? $akun->no_wa ?? $akun->no_hp ?? null,
            'no_wa' => $akun->nomor_whatsapp ?? $akun->no_wa ?? $akun->no_hp ?? null,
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
