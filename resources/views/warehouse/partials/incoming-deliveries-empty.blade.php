<div class="px-6 py-14 text-center sm:px-10">
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
        <x-icon name="truck" class="h-6 w-6" />
    </span>
    <h3 class="mt-4 text-base font-semibold text-slate-900">No incoming deliveries</h3>
    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
        Trips currently marked In Transit will appear here. Once a trip arrives, confirm it here to make it available for weighing.
    </p>
    <a href="{{ route('role.weighing.pending', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-amber-700 transition hover:text-amber-800">
        Go to Weighing Operations
        <x-icon name="arrow-right" class="h-4 w-4" />
    </a>
</div>
