<?php

namespace App\Http\Middleware;

use App\Services\Context\IcepContextResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveIcepContext
{
    public function __construct(
        private IcepContextResolver $contextResolver
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $companyId = $request->header('X-ICEP-Company-ID');
        $projectId = $request->header('X-ICEP-Project-ID');

        $context = $this->contextResolver->resolve(
            $user,
            $companyId,
            $projectId
        );

        $request->attributes->set('icep_company', $context['company']);
        $request->attributes->set('icep_project', $context['project']);

        return $next($request);
    }
}