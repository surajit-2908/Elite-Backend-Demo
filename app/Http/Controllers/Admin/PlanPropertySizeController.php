<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanPropertySizeResource;
use App\Models\PlanPropertySize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PlanPropertySizeController extends Controller
{
    public function getPlanPropertySizes(Request $request)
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
            $plan_property_sizes = PlanPropertySize::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $plan_property_sizes = $plan_property_sizes->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $plan_property_sizes = $plan_property_sizes->orderBy('title');

            // Return Response
            return response()->json([
                'planPropertySizes' => PlanPropertySizeResource::collection($plan_property_sizes->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPlanPropertySize($plan_property_size_id)
    {
        // Fetch Data
        $plan_property_size = PlanPropertySize::find($plan_property_size_id);

        if ($plan_property_size) {
            // Return Response
            return response()->json([
                'planPropertySize' => new PlanPropertySizeResource($plan_property_size),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Property Size Not Been Found",
            ], 404);
        }
    }

    public function savePlanPropertySize(Request $request, $plan_property_size_id = null)
    {
        $validator = Validator::make($request->all(), [
            "title" => "required|string|unique:plan_property_sizes,title" . ($plan_property_size_id ? ",{$plan_property_size_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            DB::beginTransaction();
            try {
                // Check Whether To Create Or Update
                if ($plan_property_size_id) {
                    $plan_property_size = PlanPropertySize::find($plan_property_size_id);
                } else {
                    $plan_property_size = new PlanPropertySize();
                }

                if ($plan_property_size) {
                    // Prepare Data
                    $plan_property_size->title = $request->input('title');

                    // Save To DB
                    $plan_property_size->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Plan Property Size " . ($plan_property_size_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($plan_property_size_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Plan Property Size Not Been Found",
                    ], 404);
                }
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Plan Property Size",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deletePlanPropertySize($plan_property_size_id)
    {
        // Fetch Data
        $plan_property_size = PlanPropertySize::find($plan_property_size_id);

        if ($plan_property_size) {
            // Delete The Plan Property Size
            $plan_property_size->delete();
            // Return Response
            return response()->json([
                'message' => 'Plan Property Size Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Property Size Not Been Found",
            ], 404);
        }
    }
}
