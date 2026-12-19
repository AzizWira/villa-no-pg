<?php
namespace App\Http\Middleware; class PreventRequestsDuringMaintenance extends \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance { protected $except=[]; }
