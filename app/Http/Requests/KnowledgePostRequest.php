<?php

namespace App\Http\Requests;

use App\Models\KnowledgePost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KnowledgePostRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->exists('tags')) {
            $this->merge(['tags' => []]);
        }

        $slug = $this->input('slug');

        if (is_string($slug)) {
            $this->merge(['slug' => KnowledgePost::normalizeSlug($slug)]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $postId = $this->route('id');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('knowledge_posts', 'slug')->ignore($postId),
            ],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'content' => ['required', 'string'],
            'status' => [
                'required',
                Rule::in([
                    \App\Models\KnowledgePost::STATUS_DRAFT,
                    \App\Models\KnowledgePost::STATUS_PUBLISHED,
                    \App\Models\KnowledgePost::STATUS_ARCHIVED,
                ]),
            ],
            'published_at' => ['nullable', 'date'],
            'tags' => ['array'],
            'tags.*' => ['integer', Rule::exists('knowledge_tags', 'id')],
            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}
