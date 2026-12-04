<x-layouts::app :title="__('Course Management')">
    @if (Auth::user()->tingkat < 5)
        <livewire:staff.mk-management.modal-mk-management lazy />
        <livewire:staff.mk-management.delete-mk-management lazy />
    @endif
    <div class="flex h-full max-w-[4600px] flex-1 flex-col rounded-xl">
        <div class="relative h-full flex-1 mb-96 rounded-xl sm:border-2 sm:border-[var(--border-wadah-color)]">
            <livewire:staff.mata-kuliah-management :switch-table="request()->route('switchTable') ?? ''" />
        </div>
    </div>
</x-layouts::app>
