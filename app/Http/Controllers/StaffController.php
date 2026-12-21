<?php

namespace App\Http\Controllers;

use App\Http\Resources\StaffResource;
use App\Http\Services\StaffService;
use App\Models\Kitchen;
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

        abort_unless(Kitchen::query()
            ->accessibleBy($request->user())
            ->exists(), 403, "Add your kitchen first.");

        return response(["data" => $this->service->searchUsers($request)], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): Response
    {
        // An existing user (`userId`, found with users()) needs no details.
        $this->validate($request, [
            "userId" => "nullable|uuid|exists:users,id",
            "name" => "exclude_with:userId|required|string",
            "email" => "exclude_with:userId|required|email",
            "phone" => "exclude_with:userId|required|digits:10|unique:users,phone",
            "gender" => "exclude_with:userId|required|string",
            "kitchenId" => "required|string",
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
        $this->validate($request, [
            "name" => "nullable|string",
            "email" => "nullable|email|unique:users",
            "phone" => "nullable|digits:10|unique:users,phone," . $id,
            "gender" => "nullable|string",
            "kitchenId" => "nullable|string",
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
     * Kitchen roles by uuid. Super Admin is the platform owner's, never a
     * kitchen's to hand out.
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
