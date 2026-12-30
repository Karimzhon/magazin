<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Пользователи. Доступно только суперадмину, это проверяют маршруты.
 */
class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::orderBy('id')->paginate(50));
    }

    public function store(UserRequest $request): UserResource
    {
        return new UserResource(User::create($request->validated()));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $data = $request->safe()->except('password');
        $password = $request->validated('password');

        $user->fill($data);

        if ($password) {
            $user->changePassword($password);
        }

        $user->save();

        return new UserResource($user);
    }
}
