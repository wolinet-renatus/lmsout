<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Support\Facades\Auth;

/**
 * User Controller
 *
 * This controller handles the management of users.
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class UserController extends Controller
{
    /**
     * Display all users
     */
    public function index()
    {
        return redirect()->route('admin.students.index');
    }

    /**
     * Display user details
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function show($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'instructor') {
            return redirect()->route('admin.instructors.show', $user->id);
        }

        if ($user->role === 'student') {
            return redirect()->route('admin.students.show', $user->id);
        }

        return redirect()->route('admin.staff.index');
    }

    /**
     * Delete a user
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        if ($user->id === (Auth::user()->id ?? null)) {
            ToastMagic::error('You cannot delete your own account.');
            return back();
        }

        $userName = $user->name;
        $user->delete();

        ToastMagic::success("User '{$userName}' has been deleted successfully.");
        return back();
    }
}

