<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;

trait SettingsActions
{
    public function saveSettings(): void
    {
        abort_unless(auth()->user()->is_admin, 403);

        $this->validate([
            'unitName' => ['required', 'string', 'max:32'],
            'settings.member_green' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.member_notice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.member_warning' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_green' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_notice' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.stock_warning' => ['required', 'numeric', 'min:0', 'max:999.99'],
            'settings.subs_amount' => ['required', 'numeric', 'min:0', 'max:999.99'],
        ]);

        foreach ([
            'member_green', 'member_notice', 'member_warning',
            'stock_green', 'stock_notice', 'stock_warning', 'subs_amount',
        ] as $key) {
            if (array_key_exists($key, $this->settings)) {
                $value = $this->settings[$key];
                DB::table('settings')->where('title', $key)->update(['value' => $value]);
            }
        }

        if (DB::table('unit_name')->exists()) {
            DB::table('unit_name')->limit(1)->update(['name' => $this->unitName]);
        } else {
            DB::table('unit_name')->insert(['name' => $this->unitName]);
        }

        session()->flash('notice', 'Settings saved.');
    }
}
