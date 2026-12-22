<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

if (! function_exists('label_in_sentence')) {
    /**
     * A label for the middle of a sentence: "Down payment" becomes "down payment", but the Indonesian "DP" stays "DP".
     */
    function label_in_sentence(string $label): string
    {
        return mb_strtoupper($label) === $label ? $label : mb_strtolower($label);
    }
}

if (! function_exists('datetime_wib')) {
    /**
     * Converts first, so a UTC time (from Midtrans, for example) prints the WIB clock time.
     */
    function datetime_wib(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->setTimezone(config('app.timezone'))->translatedFormat('j M Y, H:i').' WIB';
    }
}

if (! function_exists('whatsapp_number')) {
    /**
     * WhatsApp numbers are saved as 628…, the format wa.me links need.
     */
    function whatsapp_number(string $input): string
    {
        $digits = preg_replace('/\D/', '', $input);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
