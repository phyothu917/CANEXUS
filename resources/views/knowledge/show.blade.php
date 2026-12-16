@extends('layouts.public')

@section('title', $post->title)

@section('content')
    <article class="bg-[#F8F3E9]">
        <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <a href="{{ route('knowledge.index') }}" class="text-sm font-semibold text-[#A47C2D] hover:underline">
                ← All articles
            </a>

            <header class="mt-6 rounded-2xl border border-[#E8E0D1] bg-white p-6 shadow-sm sm:p-10">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($post->tags as $tag)
                        <span class="rounded-md bg-[#F5EBD3] px-3 py-1 text-xs font-semibold text-[#98732D]">
                            {{ $tag->name }}
                        </span>
                    @endforeach
                    @if ($post->published_at)
                        <time class="text-xs text-[#81847F]" datetime="{{ $post->published_at->toAtomString() }}">
                            {{ $post->published_at->format('M j, Y') }}
                        </time>
                    @endif
                </div>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-[#344054] sm:text-4xl">{{ $post->title }}</h1>
                @if ($post->excerpt)
                    <p class="mt-4 text-base leading-7 text-[#70756F]">{{ $post->excerpt }}</p>
                @endif
            </header>

            @if ($post->media->isNotEmpty())
                <img src="{{ route('knowledge.image', ['id' => $post->id]) }}"
                    alt="{{ $post->title }}"
                    class="mt-6 max-h-[34rem] w-full rounded-2xl border border-[#E8E0D1] object-cover shadow-sm">
            @endif

            <div class="mt-6 rounded-2xl border border-[#E8E0D1] bg-white p-6 text-sm leading-7 text-[#596273] shadow-sm sm:p-10">
                <div class="whitespace-pre-line">{{ $post->content }}</div>
            </div>
        </div>
    </article>
@endsection
