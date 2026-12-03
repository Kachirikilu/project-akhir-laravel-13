<?php

namespace App\Livewire\Admin;

use App\Http\Services\RekapCapaianService;
use App\Livewire\Admin\ProdiManagement\WithDepartemenFilters;
use App\Livewire\Admin\ProdiManagement\WithFakultasFilters;
use App\Livewire\Admin\ProdiManagement\WithProdiDelete;
use App\Livewire\Admin\ProdiManagement\WithProdiExcel;
use App\Livewire\Admin\ProdiManagement\WithProdiFilters;
use App\Livewire\Global\HasData;
use App\Livewire\Global\HasSortir;
use App\Livewire\Global\HasStats;
use App\Livewire\Global\HasToast;
use App\Livewire\Global\WithDepartemenSearchFilters;
use App\Livewire\Global\WithFakultasSearchFilters;
use App\Livewire\Global\WithProdiSearchFilters;
use App\Models\ProgramStudi\Departemen;
use App\Models\ProgramStudi\Fakultas;
use App\Models\ProgramStudi\Prodi;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ProgramStudiManagement extends Component
{
    use HasData;
    use HasSortir;
    use HasStats;
    use HasToast;
    use RekapCapaianService;
    use WithDepartemenFilters;
    use WithDepartemenSearchFilters;
    use WithFakultasFilters;
    use WithFakultasSearchFilters;
    use WithPagination;
    use WithProdiDelete;
    use WithProdiExcel;
    use WithProdiFilters;
    use WithProdiSearchFilters;

    public $perPage = 8;

    public $showMore = false;

    public $switchTable = '';

    public $search = '';

    public $searchMode = 'simple';

    protected $paginationTheme = 'tailwind';

    public $sortField = 'kode';

    public $sortFieldDefault = 'kode';

    public $sortDirection = 'asc';

    public $sortDirectionDefault = 'asc';

    public $showDeleted = false;

    public $selectedDpId;

    public $selectedFkId;

    protected $listeners = [
        'refresh-table' => 'refreshProdisList',
        'refresh-data-prodi' => 'refreshDataProdisList',
        'refresh-stats-prodi' => 'refreshStatsProdisList',
        'loadDraft' => 'loadDraft',
        'saveToDraft' => 'saveToDraft',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'searchMode' => ['except' => 'simple'],
        'perPage' => ['except' => 8],
        'showMore' => ['except' => false],
        'showDeleted' => ['except' => false],
        'filterPr' => ['except' => ''],
        // 'switchTable' => ['except' => ''],
        'sortField' => ['except' => 'kode'],
        'sortDirection' => ['except' => 'asc'],
        'showDeleted' => ['except' => false],
    ];

    public function mount($switchTable = '')
    {
        $this->switchTable = $switchTable;

        // $this->dpNameSearch = Auth::user()->departemen_dp;
        // $this->selectedDpId = Auth::user()->dp_id;
    }

    #[On('switch-table-updated')]
    public function updateSwitchTable($switchTable)
    {
        $this->switchTable = $switchTable;
    }

    #[On('selected-dp-id-updated')]
    public function updateSelectedDpId($selectedDpId)
    {
        $this->selectedDpId = $selectedDpId;
    }

    #[On('selected-fk-id-updated')]
    public function updateSelectedFkId($selectedFkId)
    {
        $this->selectedFkId = $selectedFkId;
    }

    #[On('refresh-data-pr')]
    #[On('refresh-table')]
    public function refreshProdisList()
    {
        $this->resetPage();
    }

    #[On('refresh-stats-pr')]
    public function refreshStatsProdisList()
    {
        $this->clearProdiStatsCache();
    }

    public function refreshStats()
    {
        $this->refreshStatsProdisList();
        $this->resetPage();
        $this->toast(text: 'Data Statistik Program Studi berhasil diperbarui!', type: 'info', variant: 'info');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public function resetInputFilter()
    {
        $this->reset(['search', 'filterPr']);
        $this->resetPage();
    }

    protected const SORT_COLUMNS = [
        '' => [
            1 => 'id',
            2 => 'kode',
            3 => 'program_studi',
            4 => 'kaprodi',
            5 => 'sekprodi',
            6 => 'rekap_pr',
            7 => 'index_pr',
            8 => 'count_mk',
            9 => 'count_rps_aktif',
            10 => 'count_rps_draf',
            11 => 'akreditas_pr',
            12 => 'departemen',
            13 => 'fakultas',
            14 => 'strata',
            15 => 'created_at',
            16 => 'updated_at',
        ],
        'departemen' => [
            1 => 'id',
            2 => 'kode',
            3 => 'departemen',
            4 => 'kadep',
            5 => 'sekdep',
            6 => 'rekap_dp',
            7 => 'index_dp',
            8 => 'akreditas_dp',
            9 => 'fakultas',
            10 => 'created_at',
            11 => 'updated_at',
        ],
        'fakultas' => [
            1 => 'id',
            2 => 'kode',
            3 => 'fakultas',
            4 => 'dekan',
            5 => 'wadek',
            6 => 'rekap_fk',
            7 => 'index_fk',
            8 => 'akreditas_fk',
            9 => 'created_at',
            10 => 'updated_at',
        ],
    ];

    protected const SORT_ALIASES = [
        'kode' => ['kode'],
        'program_studi' => ['departemen', 'fakultas'],
        'rekap_pr' => ['rekap_pr', 'rekap_dp', 'rekap_fk'],
        'index_pr' => ['index_pr', 'index_dp', 'index_fk'],
        'akreditas_pr' => ['akreditas_pr', 'akreditas_dp', 'akreditas_fk'],
        'dekan' => ['dekan', 'kadep', 'kaprodi'],
        'wadek' => ['wadek', 'sekdep', 'sekprodi'],
        'created_at' => ['created_at'],
        'updated_at' => ['updated_at'],
    ];

    private function syncSortField($table, $sortField)
    {
        $this->sortField($table, $sortField, self::SORT_COLUMNS, self::SORT_ALIASES);

        if ($table === 'program_studi' && ($sortField === 'departemen' || $sortField === 'fakultas')) {
            $this->sortField = 'program_studi';
        }
    }

    // private function syncSortField($table, $sortField)
    // {
    //     $columns = [
    //         '' => [
    //             1 => 'id',
    //             2 => 'kode',
    //             3 => 'program_studi',
    //             4 => 'kaprodi',
    //             5 => 'sekprodi',
    //             6 => 'rekap_pr',
    //             7 => 'index_pr',
    //             8 => 'count_mk',
    //             9 => 'count_rps_aktif',
    //             10 => 'count_rps_draf',
    //             11 => 'akreditas_pr',
    //             12 => 'departemen',
    //             13 => 'fakultas',
    //             14 => 'strata',
    //             15 => 'created_at',
    //             16 => 'updated_at',
    //         ],
    //         'departemen' => [
    //             1 => 'id',
    //             2 => 'kode',
    //             3 => 'departemen',
    //             4 => 'kadep',
    //             5 => 'sekdep',
    //             6 => 'rekap_dp',
    //             7 => 'index_dp',
    //             8 => 'akreditas_dp',
    //             9 => 'fakultas',
    //             10 => 'created_at',
    //             11 => 'updated_at',
    //         ],
    //         'fakultas' => [
    //             1 => 'id',
    //             2 => 'kode',
    //             3 => 'fakultas',
    //             4 => 'dekan',
    //             5 => 'wadek',
    //             6 => 'rekap_fk',
    //             7 => 'index_fk',
    //             8 => 'akreditas_fk',
    //             9 => 'created_at',
    //             10 => 'updated_at',
    //         ],
    //     ];
    //     $aliases = [
    //         'kode' => ['kode'],
    //         'program_studi' => ['departemen', 'fakultas'],

    //         'rekap_pr' => ['rekap_pr', 'rekap_dp', 'rekap_fk'],
    //         // 'rekap_dp' => ['rekap_pr', 'rekap_dp', 'rekap_fk'],
    //         // 'rekap_fk' => ['rekap_pr', 'rekap_dp', 'rekap_fk'],
    //         'index_pr' => ['index_pr', 'index_dp', 'index_fk'],
    //         // 'index_dp' => ['index_pr', 'index_dp', 'index_fk'],
    //         // 'index_fk' => ['index_pr', 'index_dp', 'index_fk'],
    //         'akreditas_pr' => ['akreditas_pr', 'akreditas_dp', 'akreditas_fk'],
    //         // 'akreditas_dp' => ['akreditas_pr', 'akreditas_dp', 'akreditas_fk'],
    //         // 'akreditas_fk' => ['akreditas_pr', 'akreditas_dp', 'akreditas_fk'],
    //         'dekan' => ['dekan', 'kadep', 'kaprodi'],
    //         'wadek' => ['wadek', 'sekdep', 'sekprodi'],

    //         'created_at' => ['created_at'],
    //         'updated_at' => ['updated_at'],
    //     ];

    //     $this->sortField($table, $sortField, $columns, $aliases);

    //     if ($table === 'program_studi' && ($sortField === 'departemen' || $sortField === 'fakultas')) {
    //         $this->sortField = 'program_studi';
    //     }
    // }

    public function switchingTable($table)
    {
        $this->switchTable = $table;
        $this->syncSortField($table, $this->sortField);

        $limits = [
            '' => 75,
            'departemen' => 50,
            'fakultas' => 10,
        ];

        if (isset($limits[$table])) {
            $this->perPage = min((int) $this->perPage, $limits[$table]);
        }

        $this->resetPage();

        $targetPath = '/study-program-management'.(in_array($table, ['prodi', '', null], true) ? '' : '/'.$table);
        $this->dispatch('table-switched', switchTable: $table, targetUrl: $targetPath);
    }

    public function buttonStrataFilter($queryPr)
    {
        if (in_array($this->filterPr, ['sarjana', 'magister', 'doktor'])) {
            $queryPr->where('strata', ucfirst($this->filterPr));
        }
    }

    // public function placeholder()
    // {
    //     return view('livewire.global.livewire-skeletons.table-placeholder');
    // }

    public function render()
    {
        try {
            $queryPr = collect();
            $queryDp = collect();
            $queryFk = collect();

            if ($this->switchTable === 'fakultas') {
                $queryFk = $this->inputFkSearch();
            } elseif ($this->switchTable === 'departemen') {
                $queryDp = $this->inputDpSearch();
            } else {
                $queryPr = $this->inputPrSearch();
            }

            $prodis = collect();
            $departemens = collect();
            $fakultas = collect();

            // =========================
            // SOFT DELETE
            // =========================
            if ($this->showDeleted && $this->AuthCheck('admin')) {
                if ($this->switchTable === 'fakultas') {
                    $queryFk->onlyTrashed();

                } elseif ($this->switchTable === 'departemen') {
                    $queryDp->onlyTrashed();

                } else {
                    $queryPr->onlyTrashed();

                }
            }
            $stats = $this->getStatsProdi($this->showDeleted);

            if ($this->switchTable === '' || $this->switchTable === 'prodi') {
                $this->addMataKuliahProdiPr($queryPr, 'count_mk', 'count_rps', 'count_rps_aktif', 'count_rps_draf');
                $this->buttonStrataFilter($queryPr);
            }

            // =========================
            // PAGINATION
            // =========================
            if ($this->searchMode == 'complex') {
                if ($this->switchTable === 'fakultas') {
                    $fakultas = $this->searchOutputPr($queryFk, $this->search, $this->perPage, $this->sortField, $this->sortDirection);
                } elseif ($this->switchTable === 'departemen') {
                    $departemens = $this->searchOutputPr($queryDp, $this->search, $this->perPage, $this->sortField, $this->sortDirection);
                } else {
                    $prodis = $this->searchOutputPr($queryPr, $this->search, $this->perPage, $this->sortField, $this->sortDirection);
                }
            } else {
                if ($this->switchTable === 'fakultas') {
                    $fakultas = $queryFk->paginate($this->perPage);
                } elseif ($this->switchTable === 'departemen') {
                    $departemens = $queryDp->paginate($this->perPage);
                } else {
                    $prodis = $queryPr->paginate($this->perPage);
                }
            }

            // =========================
            // COUNT (ISOLATED QUERY)
            // =========================
            $countPr = Prodi::query();
            $countDp = Departemen::query();
            $countFk = Fakultas::query();

            if ($this->showDeleted && $this->AuthCheck('admin')) {
                $countPr->onlyTrashed();
                $countDp->onlyTrashed();
                $countFk->onlyTrashed();
            }

            return view('livewire.admin.prodi-management', [
                'prodis' => $prodis,
                'departemens' => $departemens,
                'fakultas' => $fakultas,

                'stats' => $stats,
            ]);

        } catch (QueryException $e) {
            $message = 'Terjadi kesalahan database: '.$e->getMessage();
            session()->flash('error', $message);
            $this->toast(text: $message, variant: 'danger');

            return view('livewire.admin.prodi-management', [
                'prodis' => Prodi::whereRaw('1=0')->paginate($this->perPage),
                'departemens' => Departemen::whereRaw('1=0')->paginate($this->perPage),
                'fakultas' => Fakultas::whereRaw('1=0')->paginate($this->perPage),

                'stats' => [
                    'prodi' => '-',
                    'sarjana' => '-',
                    'magister' => '-',
                    'doktor' => '-',
                    'departemen' => '-',
                    'fakultas' => '-',
                ],
            ]);
        }
    }
}
