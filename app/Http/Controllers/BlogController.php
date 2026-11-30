<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\Models\Archive;
use App\Models\Blog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class BlogController extends ApiController
{
    /**
     * Returns a list of the resource.
     */
    public function listAll(Request $request)
    {
        $blogQuery = Blog::select(
            "blogs.guid",
            "blogs.title",
            "blogs.publish_date",
            "blogs.created_at",
            "blogs.content",
            "blogs.archive_id",
        )
        ->where('blogs.status_id', 1)
        ->orderByDesc('blogs.created_at');

        $blog = $blogQuery->get()->map(function ($item) {
            $item->image = $this->imageUrl($item->archive_id);
            unset($item->archive_id);
            return $item;
        });

        $this->response = $blog;
        $this->total = $blog->count();
        $this->code = ResponseAlias::HTTP_OK;

        return $this->sendResponse();
    }

    /**
     * Retrieves data of the resource.
     */
    public function detail(Request $request, $guid)
    {
        $blog = Blog::select(
            "blogs.title",
            "blogs.publish_date",
            "blogs.created_at",
            "blogs.content",
            "blogs.archive_id",
        )
        ->where("guid", $guid)
        ->first();

        if ($blog) {
            $blog->image = $this->imageUrl($blog->archive_id);
            unset($blog->archive_id);
        }

        $this->response = $blog;
        $this->total = 1;
        $this->code = ResponseAlias::HTTP_OK;

        return $this->sendResponse();
    }

    private function imageUrl($archiveId): ?string
    {
        if (!$archiveId) {
            return null;
        }
        $archive = Archive::find($archiveId);
        if (!$archive || !$archive->path) {
            return null;
        }
        return url('/documents/' . ltrim($archive->path, '/'));
    }
}
