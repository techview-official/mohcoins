<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Throwable;

class AdminProfileController extends Controller
{
    /**
     * Display the admin profile page.
     */
    public function edit()
    {
        $user = Auth::user();

        return view('admin.profile', compact('user'));
    }
}
