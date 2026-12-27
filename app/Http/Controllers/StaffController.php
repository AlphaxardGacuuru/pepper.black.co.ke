<?php

namespace App\Http\Controllers;

use App\Http\Resources\StaffResource;
use App\Http\Services\StaffService;
use App\Models\Store;
use App\Models\User;
use App\Models\UserStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function __construct(protected StaffService $service)
    {
        //
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        [$status, $message, $staff] = $this->service->index($request);

        return StaffResource::collection($staff)
            ->additional([
                "status" => $status,
                "message" => $message,
            ]);
    }

    /**
     * Existing users matching `search` (name, email or phone, at least
     * three characters), to add as staff without retyping their details.
     */
    public function users(Request $request): Response
    {
        $this->validate($request, ["search" => "required|string|min:3|max:100"]);

        abort_unless(Store::query()
            ->accessibleBy($request->user())
            ->exists(), 403, "Add your store first.");

        return response(["data" => $this->service->searchUsers($request)], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): Response
    {
        // Someone with an account: picked (`userId`, found with users()) or
        // matched by email. They only give the details their account lacks.
        $existingUserId = $request->input("userId") ?? User::query()
            ->where("email", $request->input("email"))
            ->value("id");

        $this->validate($request, [
            "userId" => "nullable|uuid|exists:users,id",
            "name" => "exclude_with:userId|required|string",
            "email" => "exclude_with:userId|required|email",
            "phone" => [$existingUserId ? "nullable" : "required", "digits:10", Rule::unique("users", "phone")
                ->ignore($existingUserId)],
            "gender" => [$existingUserId ? "nullable" : "required", "string"],
            "storeId" => "required|string",
            ...$this->roleRules(),
        ]);

        [$saved, $message, $staff, $code] = $this->service->store($request);

        $title = $saved ? "message" : "errors";
        $message = $saved ? $message : [$message];

        return response([
            "status" => $saved,
            $title => $message,
            "data" => $staff,
        ], $code);
    }

    /**
     * Display the specified resource.
     */
    public function show(int|string $id): StaffResource
    {
        return $this->service->show($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int|string $id): Response
    {
        // Their own email and phone aren't taken by someone else.
        $userId = UserStore::query()
            ->whereKey($id)
            ->value("user_id");

        $this->validate($request, [
            "name" => "nullable|string",
            "email" => ["nullable", "email", Rule::unique("users")
                ->ignore($userId)],
            "phone" => ["nullable", "digits:10", Rule::unique("users", "phone")
                ->ignore($userId)],
            "gender" => "nullable|string",
            "storeId" => "nullable|string",
            ...$this->roleRules(),
        ]);

        [$saved, $message, $staff] = $this->service->update($request, $id);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => $staff,
        ], 200);
    }

    /**
     * Store roles by uuid. Super Admin is the platform owner's, never a
     * store's to hand out.
     *
     * @return array<string, mixed>
     */
    private function roleRules(): array
    {
        return [
            "userRoles" => "nullable|array",
            "userRoles.*" => [
                "string",
                Rule::exists("roles", "uuid")
                    ->whereNot("name", "Super Admin"),
            ],
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int|string $id): Response
    {
        [$deleted, $message, $staff] = $this->service->destroy($request, $id);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => $staff,
        ], 200);
    }
}
