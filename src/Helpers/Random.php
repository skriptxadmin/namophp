<?php

namespace App\Helpers;

class Random
{
    /**
     * Generate a random string from the supplied characters.
     */
    public function random(string $characters, int $length = 6): string
    {
        if ($length < 1 || $characters === '') {
            return '';
        }

        $charactersLength = strlen($characters);
        $randomString = '';

        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[
                random_int(0, $charactersLength - 1)
            ];
        }

        return $randomString;
    }

    /**
     * Generate a random alphanumeric string.
     */
    public function string(int $length = 6): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

        return $this->random($characters, $length);
    }

    /**
     * Generate a numeric OTP.
     *
     * The first digit cannot be zero.
     */
    public function otp(int $length = 6): string
    {
        if ($length < 1) {
            return '';
        }

        $firstChars = '123456789';
        $otherChars = '0123456789';

        $otp = $firstChars[random_int(0, strlen($firstChars) - 1)];

        for ($i = 1; $i < $length; $i++) {
            $otp .= $otherChars[random_int(0, strlen($otherChars) - 1)];
        }

        return $otp;
    }

    /**
     * Generate a URL-friendly slug with a random suffix.
     */
    public function slug(string $title, int $suffix_length = 6): string
    {
        $slug = strtolower($title);

        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim($slug ?? '', '-');
        $slug = preg_replace('/-+/', '-', $slug) ?? '';

        $suffix = strtolower($this->string($suffix_length));

        return $suffix !== ''
            ? $slug . '-' . $suffix
            : $slug;
    }

    /**
     * Convert camelCase to snake_case.
     */
    public function camelToSnake(string $input): string
    {
        return strtolower(
            preg_replace('/([a-z])([A-Z])/', '$1_$2', $input) ?? $input
        );
    }

    /**
     * Convert snake_case to camelCase.
     */
    public function snakeToCamel(string $string): string
    {
        return lcfirst(
            str_replace(
                ' ',
                '',
                ucwords(str_replace('_', ' ', $string))
            )
        );
    }
}
