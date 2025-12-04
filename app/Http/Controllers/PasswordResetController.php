<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Helpers\MailerHelper;
use Illuminate\Support\Str;
use App\Models\PasswordReset;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordResetController extends Controller
{
    public function recovery(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{
            $rules = [
                'email' => 'required|email',
            ];
    
            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);
    
            if ($validator->fails()) { 
                return response()->json(['error' => $validator->errors()], 406); 
            }

            $user = User::where('email', $request->email)->first();

            if (!$user || $user->status !== 'Approved') {
                return response()->json([
                    'title'     => 'Não foi possível recuperar senha!',
                    'message'   => 'Verifique os dados e tente novamente. '
                ], 401);
            }

            $token = Str::random(60);
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);


            $passwordReset = PasswordReset::updateOrCreate(
                ['email' => $user->email],
                [
                    'email' => $user->email,
                    'token' => $token,
                    'code' => $code
                ]
            );

            if($passwordReset){
                MailerHelper::send($user->email, $user, "Recuperação de senha", "emails.recoverypassword", [
                    'email' => $user->email,
                    'name' => $user->name,
                    'token' => $token,
                    'code' => $code,
                    'read_token' => Str::random(60),
                    'image_email_header' => env('IMAGE_EMAIL_HEADER'),
                    'url' => env('BASE_URL').'/change_password?token='.$token,
                    'contact' => env('MAIL_CONTACT'),
                    'support' => env('MAIL_SUPPORT'),
                    'color' => env('SECONDARY_COLOR')
                ]);
            }

            if ($user && $passwordReset) {
                ActivityLogHelper::create($user, 'Solicitou a recuperação de senha da conta.', request()->all());
                

                return response()->json([
                    'title' => 'Recuperação de senha enviada!',
                    'message' => 'Enviamos um e-mail com as intruções para recuperar sua senha. <br /> Em caso de dúvidas entre em contato com nossa central de suporte.'
                ], 200);
            }
        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function verifyToken(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{
           
            $rules = [
                'token' => 'required',
            ];
    
            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);
    
            if ($validator->fails()) { 
                return response()->json(['error' => $validator->errors()], 406); 
            }

            $passwordReset = PasswordReset::where('token', $request->token)->first();

            if (!$passwordReset) { 
                return response()->json([
                    'title'     => 'Falha ao verificar token!',
                    'message'   => 'Token expirado ou inválido.'
                ], 401); 
            }

            if (Carbon::parse($passwordReset->updated_at)->addMinutes(120)->isPast()) {
                $passwordReset->delete();

                return response()->json([
                    'title'     => 'Falha ao verificar token!',
                    'message'   => 'Token expirado ou inválido.'
                ], 401);
            }

            return response()->json($passwordReset, 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function reset(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{
            $rules = [
                'email'                 => 'required|email',
                'password'              => 'required|min:6',
                'password_confirmation' =>'required|same:password',
                'code'                 => 'required|string|size:6|regex:/^[0-9]{6}$/'
            ];
    
            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);
    
            if ($validator->fails()) { 
                return response()->json(['error' => $validator->errors()], 406); 
            }

            $passwordReset = PasswordReset::where([
                ['code', $request->code],
                ['email', $request->email]
            ])->first();
    
            if (!$passwordReset) { 
                return response()->json([
                    'title'     => 'Falha ao verificar Código!',
                    'message'   => 'Código expirado ou inválido.'
                ], 401); 
            }

            if (Carbon::parse($passwordReset->updated_at)->addMinutes(120)->isPast()) {
                $passwordReset->delete();
    
                return response()->json([
                    'title'     => 'Falha ao verificar Código!',
                    'message'   => 'Código expirado ou inválido.'
                ], 401);
            }

            $user = User::where('email', $passwordReset->email)->first();
            
            if (!$user) { 
                return response()->json([
                    'title'     => 'Falha ao alterar senha!',
                    'message'   => 'E-mail inválido'
                ], 401); 
            }
            
            $user->password = Hash::make($request->password);
            $user->save();
            $passwordReset->delete();

            
            ActivityLogHelper::create($user, 'Alterou senha utilizando código.', request()->all());

            return response()->json([
                'title'     => 'Senha alterada!',
                'message'   => 'Sua senha foi alterada com sucesso, login já está disponível.'
            ], 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
    
}
