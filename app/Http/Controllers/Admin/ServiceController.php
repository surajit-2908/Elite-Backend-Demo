<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function getServices(Request $request)
    {
        if ($request->exists('onlyParent') && $request->query('onlyParent') === "true") {
            $request->merge([
                'onlyParent' => true
            ]);
        } else {
            $request->merge([
                'onlyParent' => false
            ]);
        }

        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "onlyParent" => "required|boolean",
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
            $services = Service::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $services = $services->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // If Only Parent Specified
            if ($request->input('onlyParent') === true) {
                $services = $services->whereNull('parent_service_id');
            }

            // Sort By Name
            $services = $services->orderBy('title');

            // Return Response
            return response()->json([
                'services' => ServiceResource::collection($services->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getService($service_id)
    {
        // Fetch Data
        $service = Service::find($service_id);

        if ($service) {
            // Return Response
            return response()->json([
                'service' => new ServiceResource($service),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Service Not Been Found",
            ], 404);
        }
    }

    public function saveService(Request $request, $service_id = null)
    {
        $validator = Validator::make($request->all(), [
            "parent_service_id" => [
                "nullable",
                "string",
                Rule::unique('services')->where(function ($query) use ($request, $service_id) {
                    $query = $query->where('parent_service_id', $request->input('parent_service_id'))->where('title', $request->input('title'));
                    if ($service_id) {
                        $query = $query->where('id', '!=', $service_id);
                    }
                    return $query;
                }),
            ],
            "title" => [
                "required",
                "string",
                Rule::unique('services')->where(function ($query) use ($request, $service_id) {
                    $query = $query->where('parent_service_id', $request->input('parent_service_id'))->where('title', $request->input('title'));
                    if ($service_id) {
                        $query = $query->where('id', '!=', $service_id);
                    }
                    return $query;
                }),
            ],
            "description" => "required|string",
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
                if ($service_id) {
                    $service = Service::find($service_id);
                    if ($service) {
                        if ($service->parent_service_id === null) {
                            $request->merge([
                                "parent_service_id" => null,
                            ]);
                        }
                    }
                } else {
                    $service = new Service();
                    $service->is_active = true;
                }

                if ($service) {
                    // Parent ID Check
                    if ($request->input('parent_service_id', null)) {
                        $parent_service = Service::where('id', $request->input('parent_service_id'))->whereNull('parent_service_id')->first();
                        if (!$parent_service) {
                            return response()->json([
                                "message" => "Parent Service ID Not Found",
                            ], 404);
                        }
                    }

                    // Prepare Data
                    $service->parent_service_id = $request->input('parent_service_id', null);
                    $service->title = $request->input('title');
                    $service->description = $request->input('description');

                    // Save To DB
                    $service->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Service " . ($service_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($service_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Service Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Service",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteService($service_id)
    {
        // Fetch Data
        $service = Service::find($service_id);

        if ($service) {
            // Delete The Service
            $service->delete();
            // Return Response
            return response()->json([
                'message' => 'Service Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Service Not Been Found",
            ], 404);
        }
    }

    public function changeStatus($service_id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            "isActive" => "required|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $service = Service::find($service_id);

            if ($service) {
                // Change Service Status
                $service->is_active = $request->input('isActive');
                // Return Response
                return response()->json([
                    'message' => 'Service Status Changed Successfully'
                ]);
            } else {
                // Return 404
                return response()->json([
                    "message" => "Service Not Been Found",
                ], 404);
            }
        }
    }
}
