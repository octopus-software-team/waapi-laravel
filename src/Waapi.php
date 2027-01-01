<?php

namespace OctopusTeam\Waapi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Waapi
{
    protected string $url;
    protected string $appkey;
    protected string $authkey;
    protected ?string $defaultDeviceId;
    protected int $timeout;
    protected bool $verifySsl;

    /**
     * Waapi constructor.
     *
     * Initializes the client with credentials and configuration.
     */
    public function __construct()
    {
        $this->url = (string) config('waapi.app_url', config('waapi.base_url', 'https://waapi.octopusteam.net/api'));
        $this->appkey = (string) config('waapi.app_key', '');
        $this->authkey = (string) config('waapi.auth_key', '');
        $this->defaultDeviceId = config('waapi.device_id');
        $this->timeout = max(1, (int) config('waapi.timeout', 30));
        $this->verifySsl = (bool) config('waapi.verify_ssl', false);
    }

    /**
     * Return a cloned client configured for a specific tenant/account.
     */
    public function withCredentials(string $authKey, ?string $appKey = null, ?string $deviceId = null): self
    {
        $clone = clone $this;
        $clone->authkey = $authKey;
        if ($appKey !== null) {
            $clone->appkey = $appKey;
        }
        if ($deviceId !== null) {
            $clone->defaultDeviceId = $deviceId;
        }
        return $clone;
    }

    /**
     * Return a cloned client with a custom request timeout in seconds.
     */
    public function withTimeout(int $seconds): self
    {
        $clone = clone $this;
        $clone->timeout = max(1, $seconds);
        return $clone;
    }

    /**
     * Return a cloned client with explicit SSL verification setting.
     */
    public function withSslVerify(bool $verify = true): self
    {
        $clone = clone $this;
        $clone->verifySsl = $verify;
        return $clone;
    }

    /**
     * Normalize a phone number to digits only (international format without + or spaces).
     */
    public function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    /**
     * Resolve device ID using explicit value or configured default.
     */
    protected function resolveDeviceId(?string $deviceId = null): ?string
    {
        $resolved = $deviceId ?: $this->defaultDeviceId;
        return ($resolved !== null && trim((string) $resolved) !== '') ? trim((string) $resolved) : null;
    }

    /**
     * Build a pre-configured HTTP client instance.
     */
    protected function http(?bool $verify = null, array $headers = [])
    {
        $client = Http::timeout($this->timeout)
            ->withOptions(['verify' => $verify ?? $this->verifySsl]);

        if (!empty($headers)) {
            $client = $client->withHeaders($headers);
        }

        return $client;
    }

    /**
     * Get the base API URL (e.g. https://waapi.octopusteam.net/api).
     *
     * @return string
     */
    public function getBaseApiUrl(): string
    {
        $url = $this->url ?: 'https://waapi.octopusteam.net/api';
        $url = preg_replace('#/create-message/?$#', '', $url);
        return rtrim($url, '/');
    }

    /**
     * Get the endpoint URL for creating classic messages.
     *
     * @return string
     */
    public function getCreateMessageUrl(): string
    {
        if (str_ends_with(rtrim($this->url, '/'), '/create-message')) {
            return $this->url;
        }

        return $this->getBaseApiUrl() . '/create-message';
    }

    /**
     * Standardize HTTP response handling.
     *
     * @param \Illuminate\Http\Client\Response $httpResponse
     * @return array
     */
    protected function formatResponse($httpResponse): array
    {
        if ($httpResponse->successful()) {
            return [
                'success' => true,
                'status' => $httpResponse->status(),
                'data' => $httpResponse->json() ?? $httpResponse->body(),
            ];
        }

        return [
            'success' => false,
            'status' => $httpResponse->status(),
            'error' => $httpResponse->json() ?? $httpResponse->body(),
        ];
    }

    /**
     * Send a message with auto-device routing (LRU round-robin).
     *
     * The WAAPI service automatically routes the message through the least recently
     * used connected device to distribute load evenly. AuthKey is passed in header.
     *
     * @param string $to Recipient phone number (international format e.g. 2010xxxxxxxx)
     * @param string $message Message text
     * @param string $type Message type (text, media, template, etc.)
     * @param array $customData Custom tracking metadata (e.g. ['order_id' => '1001'])
     * @param bool $verify SSL verification
     * @return array
     */
    public function sendAutoDeviceMessage(string $to, string $message, string $type = 'text', array $customData = [], bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-message';

        $payload = [
            'to' => $to,
            'type' => $type,
            'message' => $message,
        ];

        if (!empty($customData)) {
            $payload['custom_data'] = $customData;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->post($url, $payload);

        return $this->formatResponse($response);
    }

    /**
     * Alias for sendAutoDeviceMessage.
     *
     * @param string $to
     * @param string $message
     * @param string $type
     * @param array $customData
     * @param bool $verify
     * @return array
     */
    public function autoDeviceSendMessage(string $to, string $message, string $type = 'text', array $customData = [], bool $verify = false): array
    {
        return $this->sendAutoDeviceMessage($to, $message, $type, $customData, $verify);
    }

    /**
     * Send a standard text message.
     *
     * @param string $phone Recipient phone number
     * @param string $message Text content
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendMessage(string $phone, string $message, bool $verify = false, bool $sandbox = false): array
    {
        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($this->getCreateMessageUrl(), [
                'appkey' => $this->appkey,
                'authkey' => $this->authkey,
                'to' => $phone,
                'type' => 'text',
                'message' => $message,
                'sandbox' => $sandbox,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Generate a numeric OTP.
     *
     * @param int $length
     * @return int
     */
    public function generateOtp(int $length = 6): int
    {
        $length = max(1, min($length, 15));
        $min = (int) (10 ** ($length - 1));
        $max = (int) ((10 ** $length) - 1);

        return random_int($min, $max);
    }

    /**
     * Send an OTP message.
     *
     * @param string $phone
     * @param string $otp
     * @param bool $verify
     * @param bool $sandbox
     * @param string $messageFormat
     * @return array
     */
    public function sendOtp(string $phone, string $otp, bool $verify = false, bool $sandbox = false, string $messageFormat = ":otp is your code. Don't share it."): array
    {
        $message = str_replace(':otp', $otp, $messageFormat);

        return $this->sendMessage($phone, $message, $verify, $sandbox);
    }

    /**
     * Send a media file (Image, PDF, Document, etc.).
     *
     * @param string $phone
     * @param string $message
     * @param string $fileUrl
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendMedia(string $phone, string $message, string $fileUrl, bool $verify = false, bool $sandbox = false): array
    {
        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($this->getCreateMessageUrl(), [
                'appkey' => $this->appkey,
                'authkey' => $this->authkey,
                'to' => $phone,
                'type' => 'media',
                'message' => $message,
                'file' => $fileUrl,
                'sandbox' => $sandbox,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Send a template message.
     *
     * @param string $phone
     * @param string $templateId
     * @param array $variables e.g. ['variables[1]' => 'Value'] or ['variables[{1}]' => 'Value']
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendTemplate(string $phone, string $templateId, array $variables = [], bool $verify = false, bool $sandbox = false): array
    {
        $data = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $phone,
            'type' => 'template',
            'template_id' => $templateId,
            'sandbox' => $sandbox,
        ];

        foreach ($variables as $key => $value) {
            $data[$key] = $value;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($this->getCreateMessageUrl(), $data);

        return $this->formatResponse($response);
    }

    /**
     * Send a sticker (WebP format).
     *
     * @param string $phone
     * @param string $stickerUrl
     * @param string|null $deviceId
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendSticker(string $phone, string $stickerUrl, ?string $deviceId = null, bool $verify = false, bool $sandbox = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-sticker';

        $data = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $phone,
            'url' => $stickerUrl,
            'sticker' => $stickerUrl,
            'sandbox' => $sandbox,
        ];

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $data['device_id'] = $targetDeviceId;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($url, $data);

        return $this->formatResponse($response);
    }

    /**
     * Send a voice note.
     *
     * @param string $phone
     * @param string $audioUrl
     * @param string|null $deviceId
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendVoice(string $phone, string $audioUrl, ?string $deviceId = null, bool $verify = false, bool $sandbox = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-voice';

        $data = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $phone,
            'url' => $audioUrl,
            'audio' => $audioUrl,
            'sandbox' => $sandbox,
        ];

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $data['device_id'] = $targetDeviceId;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($url, $data);

        return $this->formatResponse($response);
    }

    /**
     * Send a location pin.
     *
     * @param string $phone
     * @param string $latitude
     * @param string $longitude
     * @param string $name Location title/name
     * @param string|null $deviceId
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendLocation(string $phone, string $latitude, string $longitude, string $name = '', ?string $deviceId = null, bool $verify = false, bool $sandbox = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-location';

        $data = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $phone,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'sandbox' => $sandbox,
        ];

        if ($name !== '') {
            $data['name'] = $name;
        }

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $data['device_id'] = $targetDeviceId;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($url, $data);

        return $this->formatResponse($response);
    }

    /**
     * Send a contact vCard.
     *
     * @param string $phone Recipient phone
     * @param string $contactName
     * @param string $contactNumber
     * @param string $organization
     * @param string|null $deviceId
     * @param bool $verify
     * @param bool $sandbox
     * @return array
     */
    public function sendContact(string $phone, string $contactName, string $contactNumber, string $organization = '', ?string $deviceId = null, bool $verify = false, bool $sandbox = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-contact';

        $data = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $phone,
            'name' => $contactName,
            'phone' => $contactNumber,
            'contact[name]' => $contactName,
            'contact[number]' => $contactNumber,
            'contact[organization]' => $organization,
            'sandbox' => $sandbox,
        ];

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $data['device_id'] = $targetDeviceId;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->asForm()
            ->post($url, $data);

        return $this->formatResponse($response);
    }

    /**
     * Send a message to a tracked conversation inbox.
     *
     * @param string $to Recipient number
     * @param string $message
     * @param string $type Message type (text, media, template, sticker, voice, location, contact)
     * @param array $customData
     * @param string|null $deviceId
     * @param array $options Additional fields (url, template_id, latitude, longitude, contact)
     * @param bool $verify
     * @return array
     */
    public function sendConversationMessage(
        string $to,
        string $message = '',
        string $type = 'text',
        array $customData = [],
        ?string $deviceId = null,
        array $options = [],
        bool $verify = false
    ): array {
        $url = $this->getBaseApiUrl() . '/conversations/send-message';

        $payload = [
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
            'to' => $to,
            'type' => $type,
            'message' => $message,
        ];

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $payload['device_id'] = $targetDeviceId;
        }

        if (!empty($customData)) {
            $payload['custom_data'] = $customData;
        }

        foreach ($options as $k => $v) {
            $payload[$k] = $v;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->post($url, $payload);

        return $this->formatResponse($response);
    }

    /**
     * Get the groups associated with a device.
     *
     * @param string $deviceId Device UUID
     * @param bool $verify
     * @return array
     */
    public function getGroups(string $deviceId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/groups';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url, [
                'device_id' => $deviceId,
                'authkey' => $this->authkey,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Send a message to a WhatsApp group.
     *
     * @param string $deviceId Device UUID
     * @param string $groupId Group JID (e.g. 120363XXXXXXXX@g.us)
     * @param string $message Text message
     * @param bool $verify
     * @return array
     */
    public function sendGroupMessage(string $deviceId, string $groupId, string $message, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/groups/send-message';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->post($url, [
                'authkey' => $this->authkey,
                'device_id' => $deviceId,
                'group_id' => $groupId,
                'message' => $message,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Get device status (connected / disconnected).
     *
     * @param string $deviceId
     * @param bool $verify
     * @return array
     */
    public function getDeviceStatus(string $deviceId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/get-status';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post($url, [
                'device_id' => $deviceId,
                'authkey' => $this->authkey,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Get QR code for connecting a WhatsApp device.
     *
     * @param string $deviceId
     * @param bool $verify
     * @return array
     */
    public function getQrCode(string $deviceId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/get-qr';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url, [
                'device_id' => $deviceId,
                'authkey' => $this->authkey,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Check status of multiple messages in batch.
     *
     * @param array $messageIds
     * @param bool $verify
     * @return array
     */
    public function getMessagesStatus(array $messageIds, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/messages/status';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'X-Auth-Key' => $this->authkey,
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post($url, [
                'message_ids' => $messageIds,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Check status of a single message by ID.
     *
     * @param string|int $messageId
     * @param bool $verify
     * @return array
     */
    public function getMessageStatus($messageId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/messages/' . $messageId . '/status';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'X-Auth-Key' => $this->authkey,
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Check presence status of a contact (online/offline/typing).
     *
     * @param string $deviceId
     * @param string $phone
     * @param bool $verify
     * @return array
     */
    public function contactPresence(string $deviceId, string $phone, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/contact-presence';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post($url, [
                'device_id' => $deviceId,
                'phone' => $phone,
                'authkey' => $this->authkey,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Get all devices on the account.
     *
     * @param bool $verify
     * @return array
     */
    public function getDevices(bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/devices';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Create a new device.
     *
     * @param string $name
     * @param string $webhookUrl
     * @param bool $verify
     * @return array
     */
    public function createDevice(string $name, string $webhookUrl = '', bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/devices';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post($url, [
                'name' => $name,
                'webhook_url' => $webhookUrl,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Get a specific device by UUID.
     *
     * @param string $deviceId
     * @param bool $verify
     * @return array
     */
    public function getDevice(string $deviceId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/devices/' . $deviceId;

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Update a device name or its webhook URL.
     *
     * @param string $deviceId
     * @param string $name
     * @param string $webhookUrl
     * @param bool $verify
     * @return array
     */
    public function updateDevice(string $deviceId, string $name, string $webhookUrl = '', bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/devices/' . $deviceId;

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->put($url, [
                'name' => $name,
                'webhook_url' => $webhookUrl,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Delete a device.
     *
     * @param string $deviceId
     * @param bool $verify
     * @return array
     */
    public function deleteDevice(string $deviceId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/devices/' . $deviceId;

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->delete($url);

        return $this->formatResponse($response);
    }

    /**
     * Get all apps.
     *
     * @param bool $verify
     * @return array
     */
    public function getApps(bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/apps';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Create an app linked to a device.
     *
     * @param string $name
     * @param string $deviceId
     * @param string $website
     * @param bool $verify
     * @return array
     */
    public function createApp(string $name, string $deviceId, string $website = '', bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/apps';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->asForm()
            ->post($url, [
                'name' => $name,
                'device' => $deviceId,
                'website' => $website,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Get a specific app by UUID.
     *
     * @param string $appId
     * @param bool $verify
     * @return array
     */
    public function getApp(string $appId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/apps/' . $appId;

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Delete an app.
     *
     * @param string $appId
     * @param bool $verify
     * @return array
     */
    public function deleteApp(string $appId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/apps/' . $appId;

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->delete($url);

        return $this->formatResponse($response);
    }

    /**
     * Get current account webhook settings from WAAPI.
     *
     * @param bool $verify
     * @return array
     */
    public function getWebhookSettings(bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/webhook-settings';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url);

        return $this->formatResponse($response);
    }

    /**
     * Update account webhook settings on WAAPI.
     *
     * @param string $webhookUrl Destination URL where WAAPI will send webhooks
     * @param bool $verify
     * @return array
     */
    public function updateWebhookSettings(string $webhookUrl, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/webhook-settings';

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->post($url, [
                'webhook_url' => $webhookUrl,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Send an interactive WhatsApp Poll via /create-message.
     * Requires a WAAPI plan that supports webhooks (webhook_support).
     *
     * @param string $phone Recipient phone number (international format)
     * @param string $question Poll question text
     * @param array $options 2 to 12 unique option strings
     * @param int $selectableCount 1 for single choice (default), 0 for unlimited multi-choice
     * @param bool $verify SSL verification
     * @return array
     */
    public function sendPoll(string $phone, string $question, array $options, int $selectableCount = 1, bool $verify = false): array
    {
        $cleanQuestion = trim($question);
        $cleanOptions = array_values(array_unique(array_filter(
            array_map(fn ($opt) => trim((string) $opt), $options),
            fn ($opt) => $opt !== ''
        )));

        if ($cleanQuestion === '') {
            return [
                'success' => false,
                'status' => 422,
                'error' => ['error' => 'Poll question is required.'],
            ];
        }

        if (count($cleanOptions) < 2 || count($cleanOptions) > 12) {
            return [
                'success' => false,
                'status' => 422,
                'error' => ['error' => 'Poll options must contain between 2 and 12 unique items.'],
            ];
        }

        $safeCount = max(0, min($selectableCount, count($cleanOptions)));

        $response = $this->http($verify, ['Accept' => 'application/json'])
            ->post($this->getCreateMessageUrl(), [
                'appkey' => $this->appkey,
                'authkey' => $this->authkey,
                'to' => $this->normalizePhone($phone) ?: $phone,
                'type' => 'poll',
                'question' => $cleanQuestion,
                'options' => $cleanOptions,
                'selectable_count' => $safeCount,
            ]);

        return $this->formatResponse($response);
    }

    /**
     * Fetch aggregated vote statistics for a poll.
     * Requires a WAAPI plan that supports webhooks (webhook_support).
     *
     * @param int|string $pollId Poll ID returned by sendPoll()
     * @param bool $verify SSL verification
     * @return array
     */
    public function getPollResults(int|string $pollId, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/polls/' . $pollId . '/results';

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->get($url, [
            'authkey' => $this->authkey,
        ]);

        return $this->formatResponse($response);
    }

    /**
     * Watch a contact's online presence and receive webhook notifications when they come online.
     *
     * @param string $phone Contact phone number
     * @param string|null $deviceId Optional device UUID (defaults to WAAPI_DEVICE_ID)
     * @param array $customData Optional metadata echoed back to your webhook
     * @param bool $verify SSL verification
     * @return array
     */
    public function watchContactPresence(string $phone, ?string $deviceId = null, array $customData = [], bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/contact-presence/watch';

        $payload = [
            'authkey' => $this->authkey,
            'phone' => $this->normalizePhone($phone) ?: $phone,
        ];

        $targetDeviceId = $this->resolveDeviceId($deviceId);
        if ($targetDeviceId) {
            $payload['device_id'] = $targetDeviceId;
        }

        if (!empty($customData)) {
            $payload['custom_data'] = $customData;
        }

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->post($url, $payload);

        return $this->formatResponse($response);
    }

    /**
     * Trigger a test connected webhook ping to verify your webhook endpoint.
     *
     * @param bool $verify SSL verification
     * @return array
     */
    public function testConnectedWebhook(bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/test-connected-webhook';

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->post($url, [
            'authkey' => $this->authkey,
        ]);

        return $this->formatResponse($response);
    }

    /**
     * Fetch all user apps along with their linked devices.
     *
     * @param bool $verify SSL verification
     * @return array
     */
    public function getUserApps(bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/get-user-apps';

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->get($url, [
            'authkey' => $this->authkey,
        ]);

        return $this->formatResponse($response);
    }

    /**
     * Send a confirmation flow message.
     *
     * @param array $payload Flow payload expected by /send-confirmation-flow
     * @param bool $verify SSL verification
     * @return array
     */
    public function sendConfirmationFlow(array $payload, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/send-confirmation-flow';

        $body = array_merge([
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
        ], $payload);

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->post($url, $body);

        return $this->formatResponse($response);
    }

    /**
     * Query the status of a confirmation flow.
     *
     * @param array $payload Flow status query payload
     * @param bool $verify SSL verification
     * @return array
     */
    public function getFlowStatus(array $payload, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/flows/status';

        $body = array_merge([
            'appkey' => $this->appkey,
            'authkey' => $this->authkey,
        ], $payload);

        $response = $this->http($verify, [
            'authkey' => $this->authkey,
            'Accept' => 'application/json',
        ])->post($url, $body);

        return $this->formatResponse($response);
    }

    /**
     * Fetch profile pictures in batch for contacts or groups.
     *
     * @param array $phones Array of phone numbers or group JIDs
     * @param string|null $deviceId
     * @param bool $isGroup
     * @param bool $verify
     * @return array
     */
    public function getProfilePictures(array $phones, ?string $deviceId = null, bool $isGroup = false, bool $verify = false): array
    {
        $url = $this->getBaseApiUrl() . '/get-profile-pictures';

        $query = [
            'isGroup' => $isGroup ? 1 : 0,
        ];

        foreach (array_values($phones) as $index => $phone) {
            $query["phones[{$index}]"] = $phone;
        }

        $targetDeviceId = $deviceId ?: $this->defaultDeviceId;
        if ($targetDeviceId) {
            $query['device_id'] = $targetDeviceId;
        }

        $response = Http::withOptions(['verify' => $verify])
            ->withHeaders([
                'authkey' => $this->authkey,
                'Accept' => 'application/json',
            ])
            ->get($url, $query);

        return $this->formatResponse($response);
    }
}
