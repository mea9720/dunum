<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = [
            'site_name'                 => Setting::getValue('site_name', 'دُنُم لإدارة العقارات'),
            'default_currency'          => Setting::getValue('default_currency', 'SYP'),
            'auto_expire_reservations'  => Setting::getValue('auto_expire_reservations', '1') === '1',
            'maintenance_mode'          => Setting::getValue('maintenance_mode', '0') === '1',
        ];

        return Inertia::render('Admin/Settings', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name'                => 'required|string|max:255',
            'default_currency'         => 'required|string|max:10',
            'auto_expire_reservations' => 'required|boolean',
            'maintenance_mode'         => 'required|boolean',
        ]);

        Setting::setValue('site_name', $data['site_name']);
        Setting::setValue('default_currency', $data['default_currency']);
        Setting::setValue('auto_expire_reservations', $data['auto_expire_reservations'] ? '1' : '0');
        Setting::setValue('maintenance_mode', $data['maintenance_mode'] ? '1' : '0');

        return back()->with('success', 'تم حفظ الإعدادات بنجاح');
    }
}
