<?php

namespace App\Http\Controllers;

use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    private $httpClient;

    public function __construct()
    {
        // Initialize HTTP Client
        $this->httpClient = new \GuzzleHttp\Client();
    }

    /**
     * @throws GuzzleException
     * @throws \JsonException
     */
    protected function validateEmailAddress($emailAddress)
    {
        // Email Check Section
        $apiKey = env("QUICK_EMAIL_VERIFICATION_API_KEY");
        $apiUrl = "https://api.quickemailverification.com/v1/verify?email={$emailAddress}&apikey={$apiKey}";
        $email_check_api_response = $this->httpClient->get($apiUrl);
        return json_decode($email_check_api_response->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @throws GuzzleException
     * @throws \JsonException
     */
    protected function validatePhoneNumber($phoneNumber)
    {
        // Phone Number Check Section
        $response = new \stdClass();
        $apiKey = env("REAL_VALIDATION_API_KEY");
        $apiUrl = "https://api.realvalidation.com/rpvWebService/DNCPlus.php?output=json&token={$apiKey}&phone={$phoneNumber}";
        $apiResponse = $this->httpClient->get($apiUrl);
        $response->dndInformation = json_decode($apiResponse->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);

        // Add Additional Information Of Phone Number In Case Of A Connected Number
        $apiUrl = "https://api.realvalidation.com/rpvWebService/TurboV3.php?output=json&token={$apiKey}&phone={$phoneNumber}";
        $apiResponse = $this->httpClient->get($apiUrl);
        $response->carrierInformation = json_decode($apiResponse->getBody()->getContents(), false, 512, JSON_THROW_ON_ERROR);

        return $response;
    }
}
