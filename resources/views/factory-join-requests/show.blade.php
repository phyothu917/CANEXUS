@extends('layouts.app')

@section('title', 'Factory Staff Join Request Details')

@section('description', 'View staff membership application details and review the application.')

@section('content')
    <div class="mx-auto max-w-5xl space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-semibold text-gray-800">
                    Factory Staff Join Request
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Application details and review status.
                </p>
            </div>

            <a href="{{ route('role.factory-join-requests.index', [
                'roleSlug' => request()->route('roleSlug'),
            ]) }}"
                class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back to Applications
            </a>

        </div>

        {{-- Application Details --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-gray-800">
                Application Information
            </h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Applicant
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        {{ collect([$data->user?->first_name, $data->user?->middle_name, $data->user?->last_name])->filter()->implode(' ') ?:
                            'N/A' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Requested Role
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        {{ $data->requestedRole?->name ?? 'N/A' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Factory
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        {{ $data->factory?->name ?? 'N/A' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Application Status
                    </dt>

                    <dd class="mt-1">
                        @if ($data->status === 'approved')
                            <span
                                class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                                Approved
                            </span>
                        @elseif ($data->status === 'rejected')
                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-medium text-red-700">
                                Rejected
                            </span>
                        @else
                            <span
                                class="inline-flex rounded-full bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">
                                Pending
                            </span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Submitted Date
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        {{ $data->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                    </dd>
                </div>

            </dl>
        </div>

        {{-- Review Information --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <h2 class="mb-5 text-lg font-semibold text-gray-800">
                Review Information
            </h2>

            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Reviewed By
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        @if ($data->reviewer)
                            {{ collect([$data->reviewer->first_name, $data->reviewer->middle_name, $data->reviewer->last_name])->filter()->implode(' ') }}
                        @else
                            Not reviewed yet
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">
                        Reviewed Date
                    </dt>

                    <dd class="mt-1 text-sm text-gray-800">
                        {{ $data->reviewed_at?->format('d M Y, h:i A') ?? 'Not reviewed yet' }}
                    </dd>
                </div>

                @if ($data->status === 'rejected')
                    <div class="sm:col-span-2">
                        <dt class="text-sm font-medium text-gray-500">
                            Rejection Reason
                        </dt>

                        <dd class="mt-1 whitespace-pre-line text-sm text-gray-800">
                            {{ $data->rejection_reason ?: 'No rejection reason provided.' }}
                        </dd>
                    </div>
                @endif

            </dl>
        </div>

        {{-- Factory Account Review Form --}}
        @if (auth()->user()?->role?->name === 'factory_account' &&
                $data->status === 'pending' &&
                $data->factory?->user_id === auth()->id())
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

                <h2 class="text-lg font-semibold text-gray-800">
                    Review Staff Application
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Approve or reject this staff membership application.
                </p>

                <form
                    action="{{ route('role.factory-join-requests.review', [
                        'roleSlug' => request()->route('roleSlug'),
                        'factory' => $data->factory_id,
                        'id' => $data->id,
                    ]) }}"
                    method="POST" class="mt-5 space-y-5">

                    @csrf
                    @method('PUT')

                    {{-- Decision --}}
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">
                            Decision <span class="text-red-500">*</span>
                        </label>

                        <select name="status" id="status" required
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#C49A45] focus:ring-[#C49A45]">

                            <option value="">Select decision</option>

                            <option value="approved" {{ old('status') === 'approved' ? 'selected' : '' }}>
                                Approve
                            </option>

                            <option value="rejected" {{ old('status') === 'rejected' ? 'selected' : '' }}>
                                Reject
                            </option>

                        </select>

                        @error('status')
                            <p class="mt-1 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Rejection Reason --}}
                    <div>
                        <label for="rejection_reason" class="block text-sm font-medium text-gray-700">
                            Rejection Reason
                        </label>

                        <textarea name="rejection_reason" id="rejection_reason" rows="4" maxlength="2000"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#C49A45] focus:ring-[#C49A45]"
                            placeholder="Provide a reason when rejecting the application.">{{ old('rejection_reason') }}</textarea>

                        @error('rejection_reason')
                            <p class="mt-1 text-sm text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Submit --}}
                    <div class="flex justify-end">
                        <button type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-[#C49A45] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#AD8437] focus:outline-none focus:ring-2 focus:ring-[#C49A45] focus:ring-offset-2">
                            Submit Decision
                        </button>
                    </div>

                </form>
            </div>
        @endif

    </div>
@endsection
