<?php
declare(strict_types=1);

namespace QingzeLab\OpenIM\Tests\Integration;

use PHPUnit\Framework\TestCase;
use QingzeLab\OpenIM\Config\OpenImConfig;

final class ApiPrefixTest extends TestCase
{
    /**
     * 测试 auto 模式下域名形式会加 /api 前缀。
     */
    public function testAutoModeAddsPrefixForDomain(): void
    {
        $config = new OpenImConfig('https://im.example.com', 'imAdmin', 'secret');
        $this->assertTrue($config->shouldAddApiPrefix());
        $this->assertSame('/api/msg/send_msg', $config->withApiPrefix('/msg/send_msg'));
        $this->assertSame('/api/auth/get_admin_token', $config->withApiPrefix('/auth/get_admin_token'));
    }

    /**
     * 测试 auto 模式下端口/IP/localhost 不加 /api 前缀。
     */
    public function testAutoModeSkipsPrefixForPortAndIp(): void
    {
        $config1 = new OpenImConfig('http://localhost:10002', 'imAdmin', 'secret');
        $this->assertFalse($config1->shouldAddApiPrefix());
        $this->assertSame('/msg/send_msg', $config1->withApiPrefix('/msg/send_msg'));

        $config2 = new OpenImConfig('http://127.0.0.1:10002', 'imAdmin', 'secret');
        $this->assertFalse($config2->shouldAddApiPrefix());
        $this->assertSame('/auth/get_admin_token', $config2->withApiPrefix('/auth/get_admin_token'));
    }

    /**
     * 测试显式覆盖 always/never 模式。
     */
    public function testExplicitModesAlwaysAndNever(): void
    {
        $configAlways = new OpenImConfig('http://localhost:10002', 'imAdmin', 'secret');
        $configAlways->setApiPrefixMode('always');
        $this->assertTrue($configAlways->shouldAddApiPrefix());
        $this->assertSame('/api/msg/send_msg', $configAlways->withApiPrefix('/msg/send_msg'));

        $configNever = new OpenImConfig('https://im.example.com', 'imAdmin', 'secret');
        $configNever->setApiPrefixMode('never');
        $this->assertFalse($configNever->shouldAddApiPrefix());
        $this->assertSame('/auth/get_admin_token', $configNever->withApiPrefix('/auth/get_admin_token'));
    }
}

