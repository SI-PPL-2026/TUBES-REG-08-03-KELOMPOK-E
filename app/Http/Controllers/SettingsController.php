<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $settings = AppSetting::query()->find(1) ?? new AppSetting([
            'report_default_direction' => 'in',
            'report_default_grouping' => 'monthly',
        ]);

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = $request->validate([
            'report_default_direction' => ['required', Rule::in(['all', 'in', 'out'])],
            'report_default_grouping' => ['required', Rule::in(['monthly', 'daily'])],
        ]);

        $setting = AppSetting::query()->find(1) ?? new AppSetting;
        $setting->id = 1;
        $setting->fill($settings)->save();

        return redirect()->route('settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
