<?php

namespace App\Http\Controllers;

class ExpenseController extends TransactionController
{
    protected function type(): string
    {
        return 'expense';
    }

    protected function label(): string
    {
        return 'Pengeluaran';
    }

    protected function routePrefix(): string
    {
        return 'expense';
    }
}
