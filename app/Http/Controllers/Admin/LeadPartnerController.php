<?php

namespace App\Http\Controllers\Admin;

use App\Http\Resources\LeadPartnerResource;
use App\Models\LeadPartner;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LeadPartnerController
{
    public function getLeadPartners(Request $request)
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
            $lead_partners = LeadPartner::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $lead_partners = $lead_partners
                    ->where('title', 'like', "%{$request->query('keywords')}%")
                    ->orWhere('utm_source', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $lead_partners = $lead_partners->orderBy('title');

            // Return Response
            return response()->json([
                'leadPartners' => LeadPartnerResource::collection($lead_partners->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getLeadPartner($lead_partner_id)
    {
        // Fetch Data
        $lead_partner = LeadPartner::find($lead_partner_id);

        if ($lead_partner) {
            // Return Response
            return response()->json([
                'leadPartner' => new LeadPartnerResource($lead_partner),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Lead Partner Not Been Found",
            ], 404);
        }
    }

    public function saveLeadPartner(Request $request, $lead_partner_id = null)
    {
        if ($request->exists('data')) {
            $request->merge([
                "data" => json_encode($request->input('data'))
            ]);
        } else {
            $request->merge([
                "data" => json_encode([])]);
        }
        $validator = Validator::make($request->all(), [
            "title" => "required|string|unique:lead_partners,title" . ($lead_partner_id ? ",{$lead_partner_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
            "utmSource" => "required|string|unique:lead_partners,utm_source" . ($lead_partner_id ? ",{$lead_partner_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
            "type" => "nullable|in:affiliate,email,print,referral,search,social,tv",
            "phoneNumber" => "required|string|unique:lead_partners,phone_number" . ($lead_partner_id ? ",{$lead_partner_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
            "openingTime" => "nullable|date_format:H:i:s",
            "closingTime" => "nullable|date_format:H:i:s|gt:openingTime",
            "apiKey" => "required|string|unique:lead_partners,api_key" . ($lead_partner_id ? ",{$lead_partner_id},id,deleted_at,NULL" : ",NULL,deleted_at"),
            "scripts" => "nullable|string",
            "cpl" => "nullable|string",
            "data" => "required|json",
            "url" => ['required', 'regex:/\b(?:(?:https?|ftp):\/\/|www\.)[-a-z0-9+&@#\/%?=~_|!:,.;]*[-a-z0-9+&@#\/%=~_|]/i'],
            "thirdPartyWebhookUrl" => "nullable|string",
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
                if ($lead_partner_id) {
                    $lead_partner = LeadPartner::find($lead_partner_id);
                } else {
                    $lead_partner = new LeadPartner();
                }

                if ($lead_partner) {
                    // Prepare Data
                    $lead_partner->title = $request->input('title');
                    $lead_partner->utm_source = $request->input('utmSource');
                    $lead_partner->type = $request->input('type');
                    $lead_partner->phone_number = $request->input('phoneNumber');
                    $lead_partner->api_key = $request->input('apiKey');
                    $lead_partner->scripts = $request->input('scripts');
                    $lead_partner->cpl = $request->input('cpl');
                    $lead_partner->data = $request->input('data');
                    $lead_partner->url = $request->input('url');
                    $lead_partner->third_party_webhook_url = $request->input('thirdPartyWebhookUrl');

                    // Add Time If Provided
                    if ($request->exists(['openingTime', 'closingTime'])) {
                        $lead_partner->opening_time = $request->input('openingTime');
                        $lead_partner->closing_time = $request->input('closingTime');
                    }

                    // Save To DB
                    $lead_partner->save();

                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "Lead Partner " . ($lead_partner_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($lead_partner_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Lead Partner Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Lead Partner",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteLeadPartner($lead_partner_id)
    {
        // Fetch Data
        $lead_partner = LeadPartner::find($lead_partner_id);

        if ($lead_partner) {
            // Delete The Lead Partner
            $lead_partner->delete();
            // Return Response
            return response()->json([
                'message' => 'Lead Partner Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Lead Partner Not Been Found",
            ], 404);
        }
    }
}
