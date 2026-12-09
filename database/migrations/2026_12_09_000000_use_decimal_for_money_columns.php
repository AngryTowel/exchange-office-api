<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Money is stored as exact decimals instead of float/double. MySQL's FLOAT keeps only ~7 significant
 * digits, so amounts above ~100,000.00 could lose their cents before they were even stored.
 * Amounts and balances keep 2 decimals; rates keep 6 for small-value currencies (IDR 0.0038).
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
            $this->trimFloatNoise($table, $columns);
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

    /**
     * A rate read from a single-precision FLOAT carries noise past its 7th significant digit
     * (61.6538 becomes 61.653801 at 6 decimals). Round each existing rate back to 7 significant digits.
     */
    private function trimFloatNoise(string $table, array $columns): void
    {
        DB::table($table)->select(['id', ...$columns])->orderBy('id')->each(function ($row) use ($table, $columns) {
            $clean = [];
            foreach ($columns as $column) $clean[$column] = (float) sprintf('%.7g', (float) $row->{$column});
            DB::table($table)->where('id', $row->id)->update($clean);
        });
    }
};
