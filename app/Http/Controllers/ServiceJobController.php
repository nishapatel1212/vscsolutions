<?php

namespace App\Http\Controllers;

use App\Jobs\SendSmsJob;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\ServiceJob;
use App\Models\Worker;
use App\Services\Notifications\WorkflowEngine;
use Illuminate\Http\Request;

class ServiceJobController extends Controller
{
    public function index(Request $request)
    {
        $jobs = ServiceJob::with('customer', 'quote')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('scheduled_date')
            ->get();

        return view('admin_panel.jobs.index', compact('jobs'));
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $quotes = Quote::where('type', '!=', 'invoice')->latest()->get();

        $selectedQuoteId = $request->query('quote_id');
        $selectedCustomerId = $request->query('customer_id');

        return view('admin_panel.jobs.create', compact('customers', 'quotes', 'selectedQuoteId', 'selectedCustomerId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'quote_id' => 'nullable|exists:quotes,id',
            'title' => 'required|string|max:255',
            'scheduled_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'technician' => 'nullable|string|max:255',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        ServiceJob::create($request->all());

        return redirect()->route('jobs.index')->with('success', 'Job scheduled successfully.');
    }

    public function edit($id)
    {
        $job = ServiceJob::with('workers')->findOrFail($id);
        $customers = Customer::orderBy('name')->get();
        $quotes = Quote::where('type', '!=', 'invoice')->latest()->get();

        $weekday = strtolower($job->scheduled_date->format('D')); // mon, tue, ...
        $availableWorkers = Worker::where('status', 'active')
            ->where(function ($q) use ($weekday) {
                $q->whereNull('days_available')
                    ->orWhereJsonContains('days_available', $weekday);
            })
            ->orderBy('name')
            ->get();

        return view('admin_panel.jobs.edit', compact('job', 'customers', 'quotes', 'availableWorkers'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'quote_id' => 'nullable|exists:quotes,id',
            'title' => 'required|string|max:255',
            'scheduled_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'technician' => 'nullable|string|max:255',
            'status' => 'required|in:scheduled,in_progress,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $job = ServiceJob::findOrFail($id);
        $wasCompleted = $job->status === 'completed';

        $job->update($request->all());

        if (!$wasCompleted && $job->status === 'completed') {
            app(WorkflowEngine::class)->startAllFor('job_completed', $job);
        }

        return redirect()->route('jobs.index')->with('success', 'Job updated successfully.');
    }

    public function destroy($id)
    {
        ServiceJob::findOrFail($id)->delete();

        return redirect()->route('jobs.index')->with('success', 'Job deleted.');
    }

    public function calendar()
    {
        return view('admin_panel.jobs.calendar');
    }

    public function calendarEvents(Request $request)
    {
        $jobs = ServiceJob::with('customer')
            ->whereBetween('scheduled_date', [$request->query('start'), $request->query('end')])
            ->get();

        $colors = [
            'scheduled' => '#2563eb',
            'in_progress' => '#b45309',
            'completed' => '#1a7f45',
            'cancelled' => '#c0392b',
        ];

        $events = $jobs->map(function ($job) use ($colors) {
            $date = $job->scheduled_date->format('Y-m-d');

            return [
                'id' => $job->id,
                'title' => $job->title
                    . ($job->technician ? ' · ' . $job->technician : '')
                    . ($job->customer ? ' — ' . $job->customer->name : ''),
                'start' => $job->start_time ? $date . 'T' . $job->start_time : $date,
                'end' => $job->end_time ? $date . 'T' . $job->end_time : null,
                'allDay' => !$job->start_time,
                'color' => $colors[$job->status] ?? '#6b7280',
                'url' => route('jobs.edit', $job->id),
                'extendedProps' => [
                    'status' => $job->status,
                    'technician' => $job->technician,
                ],
            ];
        });

        return response()->json($events);
    }

    /**
     * Only active workers available on the job's scheduled weekday are
     * offered — see edit.blade.php's picker.
     */
    public function assignWorker(Request $request, $id)
    {
        $job = ServiceJob::findOrFail($id);

        $validated = $request->validate([
            'worker_id' => 'required|exists:workers,id',
            'date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'hours' => 'nullable|numeric|min:0|max:24',
            'pay_rate' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'notify_sms' => 'nullable|boolean',
        ]);

        $worker = Worker::where('status', 'active')->findOrFail($validated['worker_id']);

        $job->workers()->syncWithoutDetaching([
            $worker->id => [
                'date' => $validated['date'],
                'start_time' => $validated['start_time'] ?? null,
                'hours' => $validated['hours'] ?? null,
                'pay_rate' => $validated['pay_rate'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ],
        ]);

        if ($request->boolean('notify_sms') && $worker->phone) {
            $message = "Job: {$job->title}. Date: {$validated['date']}"
                . (!empty($validated['start_time']) ? " at {$validated['start_time']}" : '')
                . ($job->customer ? ". Site: {$job->customer->name}" : '');

            SendSmsJob::dispatch($worker->phone, $message);
        }

        return back()->with('success', "{$worker->name} assigned to this job.");
    }

    public function unassignWorker($id, $workerId)
    {
        $job = ServiceJob::findOrFail($id);
        $job->workers()->detach($workerId);

        return back()->with('success', 'Worker removed from this job.');
    }

    public function reschedule(Request $request, $id)
    {
        $request->validate([
            'scheduled_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i:s,H:i',
            'end_time' => 'nullable|date_format:H:i:s,H:i',
        ]);

        $job = ServiceJob::findOrFail($id);
        $job->update($request->only('scheduled_date', 'start_time', 'end_time'));

        return response()->json(['success' => true]);
    }
}
