<?php

namespace Tests\Feature;

use App\Models\Prayer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrayerApiTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_FOUND = ['response' => 'No data available', 'success' => false];

    private function seedDay(string $sDate = '2021-10-18'): Prayer
    {
        return Prayer::unguarded(fn () => Prayer::create([
            'sDate' => $sDate,
            'mDate' => '1443-03-12',
            'fajer' => '04:51',
            'sunrise' => '06:12',
            'duhr' => '11:47',
            'asr' => '14:58',
            'maghrib' => '17:21',
            'isha' => '18:41',
        ]));
    }

    public function test_index_returns_flat_rows(): void
    {
        $this->seedDay('2021-10-18');
        $this->seedDay('2021-10-19');

        $this->getJson('/api/prayers')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.sDate', '2021-10-18')
            ->assertJsonPath('1.fajer', '04:51');
    }

    public function test_index_without_data_is_200_with_success_false(): void
    {
        $this->getJson('/api/prayers')->assertOk()->assertExactJson(self::NOT_FOUND);
    }

    public function test_show_matches_sdate_verbatim(): void
    {
        $this->seedDay('2021-10-18');

        $this->getJson('/api/prayer/2021-10-18')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.isha', '18:41');

        $this->getJson('/api/prayer/2021-10-19')->assertOk()->assertExactJson(self::NOT_FOUND);
    }

    public function test_nested_groups_prayer_times(): void
    {
        $day = $this->seedDay('2021-10-18');

        $this->getJson('/api/prayer/nested/2021-10-18')
            ->assertOk()
            ->assertExactJson([
                'id' => $day->id,
                'sDate' => '2021-10-18',
                'mDate' => '1443-03-12',
                'prayers' => [
                    'fajer' => '04:51',
                    'sunrise' => '06:12',
                    'duhr' => '11:47',
                    'asr' => '14:58',
                    'maghrib' => '17:21',
                    'isha' => '18:41',
                ],
            ]);
    }

    public function test_nested_unknown_date_is_200_with_success_false(): void
    {
        $this->getJson('/api/prayer/nested/1999-01-01')->assertOk()->assertExactJson(self::NOT_FOUND);
    }

    public function test_api_is_rate_limited_to_60_requests_a_minute(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/prayers')->assertOk();
        }

        $this->getJson('/api/prayers')
            ->assertStatus(429)
            ->assertHeader('X-RateLimit-Limit', 60);
    }
}
