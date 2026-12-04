@php
    $pageTitle = __('Class Management');

    if (request()->routeIs('jadwal-management')) {
        $pageTitle = __('Jadwal Kelas');
    } elseif (request()->routeIs('sesi-management')) {
        $pageTitle = __('Sesi Kelas');
    }
@endphp

<x-layouts::app :title="$pageTitle">
    <livewire:staff.obe-management.rps-management.show-rps-management lazy />
    @if (Auth::user()->admin || Auth::user()->dosen)
        @if (request()->routeIs('class-management'))
            <livewire:all-role.kelas-management.modal-kelas-management lazy />
            <livewire:all-role.kelas-management.delete-kelas-management lazy />
        @elseif (request()->routeIs('jadwal-management'))
            <livewire:all-role.kelas-management.modal-kelas-management :isJadwal="1" />
            <livewire:all-role.kelas-management.jadwal-management.modal-jadwal-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.delete-jadwal-management lazy />
        @endif
        @if (request()->routeIs('jadwal-management') || request()->routeIs('sesi-management'))
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.excel-nilai-sesi-management lazy />
        @endif
        @if (request()->routeIs('sesi-management'))
            <livewire:all-role.kelas-management.jadwal-management.modal-jadwal-management :isSesi="1" />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.modal-sesi-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.nilai-absensi-sesi-management lazy />
        @endif
    @endif

    @if (Auth::user()->mahasiswa)
        @if (request()->routeIs('jadwal-management'))
            <livewire:all-role.kelas-management.jadwal-management.join-jadwal-management lazy />
        @elseif (request()->routeIs('sesi-management'))
            <livewire:all-role.kelas-management.jadwal-management.left-jadwal-management lazy />
            <livewire:all-role.kelas-management.jadwal-management.sesi-management.absensi-sesi-management lazy />
        @endif
    @endif
    <div class="flex h-full max-w-[4600px] flex-1 flex-col rounded-xl">
        <div class="relative h-full flex-1 mb-96 rounded-xl sm:border-2 sm:border-[var(--border-wadah-color)]">
            @if (request()->routeIs('class-management'))
                <livewire:all-role.kelas-management :switchTable="request()->route('switchTable') ?? ''" :switchTable2="request()->route('switchTable2') ?? 'card'" />
            @elseif (request()->routeIs('jadwal-management'))
                <livewire:all-role.kelas-management.jadwal-management :isJadwalOnly="false" :kode_kelas="request()->route('kode_kelas')"
                    :switchTable="request()->route('switchTable')" />
            @elseif(request()->routeIs('sesi-management'))
                <livewire:all-role.kelas-management.jadwal-management.sesi-management :isJadwalOnly="false"
                    :kode_kelas="request()->route('kode_kelas')" :kode_jadwal_short="request()->route('kode_jadwal_short')" :switchTable="request()->route('switchTable') ?? 'hari-ini'" />
            @endif
        </div>
    </div>
</x-layouts::app>
