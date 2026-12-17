<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    public const CURRENT = 1;

    public $incrementing = false;

    protected $fillable = ['id', 'mopay_receiver', 'updated_by'];

    public static function mopayReceiver(): ?string
    {
        return self::find(self::CURRENT)?->mopay_receiver;
    }
}
