<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Modules\Activity\ActivityLog;
use App\Modules\Bookings\BookingService;
use App\Modules\Companies\CompanyRepository;
use App\Modules\Invoices\InvoiceRepository;

/**
 * Dashboard: ringkasan untuk pengguna perusahaan (/dashboard) dan admin KAI (/admin).
 */
final class DashboardController
{
    public function company(Request $request): string
    {
        (new BookingService())->expireStale();
        $companyId = Auth::companyId();
        $repo = new DashboardRepository();

        return View::render('Dashboard::company', [
            'title'    => 'Beranda',
            'pageCss'  => 'booking',
            'company'  => (new CompanyRepository())->find($companyId),
            'kpis'     => $repo->companyKpis($companyId),
            'billing'  => (new InvoiceRepository())->summary($companyId),
            'trips'    => $repo->upcomingTrips($companyId),
            'programs' => $repo->activePrograms($companyId),
            'activity' => ActivityLog::latest($companyId, 6),
        ]);
    }

    public function kai(Request $request): string
    {
        (new BookingService())->expireStale();
        $repo = new DashboardRepository();

        return View::render('Dashboard::kai', [
            'title'     => 'Dashboard Sales B2B',
            'pageCss'   => 'booking',
            'kpis'      => $repo->kaiKpis(),
            'payments'  => $repo->waitingPayments(),
            'companies' => $repo->pendingCompanies(),
            'load'      => $repo->upcomingLoad(),
            'activity'  => ActivityLog::latest(null, 8),
        ]);
    }
}
