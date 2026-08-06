<?php

declare(strict_types=1);

namespace App\Core\Json;

final class JsonDecoder
{
    /**
     * @template T
     * @param non-empty-string $payload
     * @return mixed Returns decoded JSON (associative arrays)
     */
    public function decode(string $payload): mixed
    {
        $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        return $data;
    }

    /**
     * @param mixed $data
     * @return string
     */
    public function encodeReadable(mixed $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
