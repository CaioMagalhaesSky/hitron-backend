<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Helpers\MailerHelper;
use App\Models\Organizations;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'google', 'recovery_password', 'register', 'activate', 'request_new_activation_code']]);
    }

    public function login(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $rules = [
                'email'     => 'required|email',
                'password'  => 'required|min:6',
            ];

            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()], 406);
            }

            $preLogin = User::where('email', $request->email)->first();


            if (!$preLogin) {
                return response()->json([
                    'title'     => 'Erro ao efetuar login!',
                    'message'   => 'Verifique os dados e tente novamente.'
                ], 403);
            }

            $credentials = [
                'email' => $request->email,
                'password' => $request->password,
            ];

            if (!Auth::attempt($credentials)) {
                return response()->json([
                    'title'     => 'Usuário ou senha inválidos!',
                    'message'   => 'Verifique as credenciais e tente novamente.'
                ], 403);
            }

            $user = $request->user();

            switch ($user->status) {
                default:
                    break;

                case 'Pending':
                    return response()->json([
                        'title'     => 'Usuário pendente!',
                        'message'   => 'Verifique seu email para ativar seu cadastro.'
                    ], 403);
                    break;

                case 'Disapproved':
                    return response()->json([
                        'title'     => 'Usuário bloqueado!',
                        'message'   => 'Não foi possível fazer o login.'
                    ], 403);
                    break;

                case 'Disapproved':
                    return response()->json([
                        'title'     => 'Usuário suspenso!',
                        'message'   => 'Não foi possível fazer o login.'
                    ], 403);
                    break;

                case 'Approved':
                    $enable_login = true;
                    break;
            }

            if ($enable_login) {
                $credentials = $request->only('email', 'password');

                $token = Auth::attempt($credentials);

                if (!$token) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthorized',
                    ], 401);
                }


                $organization = Organizations::where('id', $user->organization_id)->with('configuration')->first();

                ActivityLogHelper::create($user, 'Efetuou login.', request()->all());

                return response()->json([
                    'status' => 'success',
                    'user' => $user,
                    'organization' => $organization,
                    'authorization' => [
                        'token' => $token,
                        'type' => 'bearer',
                    ]
                ]);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function google(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'email'     => 'required|email',
                'name'      => 'required|string|max:191',
                'id_google' => 'required|string',
                'avatar'    => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $user = User::where('email', $request->email)
                ->orWhere('id_google', $request->id_google)
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'id_google' => $request->id_google,
                    'password' => Hash::make(Str::random(24)),
                    'status' => 'Approved',
                    'role' => 'Client',
                    'email_verified_at' => now(),
                    'avatar' => $request->avatar
                ]);
            } else {
                // Update linkage and approve pending accounts
                $user->update([
                    'id_google' => $request->id_google,
                    'name' => $request->name ?: $user->name,
                    'avatar' => $request->avatar ?: $user->avatar,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'status' => $user->status === 'Disapproved' ? $user->status : 'Approved'
                ]);
            }

            if (in_array($user->status, ['Disapproved', 'Suspended'])) {
                return response()->json([
                    'title'   => 'Conta não pode acessar.',
                    'message' => 'Entre em contato com o suporte.',
                ], 403);
            }

            $token = Auth::login($user);
            $organization = Organizations::where('id', $user->organization_id)->with('configuration')->first();

            ActivityLogHelper::create($user, 'Login com Google.', request()->all());

            return response()->json([
                'status' => 'success',
                'user' => $user,
                'organization' => $organization,
                'authorization' => [
                    'token' => $token,
                    'type' => 'bearer',
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function register(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $validator = Validator::make($request->all(), [
                'name'                  => 'required|string|max:191',
                'email'                 => 'required|email',
                'password'              => 'required_without:id_google',
                'password_confirmation' => 'required_without:id_google',
                'regulation'            => 'required|boolean'
            ], [
                'email.unique' => 'Este endereço de e-mail já está em uso.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $user = User::where('email', $request->email)->first();

            // Usuário já existe e nunca ativou: sobrescreve cadastro e reenviamos código
            if ($user && $user->status === 'Pending' && is_null($user->email_verified_at)) {
                $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                $user->update([
                    'name'              => $request->name,
                    'password'          => Hash::make($request->password),
                    'email_verify_token'=> $code,
                ]);

                MailerHelper::send($user->email, $user, "Ativar conta", "emails.activateaccount", [
                    'email' => $user->email,
                    'name' => $user->name,
                    'code' => $code,
                    'read_token' => Str::random(60),
                    'image_email_header' => env('IMAGE_EMAIL_HEADER'),
                    'url' => env('BASE_URL') . '/activation?code=' . $code,
                    'contact' => env('MAIL_CONTACT'),
                    'support' => env('MAIL_SUPPORT'),
                    'color' => env('SECONDARY_COLOR')
                ]);

                return response()->json([
                    'title'     => 'Cadastro atualizado.',
                    'message'   => 'Reenviamos o código de ativação para seu e-mail.'
                ], 200);
            }

            // Usuário já existe e está ativo/suspenso/etc
            if ($user) {
                return response()->json([
                    'title'     => 'E-mail já registrado.',
                    'message'   => 'Se esqueceu a senha, recupere o acesso.',
                    'redirect'  => 'forgot_password'
                ], 409);
            }

            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'status' => 'Pending',
                'role' => 'Client',
                'email_verify_token' => $code
            ]);

            if ($user) {
                MailerHelper::send($user->email, $user, "Ativar conta", "emails.activateaccount", [
                    'email' => $user->email,
                    'name' => $user->name,
                    'code' => $code,
                    'read_token' => Str::random(60),
                    'image_email_header' => env('IMAGE_EMAIL_HEADER'),
                    'url' => env('BASE_URL') . '/activation?code=' . $code,
                    'contact' => env('MAIL_CONTACT'),
                    'support' => env('MAIL_SUPPORT'),
                    'color' => env('SECONDARY_COLOR')
                ]);
            }

            return response()->json([
                'title'     => 'Usuário registrado com sucesso.',
                'message'   => 'Aguarde o e-mail de aprovação para acessar a plataforma.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function activate(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'code' => 'required|max:6',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $user = User::where('email', $request->email)->where('email_verify_token', $request->code)->first();

            if (!$user) {
                return response()->json([
                    'title' => 'Não foi possível ativar conta!',
                    'message' => 'Código expirado ou inválido'
                ], 401);
            }

            if ($user->status !== 'Pending') {
                return response()->json([
                    'title' => 'Não foi possível ativar conta!',
                    'message' => 'Verifique os dados e tente novamente.'
                ], 401);
            }


            $update = User::where('id', $user->id)->update([
                'email_verify_token' => null,
                'email_verified_at' => now(),
                'status' => 'Approved'
            ]);

            return response()->json([
                'title'     => 'Usuário ativado com sucesso.',
                'message'   => 'Você já pode efetuar o login.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function request_new_activation_code(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'email'                 => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $user = User::where('email', $request->email)
                ->where('status', 'Pending')
                ->first();

            if (!$user) {
                return response()->json([
                    'title' => 'Não foi possível enviar código!',
                    'message' => 'Endereço de e-mail não localizado.'
                ], 401);
            }

            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            User::where('id', $user->id)->update([
                'email_verify_token' => $code
            ]);

            MailerHelper::send($user->email, $user, "Ativar conta", "emails.activateaccount", [
                'email' => $user->email,
                'name' => $user->name,
                'code' => $code,
                'read_token' => Str::random(60),
                'image_email_header' => env('IMAGE_EMAIL_HEADER'),
                'url' => env('BASE_URL') . '/activation?code=' . $code,
                'contact' => env('MAIL_CONTACT'),
                'support' => env('MAIL_SUPPORT'),
                'color' => env('SECONDARY_COLOR')
            ]);

            return response()->json([
                'title'     => 'Código reenviado.',
                'message'   => 'Informe o código enviado para ativar o cadastro.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
