<?php

namespace App\Services;

use App\Enums\CacheKeyEnum;
use App\Enums\GalleryCategoryEnum;
use App\Enums\PresenterEnum;
use App\Support\ApiResponse;
use App\Support\Arr;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use SimpleXMLElement;

class PresentService
{
    const PRESENT_INFO_REQUEST_KEY = '__present_info';

    public static function new()
    {
        return app(self::class);
    }

    public function getBlogIdByPresentInfo($userId, $presenter, $blogId, ?string $domain): ?int
    {
        switch ($presenter) {
            case PresenterEnum::DOMAIN->value:
                if (empty($domain)) {
                    return null;
                }

                return DomainService::new()->domainToBlogId($domain)->getData('blog_id');
            case PresenterEnum::PREVIEW->value:
                if (empty($blogId)) {
                    return null;
                }
                $blogModel = BlogService::new()->getUserBlog($userId, $blogId)->getData('blog');
                if (empty($blogModel)) {
                    return null;
                }

                return BlogService::new()->getBlogResource($blogModel)->getData('blog') ? $blogId : null;
            default:
                if (empty($blogId)) {
                    return null;
                }

                return BlogService::new()->getApiResource($blogId)->getData('blog') ? $blogId : null;
        }
    }

    public function makePresentInfo($userId, $presenter, $blogId, ?string $domain): ?array
    {
        $blogId = $this->getBlogIdByPresentInfo($userId, $presenter, $blogId, $domain);
        if (empty($blogId)) {
            return null;
        }

        return [
            PresentService::PRESENT_INFO_REQUEST_KEY => [
                'presenter' => $presenter,
                'blog_id' => $blogId,
                'domain' => $domain,
            ],
        ];
    }

    public function getRequestPresentInfo(Request $request): array
    {
        return (array) Arr::get($request, PresentService::PRESENT_INFO_REQUEST_KEY);
    }

    /**
     * Generate the URL to a named route.
     *
     * @param  \BackedEnum|string  $name
     * @param  mixed  $parameters
     * @param  bool  $absolute
     */
    public function routeByPresentInfo(array $presentInfo, $name, $parameters = [], $absolute = true)
    {
        if ($presentInfo['presenter'] === PresenterEnum::DOMAIN->value) {
            $parameters['domain'] = $presentInfo['domain'];
        } else {
            $parameters['blog_id'] = $presentInfo['blog_id'];
        }

        return route($presentInfo['presenter'].'.'.$name, $parameters, $absolute);
    }

    public function forgetCachedApiResponse(int $blogId)
    {
        Cache::forget($this->showBlogCacheKey($blogId));
    }

    public function getCachedApiResponse(int $blogId, Request $request, bool $forgetCache = false): ApiResponse
    {
        if ($forgetCache) {
            $this->forgetCachedApiResponse($blogId);
        }

        $response = Cache::remember($this->showBlogCacheKey($blogId), 3600, function () use ($blogId) {
            return $this->getApiResponse($blogId);
        });

        if ($response->isSuccessful()) {
            PayvoiceService::new()->storePayvoice($blogId, $request);
        }

        return $response;
    }

    public function getSitemapResponse(int $blogId, Request $request, bool $forgetCache = false): ApiResponse
    {
        $blogResponse = $this->getCachedApiResponse($blogId, $request, $forgetCache);
        if (! $blogResponse->isSuccessful()) {
            return ApiResponse::new($blogResponse->getStatus());
        }

        $presentInfo = $this->getRequestPresentInfo($request);
        $loc = $this->routeByPresentInfo($presentInfo, 'show');

        $sitemap = new SimpleXMLElement(implode('', [
            '<?xml version="1.0" encoding="UTF-8" ?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">',
            '</urlset>',
        ]));

        $xmlurl = $sitemap->addChild('url');
        $xmlurl->addChild('loc', $loc);
        $xmlurl->addChild('lastmod', now()->format(DateTime::ATOM));
        $xmlurl->addChild('changefreq', 'daily');
        $xmlurl->addChild('priority', 1);

        return ApiResponse::new($blogResponse->getStatus())->data([
            'sitemap' => $sitemap->asXML(),
        ]);
    }

    protected function showBlogCacheKey(int $blogId)
    {
        return CacheKeyEnum::PRESENT_BLOG_SHOW->name.':'.$blogId;
    }

    protected function getApiResponse(int $blogId): ApiResponse
    {
        $blogResponse = BlogService::new()->getBlog($blogId);
        if (! $blogResponse->isSuccessful()) {
            return ApiResponse::new($blogResponse->getStatus());
        }

        $categories = CategoryService::new()->getApiCollection($blogId)->getData('categories');
        $categoryIds = array_column($categories, 'id');

        $raw = [
            'blog' => $blogResponse->getData('blog'),
            'colors' => ColorService::new()->getApiCollection($blogId)->getData('colors'),
            'contacts' => ContactService::new()->getApiCollection($blogId)->getData('contacts'),
            'packages' => PackageService::new()->getApiCollection($blogId)->getData('packages'),
            'products' => ProductService::new()->getApiCollectionByCategoryIds($blogId, $categoryIds)->getData('products'),
            'galleries' => GalleryService::new()->getApiCollection($blogId)->getData('galleries'),
            'productTags' => ProductTagService::new()->getApiCollection($blogId)->getData('product_tags'),
            'productProperties' => ProductPropertyService::new()->getApiCollection($blogId)->getData('product_properties'),
            'categoryProperties' => CategoryPropertyService::new()->getApiCollection($blogId)->getData('category_properties'),
            'categories' => $categories,
        ];

        $organized = [
            'colors' => [],
            'packages' => [],
            'galleries' => [],
            'productTags' => [],
            'productProperties' => [],
        ];

        foreach ($raw['colors'] as $color) {
            $organized['colors'][$color['id']] = [
                'code' => $color['code'],
                'name' => $color['name'],
            ];
        }

        foreach ($raw['packages'] as $package) {
            $organized['packages'][$package['product_id']][] = [
                'id' => $package['id'],
                'product_id' => $package['product_id'],
                'package_status' => $package['package_status'],
                'price' => $package['price'],
                'guaranty' => $package['guaranty'],
                'unit' => $package['unit'],
                'show_price' => $package['show_price'],
                'description' => $package['description'],
                'color' => Arr::get($organized['colors'], strval($package['color_id']), []),
            ];
        }

        foreach ($raw['galleries'] as $gallery) {
            $organized['galleries'][$gallery['gallery_category']['value']][$gallery['gallery_id']][] = [
                'name' => $gallery['name'],
                'base_url' => $gallery['base_url'],
                'url' => $gallery['url'],
                'contain_url' => $gallery['contain_url'],
            ];
        }

        foreach ($raw['productTags'] as $productTag) {
            $organized['productTags'][$productTag['product_id']][] = $productTag['tag_name'];
        }

        foreach ($raw['productProperties'] as $productProperty) {
            if (! isset($organized['productProperties'][$productProperty['product_id']][$productProperty['property_key']])) {
                $organized['productProperties'][$productProperty['product_id']][$productProperty['property_key']] = [
                    'property_key' => $productProperty['property_key'],
                    'property_values' => [],
                ];
            }
            $organized['productProperties'][$productProperty['product_id']][$productProperty['property_key']]['property_values'][] = $productProperty['property_value'];
        }

        $output = [
            'blog' => null,
            'contacts' => [],
            'categories' => [],
            'products' => [],
            'category_properties' => [],
        ];

        $output['blog'] = [
            'id' => $raw['blog']['id'],
            'name' => $raw['blog']['name'],
            'short_description' => $raw['blog']['short_description'],
            'description' => $raw['blog']['description'],
            'galleries' => $this->getOrganizedGalleries($organized['galleries'], GalleryCategoryEnum::BLOG_LOGO->value, $raw['blog']['id']),
        ];

        foreach ($raw['contacts'] as $contact) {
            $output['contacts'][] = [
                'contact_type' => $contact['contact_type'],
                'contact_key' => $contact['contact_key'],
                'contact_value' => $contact['contact_value'],
                'contact_link' => $contact['contact_link'],
                'presenter_visible' => $contact['presenter_visible'],
                'invoice_visible' => $contact['invoice_visible'],
            ];
        }

        $productCategoryIds = array_column($raw['products'], 'category_id');
        foreach ($raw['categories'] as $category) {
            if (in_array($category['id'], $productCategoryIds)) {
                $output['categories'][] = [
                    'id' => $category['id'],
                    'name' => $category['name'],
                ];
            }
        }

        $output['category_properties'] = $this->buildCategoryProperties(
            $raw['categoryProperties'],
            $raw['products'],
            $raw['productProperties']
        );

        foreach ($raw['products'] as $product) {
            $output['products'][] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'code' => $product['code'],
                'category_id' => $product['category_id'],
                'product_order' => $product['product_order'],
                'product_tags' => array_values(Arr::get($organized['productTags'], $product['id'], [])),
                'product_properties' => array_values(Arr::get($organized['productProperties'], $product['id'], [])),
                'packages' => array_values(Arr::get($organized['packages'], $product['id'], [])),
                'galleries' => $this->getOrganizedGalleries($organized['galleries'], GalleryCategoryEnum::PRODUCT_IMAGE->value, $product['id']),
            ];
        }

        return ApiResponse::new()->data($output);
    }

    protected function buildCategoryProperties(array $categoryProperties, array $products, array $productProperties): array
    {
        $productIdToCategoryId = [];
        foreach ($products as $product) {
            $productIdToCategoryId[$product['id']] = $product['category_id'];
        }

        $categoryIdToProperty = [];
        foreach ($productProperties as $property) {
            $categoryId = $productIdToCategoryId[$property['product_id']] ?? '';
            $propertyKey = $property['property_key'];
            $propertyValue = $property['property_value'];
            $count = ($categoryIdToProperty[$categoryId][$propertyKey][$propertyValue]['property_value_count'] ?? 0);

            $categoryIdToProperty[$categoryId][$propertyKey][$propertyValue] = [
                'property_value' => $propertyValue,
                'property_value_count' => $count + 1,
            ];
        }

        $result = [];
        foreach ($categoryProperties as $categoryProperty) {
            $categoryId = $categoryProperty['category_id'];
            $propertyKey = $categoryProperty['property_key'];
            $propertyValues = array_values($categoryIdToProperty[$categoryId][$propertyKey] ?? []);
            $result[] = [
                'category_id' => $categoryId,
                'property_key' => $propertyKey,
                'filter_type' => $categoryProperty['filter_type'],
                'unit' => $categoryProperty['unit'],
                'property_values' => $propertyValues,
                'max_value' => max(array_column($propertyValues, 'property_value')),
                'min_value' => min(array_column($propertyValues, 'property_value')),
            ];
        }

        return $result;
    }

    protected function getOrganizedGalleries(&$galleries, $galleryCategory, $galleryId, $default = [])
    {
        return [$galleryCategory => Arr::get($galleries, $galleryCategory.'.'.$galleryId, $default)];
    }
}
