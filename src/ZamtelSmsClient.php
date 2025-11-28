<?php

namespace xililo\ZamtelSms;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Exception;

class ZamtelSmsClient
{
    private const BASE_URL = 'https://bulksms.zamtel.co.zm';
    private const API_VERSION = 'v2.1';

    private string $apiKey;
    private ?string $defaultSenderId;
    private Client $httpClient;

    public function __construct(string $apiKey, ?string $defaultSenderId = null, ?Client $httpClient = null)
    {
        $this->apiKey = $apiKey;
        $this->defaultSenderId = $defaultSenderId;
        $this->httpClient = $httpClient ?? new Client([
            'base_uri' => self::BASE_URL,
            'timeout' => 30,
            'verify' => true,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * Send SMS to one or multiple contacts
     *
     * @param string|array $contacts Single phone number or array of phone numbers
     * @param string $message The SMS message content
     * @param string|null $senderId Sender ID (uses default if not provided)
     * @return array Response from API
     * @throws Exception
     */
    public function sendSms($contacts, string $message, ?string $senderId = null): array
    {
        // Validate contacts
        if (empty($contacts)) {
            throw new Exception('Contacts cannot be empty');
        }

        // Convert single contact to array format
        if (is_string($contacts)) {
            $contacts = [$contacts];
        }

        // Validate message
        if (empty($message)) {
            throw new Exception('Message cannot be empty');
        }

        // Format contacts for API (expecting [260951234567] format)
        $contactsString = '[' . implode(',', $contacts) . ']';

        // Use provided sender ID or default
        $senderId = $senderId ?? $this->defaultSenderId;

        if (empty($senderId)) {
            throw new Exception('Sender ID is required');
        }

        // URL encode the message and contacts
        $encodedMessage = urlencode($message);
        $encodedContacts = urlencode($contactsString);

        // Build the URL path
        $path = sprintf(
            '/api/%s/action/send/api_key/%s/contacts/%s/senderId/%s/message/%s',
            self::API_VERSION,
            $this->apiKey,
            $encodedContacts,
            urlencode($senderId),
            $encodedMessage
        );

        return $this->makeRequest($path);
    }

    /**
     * Query SMS stock account balance
     *
     * @return array Response containing balance information
     * @throws Exception
     */
    public function getBalance(): array
    {
        // Note: The documentation doesn't provide the exact endpoint format
        // This is an educated guess based on the pattern
        $path = sprintf(
            '/api/%s/action/balance/api_key/%s',
            self::API_VERSION,
            $this->apiKey
        );

        return $this->makeRequest($path);
    }

    /**
     * Create a new sender ID
     *
     * @param string $senderId The sender ID to create
     * @return array Response from API
     * @throws Exception
     */
    public function createSenderId(string $senderId): array
    {
        if (empty($senderId)) {
            throw new Exception('Sender ID cannot be empty');
        }

        $path = sprintf(
            '/api/sms/createSenderID?key=%s&senderId=%s',
            $this->apiKey,
            urlencode($senderId)
        );

        return $this->makeRequest($path);
    }

    /**
     * Set default sender ID
     *
     * @param string $senderId
     * @return self
     */
    public function setDefaultSenderId(string $senderId): self
    {
        $this->defaultSenderId = $senderId;
        return $this;
    }

    /**
     * Get current default sender ID
     *
     * @return string|null
     */
    public function getDefaultSenderId(): ?string
    {
        return $this->defaultSenderId;
    }

    /**
     * Get the HTTP client instance
     *
     * @return Client
     */
    public function getHttpClient(): Client
    {
        return $this->httpClient;
    }

    /**
     * Make HTTP request to API using Guzzle
     *
     * @param string $path
     * @param string $method
     * @return array
     * @throws Exception
     */
    private function makeRequest(string $path, string $method = 'GET'): array
    {
        try {
            $response = $this->httpClient->request($method, $path);

            $statusCode = $response->getStatusCode();
            $body = (string) $response->getBody();

            // Try to decode JSON response
            $decoded = json_decode($body, true);

            return [
                'success' => $statusCode >= 200 && $statusCode < 300,
                'http_code' => $statusCode,
                'response' => $decoded ?? $body,
                'raw_response' => $body,
            ];
        } catch (GuzzleException $e) {
            throw new Exception('HTTP request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Validate Zambian phone number format
     *
     * @param string $phoneNumber
     * @return bool
     */
    public static function isValidZambianNumber(string $phoneNumber): bool
    {
        // Zambian numbers typically start with 260 (country code) followed by 9 digits
        // Example: 260951234567
        return preg_match('/^260\d{9}$/', $phoneNumber) === 1;
    }

    /**
     * Format phone number to Zambian format
     *
     * @param string $phoneNumber
     * @return string
     */
    public static function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove any spaces, dashes, or plus signs
        $cleaned = preg_replace('/[\s\-\+]/', '', $phoneNumber);

        // If it starts with 0, replace with 260
        if (strpos($cleaned, '0') === 0) {
            $cleaned = '260' . substr($cleaned, 1);
        }

        // If it doesn't start with 260, add it
        if (strpos($cleaned, '260') !== 0) {
            $cleaned = '260' . $cleaned;
        }

        return $cleaned;
    }
}