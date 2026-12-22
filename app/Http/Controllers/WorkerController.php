<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WorkerController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->tab ?: 'applicant';
        $statusMap = ['applicant' => 'applicant', 'active' => 'active', 'inactive' => 'inactive'];
        $status = $statusMap[$tab] ?? 'applicant';

        $workers = Worker::where('status', $status)
            ->when($request->role, fn($q) => $q->where('role', $request->role))
            ->when($request->day, fn($q) => $q->whereJsonContains('days_available', $request->day))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->where('name', 'like', "%{$request->search}%")
                        ->orWhere('phone', 'like', "%{$request->search}%")
                        ->orWhere('email', 'like', "%{$request->search}%");
                });
            })
            ->latest()
            ->get();

        $expiringSoonCount = Worker::where('status', 'active')
            ->whereNotNull('licence_expiry')
            ->whereBetween('licence_expiry', [now(), now()->addDays(30)])
            ->count();

        return view('admin_panel.workers.index', compact('workers', 'tab', 'expiringSoonCount'));
    }

    public function show($id)
    {
        $worker = Worker::with('jobs')->findOrFail($id);

        return view('admin_panel.workers.show', compact('worker'));
    }

    public function approve($id)
    {
        Worker::findOrFail($id)->update(['status' => 'active']);

        return back()->with('success', 'Worker approved and marked active.');
    }

    public function reject($id)
    {
        Worker::findOrFail($id)->update(['status' => 'rejected']);

        return back()->with('success', 'Applicant rejected.');
    }

    public function update(Request $request, $id)
    {
        $worker = Worker::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'suburb' => 'nullable|string|max:255',
            'role' => 'required|in:electrician,apprentice,trade_assistant',
            'licence_no' => 'nullable|string|max:100',
            'licence_expiry' => 'nullable|date',
            'white_card' => 'nullable|boolean',
            'white_card_no' => 'nullable|string|max:100',
            'employment_type' => 'required|in:casual,abn,either',
            'abn' => 'nullable|string|max:20',
            'days_available' => 'nullable|array',
            'days_available.*' => 'in:mon,tue,wed,thu,fri,sat,sun',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'own_transport' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
            'status' => 'required|in:applicant,active,inactive,rejected',
        ]);

        $validated['white_card'] = $request->boolean('white_card');
        $validated['own_transport'] = $request->boolean('own_transport');

        $worker->update($validated);

        return redirect()->route('workers.show', $worker->id)->with('success', 'Worker updated.');
    }

    public function destroy($id)
    {
        Worker::findOrFail($id)->delete();

        return redirect()->route('workers.index')->with('success', 'Worker deleted.');
    }

    public function downloadCv($id)
    {
        $worker = Worker::findOrFail($id);

        if (!$worker->cv_path || !Storage::disk('local')->exists($worker->cv_path)) {
            abort(404, 'No CV on file for this worker.');
        }

        return Storage::disk('local')->download($worker->cv_path, $worker->name . ' - CV.' . pathinfo($worker->cv_path, PATHINFO_EXTENSION));
    }
}
