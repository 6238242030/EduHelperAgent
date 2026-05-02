<?php

namespace App\LarAgent\Drivers;

use GuzzleHttp\Client as GuzzleClient;
use LarAgent\Core\DTO\DriverConfig;
use LarAgent\Drivers\OpenAi\BaseOpenAiDriver;
use OpenAI;

class OpenAiDriverWithSsl extends BaseOpenAiDriver
{
    protected mixed $client;

    public function __construct(DriverConfig|array $settings = [])
    {
        parent::__construct($settings);

        $config  = $this->getDriverConfig();
        $apiKey  = $config->apiKey;
        $apiUrl  = $config->apiUrl;

        if ($apiKey) {
            $guzzle = new GuzzleClient([
                'verify' => $this->resolveCaBundle(),
            ]);

            $factory = OpenAI::factory()
                ->withApiKey($apiKey)
                ->withHttpClient($guzzle);

            if ($apiUrl) {
                $factory = $factory->withBaseUri($apiUrl);
            }

            $this->client = $factory->make();
        } else {
            $this->client = null;
        }
    }

    private function resolveCaBundle(): string|bool
    {
        $candidates = [
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
            'C:\\personal\\php83\\cacert.pem',
            base_path('cacert.pem'),
        ];

        foreach ($candidates as $path) {
            if ($path && file_exists($path)) {
                return $path;
            }
        }

        return true;
    }
}
