<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TokenController extends Controller
{
    #[OA\Get(
        summary: 'Current token',
        description: 'Get the permissions of the API token that sends the request. Works with every permission, also for a token that is limited to some projects, environments, or resources.',
        path: '/token',
        operationId: 'get-current-token',
        security: [
            ['bearerAuth' => []],
        ],
        tags: ['Token'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The API token of the request. The token itself is not returned.',
                content: new OA\JsonContent(
                    type: 'object',
                    required: ['name', 'team_id', 'abilities', 'scopes', 'expires_at'],
                    properties: [
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'team_id', type: 'integer'),
                        new OA\Property(
                            property: 'abilities',
                            type: 'array',
                            description: 'The permissions of the token. `root` includes all of them.',
                            items: new OA\Items(type: 'string', enum: ['read', 'read:sensitive', 'write', 'write:sensitive', 'deploy', 'delete', 'root']),
                        ),
                        new OA\Property(
                            property: 'scopes',
                            type: 'array',
                            nullable: true,
                            description: 'The projects, environments, and resources that the token is limited to. Null when it covers the whole team.',
                            items: new OA\Items(
                                type: 'object',
                                properties: [
                                    new OA\Property(property: 'scope', type: 'string', enum: ['project', 'environment', 'resource']),
                                    new OA\Property(property: 'uuid', type: 'string'),
                                ]
                            ),
                        ),
                        new OA\Property(property: 'expires_at', type: 'string', format: 'date-time', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 401, ref: '#/components/responses/401'),
            new OA\Response(response: 400, ref: '#/components/responses/400'),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        // Listed one by one, so a column added to the model later is not returned by accident.
        return response()->json([
            'name' => $token->name,
            'team_id' => (int) $token->team_id,
            'abilities' => array_values($token->abilities ?? []),
            'scopes' => $token->scopes,
            'expires_at' => $token->expires_at,
        ]);
    }
}
