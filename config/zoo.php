<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zoo Domain Connection
    |--------------------------------------------------------------------------
    |
    | The zoo domain models (animals, species, enclosures, keepers, tickets,
    | notes) read and write through this connection. Users, sessions and
    | Filament's own tables always stay on the default connection, so the
    | domain can be moved to MongoDB without touching the rest of the app.
    |
    */

    'connection' => env('ZOO_DB_CONNECTION', 'sqlite'),

];
