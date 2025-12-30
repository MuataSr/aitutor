<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ProfileController extends Controller
{
    /**
     * Show the user's profile page.
     */
    public function show(Request $request)
    {
        $user = $request->user();

        $preferences = $user->notification_preferences ?? [
            'email' => true,
            'assignments' => true,
            'announcements' => true,
            'grades' => false,
        ];

        return Inertia::render('Profile', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar ? Storage::url($user->avatar) : null,
                'initials' => $this->getInitials($user->name),
                'is_admin' => $user->isAdmin(),
                'role' => $user->role,
                'created_at' => $user->created_at,
                'enrolled_courses_count' => $user->courses()->count(),
                'teaching_courses_count' => $user->teachingCourses()->count(),
                'notification_preferences' => $preferences,
            ],
        ]);
    }

    /**
     * Update the user's profile.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the user's avatar.
     */
    public function updateAvatar(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'max:2048'], // 2MB max, accepts jpeg, png, gif, bmp, webp, etc.
        ]);

        // Delete old avatar if exists
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Store new avatar with original extension preserved
        $file = $request->file('avatar');
        $filename = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('avatars', $filename, 'public');

        $user->update(['avatar' => $path]);

        return back()->with('success', 'Avatar updated successfully.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    /**
     * Update the user's notification preferences.
     */
    public function updateNotifications(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'notification_preferences' => ['required', 'array'],
            'notification_preferences.email' => ['boolean'],
            'notification_preferences.assignments' => ['boolean'],
            'notification_preferences.announcements' => ['boolean'],
            'notification_preferences.grades' => ['boolean'],
        ]);

        $user->update([
            'notification_preferences' => $validated['notification_preferences'],
        ]);

        return back()->with('success', 'Notification preferences updated successfully.');
    }

    /**
     * Get initials from name.
     */
    private function getInitials(string $name): string
    {
        $initials = collect(explode(' ', $name))
            ->map(fn($word) => $word[0] ?? '')
            ->join('');

        return strtoupper(substr($initials, 0, 2));
    }
}
