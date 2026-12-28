<?php

namespace Amplify\System\Sayt\Facade;

use Amplify\System\Sayt\Classes\AttributeInfo;
use Amplify\System\Sayt\Classes\CategoriesInfo;
use Amplify\System\Sayt\Classes\RemoteResults;
use Illuminate\Support\Facades\Cache;

/**
 * @method static clearCache()
 * @method static storeSearch($site_search = null)
 * @method static RemoteResults storeProducts(?string $seoPath = null, $paginate_per_page = 10, $CA_BreadcrumbClick = false, $pageType = null)
 * @method static storeProductDetail(mixed $identifier, ?string $seoPath = null, array $options = [])
 * @method static CategoriesInfo storeCategories(?string $seoPath = null, array $options = [])
 * @method static AttributeInfo storeBrands(?string $seoPath = null, string $attribute = 'Brands', array $options = [])
 * @method static getSubCategoriesByCategory($category_name)
 * @method static string getDefaultCatPath()
 * @method static RemoteResults marchProducts($site_search, $paginatePerPage = 10)
 */
class Sayt extends \Illuminate\Support\Facades\Facade
{
    /**
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'eastudio';
    }

    public static function search(): RemoteResults
    {
        $seoPath = \request()->route('query');

        if ($seoPath == 'search') {
            $seoPath = null;
        }

        $options = \request()->all();

        $options['sort_by'] = results_order_by();

        $options['product_count'] = true;

        return \Sayt::storeProducts($seoPath, $options);
    }

    /**
     * @throws \ErrorException
     */
    public static function getProductDetailsFromUrl(): RemoteResults
    {
        $product = store()->productModel;

        if (!$product) {
            abort(404, __(config('amplify.messages.product_unavailable',
                'Product is not available on our website.'), [
                'code' => request('identifier'),
                'email' => config('amplify.cms.email'),
                'phone' => config('amplify.cms.phone'),
            ]));
        }

        $eaKey = $product instanceof \Amplify\System\Sayt\Classes\ItemRow ? $product->Amplify_Id : $product->id;

        return Sayt::storeProductDetail($eaKey, \request('ref'), ['return_skus' => request('return_skus', false)]);
    }

    public static function getCategory(): CategoriesInfo
    {
        $seoPath = \request()->route('query', Sayt::getDefaultCatPath());

        if ($query = request()->query('q')) {
            $seoPath = "{$seoPath}/-{$query}";
        }

        $options = \request()->all();
        $options['sort_by'] = results_order_by();
        $options['with_sub_category'] = true;

        return Cache::remember(
            "categories-{$seoPath}",
            DAY,
            fn ()  => \Sayt::storeCategories($seoPath, $options)
        );
    }
}
