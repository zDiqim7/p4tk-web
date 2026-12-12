<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBusinessSettingsRequest;
use App\Models\BusinessSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class BusinessSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => BusinessSetting::query()->firstOrFail(),
        ]);
    }

    public function update(UpdateBusinessSettingsRequest $request): RedirectResponse
    {
        $settings = BusinessSetting::query()->firstOrFail();
        $settings->update($request->validated());

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan bisnis berhasil diperbarui.');
    }
}
