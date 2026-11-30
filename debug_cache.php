<?php

use Illuminate\Support\Facades\DB;

foreach (DB::table('cache')->get() as $r) {
    echo $r->key, ' => ', substr($r->value, 0, 400), PHP_EOL, '---', PHP_EOL;
}
