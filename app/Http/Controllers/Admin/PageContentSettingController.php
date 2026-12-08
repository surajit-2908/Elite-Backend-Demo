<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PageContentSettingResource;
use App\Models\PageContentSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PageContentSettingController extends Controller
{
    public function getPageContentSettings()
    {
        // Fetch Data
        $pageContentSettings = PageContentSetting::all();

        // Return Response
        return response()->json([
            "pageContentSettings" => PageContentSettingResource::collection($pageContentSettings)
        ]);
    }

    public function saveHomeBanner(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "pageContent" => "nullable|string",
            "isActive" => "required|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Or Create The Data
            $homeBanner = PageContentSetting::firstOrCreate([
                'page_name' => "home-banner",
            ]);
            // Manipulate Data
            $homeBanner->page_content = $request->input('pageContent', null);
            $homeBanner->is_active = $request->input('isActive', false);
            // Save The Data
            $homeBanner->save();
            // Return Response
            return response()->json([
                "message" => "Home Banner Saved Successfully"
            ]);
        }
    }

    public function saveOfferBanner(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "pageContent" => "nullable|string",
            "isActive" => "required|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Or Create The Data
            $offerBanner = PageContentSetting::firstOrCreate([
                'page_name' => "offer-banner",
            ]);
            // Manipulate Data
            $offerBanner->page_content = $request->input('pageContent', null);
            $offerBanner->is_active = $request->input('isActive', false);
            // Save The Data
            $offerBanner->save();
            // Return Response
            return response()->json([
                "message" => "Offer Banner Saved Successfully"
            ]);
        }
    }

    public function saveEstimateBanner(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "pageContent" => "nullable|string",
            "isActive" => "required|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Or Create The Data
            $estimateBanner = PageContentSetting::firstOrCreate([
                'page_name' => "estimate-banner",
            ]);
            // Manipulate Data
            $estimateBanner->page_content = $request->input('pageContent', null);
            $estimateBanner->is_active = $request->input('isActive', false);
            // Save The Data
            $estimateBanner->save();
            // Return Response
            return response()->json([
                "message" => "Estimate Banner Saved Successfully"
            ]);
        }
    }

    public function deletePageContentSetting($pageContentSettingId)
    {
        // Check If ID Does Exists
        $pageContentSetting = PageContentSetting::find($pageContentSettingId);

        if ($pageContentSetting) {
            // Delete The Data
            PageContentSetting::destroy($pageContentSettingId);
            // Return Response
            return response()->json([
                "message" => "Page Content Deleted Successfully"
            ]);
        } else {
            // Return Response
            return response()->json([
                "message" => "Page Content Not Been Found",
            ], 404);
        }
    }
}
