<?php

namespace OctopusTeam\Waapi\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string getBaseApiUrl()
 * @method static string getCreateMessageUrl()
 * @method static \OctopusTeam\Waapi\Waapi withCredentials(string $authKey, ?string $appKey = null, ?string $deviceId = null)
 * @method static \OctopusTeam\Waapi\Waapi withTimeout(int $seconds)
 * @method static \OctopusTeam\Waapi\Waapi withSslVerify(bool $verify = true)
 * @method static string normalizePhone(string $phone)
 * @method static array sendAutoDeviceMessage(string $to, string $message, string $type = 'text', array $customData = [], bool $verify = false)
 * @method static array autoDeviceSendMessage(string $to, string $message, string $type = 'text', array $customData = [], bool $verify = false)
 * @method static array sendMessage(string $phone, string $message, bool $verify = false, bool $sandbox = false)
 * @method static int generateOtp(int $length = 6)
 * @method static array sendOtp(string $phone, string $otp, bool $verify = false, bool $sandbox = false, string $messageFormat = ":otp is your code. Don't share it.")
 * @method static array sendMedia(string $phone, string $message, string $fileUrl, bool $verify = false, bool $sandbox = false)
 * @method static array sendTemplate(string $phone, string $templateId, array $variables = [], bool $verify = false, bool $sandbox = false)
 * @method static array sendPoll(string $phone, string $question, array $options, int $selectableCount = 1, bool $verify = false)
 * @method static array getPollResults(int|string $pollId, bool $verify = false)
 * @method static array sendSticker(string $phone, string $stickerUrl, ?string $deviceId = null, bool $verify = false, bool $sandbox = false)
 * @method static array sendVoice(string $phone, string $audioUrl, ?string $deviceId = null, bool $verify = false, bool $sandbox = false)
 * @method static array sendLocation(string $phone, string $latitude, string $longitude, string $name = '', ?string $deviceId = null, bool $verify = false, bool $sandbox = false)
 * @method static array sendContact(string $phone, string $contactName, string $contactNumber, string $organization = '', ?string $deviceId = null, bool $verify = false, bool $sandbox = false)
 * @method static array sendConversationMessage(string $to, string $message = '', string $type = 'text', array $customData = [], ?string $deviceId = null, array $options = [], bool $verify = false)
 * @method static array getGroups(string $deviceId, bool $verify = false)
 * @method static array sendGroupMessage(string $deviceId, string $groupId, string $message, bool $verify = false)
 * @method static array getDeviceStatus(string $deviceId, bool $verify = false)
 * @method static array getQrCode(string $deviceId, bool $verify = false)
 * @method static array getMessagesStatus(array $messageIds, bool $verify = false)
 * @method static array getMessageStatus(string|int $messageId, bool $verify = false)
 * @method static array contactPresence(string $deviceId, string $phone, bool $verify = false)
 * @method static array watchContactPresence(string $phone, ?string $deviceId = null, array $customData = [], bool $verify = false)
 * @method static array testConnectedWebhook(bool $verify = false)
 * @method static array getUserApps(bool $verify = false)
 * @method static array sendConfirmationFlow(array $payload, bool $verify = false)
 * @method static array getFlowStatus(array $payload, bool $verify = false)
 * @method static array getDevices(bool $verify = false)
 * @method static array createDevice(string $name, string $webhookUrl = '', bool $verify = false)
 * @method static array getDevice(string $deviceId, bool $verify = false)
 * @method static array updateDevice(string $deviceId, string $name, string $webhookUrl = '', bool $verify = false)
 * @method static array deleteDevice(string $deviceId, bool $verify = false)
 * @method static array getApps(bool $verify = false)
 * @method static array createApp(string $name, string $deviceId, string $website = '', bool $verify = false)
 * @method static array getApp(string $appId, bool $verify = false)
 * @method static array deleteApp(string $appId, bool $verify = false)
 * @method static array getWebhookSettings(bool $verify = false)
 * @method static array updateWebhookSettings(string $webhookUrl, bool $verify = false)
 * @method static array getProfilePictures(array $phones, ?string $deviceId = null, bool $isGroup = false, bool $verify = false)
 *
 * @see \OctopusTeam\Waapi\Waapi
 */
class Waapi extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return \OctopusTeam\Waapi\Waapi::class;
    }
}
