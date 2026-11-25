<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function registerForm(Request $request)
    {
        return view('auth.register', ['guestQuizzes' => $this->guestQuizzes($request)->with('players:id,quiz_id,name,position')->latest()->get(['id', 'location_name', 'created_at', 'status'])]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:254', 'unique:users'],
            'password' => $this->passwordRules(),
        ]);

        $this->validateSelection($request);
        $user = User::create($data);
        Auth::login($user);
        $this->claimGuestQuizzes($request);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Welcome, '.$user->name.'!');
    }

    public function loginForm(Request $request)
    {
        return view('auth.login', ['guestQuizzes' => $this->guestQuizzes($request)->with('players:id,quiz_id,name,position')->latest()->get(['id', 'location_name', 'created_at', 'status'])]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $this->validateSelection($request);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        $this->claimGuestQuizzes($request);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Welcome back!');
    }

    public function logout(Request $request)
    {
        $guest = $request->session()->only(['guest_id', 'guest_name', 'weather_location']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put($guest);

        return redirect()->route('home');
    }

    private function guestQuizzes(Request $request)
    {
        return Quiz::whereNull('user_id')->where('guest_id', $request->session()->get('guest_id'));
    }

    private function validateSelection(Request $request): void
    {
        $request->validate(['save_quizzes' => ['sometimes', 'array'], 'save_quizzes.*' => ['uuid']]);
    }

    private function claimGuestQuizzes(Request $request): void
    {
        $this->guestQuizzes($request)->whereIn('id', $request->input('save_quizzes', []))
            ->update(['user_id' => $request->user()->id]);
    }

    public function recoveryForm(Request $request)
    {
        $sealed = $request->session()->pull('recovery_code_once');
        return response()->view('auth.recovery', [
            'issuedCode' => $sealed ? Crypt::decryptString($sealed) : null,
            'hasCode' => User::whereKey($request->user()->id)->whereNotNull('recovery_code_hash')->exists(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function generateCode(Request $request)
    {
        $request->validate(['current_password' => ['required', 'string']]);
        $code = strtoupper(bin2hex(random_bytes(16)));
        DB::transaction(function () use ($request, $code) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (!Hash::check($request->input('current_password'), $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Enter your current password to create a code.']);
            }

            $user->forceFill(['recovery_code_hash' => hash('sha256', $code)])->save();
        }, 3);

        $display = implode('-', str_split($code, 4));
        return redirect()->route('account.recovery')->with('recovery_code_once', Crypt::encryptString($display));
    }

    public function forgotForm()
    {
        return view('auth.forgot', ['emailAvailable' => $this->canSendEmail()]);
    }

    public function recoverWithCode(Request $request)
    {
        // Only repopulate the email if validation fails. The code is a credential.
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:254'], 'recovery_code' => ['required', 'string', 'max:80'],
            'password' => $this->passwordRules(),
        ]);
        if ($validator->fails()) {
            return redirect()->route('password.request')->withErrors($validator, 'code')->withInput($request->only('email'));
        }
        $data = $validator->validated();
        $code = strtoupper(preg_replace('/[\s-]/', '', $data['recovery_code']));
        $hash = hash('sha256', $code);

        $recovered = DB::transaction(function () use ($data, $hash) {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();
            if (!$user || !$user->recovery_code_hash || !hash_equals($user->recovery_code_hash, $hash)) {
                return false;
            }
            $this->changePassword($user, $data['password']);
            Password::deleteToken($user);
            return true;
        }, 3);

        return $recovered
            ? redirect()->route('login')->with('success', 'Password updated. Log in and save a new recovery code.')
            : redirect()->route('password.request')->withErrors(['recovery_code' => 'The email and recovery code do not match an active code.'], 'code')->withInput($request->only('email'));
    }

    private function canSendEmail(): bool
    {
        $mailer = config('mail.default');
        return !in_array(config("mail.mailers.$mailer.transport"), [null, 'log', 'array'], true);
    }

    public function sendReset(Request $request)
    {
        if (!$this->canSendEmail()) {
            return redirect()->route('password.request')->withErrors(['email' => 'Email delivery is unavailable on this installation. Use a saved recovery code.']);
        }
        $email = $request->validate(['email' => ['required', 'email', 'max:254']]);
        try {
            Password::sendResetLink($email);
        } catch (TransportExceptionInterface $e) {
            report($e);
        }
        return back()->with('success', 'If the address has an account, check its inbox for a reset link. You can also use a saved recovery code.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'], 'token' => ['required', 'string'],
            'password' => $this->passwordRules(),
        ]);
        $status = DB::transaction(function () use ($data) {
            // Serialize token and recovery-code resets for the same user.
            User::where('email', $data['email'])->lockForUpdate()->first();
            return Password::reset($data, fn (User $user, string $password) => $this->changePassword($user, $password));
        }, 3);
        return $status === Password::PasswordReset
            ? redirect()->route('login')->with('success', 'Password updated. Log in with your new password.')
            : back()->withErrors(['email' => 'This link has expired or the email does not match. Request a new link.']);
    }

    private function changePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'recovery_code_hash' => null])->save();
        event(new PasswordReset($user));
    }

    private function passwordRules(): array
    {
        return ['required', 'string', 'min:8', 'max:72', 'confirmed', function ($attribute, $value, $fail) {
            // Bcrypt has a byte limit, which also matters for emoji and other Unicode text.
            if (is_string($value) && strlen($value) > 72) {
                $fail('The password must be at most 72 bytes. Please use fewer characters.');
            }
        }];
    }
}
