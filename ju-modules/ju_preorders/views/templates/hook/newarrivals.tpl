{if $ju_new_products}
<section class="ju-home-products ju-home-products--new container-md">
  <div class="ju-home-products__heading">
    <div class="ju-home-products__title">
      <span class="material-icons ju-home-products__icon" aria-hidden="true">new_releases</span>
      <div><h2>{l s='Últimas novedades' mod='ju_preorders'}</h2><p>{l s='Descubre las últimas incorporaciones' mod='ju_preorders'}</p></div>
    </div>
    <a class="ju-home-products__all" href="{$ju_new_url|escape:'html':'UTF-8'}">{l s='Ver todas las novedades' mod='ju_preorders'} <span class="material-icons" aria-hidden="true">chevron_right</span></a>
  </div>
  <div class="products">
    {foreach from=$ju_new_products item=product key=position}
      
      {include file='catalog/_partials/miniatures/product.tpl' product=$product position=$position}
      
    {/foreach}
  </div>
</section>
{/if}
