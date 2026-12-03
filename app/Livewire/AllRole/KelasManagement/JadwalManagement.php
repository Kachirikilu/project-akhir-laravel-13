<?php

namespace App\Livewire\AllRole\KelasManagement;

use App\Livewire\AllRole\KelasManagement\JadwalManagement\SesiManagement\WithNilaiExcel;
use App\Livewire\AllRole\KelasManagement\JadwalManagement\WithJadwalFilters;
use App\Livewire\Global\HasData;
use App\Livewire\Global\HasGetByKode;
use App\Livewire\Global\HasSortir;
use App\Livewire\Global\HasStats;
use App\Livewire\Global\HasToast;
use App\Livewire\Global\WithKelasJadwalSearchFilters;
use App\Livewire\Staff\ObeManagement\RpsManagement\WithRPSShow;
use App\Models\Kelas\Kelas;
use App\Models\Kelas\KelasJadwal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class JadwalManagement extends Component
{
    use HasData;
    use HasGetByKode;
    use HasSortir;
    use HasStats;
    use HasToast;
    use WithJadwalFilters;
    use WithKelasJadwalSearchFilters;
    use WithNilaiExcel;
    use WithPagination;
    use WithRPSShow;

    public $search = '';

    public $searchMode = 'simple';

    public $showMore = false;

    public $isJadwalOnly = false;

    public $kode_kelas_url;

    public Kelas $kelas;

    public $tim_dosen;

    public $rps_id_url;

    public $kode_rps_url;

    public $perPage = 8;

    public $sortField = 'kode_wilayah';
    public $sortFieldDefault = 'kode_wilayah';

    public $sortDirection = 'asc';
    public $sortDirectionDefault = 'asc';

    protected $paginationTheme = 'tailwind';

    public $showDeleted = false;

    public $switchTable = 'card';

    protected $listeners = [
        'refresh-table' => 'refreshKelasList',
        'refresh-data-jadwal' => 'refreshJadwalList',
        'refresh-data-kelas' => 'refreshJadwalList',
        'refresh-stats-kelas' => 'refreshStatsKelasList',
        'loadDraft' => 'loadDraft',
        'saveToDraft' => 'saveToDraft',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'searchMode' => ['except' => 'simple'],
        'perPage' => ['except' => 8],
        'showMore' => ['except' => false],
        'sortField' => ['except' => 'kode_wilayah'],
        'sortDirection' => ['except' => 'asc'],
        'showDeleted' => ['except' => false],
    ];

    #[On('refresh-data-kelas')]
    #[On('refresh-data-jadwal')]
    #[On('refresh-table')]
    public function refreshJadwalList()
    {
        $this->resetPage();
    }

    #[On('refresh-stats-kelas')]
    public function refreshStatsKelasList()
    {
        $this->clearKelasStatsCache();
    }

    public function refreshStats()
    {
        $this->refreshStatsKelasList();
        $this->resetPage();
        $this->toast(text: 'Data Statistik Kelas berhasil diperbarui!', type: 'info', variant: 'info');
    }

    public function mount($isJadwalOnly = false, $kode_kelas = null, $switchTable)
    {
        if ((empty($switchTable) || $switchTable == 'null') && !$isJadwalOnly) {
            return redirect()->route('jadwal-management', ['kode_kelas' => $kode_kelas, 'switchTable' => 'card']);
        } elseif (empty($switchTable) && $isJadwalOnly) {
            return redirect()->route('jadwal-kelas', ['switchTable' => 'card']);
        }
        $this->isJadwalOnly = $isJadwalOnly;
        $this->switchTable = $switchTable;

        if (! $this->isJadwalOnly && $kode_kelas !== null) {
            $this->kode_kelas_url = $kode_kelas;

            $kelas = $this->getKelasByKode($kode_kelas);

            if (! $kelas) {
                foreach (['kelas.history', 'kelas_mahasiswa.history'] as $key) {
                    $history = session($key, []);

                    if (isset($history[$kode_kelas])) {
                        unset($history[$kode_kelas]);
                        session([$key => $history]);
                    }
                }

                abort(404, "Kelas dengan Kode $kode_kelas tidak ditemukan!");
            }

            $this->kelas = $kelas;
            $this->rps_id_url = $this->kelas->rps_id;
            $this->kode_rps_url = $this->kelas->kode_rps;
            $this->tim_dosen = $this->getTimDosenByKelas($kelas->rps_id, $kelas->pr_id);

            $sessionKey = $this->isJadwalOnly ? 'kelas_mahasiswa.history' : 'kelas.history';
            $kelasHistory = session($sessionKey, []);
            $currentKode = $kelas->kode;

            $existingKey = array_search($kelas->id, array_column($kelasHistory, 'kelas_id'));
            if ($existingKey !== false) {
                $actualKeys = array_keys($kelasHistory);
                unset($kelasHistory[$actualKeys[$existingKey]]);
            }
            unset($kelasHistory[$currentKode]);
            $kelasHistory[$currentKode] = [
                'kelas_id' => $kelas->id,
                'kode_kelas' => $currentKode,
                'url' => url()->current(),
            ];

            $kelasHistory = array_slice($kelasHistory, -3, null, true);
            uasort($kelasHistory, fn ($a, $b) => strcmp($a['kode_kelas'], $b['kode_kelas']));

            session([$sessionKey => $kelasHistory]);
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function resetInputFilter()
    {
        $this->reset(['search', 'filterJadwal']);
        $this->resetPage();
    }

    protected const SORT_COLUMNS = [
        'card' => [
            1 => 'kode',
            2 => 'kode_wilayah',
            3 => 'label_kelas',
            4 => 'kode_mk',
            5 => 'mk',
            6 => 'hari_pelaksanaan',
            7 => 'tanggal_pelaksanaan',
            8 => 'kapasitas',
        ],
        'table' => [
            1 => 'id',
            2 => 'kode',
            3 => 'label_kelas',
            4 => 'password',
            5 => 'mk',
            6 => 'program_studi',
            7 => 'jam_pelaksanaan',
            8 => 'created_at',
            9 => 'updated_at',
        ],
    ];

    protected const SORT_ALIASES = [
        'kode' => ['kode'],
        'kode_wilayah' => ['kode_wilayah'],
        'label_kelas' => ['label_kelas'],
        'kode_mk' => ['kode_mk'],
        'mk' => ['mk', 'kode_mk', 'label_kelas'],
        'created_at' => ['created_at'],
        'updated_at' => ['updated_at'],
    ];

    private function syncSortField($table, $sortField)
    {
        $this->sortField($table, $sortField, self::SORT_COLUMNS, self::SORT_ALIASES);
    }
    public function switchingTable($table)
    {
        $this->switchTable = $table;

        // $this->syncSortField($this->sortField);
        $this->resetPage();

        $base = $this->isJadwalOnly ? 'jadwal-kelas' : 'class-management/kelas';
        // $suffix = ($table && $table !== 'card') ? "/{$table}" : '';
        $suffix = $table ? "/{$table}" : '';

        $targetPath = "/{$base}/{$this->kode_kelas_url}/jadwal{$suffix}";
        $targetPath = preg_replace('#(?<!:)/+#', '/', $targetPath);
        $targetPath = '/'.ltrim(rtrim($targetPath, '/'), '/');

        $this->dispatch('table-switched', switchTable: $table, targetUrl: $targetPath);
        if ($this->isJadwalOnly) {
            $this->dispatch('navbar-switch-table', switchTableMain: $this->switchTable, routeMain: 'jadwal-kelas');
        }
    }

    // private function syncSortField($sortField)
    // {
    //     $this->sortField(null, $sortField, self::SORT_COLUMNS, null);
    // }

    public function render()
    {
        try {

            if (! $this->isJadwalOnly) {
                $queryJadwal = $this->inputJadwalSearch($this->kelas->id);
                $queryJadwalHari = $this->inputJadwalSearch($this->kelas->id, true);
            } else {
                $queryJadwal = $this->inputJadwalSearch();
                $queryJadwalHari = $this->inputJadwalSearch(false, true);
            }

            if ($this->showDeleted && $this->AuthCheck('staff')) {
                $queryJadwal->onlyTrashed();
                $queryJadwalHari->onlyTrashed();
            }

            $jadwalQuerys = $queryJadwal;
            if ($this->switchTable == 'hari-ini') {
                $jadwalQuerys = $queryJadwalHari;
            }

            // $jadwals = $queryJadwal->paginate($this->perPage);
            if ($this->searchMode == 'complex') {
                $jadwals = $this->searchOutputJadwal($jadwalQuerys, $this->search, $this->perPage, $this->sortField, $this->sortDirection);
            } else {
                $jadwals = $jadwalQuerys->paginate($this->perPage);
            }
            if (Auth::user()->mahasiswa) {
                $userId = Auth::id();
                $jadwals->load('mahasiswas:id,user_id');
                $jadwals->getCollection()->transform(function ($jadwal) use ($userId) {
                    if (! $this->isJadwalOnly) {
                        if ($jadwal->password == '' || $jadwal->password == null) {
                            $jadwal->with_pw = false;
                        } else {
                            $jadwal->with_pw = true;
                        }
                        $jadwal->is_my_class = $jadwal->mahasiswas->contains('user_id', $userId);
                    } else {
                        $jadwal->is_my_class = true;
                    }
                    $jadwal->password = '';

                    return $jadwal;
                });
            }
            // dd($jadwals);

            return view('livewire.all-role.kelas-management.jadwal-management', [
                'jadwals' => $jadwals,
                'kelas' => $this->kelas ?? null,
                'stats' => [
                    'jadwal-hari-ini' => $queryJadwalHari->count() ?? null,
                    'jadwal' => $queryJadwal->count(),
                ],
            ]);

        } catch (QueryException $e) {
            $message = 'Terjadi kesalahan database: '.$e->getMessage();
            session()->flash('error', $message);
            $this->toast(text: $message, variant: 'danger');

            return view('livewire.all-role.kelas-management.jadwal-management', [
                'jadwals' => KelasJadwal::whereRaw('1 = 0')->paginate($this->perPage),
                'kelas' => $this->kelas ?? null,
                'stats' => [
                    'jadwal' => '',
                ],
            ]);
        }
    }
}
