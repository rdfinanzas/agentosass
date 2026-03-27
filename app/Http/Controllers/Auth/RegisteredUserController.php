<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        $plans = [
            'free' => config('lw-plans.free'),  // Start
            'plan_1' => config('lw-plans.paid.plan_1'), // Pro
            'plan_2' => config('lw-plans.paid.plan_2'), // Enterprise
        ];

        return view('auth.register', compact('plans'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|confirmed|min:8',
            'plan' => 'required|in:free,plan_1,plan_2',
        ]);

        $selectedPlan = $request->input('plan', 'free');

        Auth::login($user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]));

        // Guardar el plan seleccionado en session para usarlo después
        session(['selected_plan' => $selectedPlan]);

        event(new Registered($user));

        return redirect(RouteServiceProvider::HOME);
    }
}
