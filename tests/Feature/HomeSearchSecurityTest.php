<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeSearchSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_search_parameter_is_bound_and_boolean_payload_does_not_alter_results(): void
    {
        DB::enableQueryLog();

        $normal = $this->get('/?kategori=drainase-dan-saluran-banjir&q=ZAP&status=pending');
        $normal->assertOk();

        $payload = $this->get('/?kategori=drainase-dan-saluran-banjir&q='.urlencode('ZAP AND 1=1').'&status=pending');
        $payload->assertOk();

        $queries = collect(DB::getQueryLog());
        $searchQuery = $queries->first(
            fn (array $query) => str_contains($query['query'], 'like ?')
                && collect($query['bindings'])->contains(fn ($binding) => is_string($binding) && str_contains($binding, 'ZAP AND 1=1'))
        );

        $this->assertNotNull($searchQuery, 'Kueri pencarian harus memakai placeholder parameter.');
        $this->assertStringNotContainsString('ZAP', $searchQuery['query']);
        $this->assertContains('%ZAP AND 1=1%', $searchQuery['bindings']);

        $normalCards = substr_count((string) $normal->getContent(), 'LP-');
        $payloadCards = substr_count((string) $payload->getContent(), 'LP-');
        $this->assertSame($normalCards, $payloadCards);
    }
}
