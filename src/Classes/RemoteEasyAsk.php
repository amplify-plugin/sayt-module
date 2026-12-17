<?php

namespace Amplify\System\Sayt\Classes;

use Amplify\ErpApi\Facades\ErpApi;
use Amplify\ErpApi\Wrappers\Warehouse;
use Amplify\System\Sayt\Interfaces\IRemoteEasyAsk;
use Spatie\Url\Url;

// The Easy Ask Session
class RemoteEasyAsk implements IRemoteEasyAsk
{
    // connection info
    private $m_sHostName = null;

    private $m_nPort = null;

    private $m_sProtocol = 'http';

    private $m_sRootUri = 'EasyAsk/apps/Advisor.jsp';

    private $m_options = null;

    private ?Url $url = null;

    /**
     * @return Url|null
     */
    public function getUrl(): ?Url
    {
        return $this->url;
    }

    // Creates the EasyAsk instance.
    public function __construct($host, $port, $dictionary, $protocol)
    {
        $this->m_sHostName = $host;
        $this->m_sProtocol = $protocol;
        $this->m_nPort = $port;
        $this->m_options = new Options($dictionary);
    }

    public function options()
    {
        return $this->m_options;
    }

    public function setDefaultOptions(): void
    {
        $this->setOptions(
            $this->getOptions()
                ->setCustomer(customer_check() ? customer()->erp_id : config('amplify.frontend.guest_default', 'public'))
                ->setCurrentWarehouse(customer()?->warehouse_id ?? null)
                ->setAlternativeWarehouseIds(ErpApi::getWarehouses([['enabled', '=', true]])->map(fn(Warehouse $warehouse) => $warehouse->InternalId ?? null)->values()->join(';'))
                ->setCustomerShipTo(customer()?->shipto_address_code ?? null)
                ->setLoginId(customer(true)?->email ?? null)
                ->setCustomerId(customer()?->getKey() ?? 'public')
                ->setNavigateHierarchy(false)
        );
    }


    // Creates the generic URL for the website.
    public function formBaseURL()
    {
        $this->url = Url::fromString("/{$this->m_sRootUri}")
            ->withScheme($this->m_sProtocol)
            ->withHost($this->m_sHostName)
            ->withAllowedSchemes(['http', 'https'])
            ->withQueryParameters([
                'disp' => 'json',
                'oneshot' => '1',
                'ie' => 'UTF-8',
                'dct' => $this->m_options->getDictionary(),
                'indexed' => '1',
                'ResultsPerPage' => $this->m_options->getResultsPerPage(),
                'defsortcols' => $this->m_options->getSortOrder(),
                'subcategories' => $this->m_options->getSubCategories(),
                'rootprods' => $this->m_options->getToplevelProducts(),
                'navigatehierarchy' => $this->m_options->getNavigateHierarchy(),
                'returnskus' => $this->m_options->getReturnSKUs(),
                'defarrangeby' => $this->m_options->getGrouping(),
                'eap_GroupID' => $this->m_options->getGroupId(),
                'eap_CustomerID' => $this->m_options->getCustomerId(), //amplify id
                'eap_custNum' => $this->m_options->getCustomer(),//erp number
                'eap_custShipTo' => $this->m_options->getCustomerShipTo(),
                'eap_curWhsId' => $this->m_options->getCurrentWarehouse(),
                'eap_altWhsIds' => $this->m_options->getAlternativeWarehouseIds(),
                'eap_loginId' => $this->m_options->getLoginId(),//contact email address
                'avail' => $this->m_options->getStockAvail(),
                'subcategoryDepth' => $this->m_options->getSubCategoryDepth(),
                'includeCategoryCounts' => $this->m_options->getIncludeProductCount()
            ]);

        if (is_numeric($this->m_nPort)) {
            $this->url = $this->url->withPort($this->m_nPort);
        }

        return $this->url;
    }

    // User performs a search. Creates a URL based off of the search and then creates a RemoteResults and
    // loads the URL into it.
    public function userSearch($path, $question): void
    {
        $this->url = $this->formBaseURL()->withQueryParameters([
            'RequestAction' => 'advisor',
            'CatPath' => $path,
            'RequestData' => 'CA_Search',
            'q' => $question,
        ]);

    }

    // User clicks on a category. Creates a URL based off of the action and then creates a RemoteResults and
    // loads the URL into it.
    public function userCategoryClick($path, $cat)
    {
        $pathToCat = ($path != null && strlen($path) > 0
                ? ($path . '/')
                : '') . $cat;
        $url = $this->formBaseURL() . '&RequestAction=advisor&CatPath=' . urlencode($pathToCat)
            . '&RequestData=CA_CategoryExpand';
        echo $url;

        return $this->urlPost($url);
    }

    // User clicks on a breadcrumb. Creates a URL based off of the action and then creates a RemoteResults and
    // loads the URL into it.
    public function userBreadCrumbClick($path): void
    {
        $this->url = $this->formBaseURL()->withQueryParameters([
            'RequestAction' => 'advisor',
            'CatPath' => $path,
            'RequestData' => 'CA_BreadcrumbSelect',
        ]);
    }

    // @deprecated unknown code
    //    public function _getRequestData($search, $currentPage)
    //    {
    //        $requestData = '';
    //        if ($currentPage > 1) {
    //            $requestData = 'page' . $currentPage;
    //        } elseif ($search) {
    //            $requestData = 'CA_Search';
    //        } else {
    //            $requestData = 'CA_BreadcrumbSelect';
    //        }
    //
    //        return $requestData;
    //    }

    // @deprecated unknown code
    //    public function CA_BreadcrumbClick($path, $pageType = null)
    //    {
    //        $search = request('search') === 'true' || request('search') == true;
    //        $searchQuery = request('q');
    //        $currentPage = (int) request('currentPage') ?? 1;
    //        $catPath = $search && $currentPage > 1
    //            ? '-'.$searchQuery
    //            : $path;
    //        $requestAction = $currentPage > 1
    //            ? 'navbar'
    //            : 'advisor';
    //
    //        if (! empty($pageType) && in_array($pageType, ['shop', 'shop_category'])) {
    //            $opts = $this->getOptions();
    // //            $opts->setToplevelProducts(true);
    //            $this->setOptions($opts);
    //        }
    //
    //        $requestData = $this->_getRequestData($search, $currentPage);
    //        $url = $this->formBaseURL()
    //                         ."&ie=UTF-8&RequestAction={$requestAction}&RequestData={$requestData}"
    //                         .(! empty($catPath) ? "&CatPath={$catPath}" : '').(! empty($searchQuery) ? "&q={$searchQuery}" : '');
    //
    //        return $this->urlPost($url);
    //    }

    // User clicks on a attribute. Creates a URL based off of the action and then creates a RemoteResults and
    // loads the URL into it.
    public function userAttributeClick($path, $attr): void
    {
        $this->url = $this->formBaseURL()->withQueryParameters([
            'RequestAction' => 'advisor',
            'CatPath' => $path,
            'RequestData' => 'CA_AttributeSelected',
            'AttribSel' => $attr,
        ]);
    }

    // User performs a page operation. Creates a URL based off of the action and then creates a RemoteRsults
    // instance and loads the URL into it.
    public function userPageOp($path, $curPage, $pageOp)
    {
        $url = $this->formBaseURL() . '&RequestAction=navbar&CatPath=' . urlencode($path) . '&RequestData='
            . urlencode($pageOp);
        if ($curPage != null && strlen($curPage) > 0) {
            $url .= '&currentpage=' . $curPage;
        }

        return $this->urlPost($url);
    }

    // User requests to go to a specific page. Creates a URL based off of the action and then creates a RemoteResults
    // instance and loads the URL into it.
    public function userGoToPage($path, $pageNumber): void
    {
        $this->url = $this->formBaseURL()->withQueryParameters([
            'RequestAction' => 'navbar',
            'CatPath' => $path,
            'RequestData' => "page{$pageNumber}",
        ]);
    }

    // Sets the protocol.  By default it is http.
    public function setProtocol($protocol)
    {
        $this->m_sProtocol = $protocol;
    }

    // Sets the EasyAsk options to an Options instance
    public function setOptions($val)
    {
        $this->m_options = $val;
    }

    // Gets the current EasyAsk Options
    public function getOptions(): Options
    {
        return $this->m_options;
    }

    // User Post does a http POST. Creates a RemoteResults instance and
    //  Posts the URL to get results from the EasyAsk server.
    /**
     * @throws \Exception
     */
    public function urlPost($url = null): RemoteResults
    {
        // Populate customer options BEFORE anything is baked into the URL,
        // so eap_CustomerID / eap_custNum / eap_custShipTo / eap_curWhsId /
        // eap_altWhsIds / eap_loginId reflect the current session.
        $this->setDefaultOptions();

        // Rebuild the base params from the freshly populated options.
        // Note: formBaseURL() re-assigns $this->url, so the action params
        // built by the user*() methods must be captured from the previously
        // built URL BEFORE formBaseURL() is called.
        $priorUrl = $this->url;

        $baseParams = $this->formBaseURL()->getAllQueryParameters();
        $baseKeys = array_keys($baseParams);

        $sourceUrl = $url !== null ? Url::fromString($url) : $priorUrl;

        // Keep only the action portion (RequestAction / CatPath / RequestData /
        // AttribSel / currentpage); the base params baked into a pre-built URL
        // come from empty options and must be replaced by the fresh ones.
        $actionParams = [];
        foreach ($sourceUrl->getAllQueryParameters() as $actionKey => $actionValue) {
            if (! in_array($actionKey, $baseKeys, true)) {
                $actionParams[$actionKey] = $actionValue;
            }
        }

        $queryParams = array_merge($baseParams, $actionParams);

        $queryParams = $this->injectDefaultScopes($queryParams);

        $filteredQuery = collect($queryParams)->filter(fn($value) => !empty($value))->toArray();

        $this->url = $this->url->withoutQueryParameters()->withQueryParameters($filteredQuery);

        $res = new RemoteResults;

        $res->load($this->url);

        return $res;
    }

    private function injectDefaultScopes(array $queryParams = []): array
    {

        $catPath = $queryParams['CatPath'] ?? '';

        $catPathPrefix = \Sayt::getDefaultCatPath();

        if (empty($catPath)) {
            $queryParams['CatPath'] = trim($catPathPrefix, '/');
        } else {
            // check $catPath has prefix like CatPath, if not, add it
            if (stripos($catPath, $catPathPrefix) === false) {
                $queryParams['CatPath'] = trim($catPathPrefix . '/' . $catPath, '/');
            } else {
                $queryParams['CatPath'] = trim($catPath, '/');
            }
        }

        return $queryParams;
    }
}
