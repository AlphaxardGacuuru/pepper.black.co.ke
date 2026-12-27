<?php

namespace App\Http\Services;

use App\Http\Resources\StaffResource;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffService extends Service
{
    /*
     * Get All Staff
     */
    public function index(Request $request)
    {
        $query = $this->accessibleStaff();

        $query = $this->search($query, $request);

        $query = $query
            ->with([
                "user:id,name,avatar,email,phone,gender",
                "roles",
            ])
            ->orderBy("id", "DESC");

        if ($request->filled("idAndName")) {
            $staff = $query
                ->get();
        } else {
            $staff = $query
                ->paginate(min(max($request->integer("perPage", 20), 1), 100))
                ->appends($request->all());
        }

        return [true, $staff->count() . " Staff Retrieved Successfully.", $staff];
    }

    /*
     * Get One Staff
     */
    public function show($id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        return new StaffResource($staff);
    }

    /**
     * Users whose name, email or phone matches, for adding as staff. Only
     * enough to recognise them: the name, a masked email and the avatar,
     * so store owners can't collect customers' contacts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchUsers(Request $request): array
    {
        $search = str($request->input("search"))
            ->squish()
            ->toString();

        return User::query()
            ->whereKeyNot($request->user()->id)
            ->where(fn (Builder $query) => $query
                ->where("name", "LIKE", "%{$search}%")
                ->orWhere("email", "LIKE", "{$search}%")
                ->orWhere("phone", "LIKE", "%{$search}%"))
            ->orderBy("name")
            ->limit(10)
            ->get()
            ->map(fn (User $user) => [
                "id" => $user->id,
                "name" => $user->name,
                "email" => self::maskEmail($user->email),
                "avatar" => $user->avatar,
                // Whether the form asks for them, without revealing them.
                "hasPhone" => filled($user->phone),
                "hasGender" => filled($user->gender),
            ])
            ->all();
    }

    /**
     * "jane.doe@gmail.com" becomes "ja•••@gmail.com".
     */
    public static function maskEmail(string $email): string
    {
        return str($email)
            ->before("@")
            ->limit(2, "")
            ->append("•••@", str($email)->after("@"))
            ->toString();
    }

    /*
     * Store
     */
    public function store($request)
    {
        $store = Store::query()
            ->accessibleBy($request->user())
            ->find($request->storeId);

        if (! $store) {
            return [false, "Pick one of your stores", "", 422];
        }

        $staffQuery = $request->filled("userId")
            ? User::whereKey($request->input("userId"))
            : User::where("email", $request->email);

        // Check if User exists
        $doesntExist = $staffQuery->doesntExist();

        if ($doesntExist) {
            $staff = new User;
            $staff->name = $request->input("name");
            $staff->email = $request->input("email");
            $staff->phone = $request->input("phone");
            $staff->gender = $request->input("gender");
            $staff->password = Hash::make($request->input("email"));
        } else {
            $staff = $staffQuery->first();

            // Check if staff Already Exists
            $staffExists = UserStore::where("user_id", $staff->id)
                ->where("store_id", $request->storeId)
                ->exists();

            if ($staffExists) {
                return [false, "Staff Already Exists", "", 422];
            }

            // Sign-up doesn't ask for a phone or gender, so fill in what their
            // account lacks, never overwriting what they gave themselves.
            $staff->forceFill(collect($request->only(["phone", "gender"]))
                ->filter()
                ->filter(fn ($value, $key) => blank($staff->{$key}))
                ->all());
        }

        $saved = DB::transaction(function() use ($request, $staff) {
            $saved = $staff->save();

            $userStore = new UserStore;
            $userStore->user_id = $staff->id;
            $userStore->store_id = $request->storeId;
            $userStore->type = "staff";
            $userStore->save();

            $userStore->syncRoles($request->userRoles);

            return $saved;
        });

        $message = $staff->name . " Added Successfully";

        return [$saved, $message, $staff, 200];
    }

    /*
     * Update Staff
     */
    public function update($request, $id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        if ($request->filled("name")) {
            $staff->user->name = $request->input("name");
        }

        if ($request->filled("email")) {
            $staff->user->email = $request->input("email");
        }

        if ($request->filled("phone")) {
            $staff->user->phone = $request->input("phone");
        }

        if ($request->filled("gender")) {
            $staff->user->gender = $request->input("gender");
        }

        if ($request->filled("password")) {
            $staff->user->password = Hash::make($request->input("email"));
        }

        if ($request->filled("storeId")) {
            Store::query()
                ->accessibleBy($request->user())
                ->findOrFail($request->storeId);

            $staff->store_id = $request->storeId;
        }

        if ($request->filled("userRoles")) {
            $staff->syncRoles($request->userRoles);
        }

        $saved = $staff->user->save();
        $saved = $staff->save();

        $message = $staff->user->name . " Updated Successfully";

        return [$saved, $message, $staff];
    }

    /*
     * Soft Delete Service
     */
    public function destroy($request, $id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        $deleted = $staff->delete();

        return [$deleted, $staff->user->name . " Deleted Successfully", $staff];
    }

    /**
     * Staff on the stores the current user owns or is staff on (every
     * store's staff for the Super Admin).
     *
     * @return Builder<UserStore>
     */
    protected function accessibleStaff(): Builder
    {
        return UserStore::query()
            ->where("type", "staff")
            ->whereIn("store_id", Store::query()
                ->accessibleBy(auth("sanctum")->user())
                ->select("id"));
    }

    /*
     * Search
     */
    /**
     * @param  Builder<UserStore>  $query
     * @return Builder<UserStore>
     */
    public function search(Builder $query, Request $request): Builder
    {
        if ($request->filled("storeId")) {
            $storeIds = explode(",", (string) $request->input("storeId"));

            if (! in_array("All", $storeIds, true)) {
                $query->whereIn("store_id", $storeIds);
            }
        }

        if ($request->filled("idAndName")) {
            $query = $query->select("id", "user_id", "store_id")->with("user:id,name");
        }

        $roleId = $request->roleId;

        if ($request->filled("roleId")) {
            $roleName = Role::find($roleId)->name;

            $query = $query->role($roleName);
        }

        if ($request->filled("userId")) {
            $query = $query->where("user_id", $request->userId);
        }

        $name = $request->input("name");

        if ($request->filled("name")) {
            $query = $query
                ->whereHas("user", function($query) use ($name) {
                    $query->where("name", "LIKE", "%" . $name . "%");
                });
        }

        return $query;
    }
}
