<?php

namespace App\Http\Controllers;

class SampleController extends Controller
{
    public function inicio()
    {
        return view('welcome');
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }
}