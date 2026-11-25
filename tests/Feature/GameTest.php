<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use App\Services\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['poffy.offline' => true]);
        Http::preventStrayRequests();
        $this->travelTo(now()->setTime(9, 0));
    }

    public function test_public_pages_render_without_an_account(): void
    {
        foreach (['/', '/login', '/register', '/collection', '/history', '/how-to-play'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_guest_can_complete_a_quiz_and_get_one_saved_reward(): void
    {
        $quiz = $this->startQuiz();
        $snapshot = $quiz->weather;
        $this->finishQuiz($quiz);

        $quiz->refresh();
        $this->assertSame('completed', $quiz->status);
        $this->assertSame(50, $quiz->players->first()->score);
        $this->assertNotNull($quiz->players->first()->reward);
        $this->assertSame(5, $quiz->answers->count());
        $this->assertSame($snapshot, $quiz->weather);
        $this->get(route('game.result', $quiz))->assertOk()->assertSeeText('Adventure complete!');
        $this->get('/collection')->assertOk()->assertSeeText('1 / 5 cats discovered');
        $this->get('/history')->assertOk()->assertSeeText('50/50');

        $reward = $quiz->players->first()->reward;
        $this->post(route('game.next', $quiz), $this->turn($quiz));
        $this->get(route('game.result', $quiz))->assertOk();
        $this->assertSame($reward, $quiz->players()->first()->reward);
    }

    public function test_zero_score_still_receives_a_reward(): void
    {
        $this->mock(RewardService::class, function ($mock) {
            $mock->shouldReceive('draw')->once()->andReturn('lilac');
        });
        $quiz = $this->startQuiz();
        $this->finishQuiz($quiz, false);

        $this->assertSame(0, $quiz->players()->first()->score);
        $this->assertSame('lilac', $quiz->players()->first()->reward);
    }

    public function test_party_answers_stay_hidden_until_every_player_has_answered(): void
    {
        $quiz = $this->startQuiz('party');
        $question = $quiz->questions[0];
        $this->post(route('game.begin', $quiz), $this->turn($quiz))->assertRedirect();
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $question['correct']]);

        $quiz->refresh();
        $this->assertSame('ready', $quiz->status);
        $this->assertSame(1, $quiz->current_player);
        $this->get(route('game.show', $quiz))->assertOk()
            ->assertDontSeeText('Why this matters')->assertDontSeeText($question['question'])
            ->assertDontSeeText('+10 points');
        $this->get('/history')->assertDontSeeText('10/50')->assertSeeText('Scores appear here when the quiz finishes.');

        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $this->get(route('game.show', $quiz))->assertOk()
            ->assertDontSeeText('THE BEST ACTION')->assertDontSeeText($question['lesson']['fact']);
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => ($question['correct'] + 1) % count($question['choices'])]);
        $this->assertSame('review', $quiz->fresh()->status);
        $this->get(route('game.show', $quiz))->assertOk()
            ->assertSeeText('Why this matters')->assertSeeText('Ira')->assertSeeText('+10 points');

        $this->finishQuiz($quiz);
        $this->assertSame(10, $quiz->answers()->count());
        $this->assertSame(2, $quiz->players()->whereNotNull('reward')->count());
    }

    public function test_server_rejects_a_late_answer_even_if_it_is_correct(): void
    {
        $quiz = $this->startQuiz();
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $this->travel(49)->seconds();
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + [
            'choice' => $quiz->questions[0]['correct'], 'score' => 99999,
        ])->assertRedirect();

        $this->assertSame(0, $quiz->players()->first()->score);
        $this->assertTrue($quiz->answers()->first()->timed_out);
        $this->assertNull($quiz->answers()->first()->choice);
    }

    public function test_party_has_a_preview_and_a_thirty_five_second_deadline(): void
    {
        $quiz = $this->startQuiz('party');
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $this->get(route('game.show', $quiz))->assertViewHas('previewMs', 3000);
        $this->travel(39)->seconds();
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $quiz->questions[0]['correct']]);
        $this->assertTrue($quiz->answers()->first()->timed_out);
    }

    public function test_four_player_party_can_finish_with_one_reward_for_each_player(): void
    {
        $this->post('/quizzes', array_replace($this->setupData(), [
            'mode' => 'party', 'player2' => '0', 'player3' => 'Ira', 'player4' => 'Venus',
        ]))->assertSessionHasNoErrors();
        $quiz = Quiz::firstOrFail();
        $this->finishQuiz($quiz);
        $this->assertSame(20, $quiz->answers()->count());
        $this->assertSame(4, $quiz->players()->where('score', 50)->whereNotNull('reward')->count());
        $this->get(route('game.result', $quiz))->assertOk()->assertSeeText('Venus');
    }

    public function test_refresh_and_repeat_begin_do_not_reset_the_timer(): void
    {
        $quiz = $this->startQuiz();
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $startedAt = $quiz->fresh()->turn_started_at->toIso8601String();
        $this->travel(9)->seconds();
        $this->get(route('game.show', $quiz))->assertOk()->assertViewHas('remainingMs', fn ($ms) => $ms >= 38900 && $ms <= 39000);
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $this->assertSame($startedAt, $quiz->fresh()->turn_started_at->toIso8601String());
    }

    public function test_solo_starts_and_advances_directly_to_a_reading_preview(): void
    {
        $quiz = $this->startQuiz();
        $this->assertSame('answering', $quiz->status);
        $this->get(route('game.show', $quiz))->assertViewHas('previewMs', 3000)
            ->assertSeeText($quiz->questions[0]['question']);
        $this->travel(30)->seconds();
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $quiz->questions[0]['correct']]);
        $this->assertSame(10, $quiz->players()->first()->score);
        $this->post(route('game.next', $quiz), $this->turn($quiz->refresh()));
        $this->assertSame('answering', $quiz->fresh()->status);
        $this->get(route('game.show', $quiz))->assertViewHas('previewMs', 3000)
            ->assertSeeText($quiz->questions[1]['question']);
    }

    public function test_next_quiz_remembers_the_town_and_prioritizes_unseen_questions(): void
    {
        $this->get('/')->assertSeeText('Aparri');
        $this->post('/quizzes', array_replace($this->setupData(), ['location' => '021505000']))->assertRedirect();
        $firstQuiz = Quiz::firstOrFail();
        $this->assertSame('Aparri', $firstQuiz->location_name);
        $this->finishQuiz($firstQuiz);

        $this->get('/')->assertViewHas('lastLocation', '021505000')->assertSee('value="021505000" selected', false);
        $secondQuiz = $this->startQuiz();
        $this->assertEmpty(array_intersect(array_column($firstQuiz->questions, 'title'), array_column($secondQuiz->questions, 'title')));
    }

    public function test_replayed_answer_cannot_award_extra_points(): void
    {
        $quiz = $this->startQuiz();
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $data = $this->turn($quiz) + ['choice' => $quiz->questions[0]['correct']];
        $this->post(route('game.answer', $quiz), $data);
        $this->post(route('game.answer', $quiz), $data);
        $this->assertSame(1, $quiz->answers()->count());
        $this->assertSame(10, $quiz->players()->first()->score);

        $this->post(route('game.next', $quiz), $this->turn($quiz));
        $this->post(route('game.begin', $quiz), $this->turn($quiz->refresh()));
        $this->post(route('game.answer', $quiz), $data);
        $this->assertSame(1, $quiz->answers()->count());
        $this->assertSame('answering', $quiz->fresh()->status);
    }

    public function test_rounds_and_rewards_cannot_be_skipped(): void
    {
        $quiz = $this->startQuiz();
        $this->post(route('game.next', $quiz), $this->turn($quiz));
        $this->assertSame(0, $quiz->fresh()->current_question);
        $this->assertNull($quiz->players()->first()->reward);
        $this->get(route('game.result', $quiz))->assertRedirect(route('game.show', $quiz));
    }

    public function test_guest_cannot_read_or_change_another_guests_quiz(): void
    {
        $quiz = $this->startQuiz();
        $this->withSession(['guest_id' => 'another-browser']);
        $this->get(route('game.show', $quiz))->assertNotFound();
        $this->get(route('game.result', $quiz))->assertNotFound();
        foreach (['game.begin', 'game.answer', 'game.next'] as $route) {
            $this->post(route($route, $quiz), $this->turn($quiz))->assertNotFound();
        }
    }

    public function test_an_account_cannot_read_another_accounts_quiz(): void
    {
        $first = User::factory()->create();
        $quiz = $this->actingAs($first)->startQuiz();
        $this->actingAs(User::factory()->create());
        $this->get(route('game.show', $quiz))->assertNotFound();
        $this->get('/history')->assertDontSeeText($quiz->location_name);
    }

    public function test_five_daily_starts_are_allowed_and_limit_resets_at_manila_midnight(): void
    {
        $this->travelTo(now()->setTime(23, 50));
        for ($i = 0; $i < 5; $i++) {
            $this->finishQuiz($this->startQuiz());
        }
        $this->post('/quizzes', $this->setupData())->assertSessionHasErrors('limit');
        $this->assertDatabaseCount('quizzes', 5);
        $this->get('/')->assertSeeText('0 of 5 quizzes left today');
        $this->travelTo(now()->addDay()->startOfDay());
        $this->post('/quizzes', $this->setupData())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('quizzes', 6);
    }

    public function test_starting_again_resumes_an_unfinished_quiz(): void
    {
        $quiz = $this->startQuiz();
        $this->post('/quizzes', $this->setupData())->assertRedirect(route('game.show', $quiz));
        $this->assertDatabaseCount('quizzes', 1);
    }

    public function test_registration_claims_guest_progress_and_hashes_the_password(): void
    {
        $quiz = $this->startQuiz();
        $this->finishQuiz($quiz);
        $this->post('/register', [
            'name' => 'Yohann', 'email' => 'yohann@example.test', 'save_quizzes' => [$quiz->id],
            'password' => 'classroom123', 'password_confirmation' => 'classroom123',
        ])->assertSessionHasNoErrors()->assertRedirect('/');

        $user = User::first();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('classroom123', $user->password));
        $this->assertSame($user->id, $quiz->fresh()->user_id);
        $this->get('/collection')->assertSeeText('1 / 5 cats discovered');
        $this->get('/')->assertSeeText('4 of 5 quizzes left today');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get(route('game.result', $quiz))->assertNotFound();
        $this->get('/collection')->assertSeeText('0 / 5 cats discovered');

        $this->post('/login', ['email' => $user->email, 'password' => 'classroom123'])->assertRedirect('/');
        $this->get(route('game.result', $quiz))->assertOk();
    }

    public function test_wrong_password_and_invalid_registration_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/register', ['name' => 'Ira', 'email' => 'invalid', 'password' => '123', 'password_confirmation' => '456'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_password_over_bcrypts_unicode_byte_limit_is_rejected_cleanly(): void
    {
        $password = str_repeat('ñ', 40);
        $this->post('/register', [
            'name' => 'Ira', 'email' => 'ira@example.test',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_location_and_duplicate_party_names_are_rejected(): void
    {
        $this->post('/quizzes', array_replace($this->setupData(), ['location' => 'NCR']))->assertSessionHasErrors('location');
        $this->post('/quizzes', array_replace($this->setupData(), ['mode' => 'party', 'player2' => 'yOhAnN']))->assertSessionHasErrors('player2');
        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_user_supplied_names_are_escaped_in_html(): void
    {
        $this->withSession(['guest_name' => '<script>alert(1)</script>']);
        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_trail_streak_uses_saved_answers_and_resets_after_a_miss(): void
    {
        $quiz = $this->startQuiz();
        foreach ([true, true, false] as $correct) {
            $quiz->refresh();
            $choice = $quiz->questions[$quiz->current_question]['correct'];
            $this->post(route('game.answer', $quiz), $this->turn($quiz) + [
                'choice' => $correct ? $choice : ($choice + 1) % count($quiz->questions[$quiz->current_question]['choices']),
            ])->assertRedirect();
            $this->get(route('game.show', $quiz))->assertOk()
                ->assertViewHas('streak', $correct ? $quiz->current_question + 1 : 0)
                ->assertSeeText($correct ? '+10 points' : 'A little wiser for the next stop.');
            $this->post(route('game.next', $quiz), $this->turn($quiz));
        }
        $this->get(route('game.show', $quiz))->assertViewHas('streak', 0)
            ->assertDontSeeText('correct in a row');
    }

    public function test_journal_stats_are_owned_and_solo_best_excludes_party_games(): void
    {
        $this->get('/')->assertViewHas('bestScore', null)->assertViewHas('buddies', 0);
        $this->finishQuiz($this->startQuiz(), false);
        $party = $this->startQuiz('party');
        $this->finishQuiz($party);
        $this->get('/')->assertViewHas('bestScore', 0)->assertViewHas('completed', 2)
            ->assertViewHas('buddies', fn ($count) => $count >= 1 && $count <= 3);
        $this->get(route('game.result', $party))->assertOk()
            ->assertSeeText('Your weather lessons')->assertSeeText('2/2 correct');

        $this->withSession(['guest_id' => 'different-explorer']);
        $this->get('/')->assertViewHas('bestScore', null)
            ->assertViewHas('buddies', 0)->assertViewHas('completed', 0);
    }

    public function test_weather_briefing_is_free_and_the_exact_snapshot_is_used_for_play(): void
    {
        $response = $this->get('/weather?location=021505000')->assertOk()
            ->assertSeeText('Aparri')->assertSeeText('Example weather')
            ->assertSeeText('Rain + showers')->assertSeeText('Learn at my pace');
        $snapshot = $response->viewData('weather');
        $this->assertDatabaseCount('quizzes', 0);
        $this->get('/')->assertViewHas('lastLocation', '021505000');
        $this->post('/quizzes', array_replace($this->setupData(), ['location' => '021505000', 'pace' => 'study']))->assertRedirect();
        $quiz = Quiz::firstOrFail();
        $this->assertSame($snapshot['current'], $quiz->weather['current']);
        $this->assertSame($snapshot['hours'], $quiz->weather['hours']);
        $this->get('/weather?location=021505000')->assertOk()->assertSeeText('Resume challenge');
        $this->get('/weather?location=021529000')->assertOk()->assertViewHas('active', null);
        $this->assertSame($snapshot['hours'], $quiz->fresh()->weather['hours']);
    }

    public function test_playing_in_tuao_shows_town_specific_friends_questions_and_grades_the_replies(): void
    {
        config(['poffy.offline' => false]);
        $this->travelTo(now()->setTime(2, 45));
        $date = now()->toDateString();
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['time' => $date.'T02:45', 'temperature_2m' => 22.7, 'weather_code' => 61],
            'daily' => ['time' => [$date], 'temperature_2m_max' => [31], 'precipitation_probability_max' => [54], 'wind_gusts_10m_max' => [27]],
            'hourly' => ['time' => [$date.'T03:00', $date.'T08:00'], 'temperature_2m' => [22, 25],
                'precipitation_probability' => [24, 10], 'wind_gusts_10m' => [10, 12]],
        ])]);
        $this->post('/quizzes', array_replace($this->setupData(), ['location' => '021528000', 'pace' => 'study']))->assertSessionHasNoErrors();
        $quiz = Quiz::firstOrFail();
        $byTopic = collect($quiz->questions)->keyBy('topic');
        $this->assertSame('On the way to school', $quiz->questions[0]['title']);
        $this->assertStringContainsString('7 AM–8 AM PHT', $byTopic['rain']['data_label']);
        $this->assertSame(['Rain chance for our walk' => '10%', 'Highest hourly chance today' => '54%'], $byTopic['rain']['evidence']);
        $this->assertSame('25 °C', $byTopic['temperature']['evidence']['Air at 8 AM']);
        $this->assertSame('12 km/h', $byTopic['wind']['evidence']['Gusts during setup']);
        $this->assertSame('27 km/h', $byTopic['wind']['evidence']['Strongest gust forecast today']);
        foreach ($quiz->questions as $question) {
            $this->get(route('game.show', $quiz))->assertOk()->assertSeeText('Tuao')->assertSeeText($question['question'])
                ->assertSeeText('Choose what Poffy should say.');
            $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $question['correct']])->assertRedirect();
            $this->get(route('game.show', $quiz))->assertSeeText($question['explanation'])->assertSeeText('+10 points');
            $this->post(route('game.next', $quiz), $this->turn($quiz));
            $quiz->refresh();
        }
        $this->get(route('game.result', $quiz))->assertOk()->assertSeeText('Walking to school')->assertSeeText('The class banner');
    }

    public function test_study_mode_never_times_out_and_requires_an_answer(): void
    {
        $this->post('/quizzes', $this->setupData() + ['pace' => 'study'])->assertRedirect();
        $quiz = Quiz::firstOrFail();
        $this->assertNull($quiz->turn_started_at);
        $this->get(route('game.show', $quiz))->assertOk()->assertSeeText('Learning pace')
            ->assertDontSee('id="timer"', false)->assertSeeText('Practice readings');
        $this->travel(3)->hours();
        $this->post(route('game.answer', $quiz), $this->turn($quiz))->assertSessionHasErrors('choice');
        $this->assertDatabaseCount('answers', 0);
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $quiz->questions[0]['correct']])->assertRedirect();
        $this->assertFalse($quiz->answers()->first()->timed_out);
        $this->assertSame(10, $quiz->players()->first()->score);
        $this->finishQuiz($quiz);
        $this->get(route('game.result', $quiz))->assertOk()->assertSeeText('Check the latest town weather');
    }

    public function test_a_different_town_cannot_reuse_the_previous_briefing(): void
    {
        $this->get('/weather?location=021505000')->assertOk();
        $quiz = $this->startQuiz();
        $this->assertSame('021529000', $quiz->weather['location']['code']);
        $this->assertSame('Tuguegarao City', $quiz->location_name);
    }

    public function test_a_recently_viewed_but_old_forecast_is_refreshed_before_play(): void
    {
        config(['poffy.offline' => false]);
        $temp = 25;
        Http::fake(function () use (&$temp) {
            return Http::response(['current' => ['time' => now()->format('Y-m-d\TH:i'), 'temperature_2m' => $temp]]);
        });
        $this->get('/weather?location=021529000')->assertOk()
            ->assertViewHas('weather', fn ($snapshot) => $snapshot['current']['temperature_2m'] === 25);
        $this->travel(16)->minutes();
        $temp = 31;
        $quiz = $this->startQuiz();
        $this->assertSame(31, $quiz->weather['current']['temperature_2m']);
        $this->assertCount(1, $quiz->questions);
        $this->finishQuiz($quiz);
        $this->get(route('game.result', $quiz))->assertSeeText('10 / 10 points');
        Http::assertSentCount(2);
    }

    public function test_only_cagayan_is_selectable_and_playable(): void
    {
        $places = config('poffy.locations');
        $this->assertCount(29, $places);
        $this->assertSame(['Cagayan'], array_values(array_unique(array_column($places, 'province'))));
        $this->assertEqualsCanonicalizing(array_keys($places), array_keys(json_decode(file_get_contents(public_path('data/cagayan-boundaries.json')), true)));
        $this->get('/')->assertSeeText('Tuao')->assertDontSeeText('Basco');
        $this->getJson('/weather?location=020901000')->assertUnprocessable();
        $this->postJson('/quizzes', array_replace($this->setupData(), ['location' => '020901000']))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_yesterdays_or_older_edition_game_does_not_block_todays_weather(): void
    {
        $old = $this->startQuiz();
        $weather = $old->weather;
        unset($weather['edition']);
        $old->update(['weather' => $weather]);
        $this->get(route('game.show', $old))->assertRedirect($old->todaysWeatherUrl());
        $quiz = $this->startQuiz();
        $this->assertNotSame($old->id, $quiz->id);
        $this->travel(1)->days();
        $this->get('/')->assertViewHas('active', fn (Quiz $run) => $run->is($quiz));
        $this->get(route('game.show', $quiz))->assertOk()->assertSeeText('Continuing the forecast saved');
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => 0]);
        $this->assertDatabaseCount('answers', 1);
        $this->startQuiz();
        $this->assertDatabaseCount('quizzes', 3);
    }

    public function test_weather_outage_offers_retry_and_never_spends_an_attempt(): void
    {
        config(['poffy.offline' => false]);
        Http::fake(fn () => Http::failedConnection());
        $this->get('/weather?location=021529000')->assertSeeText('Weather is unavailable')->assertDontSeeText('Example weather');
        $this->getJson('/weather?location=021529000')->assertJsonPath('available', false);
        $this->post('/quizzes', $this->setupData())->assertSessionHasErrors('weather');
        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_study_party_still_hides_the_other_players_answers(): void
    {
        $this->post('/quizzes', array_replace($this->setupData(), ['pace' => 'study', 'mode' => 'party', 'player2' => 'Ira']))->assertRedirect();
        $quiz = Quiz::firstOrFail();
        $this->post(route('game.begin', $quiz), $this->turn($quiz));
        $this->travel(2)->hours();
        $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $quiz->questions[0]['correct']]);
        $this->get(route('game.show', $quiz))->assertSeeText('Start my turn')->assertDontSeeText('Why this matters')
            ->assertDontSeeText($quiz->questions[0]['question']);
        $this->finishQuiz($quiz);
        $this->assertSame(2, $quiz->players()->where('score', 50)->count());
    }

    public function test_weather_endpoint_validates_towns_before_requesting_weather(): void
    {
        $this->getJson('/weather?location=outside-region')->assertUnprocessable();
        $this->getJson('/weather')->assertUnprocessable();
        $this->assertDatabaseCount('quizzes', 0);
        Http::assertNothingSent();
    }

    public function test_player_can_end_a_run_before_choosing_a_new_pace(): void
    {
        $quiz = $this->startQuiz();
        $this->post(route('game.end', $quiz), $this->turn($quiz))->assertRedirect($quiz->todaysWeatherUrl());
        $this->assertSame('ended', $quiz->fresh()->status);
        $this->get('/history')->assertSeeText('Ended early');
        $this->post('/quizzes', $this->setupData() + ['pace' => 'study'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quizzes', ['status' => 'answering', 'pace' => 'study']);
        $this->assertDatabaseCount('quizzes', 2);
    }

    public function test_signing_in_only_claims_selected_games_from_the_current_browser(): void
    {
        $one = $this->startQuiz();
        $this->finishQuiz($one);
        $two = $this->startQuiz();
        $foreign = $two->replicate();
        $foreign->guest_id = 'another-browser';
        $foreign->save();
        $this->get('/login')->assertSee($one->id)->assertSee($two->id)->assertDontSee($foreign->id);
        $user = User::factory()->create(['password' => 'correct-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password',
            'save_quizzes' => [$one->id, $foreign->id]])->assertSessionHasNoErrors();
        $this->assertSame($user->id, $one->fresh()->user_id);
        $this->assertNull($two->fresh()->user_id);
        $this->assertNull($foreign->fresh()->user_id);
        $this->post('/logout');
        $this->get(route('game.show', $two))->assertOk();
    }

    public function test_password_reset_link_changes_the_password_once(): void
    {
        config(['mail.default' => 'smtp']);
        \Illuminate\Support\Facades\Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        $notification = \Illuminate\Support\Facades\Notification::sent($user, \Illuminate\Auth\Notifications\ResetPassword::class)->first();
        $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk();
        $data = ['token' => $notification->token, 'email' => $user->email, 'password' => 'changed-password', 'password_confirmation' => 'changed-password'];
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'changed-password'])->assertRedirect('/');
    }

    public function test_open_weather_board_revalidates_when_an_attempt_starts_or_the_day_changes(): void
    {
        $url = '/weather?location=021529000';
        $first = $this->getJson($url)->assertJsonPath('remaining', 5);
        $this->getJson($url, ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
        $quiz = $this->startQuiz();
        $started = $this->getJson($url)->assertJsonPath('remaining', 4)->assertJsonPath('resume', route('game.show', $quiz))
            ->assertJsonPath('saved.url', route('game.show', $quiz));
        $this->travel(1)->days();
        $this->getJson($url, ['If-None-Match' => $started->headers->get('ETag')])
            ->assertOk()->assertJsonPath('remaining', 5)->assertJsonPath('resume', null)
            ->assertJsonPath('saved.url', route('game.show', $quiz));
    }

    public function test_classmates_on_one_ip_have_separate_weather_request_budgets(): void
    {
        $url = '/weather?location=021529000';
        $cookie = config('session.cookie');
        $this->withCredentials()->withCookie($cookie, str_repeat('a', 40));
        for ($i = 0; $i < 30; $i++) {
            $this->getJson($url)->assertOk();
        }
        $this->getJson($url)->assertTooManyRequests();
        $this->withCookie($cookie, str_repeat('b', 40));
        $this->getJson($url)->assertOk();
    }

    private function setupData(): array
    {
        return ['name' => 'Yohann', 'mode' => 'solo', 'location' => '021529000'];
    }

    private function startQuiz(string $mode = 'solo'): Quiz
    {
        $data = $this->setupData();
        $data['mode'] = $mode;
        if ($mode === 'party') {
            $data['player2'] = 'Ira';
        }
        $this->post('/quizzes', $data)->assertSessionHasNoErrors()->assertRedirect();

        return Quiz::latest('rowid')->firstOrFail();
    }

    private function turn(Quiz $quiz): array
    {
        return ['question' => $quiz->current_question, 'player' => $quiz->current_player];
    }

    private function finishQuiz(Quiz $quiz, bool $correct = true): void
    {
        while ($quiz->refresh()->status !== 'completed') {
            if ($quiz->status === 'ready') {
                $this->post(route('game.begin', $quiz), $this->turn($quiz))->assertRedirect();
            } elseif ($quiz->status === 'answering') {
                $answer = $quiz->questions[$quiz->current_question]['correct'];
                $this->post(route('game.answer', $quiz), $this->turn($quiz) + ['choice' => $correct ? $answer : ($answer + 1) % count($quiz->questions[$quiz->current_question]['choices'])])->assertRedirect();
            } else {
                $this->post(route('game.next', $quiz), $this->turn($quiz))->assertRedirect();
            }
        }
    }
}
