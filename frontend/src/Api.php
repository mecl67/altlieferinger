<?php

declare(strict_types=1);

final class ApiException extends RuntimeException {}

/** Liest die CMS-API mit kurzem Zwischenspeicher. Bei Ausfall des CMS wird der letzte Stand gezeigt. */
final class Api
{
    public function __construct(private string $base, private string $cacheDir, private int $ttl) {}

    /**
     * @param  array<string, scalar>  $query
     * @return array<mixed>|null null bei 404
     */
    public function get(string $path, array $query = []): ?array
    {
        $body = $this->raw($path, $query);

        return $body === null ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, scalar> $query */
    public function raw(string $path, array $query = []): ?string
    {
        $url = $this->base.$path.($query ? '?'.http_build_query($query) : '');
        $file = $this->cacheDir.'/'.sha1($url);
        if (is_file($file) && filemtime($file) > time() - $this->ttl) {
            return (string) file_get_contents($file);
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => ['Accept: application/json, text/calendar']]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($status === 404) {
            @unlink($file);

            return null;
        }
        if ($status !== 200 || ! is_string($body)) {
            if (is_file($file)) {
                return (string) file_get_contents($file);
            }
            throw new ApiException("API antwortet mit Status {$status}");
        }
        if ($this->ttl > 0) {
            @file_put_contents($file, $body, LOCK_EX);
        }

        return $body;
    }
}
