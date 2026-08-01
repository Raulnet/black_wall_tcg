<?php
require_once 'vendor/autoload.php';


$data = json_decode(file_get_contents(__DIR__.'/.local/debug.json'), true);

file_put_contents(__DIR__.'/.local/debug_2.json', json_encode(['cards' => $data['props']['pageProps']['page']['blades'][2]['cards']['items']], JSON_PRETTY_PRINT));

dd($data['props']['pageProps']['page']['blades'][2]);
