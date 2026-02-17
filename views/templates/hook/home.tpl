{if isset($pogoda_city) && $pogoda_city}
<div class="pogoda-widget">
  <p class="pogoda-title">{l s='Weather in' mod='pogoda'} {$pogoda_city|escape:'html':'UTF-8'}</p>
  <p class="pogoda-placeholder">{l s='TODO: fetch and render live weather.' mod='pogoda'}</p>
</div>
{/if}

