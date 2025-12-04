<?php

namespace App\Console\Commands;

use App\Models\DeviceFeedback;
use App\Models\Devices;
use App\Models\DeviceSchedule;
use App\Models\DeviceSpool;
use Illuminate\Console\Command;

class ScheduleDeviceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:name';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $now = date('H:i');
        $diff = date('H:i', strtotime('-5 minutes'));
        $weekDays = array('Sunday', 'Monday', 'Tuesday', 'Wednesday','Thursday','Friday', 'Saturday');

        // $results = DB::select( DB::raw("SELECT * FROM device_schedules where time between '".$diff."' and '".$now."'"));

        $results = DeviceSchedule::whereNull('deleted_at')->whereBetween('time', [$now, $diff])->get();

        foreach($results as $row){

            $device = Devices::where('id', $row->device)->first();

            $feed = DeviceFeedback::where('device', $row->device)
            ->where('function', $row->command)
            ->first();

            if($feed->status === $row->status){
                //Ja possui status

            }else{
                foreach($row->days as $day){
                    if($day === $weekDays[date('w')]){
                        //Dia habilitado
                        if($row->last_execution){
                            $last_run = new \DateTime($row->last_execution);
                            $now = new \DateTime(now());
    
                            $diff = $now->diff($last_run);
    
                            if($last_run->format('Y-m-d') === $now->format('Y-m-d')){
                                //  já executou hoje
                                //  break;
                            }else{
                                //Executa
                                DeviceSpool::create([
                                    'user_id' => $row->owner,
                                    'mac_address' => $device->mac_address,
                                    'command' => $row->command,
                                ]);

                                DeviceSchedule::where('id', $row->id)->update([
                                    'last_execution' => now()
                                ]);
                            }
                        }else{
                            //Executa
                            DeviceSpool::create([
                                'user_id' => $row->owner,
                                'mac_address' => $device->mac_address,
                                'command' => $row->command,
                            ]);

                            DeviceSchedule::where('id', $row->id)->update([
                                'last_execution' => now()
                            ]);
                        }
                    }
                }
            }

            
        }

    }
}
