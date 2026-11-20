<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->intended($this->homePath($request).'?verified=1');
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
