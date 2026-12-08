<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::getAll();
        return view('settings.index', compact('settings'));
    }

    public function whatsapp()
    {
        $settings = Setting::getAll();
        return view('settings.whatsapp', compact('settings'));
    }

    public function updateWhatsapp(Request $request)
    {
        $request->validate([
            'whatsapp_status' => 'nullable|in:active,inactive',
            'whatsapp_token'  => 'nullable|string|max:500',
            'whatsapp_footer' => 'nullable|string',
        ]);

        try {
            Setting::set('whatsapp_status', $request->whatsapp_status ?? 'inactive');
            Setting::set('whatsapp_token', $request->whatsapp_token);
            Setting::set('whatsapp_footer', $request->whatsapp_footer);

            Cache::forget('all_settings');
            Setting::clearCache();

            return redirect()->back()->with('success', 'Pengaturan WhatsApp berhasil disimpan!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menyimpan: ' . $e->getMessage()]);
        }
    }

    public function update(Request $request)
    {
        // Debug
        Log::info('Settings update request', [
            'has_file' => $request->hasFile('logo'),
            'all_data' => $request->all(),
        ]);

        $request->validate([
            'app_name' => 'required|string|max:255',
            'pesantren_name' => 'required|string|max:255',
            'pesantren_address' => 'nullable|string',
            'kota' => 'nullable|string|max:100',
            'pesantren_phone' => 'nullable|string|max:50',
            'pesantren_email' => 'nullable|email|max:255',
            'footer_text' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            // Update text settings
            Setting::set('app_name', $request->app_name);
            Setting::set('pesantren_name', $request->pesantren_name);
            Setting::set('pesantren_address', $request->pesantren_address);
            Setting::set('kota', $request->kota);
            Setting::set('pesantren_phone', $request->pesantren_phone);
            Setting::set('pesantren_email', $request->pesantren_email);
            Setting::set('footer_text', $request->footer_text);

            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo
                $oldLogo = Setting::get('logo');
                if ($oldLogo && $oldLogo !== '' && Storage::disk('public')->exists($oldLogo)) {
                    Storage::disk('public')->delete($oldLogo);
                }

                // Store new logo
                $logoPath = $request->file('logo')->store('logos', 'public');
                Setting::set('logo', $logoPath);
            }

            // Clear cache
            Cache::forget('setting_logo');
            Cache::forget('all_settings');
            Setting::clearCache();

            return redirect()->back()->with('success', 'Pengaturan berhasil disimpan!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menyimpan pengaturan: ' . $e->getMessage()]);
        }
    }

    public function deleteLogo()
    {
        try {
            // Get logo path
            $logoPath = Setting::get('logo');

            // Delete physical file if exists
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }

            // Set logo to null (don't delete record)
            Setting::set('logo', '');

            // Clear all cache
            Cache::forget('setting_logo');
            Cache::forget('all_settings');
            Cache::flush();

            return redirect()->back()->with('success', 'Logo berhasil dihapus!');
        } catch (\Exception $e) {
            Log::error('Delete logo error: ' . $e->getMessage());
            return redirect()->back()->withErrors(['error' => 'Gagal menghapus logo: ' . $e->getMessage()]);
        }
    }
}
