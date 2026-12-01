# Poffy development progress and prototype

Last updated December 1, 2026, Philippine time.

Poffy is a Laravel weather awareness game for students and residents of Cagayan province in Region II. Players check a town’s weather, plan everyday activities, practise reading forecasts and collect cat buddies.

The current working prototype includes guest play, registered accounts, live weather, activity planning, decision suggestions, solo and shared-device games, saved progress and rewards.

The application source is published on GitHub. Production hosting is still pending. The Cloudflare deployment attempt was cancelled before publication.

[View the project repository](https://github.com/yoshanbao/poffy)

## 1. Project objectives

- Help players understand their town’s current weather and upcoming forecast.
- Connect weather readings to everyday activities such as school travel, laundry and outdoor play.
- Teach weather interpretation through short, understandable scenarios.
- Support guest access and accounts that retain selected game progress.
- Present the experience with a cat character, pixel artwork and readable question text.
- Keep location selection within Cagayan province.

## 2. Development milestones

| Stage | Work completed | Current result |
| --- | --- | --- |
| Application foundation | Laravel routes, database tables, guest identity, registration and login | Players can start as guests or use an account |
| Gameplay improvements | Solo and party flows, optional timers, answer feedback and saved results | Up to five questions per trail, with an untimed default |
| Location and weather integration | Cagayan town selection, boundary matching and Open-Meteo integration | Town-specific weather with Philippine dates and times |
| Question improvements | Short friend-to-Poffy scenarios and supporting weather clues | Players interpret the displayed data before choosing a reply |
| Visual improvements | Pixel scenery, cat character, responsive layouts and clearer navigation | A consistent game presentation across desktop and phone screens |
| Planning tools | Ten activities, two-hour comparison and expandable weather definitions | Players can use the weather board before starting a game |
| Decision support | Practical actions, suggested hours, explanations and trade-offs | Each plan explains what the player could do in the situation |
| Publication and security review | Public GitHub repository, private-file exclusions and dependency patches | Reviewed source is available on the main branch |

## 3. Current user workflow

1. Open Poffy and choose a city or municipality in Cagayan.
2. Optionally use the device location feature to suggest a town.
3. Open the weather board and check the reading time.
4. Choose an activity and compare two upcoming hours.
5. Read “What should I do?” and open the weather clues or definitions when needed.
6. Enter a guest name or sign in, then start a trail.
7. Read each scenario, choose a reply and review the explanation.
8. Complete the trail, reveal a buddy and revisit missed questions.
9. Return through History to review completed trails or resume unfinished ones.

Weather checks and planning comparisons do not use a game attempt. Starting a trail uses one of the five daily starts.

## 4. Prototype screenshots

These are captures of the running application. The screenshots use an isolated demo database, a fictional player named **Demo Player**, and the application’s labelled classroom weather examples. They illustrate the interface and workflow. Weather values in this document are sample readings.

Desktop captures use a 1440 × 1000 viewport. Phone captures use a 390 × 844 viewport. Some images show a particular component, while others show the full page.

### 4.1 Home and location selection

The home page introduces Poffy and provides the town picker. Players can select a town, search by name or request a location suggestion. The journal links lead to completed trails, discovered cats and the personal solo best.

![Desktop home page with pixel scenery, Poffy and the Cagayan town picker](screenshots/prototype/01-home-desktop.png)

### 4.2 Town weather board

The board presents current model estimates, the day forecast and expandable hourly readings. Each reading carries its relevant time or period. The challenge entry is available beside the forecast on desktop.

Live mode requests Open-Meteo data. The classroom example mode shown here provides sample readings for demonstrations.

![Town weather board and challenge entry using sample weather for Tuao](screenshots/prototype/02-weather-board.png)

### 4.3 Activity selection

The selected activity appears in a compact card. Opening Change reveals ten activities grouped by purpose.

| Category | Available activities |
| --- | --- |
| Daily routines | Going to school, commuting, market and errands, doing laundry |
| Outside time | Playing outdoors, walking and jogging, cycling, picnic and gathering |
| Around home | Gardening, outdoor chores |

Each activity highlights a relevant clue first. For example, cycling highlights gusts, exercise highlights feels-like temperature and laundry highlights rain chance.

![Expanded activity picker with ten illustrated options grouped into three categories](screenshots/prototype/03-planning-activities.png)

### 4.4 Comparing hours and deciding what to do

Players select two upcoming one-hour periods. The comparison shows rain chance, feels-like temperature, strongest gust and average UV.

The “What should I do?” card provides an activity-specific action and its forecast reason. Examples include using a roofed drying space when both laundry hours look rainy, or choosing an indoor activity when outdoor plans face rain.

A suggested hour appears when the planning rules distinguish the options. The explanation highlights trade-offs such as stronger gusts or a warmer feels-like reading.

![Laundry plan showing a practical decision and the two forecast options](screenshots/prototype/04-decision-advice.png)

The rules currently apply these priorities.

1. Prefer an hour without a thunderstorm forecast.
2. Prefer an hour with a rain chance below 50%.
3. Compare the activity’s main weather clue.

The 50% cutoff is a Poffy planning preference. “How Poffy chooses” explains it in the interface. When both selected hours have thunderstorm forecasts, the advice prioritises staying indoors. When relevant readings are missing or priorities are tied, the system leaves the suggested hour unset.

Sun protection and lightning advice include links to the relevant guidance. Users still need to consider official local warnings, transport conditions and their own schedules.

### 4.5 Weather term help

Weather labels with a question mark open a short definition. Help is available beside forecast readings and relevant question clues. The controls also work without JavaScript.

![Expanded rain-chance definition beside the forecast value](screenshots/prototype/05-weather-term-help.png)

### 4.6 Question and answer feedback

Questions use brief everyday situations. The supporting readings stay close to the prompt. Players choose one reply and lock in their answer.

The default learning pace has no timer. Optional timed games provide 45 seconds per solo answer or 35 seconds per player in party mode, following a short preview.

![A weather question with supporting clues, answer choices and trail progress](screenshots/prototype/06-game-question.png)

After submission, the player sees an explanation. Solo players then continue to the next stop. Party players share one device, with answers kept private until everyone has answered the round.

![Answer feedback explaining the result and offering the next trail stop](screenshots/prototype/07-answer-feedback.png)

### 4.7 Results and practice

The completed trail shows the score, earned buddy and question recap. Missed questions can be practised again from the results page. Practice preserves the original recorded score.

Each correct answer earns 10 points. A full five-question trail has a maximum score of 50.

![Completed trail with score, revealed buddy and expandable weather lessons](screenshots/prototype/08-trail-results.png)

### 4.8 Buddy collection and history

Every player who finishes a trail receives a random cosmetic buddy. Returning buddies count as additional visits in the collection. Party rewards belong to the host’s saved collection.

Aaron Clerf is a human cameo reward with a real configured probability of **0.00015% per draw**. The displayed chance matches its integer draw weight. Reopening a completed result preserves its existing reward.

![Buddy collection showing discovered and undiscovered characters](screenshots/prototype/09-buddy-collection.png)

History provides All trails, Can resume and Completed filters. Players can continue compatible unfinished trails or open completed results.

![Trail history showing a completed demo game and filter controls](screenshots/prototype/10-trail-history.png)

### 4.9 Account access

Players can register or log in and select which guest trails from the same browser to keep. Signed-in players can create a one-time recovery code under Account recovery. Email reset links are available when a delivering mail service is configured.

The account screens below use the fictional demo player name. Email and password fields are blank.

![Poffy login page with password recovery and guest access links](screenshots/prototype/11-login.png)

![Poffy registration page with player name, email and password fields](screenshots/prototype/12-registration.png)

### 4.10 Phone layout

The home page and planner adapt to narrow screens. Hour selectors stack on phones so their labels remain readable. Activity selection uses large labelled controls, while explanations expand inside the page.

![Phone home page showing the town picker and trail journal](screenshots/prototype/13-home-mobile.png)

![Phone planner showing activity selection, hour comparison and practical weather advice](screenshots/prototype/14-planner-mobile.png)

## 5. Technical implementation

| Area | Current implementation |
| --- | --- |
| Backend | Laravel 12 and PHP 8.2 or newer |
| Views | Blade templates |
| Styling and interaction | Plain CSS and JavaScript |
| Database | SQLite |
| Weather data | Open-Meteo public forecast API |
| Location coverage | 29 cities and municipalities in Cagayan |
| Time handling | Asia/Manila |
| Forecast refresh | Town-specific caching and automatic browser revalidation |
| Question generation | Weather-based rules with readings saved into each trail |
| Planning | Activity rules and comparisons implemented in WeatherPlanService |
| Rewards | Server-side weighted random draws saved on completion |
| Authentication | Laravel authentication with guest progress selection and recovery support |

### Important source files

- [WeatherPlanService](../app/Services/WeatherPlanService.php) defines the activities, comparisons and decision suggestions.
- [WeatherService](../app/Services/WeatherService.php) requests, validates and caches forecasts.
- [WeatherController](../app/Http/Controllers/WeatherController.php) serves the weather page and refresh responses.
- [QuestionService](../app/Services/QuestionService.php) generates the weather scenarios.
- [RewardService](../app/Services/RewardService.php) performs the weighted reward draw.
- [Planner view](../resources/views/weather/planner.blade.php) renders activity selection and advice.
- [Weather definitions](../config/weather-terms.php) contain the short term explanations.
- [Live weather interaction](../public/js/live-weather.js) manages refreshes and protects unfinished planner selections.

## 6. Verification completed

The automated suite was rerun while preparing this document.

| Check | Recorded result |
| --- | --- |
| Laravel automated tests | 70 passed, 1,036 assertions |
| PHP and JavaScript syntax checks during feature work | Passed |
| Blade compilation during feature work | Passed |
| Planner phone and desktop checks | Passed at 320, 390 and 1280 pixel widths |
| Keyboard selection and larger-text checks | Passed for the planner |
| Core planner without JavaScript | Activity submission, comparisons and term definitions checked |
| Refresh behaviour | Unsubmitted choices and open explanations preserved |
| Decision behaviour | Rain alternatives, thunderstorm priority, missing readings, ties and trade-offs checked |
| Live integration | Tuao forecast and decision card verified during development |
| Screenshot capture | Actual demo flow completed from home through results and history |

These checks establish the tested behaviour. Feedback from target players and testing on physical phones remain follow-up work.

## 7. Security and GitHub progress

The repository excludes environment files, local databases, logs, sessions, generated caches and private keys. The committed environment example provides placeholders. A credential scan found no local environment credentials in the reviewed source.

The December 1 dependency audit found advisories affecting Symfony packages. Compatible patches were installed, including a required dependency update. The follow-up audit reported no known security advisories, and all 70 tests passed after the update.

| Commit | Published work |
| --- | --- |
| 43228c5 | Initial public Laravel project |
| c45cf5e | Planning, decision support, weather help and related interface improvements |
| ad4d9e3 | Cat SVG outline correction |
| 19a8316 | Symfony security patches |

The application snapshot documented here is based on commit **19a8316**. This Markdown file and its screenshots are new local documentation created after that application update.

[View the published commit history](https://github.com/yoshanbao/poffy/commits/main/)

## 8. Remaining work

- Test question wording, planning advice and navigation with the intended players.
- Check the experience on physical Android and iOS devices and slower connections.
- Choose production PHP hosting with persistent database storage.
- Configure HTTPS, production environment settings and database backups.
- Configure and test email delivery if inbox password recovery will be offered.
- Continue reviewing the decision rules against player feedback and authoritative guidance.

## 9. Run the prototype

For an existing configured local installation, run the following command from the project folder.

```sh
php artisan serve --port=8008
```

Open http://127.0.0.1:8008.

For a new clone, install PHP with SQLite support and Composer, then run the initial setup.

```sh
composer setup
php artisan serve --port=8008
```

Initial setup creates local configuration, an application key and the SQLite database. Existing installations can follow the update instructions in the project README.

[Read the setup and configuration guide](../README.md)

## 10. References

- [Open-Meteo forecast data and definitions](https://open-meteo.com/en/docs)
- [PAGASA weather information and warnings](https://bagong.pagasa.dost.gov.ph/)
- [WHO UV index and sun protection guidance](https://www.who.int/news-room/questions-and-answers/item/radiation-the-ultraviolet-(uv)-index)
- [NWS lightning safety guidance](https://www.weather.gov/safety/lightning-outdoors)
- [Project location data notes](locations.md)
