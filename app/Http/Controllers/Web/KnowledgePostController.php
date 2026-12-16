<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\KnowledgePosts;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KnowledgePostController extends Controller
{
    public function __construct(KnowledgePosts $knowledgePosts)
    {
        parent::__construct($knowledgePosts);
    }

    public function image(string $roleSlug, int $id): StreamedResponse
    {
        $post = $this->service->findById($id);
        $this->authorize('view', $post);

        $media = $post->media->first();

        abort_unless(
            $media && Storage::disk('private')->exists($media->url),
            404
        );

        return Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'private, no-store, no-cache, must-revalidate']
        );
    }
}
