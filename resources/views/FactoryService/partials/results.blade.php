<div class="surface-card overflow-hidden">
    @if ($factoryservice->count())
        <div class="overflow-x-auto">
            <table class="min-w-[54rem] w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Factory
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Factory Account
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Contact
                        </th>

                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Factory Status
                        </th>

                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($factoryservice as $factory)
                        <tr class="transition hover:bg-slate-50">
                            {{-- Factory --}}
                            <td class="px-5 py-4">
                                <a href="{{ route('role.factories.show', ['id' => $factory->id]) }}"
                                    class="block font-medium text-slate-800 transition hover:text-amber-700">
                                    {{ $factory->name }}
                                </a>

                                <p class="mt-1 text-xs text-slate-500">
                                    Factory #{{ $factory->id }}
                                </p>
                            </td>

                            {{-- Factory Account --}}
                            <td class="px-5 py-4">
                                @if ($factory->user)
                                    <p class="text-sm font-medium text-slate-800">
                                        {{ collect([$factory->user->first, $factory->user->middle, $factory->user->last])->filter()->implode(' ') ?:
                                            '—' }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $factory->user->email ?: 'No email' }}
                                    </p>
                                @else
                                    <span class="text-sm text-slate-400">
                                        No account linked
                                    </span>
                                @endif
                            </td>

                            {{-- Contact --}}
                            <td class="px-5 py-4">
                                <p class="text-sm text-slate-700">
                                    {{ $factory->contact_phone ?: '—' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $factory->contact_email ?: '—' }}
                                </p>
                            </td>

                            {{-- Factory Status --}}
                            <td class="px-5 py-4">
                                @if ($factory->is_active)
                                    <span
                                        class="inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                        Active
                                    </span>
                                @else
                                    <span
                                        class="inline-flex rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('role.factories.show', ['id' => $factory->id]) }}"
                                    class="inline-flex items-center rounded-lg border border-slate-200
                                           bg-white px-3 py-1.5 text-xs font-medium text-slate-700
                                           transition hover:bg-slate-50">
                                    View
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div
            class="flex flex-col gap-3 border-t border-slate-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                Showing
                <span class="font-medium text-slate-700">
                    {{ $factoryservice->firstItem() }}–{{ $factoryservice->lastItem() }}
                </span>
                of
                <span class="font-medium text-slate-700">
                    {{ $factoryservice->total() }}
                </span>
                factories
            </p>

            @if (method_exists($factoryservice, 'links'))
                {{ $factoryservice->links() }}
            @endif
        </div>
    @else
        {{-- Empty State --}}
        <div class="px-6 py-14 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                <x-icon name="factory" class="h-6 w-6 text-slate-400" />
            </div>

            <h3 class="mt-4 text-sm font-semibold text-slate-800">
                No factories found
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Registered factories will appear here.
            </p>
        </div>
    @endif
</div>
