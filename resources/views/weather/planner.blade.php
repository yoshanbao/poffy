<section class="weather-planner" aria-labelledby="planner-title">
    <div class="planner-heading">
        <img src="{{ asset('images/poffy-scout.svg') }}" width="40" height="40" alt="">
        <div><h2 id="planner-title" tabindex="-1">What are you planning?</h2><p>Choose an activity and compare two hours.</p></div>
    </div>
    <form action="{{ route('weather.show') }}#planner-title" method="get" data-planner-form>
        <input type="hidden" name="location" value="{{ $location['code'] }}">
        <details class="activity-picker" data-forecast-detail="activities">
            <summary>
                <span class="activity-selected-icon"><x-activity-icon :activity="$plan['activity']" /></span>
                <span><small>My activity</small><strong data-activity-label>{{ $plan['choice']['label'] }}</strong></span>
                <span class="activity-change">Change <span aria-hidden="true">⌄</span></span>
            </summary>
            <fieldset class="activity-choices">
                <legend class="sr-only">Choose an activity</legend>
                @foreach(collect(\App\Services\WeatherPlanService::ACTIVITIES)->groupBy('group', preserveKeys: true) as $group => $activities)
                    <div class="activity-group">
                        <h3>{{ $group }}</h3>
                        <div class="activity-grid">
                            @foreach($activities as $key => $option)
                                <label class="activity-option">
                                    <input type="radio" name="activity" value="{{ $key }}" @checked($plan['activity'] === $key)
                                        data-label="{{ $option['label'] }}" data-focus="{{ $option['focus'] }}">
                                    <x-activity-icon :activity="$key" />
                                    <span>{{ $option['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </fieldset>
        </details>
        <p class="planner-focus" data-activity-focus>{{ $plan['choice']['focus'] }}</p>
        @if($plan['hours']->count() >= 2)
            <div class="planner-selects">
                @foreach(['first' => 'First option', 'second' => 'Second option'] as $key => $label)
                    <div><label for="plan-{{ $key }}">{{ $label }}</label><select id="plan-{{ $key }}" name="{{ $key }}">
                        @foreach($plan['hours'] as $time => $hour)
                            <option value="{{ $time }}" @selected($plan[$key] === $time)>{{ \App\Services\WeatherPlanService::period($time) }}</option>
                        @endforeach
                    </select></div>
                @endforeach
            </div>
        @endif
        <button class="button button-full planner-submit" type="submit">Compare these hours <span aria-hidden="true">→</span></button>
        <p class="planner-change-note" data-planner-change role="status" hidden>Choose “Compare these hours” to update your plan.</p>
    </form>
    <div class="planner-output" data-planner-output>
        <section class="planner-decision" aria-labelledby="decision-title">
            <div class="decision-heading"><x-activity-icon :activity="$plan['activity']" /><h3 id="decision-title">What should I do?</h3></div>
            <p class="decision-action">{{ $plan['decision']['action'] }}</p>
            @if($plan['decision']['time'])
                <p class="decision-time"><span>Suggested hour</span><strong>{{ \App\Services\WeatherPlanService::period($plan['decision']['time']) }} PHT</strong></p>
            @endif
            <p class="decision-reason">{{ $plan['decision']['reason'] }}</p>
            @if($plan['decision']['steps'])
                <ul class="decision-steps">@foreach($plan['decision']['steps'] as $step)<li>{{ $step }}</li>@endforeach</ul>
            @endif
            <details class="decision-method" data-forecast-detail="decision-method">
                <summary>How Poffy chooses</summary>
                <p>Poffy prioritises hours without a thunderstorm forecast, then hours below a 50% rain chance, then your activity’s main weather clue. The 50% cutoff is a planning preference. Local warnings and your schedule still matter.</p>
                @foreach($plan['decision']['sources'] as $source)<a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['title'] }} ↗</a>@endforeach
            </details>
        </section>
        <details class="planner-result" data-forecast-detail="plan-result" @if(request()->has('activity')) open @endif>
            <summary>Compare the weather clues</summary>
            <p class="planner-verdict">{{ $plan['message'] }}</p>
            <div class="planner-comparison">
                @foreach($plan['selected'] as $hour)
                    <article @class(['planner-hour', 'planner-hour-preferred' => $plan['decision']['time'] === $hour['time']])>
                        <h3>{{ \App\Services\WeatherPlanService::period($hour['time']) }}</h3>
                        @if($plan['decision']['time'] === $hour['time'])<p class="planner-suggested">Suggested hour</p>@endif
                        @if($plan['preferredTime'] === $hour['time'])<p class="planner-advantage">{{ ucfirst($plan['choice']['comparison']) }}</p>@endif
                        <dl>
                            @foreach($plan['metrics'] as $key => $metric)
                                <div @class(['planner-primary-clue' => $loop->first])>
                                    <dt><x-weather-term :context="'plan-'.$hour['time']" :term="$metric['term']" />
                                        @if($key === 'apparent_temperature')<small>at {{ \Carbon\Carbon::parse($hour['time'])->format('g A') }}</small>@endif
                                    </dt>
                                    <dd>{{ $value($hour[$key], $metric['unit']) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
            </div>
        </details>
        <p class="planner-tip">{{ $plan['choice']['note'] }}</p>
    </div>
    <p class="planner-footnote">{{ $weather['practice'] ? 'Sample readings' : 'Forecast estimates' }} · Philippine time · One-hour options</p>
    <p class="planner-footnote">Check <a href="https://bagong.pagasa.dost.gov.ph/">PAGASA</a> and local authorities for official warnings.</p>
</section>
