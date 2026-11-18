<?php

namespace App\Domain\Import;

final class ImportReport
{
    /**
     * @param  list<array{row:int, phone:string, full_name:string, email:?string, social:?string, registered_at:\Carbon\CarbonInterface, origin:string}>  $rows
     * @param  list<array{row:int, reason:string}>  $rejected
     */
    public function __construct(
        public array $rows = [],
        public array $rejected = [],
        public int $accepted = 0,
        public int $created = 0,
        public int $updated = 0,
    ) {}
}
