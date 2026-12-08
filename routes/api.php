<?php

use App\Http\Controllers\Admin\APIKeyNameController;
use App\Http\Controllers\Admin\AuthorController as AdminAuthorController;
use App\Http\Controllers\Admin\BlacklistedIPController as AdminBlacklistedIPController;
use App\Http\Controllers\Admin\CommonController as AdminCommonController;
use App\Http\Controllers\Admin\CustomerAgreementController as AdminCustomerAgreementController;
use App\Http\Controllers\Admin\HomeOwnerArticleController as AdminHomeOwnerArticleController;
use App\Http\Controllers\Admin\HomeOwnerCategoryController as AdminHomeOwnerCategory;
use App\Http\Controllers\Admin\LeadPartnerController as AdminLeadPartnerController;
use App\Http\Controllers\Admin\LeadPostingFilterController as AdminLeadPostingFilterController;
use App\Http\Controllers\Admin\PageContentSettingController as AdminPageContentSettingController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\PlanCoveredItemController as AdminPlanCoveredItemController;
use App\Http\Controllers\Admin\PlanOptionalItemCategoryController as AdminPlanOptionalItemCategoryController;
use App\Http\Controllers\Admin\PlanPriceController as AdminPlanPriceController;
use App\Http\Controllers\Admin\PlanPropertySizeController as AdminPlanPropertySizeController;
use App\Http\Controllers\Admin\PlanPropertyTypeController as AdminPlanPropertyTypeController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\StateController as AdminStateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Web\CommonController;
use App\Http\Controllers\Web\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Common Routes
Route::prefix('common')->controller(CommonController::class)->group(function () {
    // Get All States
    Route::get('/get-all-states', "getAllStates");
    // Get State Article
    Route::get('/get-state-article/{state_id}', "getStateArticle");
    // Get Plan Covered Items
    Route::get('/get-plan-covered-items', "getPlanCoveredItems");
    // Get Plan Optional Item Categories
    Route::get('/get-plan-optional-item-categories', "getPlanOptionalItemCategories");
    // Get Latest Home Owner Articles
    Route::get('/get-latest-home-owner-articles/{home_owner_category_id?}', "getLatestHomeOwnerArticles");
    // Get Popular Home Owner Articles
    Route::get('/get-popular-home-owner-articles/{home_owner_category_id?}', "getPopularHomeOwnerArticles");
    // Get Home Owner Categories
    Route::get('/get-home-owner-categories', "getHomeOwnerCategories");
    // Get Home Owner Articles
    Route::get('/get-home-owner-articles/{home_owner_category_id?}', "getHomeOwnerArticles");
    // Get Home Owner Article
    Route::get('/get-home-owner-article/{home_owner_article_id}', "getHomeOwnerArticle");
    // Get All Services
    Route::get('/get-all-services', "getServices");
    // Get All Page Content Settings
    Route::get('/get-page-content-settings', "getPageContentSettings");
    // Post Lead API
    Route::post('/post-lead', "postLead");
    // Get Lead Partner Details
    Route::get('/get-lead-partner-details/{lead_partner_name}', "getLeadPartnerDetails");
    // Get Location Details By Zip Code
    Route::get('/get-location-details-by-zip-code/{zip_code}', "fetchLocationDetailsByZipCode");
});

// Auth Routes
Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', "login");
    // Registration Routes
    Route::controller(RegisterController::class)->group(function () {
        // Email Validation API
        Route::post('/check-email-address', 'checkEmailAddress');
        // Phone Number Validation API
        Route::post('/check-phone-number', 'checkPhoneNumber');
        // Register Affiliate Account
        Route::post('/register-affiliate', 'registerAffiliate');
        // Register Supplier Account
        Route::post('/register-supplier', 'registerSupplier');
        // Register Real State Professional Account
        Route::post('/register-real-estate-professional', 'registerRealEstateProfessional');
        // Register Title Agencies Account
        Route::post('/register-title-agency', 'registerTitleAgency');
        // Register Certified Service Provider
        Route::post('/register-certified-service-provider', 'registerCertifiedServiceProvider');
    });
    // Protected Auth Routes
    Route::middleware('auth:api')->group(function () {
        Route::get('/me', "me");
        Route::patch('/change-password', "changePassword");
        Route::delete('/logout', "logout");
    });
});

// Admin Routes
Route::prefix('admin')->middleware(['auth:api', 'Role:Administrator'])->group(function () {
    // Common Routes
    Route::prefix('common')->controller(AdminCommonController::class)->group(function () {
        Route::get('/get-partner-types', "getPartnerTypes");
    });
    // Author Routes
    Route::prefix('author')->controller(AdminAuthorController::class)->group(function () {
        // Get All Authors
        Route::get('/get-all-authors', "getAuthors");
        // Get A Author
        Route::get('/get-author/{author_id}', "getAuthor");
        // Create A Author
        Route::post('/create-author', "saveAuthor");
        // Update A Author
        Route::post('/update-author/{author_id}', "saveAuthor");
        // Delete A Author
        Route::delete('/delete-author/{author_id}', "deleteAuthor");
    });
    // State Routes
    Route::prefix('state')->controller(AdminStateController::class)->group(function () {
        Route::get('/get-all-states', "getStates");
        Route::get('/get-state/{state_id}', "getState");
        Route::post('/create-state', "saveState");
        Route::patch('/update-state/{state_id}', "saveState");
        Route::patch('/change-status/{state_id}', "changeStatus");
        Route::delete('/delete-state/{state_id}', "deleteState");
        Route::get('/get-article/{state_id}', "getArticle");
        Route::post('/save-article/{state_id}', "saveArticle");
    });
    // Lead Partner Routes
    Route::prefix('lead-partner')->controller(AdminLeadPartnerController::class)->group(function () {
        Route::get('/get-all-lead-partners', "getLeadPartners");
        Route::get('/get-lead-partner/{leadPartnerId}', "getLeadPartner");
        Route::post('/create-lead-partner', "saveLeadPartner");
        Route::patch('/update-lead-partner/{leadPartnerId}', "saveLeadPartner");
        Route::delete('/delete-lead-partner/{leadPartnerId}', "deleteLeadPartner");
    });
    // Plan Routes
    Route::prefix('plan')->group(function () {
        // Plan Optional Item Category Routes
        Route::prefix('optional-item-category')->controller(AdminPlanOptionalItemCategoryController::class)->group(function () {
            Route::get('/get-all-optional-item-categories', "getPlanOptionalItemCategories");
            Route::get('/get-optional-item-category/{plan_optional_item_category_id}', "getPlanOptionalItemCategory");
            Route::post('/create-optional-item-category', "savePlanOptionalItemCategory");
            Route::post('/update-optional-item-category/{plan_optional_item_category_id}', "savePlanOptionalItemCategory");
            Route::delete('/delete-optional-item-category/{plan_optional_item_category_id}', "deletePlanOptionalItemCategory");
            Route::patch('/assign-covered-items/{plan_optional_item_category_id}', "assignCoveredItems");
        });
        // Plan Covered Item Routes
        Route::prefix('covered-item')->controller(AdminPlanCoveredItemController::class)->group(function () {
            Route::get('/get-covered-items', "getPlanCoveredItems");
            Route::get('/get-covered-item/{plan_covered_item_id}', "getPlanCoveredItem");
            Route::post('/create-covered-item', "savePlanCoveredItem");
            Route::post('/update-covered-item/{plan_covered_item_id}', "savePlanCoveredItem");
            Route::delete('/delete-covered-item/{plan_covered_item_id}', "deletePlanCoveredItem");
        });
        // Plan Property Type Routes
        Route::prefix('property-type')->controller(AdminPlanPropertyTypeController::class)->group(function () {
            Route::get('/get-property-types', "getPlanPropertyTypes");
            Route::get('/get-property-type/{property_type_id}', "getPlanPropertyType");
            Route::post('/create-property-type', "savePlanPropertyType");
            Route::patch('/update-property-type/{property_type_id}', "savePlanPropertyType");
            Route::delete('/delete-property-type/{property_type_id}', "deletePlanPropertyType");
        });
        // Plan Property Size Routes
        Route::prefix('property-size')->controller(AdminPlanPropertySizeController::class)->group(function () {
            Route::get('/get-property-sizes', "getPlanPropertySizes");
            Route::get('/get-property-size/{plan_property_size_id}', "getPlanPropertySize");
            Route::post('/create-property-size', "savePlanPropertySize");
            Route::patch('/update-property-size/{plan_property_size_id}', "savePlanPropertySize");
            Route::delete('/delete-property-size/{plan_property_size_id}', "deletePlanPropertySize");
        });
        // Plan Price Routes
        Route::prefix('plan-price')->controller(AdminPlanPriceController::class)->group(function () {
            Route::get('/get-plan-prices', "getPlanPrices");
            Route::get('/get-plan-price/{plan_price_id}', "getPlanPrice");
            Route::post('/create-plan-price', "savePlanPrice");
            Route::patch('/update-plan-price/{plan_price_id}', "savePlanPrice");
            Route::delete('/delete-plan-price/{plan_price_id}', "deletePlanPrice");
        });
    });
    // Home Owner Routes
    Route::prefix('home-owner')->group(function () {
        // Home Owner Category Routes
        Route::prefix('category')->controller(AdminHomeOwnerCategory::class)->group(function () {
            Route::get('/get-all-home-owner-categories', "getHomeOwnerCategories");
            Route::get('/get-home-owner-category/{home_owner_category_id}', "getHomeOwnerCategory");
            Route::post('/create-home-owner-category', "saveHomeOwnerCategory");
            Route::post('/update-home-owner-category/{home_owner_category_id}', "saveHomeOwnerCategory");
            Route::delete('/delete-home-owner-category/{home_owner_category_id}', "deleteHomeOwnerCategory");
        });
        // Home Owner Article Routes
        Route::prefix('article')->controller(AdminHomeOwnerArticleController::class)->group(function () {
            Route::get('/get-all-home-owner-articles', "getHomeOwnerArticles");
            Route::get('/get-home-owner-article/{home_owner_article_id}', "getHomeOwnerArticle");
            Route::post('/create-home-owner-article', "saveHomeOwnerArticle");
            Route::post('/update-home-owner-article/{home_owner_article_id}', "saveHomeOwnerArticle");
            Route::delete('/delete-home-owner-article/{home_owner_article_id}', "deleteHomeOwnerArticle");
        });
    });
    // Service Routes
    Route::prefix('service')->controller(AdminServiceController::class)->group(function () {
        Route::get('/get-all-services', "getServices");
        Route::get('/get-service/{service_id}', "getService");
        Route::post('/create-service', "saveService");
        Route::patch('/update-service/{service_id}', "saveService");
        Route::patch('/change-status/{service_id}', "changeStatus");
        Route::delete('/delete-service/{service_id}', "deleteService");
    });
    // Partner Routes
    Route::prefix('partner')->controller(AdminPartnerController::class)->group(function () {
        // Change A Partner Status
        Route::patch('/change-partner-status', "changePartnerStatus");
        // Update A Partner Details
        Route::patch('/update-partner-details/{user_id}', "updatePartnerDetails");
        // Delete A Partner
        Route::delete('/delete-partner/{user_id}', "deletePartner");
        // Get All Suppliers
        Route::get('/get-suppliers', "getSuppliers");
        // Get All Affiliates
        Route::get('/get-affiliates', "getAffiliates");
        // Get All Real Estate Professionals
        Route::get('/get-real-estate-professionals', "getRealEstateProfessionals");
        // Get All Title Agencies
        Route::get('/get-title-agencies', "getTitleAgencies");
        // Get All Certified Service Providers
        Route::get('/get-service-providers', "getCertifiedServiceProviders");
    });
    // Settings Routes
    Route::prefix('settings')->group(function () {
        // Page Content Settings
        Route::prefix('page-content')->controller(AdminPageContentSettingController::class)->group(function () {
            // Get All Page Content Settings
            Route::get('/get-all-page-content-settings', "getPageContentSettings");
            // Save Home Banner Info
            Route::patch('/save-home-banner', "saveHomeBanner");
            // Save Offer Banner Info
            Route::patch('/save-offer-banner', "saveOfferBanner");
            // Save Estimate Banner Info
            Route::patch('/save-estimate-banner', "saveEstimateBanner");
            // Delete Page Content Settings
            Route::delete('/delete-page-content-settings/{page_content_setting_id}', "deletePageContentSetting");
        });
        // API Key Name Routes
        Route::prefix('api-key-name')->controller(APIKeyNameController::class)->group(function () {
            // Get All API Key Names
            Route::get('/get-all-api-key-names', "getAPIKeyNames");
            // Get A API Key Name
            Route::get('/get-api-key-name/{api_key_name_id}', "getAPIKeyName");
            // Create A API Key Name
            Route::post('/create-api-key-name', "saveAPIKeyName");
            // Update A API Key Name
            Route::patch('/update-api-key-name/{api_key_name_id}', "saveAPIKeyName");
            // Delete A API Key Name
            Route::delete('/delete-api-key-name/{api_key_name_id}', "deleteAPIKeyName");
        });
    });
    // Customer Agreement Routes
    Route::prefix('customer-agreement')->controller(AdminCustomerAgreementController::class)->group(function () {
        // Get Customer Agreements
        Route::get('/get-customer-agreements', "getAllCustomerAgreements");
        // Get Customer Agreement Versions
        Route::get('/get-customer-agreement-versions/{customer_agreement_number}', "getCustomerAgreementVersions");
        // Get Customer Agreement
        Route::get('/get-customer-agreement/{customer_agreement_id}', "getCustomerAgreement");
        // Create A Customer Agreement
        Route::post('/create-customer-agreement', "saveCustomerServiceAgreement");
        // Update A Customer Agreement
        Route::patch('/update-customer-agreement/{customer_agreement_id}', "saveCustomerServiceAgreement");
    });
    // Security Routes
    Route::prefix('security')->group(function () {
        // Blacklisted IP Routes
        Route::prefix('blacklisted-ip')->controller(AdminBlacklistedIPController::class)->group(function () {
            // Get All Black Listed IPs
            Route::get('/get-all-blacklisted-ips', "getAllBlackListedIPs");
            // Get Black Listed IP Details
            Route::get('/get-blacklisted-ip/{blacklisted_ip_id}', "getBlackListedIP");
            // Create Black Listed IP
            Route::post('/create-blacklisted-ip', "saveBlackListedIP");
            // Update Black Listed IP
            Route::patch('/update-blacklisted-ip/{blacklisted_ip_id}', "saveBlackListedIP");
            // Delete Black Listed IP
            Route::delete('/delete-blacklisted-ip/{blacklisted_ip_id}', "deleteBlackListedIP");
        });
        // Lead Posting Filter Routes
        Route::prefix('lead-posting-filter')->controller(AdminLeadPostingFilterController::class)->group(function () {
            // Get Blacklisted IP Usage
            Route::get('/get-blacklisted-ip-usage', "getBlacklistedIpUsage");
            // Get Email Address Usage
            Route::get('/get-email-address-usage', "getEmailAddressUsage");
            // Get Phone Number Usage
            Route::get('/get-phone-number-usage', "getPhoneNumberUsage");
            // Get All Lead Posting Requests
            Route::get('/get-all-lead-posting-requests', "getAllLeadPostingRequests");
            // Get All Lead Posting Requests
            Route::patch('/allow-lead-request/{lead_request_id}', "allowLeadRequest");
        });
    });
});
