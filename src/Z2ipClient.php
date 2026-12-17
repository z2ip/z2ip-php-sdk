<?php
declare(strict_types=1);

namespace Z2ip;

class ApiError extends \RuntimeException {
    public function __construct(public readonly int $status, public readonly string $body) {
        parent::__construct("Z2IP API returned HTTP $status");
    }
}

class Z2ipClient {
    public function __construct(private string $apiKey, private string $baseUrl = 'https://z2ip.com/api/v1', private int $timeout = 60) {}

    private function request(string $method, string $path, ?array $body = null): array {
        $options = ['method' => $method, 'timeout' => $this->timeout, 'ignore_errors' => true,
            'header' => "X-API-Key: {$this->apiKey}\r\nContent-Type: application/json\r\nAccept: application/json\r\n"];
        if ($body !== null) $options['content'] = json_encode($body, JSON_THROW_ON_ERROR);
        $result = file_get_contents(rtrim($this->baseUrl, '/') . $path, false, stream_context_create(['http' => $options]));
        if ($result === false) throw new \RuntimeException('Z2IP request failed');
        preg_match('/\s(\d{3})\s/', $http_response_header[0], $match);
        $status = (int)$match[1];
        if ($status < 200 || $status >= 300) throw new ApiError($status, $result);
        return json_decode($result, true, 512, JSON_THROW_ON_ERROR);
    }

    public function listIpRules(): array {
        return $this->request('GET', '/resources/dynamic/ip-lists');
    }

    public function addIpRules(array $body): array {
        return $this->request('POST', '/resources/dynamic/ip-lists/add', $body);
    }

    public function deleteIpRules(array $body): array {
        return $this->request('POST', '/resources/dynamic/ip-lists/delete', $body);
    }

    public function listBlockedDomains(): array {
        return $this->request('GET', '/resources/dynamic/blocked-domains');
    }

    public function addBlockedDomain(array $body): array {
        return $this->request('POST', '/resources/dynamic/blocked-domains/add', $body);
    }

    public function deleteBlockedDomain(array $body): array {
        return $this->request('POST', '/resources/dynamic/blocked-domains/delete', $body);
    }

    public function updateIpRemark(array $body): array {
        return $this->request('PATCH', '/resources/dynamic/ip-lists/remark', $body);
    }

    public function updateDomainRemark(array $body): array {
        return $this->request('PATCH', '/resources/dynamic/blocked-domains/remark', $body);
    }
}
