<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Helpers\MailerHelper;
use App\Models\Contacts;
use App\Models\ContactStatus;
use App\Models\Invites;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class InviteController extends Controller
{
    public function create_invite(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'from' => 'required|email',
                'to' => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $get = Invites::where('from', $request->from)
                ->where('to', $request->to)
                ->where('status', 'Pending')
                ->first();

            if ($get) {
                return response()->json([
                    'title'     => 'Não foi possível enviar convite!',
                    'message'   => 'Um convite já foi enviado.'
                ], 401);
            }

            $invited = User::where('email', $request->to)->first();
            $main = User::where('email', $request->from)->first();

            if ($invited && $main) {
                $has = Contacts::where('from_user_id', $main->id)->where('to_user_id', $invited->id)->get();

                if (count($has) > 0) {
                    return response()->json([
                        'title'     => 'Não foi possível enviar convite!',
                        'message'   => 'Contato já foi adicionado'
                    ], 401);
                }
            }


            ActivityLogHelper::create($user, 'Enviou um convite.', request()->all());

            Invites::create([
                'from' => $request->from,
                'to' => $request->to,
                'description' => $request->description,
                'status' => 'Pending',
            ]);

            MailerHelper::send($request->to, null, 'Enviou um convite', 'emails.invite', [
                'from' => $main->name,
                'to' => $request->to,
                'read_token' => Str::random(60),
                'image_email_header' => env('IMAGE_EMAIL_HEADER'),
                'url' => env('BASE_URL') . '/',
                'contact' => env('MAIL_CONTACT'),
                'support' => env('MAIL_SUPPORT'),
                'color' => env('SECONDARY_COLOR')
            ]);

            return response()->json([
                'title' => 'Convite enviado!',
                'message' => 'Convite enviado com sucesso.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $data = Invites::where('to', $user->email);

            if ($request->status) {
                $data = $data->where('status', $request->status);
            }

            $data = $data->get();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update_invite(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'id_invite' => 'required',
                'status' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $invite = Invites::where('id', $request->id_invite)->first();

            $from = User::where('email', $invite->from)->first();
            $to = User::where('email', $invite->to)->first();

            Invites::where('id', $request->id_invite)->update([
                'status' => $request->status
            ]);

            switch ($request->status) {
                default:
                    break;

                case 'Accept':
                    Contacts::insert([
                        'from_user_id' => $from->id,
                        'to_user_id' => $to->id,
                        'contact_status_id' => 1,
                        'created_at' => now()
                    ]);

                    Contacts::insert([
                        'from_user_id' => $to->id,
                        'to_user_id' => $from->id,
                        'contact_status_id' => 1,
                        'created_at' => now()
                    ]);
                    break;
            }

            return response()->json([
                'title'     => 'Convite alterado!',
                'message'   => 'Status do convite atualizado com sucesso.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function get_status(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $data = ContactStatus::get();

            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
