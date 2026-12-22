<?php

namespace Amplify\System\Sayt;

use Amplify\System\Backend\Models\Category;
use Amplify\System\Backend\Models\CustomerGroup;
use Amplify\System\Sayt\Classes\AttributeInfo;
use Amplify\System\Sayt\Classes\CategoriesInfo;
use Amplify\System\Sayt\Classes\RemoteAutoComplete;
use Amplify\System\Sayt\Classes\RemoteEasyAsk;
use Amplify\System\Sayt\Classes\RemoteFactory;
use Amplify\System\Sayt\Classes\RemoteResults;
use Amplify\System\Sayt\Classes\RemoteSuggestions;
use Illuminate\Support\Facades\Cache;

/**
 * @class EasyAskPageService
 */
class EasyAskStudio
{
    private ?string $host = null;
    private ?string $port = null;
    private ?string $dictionary = null;
    private ?string $protocol = null;
    private RemoteEasyAsk $easyAsk;

    private RemoteAutoComplete $autoComplete;

    /**
     * EasyAsk Studio Constructor
     *
     * @throws \InvalidArgumentException
     */
    public function __construct()
    {
        $this->host = config('amplify.sayt.dictionary.host');
        $this->port = config('amplify.sayt.dictionary.port', 80);
        $this->dictionary = config('amplify.sayt.dictionary.dictionary');
        $this->protocol = config('amplify.sayt.dictionary.protocol');

        if ($this->host == '' || $this->dictionary == '') {
            throw new \InvalidArgumentException('To use EasyAsk search engine you need to specify the host name and dictionary in system configuration');
        }

        $this->easyAsk = RemoteFactory::createStudio($this->host, $this->dictionary, $this->port, $this->protocol);
    }

    /**
     * @throws \Exception
     */
    public function storeProducts(?string $seoPath = null, array $options = []): RemoteResults
    {
        $resultPerPage = $options['limit'] ?? results_per_page($options);
        $currentPage = $options['page'] ?? null;
        $returnSku = $options['return_skus'] ?? false;
        $groupBy = $options['group_by'] ?? null;
        $sortBy = results_order_by($options['sort_by'] ?? '');
        $attribute = $options['attribute'] ?? null;
        $search = $options['q'] ?? null;
        $inStock = $options['stock'] ?? null;
        $productCount = $options['product_count'] ?? false;

        // Get the Options object and set the appropriate options
        $eaOptions = $this->easyAsk->getOptions()
            ->setResultsPerPage($resultPerPage)
            ->setReturnSKUs($returnSku)
            ->setCurrentPage($currentPage)
            ->setGroupId($groupBy)
            ->setSortOrder($sortBy)
            ->setStockAvail($inStock)
            ->setIncludeProductCount($productCount);

        $this->easyAsk->setOptions($eaOptions);

        $params = match (true) {
            $currentPage != null => $this->easyAsk->userGoToPage($seoPath, $currentPage),
            $attribute != null => $this->easyAsk->userAttributeClick($seoPath, $attribute),
            $search != null => $this->easyAsk->userSearch($seoPath, $search),
            default => $this->easyAsk->userBreadCrumbClick($seoPath)
        };

        return $this->easyAsk->urlPost(params: $params);
    }

    /**
     * @throws \Exception
     */
    public function storeProductDetail(mixed $identifier, ?string $seoPath = null, array $options = []): RemoteResults
    {
        $resultPerPage = 1;
        $returnSku = $options['return_skus'] ?? false;
        $sortBy = results_order_by($options['sort_by'] ?? '');

        $productSearch = trim(config('amplify.sayt.product_search_by_id_prefix'));
        $seoPath = trim("{$seoPath}/-{$productSearch}={$identifier}", '/');

        // Get the Options object and set the appropriate options
        $eaOptions = $this->easyAsk->getOptions()
            ->setResultsPerPage($resultPerPage)
            ->setReturnSKUs($returnSku)
            ->setSortOrder($sortBy);

        $this->easyAsk->setOptions($eaOptions);

        $prams = $this->easyAsk->userBreadCrumbClick($seoPath);

        return $this->easyAsk->urlPost(params: $prams);
    }

    /**
     * Return all the featured products on a particular merchandise zone on EasyAsk
     *
     * @throws \Exception
     */
    public function marchProducts($zoneKey = null, array $options = []): RemoteResults
    {
        $resultPerPage = $options['per_page'] ?? getPaginationLengths()[0] ?? 12;
        $sortBy = results_order_by($options['sort_by'] ?? '');

        $seoPath = "$\$Merchandising:{$zoneKey}";

        $eaOptions = $this->easyAsk->getOptions()
            ->setResultsPerPage($resultPerPage)
            ->setSortOrder($sortBy);

        $this->easyAsk->setOptions($eaOptions);

        $params = $this->easyAsk->userBreadCrumbClick($seoPath);

        return $this->easyAsk->urlPost(params: $params);
    }

    /**
     * @throws \Exception
     */
    public function storeCategories(?string $seoPath = null, array $options = []): CategoriesInfo
    {
        Cache::remember('site-db-categories', DAY, function () {
            return Category::all()->toArray();
        });

        $sortBy = results_order_by($options['sort_by'] ?? '');

        $withSubCategory = $options['with_sub_category'] ?? false;
        $subCategoryDepth = $options['sub_category_depth'] ?? 1;
        $productCount = $options['product_count'] ?? false;

        $eaOptions = $this->easyAsk->getOptions()
            ->setResultsPerPage(1)
            ->setSortOrder($sortBy)
            ->setSubCategories($withSubCategory)
            ->setSubCategoryDepth($subCategoryDepth)
            ->setIncludeProductCount($productCount);

        $this->easyAsk->setOptions($eaOptions);

        $params = $this->easyAsk->userBreadCrumbClick($seoPath);

        return $this->easyAsk->urlPost(params: $params)->getCategories();
    }

    /**
     * @throws \Exception
     */
    public function storeBrands(?string $seoPath = null, string $attribute = 'Brand', array $options = []): ?AttributeInfo
    {
        $sortBy = results_order_by($options['sort_by'] ?? '');

        $productCount = $options['product_count'] ?? false;

        $eaOptions = $this->easyAsk->getOptions()
            ->setResultsPerPage(1)
            ->setSortOrder($sortBy)
            ->setIncludeProductCount($productCount);

        $this->easyAsk->setOptions($eaOptions);

        $params = $this->easyAsk->userBreadCrumbClick($seoPath);

        return $this->easyAsk->urlPost(params: $params)->getAttribute($attribute);
    }

    public function getCurrentCatalog()
    {
        $multiCatalog = config('amplify.sayt.use_multiple_catalog', false);

        $id = config('amplify.sayt.default_catalog');

        if (app()->runningInConsole()) {
            return Category::find($id)?->category_name ?? null;
        }

        if ($multiCatalog && customer_check()) {

            $customer = customer();

            if (!empty($customer->customer_group_id)) {

                $group = CustomerGroup::find($customer->customer_group_id);

                $id = $group?->category_id ?? $id;
            }
        }

        return Category::find($id)?->category_name ?? null;
    }

    public function getDefaultCatPath(): string
    {
        $productRestriction = null;

        /**
         * @var string $catalog
         */

        $key = config('amplify.sayt.catalog_cache_key', 'site_catalog');

        if (app()->runningInConsole()) {
            $catalog = $this->getCurrentCatalog();
        } else {
            $catalog = request()->session()?->has($key)
                ? request()->session()?->get($key)
                : $this->getCurrentCatalog();
        }

        if ($catalog == null) {
            throw new \InvalidArgumentException('Default catalog is not configured.');
        }

        //handle by attribute
        if (config('amplify.sayt.use_product_restriction')) {

//            $productRestriction = "(InCompany 1 ea_or GLOBAL_flag = 'true') (((InWarehouse = " . $this->getOptions()->getCurrentWarehouse() . ' ea_or ' . implode(' ea_or ', explode(',', $this->options()->getAlternativeWarehouseIds())) . '))  ea_or NonStock <> 0 )';
//
//            if ($this->m_options->getStockAvail() === 1) {
//                $productRestriction .= ' (Avail = 1)';
//            }
//
//            $productRestriction .='(Amplify Id > 0)';

            $productRestriction .= '-amplify-id->-0';
        }

        $catPathPrefix = "{$catalog}/" . (!empty($productRestriction) ? $productRestriction : $catalog);

        return str_replace([' '], ['-'], $catPathPrefix);
    }

    public function getBaseUrl()
    {
        return $this->easyAsk->formBaseURL();
    }

    public function getSaytUrl()
    {
        $options = $this->easyAsk
            ->getOptions()
            ->setGrouping('////NONE////');

        $this->easyAsk->setOptions($options);

        $params = $this->easyAsk->userSearch($this->getDefaultCatPath(), '');

        $this->easyAsk->setDefaultOptions();

        return $this->easyAsk->formBaseURL()->withQueryParameters($params);
    }

    /**
     * @param string $keyword
     * @return RemoteSuggestions
     *
     * @throws \ErrorException
     * @throws \Exception
     */
    public function storeSuggestion(string $keyword): RemoteSuggestions
    {

        $this->autoComplete = RemoteFactory::createSuggestion($this->host, $this->dictionary, $this->port, $this->protocol);

        $this->autoComplete->setDefaultOptions();

        return $this->autoComplete->urlPost($keyword);

    }

}
