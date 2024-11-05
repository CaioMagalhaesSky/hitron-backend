<?php

namespace App\Http\Controllers;

use App\Models\Ambients;
use App\Models\Groups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GroupsController extends Controller
{
    public function create_group(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $validator = Validator::make($request->all(), [
                'ambient_id' => 'required',
                'name' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }

            $ambient = Ambients::where('id', $request->ambient_id)->where('user_id', $user->id)->first();

            if (!$ambient) {
                return response()->json([
                    'title'     => 'Erro ao criar grupo.',
                    'message'   => 'Ambiente não localizado ou acesso não concedido.'
                ], 401);
            }

            $group = Groups::create([
                'ambient_id' => $request->ambient_id,
                'name' => $request->name,
                'configuration' => json_encode($request->configuration),
                'owner' => $user->id
            ]);

            return response()->json([
                'title'     => 'Grupo criado!',
                'message'   => 'Grupo criado com sucesso.',
                'data'      => $group
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list_group(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $groups = Groups::where('owner', $user->id)
                ->whereNull('deleted_at')
                ->get();

            return response()->json($groups, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $groups = Groups::where('owner', $user->id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->first();

            return response()->json($groups, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update_group(Request $request, $id_group): \Illuminate\Http\JsonResponse
    {
        try {

            $user = auth()->user();

            $group = Groups::where('id', $id_group)->first();

            $ambient = Ambients::where('id', $group->ambient_id)->where('user_id', $user->id)->first();

            if (!$ambient) {
                return response()->json([
                    'title'     => 'Erro ao atualizar grupo.',
                    'message'   => 'Ambiente não localizado ou acesso não concedido.'
                ], 401);
            }

            $array_update = [
                'name' => $request->name ? $request->name : $group->name,
                'configuration' => $request->configuration ? $request->configuration : $group->configuration,
                'updated_by' => $user->id
            ];

            $group = Groups::where('id', $group->id)->update($array_update);

            $group = Groups::where('id', $id_group)->first();

            return response()->json([
                'title'     => 'Grupo atualizado!',
                'message'   => 'Grupo atualizado com sucesso.',
                'data'      => $group
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function remove_group(Request $request, $id_group): \Illuminate\Http\JsonResponse
    {
        try {
            $user = auth()->user();

            $group = Groups::where('id', $id_group)->first();

            $ambient = Ambients::where('id', $group->ambient_id)->where('user_id', $user->id)->first();

            if (!$ambient) {
                return response()->json([
                    'title'     => 'Erro ao excluir grupo.',
                    'message'   => 'Ambiente não localizado ou acesso não concedido.'
                ], 401);
            }

            $array_update = [
                'deleted_at' => now(),
                'updated_by' => $user->id
            ];

            $group = Groups::where('id', $group->id)->update($array_update);

            $group = Groups::where('id', $id_group)->first();

            return response()->json([
                'title'     => 'Grupo excluído!',
                'message'   => 'Grupo excluído com sucesso.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
