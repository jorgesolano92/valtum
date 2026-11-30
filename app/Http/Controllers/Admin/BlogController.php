<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\Archive;
use App\Models\Blog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class BlogController extends ApiController
{
    /**
     * Returns a list of the resource.
     */
    public function listAll(Request $request)
    {
        $blogQuery = Blog::select(
            "blogs.id",
            "blogs.created_at",
            "blogs.publish_date",
            "blogs.title",
            "blogs.views",
            "blogs.status_id",
            "blogs.archive_id",
            "blog_statuses.name as status",
        )
        ->join("blog_statuses", "blog_statuses.id", "=", "blogs.status_id");

        $blogQuery->when($request->has('search'), function (Builder $builder) use ($request) {
            $builder->where('title', 'LIKE', '%' . $request->input('search') . '%')
                ->orWhere('content', 'LIKE', '%' . $request->input('search') . '%');
        });

        $blogQuery->when($request->has('status_id'), function (Builder $builder) use ($request) {
            $builder->where('status_id', '=', $request->input('status_id'));
        });

        $blogQuery->when($request->has('order'), function (Builder $builder) use ($request) {
            $builder->orderBy(explode("__", $request->input('order'))[0], explode("__", $request->input('order'))[1]);
        });

        $blogs = $blogQuery->get()->map(function ($blog) {
            $blog->image = $this->imageUrl($blog->archive_id);
            return $blog;
        });

        $this->response = $blogs;
        $this->total = $blogs->count();
        $this->code = ResponseAlias::HTTP_OK;

        return $this->sendResponse();
    }

    /**
     * Stores data of the resource.
     */
    public function create(Request $request)
    {
        $rules = [
            'title' => 'required|string',
            'content' => 'required|string',
            'status_id' => 'nullable',
            'image' => 'nullable|image|max:8192',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails())
        {
            $this->messages[] = $validator->errors()->messages();
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        }
        else
        {
            $values = $validator->validated();
            unset($values['image']);

            $values['guid'] = (string) Str::uuid();
            $values['show_date'] = null;
            $values['status_id'] = (int) ($values['status_id'] ?? 2);
            if ($values['status_id'] === 1) {
                $values['publish_date'] = date('Y-m-d H:i:s');
            }

            if ($request->hasFile('image')) {
                $values['archive_id'] = $this->storeImage($request->file('image'));
            }

            Blog::create($values);
            $this->code = ResponseAlias::HTTP_CREATED;
        }

        return $this->sendResponse();
    }

    /**
     * Retrieves data of the resource.
     */
    public function detail(Request $request, $id)
    {
        $blog = Blog::select("*")->where("id", $id)->first();

        if (!$blog) {
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $blog->public_path = url('/blog/post/'.$blog->guid);
        $blog->image = $this->imageUrl($blog->archive_id);

        $this->response = $blog;
        $this->total = 1;
        $this->code = ResponseAlias::HTTP_OK;

        return $this->sendResponse();
    }

    /**
     * Deletes data of the resource.
     */
    public function delete(Request $request, $id)
    {
        Blog::find($id)->delete();
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Updates data of the resource.
     */
    public function edit(Request $request, $id)
    {
        $stored = Blog::find($id);

        $rules = [
            'title' => 'required|string',
            'content' => 'required|string',
            'status_id' => 'required',
            'image' => 'nullable|image|max:8192',
            'remove_image' => 'nullable',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails())
        {
            $this->messages[] = $validator->errors()->messages();
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        }
        else
        {
            $values = $validator->validated();
            unset($values['image'], $values['remove_image']);

            $values['status_id'] = (int) $values['status_id'];
            $values['show_date'] = null;
            if ($values['status_id'] === 1) {
                if (!$stored->publish_date) {
                    $values['publish_date'] = date('Y-m-d H:i:s');
                }
            } else {
                $values['status_id'] = 2;
                $values['publish_date'] = null;
            }

            if ($request->boolean('remove_image') && $stored->archive_id) {
                $this->deleteArchive($stored->archive_id);
                $values['archive_id'] = null;
            }

            if ($request->hasFile('image')) {
                if ($stored->archive_id) {
                    $this->deleteArchive($stored->archive_id);
                }
                $values['archive_id'] = $this->storeImage($request->file('image'));
            }

            $stored->update($values);
            $this->code = ResponseAlias::HTTP_OK;
        }

        return $this->sendResponse();
    }

    /**
     * Upload an image for CKEditor / inline content.
     * Returns CKEditor SimpleUpload response shape: { url }.
     */
    public function uploadImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'upload' => 'required|image|max:8192',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => ['message' => 'Imagen no válida'],
            ], 400);
        }

        $file = $request->file('upload');
        $path = Storage::disk('public')->put('', $file);
        Archive::create([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
        ]);

        return response()->json([
            'url' => url('/documents/' . ltrim($path, '/')),
        ]);
    }

    /**
     * Export the resource to a file.
     */
    public function export($type)
    {
        $filename = [
            config('app.name'),
            __('fields.backoffice.blog'),
        ];

        switch ($type)
        {
            case 'xlsx':

                $filename = composeFilename($filename, 'xlsx');

                return \Maatwebsite\Excel\Facades\Excel::download(
                    new \App\Exports\Admin\BlogExport, $filename
                );

            default:
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
        }
    }

    private function storeImage($file): int
    {
        $path = Storage::disk('public')->put('', $file);
        $archive = Archive::create([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
        ]);
        return (int) $archive->id;
    }

    private function deleteArchive($archiveId): void
    {
        $archive = Archive::find($archiveId);
        if (!$archive) {
            return;
        }
        if ($archive->path) {
            Storage::disk('public')->delete($archive->path);
        }
        $archive->delete();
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
