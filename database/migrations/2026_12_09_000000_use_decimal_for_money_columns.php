<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money is stored as exact decimals instead of binary floating point (the float() columns are
 * DOUBLE on MySQL), so balances summed over many entries stay exact to the cent.
 * Amounts and balances keep 2 decimals; rates keep 6 for small-value currencies (IDR 0.0031).
 */
return new class extends Migration
{
    private const AMOUNTS = [
        'form_mt1_s' => ['exchange_amount', 'value'],
        'form_1kt_s' => ['exchange_amount_input', 'exchange_amount_output', 'value_input', 'value_output'],
        'form_1db_s' => ['initial_value', 'input', 'output', 'value'],
    ];

    private const RATES = [
        'currencies' => ['buying_rate', 'selling_rate'],
        'form_mt1_s' => ['rate'],
        'form_1kt_s' => ['rate'],
    ];

    // The 1KT amounts are the only money columns with a default.
    private const WITH_DEFAULT = ['form_1kt_s'];

    public function up(): void
    {
        foreach (self::AMOUNTS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($table, $columns) {
                foreach ($columns as $column) {
                    $col = $t->decimal($column, 15, 2);
                    if (in_array($table, self::WITH_DEFAULT, true)) $col->default(0);
                    $col->change();
                }
            });
        }

        foreach (self::RATES as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column) $t->decimal($column, 15, 6)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::AMOUNTS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($table, $columns) {
                foreach ($columns as $column) {
                    $col = $table === 'form_1db_s' ? $t->double($column) : $t->float($column);
                    if (in_array($table, self::WITH_DEFAULT, true)) $col->default(0);
                    $col->change();
                }
            });
        }

        foreach (self::RATES as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column) $t->float($column)->change();
            });
        }
    }
};
