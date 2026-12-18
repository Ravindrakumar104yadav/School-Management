<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.school-settings.edit', [
            'school' => School::query()->first() ?? new School(),
            'settings' => SchoolSetting::query()->pluck('value', 'key'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'date_format' => ['required', Rule::in(['Y-m-d', 'd/m/Y', 'm/d/Y'])],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
        ]);

        DB::transaction(function () use ($validated): void {
            School::query()->firstOrNew()->fill([
                'name' => $validated['name'],
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
            ])->save();

            foreach (['timezone', 'date_format', 'currency'] as $key) {
                SchoolSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $validated[$key]],
                );
            }
        });

        return back()->with('status', 'School settings saved.');
    }
}
