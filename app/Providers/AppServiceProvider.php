<?php

namespace App\Providers;

use App\Events\StockCritical;
use App\Listeners\NotifierStockCritique;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(StockCritical::class, NotifierStockCritique::class);
    }
}
