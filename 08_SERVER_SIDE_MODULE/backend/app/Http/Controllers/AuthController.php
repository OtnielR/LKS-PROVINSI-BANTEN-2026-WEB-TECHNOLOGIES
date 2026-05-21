<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthLoginRequest;
use App\Http\Requests\AuthRegisterRequest;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(AuthRegisterRequest $request) {
        $data = $request->validated();

        $user = User::create([
            "name" => $data["name"],
            "email"=> $data["email"],
            "password"=> Hash::make($data["password"]),
        ]);

        $token = $user->createToken("auth_token")->plainTextToken;

        return response()->json([
            "status" => "success",
            "message" => "Registration successful",
            "data" => [
                "id" => $user->id,
                "name" => $user->name,
                "email" => $user->email,
                "created_at" => $user->created_at,
                "updated_at" => $user->updated_at,
                "token" => $token,
             ]
        ], 201);
    }

    public function login(AuthLoginRequest $request) {
        $credentials = $request->validated();

        if (!Auth::attempt($credentials)) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Username or password incorrect"
            ], 401));
        }

        $user = User::where("email", $credentials["email"])->first();

        $token = $user->createToken("")->plainTextToken;

        return response()->json([
            "status" => "success",
            "message" => "Login successful",
            "data" => [
                "id" => $user->id,
                "name" => $user->name,
                "email" => $user->email,
                "created_at" => $user->created_at,
                "updated_at" => $user->updated_at,
                "token" => $token,
             ]
        ], 200);
    }

    public function logout() {
        if (!Auth::guard("sanctum")->check()) {
            throw new HttpResponseException(response()->json([
                "status" => "error",
                "message" => "Unauthenticated"
            ], 401));
        }

        $user = Auth::guard("sanctum")->user();

        $user->currentAccessToken()->delete();

        return response()->json([
            "status" => "success",
            "message" => "Logout successful"
        ], 200);
    }
}
