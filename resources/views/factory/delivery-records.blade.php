@extends('layouts.app')

@section('title', 'Delivery Records')
@section('description', 'Review trips confirmed as arrived or collected at the factory.')

@section('content')
    <section aria-labelledby="factory-delivery-records-heading">
        <div class="mb-6">
            <p class="text-sm text-slate-500">Factory operations</p>
            <h2 id="factory-delivery-records-heading" class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
                Delivery Records
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                All trips confirmed as arrived or collected, whether or not weighing is complete.
            </p>
        </div>

        <div class="surface-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold text-slate-900">Arrived / Collected Trips</h3>
                <p class="mt-1 text-sm text-slate-500">Includes trips awaiting weighing and trips with completed weighing.</p>
            </div>

            @if ($trips->isEmpty())
                <div class="px-6 py-14 text-center sm:px-10">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <x-icon name="truck" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">No collected trips yet</h3>
                    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
                        Trips will appear here after the warehouse confirms arrival.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-[68rem] w-full text-sm">
                        <caption class="sr-only">Trips confirmed as arrived or collected</caption>
                        <thead class="bg-slate-50/80 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Trip</th>
                                <th scope="col" class="px-5 py-3.5">Request</th>
                                <th scope="col" class="px-5 py-3.5">Farmer</th>
                                <th scope="col" class="px-5 py-3.5">Transport team</th>
                                <th scope="col" class="px-5 py-3.5">Driver / Vehicle</th>
                                <th scope="col" class="px-5 py-3.5">Scheduled</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Planned (tons)</th>
                                <th scope="col" class="px-5 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($trips as $trip)
                                <tr class="transition-colors hover:bg-slate-50/80">
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">
                                        #{{ $trip->trip_number }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $trip->supplyRequest?->request_number ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $trip->supplyRequest?->farmer?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        {{ $trip->transportTeam?->name ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="block text-slate-700">
                                            {{ $trip->driverTeamMember?->name ?? 'Driver not assigned' }}
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $trip->vehicle?->registration_number ?? 'Vehicle not assigned' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="block text-slate-700">
                                            {{ $trip->scheduled_at?->format('M j, Y') ?? 'Not scheduled' }}
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            {{ $trip->scheduled_at?->format('g:i A') ?? '' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums text-slate-900">
                                        {{ number_format((float) $trip->planned_tonnage, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($trip->status?->key === 'delivered')
                                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                Delivered / Weighed
                                            </span>
                                        @else
                                            <span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-medium text-teal-700">
                                                Arrived / Collected
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($trips->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $trips->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>
@endsection
