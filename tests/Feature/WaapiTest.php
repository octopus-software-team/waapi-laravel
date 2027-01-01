<?php

namespace OctopusTeam\Waapi\Tests\Feature;

use Illuminate\Support\Facades\Http;
use OctopusTeam\Waapi\Facades\Waapi;
use OctopusTeam\Waapi\Tests\TestCase;

class WaapiTest extends TestCase
{
    public function test_it_can_send_auto_device_message()
    {
        Http::fake([
            '*/send-message' => Http::response([
                'message_status' => 'Success',
                'data' => [
                    'message_id' => 123,
                    'status' => 'queued',
                ],
            ], 200),
        ]);

        $response = Waapi::sendAutoDeviceMessage('201234567890', 'Hello auto routing', 'text', ['order_id' => '1001']);

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['status']);
        $this->assertEquals('Success', $response['data']['message_status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/send-message')
                && $request->hasHeader('authkey', 'test_auth_key')
                && $request['to'] === '201234567890'
                && $request['message'] === 'Hello auto routing';
        });

        // Test alias
        $aliasResponse = Waapi::autoDeviceSendMessage('201234567890', 'Hello alias');
        $this->assertTrue($aliasResponse['success']);
    }

    public function test_it_can_send_classic_text_message()
    {
        Http::fake([
            '*/create-message' => Http::response([
                'status' => 'success',
                'message' => 'Message sent',
            ], 200),
        ]);

        $response = Waapi::sendMessage('201234567890', 'Hello from Waapi');

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/create-message')
                && $request['appkey'] === 'test_app_key'
                && $request['authkey'] === 'test_auth_key'
                && $request['to'] === '201234567890'
                && $request['message'] === 'Hello from Waapi';
        });
    }

    public function test_it_can_generate_and_send_otp()
    {
        Http::fake([
            '*/create-message' => Http::response(['status' => 'success'], 200),
        ]);

        $otp = Waapi::generateOtp(6);
        $this->assertIsInt($otp);
        $this->assertEquals(6, strlen((string) $otp));

        $response = Waapi::sendOtp('201234567890', (string) $otp);
        $this->assertTrue($response['success']);
    }

    public function test_it_can_send_media_message()
    {
        Http::fake([
            '*/create-message' => Http::response(['status' => 'success'], 200),
        ]);

        $response = Waapi::sendMedia('201234567890', 'Invoice', 'https://example.com/invoice.pdf');

        $this->assertTrue($response['success']);
        Http::assertSent(function ($request) {
            return $request['file'] === 'https://example.com/invoice.pdf'
                && $request['type'] === 'media';
        });
    }

    public function test_it_can_send_template_message()
    {
        Http::fake([
            '*/create-message' => Http::response(['status' => 'success'], 200),
        ]);

        $response = Waapi::sendTemplate('201234567890', 'tpl_123', ['variables[1]' => 'John']);

        $this->assertTrue($response['success']);
        Http::assertSent(function ($request) {
            return $request['template_id'] === 'tpl_123'
                && $request['variables[1]'] === 'John';
        });
    }

    public function test_it_can_send_sticker_voice_location_contact()
    {
        Http::fake([
            '*/send-sticker' => Http::response(['status' => 'success'], 200),
            '*/send-voice' => Http::response(['status' => 'success'], 200),
            '*/send-location' => Http::response(['status' => 'success'], 200),
            '*/send-contact' => Http::response(['status' => 'success'], 200),
        ]);

        $sticker = Waapi::sendSticker('201234567890', 'https://example.com/s.webp');
        $this->assertTrue($sticker['success']);

        $voice = Waapi::sendVoice('201234567890', 'https://example.com/v.ogg');
        $this->assertTrue($voice['success']);

        $loc = Waapi::sendLocation('201234567890', '30.0444', '31.2357', 'Office');
        $this->assertTrue($loc['success']);

        $contact = Waapi::sendContact('201234567890', 'Support', '201000000000', 'Octopus');
        $this->assertTrue($contact['success']);
    }

    public function test_it_can_send_conversation_message()
    {
        Http::fake([
            '*/conversations/send-message' => Http::response(['status' => 'success'], 200),
        ]);

        $response = Waapi::sendConversationMessage('201234567890', 'Hello in conversation', 'text', ['order_id' => '1001'], 'dev-uuid-1');

        $this->assertTrue($response['success']);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/conversations/send-message')
                && $request['device_id'] === 'dev-uuid-1'
                && $request['custom_data']['order_id'] === '1001';
        });
    }

    public function test_it_can_manage_groups_and_send_group_message()
    {
        Http::fake([
            '*/groups/send-message' => Http::response(['status' => 'success'], 200),
            '*/groups*' => Http::response([
                'status' => 'success',
                'data' => [
                    ['id' => '120363XXXXXXXX@g.us', 'name' => 'Support Group'],
                ],
            ], 200),
        ]);

        $groups = Waapi::getGroups('device-uuid-1');
        $this->assertTrue($groups['success']);
        $this->assertCount(1, $groups['data']['data']);

        $send = Waapi::sendGroupMessage('device-uuid-1', '120363XXXXXXXX@g.us', 'Hello Group');
        $this->assertTrue($send['success']);
    }

    public function test_it_can_get_qr_and_device_status()
    {
        Http::fake([
            '*/get-qr*' => Http::response(['status' => 'success', 'qr' => 'data:image/png;base64,...'], 200),
            '*/get-status' => Http::response(['status' => 'connected'], 200),
        ]);

        $qr = Waapi::getQrCode('device-uuid-1');
        $this->assertTrue($qr['success']);

        $status = Waapi::getDeviceStatus('device-uuid-1');
        $this->assertTrue($status['success']);
        $this->assertEquals('connected', $status['data']['status']);
    }

    public function test_it_can_get_messages_status()
    {
        Http::fake([
            '*/messages/status' => Http::response([
                'status' => 'success',
                'data' => [['message_id' => 89, 'status' => 'delivered']],
            ], 200),
            '*/messages/89/status' => Http::response([
                'status' => 'success',
                'data' => ['message_id' => 89, 'status' => 'delivered'],
            ], 200),
        ]);

        $batch = Waapi::getMessagesStatus(['89', '90']);
        $this->assertTrue($batch['success']);

        $single = Waapi::getMessageStatus('89');
        $this->assertTrue($single['success']);
    }

    public function test_it_can_check_contact_presence_and_profile_pictures()
    {
        Http::fake([
            '*/contact-presence' => Http::response(['status' => 'online'], 200),
            '*/get-profile-pictures*' => Http::response([
                'status' => 'success',
                'data' => [['phone' => '201234567890', 'picture' => 'https://example.com/p.jpg']],
            ], 200),
        ]);

        $presence = Waapi::contactPresence('dev-1', '201234567890');
        $this->assertTrue($presence['success']);

        $pictures = Waapi::getProfilePictures(['201234567890'], 'dev-1');
        $this->assertTrue($pictures['success']);
    }

    public function test_it_can_manage_devices_crud()
    {
        Http::fake([
            '*/devices' => Http::response([['id' => 1, 'name' => 'Device 1']], 200),
            '*/devices/dev-1' => Http::response(['id' => 1, 'name' => 'Device 1'], 200),
        ]);

        $devices = Waapi::getDevices();
        $this->assertTrue($devices['success']);

        $created = Waapi::createDevice('New Device', 'https://webhook.site/test');
        $this->assertTrue($created['success']);

        $device = Waapi::getDevice('dev-1');
        $this->assertTrue($device['success']);

        $updated = Waapi::updateDevice('dev-1', 'Updated Device');
        $this->assertTrue($updated['success']);

        $deleted = Waapi::deleteDevice('dev-1');
        $this->assertTrue($deleted['success']);
    }

    public function test_it_can_manage_apps_crud()
    {
        Http::fake([
            '*/apps' => Http::response([['id' => 1, 'name' => 'App 1']], 200),
            '*/apps/app-1' => Http::response(['id' => 1, 'name' => 'App 1'], 200),
        ]);

        $apps = Waapi::getApps();
        $this->assertTrue($apps['success']);

        $created = Waapi::createApp('App 1', 'dev-1', 'https://example.com');
        $this->assertTrue($created['success']);

        $app = Waapi::getApp('app-1');
        $this->assertTrue($app['success']);

        $deleted = Waapi::deleteApp('app-1');
        $this->assertTrue($deleted['success']);
    }

    public function test_it_can_get_and_update_webhook_settings()
    {
        Http::fake([
            '*/webhook-settings' => Http::response(['webhook_url' => 'https://example.com/api/webhook'], 200),
        ]);

        $settings = Waapi::getWebhookSettings();
        $this->assertTrue($settings['success']);

        $response = Waapi::updateWebhookSettings('https://example.com/api/webhook');
        $this->assertTrue($response['success']);
        Http::assertSent(function ($request) {
            return strtoupper($request->method()) === 'POST'
                && str_contains($request->url(), '/webhook-settings')
                && ($request['webhook_url'] ?? null) === 'https://example.com/api/webhook';
        });
    }

    public function test_it_resolves_base_url_properly()
    {
        $this->assertEquals('https://waapi.octopusteam.net/api', Waapi::getBaseApiUrl());
        $this->assertEquals('https://waapi.octopusteam.net/api/create-message', Waapi::getCreateMessageUrl());
    }

    public function test_it_can_send_poll_and_fetch_results()
    {
        Http::fake([
            '*/create-message' => Http::response([
                'message_status' => 'Success',
                'data' => [
                    'message_id' => 415,
                    'poll_id' => 15,
                    'results_url' => 'https://waapi.octopusteam.net/api/polls/15/results',
                ],
            ], 202),
            '*/polls/15/results*' => Http::response([
                'status' => 'Success',
                'data' => [
                    'poll_id' => 15,
                    'total_voters' => 4,
                    'results' => [
                        ['option' => 'Sales', 'count' => 3, 'percentage' => 75.0],
                        ['option' => 'Support', 'count' => 1, 'percentage' => 25.0],
                    ],
                ],
            ], 200),
        ]);

        // Validation guards
        $emptyQuestion = Waapi::sendPoll('201234567890', '   ', ['Sales', 'Support']);
        $this->assertFalse($emptyQuestion['success']);
        $this->assertEquals(422, $emptyQuestion['status']);

        $tooFew = Waapi::sendPoll('201234567890', 'Question?', ['OnlyOne', 'OnlyOne']);
        $this->assertFalse($tooFew['success']);
        $this->assertEquals(422, $tooFew['status']);

        // Valid poll send (strips +, spaces)
        $sent = Waapi::sendPoll('+20 123 456 7890', 'Who should contact you?', ['Sales', 'Support'], 1);
        $this->assertTrue($sent['success']);
        $this->assertEquals(15, $sent['data']['data']['poll_id']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/create-message')
                && $request['type'] === 'poll'
                && $request['to'] === '201234567890'
                && $request['question'] === 'Who should contact you?'
                && $request['options'] === ['Sales', 'Support']
                && $request['selectable_count'] === 1;
        });

        // Results fetch
        $results = Waapi::getPollResults(15);
        $this->assertTrue($results['success']);
        $this->assertEquals(4, $results['data']['data']['total_voters']);
    }

    public function test_it_supports_fluent_multi_tenant_overrides_and_helpers()
    {
        Http::fake([
            '*/create-message' => Http::response(['status' => 'success'], 200),
        ]);

        $this->assertEquals('201012345678', Waapi::normalizePhone('+20 101-234-5678'));

        $tenantClient = Waapi::withCredentials('tenant_auth', 'tenant_app', 'tenant_device')
            ->withTimeout(15)
            ->withSslVerify(true);

        $response = $tenantClient->sendMessage('201012345678', 'Tenant message');
        $this->assertTrue($response['success']);

        // Singleton must remain unaffected
        Waapi::sendMessage('201012345678', 'Default message');

        $recorded = Http::recorded();
        $this->assertEquals('tenant_auth', $recorded[0][0]['authkey']);
        $this->assertEquals('tenant_app', $recorded[0][0]['appkey']);
        $this->assertEquals('test_auth_key', $recorded[1][0]['authkey']);
        $this->assertEquals('test_app_key', $recorded[1][0]['appkey']);
    }

    public function test_it_supports_new_waapi_endpoints()
    {
        Http::fake([
            '*/contact-presence/watch' => Http::response(['success' => true], 200),
            '*/test-connected-webhook' => Http::response(['success' => true], 200),
            '*/get-user-apps*' => Http::response(['apps' => []], 200),
            '*/send-confirmation-flow' => Http::response(['success' => true], 200),
            '*/flows/status' => Http::response(['status' => 'pending'], 200),
        ]);

        $this->assertTrue(Waapi::watchContactPresence('+20 1012345678', 'dev-1', ['ticket' => 77])['success']);
        $this->assertTrue(Waapi::testConnectedWebhook()['success']);
        $this->assertTrue(Waapi::getUserApps()['success']);
        $this->assertTrue(Waapi::sendConfirmationFlow(['to' => '201012345678', 'message' => 'Confirm?'])['success']);
        $this->assertTrue(Waapi::getFlowStatus(['flow_id' => 10])['success']);
    }
}
