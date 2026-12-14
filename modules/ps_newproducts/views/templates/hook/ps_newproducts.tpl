{** For the full copyright and license information, see LICENSE.md. *}
{if $products}
<section class="ps-newproducts ju-home-products ju-home-products--new container-md">
  <div class="ju-home-products__heading">
    <div class="ju-home-products__title">
      <span class="material-icons ju-home-products__icon" aria-hidden="true">new_releases</span>
      <div><h2>{l s='Latest arrivals' d='Shop.Theme.Catalog'}</h2></div>
    </div>
    <a class="ju-home-products__all" href="{$allNewProductsLink|escape:'html':'UTF-8'}">{l s='All new products' d='Shop.Theme.Catalog'} <span class="material-icons" aria-hidden="true">chevron_right</span></a>
  </div>
  {include file='catalog/_partials/productlist.tpl' products=$products}
</section>
{/if}
