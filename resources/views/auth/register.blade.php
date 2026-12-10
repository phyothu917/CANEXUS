 @extends('layouts.guest')

 @section('title', !empty($googleRegistration) ? 'Complete Google Registration' : 'Create Account')
 @section('description', 'Create your CANEXUS account.')

 @section('content')

     <div class="mx-auto w-full max-w-[38rem] space-y-5">

         {{-- Page Heading --}}
         <div class="space-y-1">
             <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#B18A3D]">
                 Get Started
             </p>

             <h2 class="text-2xl font-semibold tracking-tight text-[#344054]">
                 {{ !empty($googleRegistration) ? 'Choose your account type' : 'Create your account' }}
             </h2>

             <p class="text-xs text-[#667085]">
                 {{ !empty($googleRegistration)
                     ? 'Select how you would like to use the CANEXUS platform.'
                     : 'Join CANEXUS and connect with the sugarcane procurement network.' }}
             </p>
         </div>

         {{-- Google Registration --}}
         @if (!empty($googleRegistration))

             <div class="rounded-lg border border-[#E5DCCB] bg-[#F8F3E9] px-4 py-3 text-sm text-[#344054]">
                 Please complete CANEXUS registration before signing in with Google.
             </div>

             <div class="rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-4 py-3">
                 <p class="text-xs text-[#667085]">Google account</p>
                 <p class="mt-1 text-sm font-semibold text-[#344054]">
                     {{ $googleUser['name'] ?? '' }}
                 </p>
                 <p class="text-xs text-[#667085]">
                     {{ $googleUser['email'] ?? '' }}
                 </p>
             </div>

             <form method="POST" action="{{ route('google.register.store') }}" class="space-y-4" x-data="{ selectedRole: @js(old('account_type', '')) }">
                 @csrf

                 <div class="space-y-3">

                     @php
                         $accountTypes = [
                             'user' => [
                                 'title' => 'Farmer',
                                 'description' =>
                                     'Browse factories, procurement prices, and submit sugarcane supply requests.',
                                 'icon' => 'sprout',
                             ],
                             'factory_account' => [
                                 'title' => 'Factory Account',
                                 'description' => 'Register and manage a sugar factory on the CANEXUS platform.',
                                 'icon' => 'factory',
                             ],
                             'factory_manager' => [
                                 'title' => 'Factory Manager',
                                 'description' => 'Manage factory operations and coordinate factory activities.',
                                 'icon' => 'building-2',
                             ],
                             'warehouse' => [
                                 'title' => 'Warehouse',
                                 'description' => 'Manage warehouse operations and stock-related activities.',
                                 'icon' => 'warehouse',
                             ],
                             'transport_leader' => [
                                 'title' => 'Transport Leader',
                                 'description' => 'Coordinate factory drivers, trucks, and delivery activities.',
                                 'icon' => 'truck',
                             ],
                             'driver' => [
                                 'title' => 'Driver',
                                 'description' => 'Participate in factory transport and delivery operations.',
                                 'icon' => 'car-front',
                             ],
                         ];
                     @endphp

                     @foreach ($accountTypes as $value => $accountType)
                         <button type="button" @click="selectedRole = '{{ $value }}'"
                             :aria-pressed="selectedRole === '{{ $value }}'"
                             class="group flex w-full items-start gap-3 rounded-xl border p-4 text-left transition duration-200 focus:outline-none focus:ring-2 focus:ring-[#C49A45] focus:ring-offset-2"
                             :class="selectedRole === '{{ $value }}'
                                 ?
                                 'border-[#C49A45] bg-[#F0E5CE] ring-1 ring-[#C49A45] shadow-sm' :
                                 'border-[#E5DCCB] bg-[#FCFAF5] hover:border-[#C49A45] hover:bg-[#F8F3E9]'">
                             <span
                                 class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#F0E5CE] text-[#9B7835]">
                                 <x-icon name="{{ $accountType['icon'] }}" class="h-5 w-5" />
                             </span>

                             <span class="min-w-0 flex-1">
                                 <span class="block text-sm font-semibold text-[#344054]">
                                     {{ $accountType['title'] }}
                                 </span>

                                 <span class="mt-1 block text-xs leading-5 text-[#667085]">
                                     {{ $accountType['description'] }}
                                 </span>
                             </span>

                             <span
                                 class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition"
                                 :class="selectedRole === '{{ $value }}'
                                     ?
                                     'border-[#C49A45] bg-[#C49A45] text-white' :
                                     'border-[#C9BFAE] bg-transparent text-transparent'">
                                 <x-icon name="check" class="h-3 w-3" />
                             </span>
                         </button>
                     @endforeach
                 </div>

                 <input type="hidden" name="account_type" :value="selectedRole">

                 @error('account_type')
                     <p class="text-xs text-red-600">{{ $message }}</p>
                 @enderror

                 <button type="submit" :disabled="!selectedRole"
                     class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#C49A45] px-5 py-3 text-sm font-semibold text-[#344054] shadow-sm transition duration-200 hover:bg-[#B48B3D] focus:outline-none focus:ring-2 focus:ring-[#C49A45] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                     Continue with Google
                     <x-icon name="arrow-right" class="h-4 w-4" />
                 </button>

                 <p class="text-center text-xs text-[#667085]">
                     Selected the wrong Google account?

                     <a href="{{ route('login') }}" class="font-semibold text-[#9B7835] transition hover:text-[#76591F]">
                         Back to Sign In
                     </a>
                 </p>
             </form>
         @else
             {{-- Existing Normal Registration --}}
             @if (session('status'))
                 <div class="rounded-lg border border-[#E5DCCB] bg-[#F8F3E9] px-4 py-3 text-sm text-[#344054]">
                     {{ session('status') }}
                 </div>
             @endif

             <form method="POST" action="{{ route('register') }}" class="space-y-4" data-recaptcha-action="register"
                 x-data="{
                     accountType: @js(old('account_type', '')),
                 
                     get isFactory() {
                         return this.accountType === 'factory_account';
                     },
                 
                     get isStaff() {
                         return [
                             'factory_manager',
                             'warehouse',
                             'transport_leader',
                             'driver'
                         ].includes(this.accountType);
                     }
                 }">
                 @csrf

                 {{-- Account Type --}}
                 <div class="space-y-1.5">
                     <label for="account_type" class="block text-xs font-semibold text-[#344054]">
                         Account Type <span class="text-red-500">*</span>
                     </label>

                     <select id="account_type" name="account_type" x-model="accountType" required
                         class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">
                         <option value="" disabled>Select your account type</option>
                         <option value="user">Farmer</option>
                         <option value="factory_account">Factory</option>
                         <option value="factory_manager">Factory Manager</option>
                         <option value="warehouse">Warehouse Manager</option>
                         <option value="transport_leader">Transport Leader</option>
                         <option value="driver">Driver</option>
                     </select>

                     @error('account_type')
                         <p class="text-xs text-red-600">{{ $message }}</p>
                     @enderror
                 </div>

                 {{-- Factory Selection (Staff Only) --}}
                 <div x-show="isStaff" x-cloak x-transition class="space-y-1.5">
                     <label for="factory_id" class="block text-xs font-semibold text-[#344054]">
                         Select Factory <span class="text-red-500">*</span>
                     </label>

                     <select id="factory_id" name="factory_id" :required="isStaff" :disabled="!isStaff"
                         class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20 disabled:cursor-not-allowed disabled:opacity-60">
                         <option value="" disabled {{ old('factory_id') ? '' : 'selected' }}>
                             Select a factory
                         </option>

                         @foreach ($factories ?? collect() as $factory)
                             <option value="{{ $factory->id }}"
                                 {{ (string) old('factory_id') === (string) $factory->id ? 'selected' : '' }}>
                                 {{ $factory->name }}
                             </option>
                         @endforeach
                     </select>

                     @error('factory_id')
                         <p class="text-xs text-red-600">{{ $message }}</p>
                     @enderror

                     <p class="text-[11px] leading-4 text-[#8A8F98]">
                         Your registration request will be sent to the selected factory for approval.
                     </p>
                 </div>

                 {{-- Name and Email --}}
                 <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                     <div class="space-y-1.5">
                         <label for="name" class="block text-xs font-semibold text-[#344054]">
                             <span x-text="isFactory ? 'Factory Name' : 'Full Name'"></span>
                             <span class="text-red-500">*</span>
                         </label>

                         <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                             autocomplete="name"
                             :placeholder="isFactory ? 'Enter your factory name' : 'Enter your full name'"
                             class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                         @error('name')
                             <p class="text-xs text-red-600">{{ $message }}</p>
                         @enderror
                     </div>

                     <div class="space-y-1.5">
                         <label for="email" class="block text-xs font-semibold text-[#344054]">
                             Email Address <span class="text-red-500">*</span>
                         </label>

                         <input id="email" type="email" name="email" value="{{ old('email') }}" required
                             autocomplete="username" placeholder="Enter your email"
                             class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                         @error('email')
                             <p class="text-xs text-red-600">{{ $message }}</p>
                         @enderror
                     </div>
                 </div>

                 {{-- Phone Number --}}
                 <div class="space-y-1.5">
                     <label for="phone" class="block text-xs font-semibold text-[#344054]">
                         Phone Number <span class="text-red-500">*</span>
                     </label>

                     <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required
                         autocomplete="tel" inputmode="tel" placeholder="e.g. +959123456789"
                         class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                     @error('phone')
                         <p class="text-xs text-red-600">{{ $message }}</p>
                     @enderror
                 </div>

                 {{-- Password and Confirmation --}}
                 <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                     <div class="space-y-1.5" x-data="{ showPassword: false }">
                         <label for="password" class="block text-xs font-semibold text-[#344054]">
                             Password <span class="text-red-500">*</span>
                         </label>

                         <div class="relative">
                             <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required
                                 autocomplete="new-password" placeholder="Create a password"
                                 class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 pr-10 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                             <button type="button" @click="showPassword = !showPassword"
                                 class="absolute inset-y-0 right-0 flex items-center px-3 text-[#98A2B3] hover:text-[#344054]"
                                 :aria-label="showPassword ? 'Hide password' : 'Show password'">
                                 <x-icon name="eye" class="h-4 w-4" x-show="!showPassword" />
                                 <x-icon name="eye-off" class="h-4 w-4" x-show="showPassword" />
                             </button>
                         </div>

                         @error('password')
                             <p class="text-xs text-red-600">{{ $message }}</p>
                         @enderror
                     </div>

                     <div class="space-y-1.5" x-data="{ showPassword: false }">
                         <label for="password_confirmation" class="block text-xs font-semibold text-[#344054]">
                             Confirm Password <span class="text-red-500">*</span>
                         </label>

                         <div class="relative">
                             <input id="password_confirmation" :type="showPassword ? 'text' : 'password'"
                                 name="password_confirmation" required autocomplete="new-password"
                                 placeholder="Confirm your password"
                                 class="w-full rounded-lg border border-[#E5DCCB] bg-[#FCFAF5] px-3.5 py-2.5 pr-10 text-sm text-[#344054] outline-none transition placeholder:text-[#A0A6B0] focus:border-[#C49A45] focus:ring-2 focus:ring-[#C49A45]/20">

                             <button type="button" @click="showPassword = !showPassword"
                                 class="absolute inset-y-0 right-0 flex items-center px-3 text-[#98A2B3] hover:text-[#344054]"
                                 :aria-label="showPassword ? 'Hide password' : 'Show password'">
                                 <x-icon name="eye" class="h-4 w-4" x-show="!showPassword" />
                                 <x-icon name="eye-off" class="h-4 w-4" x-show="showPassword" />
                             </button>
                         </div>

                         @error('password_confirmation')
                             <p class="text-xs text-red-600">{{ $message }}</p>
                         @enderror
                     </div>
                 </div>

                 {{-- Terms and Conditions --}}
                 <div class="space-y-1">
                     <label class="flex items-start gap-2.5 text-xs leading-5 text-[#667085]">
                         <input type="checkbox" name="terms" value="1" required
                             {{ old('terms') ? 'checked' : '' }}
                             class="mt-0.5 h-4 w-4 shrink-0 rounded border-[#C9BFAE] accent-[#C49A45] focus:ring-[#C49A45]">

                         <span>
                             I agree to the
                             <a href="#" class="font-semibold text-[#9B7835] hover:text-[#76591F]">
                                 Terms and Conditions
                             </a>
                             and
                             <a href="#" class="font-semibold text-[#9B7835] hover:text-[#76591F]">
                                 Privacy Policy
                             </a>.
                         </span>
                     </label>

                     @error('terms')
                         <p class="text-xs text-red-600">{{ $message }}</p>
                     @enderror
                 </div>

                 {{-- reCAPTCHA --}}
                 <input type="hidden" name="recaptcha_token" value="">

                 @error('recaptcha_token')
                     <p class="text-xs text-red-600">{{ $message }}</p>
                 @enderror

                 {{-- Submit Button --}}
                 <button type="submit"
                     class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#C49A45] px-5 py-3 text-sm font-semibold text-[#344054] shadow-sm transition duration-200 hover:bg-[#B48B3D] focus:outline-none focus:ring-2 focus:ring-[#C49A45] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                     Create Account
                     <x-icon name="arrow-right" class="h-4 w-4" />
                 </button>

                 <p class="text-center text-xs text-[#667085]">
                     Already have an account?
                     <a href="{{ route('login') }}" class="font-semibold text-[#9B7835] transition hover:text-[#76591F]">
                         Sign in
                     </a>
                 </p>
             </form>

         @endif
     </div>

 @endsection
