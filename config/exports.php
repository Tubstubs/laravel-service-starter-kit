<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Longest Export
    |--------------------------------------------------------------------------
    |
    | The most rows one exported file may hold, by format. A longer list is
    | refused with a message that asks the person to narrow it with filters.
    |
    */

    'max_rows' => [
        'excel' => 20000,
        'pdf' => 5000,
    ],

];
