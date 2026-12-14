{if $ju_preorder_products}
<section class="ju-home-products ju-home-products--preorder container-md">
  <div class="ju-home-products__heading">
    <div class="ju-home-products__title">
      <span class="material-icons ju-home-products__icon" aria-hidden="true">event</span>
      <div><h2>{l s='Preventas' mod='ju_preorders'}</h2><p>{l s='Descubre los juegos que están por llegar' mod='ju_preorders'}</p></div>
    </div>
    <a class="ju-home-products__all" href="{$ju_preorder_url|escape:'html':'UTF-8'}">{l s='Ver todas las preventas' mod='ju_preorders'} <span class="material-icons" aria-hidden="true">chevron_right</span></a>
  </div>
  <div class="products">
    {foreach from=$ju_preorder_products item=product key=position}
      <div class="ju-preorder-card"><span class="ju-preorder-card__badge">{l s='Preventa' mod='ju_preorders'}</span>
      {include file='catalog/_partials/miniatures/product.tpl' product=$product position=$position}
      </div>
    {/foreach}
  </div>
</section>
{/if}
