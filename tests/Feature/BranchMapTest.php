<?php

namespace Tests\Feature;

use Tests\TestCase;

class BranchMapTest extends TestCase
{
    public function test_each_branch_map_uses_its_coordinates_for_the_location_marker(): void
    {
        $response = $this->get('/cabang');

        $response->assertOk();

        foreach (config('branches') as $branch) {
            $coordinates = urlencode($branch['latitude'] . ',' . $branch['longitude']);

            $response->assertSee('title="' . $branch['name'] . '"', false)
                ->assertSee('src="https://maps.google.com/maps?q=' . $coordinates . '&z=16&output=embed"', false);
        }
    }
}
