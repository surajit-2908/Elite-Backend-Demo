<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomeOwnerArticleResource;
use App\Models\HomeOwnerArticle;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class HomeOwnerArticleController extends Controller
{
    public function getHomeOwnerArticles(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "categoryId" => "nullable|uuid",
            "keywords" => "nullable|string",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Prepare Data
            $home_owner_article = HomeOwnerArticle::query();

            // Check If Category Id Been Provided
            if ($request->exists('categoryId')) {
                $home_owner_article = $home_owner_article->whereHas('categories', function ($query) use ($request) {
                    $query->where('id', $request->query('categoryId'));
                });
            }

            // Check If Search Parameters Been Provided
            if ($request->exists('keywords')) {
                $home_owner_article = $home_owner_article->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $home_owner_article = $home_owner_article->orderBy('title');

            // Return Response
            return response()->json([
                'articles' => HomeOwnerArticleResource::collection($home_owner_article->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getHomeOwnerArticle($home_owner_article_id)
    {
        // Fetch Data
        $home_owner_article = HomeOwnerArticle::find($home_owner_article_id);

        if ($home_owner_article) {
            // Return Response
            return response()->json([
                'article' => new HomeOwnerArticleResource($home_owner_article),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Home Owner Article Not Been Found",
            ], 404);
        }
    }

    public function saveHomeOwnerArticle(Request $request, $home_owner_article_id = null)
    {
        $validator = Validator::make($request->all(), [
            "homeOwnerCategoryIds" => "required|array|min:1",
            "homeOwnerCategoryIds.*" => "required|uuid",
            "authorId" => "required|uuid",
            "publishDate" => "required|date_format:Y-m-d",
            "bannerImage" => (!$home_owner_article_id ? "required|" : "nullable|") . "image|mimes:jpg,png,jpeg|max:8192",
            "bannerImageAlternateText" => "required|string",
            "metaTitle" => "required|string",
            "metaDescription" => "required|string",
            "title" => "required|string|unique:home_owner_articles,title" . ($home_owner_article_id ? ",{$home_owner_article_id}" : ''),
            "description" => "required|string",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            DB::beginTransaction();
            $oldBannerImage = $bannerImage = null;
            try {
                if ($home_owner_article_id) {
                    // Fetch Home Owner Article Data
                    $home_owner_article = HomeOwnerArticle::find($home_owner_article_id);
                    if (!$home_owner_article) {
                        // Return 404
                        return response()->json([
                            "message" => "Home Owner Article Not Been Found",
                        ], 404);
                    }
                } else {
                    $home_owner_article = new HomeOwnerArticle();
                }
                // Prepare Data
                $home_owner_article->author_id = $request->input('authorId');
                $home_owner_article->publish_date = $request->input('publishDate');
                $home_owner_article->banner_image_alternate_text = $request->input('bannerImageAlternateText');
                $home_owner_article->meta_title = $request->input('metaTitle');
                $home_owner_article->meta_description = $request->input('metaDescription');
                $home_owner_article->title = $request->input('title');
                $home_owner_article->description = $request->input('description');

                // Upload Profile Picture If Exists
                if ($request->file('bannerImage')) {
                    $oldBannerImage = $home_owner_article->banner_image;
                    $bannerImage = Storage::disk('s3')->put('home-owner/article', $request->file('bannerImage'), 'public');
                    $home_owner_article->banner_image = $bannerImage;
                }

                // Save To DB
                $home_owner_article->save();

                // Assign Home Owner Categories To The Article
                $home_owner_article->categories()->sync($request->input('homeOwnerCategoryIds'));

                // Commit To DB
                DB::commit();

                // Delete Old Images
                if (isset($oldBannerImage) && Storage::disk('s3')->exists($oldBannerImage)) {
                    Storage::disk('public')->delete($oldBannerImage);
                }

                // Return Success Response
                return response()->json([
                    'message' => "Home Owner Article " . ($home_owner_article_id ? 'Updated' : 'Saved') . " Successfully",
                ], ($home_owner_article_id ? 200 : 201));
            } catch (Exception $exception) {
                // Delete Newly Uploaded Images
                if (isset($bannerImage) && Storage::disk('s3')->exists($bannerImage)) {
                    Storage::disk('s3')->delete($bannerImage);
                }
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Home Owner Article",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteHomeOwnerArticle($home_owner_article_id)
    {
        // Fetch Data
        $author = HomeOwnerArticle::find($home_owner_article_id);

        if ($author) {
            // Delete The Author
            $author->delete();
            // Return Response
            return response()->json([
                'message' => 'Home Owner Article Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Home Owner Article Not Been Found",
            ], 404);
        }
    }
}
