 @extends('layouts.app')

 @section('title', 'Staff Join Request Details')
 @section('description', 'View factory staff membership application details.')

 @section('content')
     @php
         $applicantName =
             collect([$data->user?->first_name, $data->user?->middle_name, $data->user?->last_name])
                 ->filter()
                 ->implode(' ') ?:
             'Unknown applicant';

         $reviewerName =
             collect([$data->reviewer?->first_name, $data->reviewer?->middle_name, $data->reviewer?->last_name])
                 ->filter()
                 ->implode(' ') ?:
             null;

         $statusClasses = [
             'pending' => 'bg-amber-50 text-amber-700',
             'approved' => 'bg-emerald-50 text-emerald-700',
             'rejected' => 'bg-red-50 text-red-700',
         ];
     @endphp

     <section aria-labelledby="join-request-heading">
         <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
             <div>
                 <h2 id="join-request-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                     Staff Join Request Details
                 </h2>
                 <p class="mt-1 text-sm text-slate-500">
                     Application #{{ $data->id }}
                 </p>
             </div>

             <a href="{{ route('role.factory-join-requests.index') }}"
                 class="text-sm font-medium text-amber-700 hover:text-amber-800">
                 ← Back to requests
             </a>
         </div>

         <div class="surface-card overflow-hidden">
             <div class="border-b border-slate-100 px-5 py-4">
                 <div class="flex flex-wrap items-center justify-between gap-3">
                     <h3 class="font-semibold text-slate-800">Application overview</h3>

                     <span
                         class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                        {{ $statusClasses[$data->status] ?? 'bg-slate-100 text-slate-600' }}">
                         {{ ucfirst($data->status) }}
                     </span>
                 </div>
             </div>

             <div class="grid gap-6 p-5 md:grid-cols-2">
                 <div>
                     <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                         Applicant
                     </p>
                     <p class="mt-1 text-sm font-medium text-slate-800">
                         {{ $applicantName }}
                     </p>
                     <p class="mt-1 text-sm text-slate-500">
                         {{ $data->user?->email ?? 'No email available' }}
                     </p>
                 </div>

                 <div>
                     <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                         Requested role
                     </p>
                     <p class="mt-1 text-sm font-medium text-slate-800">
                         {{ $data->requestedRole?->name ?? '—' }}
                     </p>
                 </div>

                 <div>
                     <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                         Factory
                     </p>
                     <p class="mt-1 text-sm font-medium text-slate-800">
                         {{ $data->factory?->name ?? '—' }}
                     </p>
                 </div>

                 <div>
                     <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                         Submitted
                     </p>
                     <p class="mt-1 text-sm text-slate-800">
                         {{ $data->created_at?->format('d M Y, h:i A') ?? '—' }}
                     </p>
                 </div>
             </div>

             <div class="border-t border-slate-100 px-5 py-4">
                 <h3 class="font-semibold text-slate-800">Review information</h3>

                 <div class="mt-4 grid gap-6 md:grid-cols-2">
                     <div>
                         <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                             Reviewed by
                         </p>
                         <p class="mt-1 text-sm text-slate-800">
                             {{ $reviewerName ?? 'Not reviewed yet' }}
                         </p>
                     </div>

                     <div>
                         <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                             Reviewed at
                         </p>
                         <p class="mt-1 text-sm text-slate-800">
                             {{ $data->reviewed_at?->format('d M Y, h:i A') ?? '—' }}
                         </p>
                     </div>

                     @if ($data->status === 'rejected')
                         <div class="md:col-span-2">
                             <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                 Rejection reason
                             </p>
                             <p class="mt-1 whitespace-pre-line text-sm text-slate-800">
                                 {{ $data->rejection_reason ?: 'No reason provided.' }}
                             </p>
                         </div>
                     @endif
                 </div>
             </div>
         </div>
     </section>
 @endsection
