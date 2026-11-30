<?php

namespace App\Domain\Import;

final class ImportReport
{
    /**
     * @param  list<array{row:int, phone:string, full_name:string, email:?string, social:?string, registered_at:\Carbon\CarbonInterface, origin:string}>  $rows
     * @param  list<array{row:int, reason:string}>  $rejected
     * @param  array{CSV:int, Excel:int, Ambos:int, '':int}  $origins  filas aceptadas por Origen
     */
    public function __construct(
        public array $rows = [],
        public array $rejected = [],
        public int $accepted = 0,
        public int $created = 0,
        public int $updated = 0,
        public int $repeated = 0,
        public array $origins = ['CSV' => 0, 'Excel' => 0, 'Ambos' => 0, '' => 0],
    ) {}
}
