<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $settings = SchoolSetting::query()->pluck('value', 'key');
        $timezone = $settings['timezone'] ?? config('app.timezone');

        return view('admin.dashboard', [
            'school' => School::query()->first(),
            'schoolDate' => now()->timezone($timezone)->format($settings['date_format'] ?? 'l, F j, Y'),
        ]);
    }
}
