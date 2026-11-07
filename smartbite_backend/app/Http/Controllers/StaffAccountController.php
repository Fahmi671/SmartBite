<?php

namespace App\Http\Controllers;

use App\Models\KitchenStaff;
use App\Models\Manager;
use App\Models\User;
use App\Models\Waiter;
use App\Support\Ids;
use Illuminate\Http\Request;

class StaffAccountController extends Controller
{
    private const ROLE_RULES = [
        'is_owner' => 'required_if:role,Manager|in:0,1',
        'employment_type' => 'required_if:role,Waiter|in:Full-Time,Part-Time',
        'station_type' => 'required_if:role,KitchenStaff|in:Cooking,Drinks',
    ];

    public function index()
    {
        $staff = User::with(['manager', 'waiter', 'kitchenStaff'])
            ->whereIn('User_Role', ['Manager', 'Waiter', 'KitchenStaff'])
            ->orderBy('User_ID')
            ->get();

        return view('Staff.ListStaffAccount', compact('staff'));
    }

    public function create()
    {
        return view('Staff.AddStaffAccount');
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'full_name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:15',
            'password' => 'required|string|min:6',
            'status' => 'required|in:Active,Resigned',
            'role' => 'required|in:Manager,Waiter,KitchenStaff',
        ], self::ROLE_RULES));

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

        return redirect('/staff/listofstaffaccount')->with('success', 'Successfully Added');
    }

    public function edit(string $id)
    {
        $user = User::with(['manager', 'waiter', 'kitchenStaff'])->findOrFail($id);

        return view('Staff.EditStaffAccount', compact('user'));
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate(array_merge([
            'full_name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:15',
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:Active,Resigned',
            'role' => 'required|in:Manager,Waiter,KitchenStaff',
        ], self::ROLE_RULES));

        $user->User_FullName = $validated['full_name'];
        $user->User_PhoneNumber = $validated['phone_number'];
        $user->User_Status = $validated['status'];

        // Blank password means keep the current one.
        if (! empty($validated['password'])) {
            $user->User_Password = $validated['password'];
        }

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

        return redirect('/staff/listofstaffaccount')->with('success', 'Successfully Edited');
    }

    public function destroy(string $id)
    {
        Manager::where('User_ID', $id)->delete();
        Waiter::where('User_ID', $id)->delete();
        KitchenStaff::where('User_ID', $id)->delete();
        User::where('User_ID', $id)->delete();

        return redirect('/staff/listofstaffaccount')->with('success', 'Successfully Deleted');
    }

    private function saveRoleDetails(string $userId, array $validated): void
    {
        match ($validated['role']) {
            'Manager' => Manager::updateOrCreate(['User_ID' => $userId], ['IsOwner' => $validated['is_owner']]),
            'Waiter' => Waiter::updateOrCreate(['User_ID' => $userId], ['EmploymentType' => $validated['employment_type']]),
            'KitchenStaff' => KitchenStaff::updateOrCreate(['User_ID' => $userId], ['StationType' => $validated['station_type']]),
        };
    }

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
