<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\KnowledgePost;
use App\Services\KnowledgePosts;
use App\Services\SugarMarketPriceService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class PublicKnowledgePostController extends Controller
{
    public function __construct(KnowledgePosts $knowledgePosts)
    {
        parent::__construct($knowledgePosts);
    }

    public function home(SugarMarketPriceService $sugarMarketPriceService): View
    {
        return view('home', [
            'knowledgePosts' => $this->service->publishedPosts()
                ->limit(4)
                ->get(),
            'sugarMarketPrices' => $sugarMarketPriceService->getLatestPrices()->take(4),
        ]);
    }

    public function image(int $id): StreamedResponse
    {
        $post = $this->service->publishedPosts()->whereKey($id)->firstOrFail();
        $media = $post->media->first();

        abort_unless(
            $media && Storage::disk('private')->exists($media->url),
            404
        );

        $response = Storage::disk('private')->response(
            $media->url,
            $media->original_filename,
            ['Cache-Control' => 'public, max-age=3600']
        );
        $response->headers->set('Pragma', 'public');

        return $response;
    }
}
