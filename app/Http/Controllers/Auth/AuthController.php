<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Password};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return $this->form('login');
    }

    public function showRegister()
    {
        return $this->form('register');
    }

    public function showForgot()
    {
        return $this->form('forgot');
    }

    public function showReset(string $token)
    {
        return $this->form('reset', $token);
    }

    private function form(string $mode, ?string $token = null)
    {
        [$heading, $action, $button] = [
            'login' => ['Entrar', route('login'), 'Entrar'],
            'register' => ['Criar conta', route('register'), 'Criar conta'],
            'forgot' => ['Recuperar senha', route('password.email'), 'Enviar link'],
            'reset' => ['Nova senha', route('password.update'), 'Salvar senha'],
        ][$mode];
        return view('auth.form', [
            'mode' => $mode,
            'heading' => $heading,
            'action' => $action,
            'button' => $button,
            'token' => $token,
        ]);
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        Auth::login(User::create($data));
        $request->session()->regenerate();
        return redirect()->route('home')->with('status', 'Conta criada.');
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        if (! Auth::attempt($data + ['blocked_at' => null], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        $request->session()->regenerate();
        $request->session()->forget('active_profile_id');
        if ($request->user()->profiles()->count() > 1) {
            return redirect()->route('profiles.index');
        }

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function sendLink(ForgotPasswordRequest $request)
    {
        Password::sendResetLink($request->validated());
        // Mesma resposta para qualquer e-mail, sem revelar quem tem conta.
        return back()->with('status', 'Se o e-mail estiver cadastrado, você receberá o link.');
    }

    public function reset(ResetPasswordRequest $request)
    {
        $data = $request->validated();
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Link inválido ou expirado.']);
        }
        return redirect()->route('login')->with('status', 'Senha redefinida. Entre com a nova senha.');
    }
}
