<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false], 200)
            : redirect()->intended($this->homePath($request));
    }

    private function homePath(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof User && $user->esSoloMecanico()) {
            return route('ordenes.index');
        }

        return route('dashboard');
    }
}
