<?php

namespace App\Filament\Tinjau\Resources\Orders\Pages;

use App\Filament\Tinjau\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
