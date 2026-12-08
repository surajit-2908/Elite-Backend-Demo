<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanOptionalItemCategoryResource;
use App\Models\PlanOptionalItemCategory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PlanOptionalItemCategoryController extends Controller
{
    public function getPlanOptionalItemCategories(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "type" => "nullable|in:main,optional",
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
            $plan_optional_item_categories = PlanOptionalItemCategory::query();

            // Check If Plan Type Been Specified
            if ($request->exists('type')) {
                $plan_optional_item_categories = $plan_optional_item_categories->where('plan_type', $request->query('type'));
            }

            // Check If Search Parameters Been Provided
            if ($request->exists('keywords')) {
                $plan_optional_item_categories = $plan_optional_item_categories->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $plan_optional_item_categories = $plan_optional_item_categories->orderBy('title');

            // Return Response
            return response()->json([
                'planOptionalItemCategories' => PlanOptionalItemCategoryResource::collection($plan_optional_item_categories->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPlanOptionalItemCategory($plan_optional_item_category_id)
    {
        // Fetch Data
        $plan_optional_item_category = PlanOptionalItemCategory::find($plan_optional_item_category_id);

        if ($plan_optional_item_category) {
            // Return Response
            return response()->json([
                'planOptionalItemCategory' => new PlanOptionalItemCategoryResource($plan_optional_item_category),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Optional Item Category Not Been Found",
            ], 404);
        }
    }

    public function savePlanOptionalItemCategory(Request $request, $plan_optional_item_category_id = null)
    {
        if ($request->exists('isActive') && $request->input('isActive') === "true") {
            $request->merge([
                'isActive' => true
            ]);
        } else {
            $request->merge([
                'isActive' => false
            ]);
        }

        $validator = Validator::make($request->all(), [
            "planType" => "nullable|in:main,optional",
            "bannerImage" => "nullable|image|mimes:jpg,png,jpeg|max:8192",
            "bannerDescription" => "nullable|string",
            "title" => "required|string|unique:plan_optional_item_categories,title" . ($plan_optional_item_category_id ? ",{$plan_optional_item_category_id}" : ""),
            "description" => "required|string",
            "metaTitle" => "required|string",
            "metaDescription" => "required|string",
            "isActive" => "required|boolean",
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
                if ($plan_optional_item_category_id) {
                    $plan_optional_item_category = PlanOptionalItemCategory::find($plan_optional_item_category_id);
                } else {
                    $plan_optional_item_category = new PlanOptionalItemCategory();
                }

                if ($plan_optional_item_category) {
                    // Prepare Data
                    $plan_optional_item_category->plan_type = $request->input('planType');
                    $plan_optional_item_category->title = $request->input('title');
                    $plan_optional_item_category->banner_description = $request->input('bannerDescription');
                    $plan_optional_item_category->description = $request->input('description');
                    $plan_optional_item_category->meta_title = $request->input('metaTitle');
                    $plan_optional_item_category->meta_description = $request->input('metaDescription');
                    $plan_optional_item_category->is_active = $request->input('isActive');

                    // Upload Profile Picture If Exists
                    if ($request->file('bannerImage')) {
                        $oldBannerImage = $plan_optional_item_category->banner_image;
                        $bannerImage = Storage::disk('s3')->put('plan/optional-item-category', $request->file('bannerImage'), 'public');
                        $plan_optional_item_category->banner_image = $bannerImage;
                    }

                    // Save To DB
                    $plan_optional_item_category->save();

                    // Commit To DB
                    DB::commit();

                    // Delete Old Images
                    if (isset($oldBannerImage) && Storage::disk('s3')->exists($oldBannerImage)) {
                        Storage::disk('s3')->delete($oldBannerImage);
                    }

                    // Return Success Response
                    return response()->json([
                        'message' => "Plan Optional Item Category " . ($plan_optional_item_category_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($plan_optional_item_category_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Plan Optional Item Category Not Been Found",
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
                    'message' => "Unable To Save Plan Optional Item Category",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deletePlanOptionalItemCategory($plan_optional_item_category_id)
    {
        // Fetch Data
        $plan_optional_item_category = PlanOptionalItemCategory::find($plan_optional_item_category_id);

        if ($plan_optional_item_category) {
            // Delete The Plan Optional Item Category
            $plan_optional_item_category->delete();
            // Return Response
            return response()->json([
                'message' => 'Plan Optional Item Category Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Optional Item Category Not Been Found",
            ], 404);
        }
    }

    public function assignCoveredItems($plan_optional_item_category_id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            "planCoveredItemIds" => "nullable|array",
            "planCoveredItemIds.*" => "required|uuid",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $plan_optional_item_category = PlanOptionalItemCategory::find($plan_optional_item_category_id);

            if ($plan_optional_item_category) {
                // Sync Covered Items With Optional Item Category
                $plan_optional_item_category->coveredItems()->sync($request->input('planCoveredItemIds', []));
                // Return Response
                return response()->json([
                    'message' => 'Covered Items Assigned Successfully'
                ]);
            } else {
                // Return 404
                return response()->json([
                    "message" => "Plan Optional Item Category Not Been Found",
                ], 404);
            }
        }
    }
}
