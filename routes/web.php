<?php

/*
 * Pemuat otomatis route toko. JANGAN menambah route di sini.
 * Setiap fitur membuat file sendiri: routes/shop/<fitur>.php
 */
foreach (glob(__DIR__.'/shop/*.php') as $file) {
    require $file;
}
