<?php

namespace App\Http\Controllers;

use App\Models\Logs;
use Illuminate\Http\Request;

class LogsController extends Controller
{
    public function list(Request $request) : \Illuminate\Http\JsonResponse
    {
        try{   
            $queryStrings = $request->except($this->requestExcept);

            $limit = $request->input('limit') ?: '10';
            $order_by = $request->input('order_by') ?: 'id';
            $order = $request->input('order') ?: 'desc';
            $page = $request->input('page') ?: '1';

            if($limit >= 100) {
                $limit = 100;
            }

            $user = auth()->user();

            $query = Logs::query();

            switch($user->role){
                default:
                break;

                case 'Master':
                    // Return all
                break;

                case 'Admin':
                    
                break;

                case 'Customer':
                    
                break;   

                case 'Client':
                    $query->where('user_id', $user->id);
                break;  
            }

            foreach ($queryStrings as $key => $value) {
                $query->where($key, 'like',  '%' . $value . '%');
            }

            $query->orderBy($order_by, $order);

            return response()->json($query->paginate($limit), 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }  

    public function index($id) : \Illuminate\Http\JsonResponse
    {
        try{

            $user = auth()->user();

            $query = Logs::query()->where('id', $id)->first();

            switch($user->role){
                default:
                break;

                case 'Master':
                    // Return all
                break;

                case 'Admin':
                    
                break;

                case 'Customer':
                    
                break;   

                case 'Client':
                    if($query->user_id === $user->id){
                        return response()->json([
                            'title'     => 'Acesso negado!',
                            'message'   => 'Não foi possível verificar este cadastro.'
                        ], 401); 
                    }
                break;  
            }

            return response()->json($query, 200);

        }catch (\Exception $e){
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
