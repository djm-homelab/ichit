<div class="page-heading">
    <div>
        <p class="eyebrow">CLUB CONFIGURATION</p>
        <h1>Settings</h1>
        <p class="muted">Configure the club name and balance warning levels.</p>
    </div>
</div>
<section class="panel settings-panel">
    <form wire:submit="saveSettings" class="settings-grid">
        <label class="field"
            >Club or unit name<input type="text" maxlength="32" wire:model="unitName" />
            @error ('unitName')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
        <div class="settings-group">
            <p class="eyebrow">MEMBER BALANCE THRESHOLDS</p>
            @foreach (['member_green' => 'Green below', 'member_notice' => 'Notice at', 'member_warning' => 'Warning at'] as $key => $label)
                <label class="field"
                    >{{ $label }}<span class="money-input"
                        ><span>$</span
                        ><input type="number" min="0" max="999.99" step="0.01" wire:model="settings.{{ $key }}" /></span
                ></label>
            @endforeach
        </div>
        <div class="settings-group">
            <p class="eyebrow">STOCK THRESHOLDS</p>
            @foreach (['stock_green' => 'Healthy above', 'stock_notice' => 'Low stock below', 'stock_warning' => 'Critical below'] as $key => $label)
                <label class="field"
                    >{{ $label }}<input type="number" min="0" max="999.99" step="0.01" wire:model="settings.{{ $key }}"
                /></label>
            @endforeach
        </div>
        <label class="field"
            >Fortnightly subscription amount<span class="money-input"
                ><span>$</span><input type="number" min="0" max="999.99" step="0.01" wire:model="settings.subs_amount"
            /></span>
            @error ('settings.subs_amount')
                <small class="field-error">{{ $message }}</small>
            @enderror
        </label>
        <div class="settings-actions"><button class="button button-primary">Save settings</button></div>
    </form>
</section>
<section class="panel notice-panel">
    <strong>Data and access</strong>
    <p>iChit connects directly to the configured MySQL database. Only administrators can change club-wide settings or manage member access.</p>
</section>
