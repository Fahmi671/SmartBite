<?php

namespace App\Http\Controllers;

use App\Models\KitchenStaff;
use App\Models\Manager;
use App\Models\User;
use App\Models\Waiter;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

// Manages the accounts of managers, waiters and kitchen staff.
class StaffAccountController extends Controller
{
    // Each role has one extra field that must be filled in.
    private const ROLE_RULES = [
        'is_owner' => 'required_if:role,Manager|in:0,1',
        'employment_type' => 'required_if:role,Waiter|in:Full-Time,Part-Time',
        'station_type' => 'required_if:role,KitchenStaff|in:Cooking,Drinks',
    ];

    // At least 7 characters with a letter, a number and a special character.
    private function passwordRule(): Password
    {
        return Password::min(7)->letters()->numbers()->symbols();
    }

    // Shows the staff list.
    public function index()
    {
        $staff = User::with(['manager', 'waiter', 'kitchenStaff'])
            ->whereIn('User_Role', ['Manager', 'Waiter', 'KitchenStaff'])
            ->orderBy('User_ID')
            ->get();

        return view('Staff.ListStaffAccount', compact('staff'));
    }

    // Shows the Add Staff page.
    public function create()
    {
        return view('Staff.AddStaffAccount', ['actorIsOwner' => $this->isOwner(Auth::id())]);
    }

    // Saves a new staff account.
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'full_name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:15',
            'password' => ['required', 'string', $this->passwordRule()],
            'status' => 'required|in:Active,Resigned',
            'role' => 'required|in:Manager,Waiter,KitchenStaff',
        ], self::ROLE_RULES));

        $this->assertMayMakeOwner($validated);

        $userId = $this->nextUserId($validated['role']);

        User::create([
            'User_ID' => $userId,
            'User_FullName' => $validated['full_name'],
            'User_PhoneNumber' => $validated['phone_number'],
            'User_Password' => $validated['password'],
            'User_Role' => $validated['role'],
            'User_Status' => $validated['status'],
        ]);

        $this->saveRoleDetails($userId, $validated);

        return redirect('/staff')->with('success', 'Successfully Added');
    }

    // Shows the Edit Staff page.
    public function edit(string $id)
    {
        $user = User::with(['manager', 'waiter', 'kitchenStaff'])->findOrFail($id);
        $this->assertMayEdit($id);

        return view('Staff.EditStaffAccount', [
            'user' => $user,
            'isOwner' => $this->isOwner($id),
            'actorIsOwner' => $this->isOwner(Auth::id()),
        ]);
    }

    // Saves the changes to a staff account.
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $this->assertMayEdit($id);

        $validated = $request->validate(array_merge([
            'full_name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:15',
            'password' => ['nullable', 'string', $this->passwordRule()],
            'status' => 'required|in:Active,Resigned',
            'role' => 'required|in:Manager,Waiter,KitchenStaff',
        ], self::ROLE_RULES));

        if ($this->isOwner($id)) {
            if ($validated['role'] !== 'Manager' || $validated['status'] !== 'Active' || ! $validated['is_owner']) {
                throw ValidationException::withMessages(['role' => 'The owner account must stay an active owner.']);
            }
        } else {
            $this->assertMayMakeOwner($validated);
        }

        $user->User_FullName = $validated['full_name'];
        $user->User_PhoneNumber = $validated['phone_number'];
        $user->User_Status = $validated['status'];

        // Blank password means keep the current one.
        if (! empty($validated['password'])) {
            $user->User_Password = $validated['password'];
        }

        // When the role changes, remove the details of the old role.
        if ($user->User_Role !== $validated['role']) {
            Manager::where('User_ID', $id)->delete();
            Waiter::where('User_ID', $id)->delete();
            KitchenStaff::where('User_ID', $id)->delete();
            $user->User_Role = $validated['role'];
        }

        $user->save();

        // Revoke tokens immediately on resignation.
        if ($validated['status'] === 'Resigned') {
            $user->tokens()->delete();
        }

        $this->saveRoleDetails($id, $validated);

        return redirect('/staff')->with('success', 'Successfully Edited');
    }

    // Deletes a staff account. The owner account cannot be deleted.
    public function destroy(string $id)
    {
        if ($this->isOwner($id)) {
            return redirect('/staff')->withErrors(['owner' => 'The owner account cannot be deleted.']);
        }

        Manager::where('User_ID', $id)->delete();
        Waiter::where('User_ID', $id)->delete();
        KitchenStaff::where('User_ID', $id)->delete();
        User::where('User_ID', $id)->delete();

        return redirect('/staff')->with('success', 'Successfully Deleted');
    }

    // Checks if this user is the owner.
    private function isOwner(string $userId): bool
    {
        return Manager::where('User_ID', $userId)->where('IsOwner', true)->exists();
    }

    // The owner is the main account, so other managers cannot open or change it.
    private function assertMayEdit(string $userId): void
    {
        if ($this->isOwner($userId) && ! $this->isOwner(Auth::id())) {
            throw ValidationException::withMessages(['owner' => 'Only the owner can edit the owner account.'])->redirectTo('/staff');
        }
    }

    // Only the owner can make another manager an owner.
    private function assertMayMakeOwner(array $validated): void
    {
        if ($validated['role'] === 'Manager' && $validated['is_owner'] && ! $this->isOwner(Auth::id())) {
            throw ValidationException::withMessages(['is_owner' => 'Only the owner can make another manager an owner.']);
        }
    }

    // Saves the extra field of the role: owner or not, employment type, or station.
    private function saveRoleDetails(string $userId, array $validated): void
    {
        match ($validated['role']) {
            'Manager' => Manager::updateOrCreate(['User_ID' => $userId], ['IsOwner' => $validated['is_owner']]),
            'Waiter' => Waiter::updateOrCreate(['User_ID' => $userId], ['EmploymentType' => $validated['employment_type']]),
            'KitchenStaff' => KitchenStaff::updateOrCreate(['User_ID' => $userId], ['StationType' => $validated['station_type']]),
        };
    }

    // Makes the next User ID, e.g. M002, W005 or K003.
    private function nextUserId(string $role): string
    {
        // Each role counts independently, so each has its own sequence.
        [$sequence, $prefix] = match ($role) {
            'Manager' => ['manager_id_seq', 'M'],
            'Waiter' => ['waiter_id_seq', 'W'],
            'KitchenStaff' => ['kitchenstaff_id_seq', 'K'],
            default => throw new \InvalidArgumentException(
                "Unknown staff role: {$role}"
            ),
        };

        return Ids::make($sequence, $prefix, 3);
    }
}
