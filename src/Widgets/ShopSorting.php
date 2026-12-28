<?php

namespace Amplify\System\Sayt\Widgets;

use Amplify\Frontend\Abstracts\BaseComponent;
use Amplify\System\Sayt\Classes\RemoteResults;
use Closure;
use Illuminate\Contracts\View\View;

class ShopSorting extends BaseComponent
{
    private RemoteResults $pagination;

    /**
     * Create a new component instance.
     *
     * @throws \ErrorException
     */
    public function __construct(
        public bool $render = true,
        public string $label = '',
        public string $placeholder = ''
    )
    {
        parent::__construct();

        $this->pagination = store()->eaProductsData;
    }

    /**
     * Whether the component should be rendered
     */
    public function shouldRender(): bool
    {
        if (! $this->render) {
            return false;
        }

        return config('amplify.sayt.enabled', true) && !$this->pagination->noResultFound();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $extraQuery = [
            $this->pagination->getCurrentSeoPath(),
            'per_page' => results_per_page(),
            'view' => active_shop_view(),
        ];

        $options = eaResultSortBy();

        $current = results_order_by();

        $currentSortLabel = $options[$current] ?? 'Relevance';

        return view('sayt::shop-sort-option', compact('extraQuery', 'currentSortLabel', 'current'));
    }

    public function htmlAttributes(): string
    {
        $this->attributes = $this->attributes->class(['shop-toolbar-sort-option']);

        return parent::htmlAttributes();
    }
}
