<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanPropertyTypeResource;
use App\Models\PlanPropertyType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PlanPropertyTypeController extends Controller
{
    public function getPlanPropertyTypes(Request $request)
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
            $plan_property_types = PlanPropertyType::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $plan_property_types = $plan_property_types->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $plan_property_types = $plan_property_types->orderBy('title');

            // Return Response
            return response()->json([
                'planPropertyTypes' => PlanPropertyTypeResource::collection($plan_property_types->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPlanPropertyType($plan_property_type_id)
    {
        // Fetch Data
        $plan_property_type = PlanPropertyType::find($plan_property_type_id);

        if ($plan_property_type) {
            // Return Response
            return response()->json([
                'planPropertyType' => new PlanPropertyTypeResource($plan_property_type),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Property Type Not Been Found",
            ], 404);
        }
    }

    public function savePlanPropertyType(Request $request, $plan_property_type_id = null)
    {
        $validator = Validator::make($request->all(), [
            "title" => "required|string|unique:plan_property_types,title" . ($plan_property_type_id ? ",{$plan_property_type_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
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
                if ($plan_property_type_id) {
                    $plan_property_type = PlanPropertyType::find($plan_property_type_id);
                } else {
                    $plan_property_type = new PlanPropertyType();
                }

                if ($plan_property_type) {
                    // Prepare Data
                    $plan_property_type->title = $request->input('title');

                    // Save To DB
                    $plan_property_type->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Plan Property Type " . ($plan_property_type_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($plan_property_type_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Plan Property Type Not Been Found",
                    ], 404);
                }
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Plan Property Type",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deletePlanPropertyType($plan_property_type_id)
    {
        // Fetch Data
        $plan_property_type = PlanPropertyType::find($plan_property_type_id);

        if ($plan_property_type) {
            // Delete The Plan Property Type
            $plan_property_type->delete();
            // Return Response
            return response()->json([
                'message' => 'Plan Property Type Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Property Type Not Been Found",
            ], 404);
        }
    }
}
