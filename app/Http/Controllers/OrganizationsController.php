<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogHelper;
use App\Helpers\PermissionsHelper;
use App\Models\Addresses;
use App\Models\AddressesList;
use App\Models\OrganizationConfiguration;
use App\Models\Organizations;
use App\Models\OrganizationStatus;
use App\Models\OrganizationType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OrganizationsController extends Controller
{
    public function create(Request $request): \Illuminate\Http\JsonResponse
    {
        try {

            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if ($permissions) {
                return $permissions;
            }

            $rules = [
                'organization.social_name' => 'required',
                'organization.surname' => 'required',
                'organization.taxid' => 'required',
                'organization.email' => 'required|email',
                'organization.organization_type_id' => 'required',
            ];

            $errors = config('errormessages');
            $validator = Validator::make($request->all(), $rules,  $errors);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors()], 406);
            }

            $get = Organizations::where('taxid', $request->organization['taxid'])->first();


            if ($get) {
                return response()->json([
                    'title'     => 'Empresa já cadastrada!',
                    'message'   => 'Um cadastro com este CNPJ/CPF já está registrado na base, verifique o status!'
                ], 401);
            }

            $type = OrganizationType::where('id', $request->organization['organization_type_id'])->whereNull('deleted_at')->first();

            if (!$type) {
                return response()->json([
                    'message'   => 'Tipo de organização não existe ou não cadastrado!'
                ], 401);
            }

            $status = OrganizationStatus::where('id', $request->organization['organization_status_id'])->whereNull('deleted_at')->first();

            if (!$status) {
                return response()->json([
                    'message'   => 'Status da organização não existe ou não cadastrado!'
                ], 401);
            }

            $organization = Organizations::create([
                "social_name" => $request->organization['social_name'],
                "surname" => $request->organization['surname'],
                "taxid" => $request->organization['taxid'],
                "email" => $request->organization['email'],
                "ie" => isset($request->organization['ie']) ? $request->organization['ie'] : null,
                "im" => isset($request->organization['im']) ? $request->organization['im'] : null,
                "site" => isset($request->organization['site']) ? $request->organization['site'] : null,

                "organization_type_id" => $request->organization['organization_type_id'],
                "organization_status_id" => $request->organization['organization_status_id'],

                "owner" => $user->id
            ]);

            if ($organization->id) {
                // ADDRESSES

                if ($request->addresses) {
                    $address_list = AddressesList::create([
                        'owner' => $user->id
                    ]);

                    Organizations::where('id', $organization->id)->update([
                        "addresses_list_id" => $address_list->id
                    ]);

                    if ($address_list) {
                        foreach ($request->addresses as $address) {
                            if ($address['address_type_id']) {
                                Addresses::create([
                                    "addresses_list_id" => $address_list->id,
                                    "address_type_id" => $address['address_type_id'],
                                    "zipcode" => isset($address['zipcode']) ? $address['zipcode'] : null,
                                    "state" => isset($address['state']) ? $address['state'] : null,
                                    "city" => isset($address['city']) ? $address['city'] : null,
                                    "district" => isset($address['district']) ? $address['district'] : null,
                                    "address" => isset($address['address']) ? $address['address'] : null,
                                    "number" => isset($address['number']) ? $address['number'] : null,
                                    "complement" => isset($address['complement']) ? $address['complement'] : null,
                                    "observation" => isset($address['observation']) ? $address['observation'] : null,
                                    "owner" => $user->id,
                                ]);
                            }
                        }
                    }
                }
            }

            ActivityLogHelper::create($user, 'Cadastrou uma nova organização.', request()->all());


            return response()->json([
                'title'     => 'Cadastro realizado!',
                'message'   => 'Organização cadastrada com sucesso.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {

            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if ($permissions) {
                return $permissions;
            }

            $data = Organizations::where('id', $id)
                ->with('addresses_list.addresses.address_type')
                ->first();


            return response()->json($data, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if ($permissions) {
                return $permissions;
            }

            $queryStrings = $request->except($this->requestExcept);

            $limit = $request->input('limit') ?: '10';
            $order_by = $request->input('order_by') ?: 'id';
            $order = $request->input('order') ?: 'desc';
            $page = $request->input('page') ?: '1';

            if ($limit >= 100) {
                $limit = 100;
            }

            $user = auth()->user();

            $query = Organizations::whereNull('deleted_at')
                ->with('addresses_list.addresses.address_type');
            foreach ($queryStrings as $key => $value) {
                $query->where($key, 'like',  '%' . $value . '%');
            }

            $query->orderBy($order_by, $order);

            return response()->json($query->paginate($limit), 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function delete(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $user = $request->user();

            $permissions = PermissionsHelper::verify($user, ['Master', 'Admin']);

            if ($permissions) {
                return $permissions;
            }

            if (!$id) {
                return response()->json([
                    'title'     => 'Falha ao excluir!',
                    'message'   => 'É necessário informar uma organização!'
                ], 401);
            }

            $data = Organizations::where('id', $id)->first();

            if (!$data) {
                return response()->json([
                    'title'     => 'Falha ao excluir!',
                    'message'   => 'Organização não localizada!'
                ], 401);
            }

            if ($data->deleted_at !== null) {
                return response()->json([
                    'title'     => 'Falha ao excluir!',
                    'message'   => 'Esta organização já foi removida!'
                ], 401);
            }

            $status = OrganizationStatus::where('default_status_delete', true)->whereNull('deleted_at')->first();

            Organizations::where('id', $id)->update([
                'organization_status_id' => $status->id,
                'deleted_at' => now()
            ]);

            ActivityLogHelper::create($user, 'Excluiu a organização ' . $data->social_name . '.', $data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function create_configuration(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'organization_id' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ], 406);
            }


            $get = OrganizationConfiguration::where('organization_id', $request->organization_id)->first();

            if (!$get) {
                $data = OrganizationConfiguration::create([
                    'configuration' => json_encode(request()->all()),
                    'organization_id' => $request->organization_id,
                    'active' => true
                ]);
            } else {
                $data = OrganizationConfiguration::where('organization_id',  $request->organization_id)->update([
                    'configuration' => json_encode(request()->all()),
                    'active' => true
                ]);
            }

            $get = OrganizationConfiguration::where('organization_id', $request->organization_id)->first();

            return response()->json($get, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show_configuration(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            if (!$request->organization_id) {
                return response()->json([
                    'title'     => 'Empresa não localizada',
                    'message'   => 'Parâmentro da empresa inválido.'
                ], 401);
            }

            $get = OrganizationConfiguration::where("organization_id", $request->organization_id)->first();

            return response()->json($get, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
