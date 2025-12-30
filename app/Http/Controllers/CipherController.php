<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LiveKit\AccessToken;
use LiveKit\AccessTokenPrivilegedGrants;

class CipherController extends Controller
{
    public function createSession(Request $request, Course $course): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $user = $request->user();

        $roomName = 'cipher-'.md5($course->id.$user->id.time());

        $session = \App\Models\CipherSession::create([
            'course_id' => $course->id,
            'title' => $request->title,
            'room_name' => $roomName,
            'host_id' => $user->id,
            'is_active' => true,
        ]);

        return response()->json([
            'session' => $session,
            'token' => $this->generateToken($session, $user),
            'url' => config('services.livekit.url'),
        ]);
    }

    public function joinSession(\App\Models\CipherSession $session, Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'session' => $session,
            'token' => $this->generateToken($session, $user),
            'url' => config('services.livekit.url'),
        ]);
    }

    public function endSession(\App\Models\CipherSession $session): JsonResponse
    {
        $session->update(['is_active' => false]);

        return response()->json(['message' => 'Session ended']);
    }

    public function listSessions(Course $course): JsonResponse
    {
        $sessions = \App\Models\CipherSession::where('course_id', $course->id)
            ->where('is_active', true)
            ->with('host:id,name')
            ->get();

        return response()->json(['sessions' => $sessions]);
    }

    private function generateToken(\App\Models\CipherSession $session, User $user): string
    {
        $grant = new AccessTokenPrivilegedGrants;
        $grant->setRoomJoin(true);
        $grant->setRoom($session->room_name);
        $grant->setIdentity($user->id.'-'.$user->name);
        $grant->setName($user->name);

        $isHost = $user->id === $session->host_id;

        if ($isHost) {
            $grant->setCanPublish(true);
            $grant->setCanSubscribe(true);
            $grant->setCanPublishData(true);
            $grant->setCanAdmin(true);
        } else {
            $grant->setCanPublish(true);
            $grant->setCanSubscribe(true);
            $grant->setCanPublishData(true);
            $grant->setCanAdmin(false);
        }

        $token = new AccessToken(
            config('services.livekit.api_key'),
            config('services.livekit.api_secret'),
            $grant
        );

        return $token->toJwt();
    }
}
