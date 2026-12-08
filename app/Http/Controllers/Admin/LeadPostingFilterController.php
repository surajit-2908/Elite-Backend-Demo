<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlackListedIPUsageResource;
use App\Http\Resources\EmailAddressUsageResource;
use App\Http\Resources\LeadPostingFilterResource;
use App\Http\Resources\PhoneNumberUsageResource;
use App\Models\LeadPostingFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LeadPostingFilterController extends Controller
{
    public function getAllLeadPostingRequests(Request $request)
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
            $lead_posting_requests = LeadPostingFilter::query();

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $lead_posting_requests = $lead_posting_requests
                    ->where('ip_address', 'like', "%{$request->query('keywords')}%")
                    ->orWhereRaw("json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"first_name\"')) like \"%{$request->query('keywords')}%\"")
                    ->orWhereRaw("json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"last_name\"')) like \"%{$request->query('keywords')}%\"")
                    ->orWhereRaw("json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"email\"')) like \"%{$request->query('keywords')}%\"")
                    ->orWhereRaw("json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"phone\"')) like \"%{$request->query('keywords')}%\"");
            }

            // Sort By Adding Time
            $lead_posting_requests = $lead_posting_requests->orderBy('created_at', "desc");

            // Return Response
            return response()->json([
                'leadPostingRequests' => LeadPostingFilterResource::collection($lead_posting_requests->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function allowLeadRequest($lead_posting_id)
    {
        // Fetching Data
        $lead_posting_request = LeadPostingFilter::where(['id' => $lead_posting_id, 'is_blocked' => true])->first();

        // Check If Data Found
        if ($lead_posting_request) {
            $frontend_payload = $lead_posting_request->frontend_payload;
            $frontend_payload_data_array = (array)$frontend_payload->data;
            $httpClient = new \GuzzleHttp\Client();
            $response = $httpClient->request(strtoupper($frontend_payload->apiMethod), $frontend_payload->apiUrl, [
                'form_params' => $frontend_payload_data_array
            ]);
            $response_json = json_decode($response->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);
            $response_json->success = (boolean)$response_json->success;

            // Check Third Party API Accepted The Request
            if ($response_json->success) {
                // Set Parameter As Allowed
                $lead_posting_request->is_blocked = false;
                $lead_posting_request->manually_allowed_by = Auth::user()->id;
                $lead_posting_request->manually_allowed_at = Carbon::now();
                $lead_posting_request->save();
                // Return 200
                return response()->json([
                    'message' => "Request Accepted Successfully",
                ]);
            } else {
                // Return 400
                return response()->json([
                    'message' => "Third Party API Responded With Error Message: {$response_json->message}",
                ], 400);
            }
        } else {
            // Return 404
            return response()->json([
                'message' => "Lead Request Not Been Found Or Already Been Posted",
            ], 404);
        }
    }

    public function getBlacklistedIpUsage(Request $request)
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
            $blacklisted_ip_usage = LeadPostingFilter::selectRaw('`ip_address` AS `ipAddress`, COUNT(`ip_address`) AS `ipAddressUsage`');

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $blacklisted_ip_usage = $blacklisted_ip_usage->where('ip_address', 'like', "%{$request->query('keywords')}%");
            }

            // Group By The Data And Then Sort It
            $blacklisted_ip_usage = $blacklisted_ip_usage->groupBy('ip_address')->orderBy('ipAddressUsage', 'DESC');

            // Return Response
            return response()->json([
                'blacklistedIpUsage' => BlackListedIPUsageResource::collection($blacklisted_ip_usage->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getEmailAddressUsage(Request $request)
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
            $email_address_usage = LeadPostingFilter::select('frontend_payload->data->email AS emailAddress')->selectRaw("COUNT(json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"email\"'))) AS `emailAddressUsage`");

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $email_address_usage = $email_address_usage->having('emailAddress', 'like', "%{$request->query('keywords')}%");
            }

            // Group By The Data And Then Sort It
            $email_address_usage = $email_address_usage->groupBy('emailAddress')->orderBy('emailAddressUsage', 'DESC');

            // Return Response
            return response()->json([
                'emailAddressUsage' => EmailAddressUsageResource::collection($email_address_usage->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getPhoneNumberUsage(Request $request)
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
            $phone_number_usage = LeadPostingFilter::select('frontend_payload->data->phone AS phoneNumber')->selectRaw("COUNT(json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"phone\"'))) AS `phoneNumberUsage`");

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $phone_number_usage = $phone_number_usage->having('phoneNumber', 'like', "%{$request->query('keywords')}%");
            }

            // Group By The Data And Then Sort It
            $phone_number_usage = $phone_number_usage->groupBy('phoneNumber')->orderBy('phoneNumberUsage', 'DESC');

            // Return Response
            return response()->json([
                'phoneNumberUsage' => PhoneNumberUsageResource::collection($phone_number_usage->paginate($request->input('size')))->resource,
            ]);
        }
    }
}
