<?php
if (!defined('ABSPATH')) exit;

class EWC_Validator {
    public static function sanitize_text($v){ return trim(wp_strip_all_tags((string)$v)); }

    public static function validate($data){
        $errors = [];

        if (!wp_verify_nonce($data['nonce'] ?? '', 'ewc_submit')) {
            $errors['form'] = 'Sigurnosna provjera nije prošla.';
        }

        $first   = self::sanitize_text($data['first_name'] ?? '');
        $last    = self::sanitize_text($data['last_name'] ?? '');
        $email   = sanitize_email($data['email'] ?? '');
        $phone   = self::sanitize_text($data['phone'] ?? '');
        $city    = self::sanitize_text($data['city'] ?? '');
        $receipt = self::sanitize_text($data['receipt'] ?? '');
        $country = self::sanitize_text($data['country'] ?? '');

        if ($first === '')       $errors['first_name'] = '*Obavezna ispuna polja';
        if ($last === '')        $errors['last_name']  = '*Obavezna ispuna polja';
        if ($city === '')        $errors['city']       = '*Obavezna ispuna polja';
        if ($receipt === '')     $errors['receipt']    = '*Obavezna ispuna polja';
        if ($phone === '')       $errors['phone']      = '*Obavezna ispuna polja';
        if ($country === '')     $errors['country']    = '*Obavezna ispuna polja';
        if (!is_email($email))   $errors['email']      = 'Neispravan email';

        return [$errors, compact('first','last','email','phone','city','receipt','country')];
    }
}
