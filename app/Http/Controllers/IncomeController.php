<?php

namespace App\Http\Controllers;

class IncomeController extends TransactionController
{
    protected function type(): string
    {
        return 'income';
    }

    protected function label(): string
    {
        return 'Pemasukan';
    }

    protected function routePrefix(): string
    {
        return 'income';
    }
}
