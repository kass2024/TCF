<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralSetting extends Model
{
    public const CURRENT = 1;

    public $incrementing = false;

    protected $fillable = [
        'id', 'enabled', 'commission_percent', 'first_purchase_only',
        'tree_enabled', 'tree_depth', 'tree_percent',
        'hold_days', 'cookie_days', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'commission_percent' => 'float',
            'first_purchase_only' => 'boolean',
            'tree_enabled' => 'boolean',
            'tree_depth' => 'integer',
            'tree_percent' => 'float',
            'hold_days' => 'integer',
            'cookie_days' => 'integer',
        ];
    }

    public static function current(): self
    {
        $setting = self::find(self::CURRENT);

        if ($setting !== null) {
            return $setting;
        }

        return new self([
            'id' => self::CURRENT,
            'enabled' => true,
            'commission_percent' => 20,
            'first_purchase_only' => true,
            'tree_enabled' => true,
            'tree_depth' => 5,
            'tree_percent' => 5,
            'hold_days' => 14,
            'cookie_days' => 30,
        ]);
    }
}
