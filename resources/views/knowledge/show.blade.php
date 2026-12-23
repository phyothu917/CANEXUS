@extends('layouts.public')

@section('title', $post->title)

@section('content')
    @php
        $wordCount = str_word_count(strip_tags((string) $post->content));
        $readingMinutes = max(1, (int) ceil($wordCount / 200));
        $publishedDate = $post->published_at?->format('M j, Y');
    @endphp

    <style>
        .knowledge-detail-grid {
            display: grid;
            gap: 1.25rem;
        }

        .knowledge-header-grid {
            display: grid;
            gap: 1.25rem;
        }

        .knowledge-article-copy {
            font-family: Georgia, "Times New Roman", serif;
        }

        @media (min-width: 1024px) {
            .knowledge-detail-grid {
                grid-template-columns: minmax(0, 1fr) 260px;
            }
        }

        @media (min-width: 768px) {
            .knowledge-header-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>

    <article class="bg-[#F8F3E9]">
        <div class="mx-auto px-4 py-8 sm:px-6 sm:py-10 lg:px-8" style="max-width: 1436px;">
            <div class="flex items-center justify-between gap-4">
                <a href="{{ route('knowledge.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#344054] transition hover:text-[#A47C2D]">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    {{ __('Back to Knowledge Hub') }}
                </a>

                @if ($publishedDate)
                    <p class="hidden items-center gap-2 text-xs text-[#81847F] sm:flex">
                        <time datetime="{{ $post->published_at->toAtomString() }}">{{ $publishedDate }}</time>
                        <span aria-hidden="true">•</span>
                        <span>{{ $readingMinutes }} min read</span>
                    </p>
                @endif
            </div>

            <div class="knowledge-header-grid mt-5">
                <header class="flex min-h-[320px] flex-col justify-center overflow-hidden rounded-xl border border-[#E8E0D1] bg-white px-5 py-6 shadow-sm sm:px-6 sm:py-7">
                        @if ($post->tags->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach ($post->tags as $tag)
                                    <span class="rounded border border-[#DCE4F0] bg-[#F7F9FC] px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-[#64748B]">
                                        #{{ strtoupper($tag->name) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        <h1 class="knowledge-article-copy mt-4 max-w-3xl text-2xl font-bold leading-tight tracking-tight text-[#222222] sm:text-[32px]">
                            {{ $post->title }}
                        </h1>

                        @if ($post->excerpt)
                            <p class="mt-4 max-w-2xl text-[13px] leading-6 text-[#596273]">
                                {{ $post->excerpt }}
                            </p>
                        @endif

                        <p class="mt-5 text-xs text-[#81847F]">
                            <span>{{ __('Canexus Knowledge') }}</span>
                            @if ($publishedDate)
                                <span class="mx-2">•</span>
                                <time datetime="{{ $post->published_at->toAtomString() }}">{{ __('Published') }} {{ $publishedDate }}</time>
                            @endif
                        </p>
                </header>

                <section class="min-h-[320px] overflow-hidden rounded-xl border border-[#E8E0D1] bg-[#E9E2D5] shadow-sm">
                    @if ($post->media->isNotEmpty())
                        <img src="{{ route('knowledge.image', ['id' => $post->id]) }}"
                            alt="{{ $post->title }}"
                            class="h-full min-h-[320px] w-full object-cover"
                            fetchpriority="high">
                    @else
                        <img src="{{ asset('images/Sugarcane Farming and Modern Sugar Mill Manufacturing _ Portcane Industries.jpg') }}"
                            alt="{{ $post->title }}"
                            class="h-full min-h-[320px] w-full object-cover"
                            fetchpriority="high">
                    @endif
                </section>
            </div>

            <div class="knowledge-detail-grid mt-5">
                <main>

                    <div class="overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm">
                    <div class="knowledge-article-copy px-5 py-6 text-[14px] leading-7 text-[#4B5563] sm:px-6 sm:py-7">
                        <div class="whitespace-pre-line">{{ $post->content }}</div>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-[#E8E0D1] px-5 py-4 sm:px-6">
                        <a href="{{ route('knowledge.index') }}"
                            class="inline-flex items-center gap-2 rounded-md bg-[#263443] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#A47C2D]">
                            <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                            {{ __('All Articles') }}
                        </a>
                        <a href="#"
                            onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); return false;"
                            class="inline-flex items-center gap-1.5 rounded-md border border-[#D8DDE5] bg-white px-3.5 py-2 text-xs font-semibold text-[#344054] transition hover:border-[#A47C2D] hover:text-[#A47C2D]">
                            {{ __('Back to top') }}
                            <x-icon name="chevron-up" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                    </div>
                </main>

                <aside class="space-y-4 lg:sticky lg:top-32 lg:self-start">
                    <section class="rounded-xl border border-[#E8E0D1] bg-white p-4 shadow-sm">
                        <h2 class="text-xs font-bold text-[#344054]">{{ __('Article Summary') }}</h2>
                        <dl class="mt-3 space-y-2 text-[11px] text-[#81847F]">
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('Reading time') }}</dt>
                                <dd class="font-semibold text-[#344054]">{{ $readingMinutes }} {{ __('min') }}</dd>
                            </div>
                            @if ($publishedDate)
                                <div class="flex justify-between gap-3">
                                    <dt>{{ __('Published') }}</dt>
                                    <dd class="font-semibold text-[#344054]">{{ $publishedDate }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('Topics') }}</dt>
                                <dd class="font-semibold text-[#344054]">{{ $post->tags->count() }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('Author') }}</dt>
                                <dd class="font-semibold text-[#344054]">{{ __('Canexus Research') }}</dd>
                            </div>
                        </dl>
                    </section>

                    @if ($post->tags->isNotEmpty())
                        <section class="rounded-xl border border-[#E8E0D1] bg-white p-4 shadow-sm">
                            <h2 class="text-xs font-bold text-[#344054]">{{ __('Tagged Topics') }}</h2>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($post->tags as $tag)
                                    <span class="rounded-full border border-[#E4E7EC] bg-[#F8F9FB] px-2 py-1 text-[10px] text-[#64748B]">
                                        #{{ $tag->name }}
                                    </span>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    <section class="overflow-hidden rounded-xl bg-[#263443] p-4 text-white shadow-sm">
                        <h2 class="text-xs font-bold">{{ __('Canexus Platform') }}</h2>
                        <p class="mt-2 text-[11px] leading-5 text-[#D8DEE8]">
                            {{ __('Explore more guides connecting sugarcane farmers, factories, and transport teams.') }}
                        </p>
                        <a href="{{ route('knowledge.index') }}"
                            class="mt-3 inline-flex rounded-md bg-[#344054] px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-[#A47C2D]">
                            {{ __('Browse Knowledge Hub') }}
                        </a>
                    </section>
                </aside>
            </div>
        </div>
    </article>
@endsection
