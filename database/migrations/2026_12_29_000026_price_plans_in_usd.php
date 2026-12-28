<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')->update(['currency' => 'usd']);

        $prices = [
            'essentiel' => 12000,
            'progression' => 16000,
            'standard' => 16000,
            'intensif' => 18000,
            'platinum' => 18000,
        ];

        foreach ($prices as $slug => $priceCents) {
            DB::table('plans')->where('slug', $slug)->update(['price_cents' => $priceCents]);
        }
    }

    public function down(): void
    {
        DB::table('plans')->update(['currency' => 'cad']);
    }
};
