@php
    $pageTitle = __('Periode Nilai Mahasiswa Saya');

    if (request()->routeIs('rps-mahasiswa')) {
        $pageTitle = __('Manajemen Nilai Saya');
    }
@endphp

<x-layouts::app :title="$pageTitle">
    @if (request()->routeIs('nilai-mahasiswa'))
        <livewire:staff.obe-management.cpl-management.list-rps-cpl-management :withCapaian="1" lazy />
        <livewire:staff.obe-management.rps-management.show-rps-management lazy />
    @endif
    @if (request()->routeIs('rps-mahasiswa'))
        <livewire:staff.nilai-management.nilai-mahasiswa-management.rps-mahasiswa-management.modal-rps-mahasiswa-management
            lazy />
        <livewire:staff.obe-management.rps-management.show-rps-management lazy />
    @endif
    <div class="flex h-full max-w-[4600px] flex-1 flex-col rounded-xl">
        <div class="relative h-full flex-1 mb-96 rounded-xl sm:border-2 sm:border-[var(--border-wadah-color)]">
            @if (request()->routeIs('nilai-mahasiswa'))
                <livewire:staff.nilai-management.nilai-mahasiswa-management :isNilaiMhs="true" :nim="Auth::user()->mahasiswa->nim"
                    :switch-table="request()->route('switchTable')" />
            @elseif (request()->routeIs('rps-mahasiswa'))
                <livewire:staff.nilai-management.nilai-mahasiswa-management.rps-mahasiswa-management :isNilaiMhs="true"
                    :nim="Auth::user()->mahasiswa->nim" :ganjil_genap="request()->route('ganjil_genap')" :akademik="request()->route('akademik')" />
            @endif
        </div>
    </div>
</x-layouts::app>
