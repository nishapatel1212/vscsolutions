<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\CompanySetting;
use App\Models\JobTypeKeyword;
use App\Models\QuotePriceItem;
use App\Models\Workflow;

class SettingsController extends Controller
{
    public function index()
    {
        $keywordCount = JobTypeKeyword::count();
        $priceItemCount = QuotePriceItem::count();
        $automationRuleCount = AutomationRule::count();
        $workflowCount = Workflow::count();
        $company = CompanySetting::current();

        return view('admin_panel.settings.index', compact('keywordCount', 'priceItemCount', 'automationRuleCount', 'workflowCount', 'company'));
    }
}
