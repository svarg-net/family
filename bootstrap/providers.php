<?php

use App\Providers\AppServiceProvider;
use App\Providers\RepositoryServiceProvider;
use Dedoc\Scramble\ScrambleServiceProvider;

return [
    AppServiceProvider::class,
    RepositoryServiceProvider::class,
    ScrambleServiceProvider::class,
];
