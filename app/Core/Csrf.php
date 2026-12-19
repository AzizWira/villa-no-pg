<?php
namespace App\Core; final class Csrf { public static function token(): string { return csrf_token(); } public static function validate(): void {} public static function field(): string { return csrf_field(); } }
