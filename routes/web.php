<?php

/*
|--------------------------------------------------------------------------
| Modular Web Routes — FindBack UNIMUS
|--------------------------------------------------------------------------
| Setiap modul memiliki file route terpisah di routes/modules/ untuk
| menghindari merge conflict. Edit hanya file modul milik masing-masing.
*/

require __DIR__.'/modules/auth.php';
require __DIR__.'/modules/inventory.php';
require __DIR__.'/modules/master_dashboard.php';
require __DIR__.'/modules/catalog.php';
require __DIR__.'/modules/returns.php';
