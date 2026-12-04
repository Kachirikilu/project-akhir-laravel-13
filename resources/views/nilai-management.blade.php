@php
    $pageTitle = __('Nlai dan Capaian Mahasiswa');

    if (request()->routeIs('nilai-mahasiswa-management')) {
        $pageTitle = __('Periode Nilai Mahasiswa Mahasiswa');
    } elseif (request()->routeIs('rps-mahasiswa-management')) {
        $pageTitle = __('Nilai Mahasiswa');
    }
@endphp

<x-layouts::app :title="$pageTitle">
    @if (request()->routeIs('nilai-capaian'))
        @if (Auth::user()->tingkat < 4 && (Auth::user()->admin?->pr_rel || Auth::user()->dosen?->pr_rel))
            <livewire:staff.nilai-management.lock-nilai-management lazy />
        @endif
    @endif
    @if (request()->routeIs('nilai-capaian') && Auth::user()->admin)
        <livewire:admin.user-management.modal-user-management lazy />
        <livewire:admin.user-management.delete-user-management lazy />
    @endif
    @if (request()->routeIs('nilai-mahasiswa-management'))
        <livewire:staff.obe-management.cpl-management.modal-cpl-management lazy />
        <livewire:staff.obe-management.cpl-management.list-rps-cpl-management :withCapaian="1" />
        <livewire:staff.obe-management.cpl-management.delete-cpl-management lazy />
        <livewire:staff.obe-management.rps-management.show-rps-management lazy />
    @endif
    @if (request()->routeIs('nilai-capaian') || request()->routeIs('rps-mahasiswa-management'))
        <livewire:admin.user-management.list-rps-user-management :noModalRPS="1" lazy />
    @endif
    @if (request()->routeIs('rps-mahasiswa-management'))
        <livewire:staff.nilai-management.nilai-mahasiswa-management.rps-mahasiswa-management.delete-rps-mahasiswa-management
            lazy />
    @endif

    @if (request()->routeIs('rps-mahasiswa-management') || request()->routeIs('rps-capaian-mahasiswa-management'))
        <livewire:staff.nilai-management.nilai-mahasiswa-management.rps-mahasiswa-management.modal-rps-mahasiswa-management
            lazy />
    @endif

    @if (request()->routeIs('nilai-capaian') ||
            request()->routeIs('rps-mahasiswa-management') ||
            request()->routeIs('rps-capaian-mahasiswa-management'))
        <livewire:staff.obe-management.rps-management.show-rps-management lazy />
    @endif
    <div class="flex h-full max-w-[4600px] flex-1 flex-col rounded-xl">
        <div class="relative h-full flex-1 mb-96 rounded-xl sm:border-2 sm:border-[var(--border-wadah-color)]">
            @if (request()->routeIs('nilai-capaian'))
                <livewire:staff.nilai-management :switch-table="request()->route('switchTable')" />
            @elseif (request()->routeIs('nilai-mahasiswa-management'))
                <livewire:staff.nilai-management.nilai-mahasiswa-management :nim="request()->route('nim')" :switch-table="request()->route('switchTable')" />
            @elseif (request()->routeIs('rps-mahasiswa-management'))
                <livewire:staff.nilai-management.nilai-mahasiswa-management.rps-mahasiswa-management :nim="request()->route('nim')"
                    :ganjil_genap="request()->route('ganjil_genap')" :akademik="request()->route('akademik')" />
            @elseif (request()->routeIs('rps-capaian-mahasiswa-management'))
                <livewire:staff.nilai-management.rps-capaian-mahasiswa-management :kode_rps="request()->route('kode_rps')" />
            @endif

        </div>
    </div>
</x-layouts::app>
