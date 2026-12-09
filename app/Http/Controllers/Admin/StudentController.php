<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->string('q')->toString());

        $students = User::where('role', 'student')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")
            ))
            ->orderBy('name')
            ->simplePaginate(15)
            ->withQueryString();

        // What each student on this page has spent this month
        $spent = DB::table('expenses')
            ->whereIn('user_id', $students->pluck('id'))
            ->whereDate('spent_on', '>=', now()->startOfMonth()->toDateString())
            ->whereDate('spent_on', '<=', now()->endOfMonth()->toDateString())
            ->selectRaw('user_id, SUM(amount) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        return view('admin.students', [
            'students' => $students,
            'spent'    => $spent,
            'search'   => $search,
        ]);
    }

    public function create()
    {
        return view('admin.student-form', [
            'student'  => null,
            'colleges' => config('estudyantipid.colleges'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'college'  => ['required', Rule::in(config('estudyantipid.colleges'))],
            'password' => ['required', PasswordRule::min(8)],
        ], [], ['password' => 'temporary password']);

        // Role is set here, never read from the request.
        $student = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'college'  => $data['college'],
            'password' => $data['password'], // hashed by the User model cast
            'role'     => 'student',
        ]);

        ActivityLog::record($student->name . ' added');

        return redirect()->route('admin.students');
    }

    public function edit(User $student)
    {
        $this->ensureStudent($student);

        return view('admin.student-form', [
            'student'  => $student,
            'colleges' => config('estudyantipid.colleges'),
        ]);
    }

    public function update(Request $request, User $student)
    {
        $this->ensureStudent($student);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'college'  => ['required', Rule::in(config('estudyantipid.colleges'))],
            'password' => ['nullable', PasswordRule::min(8)],
        ], [], ['password' => 'new password']);

        $student->fill(Arr::only($data, ['name', 'email', 'college']));

        if (! empty($data['password'])) {
            $student->forceFill(['password' => $data['password']]); // hashed by the User model cast
        }

        $student->save();

        ActivityLog::record($student->name . ' updated');

        return redirect()->route('admin.students');
    }

    /** Permanently deletes the student and everything they logged (expenses, goals, messages). */
    public function destroy(User $student)
    {
        $this->ensureStudent($student);

        ActivityLog::record($student->name . ' deleted');

        $student->delete();

        return redirect()->route('admin.students');
    }

    /** Suspend an active student, or reinstate a suspended one. */
    public function toggle(User $student)
    {
        $this->ensureStudent($student);

        $suspending = $student->suspended_at === null;

        $student->forceFill(['suspended_at' => $suspending ? now() : null])->save();

        ActivityLog::record($student->name . ($suspending ? ' suspended' : ' reinstated'));

        return back();
    }

    /** These pages only ever manage students, never admins. */
    private function ensureStudent(User $student): void
    {
        abort_unless($student->role === 'student', 404);
    }
}
