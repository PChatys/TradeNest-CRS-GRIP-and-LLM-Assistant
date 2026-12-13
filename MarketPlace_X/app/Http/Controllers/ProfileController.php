<?php

namespace App\Http\Controllers;

use App\Http\Controllers\API\RestApiUserArchiveController;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use App\Http\Requests\UserArchiveRequest;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }
        $request->user()->save();
        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);
        $user = $request->user();

        $deleteUserRequest = new UserArchiveRequest([
            'user_id' => $user->id, 

        ]);

        $delete_user = new RestApiUserArchiveController();
        $response = $delete_user->store($deleteUserRequest);

        if ($response->getStatusCode() === 403 || $response->getStatusCode() === 404) {
            
            $message = $response->getData()->message ?? 'Wystąpił błąd podczas próby usunięcia konta.';
            
            
            return redirect()->back()->with('error', $message);
        }

        Log::info("Usunięcie użytkownika z bazy danych");
       
        Auth::logout();
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return Redirect::to('/')->with('success', 'Konto zostało pomyślnie usunięte.');
    }
}
