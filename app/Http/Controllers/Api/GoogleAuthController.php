<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect to Google
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Google Callback
     */
    public function callback()
    {
        $googleUser = Socialite::driver('google')->user();

        $email = $googleUser->getEmail();

        // Pastikan email Google sudah terverifikasi
        if (
            !$email ||
            !($googleUser->user['verified_email'] ?? false)
        ) {
            abort(403, 'Email Google belum terverifikasi.');
        }

        // Cari berdasarkan Google ID
        $user = User::where('google_id', $googleUser->getId())
            ->first();

        if (!$user) {
            // Cari akun berdasarkan email
            $user = User::where('email', $email)->first();

            if ($user && $user->google_id) {
                abort(409, 'Email sudah terhubung dengan akun Google lain.');
            }

            if (!$user) {
                $user = new User();
                $user->name = $googleUser->getName() ?? $email;
                $user->email = $email;
                $user->password = null;
            }

            // Hubungkan akun dengan Google
            $user->google_id = $googleUser->getId();
            $user->email_verified_at = now();
            $user->save();
        }

        // Buat kode autentikasi sementara
        $code = Str::random(64);

        Cache::put(
            'google_auth_' . hash('sha256', $code),
            $user->id,
            now()->addMinute()
        );

        // Redirect kembali ke frontend
        $frontendUrl = rtrim(
            config('services.frontend.url'),
            '/'
        );

        return redirect()->away(
            $frontendUrl . '/auth/callback?code=' . urlencode($code)
        );
    }

    /**
     * Exchange temporary code to Sanctum token
     */
    public function exchange(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:64'],
        ]);

        // Ambil dan hapus kode agar hanya bisa digunakan sekali
        $userId = Cache::pull(
            'google_auth_' . hash('sha256', $validated['code'])
        );

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Kode autentikasi tidak valid atau sudah kedaluwarsa.',
                'errors' => null,
            ], 401);
        }

        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
                'errors' => null,
            ], 404);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'data' => [
                'user' => (new UserResource($user))->resolve(),
                'token' => $token,
            ],
        ]);
    }
}
