<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $students = $this->students()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false)->where('pending_approval', false))
            ->when($status === 'pending', fn ($q) => $q->where('pending_approval', true))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.students.index', compact('students', 'search', 'status'));
    }

    public function create()
    {
        return view('admin.students.form', ['student' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // The Admin never knows a student's password; the student sets it through a one-time link.
        $student = new User($data + ['password' => Str::random(40)]);
        $student->role = User::ROLE_STUDENT;
        $student->save();
        AuditLog::record('account.created', "Created student account #{$student->id}");

        return redirect()->route('admin.students.show', $student->id)
            ->with('status', 'Account created. Give the student the setup link below.')
            ->with('reset_link', $this->resetLink($student));
    }

    public function show(string $id)
    {
        return view('admin.students.show', ['student' => $this->find($id)]);
    }

    public function edit(string $id)
    {
        return view('admin.students.form', ['student' => $this->find($id)]);
    }

    public function update(Request $request, string $id)
    {
        $student = $this->find($id);
        $student->update($this->validated($request, $student));
        AuditLog::record('account.updated', "Updated student account #{$student->id}");

        return redirect()->route('admin.students.show', $student->id)->with('status', 'Account updated.');
    }

    public function toggle(string $id)
    {
        $student = $this->find($id);
        $activate = ! $student->is_active;
        $student->forceFill(['is_active' => $activate, 'pending_approval' => false])->save();

        if (! $activate) {
            $student->endSessions();
        }
        AuditLog::record($activate ? 'account.activated' : 'account.deactivated', ($activate ? 'Activated' : 'Deactivated')." student account #{$student->id}");

        return back()->with('status', $activate ? 'Account activated.' : 'Account deactivated.');
    }

    public function reset(string $id)
    {
        $student = $this->find($id);
        AuditLog::record('account.password_reset', "Initiated password reset for student account #{$student->id}");

        return back()->with('status', 'Reset link created. Share it privately with the student.')
            ->with('reset_link', $this->resetLink($student));
    }

    public function export()
    {
        AuditLog::record('account.exported', 'Exported the student account list as CSV');

        // Cells starting with these characters could run as spreadsheet formulas.
        $safe = fn (string $v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Status', 'Created'], escape: '');
            foreach ($this->students()->orderBy('name')->cursor() as $s) {
                fputcsv($out, [$safe($s->name), $safe($s->email), $s->statusLabel(), $s->created_at->toDateString()], escape: '');
            }
            fclose($out);
        }, 'students.csv', ['Content-Type' => 'text/csv']);
    }

    private function students()
    {
        return User::query()->where('role', User::ROLE_STUDENT);
    }

    private function find(string $id): User
    {
        return $this->students()->findOrFail($id);
    }

    private function validated(Request $request, ?User $student = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($student?->id)],
        ]);
    }

    private function resetLink(User $student): string
    {
        return route('password.reset', ['token' => Password::createToken($student), 'email' => $student->email]);
    }
}
