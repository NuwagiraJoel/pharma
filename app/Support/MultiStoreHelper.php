<?php

namespace App\Support;

class MultiStoreHelper
{
    public static function available(): bool
    {
        $storeModelPath = base_path('Modules/MultiStore/Models/Store.php');
        if (!is_file($storeModelPath)) {
            return false;
        }

        return class_exists(\Modules\MultiStore\Models\Store::class);
    }
}
