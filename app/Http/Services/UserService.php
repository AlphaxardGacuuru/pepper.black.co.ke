<?php

namespace App\Http\Services;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserService extends Service
{
    /*
     * Get All Users
     */
    public function index($request)
    {
        if ($request->filled("idAndName")) {
            $userQuery = User::select("id", "name");

            $users = $userQuery
                ->orderBy("id", "DESC")
                ->get();

            return $users;
        }

        $query = new User;

        $query = $this->search($query, $request);

        $users = $query
            ->withCount("pushSubscriptions")
            ->orderby("id", "DESC")
            ->paginate();

        return $users;
    }

    /**
     * Platform-wide account counts for the super admin's users page.
     *
     * @return array{total: int, verified: int, storeOwners: int, newThisMonth: int}
     */
    public function stats(): array
    {
        return [
            'total' => User::query()->count(),
            'verified' => User::query()->whereNotNull('email_verified_at')->count(),
            'storeOwners' => User::query()
                ->has('stores')
                ->count(),
            'newThisMonth' => User::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
        ];
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return User::findOrFail($id);
    }

    /**
     * Create a new user (registration logic)
     *
     * @throws ValidationException
     */
    public function store($request)
    {
        $user = User::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
        ]);

        return $user;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($request, $id)
    {
        $user = User::findOrFail($id);
        $user->name = $request->filled('name') ? $request->input('name') : $user->name;
        $user->phone = $request->filled('phone') ? $request->input('phone') : $user->phone;

        $isSuperAdmin = (bool) $request->user()?->isSuperAdmin();

        // Users change their own password from Settings > Security (which
        // asks for the current one); here only the platform owner can.
        if ($isSuperAdmin && $request->filled('password')) {
            $user->password = Hash::make($request->input('password'));
        }

        // Merge, so a partial update can't wipe other keys (onboarding and
        // notification preferences live here too).
        if ($request->filled('settings')) {
            $user->settings = array_merge((array) ($user->settings ?? []), (array) $request->input('settings'));
        }

        // Only the platform owner assigns roles (a user could otherwise
        // make themselves a Super Admin).
        // has() rather than filled(), so an empty list removes every role.
        if ($isSuperAdmin && $request->has('userRoles')) {
            $user->syncRoles($request->userRoles);
        }

        $saved = $user->save();

        return [$saved, "Account Updated", $user];
    }

    /*
     * Soft Delete Service
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $deleted = $user->delete();

        return [$deleted, $user->name . " deleted"];
    }

    /*
     * Force Delete Service
     */
    public function forceDestroy($id)
    {
        $user = User::findOrFail($id);

        // Get old thumbnail and delete it
        $oldThumbnail = substr($user->thumbnail, 9);

        Storage::disk("public")->delete($oldThumbnail);

        $deleted = $user->delete();

        return [$deleted, $user->name . " deleted"];
    }

    /**
     * Get Auth.
     */
    public function auth()
    {
        if (auth("sanctum")->check()) {

            $auth = auth('sanctum')->user();

            return new UserResource($auth);
        } else {
            return response(["message" => "Not Authenticated"], 401);
        }
    }

    /*
     * Search
     */
    public function search($query, $request)
    {
        $roleId = $request->roleId;

        if ($request->filled("roleId")) {
            $roleName = Role::find($roleId)->name;

            $query = $query->role($roleName);
        }

        $name = $request->input("name");

        if ($request->filled("name")) {
            $query = $query->where("name", "LIKE", "%" . $name . "%");
        }

        return $query;
    }
}
