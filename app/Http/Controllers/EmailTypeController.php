<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Helpers\PermissionsHelper;
use App\Models\EmailType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmailTypeController extends Controller
{
     /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{

            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if($permissions){
               return $permissions;
            }

            $rules = [
                'name' => 'required',
                'default' => 'required',
            ];
    
            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);
    
            if ($validator->fails()) { 
                return response()->json(['error' => $validator->errors()], 406); 
            }

            $email_type = EmailType::where('name', $request->name)->whereNull('deleted_at')->get();

            if(count($email_type) > 0){
                return response()->json([
                    'title'     => 'Tipo de email já cadastrado!',
                    'message'   => 'Um cadastro com este nome já está ativo, verifique os dados e tente novamente.'
                ], 401); 
            }

            if(boolval($request->default) === true){
                EmailType::where('default', true)->update([
                    'default' => false
                ]);
            }

            $data = EmailType::create([
                'name' => $request->name ? $request->name : null,
                'color' => $request->color ? $request->color : null,
                'icon' => $request->icon ? $request->icon : null,
                'default' => $request->default ? $request->default : false,
                'owner' => $user->id
            ]);

            ActivityLogHelper::create($user, 'Cadastrou um novo tipo de email.', request()->all());

            return response()->json([
                'title'     => 'Cadastro realizado!',
                'message'   => 'Tipo de email cadastrado com sucesso.',
                'data'      => $data
            ], 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);
    
            if($permissions){
                return $permissions;
            }
    
            $queryStrings = $request->except($this->requestExcept);
    
            $limit = $request->input('limit') ?: '10';
            $order_by = $request->input('order_by') ?: 'id';
            $order = $request->input('order') ?: 'desc';
            $page = $request->input('page') ?: '1';
    
            if($limit >= 100) {
                $limit = 100;
            }

            $query = EmailType::whereNull('deleted_at')->with('owner');

            foreach ($queryStrings as $key => $value) {
                $query->where($key, 'like',  '%' . $value . '%');
            }

            $query->orderBy($order_by, $order);

            return response()->json($query->paginate($limit), 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

     /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id)  : \Illuminate\Http\JsonResponse
    {
        try{
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if($permissions){
               return $permissions;
            }

            $email_type = EmailType::where('id', $id)->first();

            if(boolval($request->default) === false && boolval($email_type->default) === true){
                return response()->json([
                    'title'     => 'Erro ao editar cadastro!',
                    'message'   => 'Não foi possível alterar o campo padrão deste cadastro. <br /> É obritatório possuir ao menos um tipo de endereço padrão.'
                ], 401); 
            }

            
            if(boolval($request->default) === true){
                EmailType::where('default', true)->update([
                    'default' => false
                ]);
            }

            EmailType::where('id', $id)->update([
                'name' => $request->name ? $request->name : $email_type->name,
                'color' => $request->color ? $request->color : $email_type->color,
                'icon' => $request->icon ? $request->icon : $email_type->icon,
                'default' => $request->default ? $request->default : boolval($email_type->default),
                'updated_by' => $user->id
            ]);

            ActivityLogHelper::create($user, 'Editou o cadastro de tipo de email.', request()->all());

            $data = EmailType::where('id', $id)->first();

            return response()->json([
                'title'     => 'Cadastro editado!',
                'message'   => 'Tipo de email editado com sucesso.',
                'data'      => $data
            ], 200);
             
        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

     /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $id)  : \Illuminate\Http\JsonResponse
    {
        try{
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if($permissions){
               return $permissions;
            }

            $data = EmailType::where('id', $id)->with('owner')->first();

            return response()->json($data, 200);
        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

     /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $id) : \Illuminate\Http\JsonResponse
    {
        try{
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if($permissions){
               return $permissions;
            }

            $data = EmailType::where('id', $id)->first();

            if($data->deleted_at){
                return response()->json([
                    'title'     => 'Erro ao excluir cadastro!',
                    'message'   => 'Este cadastro já foi excluído.'
                ], 401); 
            }

            if($data->default === 1){
                return response()->json([
                    'title'     => 'Erro ao excluir cadastro!',
                    'message'   => 'Este cadastro está definido como padrão. <br /> Informe um novo cadastro padrão antes de excluir este.'
                ], 401); 
            }

            EmailType::where('id', $id)->update([
                'deleted_at' => now(),
                'updated_by' => $user->id
            ]);

            ActivityLogHelper::create($user, 'Excluiu o cadastro de tipo de email.', $data);

            return response()->json([
                'title'     => 'Cadastro excluído!',
                'message'   => 'Tipo de email excluído com sucesso.',
                'data'      => $data
            ], 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
