<li class="shop-category-item">
    <a href="{{ $redirectPage($category) }}">
        {!! $category->getName() !!}
    </a>
    @if($displayProductCount && $category->getProductCount() >= 0)
        <span class="text-muted">({{ $category->getProductCount() }})</span>
    @endif
</li>
