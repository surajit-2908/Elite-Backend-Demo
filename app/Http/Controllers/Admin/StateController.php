<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\StateArticleResource;
use App\Http\Resources\StateResource;
use App\Models\State;
use App\Models\StateArticle;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class StateController extends Controller
{
    public function getStates(Request $request)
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
            $states = State::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $states = $states
                    ->where('title', 'like', "%{$request->query('abbreviation')}%")
                    ->where('title', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $states = $states->orderBy('title');

            // Return Response
            return response()->json([
                'states' => StateResource::collection($states->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getState($state_id)
    {
        // Fetch Data
        $state = State::find($state_id);

        if ($state) {
            // Return Response
            return response()->json([
                'state' => new StateResource($state),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "State Not Been Found",
            ], 404);
        }
    }

    public function saveState(Request $request, $state_id = null)
    {
        $validator = Validator::make($request->all(), [
            "abbreviation" => "required|string|unique:states,abbreviation" . ($state_id ? ",$state_id" : ""),
            "title" => "required|string|unique:states,title" . ($state_id ? ",$state_id" : ""),
            "licenseNumber" => "nullable|string|unique:states,license_number" . ($state_id ? ",$state_id" : ""),
            "additionalCost" => "nullable|numeric|min:0",
            "salesTax" => "nullable|numeric|min:0",
            "type" => "required|in:not-covered,processing,covered",
            "siteUrl" => "nullable|url",
            "metaTitle" => "required|string",
            "metaDescription" => "required|string",
            "serviceAgreementDetails" => "nullable|string",
            "showArticle" => "required|boolean",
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
                if ($state_id) {
                    $state = State::find($state_id);
                } else {
                    $state = new State();
                    $state->is_active = true;
                }

                if ($state) {
                    // Prepare Data
                    $state->abbreviation = $request->input('abbreviation');
                    $state->title = $request->input('title');
                    $state->license_number = $request->input('licenseNumber');
                    $state->additional_cost = $request->input('additionalCost');
                    $state->sales_tax = $request->input('salesTax');
                    $state->type = $request->input('type');
                    $state->site_url = $request->input('siteUrl');
                    $state->meta_title = $request->input('metaTitle');
                    $state->meta_description = $request->input('metaDescription');
                    $state->service_agreement_details = $request->input('serviceAgreementDetails');
                    $state->show_article = $request->input('showArticle');

                    // Save To DB
                    $state->save();
                    // Commit To DB
                    DB::commit();

                    // Return Success Response
                    return response()->json([
                        'message' => "State " . ($state_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($state_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "State Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save State",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteState($state_id)
    {
        // Fetch Data
        $state = State::find($state_id);

        if ($state) {
            // Delete The State
            $state->delete();
            // Return Response
            return response()->json([
                'message' => 'State Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "State Not Been Found",
            ], 404);
        }
    }

    public function changeStatus($state_id, Request $request)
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
            $state = State::find($state_id);

            if ($state) {
                // Change State Status
                $state->is_active = $request->input('isActive');

                // Save Into DB
                $state->save();

                // Return Response
                return response()->json([
                    'message' => 'State Status Changed Successfully'
                ]);
            } else {
                // Return 404
                return response()->json([
                    "message" => "State Not Been Found",
                ], 404);
            }
        }
    }

    public function getArticle($state_id)
    {
        // Fetch State Data
        $state = State::find($state_id);

        if ($state) {
            // Fetch Article Data
            $state_article = StateArticle::where('state_id', $state_id)->first();
            if ($state_article) {
                // Return Response
                return response()->json([
                    'article' => new StateArticleResource($state_article),
                ]);
            } else {
                // Return 404
                return response()->json([
                    "message" => "State Article Not Present Yet",
                ], 404);
            }
        } else {
            // Return 404
            return response()->json([
                "message" => "State Not Been Found",
            ], 404);
        }
    }

    public function saveArticle($state_id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            "authorId" => "required|uuid",
            "publishDate" => "required|date_format:Y-m-d",
            "bannerImage" => "required|image|mimes:jpg,png,jpeg|max:8192",
            "bannerImageAlternateText" => "required|string",
            "metaTitle" => "required|string",
            "metaDescription" => "required|string",
            "title" => "required|string",
            "description" => "required|string",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch State Data
            $state = State::find($state_id);

            if ($state) {
                DB::beginTransaction();
                $oldBannerImage = $bannerImage = null;
                try {
                    // Fetch Article Data
                    $isUpdating = true;
                    $state_article = StateArticle::where('state_id', $state_id)->first();
                    if (!$state_article) {
                        $isUpdating = false;
                        $state_article = new StateArticle();
                        $state_article->state_id = $state_id;
                    }
                    // Prepare Data
                    $state_article->author_id = $request->input('authorId');
                    $state_article->publish_date = $request->input('publishDate');
                    $state_article->banner_image_alternate_text = $request->input('bannerImageAlternateText');
                    $state_article->meta_title = $request->input('metaTitle');
                    $state_article->meta_description = $request->input('metaDescription');
                    $state_article->title = $request->input('title');
                    $state_article->description = $request->input('description');

                    // Upload Profile Picture If Exists
                    if ($request->file('bannerImage')) {
                        $oldBannerImage = $state_article->banner_image;
                        $bannerImage = Storage::disk('s3')->put('state/article', $request->file('bannerImage'), 'public');
                        $state_article->banner_image = $bannerImage;
                    }

                    // Save To DB
                    $state_article->save();

                    // Commit To DB
                    DB::commit();

                    // Delete Old Images
                    if (isset($oldBannerImage) && Storage::disk('s3')->exists($oldBannerImage)) {
                        Storage::disk('public')->delete($oldBannerImage);
                    }

                    // Return Success Response
                    return response()->json([
                        'message' => "State Article " . ($isUpdating ? 'Updated' : 'Saved') . " Successfully",
                    ], ($isUpdating ? 200 : 201));
                } catch (Exception $exception) {
                    // Delete Newly Uploaded Images
                    if (isset($bannerImage) && Storage::disk('s3')->exists($bannerImage)) {
                        Storage::disk('s3')->delete($bannerImage);
                    }
                    // Roll Back DB
                    DB::rollBack();
                    // Return Response
                    return response()->json([
                        'message' => "Unable To Save State Article",
                        "errors" => $exception->getMessage()
                    ], 500);
                }
            } else {
                // Return 404
                return response()->json([
                    "message" => "State Not Been Found",
                ], 404);
            }
        }
    }
}
