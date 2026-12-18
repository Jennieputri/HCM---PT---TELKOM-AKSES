<?php

namespace App\Http\Controllers;

use App\Models\AbsenModel;
use App\Models\AdministratorModel;
use App\Models\AuthModel;
use App\Models\HomeModel;
use App\Models\OperasionalModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AjaxController extends Controller
{
    private const APPROVAL_SORTABLE_COLUMNS = [
        'tb_employee.name',
        'tb_employee.created_at',
        'tb_employee.status',
    ];

    private const EMPLOYEE_SORTABLE_COLUMNS = [
        'tb_employee.name',
        'tb_employee.email',
        'tb_employee.number_phone',
        'tb_role.name',
        'tb_employee.status',
    ];

    private const ROLE_SORTABLE_COLUMNS = [
        'tb_role.name',
        'creator.name',
        'tb_role.updated_at',
    ];

    private const POSITION_SORTABLE_COLUMNS = [
        'tb_position.name',
        'creator.name',
        'tb_position.updated_at',
    ];

    private const ALAT_KERJA_SORTABLE_COLUMNS = [
        'holder.name',
        'tb_alat_kerja.kode_alat',
        'tb_alat_kerja.nama_alat',
        'tb_alat_kerja.tanggal_penyerahan',
        'tb_alat_kerja.kondisi',
        'tb_alat_kerja.status',
    ];

    private const STO_SORTABLE_COLUMNS = [
        'kode_sto',
        'nama_sto',
        'kecamatan',
        'alamat',
        'latitude',
        'status',
    ];

    private const APPROVAL_FILTER_RULES = [
        'pendaftar'       => 'nullable|string|max:100',
        'registered_from' => 'nullable|date',
        'registered_to'   => 'nullable|date|after_or_equal:filters.registered_from',
        'status'          => 'nullable|in:2,3',
    ];

    private const EMPLOYEE_FILTER_RULES = [
        'karyawan'     => 'nullable|string|max:100',
        'email'        => 'nullable|string|max:50',
        'number_phone' => 'nullable|string|max:15',
        'role_id'      => 'nullable|integer|min:1',
        'status'       => 'nullable|in:0,1,2,3',
    ];

    private const MASTER_DATA_FILTER_RULES = [
        'name'         => 'nullable|string|max:100',
        'created_by'   => 'nullable|string|max:100',
        'updated_from' => 'nullable|date',
        'updated_to'   => 'nullable|date|after_or_equal:filters.updated_from',
    ];

    private const ALAT_KERJA_FILTER_RULES = [
        'karyawan'     => 'nullable|string|max:100',
        'kode_alat'    => 'nullable|string|max:50',
        'nama_alat'    => 'nullable|string|max:100',
        'kondisi'      => 'nullable|in:Baik,Rusak',
        'status'       => 'nullable|in:Sudah Dikembalikan,Belum Dikembalikan',
        'tanggal_from' => 'nullable|date',
        'tanggal_to'   => 'nullable|date|after_or_equal:filters.tanggal_from',
    ];

    private const STO_FILTER_RULES = [
        'kode_sto'  => 'nullable|string|max:20',
        'nama_sto'  => 'nullable|string|max:100',
        'kecamatan' => 'nullable|string|max:100',
        'alamat'    => 'nullable|string|max:255',
        'koordinat' => 'nullable|string|max:30',
        'status'    => 'nullable|in:Aktif,Nonaktif',
    ];

    private const ABSEN_SORTABLE_COLUMNS = [
        'tb_absen.id',
        'tb_employee.name',
        'tb_absen.jenis',
        'tb_absen.tanggal_mulai',
        'tb_absen.tanggal_selesai',
        'tb_absen.nomor_dokumen',
        'tb_absen.status',
    ];

    private const ABSEN_FILTER_RULES = [
        'karyawan'        => 'nullable|string|max:100',
        'nomor_dokumen'   => 'nullable|string|max:50',
        'jenis'           => 'nullable|in:SPPD,Sakit,Cuti',
        'status'          => 'nullable|in:Menunggu,Disetujui,Ditolak',
        'tanggal_mulai'   => 'nullable|date',
        'tanggal_selesai' => 'nullable|date',
    ];

    private const ABSEN_SAVE_RULES = [
        'id'                           => 'nullable|integer|exists:tb_absen,id',
        'jenis'                        => 'required|in:SPPD,Sakit,Cuti',
        'jenis_cuti'                   => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|in:Tahunan,Besar,CAP,Sakit,Bersalin,Haid',
        'band'                         => 'exclude_unless:jenis,Cuti|nullable|string|max:100',
        'jabatan'                      => 'exclude_unless:jenis,Cuti|nullable|string|max:150',
        'unit_kerja'                   => 'exclude_unless:jenis,Cuti|nullable|string|max:150',
        'cuti_tanggal_mulai'           => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|date',
        'cuti_tanggal_selesai'         => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|date|after_or_equal:cuti_tanggal_mulai',
        'alamat_selama_cuti'           => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|string|max:5000',
        'telepon_cuti'                 => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|string|max:20',
        'perjalanan_berangkat_mulai'   => 'exclude_unless:jenis,Cuti|nullable|date',
        'perjalanan_berangkat_selesai' => 'exclude_unless:jenis,Cuti|nullable|date|after_or_equal:perjalanan_berangkat_mulai',
        'perjalanan_pulang_mulai'      => 'exclude_unless:jenis,Cuti|nullable|date',
        'perjalanan_pulang_selesai'    => 'exclude_unless:jenis,Cuti|nullable|date|after_or_equal:perjalanan_pulang_mulai',
        'alasan_cuti'                  => 'exclude_unless:jenis,Cuti|required_if:jenis,Cuti|nullable|string|max:5000',
        'tanggal_surat'                => 'exclude_unless:jenis,SPPD|required_if:jenis,SPPD|nullable|date',
        'perihal_pekerjaan'            => 'exclude_unless:jenis,SPPD|required_if:jenis,SPPD|nullable|string|max:255',
        'lokasi_pekerjaan'             => 'exclude_unless:jenis,SPPD|required_if:jenis,SPPD|nullable|string|max:255',
        'sppd_tanggal_mulai'           => 'exclude_unless:jenis,SPPD|required_if:jenis,SPPD|nullable|date',
        'sppd_tanggal_selesai'         => 'exclude_unless:jenis,SPPD|required_if:jenis,SPPD|nullable|date|after_or_equal:sppd_tanggal_mulai',
        'sppd_karyawan'                => 'exclude_unless:jenis,SPPD|nullable|array|max:3',
        'sppd_karyawan.*.nik'          => 'exclude_unless:jenis,SPPD|nullable|string|max:30',
        'sppd_karyawan.*.nama'         => 'exclude_unless:jenis,SPPD|nullable|string|max:150',
        'sppd_karyawan.*.position'     => 'exclude_unless:jenis,SPPD|nullable|string|max:150',
        'sppd_karyawan.*.kota_asal'    => 'exclude_unless:jenis,SPPD|nullable|string|max:150',
        'sppd_karyawan.*.kota_tujuan'  => 'exclude_unless:jenis,SPPD|nullable|string|max:150',
        'tanggal_mulai'                => 'exclude_unless:jenis,Sakit|required_if:jenis,Sakit|nullable|date',
        'tanggal_selesai'              => 'exclude_unless:jenis,Sakit|required_if:jenis,Sakit|nullable|date|after_or_equal:tanggal_mulai',
        'keterangan'                   => 'exclude_unless:jenis,Sakit|required_if:jenis,Sakit|nullable|string|max:5000',
        'surat_dokter'                 => 'exclude_unless:jenis,Sakit|nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
    ];

    private const ABSEN_SAVE_MESSAGES = [
        'jenis.required'                      => 'Pilih jenis absen.',
        'jenis.in'                            => 'Jenis absen ini tidak ada. Pilih dari daftar.',
        'jenis_cuti.required_if'              => 'Pilih jenis cuti.',
        'cuti_tanggal_mulai.required_if'      => 'Isi tanggal mulai cuti.',
        'cuti_tanggal_selesai.required_if'    => 'Isi tanggal selesai cuti.',
        'cuti_tanggal_selesai.after_or_equal' => 'Tanggal selesai cuti tidak boleh sebelum tanggal mulai.',
        'alamat_selama_cuti.required_if'      => 'Isi alamat selama cuti.',
        'telepon_cuti.required_if'            => 'Isi nomor HP yang bisa dihubungi.',
        'alasan_cuti.required_if'             => 'Isi alasan cuti.',
        'tanggal_surat.required_if'           => 'Isi tanggal surat.',
        'perihal_pekerjaan.required_if'       => 'Isi tugas yang dikerjakan.',
        'lokasi_pekerjaan.required_if'        => 'Isi lokasi tugas.',
        'sppd_tanggal_mulai.required_if'      => 'Isi tanggal mulai tugas.',
        'sppd_tanggal_selesai.required_if'    => 'Isi tanggal selesai tugas.',
        'sppd_tanggal_selesai.after_or_equal' => 'Tanggal selesai tugas tidak boleh sebelum tanggal mulai.',
        'tanggal_mulai.required_if'           => 'Isi tanggal mulai sakit.',
        'tanggal_selesai.required_if'         => 'Isi tanggal selesai sakit.',
        'tanggal_selesai.after_or_equal'      => 'Tanggal selesai sakit tidak boleh sebelum tanggal mulai.',
        'keterangan.required_if'              => 'Isi keterangan sakit.',
        'surat_dokter.mimes'                  => 'Surat dokter harus file PDF, JPG, atau PNG.',
        'surat_dokter.max'                    => 'File surat dokter terlalu besar. Paling besar 2 MB.',
    ];

    private const ABSEN_DECISION_RULES = [
        'id'               => 'required|integer|exists:tb_absen,id',
        'keterangan_admin' => 'required|string|max:5000',
    ];

    private const ABSEN_DECISION_MESSAGES = [
        'keterangan_admin.required' => 'Isi catatan HCM.',
    ];

    private const SPPD_KARYAWAN_FIELDS = ['nik', 'nama', 'position', 'kota_asal', 'kota_tujuan'];

    private const PERSONAL_ABSENCE_DATE_FIELDS = [
        'Cuti'  => ['cuti_tanggal_mulai', 'cuti_tanggal_selesai'],
        'Sakit' => ['tanggal_mulai', 'tanggal_selesai'],
    ];

    private const MAX_LEAVE_DAYS = 366;

    private const MAX_STO_MARKERS = 500;

    private const SELECT_OPTIONS_PER_PAGE = 20;

    public function dashboard_summary()
    {
        $user = Auth::user();

        return response()->json(HomeModel::dashboardSummary($user->isHcm(), (int) $user->nik));
    }

    public function approval_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::APPROVAL_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::APPROVAL_FILTER_RULES);
        $result  = AdministratorModel::approvalList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function approval_approve(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_employee,id',
        ]);

        $approvedRows = AdministratorModel::changeRegistrationStatus(
            $request->id,
            [AuthModel::STATUS_PENDING, AuthModel::STATUS_REJECTED],
            AuthModel::STATUS_ACTIVE,
            Auth::id(),
        );

        if ($approvedRows === 0)
        {
            return response()->json([
                'message' => 'Akun ini sudah diproses.',
            ], 422);
        }

        return response()->json([
            'message' => 'Akun disetujui. Sekarang sudah bisa masuk.',
        ]);
    }

    public function approval_reject(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_employee,id',
        ]);

        $rejectedRows = AdministratorModel::changeRegistrationStatus(
            $request->id,
            [AuthModel::STATUS_PENDING],
            AuthModel::STATUS_REJECTED,
            Auth::id(),
        );

        if ($rejectedRows === 0)
        {
            return response()->json([
                'message' => 'Akun ini sudah diproses.',
            ], 422);
        }

        return response()->json([
            'message' => 'Pendaftaran ditolak.',
        ]);
    }

    public function employee_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::EMPLOYEE_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::EMPLOYEE_FILTER_RULES);
        $result  = AdministratorModel::employeeList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function employee_save(Request $request)
    {
        $employee = $request->validate([
            'id'           => 'nullable|integer|exists:tb_employee,id',
            'nik'          => ['required', 'integer', 'min:1', 'max:2147483647', Rule::unique('tb_employee', 'nik')->ignore((int) $request->id)],
            'name'         => 'required|string|max:100',
            'no_ktp'       => 'nullable|string|digits:16',
            'number_phone' => 'nullable|string|max:15|regex:/^[0-9+]+$/',
            'email'        => 'nullable|email|max:50',
            'address'      => 'nullable|string|max:1000',
            'role_id'      => 'required|integer|exists:tb_role,id',
            'status'       => 'required|in:0,1',
            'password'     => 'required_without:id|nullable|string|min:8|max:255',
        ], [
            'nik.required'              => 'Isi NIK.',
            'nik.integer'               => 'NIK hanya boleh angka.',
            'nik.unique'                => 'NIK ini sudah terdaftar.',
            'name.required'             => 'Isi nama.',
            'no_ktp.digits'             => 'Nomor KTP harus 16 angka.',
            'number_phone.regex'        => 'Nomor HP hanya boleh angka dan tanda +.',
            'email.email'               => 'Email salah. Contoh: nama@contoh.com',
            'role_id.required'          => 'Pilih hak akses.',
            'status.required'           => 'Pilih status.',
            'password.required_without' => 'Isi password untuk karyawan baru.',
            'password.min'              => 'Password minimal 8 karakter.',
        ]);

        $this->ensureOwnAccessIsKept($employee);

        AdministratorModel::saveEmployee($employee, Auth::id());
        Auth::user()->refresh();

        return response()->json([
            'message' => 'Karyawan tersimpan.',
        ]);
    }

    private function ensureOwnAccessIsKept(array $employee)
    {
        if ((int) ($employee['id'] ?? 0) !== (int) Auth::id())
        {
            return;
        }

        if ((int) $employee['status'] !== AuthModel::STATUS_ACTIVE)
        {
            throw ValidationException::withMessages(['status' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }

        if ((int) $employee['role_id'] !== (int) Auth::user()->role_id)
        {
            throw ValidationException::withMessages(['role_id' => 'Anda tidak bisa mengganti hak akses sendiri.']);
        }
    }

    public function employee_delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_employee,id',
        ]);

        if ((int) $request->id === (int) Auth::id())
        {
            return response()->json([
                'message' => 'Anda tidak bisa menghapus akun sendiri.',
            ], 422);
        }

        if (AdministratorModel::hasOperationalRecords($request->id))
        {
            return response()->json([
                'message' => 'Karyawan ini masih punya data absen atau alat kerja, jadi tidak bisa dihapus. Ubah statusnya jadi Nonaktif.',
            ], 422);
        }

        AdministratorModel::deleteEmployee($request->id);

        return response()->json([
            'message' => 'Karyawan dihapus.',
        ]);
    }

    public function role_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::ROLE_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::MASTER_DATA_FILTER_RULES);
        $result  = AdministratorModel::roleList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function role_options(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'page'   => 'nullable|integer|min:1',
        ]);

        $search = trim((string) $request->input('search', ''));
        $page   = (int) $request->input('page', 1);
        $roles  = AdministratorModel::roleOptions($search, $page, self::SELECT_OPTIONS_PER_PAGE);

        return response()->json([
            'results'    => $roles['rows'],
            'pagination' => ['more' => $roles['hasMore']],
        ]);
    }

    public function role_save(Request $request)
    {
        $role = $request->validate([
            'id'   => 'nullable|integer|exists:tb_role,id',
            'name' => ['required', 'string', 'max:100', Rule::unique('tb_role', 'name')->ignore((int) $request->id)],
        ], [
            'name.required' => 'Isi nama hak akses.',
            'name.unique'   => 'Hak akses ini sudah ada.',
        ]);

        if (! empty($role['id']) && AdministratorModel::isSystemRole($role['id']))
        {
            throw ValidationException::withMessages(['name' => 'Hak akses bawaan tidak bisa diganti namanya.']);
        }

        AdministratorModel::saveRole($role, Auth::id());

        return response()->json([
            'message' => 'Hak akses tersimpan.',
        ]);
    }

    public function role_delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_role,id',
        ]);

        if (AdministratorModel::isSystemRole($request->id))
        {
            return response()->json([
                'message' => 'Hak akses bawaan tidak bisa dihapus.',
            ], 422);
        }

        if (AdministratorModel::isRoleUsed($request->id))
        {
            return response()->json([
                'message' => 'Hak akses ini masih dipakai karyawan, jadi tidak bisa dihapus.',
            ], 422);
        }

        AdministratorModel::deleteRole($request->id);

        return response()->json([
            'message' => 'Hak akses dihapus.',
        ]);
    }

    public function position_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::POSITION_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::MASTER_DATA_FILTER_RULES);
        $result  = AdministratorModel::positionList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function position_save(Request $request)
    {
        $position = $request->validate([
            'id'   => 'nullable|integer|exists:tb_position,id',
            'name' => ['required', 'string', 'max:100', Rule::unique('tb_position', 'name')->ignore((int) $request->id)],
        ], [
            'name.required' => 'Isi nama jabatan.',
            'name.unique'   => 'Jabatan ini sudah ada.',
        ]);

        AdministratorModel::savePosition($position, Auth::id());

        return response()->json([
            'message' => 'Jabatan tersimpan.',
        ]);
    }

    public function position_delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_position,id',
        ]);

        AdministratorModel::deletePosition($request->id);

        return response()->json([
            'message' => 'Jabatan dihapus.',
        ]);
    }

    public function absen_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::ABSEN_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::ABSEN_FILTER_RULES);
        $user    = Auth::user();
        $result  = AbsenModel::list($table, $filters, $user->isHcm() ? null : (int) $user->nik);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function absen_nomor_dokumen()
    {
        return response()->json([
            'nomor_dokumen' => AbsenModel::nextNomorDokumen(),
            'sisa_cuti'     => AbsenModel::remainingAnnualLeave((int) Auth::user()->nik),
        ]);
    }

    public function absen_save(Request $request)
    {
        abort_if(Auth::user()->isHcm(), 403);

        $pengajuan = $request->validate(self::ABSEN_SAVE_RULES, self::ABSEN_SAVE_MESSAGES);
        $nik       = (int) Auth::user()->nik;
        $existing  = null;

        if (! empty($pengajuan['id']))
        {
            $existing = AbsenModel::findOwned($pengajuan['id'], $nik);

            if (! $existing)
            {
                return response()->json(['message' => 'Pengajuan ini tidak ada atau bukan milik Anda.'], 403);
            }

            if ($existing->status !== AbsenModel::STATUS_PENDING)
            {
                return response()->json(['message' => 'Pengajuan ini sudah diproses, jadi tidak bisa diubah.'], 422);
            }
        }

        $sppdKaryawan = [];

        if ($pengajuan['jenis'] === 'SPPD')
        {
            $sppdKaryawan = $this->completeSppdKaryawan($pengajuan['sppd_karyawan'] ?? []);
        }

        if ($pengajuan['jenis'] === 'Cuti')
        {
            $pengajuan['lama_cuti'] = $this->countLeaveDays($pengajuan['cuti_tanggal_mulai'], $pengajuan['cuti_tanggal_selesai']);

            $this->ensureAnnualLeaveIsEnough($pengajuan, $nik, $existing);
        }

        $this->ensureAbsenceIsAvailable($pengajuan, $nik, $existing);

        $oldSuratPath    = $existing->surat_dokter_path ?? null;
        $newSuratPath    = isset($pengajuan['surat_dokter']) ? $pengajuan['surat_dokter']->store('absen/surat-dokter', 'local') : null;
        $suratDokterPath = $pengajuan['jenis'] === 'Sakit' ? ($newSuratPath ?? $oldSuratPath) : null;

        try
        {
            $nomorDokumen = AbsenModel::save($pengajuan, $nik, $existing, $sppdKaryawan, $suratDokterPath);
        }
        catch (\Throwable $exception)
        {
            if ($newSuratPath)
            {
                Storage::disk('local')->delete($newSuratPath);
            }

            throw $exception;
        }

        if ($oldSuratPath && $oldSuratPath !== $suratDokterPath)
        {
            Storage::disk('local')->delete($oldSuratPath);
        }

        return response()->json([
            'message'       => $existing ? 'Perubahan tersimpan.' : 'Pengajuan terkirim. Tunggu persetujuan HCM.',
            'nomor_dokumen' => $nomorDokumen,
        ]);
    }

    public function absen_delete(Request $request)
    {
        abort_if(Auth::user()->isHcm(), 403);

        $request->validate([
            'id' => 'required|integer|exists:tb_absen,id',
        ]);

        $nik   = (int) Auth::user()->nik;
        $absen = AbsenModel::findOwned($request->id, $nik);

        if (! $absen)
        {
            return response()->json(['message' => 'Pengajuan ini tidak ada atau bukan milik Anda.'], 403);
        }

        if ($absen->status !== AbsenModel::STATUS_PENDING)
        {
            return response()->json(['message' => 'Pengajuan ini sudah diproses, jadi tidak bisa dihapus.'], 422);
        }

        AbsenModel::delete($absen->id, $nik);

        if ($absen->surat_dokter_path)
        {
            Storage::disk('local')->delete($absen->surat_dokter_path);
        }

        return response()->json([
            'message' => 'Pengajuan dihapus.',
        ]);
    }

    public function absen_approve(Request $request)
    {
        abort_unless(Auth::user()->isHcm(), 403);

        $decision = $request->validate(self::ABSEN_DECISION_RULES, self::ABSEN_DECISION_MESSAGES);

        if (! AbsenModel::approve($decision['id'], $decision['keterangan_admin'], (int) Auth::user()->nik))
        {
            return response()->json(['message' => 'Pengajuan ini tidak ada atau sudah diproses.'], 422);
        }

        return response()->json([
            'message' => 'Pengajuan disetujui. PDF sudah bisa diunduh.',
        ]);
    }

    public function absen_reject(Request $request)
    {
        abort_unless(Auth::user()->isHcm(), 403);

        $decision = $request->validate(self::ABSEN_DECISION_RULES, self::ABSEN_DECISION_MESSAGES);

        if (! AbsenModel::reject($decision['id'], $decision['keterangan_admin'], (int) Auth::user()->nik))
        {
            return response()->json(['message' => 'Pengajuan ini tidak ada atau sudah diproses.'], 422);
        }

        return response()->json([
            'message' => 'Pengajuan ditolak.',
        ]);
    }

    public function absen_download(int $id)
    {
        $user  = Auth::user();
        $absen = AbsenModel::findForDownload($id);

        abort_unless($absen, 404);
        abort_unless($user->isHcm() || (int) $user->nik === (int) $absen->nik_karyawan, 403);
        abort_unless($absen->status === AbsenModel::STATUS_APPROVED, 404);

        try
        {
            $pdfContents = AbsenModel::buildPdf($absen);
        }
        catch (\Throwable $exception)
        {
            report($exception);

            abort(500, 'PDF gagal dibuat. Coba lagi.');
        }

        Log::channel('audit')->info('absen.pdf.download', [
            'username'      => $user->nik,
            'nomor_dokumen' => $absen->nomor_dokumen,
            'ip'            => request()->ip(),
        ]);

        return response($pdfContents, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$absen->nomor_dokumen.'.pdf"',
            'Cache-Control'       => 'no-store, private',
        ]);
    }

    public function absen_surat_dokter(int $id)
    {
        $user  = Auth::user();
        $absen = AbsenModel::findSuratDokter($id);

        abort_unless($absen, 404);
        abort_unless($user->isHcm() || (int) $user->nik === (int) $absen->nik_karyawan, 403);
        abort_unless($absen->surat_dokter_path && Storage::disk('local')->exists($absen->surat_dokter_path), 404, 'Surat dokter tidak ditemukan.');

        Log::channel('audit')->info('absen.surat-dokter.download', [
            'username'      => $user->nik,
            'nomor_dokumen' => $absen->nomor_dokumen,
            'ip'            => request()->ip(),
        ]);

        return Storage::disk('local')->download(
            $absen->surat_dokter_path,
            $absen->nomor_dokumen.'-surat-dokter.'.pathinfo($absen->surat_dokter_path, PATHINFO_EXTENSION),
            ['Cache-Control' => 'no-store, private'],
        );
    }

    private function completeSppdKaryawan(array $submittedRows)
    {
        $completeRows = [];

        foreach ($submittedRows as $rowIndex => $submittedRow)
        {
            $row         = array_map(fn ($value) => trim((string) $value), array_intersect_key($submittedRow, array_flip(self::SPPD_KARYAWAN_FIELDS)));
            $filledCount = count(array_filter($row, fn ($value) => $value !== ''));

            if ($filledCount === 0)
            {
                continue;
            }

            if ($filledCount < count(self::SPPD_KARYAWAN_FIELDS))
            {
                throw ValidationException::withMessages([
                    'sppd_karyawan' => 'Baris '.($rowIndex + 1).' belum lengkap. Isi NIK, nama, jabatan, kota asal, dan kota tujuan.',
                ]);
            }

            $completeRows[] = $row;
        }

        if ($completeRows === [])
        {
            throw ValidationException::withMessages([
                'sppd_karyawan' => 'Isi minimal 1 karyawan yang bertugas.',
            ]);
        }

        return $completeRows;
    }

    private function countLeaveDays(string $startDate, string $endDate)
    {
        $leaveDays = (new \DateTimeImmutable($startDate))->diff(new \DateTimeImmutable($endDate))->days + 1;

        if ($leaveDays > self::MAX_LEAVE_DAYS)
        {
            throw ValidationException::withMessages([
                'cuti_tanggal_selesai' => 'Cuti paling lama '.self::MAX_LEAVE_DAYS.' hari.',
            ]);
        }

        return $leaveDays;
    }

    private function ensureAnnualLeaveIsEnough(array $pengajuan, int $nik, ?object $existing)
    {
        if ($pengajuan['jenis_cuti'] !== 'Tahunan')
        {
            return;
        }

        $leaveYear     = (int) substr($pengajuan['cuti_tanggal_mulai'], 0, 4);
        $remainingDays = AbsenModel::remainingAnnualLeave($nik, $leaveYear, $existing->id ?? null);

        if ($pengajuan['lama_cuti'] > $remainingDays)
        {
            throw ValidationException::withMessages([
                'cuti_tanggal_selesai' => 'Cuti tahunan '.$pengajuan['lama_cuti'].' hari melebihi sisa cuti Anda di tahun '.$leaveYear.' ('.$remainingDays.' hari).',
            ]);
        }
    }

    private function ensureAbsenceIsAvailable(array $pengajuan, int $nik, ?object $existing)
    {
        if (! isset(self::PERSONAL_ABSENCE_DATE_FIELDS[$pengajuan['jenis']]))
        {
            return;
        }

        [$startField, $endField] = self::PERSONAL_ABSENCE_DATE_FIELDS[$pengajuan['jenis']];

        $conflictingNomor = AbsenModel::conflictingNomorDokumen($nik, $pengajuan[$startField], $pengajuan[$endField], $existing->id ?? null);

        if ($conflictingNomor)
        {
            throw ValidationException::withMessages([
                $startField => 'Tanggal ini sudah dipakai di pengajuan '.$conflictingNomor.'.',
            ]);
        }
    }

    public function alat_kerja_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::ALAT_KERJA_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::ALAT_KERJA_FILTER_RULES);
        $result  = OperasionalModel::alatKerjaList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function alat_kerja_save(Request $request)
    {
        $alatKerja = $request->validate([
            'id'                 => 'nullable|integer|exists:tb_alat_kerja,id',
            'kode_alat'          => ['required', 'string', 'max:50', Rule::unique('tb_alat_kerja', 'kode_alat')->ignore((int) $request->id)],
            'nama_alat'          => 'required|string|max:100',
            'tanggal_penyerahan' => 'required|date',
            'kondisi'            => 'required|in:Baik,Rusak',
            'status'             => 'required|in:Sudah Dikembalikan,Belum Dikembalikan',
        ], [
            'kode_alat.required'          => 'Isi kode alat.',
            'kode_alat.unique'            => 'Kode alat ini sudah dipakai.',
            'nama_alat.required'          => 'Isi nama alat.',
            'tanggal_penyerahan.required' => 'Isi tanggal diserahkan.',
            'kondisi.required'            => 'Pilih kondisi alat.',
            'status.required'             => 'Pilih status pengembalian.',
        ]);

        if (empty($alatKerja['id']))
        {
            OperasionalModel::createAlatKerja($alatKerja, Auth::user()->nik, Auth::id());
        }
        else
        {
            $this->ensureCanManageAlatKerja($alatKerja['id']);

            OperasionalModel::updateAlatKerja($alatKerja, Auth::id());
        }

        return response()->json([
            'message' => 'Alat kerja tersimpan.',
        ]);
    }

    public function alat_kerja_delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_alat_kerja,id',
        ]);

        $this->ensureCanManageAlatKerja($request->id);

        OperasionalModel::deleteAlatKerja($request->id);

        return response()->json([
            'message' => 'Alat kerja dihapus.',
        ]);
    }

    private function ensureCanManageAlatKerja($alatKerjaId)
    {
        $user = Auth::user();

        if ($user->isHcm() || (int) OperasionalModel::alatKerjaOwnerNik($alatKerjaId) === (int) $user->nik)
        {
            return;
        }

        Log::channel('security')->warning('Account blocked from managing alat kerja of another employee.', [
            'nik'           => $user->nik,
            'alat_kerja_id' => (int) $alatKerjaId,
            'ip'            => request()->ip(),
        ]);

        abort(403, 'Alat kerja ini bukan milik Anda.');
    }

    public function sto_list(Request $request)
    {
        $table   = $this->readDataTableRequest($request, self::STO_SORTABLE_COLUMNS);
        $filters = $this->readFilters($request, self::STO_FILTER_RULES);
        $result  = OperasionalModel::stoList($table, $filters);

        return $this->dataTableResponse($table['draw'], $result);
    }

    public function sto_markers(Request $request)
    {
        $filters = $this->readFilters($request, self::STO_FILTER_RULES);

        return response()->json([
            'data' => OperasionalModel::stoMarkers($filters, self::MAX_STO_MARKERS),
        ]);
    }

    public function sto_save(Request $request)
    {
        $sto = $request->validate([
            'id'        => 'nullable|integer|exists:tb_sto,id',
            'kode_sto'  => ['required', 'string', 'max:20', Rule::unique('tb_sto', 'kode_sto')->ignore((int) $request->id)],
            'nama_sto'  => 'required|string|max:100',
            'alamat'    => 'required|string|max:255',
            'kecamatan' => 'nullable|string|max:100',
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'status'    => 'required|in:Aktif,Nonaktif',
        ], [
            'kode_sto.required'  => 'Isi kode STO.',
            'kode_sto.unique'    => 'Kode STO ini sudah dipakai.',
            'nama_sto.required'  => 'Isi nama STO.',
            'alamat.required'    => 'Isi alamat.',
            'latitude.required'  => 'Isi latitude.',
            'latitude.between'   => 'Latitude harus di antara -90 dan 90.',
            'longitude.required' => 'Isi longitude.',
            'longitude.between'  => 'Longitude harus di antara -180 dan 180.',
            'status.required'    => 'Pilih status.',
        ]);

        OperasionalModel::saveSto($sto);

        return response()->json([
            'message' => 'STO tersimpan.',
        ]);
    }

    public function sto_delete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:tb_sto,id',
        ]);

        OperasionalModel::deleteSto($request->id);

        return response()->json([
            'message' => 'STO dihapus.',
        ]);
    }

    private function readDataTableRequest(Request $request, array $sortableColumns)
    {
        $request->validate([
            'draw'           => 'required|integer|min:0',
            'start'          => 'required|integer|min:0',
            'length'         => 'required|integer|min:1|max:100',
            'search.value'   => 'nullable|string|max:100',
            'order.0.column' => 'nullable|integer|min:0',
            'order.0.dir'    => 'nullable|in:asc,desc',
        ]);

        $orderIndex = (int) $request->input('order.0.column', 0);

        return [
            'draw'           => (int) $request->draw,
            'start'          => (int) $request->start,
            'length'         => (int) $request->length,
            'search'         => trim((string) $request->input('search.value', '')),
            'orderColumn'    => $sortableColumns[$orderIndex] ?? $sortableColumns[0],
            'orderDirection' => $request->input('order.0.dir', 'asc'),
        ];
    }

    private function readFilters(Request $request, array $filterRules)
    {
        $rules = [];

        foreach ($filterRules as $fieldName => $rule)
        {
            $rules['filters.'.$fieldName] = $rule;
        }

        $filters = $request->validate($rules)['filters'] ?? [];

        return array_filter($filters, fn ($value) => $value !== null && $value !== '');
    }

    private function dataTableResponse($draw, array $result)
    {
        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $result['totalRows'],
            'recordsFiltered' => $result['filteredRows'],
            'data'            => $result['rows'],
        ]);
    }
}
