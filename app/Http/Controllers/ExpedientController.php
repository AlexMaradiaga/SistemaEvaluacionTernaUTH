<?php

namespace App\Http\Controllers;

use App\Models\AdvisorySession;
use App\Models\Expedient;
use App\Models\User;
use App\Services\Rubrics;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExpedientController extends Controller
{
    private const EVALUATOR_ACCOUNT_ROLES = ['teacher', 'admin'];

    public function index(Request $request)
    {
        $user = $request->user();
        $admin = $user->role === 'admin';
        $term = trim($request->string('q')->limit(150)->toString());
        $query = Expedient::with('evaluations:id,expedient_id,role,finalized_at')
            ->when(! $admin, fn ($query) => $query->where(function ($query) use ($user): void {
                $query->where('professional_id', $user->id)->orWhere('technical_id', $user->id)->orWhere('jury_id', $user->id);
            }))
            ->when($term !== '', fn ($query) => $query->where(function ($query) use ($term): void {
                $query->whereLike('student', "%{$term}%")
                    ->orWhereLike('account', "%{$term}%")
                    ->orWhereLike('topic', "%{$term}%");
            }));
        $records = $query->latest()->orderByDesc('id')->paginate(15)->withQueryString()->through(
            fn (Expedient $record) => [
                ...$record->only('id', 'student', 'account', 'career', 'topic', 'defense_date'),
                'roles' => $admin ? Expedient::ROLES : $record->rolesFor($user),
                'finalized' => $record->evaluations->whereNotNull('finalized_at')
                    ->whereIn('role', $admin ? Expedient::ROLES : $record->rolesFor($user))->count(),
            ]
        );

        return Inertia::render('Dashboard', [
            'records' => $records,
            'search' => $term,
            'teachers' => $admin ? $this->evaluatorOptions() : [],
        ]);
    }

    public function teachers(Request $request)
    {
        $this->requireAdmin($request);

        return Inertia::render('Teachers', ['teachers' => User::where('role', 'teacher')->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function createTeacher(Request $request)
    {
        $this->requireAdmin($request);
        $request->merge(['email' => strtolower(trim($request->string('email')->toString()))]);
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'email' => 'required|email|max:200|unique:users,email',
            'password' => $this->teacherPasswordRules(),
        ]);
        User::forceCreate([...$data, 'password' => Hash::make($data['password']), 'role' => 'teacher']);

        return back()->with('notice', 'Docente registrado.');
    }

    public function updateTeacherPassword(Request $request, User $teacher)
    {
        $this->requireAdmin($request);
        abort_unless($teacher->role === 'teacher', 404);

        $data = $request->validate(['password' => $this->teacherPasswordRules()]);
        $teacher->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => null,
        ])->save();

        return back()->with('notice', 'Contraseña del docente actualizada.');
    }

    public function create(Request $request)
    {
        $this->requireAdmin($request);
        $expedient = Expedient::create($this->header($request));

        return to_route('expedients.show', $expedient)->with('notice', 'Expediente creado.');
    }

    public function update(Request $request, Expedient $expedient)
    {
        $this->requireAdmin($request);
        $data = $this->header($request);

        DB::transaction(function () use ($expedient, $data): void {
            if (array_key_exists('defense_date', $data) && $data['defense_date'] === null
                && $expedient->evaluations()->where('role', 'jury')->whereNotNull('finalized_at')->exists()) {
                throw ValidationException::withMessages(['defense_date' => 'La defensa ya está evaluada y requiere una fecha.']);
            }
            foreach (Expedient::ROLES as $role) {
                $field = $role.'_id';
                if ((int) $data[$field] === (int) $expedient->$field) {
                    continue;
                }
                if ($expedient->evaluations()->where('role', $role)->exists() || $expedient->sessions()->where('role', $role)->exists()) {
                    throw ValidationException::withMessages([$field => 'El docente ya registró información en esta asignación.']);
                }
            }

            $expedient->update($data);
        });

        return back()->with('notice', 'Encabezado actualizado.');
    }

    public function show(Request $request, Expedient $expedient)
    {
        $admin = $request->user()->role === 'admin';
        $assignedRoles = $expedient->rolesFor($request->user());
        $roles = $admin ? Expedient::ROLES : $assignedRoles;
        abort_if($roles === [], 403);
        $evaluations = $expedient->evaluations()->whereIn('role', $roles)->get()->keyBy('role');
        $authorizedDocumentTypes = collect($roles)->flatMap(fn ($role) => [$role.'-docx', $role.'-xlsx']);

        return Inertia::render('Expedient', [
            'record' => $expedient->load('professional:id,name', 'technical:id,name', 'jury:id,name'),
            'roles' => $roles,
            'assignedRoles' => $assignedRoles,
            'rubrics' => Rubrics::all(),
            'sessions' => $expedient->sessions()->whereIn('role', $roles)->orderBy('held_on')->orderBy('starts_at')->get(),
            'evaluations' => (object) $evaluations->all(),
            'advisorTotals' => ($admin || in_array('jury', $roles, true)) ? $this->advisorTotals($expedient) : [],
            'teachers' => $admin ? $this->evaluatorOptions() : [],
            'sharepoint' => filled(config('services.sharepoint.drive')),
            'documents' => DB::table('document_exports')->where('expedient_id', $expedient->id)->whereIn('type', $authorizedDocumentTypes)
                ->orderByDesc('id')->get(['type', 'filename', 'web_url']),
        ]);
    }

    public function saveSession(Request $request, Expedient $expedient, string $role, ?AdvisorySession $session = null)
    {
        $this->requireAssignment($request, $expedient, $role);
        abort_if($role === 'jury', 404);
        $data = $request->validate([
            'held_on' => 'required|date_format:Y-m-d',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i|after:starts_at',
            'review' => 'required|string|max:4000',
            'observations' => 'nullable|string|max:4000',
        ]);

        if ($session) {
            abort_unless((int) $session->expedient_id === $expedient->id && $session->role === $role && (int) $session->advisor_id === $request->user()->id, 404);
            $session->update($data);
        } else {
            $expedient->sessions()->create([...$data, 'role' => $role, 'advisor_id' => $request->user()->id]);
        }

        return back()->with('notice', 'Sesión de asesoría guardada.');
    }

    public function saveEvaluation(Request $request, Expedient $expedient, string $role)
    {
        $this->requireAssignment($request, $expedient, $role);
        $criteria = Rubrics::all()[$role]['criteria'];
        $finalize = $request->boolean('finalize');
        $rules = ['scores' => 'required|array|size:'.count($criteria), 'revision' => 'required|integer|min:0', 'finalize' => 'required|boolean'];
        $attributes = [];
        foreach ($criteria as $index => $criterion) {
            $key = 'scores.'.$index;
            $rules[$key] = [$finalize ? 'required' : 'present', ...($finalize ? [] : ['nullable']), 'integer', 'min:'.$criterion['min'], 'max:'.$criterion['max']];
            $attributes[$key] = $criterion['label'];
        }
        $data = $request->validate($rules, [], $attributes);
        if ($finalize && $role === 'jury') {
            if (count($this->advisorTotals($expedient)) !== 2 || ! $expedient->defense_date) {
                throw ValidationException::withMessages(['finalize' => 'Se requieren las dos notas finalizadas y la fecha de defensa.']);
            }
        }

        $scores = array_map(fn ($score) => $score === null ? null : (int) $score, $data['scores']);
        $revision = (int) $data['revision'];
        $values = [
            'scores' => json_encode($scores, JSON_THROW_ON_ERROR),
            'subtotal' => array_sum($scores),
            'revision' => $revision + 1,
            'finalized_at' => $finalize ? now() : null,
            'updated_at' => now(),
        ];
        try {
            if ($revision === 0) {
                DB::table('evaluations')->insert([
                    ...$values, 'expedient_id' => $expedient->id, 'role' => $role,
                    'evaluator_id' => $request->user()->id, 'created_at' => now(),
                ]);
            } else {
                $updated = $expedient->evaluations()->where('role', $role)->where('evaluator_id', $request->user()->id)
                    ->whereNull('finalized_at')->where('revision', $revision)->update($values);
                if (! $updated) {
                    $this->evaluationConflict();
                }
            }
        } catch (UniqueConstraintViolationException) {
            $this->evaluationConflict();
        }

        return back()->with('notice', $finalize ? 'Evaluación finalizada.' : 'Borrador de evaluación guardado.');
    }

    private function header(Request $request): array
    {
        $request->merge(['jury_id' => $request->input('jury_id')]);
        $evaluator = Rule::exists('users', 'id')->whereIn('role', self::EVALUATOR_ACCOUNT_ROLES);

        return $request->validate([
            'student' => 'required|string|max:160',
            'account' => 'required|string|max:30',
            'career' => 'required|string|max:160',
            'topic' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'defense_date' => 'nullable|date_format:Y-m-d',
            'professional_id' => ['required', 'integer', $evaluator],
            'technical_id' => ['required', 'integer', 'different:professional_id', $evaluator],
            'jury_id' => ['nullable', 'integer', 'different:professional_id,technical_id', $evaluator],
        ]);
    }

    private function evaluatorOptions()
    {
        return User::whereIn('role', self::EVALUATOR_ACCOUNT_ROLES)->orderBy('name')->get(['id', 'name']);
    }

    private function teacherPasswordRules(): array
    {
        return [
            'bail', 'required', 'string', Password::min(12),
            function (string $attribute, string $value, \Closure $fail): void {
                if (str_contains($value, "\0")) {
                    $fail('La contraseña contiene un carácter no válido.');
                } elseif (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                    $fail('La contraseña no puede superar 72 bytes.');
                }
            },
        ];
    }

    private function requireAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }

    private function requireAssignment(Request $request, Expedient $expedient, string $role): void
    {
        abort_unless(in_array($role, $expedient->rolesFor($request->user()), true), 403);
    }

    private function advisorTotals(Expedient $expedient): array
    {
        return $expedient->evaluations()->whereIn('role', ['professional', 'technical'])->whereNotNull('finalized_at')->pluck('subtotal', 'role')->all();
    }

    private function evaluationConflict(): never
    {
        throw ValidationException::withMessages(['revision' => 'La evaluación cambió o ya fue finalizada. Recarga la página antes de guardar.']);
    }
}
