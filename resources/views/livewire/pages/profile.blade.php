<div class="page-heading">
    <div>
        <p class="eyebrow">YOUR ACCOUNT</p>
        <h1>My account</h1>
        <p class="muted">Update your contact details and sign-in credentials.</p>
    </div>
</div>
<div class="content-columns account-columns">
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">PROFILE</p>
                <h2>Personal details</h2>
            </div>
        </div>
        <form wire:submit="saveProfile" class="stack-form">
            <label class="field"
                >First name<input type="text" maxlength="255" wire:model="profileFirstName" autocomplete="given-name" />
                @error ('profileFirstName')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Last name<input type="text" maxlength="255" wire:model="profileLastName" autocomplete="family-name" />
                @error ('profileLastName')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Email address<input type="email" maxlength="255" wire:model="profileEmail" autocomplete="email" />
                @error ('profileEmail')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Username<input type="text" maxlength="32" wire:model="profileUsername" autocomplete="username" />
                @error ('profileUsername')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <button class="button button-primary">Save details</button>
        </form>
    </section>
    <section class="panel form-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">SECURITY</p>
                <h2>Change password</h2>
            </div>
        </div>
        <form wire:submit="changePassword" class="stack-form">
            <label class="field"
                >Current password<input type="password" wire:model="currentPassword" autocomplete="current-password" />
                @error ('currentPassword')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >New password<input
                    type="password"
                    wire:model="newPassword"
                    minlength="12"
                    autocomplete="new-password"
                /><small class="field-hint">Use at least 12 characters.</small>
                @error ('newPassword')
                    <small class="field-error">{{ $message }}</small>
                @enderror
            </label>
            <label class="field"
                >Confirm new password<input
                    type="password"
                    wire:model="newPasswordConfirmation"
                    minlength="12"
                    autocomplete="new-password"
            /></label>
            <button class="button button-primary">Change password</button>
        </form>
    </section>
</div>
<section class="panel summary-panel">
    <p class="eyebrow">YOUR MEMBER ACCOUNT</p>
    <h2>{{ $memberAccount->title_name }} {{ $memberAccount->first_name }} {{ $memberAccount->last_name }}</h2>
    <p>Current balance: <strong>${{ number_format((float) $memberAccount->balance, 2) }}</strong></p>
</section>
<section class="panel table-panel">
    <div class="panel-heading"><div><p class="eyebrow">YOUR BILL</p><h2>Account activity & bill history</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>When</th><th>Activity</th><th>Details</th></tr></thead><tbody>
        @forelse ($accountHistory as $entry)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($entry->timestamp)->format('j M Y, g:i a') }}</td><td>{{ $entry->event_description ?? 'Account activity' }}</td><td>{{ $entry->comment }}</td></tr>
        @empty
            <tr><td colspan="3" class="empty-state">No bill or account activity recorded.</td></tr>
        @endforelse
    </tbody></table></div>
</section>
<section class="panel table-panel">
    <div class="panel-heading"><div><p class="eyebrow">PURCHASE HISTORY</p><h2>Your purchases</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>When</th><th>Product</th></tr></thead><tbody>
        @forelse ($purchaseHistory as $purchase)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($purchase->dtg)->format('j M Y, g:i a') }}</td><td>{{ $purchase->product_name }}</td></tr>
        @empty
            <tr><td colspan="2" class="empty-state">No purchases recorded.</td></tr>
        @endforelse
    </tbody></table></div>
</section>
