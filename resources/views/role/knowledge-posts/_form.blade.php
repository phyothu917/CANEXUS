@php
    $post = $data ?? null;
    $selectedTags = old('tags', $post?->tags?->modelKeys() ?? []);
    $publicationTime = $post?->published_at?->format('Y-m-d\TH:i');
@endphp

<div class="space-y-5">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-crud.field name="title" label="Title" :value="$post?->title" maxlength="200" is-required />
        <x-crud.field name="slug" label="URL slug" :value="$post?->canonicalSlug()" maxlength="255" is-required />
    </div>

    <x-crud.field name="excerpt" label="Short summary" type="textarea"
        :value="$post?->excerpt" maxlength="2000" rows="3" />
    <x-crud.field name="content" label="Article content" type="textarea"
        :value="$post?->content" rows="12" is-required />

    <div>
        <label for="image" class="mb-1 block text-sm font-medium text-slate-700">Article image</label>
        @if ($post?->media?->isNotEmpty())
            <img src="{{ route('role.knowledge-posts.image', ['id' => $post->id]) }}"
                alt="Current image for {{ $post->title }}"
                class="mb-3 h-40 w-full rounded-lg object-cover sm:max-w-md">
        @endif
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
            class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
        <p class="mt-1 text-xs text-slate-500">JPEG, PNG, or WebP; maximum 2 MB. Leave blank to keep the current image.</p>
        <x-input-error :messages="$errors->get('image')" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
            <select id="status" name="status" class="input-control" required>
                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $post?->status ?? 'draft') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" />
        </div>
        <x-crud.field name="published_at" label="Publication date" type="datetime-local"
            :value="old('published_at', $publicationTime)" />
    </div>

    <fieldset>
        <legend class="text-sm font-medium text-slate-700">Tags</legend>
        <p class="mt-1 text-xs text-slate-500">Choose any topics that help readers find this article.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @forelse ($tags as $tag)
                <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        @checked(in_array($tag->id, $selectedTags))>
                    {{ $tag->name }}
                </label>
            @empty
                <p class="text-sm text-slate-500">No tags yet. You can create them from Manage tags.</p>
            @endforelse
        </div>
        <x-input-error :messages="$errors->get('tags')" />
        <x-input-error :messages="$errors->get('tags.*')" />
    </fieldset>
</div>
