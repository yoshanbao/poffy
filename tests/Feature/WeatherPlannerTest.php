<?php

namespace Tests\Feature;

use App\Services\LocationService;
use App\Services\WeatherPlanService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class WeatherPlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['poffy.offline' => true]);
        $this->travelTo(now('Asia/Manila')->setTime(23, 20));
    }

    public function test_activity_and_two_hours_survive_refresh_and_do_not_spend_a_play(): void
    {
        $weather = $this->weather();
        $query = ['location' => '021528000', 'activity' => 'laundry', 'first' => $weather['hours'][1]['time'], 'second' => $weather['hours'][4]['time']];
        $response = $this->get(route('weather.show', $query))->assertOk()
            ->assertSeeText('What are you planning?')->assertSeeText('Clothes may need longer to dry')
            ->assertSessionHas('weather_activity', 'laundry')
            ->assertViewHas('plan', fn ($plan) => $plan['first'] === $query['first'] && $plan['second'] === $query['second']);
        $json = $this->getJson(route('weather.show', $query))->assertOk()->assertJsonPath('available', true);
        $this->assertStringContainsString('What are you planning?', $json->json('board'));
        $this->assertStringContainsString('Both options have the same rain chance', $json->json('board'));
        $this->getJson(route('weather.show', $query), ['If-None-Match' => $json->headers->get('ETag')])->assertStatus(304);
        $this->get(route('weather.show', ['location' => '021528000']))->assertViewHas('plan', fn ($plan) => $plan['activity'] === 'laundry');
        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_comparison_handles_zero_missing_values_and_same_or_expired_hours(): void
    {
        $weather = $this->weather();
        $weather['hours'][0]['precipitation_probability'] = 0;
        $planner = app(WeatherPlanService::class);
        $plan = $planner->compare($weather, 'school', null, null);
        $this->assertStringContainsString('a lower chance of rain', $plan['message']);
        $this->assertStringContainsString('Nov', WeatherPlanService::period('2026-11-30T01:00'));
        $this->assertSame('Nov 30, 11 PM–Dec 1, 12 AM', WeatherPlanService::period('2026-12-01T00:00'));
        $same = $planner->compare($weather, 'school', $plan['first'], $plan['first']);
        $this->assertCount(1, $same['selected']);
        $this->assertStringContainsString('Two different hours', $same['message']);
        $weather['hours'][0]['precipitation_probability'] = null;
        $this->assertStringContainsString('reading is missing', $planner->compare($weather, 'school', null, null)['message']);
        $expired = $planner->compare($weather, 'school', '2020-01-01T00:00', '2020-01-01T01:00');
        $this->assertSame($weather['hours'][0]['time'], $expired['first']);
        $this->assertSame($weather['hours'][1]['time'], $expired['second']);
        $weather['hours'] = [];
        $this->assertCount(0, $planner->compare($weather, 'school', null, null)['selected']);
    }

    public function test_outdoor_comparison_uses_feels_like_and_keeps_other_clues_visible(): void
    {
        $weather = $this->weather();
        $plan = app(WeatherPlanService::class)->compare($weather, 'outdoors', $weather['hours'][0]['time'], $weather['hours'][2]['time']);
        $this->assertStringContainsString('a lower feels-like temperature', $plan['message']);
        $response = $this->get('/weather?location=021528000&activity=outdoors')->assertOk();
        $response->assertSeeText('Strongest gust')->assertSeeText('Average UV')->assertSeeText('How likely rain is');
        $this->getJson('/weather?location=021528000&activity=invalid')->assertUnprocessable();
        $this->getJson('/weather?location=021528000&first=invalid')->assertUnprocessable();
    }

    public function test_real_reward_draw_can_reach_both_edges_of_the_aaron_range(): void
    {
        // Override the random roll only in an isolated PHP process to exercise the real draw loop.
        $script = <<<'PHP'
namespace App\Services;
function random_int(int $min, int $max): int { return $GLOBALS['roll']; }
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$outcomes = [];
foreach ([1999997000, 1999997001, 2000000000] as $roll) {
    $GLOBALS['roll'] = $roll;
    $outcomes[] = (new RewardService)->draw();
}
echo json_encode($outcomes);
PHP;
        $process = new Process([PHP_BINARY, '-r', $script, base_path()]);
        $process->mustRun();
        $this->assertSame(['lilac', 'aaron', 'aaron'], json_decode($process->getOutput(), true));
    }

    public function test_every_activity_uses_its_own_weather_priority_and_can_be_selected(): void
    {
        $weather = $this->weather();
        foreach (WeatherPlanService::ACTIVITIES as $key => $activity) {
            $weather['hours'][0][$activity['metric']] = 10;
            $weather['hours'][1][$activity['metric']] = 5;
            $plan = app(WeatherPlanService::class)->compare($weather, $key, null, null);
            $this->assertSame($weather['hours'][1]['time'], $plan['preferredTime'], $key);
            $this->assertSame($activity['metric'], array_key_first($plan['metrics']), $key);
            $this->assertStringContainsString($activity['comparison'], $plan['message']);
            $this->get(route('weather.show', ['location' => '021528000', 'activity' => $key]))
                ->assertOk()->assertSeeText($activity['label'])->assertSeeText($activity['note'])
                ->assertSessionHas('weather_activity', $key);
        }
        $weather['hours'][0]['wind_gusts_10m'] = $weather['hours'][1]['wind_gusts_10m'] = 0;
        $tie = app(WeatherPlanService::class)->compare($weather, 'cycling', null, null);
        $this->assertNull($tie['preferredTime']);
        $this->assertStringContainsString('same strongest gust', $tie['message']);
        $weather['hours'][0]['wind_gusts_10m'] = null;
        $missing = app(WeatherPlanService::class)->compare($weather, 'cycling', null, null);
        $this->assertNull($missing['preferredTime']);
        $this->assertStringContainsString('reading is missing', $missing['message']);
        $this->assertDatabaseCount('quizzes', 0);
    }

    private function weather(): array
    {
        return app(WeatherService::class)->get(app(LocationService::class)->find('021528000'));
    }

    public function test_wet_laundry_and_school_plans_give_different_practical_actions(): void
    {
        $weather = $this->weather();
        $weather['hours'][0]['precipitation_probability'] = 80;
        $weather['hours'][1]['precipitation_probability'] = 60;
        $planner = app(WeatherPlanService::class);
        $laundry = $planner->compare($weather, 'laundry', null, null)['decision'];
        $this->assertSame('Use an indoor or roofed drying space.', $laundry['action']);
        $this->assertNull($laundry['time']);
        $this->assertSame([], $laundry['steps']);
        $this->assertStringContainsString('80% and 60%', $laundry['reason']);
        $school = $planner->compare($weather, 'school', null, null)['decision'];
        $this->assertStringContainsString('covered route', $school['action']);
        $this->assertSame($weather['hours'][1]['time'], $school['time']);
    }

    public function test_suggestion_can_favour_a_drier_hour_over_a_cooler_one_and_explains_the_tradeoff(): void
    {
        $weather = $this->weather();
        $weather['hours'][0]['precipitation_probability'] = 75;
        $weather['hours'][0]['apparent_temperature'] = 29;
        $weather['hours'][1]['precipitation_probability'] = 20;
        $weather['hours'][1]['apparent_temperature'] = 35;
        $weather['hours'][1]['uv_index'] = 4;
        $plan = app(WeatherPlanService::class)->compare($weather, 'exercise', null, null);
        $this->assertSame($weather['hours'][0]['time'], $plan['preferredTime']);
        $this->assertSame($weather['hours'][1]['time'], $plan['decision']['time']);
        $this->assertStringContainsString('20% here and 75%', $plan['decision']['reason']);
        $this->assertStringContainsString('35°C versus 29°C', implode(' ', $plan['decision']['steps']));
        $this->assertStringContainsString('sun protection', implode(' ', $plan['decision']['steps']));
        $this->assertSame(config('weather-lessons.uv.url'), $plan['decision']['sources'][0]['url']);
    }

    public function test_thunderstorm_advice_takes_priority_even_when_other_readings_are_missing(): void
    {
        $weather = $this->weather();
        $weather['hours'][0]['weather_code'] = 95;
        $weather['hours'][1]['weather_code'] = 96;
        $weather['hours'][0]['apparent_temperature'] = null;
        $planner = app(WeatherPlanService::class);
        $decision = $planner->compare($weather, 'outdoors', null, null)['decision'];
        $this->assertNull($decision['time']);
        $this->assertStringContainsString('Stay indoors', $decision['action']);
        $this->assertStringContainsString('Both selected hours', $decision['reason']);
        $this->assertNotEmpty($decision['sources']);
        $weather['hours'][1]['weather_code'] = 3;
        $decision = $planner->compare($weather, 'outdoors', null, null)['decision'];
        $this->assertNull($decision['time']);
        $this->assertStringContainsString('missing', $decision['reason']);
        $this->assertStringContainsString('thunderstorm', implode(' ', $decision['steps']));
    }

    public function test_same_hours_ties_and_missing_readings_do_not_invent_a_suggested_time(): void
    {
        $weather = $this->weather();
        $weather['hours'][1] = array_replace($weather['hours'][0], ['time' => $weather['hours'][1]['time']]);
        $planner = app(WeatherPlanService::class);
        $this->assertNull($planner->compare($weather, 'school', null, null)['decision']['time']);
        $this->assertNull($planner->compare($weather, 'school', $weather['hours'][0]['time'], $weather['hours'][0]['time'])['decision']['time']);
        $weather['hours'][0]['weather_code'] = null;
        $decision = $planner->compare($weather, 'school', null, null)['decision'];
        $this->assertNull($decision['time']);
        $this->assertStringContainsString('missing', $decision['reason']);
        $this->get('/weather?location=021528000&activity=laundry')->assertOk()
            ->assertSeeText('What should I do?')->assertSeeText('How Poffy chooses');
    }
}
