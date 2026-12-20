<?php

namespace Morpheusadam\Elanak\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Morpheusadam\Elanak\Getways\Farazsms;
use PHPUnit\Framework\TestCase;

class FarazsmsTest extends TestCase
{
    private $api = 'test-api-key';

    private $sender = '30001234567890';

    private $history = [];

    private function gatewayWithResponses(array $responses)
    {
        $this->history = [];
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $client = new Client(['handler' => $stack]);

        return new Farazsms($this->api, $this->sender, $client);
    }

    private function lastRequest()
    {
        return $this->history[count($this->history) - 1]['request'];
    }

    private function lastJsonBody()
    {
        return json_decode((string) $this->lastRequest()->getBody(), true);
    }

    public function testSendSimpleSmsSuccess()
    {
        $payload = [
            'status' => 'success',
            'message' => '',
            'data' => [
                'id' => 101,
                'type' => 'simple',
                'status' => 'in-queue',
            ],
        ];

        $gateway = $this->gatewayWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);

        $result = $gateway->send('Hello from SmsForge', '09120000000');

        $this->assertSame($payload, $result);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.iranpayamak.com/ws/v1/sms/simple', (string) $request->getUri());
        $this->assertSame($this->api, $request->getHeaderLine('Api-Key'));
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertSame([
            'text' => 'Hello from SmsForge',
            'recipients' => ['09120000000'],
            'line_number' => $this->sender,
            'number_format' => 'english',
        ], $this->lastJsonBody());
    }

    public function testSendSimpleSmsAcceptsRecipientArray()
    {
        $payload = [
            'status' => 'success',
            'message' => '',
            'data' => ['id' => 102],
        ];

        $gateway = $this->gatewayWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);

        $result = $gateway->send('Bulk text', ['09120000000', '09120000001']);

        $this->assertSame($payload, $result);
        $this->assertSame(['09120000000', '09120000001'], $this->lastJsonBody()['recipients']);
    }

    public function testSendSimpleSmsUnauthorizedError()
    {
        $gateway = $this->gatewayWithResponses([
            new Response(401, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'error',
                'data' => null,
                'message' => 'Unauthorized',
            ])),
        ]);

        $result = $gateway->send('Hello', '09120000000');

        $this->assertSame(401, $result['status_code']);
        $this->assertSame('Unauthorized', $result['reason']);
        $this->assertSame('Unauthorized', $result['error_message']);
    }

    public function testSendSimpleSmsValidationError()
    {
        $gateway = $this->gatewayWithResponses([
            new Response(422, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'error',
                'message' => 'The recipients field is required.',
                'data' => [
                    'recipients' => ['The recipients field is required.'],
                ],
            ])),
        ]);

        $result = $gateway->send('Hello', '09120000000');

        $this->assertSame(422, $result['status_code']);
        $this->assertSame('The recipients field is required.', $result['error_message']);
    }

    public function testSendSimpleSmsConnectionError()
    {
        $gateway = $this->gatewayWithResponses([
            new ConnectException('Connection timed out', new Request('POST', 'https://api.iranpayamak.com/ws/v1/sms/simple')),
        ]);

        $result = $gateway->send('Hello', '09120000000');

        $this->assertSame('Connection timed out', $result);
    }

    public function testSendPatternSuccess()
    {
        $payload = [
            'status' => 'success',
            'message' => '',
            'data' => [
                'id' => 201,
                'type' => 'pattern',
                'status' => 'in-queue',
            ],
        ];

        $gateway = $this->gatewayWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);

        $result = $gateway->sendPattern('PATTERN_CODE', ['var1' => '12345'], '09120000000');

        $this->assertSame($payload, $result);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.iranpayamak.com/ws/v1/sms/pattern', (string) $request->getUri());
        $this->assertSame($this->api, $request->getHeaderLine('Api-Key'));
        $this->assertSame([
            'code' => 'PATTERN_CODE',
            'recipient' => '09120000000',
            'attributes' => ['var1' => '12345'],
            'line_number' => $this->sender,
            'number_format' => 'english',
        ], $this->lastJsonBody());
    }

    public function testSendPatternWrapsScalarAttribute()
    {
        $payload = [
            'status' => 'success',
            'message' => '',
            'data' => ['id' => 202],
        ];

        $gateway = $this->gatewayWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);

        $result = $gateway->sendPattern('OTP_CODE', '654321', '09120000000');

        $this->assertSame($payload, $result);
        $this->assertSame(['var1' => '654321'], $this->lastJsonBody()['attributes']);
    }

    public function testSendPatternErrorResponse()
    {
        $gateway = $this->gatewayWithResponses([
            new Response(422, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'error',
                'message' => 'The code field is invalid.',
                'data' => [
                    'code' => ['The code field is invalid.'],
                ],
            ])),
        ]);

        $result = $gateway->sendPattern('BAD_CODE', ['var1' => '1'], '09120000000');

        $this->assertSame(422, $result['status_code']);
        $this->assertSame('The code field is invalid.', $result['error_message']);
        $this->assertSame('/ws/v1/sms/pattern', $this->lastRequest()->getUri()->getPath());
    }

    public function testSendPatternUnauthorizedError()
    {
        $gateway = $this->gatewayWithResponses([
            new Response(401, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'error',
                'data' => null,
                'message' => 'Unauthorized',
            ])),
        ]);

        $result = $gateway->sendPattern('PATTERN_CODE', ['var1' => '1'], '09120000000');

        $this->assertSame(401, $result['status_code']);
        $this->assertSame('Unauthorized', $result['error_message']);
    }
}
