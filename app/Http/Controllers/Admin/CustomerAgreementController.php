<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerAgreementListingResource;
use App\Http\Resources\CustomerAgreementResource;
use App\Http\Resources\CustomerAgreementVersionResource;
use App\Http\Resources\PlanOptionalItemCategoryResource;
use App\Models\CustomerAgreement;
use App\Models\CustomerAgreementUpcomingPayment;
use App\Models\PlanOptionalItemCategory;
use App\Models\PlanPropertySize;
use App\Models\PlanPropertyType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomerAgreementController extends Controller
{
    public function getAllCustomerAgreements(Request $request)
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
            // Fetch Data
            $customer_agreements = CustomerAgreement::select([
                "agreement_number",
            ])
                ->distinct('agreement_number')
                ->orderBy('agreement_number');

            // Check If Keywords Been Supplied
            if ($request->query('keywords')) {
                $customer_agreements = $customer_agreements->where('agreement_number', 'like', "%{$request->query('keywords')}%");
            }

            // Return Response
            return response()->json([
                "customerAgreements" => CustomerAgreementListingResource::collection($customer_agreements->paginate($request->query('size')))->resource,
            ], 200);
        }
    }

    public function getCustomerAgreementVersions($customer_agreement_number, Request $request)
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
            // Fetch Data
            $customer_agreement_versions = CustomerAgreement::select([
                "id",
                "agreement_number",
                'agreement_version',
                'first_name',
                'last_name',
                'agreement_start_date',
                'agreement_end_date',
                'total_amount',
                'created_at',
                'updated_at',
            ])
                ->where('agreement_number', $customer_agreement_number)
                ->orderBy('agreement_version');

            if ($customer_agreement_versions->count() > 0) {
                // Check If Keywords Been Supplied
                if ($request->query('keywords')) {
                    $customer_agreement_versions = $customer_agreement_versions->where('agreement_version', 'like', "%{$request->query('keywords')}%");
                }
                // Return Response
                return response()->json([
                    "customerAgreements" => CustomerAgreementVersionResource::collection($customer_agreement_versions->paginate($request->query('size')))->resource,
                ], 200);
            } else {
                // Return 404
                return response()->json([
                    "message" => "No Customer Agreement Version Been Found Associated With This Customer Agreement Number {$customer_agreement_number}"
                ], 404);
            }
        }
    }

    public function getCustomerAgreement($customer_agreement_id)
    {
        $customer_agreement = CustomerAgreement::find($customer_agreement_id);
        if ($customer_agreement) {
            return response()->json([
                "customerAgreement" => new CustomerAgreementResource($customer_agreement),
            ]);
        } else {
            return response()->json([
                "message" => "Customer Agreement Not Been Found",
            ], 404);
        }
    }

    public function saveCustomerServiceAgreement(Request $request, $customer_agreement_id = null)
    {
        if ($request->exists('propertyAddress')) {
            $request->merge([
                "propertyAddress" => json_encode($request->input('propertyAddress'))
            ]);
        } else {
            $request->merge([
                "propertyAddress" => null
            ]);
        }

        if ($request->exists('mailingAddress')) {
            $request->merge([
                "mailingAddress" => json_encode($request->input('mailingAddress'))
            ]);
        } else {
            $request->merge([
                "mailingAddress" => null
            ]);
        }

        $validator = Validator::make($request->all(), [
            "stateId" => "required|uuid",
            "stateCode" => "required|string",
            "agreementNumber" => "required|string",
            "agreementPurchaseDate" => "required|date_format:Y-m-d",
            "firstName" => "required|string",
            "lastName" => "required|string",
            "phoneNumber" => "required|string",
            "emailAddress" => "required|email",
            "propertyAddress" => "required|json",
            "planPropertyTypeId" => "required|uuid",
            "planPropertySizeId" => "required|uuid",
            "mainPlanId" => "required|uuid",
            "mainPlanItems" => "required|array",
            "mainPlanItems.*" => "required|uuid",
            "optionalPlanId" => "nullable|uuid",
            "optionalPlanItems" => "required_with:optional_plan_id|array",
            "optionalPlanItems.*" => "required|uuid",
            "serviceFee" => "required|numeric|min:0",
            "coverageTerm" => "required|in:Monthly,1 Year,2 Years,3 Years,4 Years,5 Years",
            "freeMonth" => "nullable|in:1 Month,2 Months,3 Months,4 Months,5 Months,6 Months",
            "waitingPeriod" => "required|numeric|min:0",
            "mailingAddress" => "required|json",
            "agreementPrice" => "required|numeric|min:0",
            "surchargeAmount" => "required|numeric|min:0",
            "paymentType" => "required|in:Monthly,Full Payment,2 Payments,3 Payments,4 Payments,5 Payments,6 Payments",
            "downPaymentAmount" => "required_unless:coverageTerm,Monthly|numeric|min:0",
            "paymentMethod" => "required|in:credit-debit-card,escrow-invoice",
            "paymentInformation" => "nullable|string",
            "dayOfMonthlyPayment" => "nullable|numeric|min:1|max:30",
            "escrowDueDate" => "nullable|date_format:Y-m-d",
            "upcomingPayments" => "nullable|array",
            "upcomingPayments.*.amountPaid" => "required|numeric|min:0",
            "upcomingPayments.*.paymentMethod" => "required|in:credit-debit-card,escrow-invoice",
            "upcomingPayments.*.dueDate" => "required|date_format:Y-m-d",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Define Variables
            $agreement_version = 1;
            $upcoming_payments = [];
            $isUpdate = false;

            // Version Number Define
            if ($customer_agreement_id) {
                $customer_agreement = CustomerAgreement::find($customer_agreement_id);
                $customer_agreement_count = CustomerAgreement::where('agreement_number', $customer_agreement->agreement_number)->count();
                if ($customer_agreement) {
                    $request->merge([
                        'agreementNumber' => $customer_agreement->agreement_number,
                    ]);
                    if (Carbon::now()->lt(Carbon::createFromFormat('Y-m-d', $customer_agreement->agreement_start_date))) {
                        $isUpdate = true;
                        $agreement_version = $customer_agreement_count;
                    } else {
                        $agreement_version = ++$customer_agreement_count;
                    }
                } else {
                    // Return 404
                    return response()->json([
                        'message' => "Customer Agreement Not Been Found",
                    ], 404);
                }
            } else {
                // Agreement Number Unique Check
                if (CustomerAgreement::where('agreement_number', $request->input('agreementNumber'))->first()) {
                    // Return 409
                    return response()->json([
                        'message' => "Customer Agreement Already Exist",
                    ], 409);
                }
            }

            // Plan Property Type And Plan Property Size Checking
            $plan_property_type = PlanPropertyType::find($request->input('planPropertyTypeId'));
            if (!$plan_property_type) {
                // Return 404
                return response()->json([
                    'message' => "Plan Property Type Not Been Found",
                ], 404);
            }

            $plan_property_size = PlanPropertySize::find($request->input('planPropertySizeId'));
            if (!$plan_property_size) {
                // Return 404
                return response()->json([
                    'message' => "Plan Property Size Not Been Found",
                ], 404);
            }

            // Main Plan And Optional Plan ID Checking
            $main_plan = PlanOptionalItemCategory::where('id', $request->input('mainPlanId'))->whereHas('coveredItems', function ($query) use ($request) {
                $query->whereIn('id', $request->input('mainPlanItems'));
            })->first();
            if (!$main_plan) {
                // Return 404
                return response()->json([
                    'message' => "Main Plan Or Assigned Covered Item For Main Plan Not Been Found",
                ], 404);
            }

            $optional_plan = null;
            if ($request->exists('optionalPlanId')) {
                $optional_plan = PlanOptionalItemCategory::where('id', $request->input('optionalPlanId'))->whereHas('coveredItems', function ($query) use ($request) {
                    $query->whereIn('id', $request->input('optionalPlanItems'));
                })->first();
                if (!$optional_plan) {
                    // Return 404
                    return response()->json([
                        'message' => "Optional Plan Or Assigned Covered Item For Main Plan Not Been Found",
                    ], 404);
                }
            }

            // Agreement Start Date End Date Calculation
            $agreement_start_date = Carbon::createFromFormat('Y-m-d', $request->input('agreementPurchaseDate'))->addDays($request->input('agreementPurchaseDate'));
            $agreement_end_date = null;

            // Total Cost Calculation
            $total_amount = $request->input('agreementPrice') + $request->input('surchargeAmount');
            $down_payment_amount = $request->input('downPaymentAmount', 0);

            // Coverage Term Checking
            if ($request->input('coverageTerm') === "Monthly") {
                // Free Month Checking
                if ($request->exists('freeMonth')) {
                    // Return 400
                    return response()->json([
                        'message' => "Free Months Can Not Be Present On Monthly Plan",
                    ], 400);
                }

                // Payment Type Checking
                if ($request->input('paymentType') !== "Monthly") {
                    // Return 400
                    return response()->json([
                        'message' => "Payment Method Must Be Monthly For Monthly Subscription",
                    ], 400);
                }

                // Escrow Invoice Checking
                if ($request->exists('escrowDueDate')) {
                    // Return 400
                    return response()->json([
                        'message' => "Escrow Invoice Only Available For Annual Payment",
                    ], 400);
                }

                // Escrow Invoice Checking
                if ($request->input('paymentMethod') === "escrow-invoice") {
                    // Return 400
                    return response()->json([
                        'message' => "Escrow Invoice Only Available For Annual Payment",
                    ], 400);
                }

                // Upcoming Payment Checking
                if ($request->exists('upcomingPayments')) {
                    // Return 400
                    return response()->json([
                        'message' => "No Need To Specify Upcoming Payment Amounts For Monthly Payment",
                    ], 400);
                }

                // Down-Payment Calculation
                $down_payment_amount = $total_amount / 12;
            } else {
                // End Agreement Date Calculation As Per Coverage Term
                switch ($request->input('coverageTerm')) {
                    case '1 Year':
                        $agreement_end_date = $agreement_start_date->addYear();
                        break;
                    case '2 Years':
                        $agreement_end_date = $agreement_start_date->addYears(2);
                        break;
                    case '3 Years':
                        $agreement_end_date = $agreement_start_date->addYears(3);
                        break;
                    case '4 Years':
                        $agreement_end_date = $agreement_start_date->addYears(4);
                        break;
                    case '5 Years':
                        $agreement_end_date = $agreement_start_date->addYears(5);
                        break;
                }

                // End Agreement Date Calculation As Per Free Months
                switch ($request->input('freeMonth')) {
                    case '1 Month':
                        $agreement_end_date = $agreement_start_date->addMonth();
                        break;
                    case '2 Months':
                        $agreement_end_date = $agreement_start_date->addMonths(2);
                        break;
                    case '3 Months':
                        $agreement_end_date = $agreement_start_date->addMonths(3);
                        break;
                    case '4 Months':
                        $agreement_end_date = $agreement_start_date->addMonths(4);
                        break;
                    case '5 Months':
                        $agreement_end_date = $agreement_start_date->addMonths(5);
                        break;
                    case '6 Months':
                        $agreement_end_date = $agreement_start_date->addMonths(6);
                        break;
                }

                // Day Of Monthly Payment Check
                if ($request->exists('dayOfMonthlyPayment')) {
                    // Return 400
                    return response()->json([
                        'message' => "Date Of Monthly Payment Must Not Be Specified For Annual Agreement",
                    ], 400);
                }

                // Payment Type Checking
                if ($request->input('paymentType') === "Monthly") {
                    // Return 400
                    return response()->json([
                        'message' => "Payment Method Must Not Be Monthly For Annual Subscription",
                    ], 400);
                } else if ($request->input('paymentType') !== "Full Payment") {
                    // Upcoming Payment Checking
                    if (!$request->exists('upcomingPayments')) {
                        // Return 400
                        return response()->json([
                            'message' => "Specify Upcoming Payments For EMI Transactions",
                        ], 400);
                    }
                } else {
                    // Upcoming Payment Checking
                    if ($request->exists('upcomingPayments')) {
                        // Return 400
                        return response()->json([
                            'message' => "Do Not Specify Upcoming Payments For Full Payments",
                        ], 400);
                    }
                    // Down-Payment Calculation
                    $down_payment_amount = $total_amount;
                }

                // Down Payment Amount Checking
                if ($request->input('paymentType') !== "Full Payment" && !$request->exists('upcomingPayments')) {
                    // Return 400
                    return response()->json([
                        'message' => "Please Specify Upcoming Payments For Annual EMI Payment",
                    ], 400);
                }

                // Day Of Monthly Payment Check
                if ($request->exists('dayOfMonthlyPayment')) {
                    // Return 400
                    return response()->json([
                        'message' => "Date Of Monthly Payment Must Not Be Specified For Annual Plan",
                    ], 400);
                }

                // Down-Payment Calculation
                $down_payment_amount = $request->input('downPaymentAmount', 0);

                // Escrow Invoice Checking
                if ($request->input('paymentMethod') === "escrow-invoice" && !$request->exists('escrowDueDate')) {
                    // Return 400
                    return response()->json([
                        'message' => "Escrow Invoice Requires Escrow Due Date",
                    ], 400);
                }
            }

            // Calculate Main Remaining Amount
            $remaining_main_amount = $total_amount - $down_payment_amount;

            // Upcoming Payment Calculation
            if ($request->exists('upcomingPayments')) {
                $remaining_sub_amount = $remaining_main_amount;
                foreach ($request->input('upcomingPayments') as $key => $value) {
                    $amountPaid = 0;
                    if ($remaining_sub_amount > 0) {
                        if ($value["amountPaid"] <= $remaining_sub_amount) {
                            $amountPaid = $value["amountPaid"];
                        } else {
                            $amountPaid = $remaining_sub_amount;
                        }
                    }
                    $upcoming_payments[] = [
                        "installment_number" => ++$key,
                        "amount_paid" => $amountPaid,
                        "remaining_amount" => ($remaining_sub_amount -= $value["amountPaid"]),
                        "payment_method" => $value["paymentMethod"],
                        "due_date" => $value["dueDate"],
                    ];
                }
                if ($remaining_sub_amount > 0) {
                    // Return 400
                    return response()->json([
                        'message' => "Need To Pay Full In Last Installment",
                    ], 400);
                }
            }

            // Insert Or Update Data As Per Requirement
            DB::beginTransaction();
            try {
                $customer_agreement = null;
                // Check To Update Or Create Agreement
                if ($isUpdate) {
                    $customer_agreement = CustomerAgreement::find($customer_agreement_id);
                } else {
                    $customer_agreement = new CustomerAgreement();
                }

                // Manipulate Data
                $customer_agreement->state_id = $request->input('stateId');
                $customer_agreement->state_code = $request->input('stateCode');
                $customer_agreement->agreement_number = $request->input('agreementNumber');
                $customer_agreement->agreement_version = $agreement_version;
                $customer_agreement->agreement_purchase_date = $request->input('agreementPurchaseDate');
                $customer_agreement->first_name = $request->input('firstName');
                $customer_agreement->last_name = $request->input('lastName');
                $customer_agreement->phone_number = $request->input('phoneNumber');
                $customer_agreement->email_address = $request->input('emailAddress');
                $customer_agreement->property_address = $request->input('propertyAddress');
                $customer_agreement->plan_property_type_id = $request->input('planPropertyTypeId');
                $customer_agreement->plan_property_type_name = $plan_property_type->title;
                $customer_agreement->plan_property_size_id = $request->input('planPropertySizeId');
                $customer_agreement->plan_property_size_name = $plan_property_size->title;
                $customer_agreement->main_plan_id = $request->input('mainPlanId');
                $customer_agreement->main_plan_details = json_encode(new PlanOptionalItemCategoryResource($main_plan), JSON_THROW_ON_ERROR);
                $customer_agreement->optional_plan_id = $request->input('optionalPlanId');
                $customer_agreement->optional_plan_details = $optional_plan ? json_encode(new PlanOptionalItemCategoryResource($optional_plan), JSON_THROW_ON_ERROR) : null;
                $customer_agreement->service_fee = $request->input('serviceFee');
                $customer_agreement->coverage_term = $request->input('coverageTerm');
                $customer_agreement->free_month = $request->input('freeMonth', null);
                $customer_agreement->waiting_period = $request->input('waitingPeriod', 0);
                $customer_agreement->agreement_start_date = $agreement_start_date;
                $customer_agreement->agreement_end_date = $agreement_end_date;
                $customer_agreement->mailing_address = $request->input('mailingAddress');
                $customer_agreement->agreement_price = $request->input('agreementPrice');
                $customer_agreement->surcharge_amount = $request->input('surchargeAmount');
                $customer_agreement->optional_plan_id = $request->input('optionalPlanId');
                $customer_agreement->total_amount = $total_amount;
                $customer_agreement->payment_type = $request->input('paymentType');
                $customer_agreement->down_payment_amount = $down_payment_amount;
                $customer_agreement->remaining_amount = $remaining_main_amount;
                $customer_agreement->payment_method = $request->input('paymentMethod');
                $customer_agreement->payment_information = $request->input('paymentInformation');
                $customer_agreement->day_of_monthly_payment = $request->input('dayOfMonthlyPayment');
                $customer_agreement->escrow_due_date = $request->input('escrowDueDate');
                $customer_agreement->save();

                if (count($upcoming_payments) > 0) {
                    CustomerAgreementUpcomingPayment::where('customer_agreement_id', $customer_agreement->id)->delete();
                    foreach ($upcoming_payments as $upcoming_payment) {
                        $upcoming_payment["customer_agreement_id"] = $customer_agreement->id;
                        CustomerAgreementUpcomingPayment::create($upcoming_payment);
                    }
                }

                // Commit To DB
                DB::commit();

                // Return 200
                return response()->json([
                    'message' => "Customer Agreement Saved Successfully",
                ]);
            } catch (\Exception $exception) {
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Customer Agreement",
                    "errors" => $exception->getMessage()
                ], 500);
            }

        }
    }
}
