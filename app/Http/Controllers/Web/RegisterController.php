<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserCompany;
use App\Models\UserContractor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function checkEmailAddress(Request $request)
    {
        // Validation Rules
        $validator = Validator::make($request->all(), [
            "accountType" => "required|in:Affiliates,Real Estate Professionals,Title Agencies,Service Providers,Suppliers",
            "emailAddress" => "required|email",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Initialize Variable
            $isAllowed = true;

            /*
             * Checking For A Valid Email Address Via Third Party API
             * This Checking Is Currently Disabled As Per Client Requirement
             *
            // Email Check Section
            $emailApiResponse = $this->validateEmailAddress($request->input('emailAddress'));

            // If Email Validation Failed Send Error
            if (!in_array($emailApiResponse->result, ["valid", "unknown"])) {
                $isAllowed = false;
            }
            */

            // Check If Duplicate Email
            $isDuplicateEmail = (boolean)User::where([
                "role_id" => (Role::where("title", $request->input('accountType'))->first())->id,
                "email_address" => $request->input("emailAddress")
            ])->first();
            if ($isDuplicateEmail) {
                $isAllowed = false;
            }

            // Return Response
            return response()->json([
                "emailApiResponse" => $emailApiResponse,
                "isDuplicateEmail" => $isDuplicateEmail
            ], $isAllowed ? 200 : 400);
        }
    }

    public function checkPhoneNumber(Request $request)
    {
        // Validation Rules
        $validator = Validator::make($request->all(), [
            "accountType" => "required|in:Affiliates,Real Estate Professionals,Title Agencies,Service Providers,Suppliers",
            "phoneNumber" => "required|string",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Initialize Variable
            $isAllowed = true;

            /*
             * Checking For A Valid Phone Number Via Third Party API
             * This Checking Is Currently Disabled As Per Client Requirement
             *
            // Phone Number Check Section
            $phoneApiResponse = $this->validatePhoneNumber($request->input('phoneNumber'));

            // If Email Validation Failed Send Error
            if (!in_array($phoneApiResponse->dndInformation->status, ['connected', 'connected-75', 'disconnected-70'])) {
                $isAllowed = false;
            }
            */

            // Check If Duplicate Phone Number
            $isDuplicatePhoneNumber = (boolean)User::where([
                "role_id" => (Role::where("title", $request->input('accountType'))->first())->id,
                "phone_number" => $request->input("phoneNumber")
            ])->first();
            if ($isDuplicatePhoneNumber) {
                $isAllowed = false;
            }

            // Return Response
            return response()->json([
                "phoneApiResponse" => $phoneApiResponse,
                "isDuplicatePhoneNumber" => $isDuplicatePhoneNumber
            ], $isAllowed ? 200 : 400);
        }
    }

    public function registerAffiliate(Request $request)
    {
        // Get Affiliate Role Id
        $affiliateRoleId = (Role::where("title", "Affiliates")->first())->id;

        // Validation Rules
        $validator = Validator::make($request->all(), [
            "user.firstName" => "required|string",
            "user.lastName" => "required|string",
            "user.phoneNumber" => "required|string",
            "user.emailAddress" => [
                "required",
                "email",
                Rule::unique('users', 'email_address')->where(function ($query) use ($affiliateRoleId) {
                    return $query->where('role_id', $affiliateRoleId);
                }),
            ],

            "company.companyName" => "required|string",
            "company.companyAddress" => "required|string",
            "company.apartmentFloor" => "nullable|string",
            "company.zipCode" => "required|string",
            "company.city" => "required|string",
            "company.state" => "required|string",

            "business.emailAddress" => "required|email",
            "business.phoneNumber" => "required|string",

            "additionalComments" => "nullable|string",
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
                    "role_id" => $affiliateRoleId,
                    "first_name" => $request->input("user.firstName"),
                    "last_name" => $request->input("user.lastName"),
                    "email_address" => $request->input("user.emailAddress"),
                    "phone_country_code" => "+1",
                    "phone_number" => $request->input("user.phoneNumber"),
                    "user_settings" => [
                        "affiliateSettings" => [
                            "additionalComments" => $request->input("additionalComments"),
                        ]
                    ]
                ];
                $user = User::create($userData);

                $userCompanyData = [
                    "user_id" => $user->id,
                    "company_name" => $request->input("company.companyName"),
                    "company_address" => $request->input("company.companyAddress"),
                    "apartment_floor" => $request->input("company.apartmentFloor"),
                    "zip_code" => $request->input("company.zipCode"),
                    "city" => $request->input("company.city"),
                    "state" => $request->input("company.state"),
                ];
                UserCompany::create($userCompanyData);

                $userBusinessData = [
                    "user_id" => $user->id,
                    "business_email_address" => $request->input("business.emailAddress"),
                    "business_phone_number_country_code" => "+1",
                    "business_phone_number" => $request->input("business.phoneNumber"),
                ];
                UserBusiness::create($userBusinessData);

                // Commit To DB
                DB::commit();

                // Return Response
                return response()->json([
                    'message' => "Affiliate Registered Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Create Affiliate",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function registerSupplier(Request $request)
    {
        // Get Supplier Role Id
        $supplierRoleId = (Role::where("title", "Suppliers")->first())->id;

        // Validation Rules
        $validator = Validator::make($request->all(), [
            "user.firstName" => "required|string",
            "user.lastName" => "required|string",
            "user.phoneNumber" => "required|string",
            "user.emailAddress" => [
                "required",
                "email",
                Rule::unique('users', 'email_address')->where(function ($query) use ($supplierRoleId) {
                    return $query->where('role_id', $supplierRoleId);
                }),
            ],

            "company.companyName" => "required|string",
            "company.companyAddress" => "required|string",
            "company.apartmentFloor" => "nullable|string",
            "company.zipCode" => "required|string",
            "company.city" => "required|string",
            "company.state" => "required|string",

            "business.emailAddress" => "required|email",
            "business.phoneNumber" => "required|string",

            "services" => "required|array|min:1",
            "services.*" => "required|uuid",

            "additionalComments" => "nullable|string",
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
                    "role_id" => $supplierRoleId,
                    "first_name" => $request->input("user.firstName"),
                    "last_name" => $request->input("user.lastName"),
                    "email_address" => $request->input("user.emailAddress"),
                    "phone_country_code" => "+1",
                    "phone_number" => $request->input("user.phoneNumber"),
                    "user_settings" => [
                        "supplierSettings" => [
                            "additionalComments" => $request->input("additionalComments"),
                        ]
                    ]
                ];
                $user = User::create($userData);

                $user->services()->sync($request->input("services"));

                $userCompanyData = [
                    "user_id" => $user->id,
                    "company_name" => $request->input("company.companyName"),
                    "company_address" => $request->input("company.companyAddress"),
                    "apartment_floor" => $request->input("company.apartmentFloor"),
                    "zip_code" => $request->input("company.zipCode"),
                    "city" => $request->input("company.city"),
                    "state" => $request->input("company.state"),
                ];
                UserCompany::create($userCompanyData);

                $userBusinessData = [
                    "user_id" => $user->id,
                    "business_email_address" => $request->input("business.emailAddress"),
                    "business_phone_number_country_code" => "+1",
                    "business_phone_number" => $request->input("business.phoneNumber"),
                ];
                UserBusiness::create($userBusinessData);

                // Commit To DB
                DB::commit();

                // Return Response
                return response()->json([
                    'message' => "Supplier Registered Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Create Supplier",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function registerRealEstateProfessional(Request $request)
    {
        // Get Real Estate Professional Role Id
        $realEstateProfessionalRoleId = (Role::where("title", "Real Estate Professionals")->first())->id;

        // Manipulate Data
        if ($request->exists('isNationwide') && $request->input('isNationwide') === "true") {
            $request->merge([
                "isNationwide" => true,
            ]);
        } else {
            $request->merge([
                "isNationwide" => false,
            ]);
        }

        // Validation Rules
        $validator = Validator::make($request->all(), [
            "user.firstName" => "required|string",
            "user.lastName" => "required|string",
            "user.phoneNumber" => "required|string",
            "user.emailAddress" => [
                "required",
                "email",
                Rule::unique('users', 'email_address')->where(function ($query) use ($realEstateProfessionalRoleId) {
                    return $query->where('role_id', $realEstateProfessionalRoleId);
                }),
            ],

            "company.companyName" => "required|string",
            "company.companyAddress" => "required|string",
            "company.apartmentFloor" => "nullable|string",
            "company.zipCode" => "required|string",
            "company.city" => "required|string",
            "company.state" => "required|string",

            "business.emailAddress" => "required|email",
            "business.phoneNumber" => "required|string",

            "states" => "required_without:isNationwide|array|min:1",
            "states.*" => "required|uuid",
            "isNationwide" => "required_without:states|boolean",

            "licensedTechNumber" => "required|string",

            "additionalComments" => "nullable|string",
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
                    "role_id" => $realEstateProfessionalRoleId,
                    "first_name" => $request->input("user.firstName"),
                    "last_name" => $request->input("user.lastName"),
                    "email_address" => $request->input("user.emailAddress"),
                    "phone_country_code" => "+1",
                    "phone_number" => $request->input("user.phoneNumber"),
                    "user_settings" => [
                        "realEstateProfessionalSettings" => [
                            "additionalComments" => $request->input("additionalComments"),
                            "licensedTechNumber" => $request->input("licensedTechNumber"),
                            "isNationwide" => $request->input("isNationwide", false),
                        ]
                    ]
                ];
                $user = User::create($userData);

                $user->states()->sync($request->input("states"));

                $userCompanyData = [
                    "user_id" => $user->id,
                    "company_name" => $request->input("company.companyName"),
                    "company_address" => $request->input("company.companyAddress"),
                    "apartment_floor" => $request->input("company.apartmentFloor"),
                    "zip_code" => $request->input("company.zipCode"),
                    "city" => $request->input("company.city"),
                    "state" => $request->input("company.state"),
                ];
                UserCompany::create($userCompanyData);

                $userBusinessData = [
                    "user_id" => $user->id,
                    "business_email_address" => $request->input("business.emailAddress"),
                    "business_phone_number_country_code" => "+1",
                    "business_phone_number" => $request->input("business.phoneNumber"),
                ];
                UserBusiness::create($userBusinessData);

                // Commit To DB
                DB::commit();

                // Return Response
                return response()->json([
                    'message' => "Real Estate Professional Registered Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Create Real Estate Professional",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function registerTitleAgency(Request $request)
    {
        // Get Title Agency Role Id
        $titleAgencyRoleId = (Role::where("title", "Title Agencies")->first())->id;

        // Manipulate Data
        if ($request->exists('isNationwide') && $request->input('isNationwide') === "true") {
            $request->merge([
                "isNationwide" => true,
            ]);
        } else {
            $request->merge([
                "isNationwide" => false,
            ]);
        }

        // Validation Rules
        $validator = Validator::make($request->all(), [
            "user.firstName" => "required|string",
            "user.lastName" => "required|string",
            "user.phoneNumber" => "required|string",
            "user.emailAddress" => [
                "required",
                "email",
                Rule::unique('users', 'email_address')->where(function ($query) use ($titleAgencyRoleId) {
                    return $query->where('role_id', $titleAgencyRoleId);
                }),
            ],

            "company.companyName" => "required|string",
            "company.companyAddress" => "required|string",
            "company.apartmentFloor" => "nullable|string",
            "company.zipCode" => "required|string",
            "company.city" => "required|string",
            "company.state" => "required|string",

            "business.emailAddress" => "required|email",
            "business.phoneNumber" => "required|string",

            "states" => "required_without:isNationwide|array|min:1",
            "states.*" => "required|uuid",
            "isNationwide" => "required_without:states|boolean",

            "agentNumber" => "required|string",

            "additionalComments" => "nullable|string",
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
                    "role_id" => $titleAgencyRoleId,
                    "first_name" => $request->input("user.firstName"),
                    "last_name" => $request->input("user.lastName"),
                    "email_address" => $request->input("user.emailAddress"),
                    "phone_country_code" => "+1",
                    "phone_number" => $request->input("user.phoneNumber"),
                    "user_settings" => [
                        "titleAgencySettings" => [
                            "additionalComments" => $request->input("additionalComments"),
                            "agentNumber" => $request->input("agentNumber"),
                            "isNationwide" => $request->input("isNationwide", false),
                        ]
                    ]
                ];
                $user = User::create($userData);

                $user->states()->sync($request->input("states"));

                $userCompanyData = [
                    "user_id" => $user->id,
                    "company_name" => $request->input("company.companyName"),
                    "company_address" => $request->input("company.companyAddress"),
                    "apartment_floor" => $request->input("company.apartmentFloor"),
                    "zip_code" => $request->input("company.zipCode"),
                    "city" => $request->input("company.city"),
                    "state" => $request->input("company.state"),
                ];
                UserCompany::create($userCompanyData);

                $userBusinessData = [
                    "user_id" => $user->id,
                    "business_email_address" => $request->input("business.emailAddress"),
                    "business_phone_number_country_code" => "+1",
                    "business_phone_number" => $request->input("business.phoneNumber"),
                ];
                UserBusiness::create($userBusinessData);

                // Commit To DB
                DB::commit();

                // Return Response
                return response()->json([
                    'message' => "Title Agency Registered Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Create Title Agency",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function registerCertifiedServiceProvider(Request $request)
    {
        // Get Certified Service Provider Role Id
        $certifiedServiceProviderRoleId = (Role::where("title", "Service Providers")->first())->id;

        // Manipulate Data
        if ($request->exists('isNationwide') && $request->input('isNationwide') === "true") {
            $request->merge([
                "isNationwide" => true,
            ]);
        } else {
            $request->merge([
                "isNationwide" => false,
            ]);
        }

        if ($request->exists('diagnostic.isLaborCostFactored') && $request->input('diagnostic.isLaborCostFactored') === "true") {
            $request->merge([
                "diagnostic" => [
                    "serviceFee" => $request->input('diagnostic.serviceFee'),
                    "isLaborCostFactored" => true,
                ]
            ]);
        } else {
            $request->merge([
                "diagnostic" => [
                    "serviceFee" => $request->input('diagnostic.serviceFee'),
                    "isLaborCostFactored" => false,
                ]
            ]);
        }

        // Validation Rules
        $validator = Validator::make($request->all(), [
            "user.firstName" => "required|string",
            "user.lastName" => "required|string",
            "user.phoneNumber" => "required|string",
            "user.emailAddress" => [
                "required",
                "email",
                Rule::unique('users', 'email_address')->where(function ($query) use ($certifiedServiceProviderRoleId) {
                    return $query->where('role_id', $certifiedServiceProviderRoleId);
                }),
            ],

            "company.companyName" => "required|string",
            "company.companyAddress" => "required|string",
            "company.apartmentFloor" => "nullable|string",
            "company.zipCode" => "required|string",
            "company.city" => "required|string",
            "company.state" => "required|string",

            "business.emailAddress" => "required|email",
            "business.phoneNumber" => "required|string",

            "licensedTechnicianNumber" => "required|string",

            "states" => "required_without:isNationwide|array|min:1",
            "states.*" => "required|uuid",
            "isNationwide" => "required_without:states|boolean",

            "contractor.licenseNumber" => "required|string|unique:user_contractors,contractor_license_number",
            "contractor.license" => "nullable|mimes:pdf|max:8192",
            "contractor.nameOfInsurer" => "required|string",
            "contractor.insurerPolicyNumber" => "required|string|unique:user_contractors,insurer_policy_number",
            "contractor.insurerPolicy" => "nullable|mimes:pdf|max:8192",

            "diagnostic.serviceFee" => "required|numeric|min:0",
            "diagnostic.isLaborCostFactored" => "required|boolean",

            "additionalComments" => "nullable|string",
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
                    "role_id" => $certifiedServiceProviderRoleId,
                    "first_name" => $request->input("user.firstName"),
                    "last_name" => $request->input("user.lastName"),
                    "email_address" => $request->input("user.emailAddress"),
                    "phone_country_code" => "+1",
                    "phone_number" => $request->input("user.phoneNumber"),
                    "user_settings" => [
                        "certifiedServiceProviderSettings" => [
                            "additionalComments" => $request->input("additionalComments"),
                            "licensedTechnicianNumber" => $request->input("licensedTechnicianNumber"),
                            "isNationwide" => $request->input("isNationwide", false),
                            "diagnostic" => [
                                "serviceFee" => $request->input("diagnostic.serviceFee"),
                                "isLaborCostFactored" => $request->input("diagnostic.isLaborCostFactored"),
                            ]
                        ]
                    ]
                ];
                $user = User::create($userData);

                $user->states()->sync($request->input("states"));

                $userCompanyData = [
                    "user_id" => $user->id,
                    "company_name" => $request->input("company.companyName"),
                    "company_address" => $request->input("company.companyAddress"),
                    "apartment_floor" => $request->input("company.apartmentFloor"),
                    "zip_code" => $request->input("company.zipCode"),
                    "city" => $request->input("company.city"),
                    "state" => $request->input("company.state"),
                ];
                UserCompany::create($userCompanyData);

                $userBusinessData = [
                    "user_id" => $user->id,
                    "business_email_address" => $request->input("business.emailAddress"),
                    "business_phone_number_country_code" => "+1",
                    "business_phone_number" => $request->input("business.phoneNumber"),
                ];
                UserBusiness::create($userBusinessData);

                // File Uploading Section For Contractor
                $licenseFile = $insuranceFile = null;

                if ($request->exists('contractor.license') && $request->file('contractor.license')) {
                    $licenseFile = Storage::disk('s3')->put("user-data/{$user->id}", $request->file('contractor.license'), 'public');
                }

                if ($request->exists('insurerPolicy') && $request->file('insurerPolicy')) {
                    $licenseFile = Storage::disk('s3')->put("user-data/{$user->id}", $request->file('insurerPolicy'), 'public');
                }

                $userContractorData = [
                    "user_id" => $user->id,
                    "contractor_license_number" => $request->input("contractor.licenseNumber"),
                    "contractor_license" => $licenseFile,
                    "name_of_insurer" => $request->input("contractor.nameOfInsurer"),
                    "insurer_policy_number" => $request->input("contractor.insurerPolicyNumber"),
                    "insurer_policy" => $insuranceFile,
                ];
                UserContractor::create($userContractorData);

                // Commit To DB
                DB::commit();

                // Return Response
                return response()->json([
                    'message' => "Certified Service Provider Registered Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Create Certified Service Provider",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }
}
