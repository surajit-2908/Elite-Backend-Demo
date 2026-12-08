<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

trait AuthorizeNet
{
    public $merchantAuthentication;

    // Create a merchantAuthenticationType object with authentication details
    // https://developer.authorize.net/hello_world/sandbox.html -- signup to authorize.net
    // https://sandbox.authorize.net/ -- login to authorize.net to get authentication details
    public function __construct()
    {
        $this->merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $this->merchantAuthentication->setName(env('ANET_API_LOGIN_ID'));
        $this->merchantAuthentication->setTransactionKey(env('ANET_TRANSACTION_KEY'));
    }


    // create authorize.net customer profile & customer payment profile
    // cardDetails = ['card_number', 'expiry_year', 'expiry_month', 'code']
    // billingAddress = ['first_name', 'last_name', 'company', 'address', 'city', 'state', 'zipcode', 'country', 'phone']
    public function createAuthorizeNetProfile($email, $cardDetails = [], $billingAddress = [])
    {
        try {
            // get merchantAuthenticationType object for authentication
            $merchantAuthentication = $this->merchantAuthentication;

            //extracting billing address & card detail arrays
            extract($cardDetails, EXTR_OVERWRITE);
            extract($billingAddress, EXTR_OVERWRITE);

            // set expiry_date from cardDetails array
            $expiry_date = $expiry_year . "-" . $expiry_month;

            // manually given values
            $customerType = 'individual';
            $profileDescription = "Customer Profile Description";
            $merchantCustomerId = "M_" . time(); // Set the CustomerId
            $refId = 'ref' . time(); // Set the transaction's refId

            // Set credit card information for payment profile
            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($card_number);
            $creditCard->setExpirationDate($expiry_date);
            $creditCard->setCardCode($code);
            $paymentCreditCard = new AnetAPI\PaymentType();
            $paymentCreditCard->setCreditCard($creditCard);

            // Create the Bill To info for new payment type
            $billTo = new AnetAPI\CustomerAddressType();
            $billTo->setFirstName($first_name);
            $billTo->setLastName($last_name);
            $billTo->setCompany($company);
            $billTo->setAddress($address);
            $billTo->setCity($city);
            $billTo->setState($state);
            $billTo->setZip($zipcode);
            $billTo->setCountry($country);
            $billTo->setPhoneNumber($phone);

            // Create a new CustomerPaymentProfile object
            $paymentProfile = new AnetAPI\CustomerPaymentProfileType();
            $paymentProfile->setCustomerType($customerType);
            $paymentProfile->setBillTo($billTo);
            $paymentProfile->setPayment($paymentCreditCard);
            $paymentProfiles[] = $paymentProfile;

            // Create a new CustomerProfileType and add the payment profile object
            $customerProfile = new AnetAPI\CustomerProfileType();
            $customerProfile->setDescription($profileDescription);
            $customerProfile->setMerchantCustomerId($merchantCustomerId);
            $customerProfile->setEmail($email);
            $customerProfile->setpaymentProfiles($paymentProfiles);

            // Assemble the complete transaction request
            $request = new AnetAPI\CreateCustomerProfileRequest();
            $request->setMerchantAuthentication($merchantAuthentication);
            $request->setRefId($refId);
            $request->setProfile($customerProfile);

            // Create the controller and get the response
            $controller = new AnetController\CreateCustomerProfileController($request);
            $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX); // use PRODUCTION for live

            if (($response !== null) && ($response->getMessages()->getResultCode() === "Ok")) {
                // return customer profile id
                return $response->getCustomerProfileId();
            } else {
                // If is error, return false
                return false;
            }
        } catch (\Exception $exception) {
            Log::error('createAuthorizeNetProfile', (array)$exception->getMessage());
            // If is error, return false
            return false;
        }
    }

    // get authorize.net customer payment profile
    // $username is customer profileId or email address
    public function getCustomerDetails($username)
    {
        try {
            // Create a merchantAuthenticationType object with authentication details
            $merchantAuthentication = $this->merchantAuthentication;

            // Assemble the complete transaction request
            $request = new AnetAPI\GetCustomerProfileRequest();
            $request->setMerchantAuthentication($merchantAuthentication);

            // get customer profile information by checking profileId or Email address
            if (filter_var($username, FILTER_VALIDATE_EMAIL))
                $request->setEmail($username);
            else
                $request->setCustomerProfileId($username);

            // Create the controller and get the response
            $controller = new AnetController\GetCustomerProfileController($request);
            $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX);

            if (($response !== null) && ($response->getMessages()->getResultCode() === "Ok")) {
                $profileSelected = $response->getProfile();
                $paymentProfilesSelected = $profileSelected->getPaymentProfiles();

                // return customer profile id
                if (count($paymentProfilesSelected))
                    return $paymentProfilesSelected[0]->getCustomerPaymentProfileId();
                else {
                    Log::error($profileSelected->getCustomerProfileId . " no payment method found.");
                    return false;
                }
            } else {
                // If response error, return false
                return false;
            }
        } catch (\Exception $exception) {
            Log::error('getCustomerDetails', (array)$exception->getMessage());
            // If is error, return false
            return false;
        }
    }


    // charge authorize.net customer profile
    public function chargeCustomerProfile($profileId, $paymentProfileId, $amount)
    {
        try {
            // Create a merchantAuthenticationType object with authentication details
            $merchantAuthentication = $this->merchantAuthentication;

            // Set the transaction's refId
            $refId = 'ref' . time();

            // set customer profile & payment profile
            $profileToCharge = new AnetAPI\CustomerProfilePaymentType();
            $profileToCharge->setCustomerProfileId($profileId);
            $paymentProfile = new AnetAPI\PaymentProfileType();
            $paymentProfile->setPaymentProfileId($paymentProfileId);
            $profileToCharge->setPaymentProfile($paymentProfile);

            // set transaction parameters
            $transactionRequestType = new AnetAPI\TransactionRequestType();
            $transactionRequestType->setTransactionType("authCaptureTransaction");
            $transactionRequestType->setAmount($amount);
            $transactionRequestType->setProfile($profileToCharge);

            // Assemble the complete transaction request
            $request = new AnetAPI\CreateTransactionRequest();
            $request->setMerchantAuthentication($merchantAuthentication);
            $request->setRefId($refId);
            $request->setTransactionRequest($transactionRequestType);

            // Create the controller and get the response
            $controller = new AnetController\CreateTransactionController($request);
            $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX);

            if ($response !== null && $response->getMessages()->getResultCode() === "Ok") {
                $tresponse = $response->getTransactionResponse();

                // checking if transaction response available
                if ($tresponse !== null && $tresponse->getMessages() !== null) {
                    return $tresponse->getTransId();
                } else {
                    // If transaction response error, return false
                    return false;
                }
            } else {
                // If response error, return false
                return false;
            }
        } catch (\Exception $exception) {
            Log::error('chargeCustomerProfile', (array)$exception->getMessage());
            // If is error, return false
            return false;
        }
    }
}
