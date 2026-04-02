<?php

namespace BimTheBam\LucideIcons\View;

use DOMDocument;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\Control\Director;
use SilverStripe\Core\Flushable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Core\Path;
use SilverStripe\View\TemplateGlobalProvider;
use SilverStripe\View\ThemeResourceLoader;

/**
 * Class Lucide
 * @package BimTheBam\LucideIcons\View
 */
class Lucide implements TemplateGlobalProvider, Flushable
{
    /**
     * @var array|string[]
     */
    private static array $casting = [
        'icon' => 'HTMLFragment',
    ];

    /**
     * @param string $name
     * @param string|null ...$svgAttributes
     * @return string|null
     */
    public static function icon(string $name, ?string ...$svgAttributes): ?string
    {
        $cacheKey = hash('md5', serialize(func_get_args()));

        /** @var CacheInterface $cache */
        $cache = null;

        try {
            $cacheName = str_replace('\\', '_', __CLASS__);
            /** @var CacheInterface $cache */
            $cache = Injector::inst()->get(CacheInterface::class . '.' . $cacheName);

            if (!empty($content = $cache->get($cacheKey))) {
                return $content;
            }
        } catch (\Throwable $e) {
        }

        $themeResourcePath = ThemeResourceLoader::inst()->findThemedResource(
            Path::join(['bimthebam', 'silverstripe-lucide-icons', 'icons', $name . '.svg'])
        );

        if ($themeResourcePath !== null) {
            $iconPath = Director::getAbsFile($themeResourcePath);
        } else {
            $iconPath = Director::getAbsFile(
                ModuleResourceLoader::resourcePath(
                    'bimthebam/silverstripe-lucide-icons:' .
                    Path::join(['icons', $name . '.svg'])
                )
            );
        }

        if (
            !file_exists($iconPath)
            || !is_readable($iconPath)
        ) {
            return null;
        }

        $content = file_get_contents($iconPath);

        if (!empty($svgAttributes)) {
            $doc = new DOMDocument();
            $doc->loadXML($content);

            foreach ($svgAttributes as $attribute) {
                [$attribute, $value] = explode('=', $attribute);

                if (str_starts_with($value = trim($value, '" '), '...')) {
                    $value = substr($value, 3);
                    $doc->documentElement->setAttribute(
                        $attribute,
                        $doc->documentElement->getAttribute($attribute) . ' ' . $value
                    );
                } else {
                    $doc->documentElement->setAttribute($attribute, $value);
                }
            }

            $content = $doc->saveXML();
        }

        try {
            $cache?->set($cacheKey, $content);
        } catch (\Throwable $e) {
        }

        return $content;
    }

    /**
     * @return array[]
     */
    public static function get_template_global_variables(): array
    {
        return [
            'LucideIcon' => [
                'method' => 'icon',
                'casting' => 'HTMLFragment',
            ],
        ];
    }

    /**
     * @return void
     */
    public static function flush(): void
    {
        try {
            $cacheName = str_replace('\\', '_', __CLASS__);

            /** @var CacheInterface $cache */
            $cache = Injector::inst()->get(CacheInterface::class . '.' . $cacheName);
            $cache->clear();
        } catch (\Throwable $e) {
        }
    }
}
