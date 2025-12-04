<?php

use App\Http\Controllers\AddressTypeController;
use App\Http\Controllers\AmbientController;
use App\Http\Controllers\AmbientTypeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DeviceCommandsController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceFeedbackController;
use App\Http\Controllers\DeviceNotificationController;
use App\Http\Controllers\DeviceScheduleController;
use App\Http\Controllers\DeviceStateController;
use App\Http\Controllers\DeviceStatusController;
use App\Http\Controllers\DeviceTypeController;
use App\Http\Controllers\EmailTypeController;
use App\Http\Controllers\GroupsController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\LogsController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\OrganizationsController;
use App\Http\Controllers\OrganizationStatusController;
use App\Http\Controllers\OrganizationTypeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PhoneTypeController;

Route::group([
    'middleware' => ['throttle:none'],
], function ($router) {
    Route::group(['prefix' => '/v1'], function () {

        Route::group(['prefix' => '/module'], function () {
            Route::controller(ModuleController::class)->group(function () {
                Route::get('/control/{mac_address}', 'control');
                Route::get('/listen/{mac_address}', 'listen');
                Route::get('/listen_test/{mac_address}', 'listen_test');
            });
        });

        // ======================== PUBLIC ======================== //
        Route::group(['prefix' => '/auth'], function () {



            Route::controller(AuthController::class)->group(function () {
                Route::post('login', 'login');
                Route::post('google', 'google');
                Route::post('register', 'register');
                Route::post('activate', 'activate');
                Route::post('request_new_activation_code', 'request_new_activation_code');
            });

            Route::group(['prefix' => '/password'], function () {
                Route::controller(PasswordResetController::class)->group(function () {
                    Route::post('recovery', 'recovery');
                    Route::get('verify_token', 'verifyToken');
                    Route::post('reset', 'reset');
                });
            });
        });
        // ======================== PUBLIC ======================== //

        // ======================== PRIVATE ======================== //
        Route::middleware('auth:api')->group(function () {
            Route::group(['prefix' => '/module'], function () {
                Route::controller(ModuleController::class)->group(function () {
                    Route::post('/command', 'command');
                });
            });

            Route::group(['prefix' => '/private'], function () {

                // ------------------- LOGS ------------------- //
                Route::group(['prefix' => '/logs'], function () {
                    Route::controller(LogsController::class)->group(function () {
                        Route::get('/', 'list');
                        Route::get('/{id}', 'index');
                    });
                });
                // ------------------- LOGS ------------------- //

                // ------------------- NOTIFICATIONS ------------------- //
                Route::group(['prefix' => '/notifications'], function () {
                    Route::controller(NotificationsController::class)->group(function () {
                        Route::post('/register_token', 'registerToken');
                        Route::get('/', 'list');
                        Route::get('/{id}', 'index');
                    });
                });
                // ------------------- NOTIFICATIONS ------------------- //


                // ------------------- DEVICES ------------------- //
                Route::group(['prefix' => '/devices'], function () {

                    Route::controller(DeviceController::class)->group(function () {
                        Route::post('/create', 'create');
                        Route::get('/list', 'list');
                        Route::get('/show/{device_id}', 'show');
                        Route::post('/edit/{device_id}', 'update');
                        Route::delete('/delete/{device_id}', 'delete');
                        Route::post('/activate/{device_id}', 'activate');
                        Route::post('/rules', 'rules');
                    });

                    Route::group(['prefix' => '/type'], function () {
                        Route::controller(DeviceTypeController::class)->group(function () {
                            Route::get('/list', 'list');
                        });
                    });

                    Route::group(['prefix' => '/status'], function () {
                        Route::controller(DeviceStatusController::class)->group(function () {
                            Route::get('/list', 'list');
                        });
                    });

                    Route::group(['prefix' => '/state'], function () {
                        Route::controller(DeviceStateController::class)->group(function () {
                            Route::get('/list', 'list');
                        });
                    });

                    Route::group(['prefix' => '/commands'], function () {
                        Route::controller(DeviceCommandsController::class)->group(function () {
                            Route::get('/list', 'list');
                        });
                    });

                    Route::group(['prefix' => '/feedback'], function () {
                        Route::controller(DeviceFeedbackController::class)->group(function () {
                            Route::post('/create', 'create');
                            Route::get('/list/{device}', 'list');
                            Route::post('/update/{device}/{function}', 'update');
                        });
                    });

                    Route::group(['prefix' => '/schedules'], function () {
                        Route::controller(DeviceScheduleController::class)->group(function () {
                            Route::post('/create', 'create');
                            Route::get('/list', 'list');
                            Route::get('/show/{schedule}', 'show');
                            Route::post('/update/{schedule}', 'update');
                            Route::delete('/delete/{schedule}', 'delete');
                        });
                    });

                    Route::group(['prefix' => '/notifications'], function () {
                        Route::controller(DeviceNotificationController::class)->group(function () {
                            Route::get('/list/{device}', 'list');

                            Route::post('/create-configuration/{device}', 'create_configuration');
                            Route::post('/update-configuration/{id}', 'update_configuration');
                            Route::get('/show-configuration/{id}', 'show_configuration');
                        });
                    });
                });
                // ------------------- DEVICES ------------------- //

                // ------------------- AMBIENTS ------------------- //
                Route::group(['prefix' => '/ambients'], function () {
                    Route::controller(AmbientController::class)->group(function () {
                        Route::post('/create', 'create');
                        Route::get('/list', 'list');
                        Route::get('/show/{ambient_id}', 'show');
                        Route::post('/update/{ambient_id}', 'update');
                        Route::delete('/delete/{ambient_id}', 'delete');
                        Route::post('/activate/{ambient_id}', 'activate');
                        Route::get('/get/{ambient_id}', 'get');
                    });
                    Route::group(['prefix' => '/type'], function () {
                        Route::controller(AmbientTypeController::class)->group(function () {
                            Route::get('/list', 'list');
                        });
                    });
                });
                // ------------------- AMBIENTS ------------------- //

                // ------------------- CONTACTS ------------------- //
                Route::group(['prefix' => '/contacts'], function () {
                    Route::group(['prefix' => '/invites'], function () {
                        Route::controller(InviteController::class)->group(function () {
                            Route::post('/create-invite', 'create_invite');
                            Route::get('/list-invites', 'list');
                            Route::post('/update-invite/{id_invite}', 'update_invite');
                            Route::get('/status/list', 'get_status');
                        });
                    });

                    Route::controller(ContactController::class)->group(function () {
                        Route::get('/list', 'list');
                        Route::delete('/{user_id}', 'delete');
                    });
                });
                // ------------------- CONTACTS ------------------- //

                // ------------------- GROUPS ------------------- //
                Route::group(['prefix' => '/groups'], function () {

                    Route::controller(GroupsController::class)->group(function () {
                        Route::post('/create-group', 'create_group');
                        Route::get('/list-groups', 'list_group');
                        Route::get('/show/{id}', 'show');
                        Route::post('/update-group/{id_group}', 'update_group');
                        Route::delete('/remove-group/{id_group}', 'remove_group');
                    });
                });
                // ------------------- GROUPS ------------------- //


                // --------------------------------------------------------------- //
                Route::group(['prefix' => '/organizations'], function () {
                    Route::controller(OrganizationsController::class)->group(function () {
                        Route::post('/', 'create');
                        Route::get('/{id}', 'show');
                        Route::get('/', 'list');
                        Route::delete('/{id}', 'delete');
                        Route::post('/create-configuration', 'create_configuration');
                        Route::get('/configuration/show', 'show_configuration');
                    });
                });

                Route::group(['prefix' => '/organization_type'], function () {
                    Route::controller(OrganizationTypeController::class)->group(function () {
                        Route::get('/', 'index');
                        Route::post('/', 'create');
                        Route::post('/{id}', 'edit');
                        Route::get('/{id}', 'show');
                        Route::delete('/{id}', 'destroy');
                    });
                });

                Route::group(['prefix' => '/organization_status'], function () {
                    Route::controller(OrganizationStatusController::class)->group(function () {
                        Route::get('/', 'index');
                        Route::post('/', 'create');
                        Route::post('/{id}', 'edit');
                        Route::get('/{id}', 'show');
                        Route::delete('/{id}', 'destroy');
                    });
                });

                Route::group(['prefix' => '/address_type'], function () {
                    Route::controller(AddressTypeController::class)->group(function () {
                        Route::get('/', 'index');
                        Route::post('/', 'create');
                        Route::post('/{id}', 'edit');
                        Route::get('/{id}', 'show');
                        Route::delete('/{id}', 'destroy');
                    });
                });

                Route::group(['prefix' => '/email_type'], function () {
                    Route::controller(EmailTypeController::class)->group(function () {
                        Route::get('/', 'index');
                        Route::post('/', 'create');
                        Route::post('/{id}', 'edit');
                        Route::get('/{id}', 'show');
                        Route::delete('/{id}', 'destroy');
                    });
                });

                Route::group(['prefix' => '/phone_type'], function () {
                    Route::controller(PhoneTypeController::class)->group(function () {
                        Route::get('/', 'index');
                        Route::post('/', 'create');
                        Route::post('/{id}', 'edit');
                        Route::get('/{id}', 'show');
                        Route::delete('/{id}', 'destroy');
                    });
                });
                // --------------------------------------------------------------- //


            });
        });
        // ======================== PRIVATE ======================== //


    });
});
