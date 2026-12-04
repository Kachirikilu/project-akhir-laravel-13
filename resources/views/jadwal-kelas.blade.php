@php
    $role = Auth::user()->role;
    $prefix = request()->routeIs('sesi-jadwal-kelas') ? 'Sesi Kelas' : 'Jadwal Kelas';

    $pageTitle = __("$prefix $role");
@endphp

<x-layouts::app :title="$pageTitle">
    <livewire:staff.obe-management.rps-management.show-rps-management lazy />

    @if (Auth::user()->admin || Auth::user()->dosen)
        @if (request()->routeIs('jadwal-kelas'))
            <livewire:all-role.kelas-management.jadwal-management.modal-jadwal-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.delete-jadwal-management lazy />
        @endif
        @if (request()->routeIs('jadwal-kelas') || request()->routeIs('sesi-jadwal-kelas'))
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.excel-nilai-sesi-management lazy />
        @endif
        @if (request()->routeIs('sesi-jadwal-kelas'))
            <livewire:all-role.kelas-management.jadwal-management.modal-jadwal-management :isSesi="1" lazy />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.modal-sesi-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.nilai-absensi-sesi-management lazy />
        @endif
    @endif

    @if (Auth::user()->mahasiswa)
        @if (request()->routeIs('sesi-jadwal-kelas'))
            <livewire:all-role.kelas-management.jadwal-management.left-jadwal-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.absensi-sesi-management lazy />
        @endif
    @endif
    <div class="flex h-full max-w-[4600px] flex-1 flex-col rounded-xl">
        <div class="relative h-full flex-1 mb-96 rounded-xl sm:border-2 sm:border-[var(--border-wadah-color)]">
            @if (request()->routeIs('jadwal-kelas'))
                <livewire:all-role.kelas-management.jadwal-management :isJadwalOnly="true" :kode_kelas="false"
                    :switchTable="request()->route('switchTable')" />
            @elseif(request()->routeIs('sesi-jadwal-kelas'))
                <livewire:all-role.kelas-management.jadwal-management.sesi-management :kode_kelas="request()->route('kode_kelas')"
                    :kode_jadwal_short="request()->route('kode_jadwal_short')" :isJadwalOnly="true" :switchTable="request()->route('switchTable') ?? 'hari-ini'" />
            @endif
        </div>
    </div>
</x-layouts::app>
