<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Send debt summary notification
     */
    public function sendDebt(\App\Models\Santri $santri)
    {
        $result = $this->whatsAppService->sendDebtSummary($santri);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->with('error', 'Gagal mengirim notifikasi: ' . $result['message']);
        }
    }
}
