<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PartnetTypeResource;
use App\Models\Role;

class CommonController extends Controller
{
    public function getPartnerTypes()
    {
        // Fetch Data
        $partnerTypes = Role::where('title', '!=', 'Administrator')->get();

        // Return Response
        return response()->json([
            'partnerTypes' => PartnetTypeResource::collection($partnerTypes)
        ]);
    }
}
