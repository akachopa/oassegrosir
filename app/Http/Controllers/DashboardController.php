<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Halaman "Hari Ini". KPI akan terisi setelah modul transaksi tersedia;
     * struktur kartu disiapkan sejak foundation agar layout stabil.
     */
    public function index(): Response
    {
        return Inertia::render('Dashboard/Index', [
            'kpis' => [
                ['key' => 'sales', 'label' => 'Penjualan', 'value' => null, 'format' => 'currency'],
                ['key' => 'transactions', 'label' => 'Transaksi', 'value' => null, 'format' => 'number'],
                ['key' => 'gross_profit', 'label' => 'Gross Profit', 'value' => null, 'format' => 'currency'],
                ['key' => 'food_cost', 'label' => 'Food Cost', 'value' => null, 'format' => 'percentage'],
                ['key' => 'waste', 'label' => 'Waste', 'value' => null, 'format' => 'currency'],
                ['key' => 'cash_variance', 'label' => 'Selisih Kas', 'value' => null, 'format' => 'currency'],
            ],
            'attentions' => [],
        ]);
    }
}
