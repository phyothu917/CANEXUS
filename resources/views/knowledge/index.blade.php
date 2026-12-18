@extends('layouts.public')

@section('title', 'Knowledge Center')

@section('content')
    @php($knowledgePosts = $knowledgeposts)

    <section class="bg-[#F8F3E9]">
        <div class="mx-auto px-4 py-12 sm:px-6 lg:px-8" style="max-width: 1436px;">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#A47C2D] hover:underline">
                ← Back to home
            </a>

            <div class="mt-5">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#B18B3E]">KNOWLEDGE CENTER</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#344054]">Articles and guides</h1>
                <p class="mt-3 max-w-2xl text-sm leading-6 text-[#7B7D78]">
                    Practical information for sugarcane farming, procurement, and the CANEXUS community.
                </p>
            </div>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @forelse ($knowledgePosts as $post)
                    <article class="group flex flex-col overflow-hidden rounded-xl border border-[#E8E0D1] bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                        style="height: 24rem;">
                        @if ($post->media->isNotEmpty())
                            <img src="{{ route('knowledge.image', ['id' => $post->id]) }}"
                                alt="{{ $post->title }}" class="h-48 w-full shrink-0 object-cover"
                                style="height: 10rem;">
                        @else
                            <div class="flex h-48 shrink-0 items-center justify-center bg-[#E9E2D5]"
                                style="height: 10rem;">
                                <x-icon name="book-open" class="h-12 w-12 text-[#A47C2D]" />
                            </div>
                        @endif
                        <div class="flex min-h-0 flex-1 flex-col p-4">
                            <div class="flex min-h-6 items-center justify-between gap-3">
                                <span class="max-w-[9rem] truncate whitespace-nowrap rounded-md bg-[#F5EBD3] px-3 py-1 text-xs font-semibold text-[#98732D]">
                                    {{ $post->tags->first()?->name ?? 'Knowledge Guide' }}
                                </span>
                                @if ($post->published_at)
                                    <time class="shrink-0 whitespace-nowrap text-xs text-[#81847F]" datetime="{{ $post->published_at->toAtomString() }}">
                                        {{ $post->published_at->format('M j, Y') }}
                                    </time>
                                @endif
                            </div>
                            <h2 class="mt-3 min-h-[3rem] line-clamp-2 font-bold text-[#344054] group-hover:text-[#A47C2D]">
                                {{ $post->title }}
                            </h2>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-[#81847F]">
                                {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 150) }}
                            </p>
                            <a href="{{ route('knowledge.show', ['slug' => $post->canonicalSlug()]) }}"
                                class="mt-auto inline-flex items-center gap-2 pt-3 text-sm font-semibold text-[#A47C2D]">
                                See more <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-[#E8E0D1] bg-white px-6 py-10 text-center text-sm text-[#81847F]">
                        There are no published articles yet.
                    </p>
                @endforelse
            </div>

            @if ($knowledgePosts->hasPages())
                <div class="mt-8">{{ $knowledgePosts->links() }}</div>
            @endif
        </div>
    </section>
@endsection
