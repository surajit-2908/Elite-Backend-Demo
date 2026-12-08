<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanPriceResource;
use App\Models\PlanPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PlanPriceController extends Controller
{
    public function getPlanPrices(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "planOptionalItemCategoryId" => "nullable|uuid",
            "planPropertyTypeId" => "nullable|uuid",
            "planPropertySizeId" => "nullable|uuid",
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
            $plan_prices = PlanPrice::query();

            // Check If Search Parameters Been Provided
            if ($request->exists('keywords')) {
                $plan_prices = $plan_prices
                    ->whereHas('plan_optional_item_category', function ($query) use ($request) {
                        $query->where('title', 'like', "%{$request->query('keywords')}%");
                    })
                    ->orWhereHas('plan_property_type', function ($query) use ($request) {
                        $query->where('title', 'like', "%{$request->query('keywords')}%");
                    })
                    ->orWhereHas('plan_property_size', function ($query) use ($request) {
                        $query->where('title', 'like', "%{$request->query('keywords')}%");
                    })
                    ->orWhere('price', 'like', "%{$request->query('keywords')}%");
            }

            // Filter Checks
            if ($request->exists('planOptionalItemCategoryId')) {
                $plan_prices = $plan_prices->where('plan_optional_item_category_id', $request->input('planOptionalItemCategoryId'));
            }
            if ($request->exists('planPropertyTypeId')) {
                $plan_prices = $plan_prices->where('plan_property_type_id', $request->input('planPropertyTypeId'));
            }
            if ($request->exists('planPropertySizeId')) {
                $plan_prices = $plan_prices->where('plan_property_size_id', $request->input('planPropertySizeId'));
            }

            // Sort By Name
            $plan_prices = $plan_prices->orderBy('plan_optional_item_category_id');

            // Return Response
            return response()->json([
                'planPrices' => PlanPriceResource::collection($plan_prices->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPlanPrice($plan_price_id)
    {
        // Fetch Data
        $plan_price = PlanPrice::find($plan_price_id);

        if ($plan_price) {
            // Return Response
            return response()->json([
                'planPrice' => new PlanPriceResource($plan_price),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Price Not Been Found",
            ], 404);
        }
    }

    public function savePlanPrice(Request $request, $plan_price_id = null)
    {
        $validator = Validator::make($request->all(), [
            "plan_optional_item_category_id" => [
                "required",
                "uuid",
                Rule::unique('plan_prices', 'plan_optional_item_category_id')->where(function ($query) use ($request) {
                    return $query->where('plan_property_type_id', $request->input('plan_property_type_id'))->where('plan_property_size_id', $request->input('plan_property_size_id'));
                })->ignore($plan_price_id),
            ],
            "plan_property_type_id" => [
                "required",
                "uuid",
                Rule::unique('plan_prices', 'plan_property_type_id')->where(function ($query) use ($request) {
                    return $query->where('plan_optional_item_category_id', $request->input('plan_optional_item_category_id'))->where('plan_property_size_id', $request->input('plan_property_size_id'));
                })->ignore($plan_price_id),
            ],
            "plan_property_size_id" => [
                "required",
                "uuid",
                Rule::unique('plan_prices', 'plan_property_size_id')->where(function ($query) use ($request) {
                    return $query->where('plan_optional_item_category_id', $request->input('plan_optional_item_category_id'))->where('plan_property_type_id', $request->input('plan_property_type_id'));
                })->ignore($plan_price_id),
            ],
            "price" => "required|numeric|min:0"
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
                if ($plan_price_id) {
                    $plan_price = PlanPrice::find($plan_price_id);
                } else {
                    $plan_price = new PlanPrice();
                }

                if ($plan_price) {
                    // Prepare Data
                    $plan_price->plan_optional_item_category_id = $request->input('plan_optional_item_category_id');
                    $plan_price->plan_property_type_id = $request->input('plan_property_type_id');
                    $plan_price->plan_property_size_id = $request->input('plan_property_size_id');
                    $plan_price->price = $request->input('price');

                    // Save To DB
                    $plan_price->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Plan Price " . ($plan_price_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($plan_price_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Plan Price Not Been Found",
                    ], 404);
                }
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Plan Price",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deletePlanPrice($plan_price_id)
    {
        // Fetch Data
        $plan_price = PlanPrice::find($plan_price_id);

        if ($plan_price) {
            // Delete The Plan Price
            $plan_price->delete();
            // Return Response
            return response()->json([
                'message' => 'Plan Price Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Plan Price Not Been Found",
            ], 404);
        }
    }
}
