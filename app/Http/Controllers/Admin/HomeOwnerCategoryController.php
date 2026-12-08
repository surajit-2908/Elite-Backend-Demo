<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomeOwnerCategoryResource;
use App\Models\HomeOwnerCategory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class HomeOwnerCategoryController extends Controller
{
    public function getHomeOwnerCategories(Request $request)
    {
        $validator = Validator::make($request->all(), [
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
            $home_owner_categories = HomeOwnerCategory::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $home_owner_categories = $home_owner_categories->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $home_owner_categories = $home_owner_categories->orderBy('title');

            // Return Response
            return response()->json([
                'homeOwnerCategories' => HomeOwnerCategoryResource::collection($home_owner_categories->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getHomeOwnerCategory($home_owner_category_id)
    {
        // Fetch Data
        $home_owner_category = HomeOwnerCategory::find($home_owner_category_id);

        if ($home_owner_category) {
            // Return Response
            return response()->json([
                'homeOwnerCategory' => new HomeOwnerCategoryResource($home_owner_category),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Home Owner Category Not Been Found",
            ], 404);
        }
    }

    public function saveHomeOwnerCategory(Request $request, $home_owner_category_id = null)
    {
        $validator = Validator::make($request->all(), [
            "bannerImage" => (!$home_owner_category_id ? "required|" : "nullable|") . "image|mimes:jpg,png,jpeg|max:8192",
            "bannerImageAlternateText" => "nullable|string",
            "title" => "required|string|unique:home_owner_categories,title" . ($home_owner_category_id ? ",{$home_owner_category_id}" : ""),
            "description" => "required|string",
            "metaTitle" => "required|string",
            "metaDescription" => "required|string",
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
                // Check Whether To Create Or Update
                if ($home_owner_category_id) {
                    $home_owner_category = HomeOwnerCategory::find($home_owner_category_id);
                } else {
                    $home_owner_category = new HomeOwnerCategory();
                }

                if ($home_owner_category) {
                    // Prepare Data
                    $home_owner_category->banner_image_alternate_text = $request->input('bannerImageAlternateText');
                    $home_owner_category->title = $request->input('title');
                    $home_owner_category->description = $request->input('description');
                    $home_owner_category->meta_title = $request->input('metaTitle');
                    $home_owner_category->meta_description = $request->input('metaDescription');

                    // Upload Profile Picture If Exists
                    if ($request->file('bannerImage')) {
                        $oldBannerImage = $home_owner_category->banner_image;
                        $bannerImage = Storage::disk('s3')->put('home-owner/category', $request->file('bannerImage'), 'public');
                        $home_owner_category->banner_image = $bannerImage;
                    }

                    // Save To DB
                    $home_owner_category->save();

                    // Commit To DB
                    DB::commit();

                    // Delete Old Images
                    if (isset($oldBannerImage) && Storage::disk('s3')->exists($oldBannerImage)) {
                        Storage::disk('s3')->delete($oldBannerImage);
                    }

                    // Return Success Response
                    return response()->json([
                        'message' => "Home Owner Category " . ($home_owner_category_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($home_owner_category_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Home Owner Category Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Delete Newly Uploaded Images
                if (isset($bannerImage) && Storage::disk('s3')->exists($bannerImage)) {
                    Storage::disk('s3')->delete($bannerImage);
                }
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Home Owner Category",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteHomeOwnerCategory($home_owner_category_id)
    {
        // Fetch Data
        $home_owner_category = HomeOwnerCategory::find($home_owner_category_id);

        if ($home_owner_category) {
            // Delete The HomeOwnerCategory
            $home_owner_category->delete();
            // Return Response
            return response()->json([
                'message' => 'Home Owner Category Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Home Owner Category Not Been Found",
            ], 404);
        }
    }
}
