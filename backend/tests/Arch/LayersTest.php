<?php

arch('controllers do not use the DB facade (transactions belong to services)')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('models do not call services')
    ->expect('App\Models')
    ->not->toUse('App\Services');

arch('services do not build http responses')
    ->expect('App\Services')
    ->not->toUse(['Illuminate\Http\JsonResponse', 'Illuminate\Http\Request']);

arch('no debugging calls are left in the application')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
