<?php

/*
 * Pemuat otomatis route admin. JANGAN menambah route di sini.
 * Setiap fitur membuat file sendiri: routes/admin/<fitur>.php
 * Prefix URL "/admin", prefix nama "admin.", dan middleware auth + admin sudah terpasang.
 */
foreach (glob(__DIR__.'/admin/*.php') as $file) {
    require $file;
}
