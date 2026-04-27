<?php

namespace App\Enums;

enum FinancialTaskCategory: string
{
    case Revenue      = 'revenue';
    case Expense      = 'expense';
    case Tax          = 'tax';
    case Accounting   = 'accounting';
    case Distribution = 'distribution';
    case Reserve      = 'reserve';
}
