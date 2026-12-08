<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AffiliateResource;
use App\Http\Resources\CertifiedServiceProviderResource;
use App\Http\Resources\RealEstateProfessionalResource;
use App\Http\Resources\SupplierResource;
use App\Http\Resources\TitleAgencyResource;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function changePartnerStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "userId" => "required|uuid",
            "status" => "required|in:approved,declined",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $user = User::whereHas('role', function ($query) {
                $query->whereIn('title', [
                    'Affiliates',
                    'Real Estate Professionals',
                    'Title Agencies',
                    'Service Providers',
                    'Suppliers',
                ]);
            })->where('id', $request->input('userId'))->first();

            if ($user) {
                // Update User Status
                $user->status = $request->input('status');
                $user->save();

                // Return 200
                return response()->json([
                    'message' => "Partner Status Updated Successfully",
                ]);
            } else {
                // Return 404
                return response()->json([
                    'message' => "User Not Been Found",
                ], 404);
            }
        }
    }

    public function getSuppliers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "status" => "required|in:pending,approved,declined",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $users = User::whereHas('role', function ($query) {
                $query->where('title', 'Suppliers');
            })->where('status', $request->query('status'));

            // Check If Search Option Been Provided
            if ($request->query('keywords')) {
                $users = $users->where(function ($query) use ($request) {
                    $query->orWhere('first_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhere('last_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhereRaw("CONCAT_WS(' ', trim(first_name), trim(last_name)) like '%{$request->query('keywords')}%'");
                });
            }

            // Return Response
            return response()->json([
                'suppliers' => SupplierResource::collection($users->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getAffiliates(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "status" => "required|in:pending,approved,declined",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $users = User::whereHas('role', function ($query) {
                $query->where('title', 'Affiliates');
            })->where('status', $request->query('status'));

            // Check If Search Option Been Provided
            if ($request->query('keywords')) {
                $users = $users->where(function ($query) use ($request) {
                    $query->orWhere('first_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhere('last_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhereRaw("CONCAT_WS(' ', trim(first_name), trim(last_name)) like '%{$request->query('keywords')}%'");
                });
            }

            // Return Response
            return response()->json([
                'affiliate' => AffiliateResource::collection($users->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getRealEstateProfessionals(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "status" => "required|in:pending,approved,declined",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $users = User::whereHas('role', function ($query) {
                $query->where('title', 'Real Estate Professionals');
            })->where('status', $request->query('status'));

            // Check If Search Option Been Provided
            if ($request->query('keywords')) {
                $users = $users->where(function ($query) use ($request) {
                    $query->orWhere('first_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhere('last_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhereRaw("CONCAT_WS(' ', trim(first_name), trim(last_name)) like '%{$request->query('keywords')}%'");
                });
            }

            // Return Response
            return response()->json([
                'realEstateProfessionals' => RealEstateProfessionalResource::collection($users->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getTitleAgencies(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "status" => "required|in:pending,approved,declined",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $users = User::whereHas('role', function ($query) {
                $query->where('title', 'Title Agencies');
            })->where('status', $request->query('status'));

            // Check If Search Option Been Provided
            if ($request->query('keywords')) {
                $users = $users->where(function ($query) use ($request) {
                    $query->orWhere('first_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhere('last_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhereRaw("CONCAT_WS(' ', trim(first_name), trim(last_name)) like '%{$request->query('keywords')}%'");
                });
            }

            // Return Response
            return response()->json([
                'titleAgencies' => TitleAgencyResource::collection($users->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getCertifiedServiceProviders(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "status" => "required|in:pending,approved,declined",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Fetch Data
            $users = User::whereHas('role', function ($query) {
                $query->where('title', 'Service Providers');
            })->where('status', $request->query('status'));

            // Check If Search Option Been Provided
            if ($request->query('keywords')) {
                $users = $users->where(function ($query) use ($request) {
                    $query->orWhere('first_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhere('last_name', 'like', "%{$request->query('keywords')}%")
                        ->orWhereRaw("CONCAT_WS(' ', trim(first_name), trim(last_name)) like '%{$request->query('keywords')}%'");
                });
            }

            // Return Response
            return response()->json([
                'certifiedServiceProvider' => CertifiedServiceProviderResource::collection($users->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function updatePartnerDetails($user_id, Request $request)
    {
        // Get User Details
        $user = User::whereHas('role', function ($query) {
            $query->whereIn('title', [
                'Affiliates',
                'Real Estate Professionals',
                'Title Agencies',
                'Service Providers',
                'Suppliers',
            ]);
        })->where('id', $user_id)->first();

        if ($user) {

            // Validation Rules
            $validator = Validator::make($request->all(), [
                "user.firstName" => "required|string",
                "user.lastName" => "required|string",
                "user.phoneNumber" => "required|string",
                "user.emailAddress" => [
                    "required",
                    "email",
                    Rule::unique('users', 'email_address')->where(function ($query) use ($user) {
                        return $query->where('role_id', $user->role_id);
                    })->ignore($user->id),
                ],

                "company.companyName" => "required|string",
                "company.companyAddress" => "required|string",
                "company.apartmentFloor" => "nullable|string",
                "company.zipCode" => "required|string",
                "company.city" => "required|string",
                "company.state" => "required|string",

                "business.emailAddress" => "required|email",
                "business.phoneNumber" => "required|string",
            ]);

            if ($validator->fails()) {
                return response()->json([
                    "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                    'errors' => $validator->errors()
                ], 400);
            } else {
                // Begin SQL Transaction
                DB::beginTransaction();
                try {
                    // Insert Into DB Tables
                    $userData = [
                        "first_name" => $request->input("user.firstName"),
                        "last_name" => $request->input("user.lastName"),
                        "email_address" => $request->input("user.emailAddress"),
                        "phone_country_code" => "+1",
                        "phone_number" => $request->input("user.phoneNumber"),
                    ];
                    $user = User::where('id', $user_id)->update($userData);

                    $userCompanyData = [
                        "company_name" => $request->input("company.companyName"),
                        "company_address" => $request->input("company.companyAddress"),
                        "apartment_floor" => $request->input("company.apartmentFloor"),
                        "zip_code" => $request->input("company.zipCode"),
                        "city" => $request->input("company.city"),
                        "state" => $request->input("company.state"),
                    ];
                    UserCompany::where('user_id', $user_id)->update($userCompanyData);

                    $userBusinessData = [
                        "business_email_address" => $request->input("business.emailAddress"),
                        "business_phone_number_country_code" => "+1",
                        "business_phone_number" => $request->input("business.phoneNumber"),
                    ];
                    UserBusiness::where('user_id', $user_id)->update($userBusinessData);

                    // Commit To DB
                    DB::commit();

                    // Return Response
                    return response()->json([
                        'message' => "Partner Updated Successfully",
                    ]);
                } catch (\Exception $exception) {
                    // Roll Back DB
                    DB::rollBack();
                    // Return Response
                    return response()->json([
                        'message' => "Unable To Update Partner",
                        "errors" => $exception->getMessage()
                    ], 500);
                }
            }
        } else {
            // Return 404
            return response()->json([
                'message' => "Partner Not Been Found",
            ], 404);
        }
    }

    public function deletePartner($user_id)
    {
        // Get User Details
        $user = User::whereHas('role', function ($query) {
            $query->whereIn('title', [
                'Affiliates',
                'Real Estate Professionals',
                'Title Agencies',
                'Service Providers',
                'Suppliers',
            ]);
        })->where('id', $user_id)->first();

        if ($user) {
            // Delete The Partner From DB
            User::destroy($user_id);

            // Return Response
            return response()->json([
                'message' => "Partner Been Deleted Successfully",
            ]);
        } else {
            // Return 404
            return response()->json([
                'message' => "Partner Not Been Found",
            ], 404);
        }
    }
}
