<?php

namespace App\Helpers;

class CurrencyHelper
{
    /**
     * Get currency symbol for a given currency code
     */
    public static function getSymbol(string $currency): string
    {
        $symbols = [
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
            'AUD' => 'A$',
            'CAD' => 'C$',
            'CHF' => 'CHF ',
            'CNY' => '¥',
            'INR' => '₹',
            'PKR' => 'Rs ',
            'BRL' => 'R$',
            'MXN' => '$',
            'RUB' => '₽',
            'ZAR' => 'R ',
            'NGN' => '₦',
            'GHS' => '₵',
            'KES' => 'KSh ',
            'SGD' => 'S$',
            'HKD' => 'HK$',
            'NZD' => 'NZ$',
            'SEK' => 'kr ',
            'NOK' => 'kr ',
            'DKK' => 'kr ',
            'PLN' => 'zł ',
            'THB' => '฿',
            'MYR' => 'RM ',
            'IDR' => 'Rp ',
            'PHP' => '₱',
            'VND' => '₫',
            'KRW' => '₩',
            'AED' => 'د.إ ',
            'SAR' => '﷼ ',
            'ILS' => '₪',
            'TRY' => '₺',
            'EGP' => 'E£ ',
            'BDT' => '৳ ',
            'NPR' => 'Rs ',
            'LKR' => 'Rs ',
            'MMK' => 'K ',
            'KHR' => '៛',
            'LAK' => '₭',
        ];

        return $symbols[$currency] ?? $currency . ' ';
    }
}


















