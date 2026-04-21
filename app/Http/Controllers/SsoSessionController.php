<?php

namespace App\Http\Controllers;

use App\Models\SsoSession;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class SsoSessionController extends Controller
{
    /**
     * Create or update SSO session
     * POST /api/sso/session
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'session_id' => 'required|string|max:255',
                'token' => 'required|string',
                'user_info' => 'nullable|array',
                'expires_in' => 'nullable|integer|min:1', // Optional: expiration in seconds
            ], [
                'session_id.required' => 'Session ID is required',
                'token.required' => 'Token is required',
                'user_info.array' => 'User info must be an array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $sessionId = $request->input('session_id');
            $token = $request->input('token');
            $userInfo = $request->input('user_info', []);
            $expiresIn = $request->input('expires_in', 3600); // Default 1 hour
            
            // Calculate expiration time
            $expiredAt = now()->addSeconds($expiresIn);
            
            // Extract user_id from user_info if available (convert to string)
            $userId = isset($userInfo['id']) || isset($userInfo['user_id']) 
                ? (string)($userInfo['id'] ?? $userInfo['user_id']) 
                : null;
            
            Log::info('Creating or updating SSO session:', [
                'session_id' => $sessionId,
                'user_id' => $userId
            ]);
            
            // Create or update session
            $session = SsoSession::createOrUpdate(
                $sessionId,
                $token,
                $userInfo,
                $expiredAt,
                $userId
            );

            return response()->json([
                'success' => true,
                'message' => 'SSO session saved successfully',
                'data' => [
                    'session_id' => $session->session_id,
                    'expired_at' => $session->expired_at,
                    'created_at' => $session->created_at,
                    'updated_at' => $session->updated_at
                ]
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating SSO session: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create SSO session: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get SSO session by session_id
     * GET /api/sso/session/{session_id}
     */
    public function show(string $sessionId): JsonResponse
    {
        try {
            Log::info('Retrieving SSO session:', [
                'session_id' => $sessionId
            ]);
            
            $session = SsoSession::findValid($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found or expired'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'session_id' => $session->session_id,
                    'user_info' => $session->user_info,
                    'token' => $session->token,
                    'expired_at' => $session->expired_at,
                    'created_at' => $session->created_at,
                    'updated_at' => $session->updated_at
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving SSO session: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve SSO session'
            ], 500);
        }
    }

    /**
     * Delete SSO session
     * DELETE /api/sso/session/{session_id}
     */
    public function destroy(string $sessionId): JsonResponse
    {
        try {
            Log::info('Deleting SSO session:', [
                'session_id' => $sessionId
            ]);
            
            $session = SsoSession::where('session_id', $sessionId)->first();
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }
            
            $session->delete();

            return response()->json([
                'success' => true,
                'message' => 'SSO session deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting SSO session: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete SSO session'
            ], 500);
        }
    }

    /**
     * Check if session is valid
     * GET /api/sso/session/{session_id}/validate
     */
    public function validateSession(string $sessionId): JsonResponse
    {
        try {
            $session = SsoSession::findValid($sessionId);
            
            if (!$session) {
                return response()->json([
                    'success' => false,
                    'valid' => false,
                    'message' => 'Session not found or expired'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'valid' => true,
                'data' => [
                    'session_id' => $session->session_id,
                    'expired_at' => $session->expired_at,
                    'time_remaining' => now()->diffInSeconds($session->expired_at) . ' seconds'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'valid' => false,
                'message' => 'Failed to validate session'
            ], 500);
        }
    }

    /**
     * List all active sessions (optional, for admin purposes)
     * GET /api/sso/sessions
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SsoSession::where('expired_at', '>', now());
            
            // Filter by user_id if provided
            if ($request->has('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
            
            $sessions = $query->get();
            
            return response()->json([
                'success' => true,
                'data' => $sessions
            ]);

        } catch (\Exception $e) {
            Log::error('Error listing SSO sessions: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve sessions'
            ], 500);
        }
    }
}