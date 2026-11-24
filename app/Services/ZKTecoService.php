<?php

namespace App\Services;

use Rats\Zkteco\Lib\ZKTeco;

class ZKTecoService
{
    protected $zk;

    public function connect($ip, $port = 4370)
    {
        $this->zk = new ZKTeco($ip, $port);

        return $this->zk->connect();
    }

    public function getAttendanceLogs()
    {
        return $this->zk->getAttendance();
    }

    public function disconnect()
    {
        return $this->zk->disconnect();
    }
}
