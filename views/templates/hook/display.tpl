<div class="weather-plugin-box" style="margin: 20px 0; padding: 15px; border: 1px solid #dcdcdc; background: #f9f9f9; border-radius: 10px; box-shadow: 0 3px 8px rgba(0,0,0,0.12);">
    <h3 style="margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px; display:flex; align-items:center; gap:8px; font-size: 18px;">
        ✈️ Pogoda na wycieczkę
    </h3>

    <div class="row" style="display: flex; gap: 12px;">
        
        <div class="col-md-4" style="flex:1;">
            <div style="background: white; border: 1px solid #e0e7ff; border-radius: 10px; padding: 14px; text-align:center;">
                <div style="font-size: 12px; letter-spacing: 1px; color:#5c6bc0; text-transform: uppercase;">Prognoza na bazie historii</div>
                <div style="font-size: 42px; margin: 8px 0 4px;">
                    {$hist_icon|default:'❔'}
                </div>
                <div style="font-size: 24px; font-weight: 700; color: #333;">
                    {if isset($hist_temp)}{$hist_temp} °C{else}-{/if}
                </div>
                <div style="font-size: 13px; color: #666;">
                    {$hist_desc|default:'Brak danych'}
                </div>
            </div>
        </div>

        <div class="col-md-4" style="flex:1;">
            <div style="background: white; border: 1px solid #d1ecf1; border-radius: 10px; padding: 14px; text-align:center;">
                <div style="font-size: 12px; letter-spacing: 1px; color:#0c5460; text-transform: uppercase;">Aktualnie</div>
                <div style="font-size: 42px; margin: 8px 0 4px;">
                    {$curr_icon|default:'❔'}
                </div>
                <div style="font-size: 24px; font-weight: 700; color: #333;">
                    {if isset($curr_temp)}{$curr_temp} °C{else}-{/if}
                </div>
                <div style="font-size: 13px; color: #666;">
                    {$curr_desc|default:'Brak danych'}
                </div>
            </div>
        </div>
    </div>

    {if $my_error}
        <div style="margin-top: 12px; padding: 10px; background: #fcebea; color: #c53030; border:1px solid #f5c6cb; border-radius: 6px;">
            ⚠️ {$my_error}
        </div>
    {/if}
</div>