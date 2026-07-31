<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class BoDieuKhien extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function vnd($amount): string
    {
        return number_format((float) ($amount ?? 0), 0, ",", ".") . " ₫";
    }

    protected function slugify(string $text): string
    {
        $text = mb_strtolower($text, "UTF-8");
        $text = str_replace(["đ", "Đ"], "d", $text);
        $text = preg_replace(
            "/[\x{0300}-\x{036f}]/u",
            "",
            normalizer_normalize($text, \Normalizer::FORM_D),
        );
        $text = preg_replace("/[^a-z0-9]+/i", "-", $text);
        return trim($text, "-");
    }
}
