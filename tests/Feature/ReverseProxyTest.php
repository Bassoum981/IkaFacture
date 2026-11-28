<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReverseProxyTest extends TestCase
{
    public function test_les_en_tetes_du_proxy_sont_pris_en_compte(): void
    {
        Route::get('/_test-proxy', fn () => response()->json([
            'url' => url('/'),
            'ip' => request()->ip(),
        ]));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-For' => '41.202.10.7',
                'X-Forwarded-Host' => 'ikafacture.example',
                'X-Forwarded-Port' => '443',
            ])
            ->getJson('/_test-proxy')
            ->assertJson([
                'url' => 'https://ikafacture.example',
                'ip' => '41.202.10.7',
            ]);
    }
}
