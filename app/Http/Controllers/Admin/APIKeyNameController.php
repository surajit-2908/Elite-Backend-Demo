<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\APIKeyNameResource;
use App\Models\APIKeyName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class APIKeyNameController extends Controller
{
    public function getAPIKeyNames(Request $request)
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
            $api_key_names = APIKeyName::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $api_key_names = $api_key_names->where('title', 'like', "%{$request->query('keywords')}%")->orWhere('api_key', 'like', "%{$request->query('')}");
            }

            // Sort By Name
            $api_key_names = $api_key_names->orderBy('title');

            // Return Response
            return response()->json([
                'apiKeyNames' => APIKeyNameResource::collection($api_key_names->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getAPIKeyName($api_key_name_id)
    {
        // Fetch Data
        $api_key_name = APIKeyName::find($api_key_name_id);

        if ($api_key_name) {
            // Return Response
            return response()->json([
                'apiKeyName' => new APIKeyNameResource($api_key_name),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "APIKeyName Not Been Found",
            ], 404);
        }
    }

    public function saveAPIKeyName(Request $request, $api_key_name_id = null)
    {
        $validator = Validator::make($request->all(), [
            "title" => "required|string|unique:a_p_i_key_names,title" . ($api_key_name_id ? ",{$api_key_name_id}" : ""),
            "apiKey" => "required|string|unique:a_p_i_key_names,api_key" . ($api_key_name_id ? ",{$api_key_name_id}" : ""),
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            DB::beginTransaction();
            $oldProfilePicture = $profilePicture = null;
            try {
                // Check Whether To Create Or Update
                if ($api_key_name_id) {
                    $api_key_name = APIKeyName::find($api_key_name_id);
                } else {
                    $api_key_name = new APIKeyName();
                }

                if ($api_key_name) {
                    // Prepare Data
                    $api_key_name->title = $request->input('title');
                    $api_key_name->api_key = $request->input('apiKey');

                    // Save To DB
                    $api_key_name->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "API Key Name " . ($api_key_name_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($api_key_name_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "API Key Name Not Been Found",
                    ], 404);
                }
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save API Key Name",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteAPIKeyName($api_key_name_id)
    {
        // Fetch Data
        $api_key_name = APIKeyName::find($api_key_name_id);

        if ($api_key_name) {
            // Delete The APIKeyName
            $api_key_name->delete();
            // Return Response
            return response()->json([
                'message' => 'API Key Name Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "API Key Name Not Been Found",
            ], 404);
        }
    }
}
