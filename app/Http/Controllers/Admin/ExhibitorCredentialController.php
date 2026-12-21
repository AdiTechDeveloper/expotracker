<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CredentialRequest;
use App\Models\Exhibitor;
use App\Services\ExhibitorCredentialService;
use Illuminate\Http\RedirectResponse;

class ExhibitorCredentialController extends Controller
{
    public function store(CredentialRequest $request, Exhibitor $exhibitor, ExhibitorCredentialService $service): RedirectResponse
    {
        $result = $service->save(
            $exhibitor,
            $request->validated('username'),
            $request->validated('password'),
            $request->validated('email'),
            $request->boolean('must_change_password'),
        );

        // Shown exactly once on the next page (flash), never stored in plain text.
        return redirect()->route('admin.exhibitors.show', $exhibitor)
            ->with('generated_credentials', ExhibitorCredentialService::flash($result, $exhibitor))
            ->with('status', $result['created'] ? 'Login created.' : 'Login updated. The old password no longer works.');
    }
}
