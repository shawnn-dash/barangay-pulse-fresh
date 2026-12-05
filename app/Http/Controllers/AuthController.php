<?php

namespace App\Http\Controllers;

use App\Support\Notifier;

use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Which account roles may sign in through which login page. The portal comes from the
     * route definition, never from the request.
     */
    private const PORTAL_ROLES = [
        'resident' => [User::ROLE_RESIDENT, User::ROLE_YOUTH],
        'admin' => [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN],
    ];

    public function showRegister(): View
    {
        return view('auth.register', [
            'barangays' => Barangay::active()->orderBy('name')->get(['id', 'name', 'municipality', 'province']),
        ]);
    }

    /**
     * Public self-registration. This ONLY ever creates residents; role and status are
     * assigned here on the server and no request field can change them.
     */
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => $this->normalizeEmail($request->input('email'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'barangay_id' => [
                'required', 'integer',
                Rule::exists('barangays', 'id')->where('status', Barangay::STATUS_ACTIVE),
            ],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'accept_terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'accept_terms.accepted' => 'You must agree to the Terms of Service and Privacy Policy to register.',
            'phone.regex' => 'Please enter a valid mobile number.',
            'barangay_id.required' => 'Please select your barangay.',
            'barangay_id.exists' => 'The selected barangay is not available for registration.',
        ]);

        // Mass assignment only covers non-privileged fields (see User model).
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'], // hashed by the model's `hashed` cast
        ]);
        $user->role = User::ROLE_RESIDENT;
        $user->barangay_id = (int) $data['barangay_id'];
        $user->is_approved = true; // account gate; barangay verification is tracked separately
        $user->verification_status = User::VERIFICATION_PENDING;
        $user->is_active = true;
        $user->save();

        // Tell the barangay admins (to verify) and the Super Admin that someone registered.
        $title = 'New resident registered: '.$user->name;
        Notifier::send(Notifier::adminsOf((int) $user->barangay_id), 'residents', $title, 'Waiting for verification.', route('admin.residents.show', $user->id, false), (int) $user->barangay_id);
        Notifier::send(Notifier::superAdmins(), 'residents', $title, $user->barangay?->name, route('superadmin.residents.index', [], false), (int) $user->barangay_id);

        // Not signed in automatically: the resident logs in on the login page.
        return redirect('/')->with('status', 'Account created successfully. Please log in. Your barangay will verify your details.');
    }

    /**
     * Shared login handler for the resident (/login) and admin (/admin/login) pages.
     */
    public function login(Request $request, string $role): RedirectResponse
    {
        $roles = self::PORTAL_ROLES[$role] ?? null;
        abort_if($roles === null, 404);

        $request->merge(['email' => $this->normalizeEmail($request->input('email'))]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Role, approval and active state are part of the credential lookup, so a session
        // is never created for the wrong portal or a switched-off account. Every failure
        // (unknown email, wrong password, wrong portal, deactivated) returns the same
        // message so the form cannot be used to probe for accounts.
        $attempt = Auth::attempt(
            [
                'email' => $credentials['email'],
                'password' => $credentials['password'],
                'role' => $roles,
                'is_approved' => true,
                'is_active' => true,
            ],
            $request->boolean('remember')
        );

        if (! $attempt) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match any account for this login page.',
            ]);
        }

        $user = Auth::user();

        // Correct credentials, but the barangay is missing or switched off.
        if (! $user->hasActiveBarangay()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Your account is not linked to an active barangay. Please contact the platform administrator.',
            ]);
        }

        $request->session()->regenerate(); // prevents session fixation

        if (in_array($user->role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
            ActivityLog::record('auth.login', "{$user->name} signed in.", $user, $user->barangay_id);
        }

        return redirect($this->postLoginPath($request, $user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'You have been signed out.');
    }

    private function normalizeEmail(mixed $email): string
    {
        return Str::lower(trim((string) $email));
    }

    /**
     * Honour a remembered deep link only when it is a path inside this user's own area
     * (e.g. /resident/profile); otherwise use the role dashboard. Only the path is kept,
     * so this can never redirect off-site.
     */
    private function postLoginPath(Request $request, User $user): string
    {
        $prefix = $user->areaPrefix();

        $intended = $request->session()->pull('url.intended');
        $path = is_string($intended) ? parse_url($intended, PHP_URL_PATH) : null;

        if (is_string($path) && ($path === $prefix || str_starts_with($path, $prefix.'/'))) {
            return $path;
        }

        return $user->dashboardPath();
    }
}
