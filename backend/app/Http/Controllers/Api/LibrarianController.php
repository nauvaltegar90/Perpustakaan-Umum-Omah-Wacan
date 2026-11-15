<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLibrarianRequest;
use App\Http\Requests\UpdateLibrarianRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class LibrarianController extends Controller
{
    public function index(Request $request)
    {
        $term = '%'.$request->query('search').'%';

        $librarians = User::query()
            ->with('member')
            ->where('role', User::ROLE_LIBRARIAN)
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)
            ))
            ->orderBy('name')
            ->paginate($this->perPage($request));

        return UserResource::collection($librarians);
    }

    /** Role selalu librarian, tidak pernah dari input (Modul Bagian 6.3). */
    public function store(StoreLibrarianRequest $request)
    {
        $librarian = (new User)->forceFill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => User::ROLE_LIBRARIAN,
        ]);
        $librarian->save();

        return (new UserResource($librarian->load('member')))->response()->setStatusCode(201);
    }

    public function update(UpdateLibrarianRequest $request, User $librarian)
    {
        $this->ensureLibrarian($librarian);

        $librarian->fill($request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $librarian->password = $request->validated('password');
            $librarian->tokens()->delete();
        }

        $librarian->save();

        return new UserResource($librarian->load('member'));
    }

    /** BR-50: akun petugas boleh dihapus; kolom jejak staf menjadi NULL. */
    public function destroy(User $librarian)
    {
        $this->ensureLibrarian($librarian);

        $librarian->tokens()->delete();
        $librarian->delete();

        return $this->deleted();
    }

    /** Hanya akun berrole librarian yang dapat dikelola lewat /librarians. */
    private function ensureLibrarian(User $user): void
    {
        abort_unless($user->role === User::ROLE_LIBRARIAN, 404);
    }
}
