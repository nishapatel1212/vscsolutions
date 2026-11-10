<?php

namespace App\Http\Controllers\Portal;

use App\Models\EarthTestingItem;
use App\Models\SafetyCheckReport;
use Barryvdh\DomPDF\Facade\Pdf;

class PortalReportController extends PortalController
{
    public function index()
    {
        $reports = SafetyCheckReport::where('customer_id', $this->customer()->id)
            ->latest('report_date')
            ->get();

        return view('portal.reports.index', compact('reports'));
    }

    public function show(SafetyCheckReport $report)
    {
        $this->authorizeCustomer('portalView', $report);

        return view('portal.reports.show', ['data' => $report]);
    }

    public function pdf(SafetyCheckReport $report)
    {
        $this->authorizeCustomer('portalView', $report);

        $data = $report;
        $eAllLeft = EarthTestingItem::where('section', 'left')->get();
        $eAllRight = EarthTestingItem::where('section', 'right')->get();

        $pdf = Pdf::loadView('admin_panel.safety_check_report.pdf', compact('data', 'eAllLeft', 'eAllRight'))
            ->setPaper('A4', 'portrait');

        return $pdf->download('safety-check-report-' . $report->id . '.pdf');
    }
}
