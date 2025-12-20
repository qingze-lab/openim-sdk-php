<?php
declare(strict_types = 1);

namespace QingzeLab\OpenIM\Config;

use QingzeLab\OpenIM\Log\LoggerInterface;
use QingzeLab\OpenIM\Log\NullLogger;

/**
 * Class OpenImConfig
 *
 * OpenIM SDK 配置对象，封装基础 URL、管理员账号信息以及 HTTP 超时等参数。
 * 注意：userTokenEndpoint 和管理员凭证字段需根据实际 OpenIM REST API 文档调整。
 */
final class OpenImConfig
{
    /**
     * @var string OpenIM Server 对外 API 地址，例如：http://{your_im_server_ip}:10002
     */
    private string $baseUrl;

    /**
     * @var string APP 管理员 userID，默认通常为 imAdmin
     */
    private string $adminUserId;

    /**
     * @var string APP 管理员密码或鉴权凭证
     */
    private string $adminSecret;

    /**
     * @var float 请求超时时间（秒）
     */
    private float $timeout;

    /**
     * @var float 连接超时时间（秒）
     */
    private float $connectTimeout;

    /**
     * @var int 重试最大次数
     */
    private int $retryMaxAttempts;

    /**
     * @var int 重试间隔时间（毫秒）
     */
    private int $retryDelayMs;

    /**
     * @var LoggerInterface 日志器
     */
    private LoggerInterface $logger;

    /**
     * @var string 路径前缀模式：auto|always|never
     */
    private string $apiPrefixMode = 'auto';

    /**
     * @var string 路径前缀值，默认 /api
     */
    private string $apiPrefixValue = '/api';

    /**
     * OpenImConfig constructor.
     *
     * @param string $baseUrl        OpenIM Server API 地址
     * @param string $adminUserId    APP 管理员 userID
     * @param string $adminSecret    APP 管理员密码或鉴权凭证
     * @param float  $timeout        请求超时时间（秒）
     * @param float  $connectTimeout 连接超时时间（秒）
     */
    public function __construct(
        string $baseUrl,
        string $adminUserId,
        string $adminSecret,
        float  $timeout = 5.0,
        float  $connectTimeout = 2.0,
        int    $retryMaxAttempts = 3,
        int    $retryDelayMs = 200
    )
    {
        $this->baseUrl          = rtrim($baseUrl, '/');
        $this->adminUserId      = $adminUserId;
        $this->adminSecret      = $adminSecret;
        $this->timeout          = $timeout;
        $this->connectTimeout   = $connectTimeout;
        $this->retryMaxAttempts = $retryMaxAttempts;
        $this->retryDelayMs     = $retryDelayMs;
        $this->logger           = new NullLogger();
    }

    /**
     * 获取 OpenIM Server API 地址。
     *
     * @return string
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * 设置路径前缀模式。
     *
     * @param string $mode 模式：auto|always|never
     * @return void
     */
    public function setApiPrefixMode(string $mode): void
    {
        $mode = strtolower($mode);
        if (!in_array($mode, ['auto', 'always', 'never'], true)) {
            $mode = 'auto';
        }
        $this->apiPrefixMode = $mode;
    }

    /**
     * 获取路径前缀模式。
     *
     * @return string
     */
    public function getApiPrefixMode(): string
    {
        return $this->apiPrefixMode;
    }

    /**
     * 设置路径前缀值。
     *
     * @param string $prefix 路径前缀值（例如 /api 或 /v1）
     * @return void
     */
    public function setApiPrefixValue(string $prefix): void
    {
        $prefix               = '/' . ltrim($prefix, '/');
        $this->apiPrefixValue = rtrim($prefix, '/');
    }

    /**
     * 获取路径前缀值。
     *
     * @return string
     */
    public function getApiPrefixValue(): string
    {
        return $this->apiPrefixValue;
    }

    /**
     * 自动判断是否需要加路径前缀。
     *
     * @return bool
     */
    public function shouldAddApiPrefix(): bool
    {
        $info = parse_url($this->baseUrl);
        $host = isset($info['host']) ? (string) $info['host'] : '';
        $port = isset($info['port']) ? (int) $info['port'] : 0;

        if ($this->apiPrefixMode === 'always') {
            return true;
        }
        if ($this->apiPrefixMode === 'never') {
            return false;
        }

        if ($port > 0) {
            return false;
        }
        if ($host === 'localhost') {
            return false;
        }
        if ($this->isIpAddress($host)) {
            return false;
        }
        return true;
    }

    /**
     * 为业务相对路径按策略安全加前缀。
     *
     * @param string $path 相对路径（以 / 开头）
     * @return string
     */
    public function withApiPrefix(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        if (!$this->shouldAddApiPrefix()) {
            return $path;
        }
        $prefix = $this->apiPrefixValue;
        if (str_starts_with($path, $prefix . '/')
            || $path === $prefix
            || $path === $prefix . '/') {
            return $path;
        }
        return $prefix . $path;
    }

    /**
     * 判断主机名是否为 IPv4/IPv6 地址。
     *
     * @param string $host 主机名
     * @return bool
     */
    private function isIpAddress(string $host): bool
    {
        if ($host === '') {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        return false;
    }

    /**
     * 获取 APP 管理员 userID。
     *
     * @return string
     */
    public function getAdminUserId(): string
    {
        return $this->adminUserId;
    }

    /**
     * 获取 APP 管理员密码或鉴权凭证。
     *
     * @return string
     */
    public function getAdminSecret(): string
    {
        return $this->adminSecret;
    }

    /**
     * 获取请求超时时间（秒）。
     *
     * @return float
     */
    public function getTimeout(): float
    {
        return $this->timeout;
    }

    /**
     * 获取连接超时时间（秒）。
     *
     * @return float
     */
    public function getConnectTimeout(): float
    {
        return $this->connectTimeout;
    }

    /**
     * 获取重试最大次数。
     *
     * @return int
     */
    public function getRetryMaxAttempts(): int
    {
        return $this->retryMaxAttempts;
    }

    /**
     * 获取重试间隔时间（毫秒）。
     *
     * @return int
     */
    public function getRetryDelayMs(): int
    {
        return $this->retryDelayMs;
    }

    /**
     * 获取日志器。
     *
     * @return LoggerInterface
     */
    public function getLogger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * 设置日志器。
     *
     * @param LoggerInterface $logger Logger 实例
     *
     * @return void
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}
