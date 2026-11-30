<?php

namespace App\Http\Controllers\SocioeconomicBenefits;

use App\Http\Controllers\Controller;

class ReportsController extends Controller
{
    public function index(SocioeconomicBenefitsDashboardController $dashboard)
    {
        return view(
            'socioeconomic_benefits.reports.index',
            $dashboard->chartData(),
        );

    }
}
