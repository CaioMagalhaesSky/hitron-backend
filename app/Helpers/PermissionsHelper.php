<?php

namespace App\Helpers;


class PermissionsHelper
{
    public static function verify($user, $permissions)
    {   
        

        if (in_array($user->role, $permissions)) {
            
        }else{
            return response()->json([
                'title'     => 'Acesso negado!',
                'message'   => 'Verifique as informações e tente novamente.'
            ], 401); 
        }
       
    }
}