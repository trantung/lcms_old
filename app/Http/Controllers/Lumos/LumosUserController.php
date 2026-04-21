<?php

namespace App\Http\Controllers\Lumos;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\Lumos\LumosUser;

class LumosUserController extends Controller
{
    /**
     * Helper method to return success response
     */
    private function responseSuccess($statusCode, $message)
    {
        return response()->json([
            'code' => $statusCode,
            'data' => $message,
            'message' => 'Success'
        ], 200);
    }

    /**
     * Register a new user
     * POST /api/lumos/user/register
     */
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:lumos_users',
                'password' => 'required|string|min:8|confirmed',
            ], [
                'name.required' => 'Tên là bắt buộc',
                'email.required' => 'Email là bắt buộc',
                'email.email' => 'Email không hợp lệ',
                'email.unique' => 'Email đã tồn tại',
                'password.required' => 'Mật khẩu là bắt buộc',
                'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự',
                'password.confirmed' => 'Xác nhận mật khẩu không khớp',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = LumosUser::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Create token for the user
            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->responseSuccess(200, [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ],
                'token' => $token,
                'token_type' => 'Bearer'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Đã xảy ra lỗi khi đăng ký',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Login user and return token
     * POST /api/lumos/user/login
     */
    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|string|email',
                'password' => 'required|string',
            ], [
                'email.required' => 'Email là bắt buộc',
                'email.email' => 'Email không hợp lệ',
                'password.required' => 'Mật khẩu là bắt buộc',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Attempt to authenticate using lumos guard
            if (!Auth::guard('lumos')->attempt($request->only('email', 'password'))) {
                return response()->json([
                    'code' => 401,
                    'message' => 'Email hoặc mật khẩu không đúng',
                    'data' => null
                ], 401);
            }

            $user = Auth::guard('lumos')->user();
            
            // Create new token
            $token = $user->createToken('auth_token')->plainTextToken;

            return $this->responseSuccess(200, [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar,
                ],
                'token' => $token,
                'token_type' => 'Bearer'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Đã xảy ra lỗi khi đăng nhập',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logout user (revoke token)
     * POST /api/lumos/user/logout
     */
    public function logout(Request $request)
    {
        try {
            // Revoke the token that was used to authenticate the current request
            $request->user()->currentAccessToken()->delete();

            return $this->responseSuccess(200, [
                'message' => 'Đăng xuất thành công'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Đã xảy ra lỗi khi đăng xuất',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get authenticated user info
     * GET /api/lumos/user/me
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();
            
            return $this->responseSuccess(200, [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Đã xảy ra lỗi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user profile
     * PUT /api/lumos/user/profile
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|string|email|max:255|unique:lumos_users,email,' . $user->id,
                'avatar' => 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:2048', // Max 2MB
            ], [
                'name.string' => 'Tên phải là chuỗi ký tự',
                'name.max' => 'Tên không được vượt quá 255 ký tự',
                'email.email' => 'Email không hợp lệ',
                'email.unique' => 'Email đã tồn tại',
                'avatar.image' => 'File phải là hình ảnh',
                'avatar.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif, webp',
                'avatar.max' => 'Kích thước hình ảnh không được vượt quá 2MB',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = [];

            // Update name if provided
            if ($request->has('name')) {
                $updateData['name'] = $request->name;
            }

            // Update email if provided
            if ($request->has('email')) {
                $updateData['email'] = $request->email;
            }

            // Handle avatar upload
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                
                // Generate unique filename
                $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                
                // Store file in public/avatars directory
                $directory = 'public/avatars';
                $filePath = $file->storeAs($directory, $fileName);
                
                // Remove 'public/' prefix for URL
                $cleanFilePath = str_replace('public/', '', $filePath);
                
                // Generate full URL
                $avatarUrl = url('/storage') . '/' . $cleanFilePath;
                
                // Delete old avatar if exists
                if ($user->avatar) {
                    $oldFilePath = str_replace(url('/storage') . '/', '', $user->avatar);
                    if (Storage::exists('public/' . $oldFilePath)) {
                        Storage::delete('public/' . $oldFilePath);
                    }
                }
                
                $updateData['avatar'] = $avatarUrl;
            }

            // Update user data
            if (!empty($updateData)) {
                $user->update($updateData);
                $user->refresh();
            }

            return $this->responseSuccess(200, [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'code' => 500,
                'message' => 'Đã xảy ra lỗi khi cập nhật thông tin',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

