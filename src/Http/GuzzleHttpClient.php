<?php
declare(strict_types = 1);

namespace QingzeLab\OpenIM\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use QingzeLab\OpenIM\Config\OpenImConfig;
use QingzeLab\OpenIM\Exception\HttpException;

/**
 * Class GuzzleHttpClient
 *
 * 基于 Guzzle 的高性能 HTTP 客户端实现，支持连接复用与超时控制。
 */
final class GuzzleHttpClient implements HttpClientInterface
{
    /**
     * @var Client
     */
    private Client $client;

    /**
     * @var OpenImConfig
     */
    private OpenImConfig $config;

    /**
     * GuzzleHttpClient constructor.
     *
     * @param OpenImConfig $config OpenIM 配置对象
     */
    public function __construct(OpenImConfig $config)
    {
        $this->config = $config;
        $this->client = new Client([
            'base_uri'        => $config->getBaseUrl(),
            'timeout'         => $config->getTimeout(),
            'connect_timeout' => $config->getConnectTimeout(),
            'http_errors'     => false,
            'headers'         => [
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    /**
     * @param string $url
     * @param array  $body
     * @param array  $headers
     * @return array
     * @throws JsonException
     */
    public function postJson(string $url, array $body = [], array $headers = []): array
    {
        $url = $this->config->withApiPrefix($url);
        $attempts = 0;
        $max      = max(1, $this->config->getRetryMaxAttempts());
        $delay    = max(0, $this->config->getRetryDelayMs());
        $this->config->getLogger()->info('OpenIm HTTP Request', [
            'method'  => 'POST',
            'url'     => $url,
            'headers' => $this->maskHeaders($headers),
            'params'  => $body,
        ]);
        do {
            $attempts++;
            try {
                $response = $this->client->post($url, [
                    'json'    => $body,
                    'headers' => $headers,
                ]);
                $status   = $response->getStatusCode();
                if ($status >= 500 && $attempts < $max) {
                    usleep($delay * 1000);
                    continue;
                }
                $decoded = $this->decodeResponse((string) $response->getBody(), $status, $url);
                $this->config->getLogger()->info('OpenIm HTTP Response', [
                    'method'   => 'POST',
                    'url'      => $url,
                    'status'   => $status,
                    'response' => $decoded,
                ]);

                return $decoded;
            } catch (GuzzleException $e) {
                $this->config->getLogger()->error('OpenIm HTTP Exception', [
                    'method'  => 'POST',
                    'url'     => $url,
                    'attempt' => $attempts,
                    'error'   => $e->getMessage(),
                ]);
                if ($attempts < $max) {
                    usleep($delay * 1000);
                    continue;
                }
                throw new HttpException('HTTP POST 请求失败: ' . $e->getMessage(), $e->getCode(), $e);
            }
        } while ($attempts < $max);
        throw new HttpException('HTTP POST 重试失败: ' . $url);
    }

    /**
     * @param string $url
     * @param array  $query
     * @param array  $headers
     * @return array
     * @throws JsonException
     */
    public function getJson(string $url, array $query = [], array $headers = []): array
    {
        $url = $this->config->withApiPrefix($url);
        $attempts = 0;
        $max      = max(1, $this->config->getRetryMaxAttempts());
        $delay    = max(0, $this->config->getRetryDelayMs());
        $this->config->getLogger()->info('OpenIm HTTP Request', [
            'method'  => 'GET',
            'url'     => $url,
            'headers' => $this->maskHeaders($headers),
            'params'  => $query,
        ]);
        do {
            $attempts++;
            try {
                $response = $this->client->get($url, [
                    'query'   => $query,
                    'headers' => $headers,
                ]);
                $status   = $response->getStatusCode();
                if ($status >= 500 && $attempts < $max) {
                    usleep($delay * 1000);
                    continue;
                }
                $decoded = $this->decodeResponse((string) $response->getBody(), $status, $url);
                $this->config->getLogger()->info('OpenIm HTTP Response', [
                    'method'   => 'GET',
                    'url'      => $url,
                    'status'   => $status,
                    'response' => $decoded,
                ]);

                return $decoded;
            } catch (GuzzleException $e) {
                $this->config->getLogger()->error('OpenIm HTTP Exception', [
                    'method'  => 'GET',
                    'url'     => $url,
                    'attempt' => $attempts,
                    'error'   => $e->getMessage(),
                ]);
                if ($attempts < $max) {
                    usleep($delay * 1000);
                    continue;
                }
                throw new HttpException('HTTP GET 请求失败: ' . $e->getMessage(), $e->getCode(), $e);
            }
        } while ($attempts < $max);
        throw new HttpException('HTTP GET 重试失败: ' . $url);
    }

    /**
     * 解码 HTTP 响应体为数组，并根据状态码抛出异常。
     *
     * @param string $body       原始响应体
     * @param int    $statusCode HTTP 状态码
     * @param string $url        请求 URL，仅用于错误信息
     *
     * @return array<string, mixed>
     * @throws JsonException
     */
    private function decodeResponse(string $body, int $statusCode, string $url): array
    {
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new HttpException(
                sprintf(
                    '解码 OpenIM 响应失败: %s | 状态码: %d | URL: %s',
                    json_last_error_msg(),
                    $statusCode,
                    $url
                )
            );
        }

        if ($statusCode >= 400) {
            throw new HttpException(
                sprintf(
                    'OpenIM 返回错误状态码: %d | URL: %s | 响应: %s',
                    $statusCode,
                    $url,
                    $body
                ),
                $statusCode
            );
        }

        return $decoded ?? [];
    }

    /**
     * 屏蔽敏感请求头（如 token）。
     *
     * @param array<string, mixed> $headers 原始请求头
     *
     * @return array<string, mixed> 处理后的请求头
     */
    private function maskHeaders(array $headers): array
    {
        $masked = [];
        foreach ($headers as $k => $v) {
            if (is_string($k) && strtolower($k) === 'token' && is_string($v)) {
                $masked[$k] = $this->maskSecret($v);
            }
            else {
                $masked[$k] = $v;
            }
        }
        return $masked;
    }

    /**
     * 对敏感信息进行掩码。
     *
     * @param string $secret 敏感串
     *
     * @return string 掩码后的串
     */
    private function maskSecret(string $secret): string
    {
        $len = strlen($secret);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }
        return substr($secret, 0, 3) . str_repeat('*', max(0, $len - 7)) . substr($secret, -4);
    }
}
