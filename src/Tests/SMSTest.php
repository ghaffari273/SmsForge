<?php

namespace Morpheusadam\Elanak\Tests;

use Morpheusadam\Elanak\Elanak;
use PHPUnit\Framework\TestCase;

class SMSTest extends TestCase
{
    private $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sms = new Elanak();
    }

    public function testSendSMS()
    {
        $this->assertSame($this->sms, $this->sms->send('Test message'));
    }

    public function testSendSMSPattern()
    {
        $this->assertSame($this->sms, $this->sms->pattern('TestPattern', ['var1' => 'TestValue']));
    }

    public function testDispatchSMS()
    {
        $configured = $this->sms
            ->send('Test message')
            ->to('09185312051')
            ->via('farazsms')
            ->from('30001234567890')
            ->api('TestAPI')
            ->pattern('TestPatternCode', ['var1' => 'TestValue']);

        $this->assertSame($this->sms, $configured);
    }
}
