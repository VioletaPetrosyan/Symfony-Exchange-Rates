<?php

namespace App\Service;

use Psr\Cache\CacheItemPoolInterface;

class WidgetCacheService
{
    private const CACHE_KEY = 'widget_rates_data';
    private const CACHE_TTL = 3600;

    public function __construct(
        private readonly CacheItemPoolInterface $cache,
    ) {}

    public function get(): ?array
    {
        try {
            $item = $this->cache->getItem(self::CACHE_KEY);

            if (!$item->isHit()) {
                return null;
            }

            return $item->get();
        } catch (\Throwable) {
            return null;
        }
    }

    public function set(array $data): void
    {
        $item = $this->cache->getItem(self::CACHE_KEY);
        $item->set($data);
        $item->expiresAfter(self::CACHE_TTL);
        $this->cache->save($item);
    }

    public function invalidate(): void
    {
        $this->cache->deleteItem(self::CACHE_KEY);
    }
}
