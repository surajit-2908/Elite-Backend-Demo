<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanCoveredItemResource;
use App\Models\PlanCoveredItem;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PlanCoveredItemController extends Controller
{
    public function getPlanCoveredItems(Request $request)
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
            $plan_covered_items = PlanCoveredItem::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $plan_covered_items = $plan_covered_items->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $plan_covered_items = $plan_covered_items->orderBy('title');

            // Return Response
            return response()->json([
                'planCoverItems' => PlanCoveredItemResource::collection($plan_covered_items->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPlanCoveredItem($plan_covered_item_id)
    {
        // Fetch Data
        $plan_covered_item = PlanCoveredItem::find($plan_covered_item_id);

        if ($plan_covered_item) {
            // Return Response
            return response()->json([
                'planCoverItem' => new PlanCoveredItemResource($plan_covered_item),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Covered Item Not Been Found",
            ], 404);
        }
    }

    public function savePlanCoveredItem(Request $request, $plan_covered_item_id = null)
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
            "image" => (!$plan_covered_item_id ? "required|" : "nullable|") . "image|mimes:jpg,png,jpeg|max:8192",
            "title" => "required|string|unique:plan_covered_items,title" . ($plan_covered_item_id ? ",{$plan_covered_item_id}" : ""),
            "description" => "required|string",
            "averageCostForRepair" => "nullable|numeric",
            "averageCostForReplacement" => "nullable|numeric|min:0",
            "coverageHighlights" => "nullable|string",
            "additionalInformation" => "nullable|string",
            "whatWeCover" => "required|string",
            "typeOfSystemWeCover" => "nullable|string",
            "additionalInformationForWhatWeCover" => "nullable|string",
            "notCovered" => "nullable|string",
            "followingSystemTypesNotCovered" => "nullable|string",
            "additionalInformationForNotCovered" => "nullable|string",
            "freonCoverage" => "nullable|string",
            "maximumCoverage" => "nullable|string",
            "standardPrice" => "nullable|numeric|min:0",
            "customPrice" => "nullable|numeric|min:0",
            "maximumCoverageIncreaseFee" => "nullable|numeric|min:0|max:100",
            "maximumCoverageDecreaseFee" => "nullable|numeric|min:0|max:100",
            "maximumAllowedDecrease" => "nullable|numeric|min:0",
            "maximumAllowedIncrease" => "nullable|numeric|min:0",
            "itemRemovalPrice" => "nullable|numeric|min:0",
            "itemType" => "required|string|in:appliances,systems",
            "isActive" => "required|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            DB::beginTransaction();
            $oldImage = $image = null;
            try {
                // Check Whether To Create Or Update
                if ($plan_covered_item_id) {
                    $plan_covered_item = PlanCoveredItem::find($plan_covered_item_id);
                } else {
                    $plan_covered_item = new PlanCoveredItem();
                }

                if ($plan_covered_item) {
                    // Prepare Data
                    $plan_covered_item->title = $request->input('title');
                    $plan_covered_item->description = $request->input('description');
                    $plan_covered_item->average_cost_for_repair = $request->input('averageCostForRepair');
                    $plan_covered_item->average_cost_for_replacement = $request->input('averageCostForReplacement');
                    $plan_covered_item->coverage_highlights = $request->input('coverageHighlights');
                    $plan_covered_item->additional_information = $request->input('additionalInformation');
                    $plan_covered_item->what_we_cover = $request->input('whatWeCover');
                    $plan_covered_item->type_of_system_we_cover = $request->input('typeOfSystemWeCover');
                    $plan_covered_item->additional_information_for_what_we_cover = $request->input('additionalInformationForWhatWeCover');
                    $plan_covered_item->not_covered = $request->input('notCovered');
                    $plan_covered_item->following_system_types_not_covered = $request->input('followingSystemTypesNotCovered');
                    $plan_covered_item->additional_information_for_not_covered = $request->input('additionalInformationForNotCovered');
                    $plan_covered_item->freon_coverage = $request->input('freonCoverage');
                    $plan_covered_item->maximum_coverage = $request->input('maximumCoverage');
                    $plan_covered_item->standard_price = $request->input('standardPrice');
                    $plan_covered_item->custom_price = $request->input('customPrice');
                    $plan_covered_item->maximum_coverage_increase_fee = $request->input('maximumCoverageIncreaseFee');
                    $plan_covered_item->maximum_coverage_decrease_fee = $request->input('maximumCoverageDecreaseFee');
                    $plan_covered_item->maximum_allowed_decrease = $request->input('maximumAllowedDecrease');
                    $plan_covered_item->maximum_allowed_increase = $request->input('maximumAllowedIncrease');
                    $plan_covered_item->item_removal_price = $request->input('itemRemovalPrice');
                    $plan_covered_item->item_type = $request->input('itemType');
                    $plan_covered_item->is_active = $request->input('isActive');

                    // Upload Profile Picture If Exists
                    if ($request->file('image')) {
                        $oldImage = $plan_covered_item->image;
                        $image = Storage::disk('s3')->put('plan/covered-item', $request->file('image'), 'public');
                        $plan_covered_item->image = $image;
                    }

                    // Save To DB
                    $plan_covered_item->save();

                    // Commit To DB
                    DB::commit();

                    // Delete Old Images
                    if (isset($oldImage) && Storage::disk('s3')->exists($oldImage)) {
                        Storage::disk('s3')->delete($oldImage);
                    }

                    // Return Success Response
                    return response()->json([
                        'message' => "Plan Covered Item " . ($plan_covered_item_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($plan_covered_item_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Plan Covered Item Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Delete Newly Uploaded Images
                if (isset($image) && Storage::disk('s3')->exists($image)) {
                    Storage::disk('s3')->delete($image);
                }
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Plan Covered Item",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deletePlanCoveredItem($plan_covered_item_id)
    {
        // Fetch Data
        $plan_covered_item = PlanCoveredItem::find($plan_covered_item_id);

        if ($plan_covered_item) {
            // Delete The Plan Covered Item
            $plan_covered_item->delete();
            // Return Response
            return response()->json([
                'message' => 'Plan Covered Item Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Covered Item Not Been Found",
            ], 404);
        }
    }
}
