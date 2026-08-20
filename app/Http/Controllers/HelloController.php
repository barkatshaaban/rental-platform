<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HelloController extends Controller
{
    public function greet(string $name)
    {
        return "Habari, {$name}! Karibu kwenye mradi wako wa Laravel.";
    }
}
