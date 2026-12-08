<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlacklistedIPResource;
use App\Models\BlacklistedIP;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BlacklistedIPController extends Controller
{
    public function getAllBlackListedIPs(Request $request)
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
            // Fetching Data
            $blacklisted_ips = BlacklistedIP::query();

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $blacklisted_ips = $blacklisted_ips->where('ip_address', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Adding Time
            $blacklisted_ips = $blacklisted_ips->orderBy('created_at', "desc");

            // Return Response
            return response()->json([
                'blacklisted_ips' => BlacklistedIPResource::collection($blacklisted_ips->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getBlackListedIP($blacklisted_ip_id)
    {
        // Fetching Data
        $blacklisted_ip = BlacklistedIP::find($blacklisted_ip_id);

        // Check If Data Present
        if ($blacklisted_ip) {
            // Return Response
            return response()->json([
                'blacklisted_ip' => new BlacklistedIPResource($blacklisted_ip),
            ]);
        } else {
            // Return 404
            return response()->json([
                'message' => "IP Address Not Found Under Blacklisted Table",
            ], 404);
        }
    }

    public function saveBlackListedIP(Request $request, $blacklisted_ip_id = null)
    {
        $validator = Validator::make($request->all(), [
            "ipAddress" => "required|unique:blacklisted_i_p_s,ip_address" . ($blacklisted_ip_id ? ",{$blacklisted_ip_id}" : ""),
            "isActive" => "nullable|boolean",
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
                if ($blacklisted_ip_id) {
                    $blacklisted_ip = BlacklistedIP::find($blacklisted_ip_id);
                } else {
                    $blacklisted_ip = new BlacklistedIP();
                }

                if ($blacklisted_ip) {
                    // Prepare Data
                    $blacklisted_ip->ip_address = $request->input('ipAddress');
                    $blacklisted_ip->is_active = $request->input('isActive') ?? true;

                    // Save To DB
                    $blacklisted_ip->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Blacklisted IP Address " . ($blacklisted_ip_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($blacklisted_ip_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Blacklisted IP Address Not Been Found",
                    ], 404);
                }
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Blacklisted IP Address",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteBlackListedIP($blacklisted_ip_id)
    {
        // Fetching Data
        $blacklisted_ip = BlacklistedIP::find($blacklisted_ip_id);

        // Check If Data Present
        if ($blacklisted_ip) {
            // Delete Black Listed IP
            $blacklisted_ip->delete();

            // Return Response
            return response()->json([
                'message' => "Blacklisted IP Address Been Deleted Successfully",
            ]);
        } else {
            // Return 404
            return response()->json([
                'message' => "IP Address Not Found Under Blacklisted Table",
            ], 404);
        }
    }
}
