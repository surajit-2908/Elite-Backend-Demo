<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\HomeOwnerArticleResource;
use App\Http\Resources\HomeOwnerCategoryResource;
use App\Http\Resources\LeadPartnerResource;
use App\Http\Resources\PageContentSettingResource;
use App\Http\Resources\PlanCoveredItemResource;
use App\Http\Resources\PlanOptionalItemCategoryResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\StateArticleResource;
use App\Http\Resources\StateResource;
use App\Models\BlacklistedIP;
use App\Models\HomeOwnerArticle;
use App\Models\HomeOwnerArticleViewer;
use App\Models\HomeOwnerCategory;
use App\Models\LeadPartner;
use App\Models\LeadPostingFilter;
use App\Models\PageContentSetting;
use App\Models\PlanCoveredItem;
use App\Models\PlanOptionalItemCategory;
use App\Models\Service;
use App\Models\State;
use App\Models\StateArticle;
use App\Models\StateArticleViewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use stdClass;

class CommonController extends Controller
{
    public function getAllStates()
    {
        // Fetch Data
        $states = State::where('is_active', true)->orderBy('title')->get();

        // Return Response
        return response()->json([
            'states' => StateResource::collection($states),
        ]);
    }

    public function getStateArticle($state_id, Request $request)
    {
        // Fetch Data
        $state = State::where([
            'id' => $state_id,
            'show_article' => true,
            'is_active' => true,
        ])->first();

        if ($state) {
            // Fetch Article Data
            $state_article = StateArticle::where('state_id', $state_id)->first();

            if ($state_article) {
                // Check If Already Viewed Or Not
                $view = StateArticleViewer::where([
                    'state_article_id' => $state_article->id,
                    'ip_address' => $request->ip()
                ])->first();

                if (!$view) {
                    // Calculate Reading Time
                    $article_total_characters = strlen($state_article->description);
                    $calculated_time = floor($article_total_characters / 1000) + 1;

                    // Insert View Into DB
                    StateArticleViewer::create([
                        'state_article_id' => $state_article->id,
                        'ip_address' => $request->ip(),
                        'reading_time' => gmdate("H:i:s", $calculated_time * 60)
                    ]);

                    // Calculate Average Reading Time And Total Viewer
                    $total_viewers = StateArticleViewer::where([
                        'state_article_id' => $state_article->id,
                    ])->count();
                    $average_reading_time = StateArticleViewer::selectRaw('AVG(TIME_TO_SEC(reading_time)) as `average_reading_time`')->where([
                        'state_article_id' => $state_article->id,
                    ])->first();

                    // Update Average To To State Article DB
                    $state_article->view_count = $total_viewers;
                    $state_article->average_reading_time = gmdate("H:i:s", $average_reading_time->average_reading_time);
                    $state_article->save();
                }

                // Return Response
                return response()->json([
                    'article' => new StateArticleResource(StateArticle::where('state_id', $state_id)->first()),
                ]);
            }
        }

        // Return 404
        return response()->json([
            "message" => "State Article Not Found",
        ], 404);
    }

    public function getPlanCoveredItems()
    {
        // Prepare Data
        $plan_covered_items = PlanCoveredItem::where('is_active', true)->orderBy('title')->get();

        // Return Response
        return response()->json([
            'planCoverItems' => PlanCoveredItemResource::collection($plan_covered_items),
        ]);
    }

    public function getPlanOptionalItemCategories()
    {
        // Prepare Data
        $plan_optional_item_categories = PlanOptionalItemCategory::where('is_active', true)->orderBy('title')->get();

        // Return Response
        return response()->json([
            'planOptionalItemCategories' => PlanOptionalItemCategoryResource::collection($plan_optional_item_categories),
        ]);
    }

    public function getLatestHomeOwnerArticles(Request $request, $home_owner_category_id = null)
    {
        $validator = Validator::make($request->all(), [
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
            $home_owner_articles = HomeOwnerArticle::query();

            if ($home_owner_category_id) {
                $home_owner_articles = $home_owner_articles->whereHas('categories', function ($query) use ($home_owner_category_id) {
                    $query->where('id', $home_owner_category_id);
                });
            }

            // Return Response
            return response()->json([
                'articles' => HomeOwnerArticleResource::collection($home_owner_articles->orderBy('publish_date', 'desc')->paginate($request->input('size', 5)))->resource,
            ]);
        }
    }

    public function getPopularHomeOwnerArticles($home_owner_category_id = null)
    {
        // Prepare Data
        $home_owner_articles = HomeOwnerArticle::query();

        if ($home_owner_category_id) {
            $home_owner_articles = $home_owner_articles->whereHas('categories', function ($query) use ($home_owner_category_id) {
                $query->where('id', $home_owner_category_id);
            });
        }

        // Return Response
        return response()->json([
            'articles' => HomeOwnerArticleResource::collection($home_owner_articles->orderBy('view_count', 'desc')->orderBy('average_reading_time', 'desc')->limit(5)->get()),
        ]);
    }

    public function getHomeOwnerCategories()
    {
        // Prepare Data
        $home_owner_categories = HomeOwnerCategory::orderBy('title')->get();

        // Return Response
        return response()->json([
            'homeOwnerCategories' => HomeOwnerCategoryResource::collection($home_owner_categories),
        ]);
    }

    public function getHomeOwnerArticles(Request $request, $home_owner_category_id = null)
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
            $home_owner_article = HomeOwnerArticle::query();

            // Check If Category Id Provided
            if ($home_owner_category_id) {
                $home_owner_article = $home_owner_article->whereHas('categories', function ($query) use ($home_owner_category_id) {
                    $query->where('id', $home_owner_category_id);
                });
            }

            // Check If Keywords Been Provided
            if ($request->exists('keywords')) {
                $home_owner_article = $home_owner_article->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort And Limit Data
            $home_owner_article = $home_owner_article->orderBy('created_at', 'desc')->paginate($request->input('size', 5));

            // Return Response
            return response()->json([
                'articles' => HomeOwnerArticleResource::collection($home_owner_article)->resource,
            ]);
        }
    }

    public function getHomeOwnerArticle($home_owner_article_id, Request $request)
    {
        // Fetch Data
        $home_owner_article = HomeOwnerArticle::find($home_owner_article_id);

        if ($home_owner_article) {
            // Check If Already Viewed Or Not
            $view = HomeOwnerArticleViewer::where([
                'home_owner_article_id' => $home_owner_article->id,
                'ip_address' => $request->ip()
            ])->first();

            if (!$view) {
                // Calculate Reading Time
                $article_total_characters = strlen($home_owner_article->description);
                $calculated_time = floor($article_total_characters / 1000) + 1;

                // Insert View Into DB
                HomeOwnerArticleViewer::create([
                    'home_owner_article_id' => $home_owner_article->id,
                    'ip_address' => $request->ip(),
                    'reading_time' => gmdate("H:i:s", $calculated_time * 60)
                ]);

                // Calculate Average Reading Time And Total Viewer
                $total_viewers = HomeOwnerArticleViewer::where([
                    'home_owner_article_id' => $home_owner_article->id,
                ])->count();
                $average_reading_time = HomeOwnerArticleViewer::selectRaw('AVG(TIME_TO_SEC(reading_time)) as `average_reading_time`')->where([
                    'home_owner_article_id' => $home_owner_article->id,
                ])->first();

                // Update Average To To State Article DB
                $home_owner_article->view_count = $total_viewers;
                $home_owner_article->average_reading_time = gmdate("H:i:s", $average_reading_time->average_reading_time);
                $home_owner_article->save();
            }
            // Return Response
            return response()->json([
                'article' => new HomeOwnerArticleResource($home_owner_article),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Home Owner Article Not Been Found",
            ], 404);
        }
    }

    public function getServices()
    {
        // Fetch Data
        $services = Service::where("is_active", true)->get();

        // Return Response
        return response()->json([
            'services' => ServiceResource::collection($services),
        ]);
    }

    public function getPageContentSettings()
    {
        // Fetch Data
        $pageContentSettings = PageContentSetting::where('is_active', true)->get();

        // Return Response
        return response()->json([
            "pageContentSettings" => PageContentSettingResource::collection($pageContentSettings)
        ]);
    }

    /**
     * @throws \JsonException
     */
    public function postLead(Request $request)
    {
        // Manipulate Data Into JSON Format
        if ($request->exists('frontendPayload')) {
            $request->merge([
                'frontendPayload' => json_encode($request->input('frontendPayload'), JSON_THROW_ON_ERROR),
            ]);
        }

        // Validation Section
        $validator = Validator::make($request->all(), [
            "frontendPayload" => "required|json",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Check IP Address Status
            $ip_address = $request->ip();

            // Decode Front-End Payload JSON
            $frontend_payload = json_decode($request->input('frontendPayload'), true, 512, JSON_THROW_ON_ERROR);

            // Check If UTM Source Been Specified And If Any Third-Party Webhook API URL Been Specified For That
            $lead_partner_webhook_url = $is_lead_partner_webhook_url_called = null;
            if (isset($frontend_payload['data']['utm_source'])) {
                $lead_partner = LeadPartner::where(['utm_source' => $frontend_payload['data']['utm_source']])->first();
                if ($lead_partner && $lead_partner->third_party_webhook_url) {
                    $lead_partner_webhook_url = $lead_partner->third_party_webhook_url;
                    // Check If Already API Called For Same Lead Partner & Click ID
                    $is_lead_partner_webhook_url_called = LeadPostingFilter::whereRaw("json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"utm_source\"')) = \"{$frontend_payload['data']['utm_source']}\" AND json_unquote(json_extract(`frontend_payload`, '$.\"data\".\"click_id\"')) = \"{$frontend_payload['data']['click_id']}\"")->first();
                }
            }

            // Add Request To DB
            $lead_posting_filter = new LeadPostingFilter();
            $lead_posting_filter->ip_address = $ip_address;

            // Initialize Variables
            $message = [];
            $validation_api_response = null;
            $vpn_api_response = null;

            // Check If Email Address And Mobile Number Being Provided
            if (isset($frontend_payload['data']['email']) && isset($frontend_payload['data']['phone'])) {
                // Initialize HTTP Client
                $httpClient = new \GuzzleHttp\Client();

                // Check If Phone Number Or Email Address Is Valid
                $validation_api_response = new stdClass();

                // Email Check Section
                $validation_api_response->emailAddress = $this->validateEmailAddress($frontend_payload['data']['email']);

                // Phone Number Check Section
                $phoneApiResponse = $this->validatePhoneNumber($frontend_payload['data']['phone']);
                $validation_api_response->phoneNumber = $phoneApiResponse;

                // Add Additional Data Into Front-End Payload From DND Information
                $frontend_payload['data']['national_dnc'] = $validation_api_response->phoneNumber->dndInformation->national_dnc;
                $frontend_payload['data']['state_dnc'] = $validation_api_response->phoneNumber->dndInformation->state_dnc;
                $frontend_payload['data']['dma'] = $validation_api_response->phoneNumber->dndInformation->dma;
                $frontend_payload['data']['litigator'] = $validation_api_response->phoneNumber->dndInformation->litigator;
                if (isset($validation_api_response->phoneNumber->dndInformation->Iscell) && $validation_api_response->phoneNumber->dndInformation->Iscell = "Y") {
                    $frontend_payload['data']['is_mobile'] = "Yes";
                } elseif (isset($validation_api_response->phoneNumber->dndInformation->Iscell) && $validation_api_response->phoneNumber->dndInformation->Iscell = "M") {
                    $frontend_payload['data']['is_mobile'] = "No";
                } else {
                    $frontend_payload['data']['is_mobile'] = "VoiceIP";
                }
                $frontend_payload['data']['verified_name'] = $validation_api_response->phoneNumber->carrierInformation->caller_name ?? null;
                $frontend_payload['data']['status'] = in_array($validation_api_response->phoneNumber->dndInformation->status, ['connected', 'connected-75']) ? "Y-{$validation_api_response->phoneNumber->dndInformation->status}" : "N-{$validation_api_response->phoneNumber->dndInformation->status}";

                // If Any Of The Validation Failed Prevent It And Send Error Response
                if (!in_array($validation_api_response->emailAddress->result, ["valid", "unknown"])) {
                    // Set Block Parameter As True And Save It
                    $lead_posting_filter->is_blocked = true;
                    $message[] = "Email Address Must Be Valid";
                }
                if (!in_array($validation_api_response->phoneNumber->dndInformation->status, ['connected', 'connected-75'])) {
                    // Set Block Parameter As True And Save It
                    $lead_posting_filter->is_blocked = true;
                    $message[] = "Phone Number Must Be Valid";
                }

                // Add Validation API Response Into DB Object
                $lead_posting_filter->validation_api_response = $validation_api_response;

                // Add Front-End Payload Into DB Object
                $lead_posting_filter->frontend_payload = $frontend_payload;

                // Check If Blacklisted
                $is_blacklisted = BlacklistedIP::where([
                    "ip_address" => $ip_address,
                    "is_active" => true
                ])->first();
                if ($is_blacklisted) {
                    // Set Block Parameter As True And Save It
                    $lead_posting_filter->is_blocked = true;
                    $message[] = "Black Listed IP Has Been Detected";
                } else {
                    // Check If VPN Used
                    $vpn_api_key = env("VPN_API_KEY");
                    $vpn_check_api_url = "https://vpnapi.io/api/{$ip_address}?key={$vpn_api_key}";
                    $vpn_api_response = $httpClient->get($vpn_check_api_url);
                    $vpn_api_response = json_decode($vpn_api_response->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);

                    // Add VPN Payload To DB Object
                    $lead_posting_filter->vpn_api_response = $vpn_api_response;

                    if (isset($vpn_api_response->security)) {
                        // Show Message As Per Detection
                        if ($vpn_api_response->security->vpn) {
                            $lead_posting_filter->is_blocked = true;
                            $message[] = "VPN Has Been Detected";
                        } elseif ($vpn_api_response->security->proxy) {
                            $lead_posting_filter->is_blocked = true;
                            $message[] = "Browser Proxy Has Been Detected";
                        } elseif ($vpn_api_response->security->tor) {
                            $lead_posting_filter->is_blocked = true;
                            $message[] = "Tor Browser Has Been Detected";
                        } elseif ($vpn_api_response->security->relay) {
                            $lead_posting_filter->is_blocked = true;
                            $message[] = "Network Relay Has Been Detected";
                        } else {
                            // Allowed Request
                            $lead_posting_filter->is_blocked = $lead_posting_filter->is_blocked ?? false;
                            $message[] = "Direct Connection Detected";
                        }
                    } else {
                        $lead_posting_filter->is_blocked = true;
                        $message[] = "Unable To Verify The Request IP Address";
                    }
                }

                // Save Data Into DB
                $lead_posting_filter->save();
            } else {
                $message[] = "Phone Number And Email Address Must Be Provided";
            }

            // Return Final Response & Call Third Party API As Per That
            if (!$lead_posting_filter->is_blocked) {
                $frontend_payload_data_array = (array)$frontend_payload['data'];
                $response = $httpClient->request(strtoupper($frontend_payload['apiMethod']), $frontend_payload['apiUrl'], [
                    'form_params' => $frontend_payload_data_array
                ]);
                $response_json = json_decode($response->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);
                $response_json->success = (boolean)$response_json->success;

                // Check If Lead Partner Webhook URL Been Provided & Call Third-Party Webhook API If Not Been Called Earlier
                if ($lead_partner_webhook_url && !$is_lead_partner_webhook_url_called) {
                    foreach ($frontend_payload['data'] as $frontend_payload_data_key => $frontend_payload_data_value) {
                        if ($frontend_payload_data_value) {
                            $lead_partner_webhook_url = str_replace('{' . $frontend_payload_data_key . '}', $frontend_payload_data_value, $lead_partner_webhook_url);
                        }
                    }
                    // Call The Lead Partner Web Hook API
                    $httpClient->get($lead_partner_webhook_url);
                }

                // Check Third Party API Accepted The Request
                if ($response_json->success === true) {
                    // Return 200
                    return response()->json([
                        'message' => "Request Posted Successfully",
                    ]);
                } else {
                    // Return 400
                    return response()->json([
                        'message' => "Third Party API Responded With Error Message: {$response_json->message}",
                    ], 406);
                }
            } else {
                return response()->json([
                    "message" => $message,
                    "validationApiResponse" => $validation_api_response,
                    "vpnApiResponse" => $vpn_api_response,
                    "frontendPayload" => $frontend_payload
                ], 400);
            }
        }
    }

    public function getLeadPartnerDetails($lead_partner_name)
    {
        $lead_partner_details = LeadPartner::where('utm_source', trim($lead_partner_name))->first();

        if ($lead_partner_details) {
            // Return 200
            return response()->json([
                'leadPartnerDetails' => new LeadPartnerResource($lead_partner_details)
            ]);
        } else {
            // Return 404
            return response()->json([
                'message' => 'Lead Partner Not Been Found'
            ], 404);
        }
    }

    public function fetchLocationDetailsByZipCode($zipCode)
    {
        $httpClient = new \GuzzleHttp\Client();
        $apiKey = env("GOOGLE_API_KEY");
        $apiUrl = "https://maps.googleapis.com/maps/api/geocode/json?components=postal_code:{$zipCode}|country:USA&key={$apiKey}";
        $apiResponse = $httpClient->get($apiUrl);
        return json_decode($apiResponse->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);
    }
}
