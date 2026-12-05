<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Career;
use App\Models\CareerGoal;
use App\Models\Setting;
use App\Models\User;
use App\Services\CareerMatcher;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $students = fn () => User::where('role', User::ROLE_STUDENT);
        $counts = [
            'Active' => $students()->where('is_active', true)->count(),
            'Inactive' => $students()->where('is_active', false)->where('pending_approval', false)->count(),
            'Pending approval' => $students()->where('pending_approval', true)->count(),
        ];

        return view('admin.dashboard', [
            'total' => $students()->count(),
            'counts' => $counts,
            'careerCount' => Career::count(),
            'goals' => CareerGoal::with('career')->get()->countBy(fn ($g) => $g->career->title)->sortDesc()->take(5),
            'logs' => AuditLog::with('user')->latest('id')->take(8)->get(),
        ]);
    }

    public function logs()
    {
        return view('admin.logs', ['logs' => AuditLog::with('user')->latest('id')->paginate(25)]);
    }

    public function settings()
    {
        return view('admin.settings', ['registration' => Setting::registrationEnabled(), 'rules' => app(CareerMatcher::class)->rules()]);
    }

    public function saveRules(Request $request)
    {
        $data = $request->validate([
            'required_weight' => 'required|integer|between:1,10',
            'preferred_weight' => 'required|integer|between:1,10|lte:required_weight',
            'band_strong' => 'required|integer|between:3,100|gt:band_moderate',
            'band_moderate' => 'required|integer|between:2,99|gt:band_developing',
            'band_developing' => 'required|integer|between:1,98',
        ]);
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        AuditLog::record('settings.matching_rules', 'Updated career matching rules');

        return back()->with('status', 'Matching rules saved.');
    }

    public function saveSettings(Request $request)
    {
        $enabled = $request->validate(['self_registration' => 'required|boolean'])['self_registration'];
        Setting::updateOrCreate(['key' => 'self_registration'], ['value' => $enabled ? '1' : '0']);
        AuditLog::record('settings.updated', 'Student self-registration '.($enabled ? 'enabled' : 'disabled'));

        return back()->with('status', 'Settings saved.');
    }
}
