# Poffy

A simple Laravel full-stack weather decision game for students and residents of Cagayan province in Region II.

The app uses Laravel 12, PHP, Blade, plain CSS, plain JavaScript and SQLite. It does not need Node.js, npm, an AI API key or a paid weather API key.

[Development progress and prototype screenshots](docs/PROGRESS.md)

## Prototype screenshots

Captured from the working prototype using labelled sample weather and a fictional demo player.

### Home

![Poffy desktop home with pixel scenery and the Cagayan town picker](docs/screenshots/prototype/01-home-desktop.png)

<details>
<summary>Weather, activity planning and decision advice</summary>

### Town weather board

![Tuao weather board and challenge entry using sample readings](docs/screenshots/prototype/02-weather-board.png)

### Choose an activity

![Ten planning activities grouped into daily routines, outside time and around home](docs/screenshots/prototype/03-planning-activities.png)

### Decide what to do

![Laundry plan with weather-based advice and a comparison of two hours](docs/screenshots/prototype/04-decision-advice.png)

### Understand weather terms

![Expanded rain-chance explanation beside the forecast readings](docs/screenshots/prototype/05-weather-term-help.png)

</details>

<details>
<summary>Gameplay, results, buddies and history</summary>

### Answer a weather question

![Weather scenario with supporting readings and answer choices](docs/screenshots/prototype/06-game-question.png)

### Learn from the answer

![Answer feedback with an explanation and the next trail stop](docs/screenshots/prototype/07-answer-feedback.png)

### Complete a trail

![Completed demo trail with score, buddy reward and weather lessons](docs/screenshots/prototype/08-trail-results.png)

### Collect buddies

![Discovered and undiscovered characters in the buddy collection](docs/screenshots/prototype/09-buddy-collection.png)

### Review previous trails

![Trail history with saved games and filter controls](docs/screenshots/prototype/10-trail-history.png)

</details>

<details>
<summary>Login and registration</summary>

### Log in

![Poffy login form with account recovery and guest access](docs/screenshots/prototype/11-login.png)

### Create an account

![Poffy registration form with a fictional demo player name](docs/screenshots/prototype/12-registration.png)

</details>

<details>
<summary>Phone layouts</summary>

### Mobile home

<img src="docs/screenshots/prototype/13-home-mobile.png" alt="Phone home page with the town picker and trail journal" width="390">

### Mobile planner

<img src="docs/screenshots/prototype/14-planner-mobile.png" alt="Phone planner with activity selection, forecast comparisons and decision advice" width="354">

</details>

## Run it

Install PHP 8.2 or newer with SQLite support, and Composer. In this folder, run:

```sh
composer setup
php artisan serve
```

Open http://127.0.0.1:8000. If that port is busy, use `php artisan serve --port=8008` and open http://127.0.0.1:8008.

`composer setup` installs dependencies, copies `.env.example` if needed, creates the app key and SQLite database, and runs migrations. It should be used for initial setup. For this already configured copy, you can just run `php artisan serve`.

To set up manually:

```sh
composer install
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
php artisan serve
```

Do not replace an existing `.env` during normal use. Existing installations only need `composer install` and `php artisan migrate` after an update.

## Configuration and deployment

Copy `.env.example` to `.env` during initial setup and generate a fresh `APP_KEY` for each installation. The example contains placeholders. Git excludes environment files, databases, logs, sessions, cached files and private keys. Keep backups outside the repository.

For public hosting, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` to your HTTPS address and `SESSION_SECURE_COOKIE=true` in the server's environment. Configure the web server document root as `public/`. Store the database and `.env` outside that public directory. Configure a delivering mailer to enable password reset emails.

Open-Meteo's public forecast endpoint requires no API key. Optional service credentials belong in the server environment. After configuring production settings, run `php artisan config:cache`.

## What works

- A pixel-art valley and tabby welcome players at the town picker. Weather-station panels use short pixel headings and larger reading text. Players can open a scenery preview from the landing page.
- Pet Poffy on the start screen and switch between clear, rainy and stormy skies.
- Choose a town in Cagayan and open its weather briefing before starting a challenge. Weather checks do not use quiz attempts. The full flow works without JavaScript. The last selected town and guest name are remembered.
- Choose from ten activities grouped into daily routines, outside time and around home. Compare two upcoming hours for school, commuting, errands, laundry, outdoor play, exercise, cycling, picnics, gardening or chores. The activity determines which weather clue is highlighted first. The selected activity is remembered. Tap a weather term for a short definition on the board or question clues.
- Each plan includes a practical action, the forecast reason and any rain, temperature or wind trade-offs. Suggestions prioritise forecast thunderstorms, then rain chances below 50%, then the activity's main clue. The 50% cutoff is a planning preference. If both hours look rainy, flexible outdoor activities get an indoor or covered alternative. Missing readings and tied priorities produce no suggested hour. Sun protection and lightning advice link to WHO and NWS guidance.
- The home journal shows completed trails, unique buddies, and your best completed solo score. Party scores do not affect the solo best.
- Follow Poffy across up to five weather-literacy stops as you interpret the forecast. Saved solo answers add trail stamps; consecutive correct answers get encouraging feedback.
- Sound is optional and starts off. The preference stays in this browser. Questions come into view automatically on short or zoomed screens.
- At the finish, tap to reveal your already-saved buddy and revisit any question in the trail journal. Opening a reveal never draws another reward. Reduced-motion preferences are respected.
- Enter a name and play as a guest, or register and log in.
- Players can select guest games to keep when registering or signing in on a shared browser. Signed-in players can save a one-time backup code under Account recovery. Inbox recovery is also available when a delivering Laravel mailer is configured.
- Play up to five questions per quiz, depending on the available readings. Solo questions open automatically when the trail starts or you choose “Next stop”. Learning pace (the default in the interface) has no timer. Timed solo gives 45 seconds per answer.
- Party mode supports 2–4 players on one device, with an untimed option or 35 seconds for each timed turn. Press “Start my turn” after passing the device.
- Party players press “Start my turn” after the handoff. The server checks timed deadlines; refreshing cannot reset them.
- Party answers and points stay hidden until every player has answered the round, including on the history page.
- Correct answers earn 10 points. An incorrect answer or timeout earns 0. The maximum score is 50.
- Every finished quiz gives each player one random cosmetic reward, regardless of score.
- View previous results and the reward collection. Party rewards are saved to the host's collection.
- Start up to five quizzes per day. Starting a quiz uses a daily play, and an unfinished quiz is resumed instead of creating another one. The limit resets at midnight in Asia/Manila.

Guest identity uses a browser session, kept for up to seven days of inactivity with the supplied settings. Clearing cookies or starting a new session creates a new guest; the guest daily limit cannot identify a person across browsers. Registered progress and limits are tied to the account.

## Weather and locations

Players can search all 29 cities and municipalities in Cagayan province or use the browser’s location feature to suggest a town. Poffy matches the coordinates against local boundary data in the browser. Only the selected PSGC town code is sent to the server. The last viewed town is preselected on the home screen.

Town names and forecast points are bundled with the game. The 29 supported PSGC codes match the bundled city and municipality boundaries. See `docs/locations.md` for data sources and how forecast points are chosen.

`WeatherService` requests Open-Meteo with `timezone=Asia/Manila` and `forecast_days=2`. It retrieves all nine hourly variables from the proposal: temperature, apparent temperature, rain probability, precipitation, weather code, cloud cover, wind speed, wind gusts and UV index.

Current estimates and daily summaries are requested alongside those hourly variables. The public `/weather?location=PSGC_CODE` page shows all three with their dates and intervals. Six future hourly slots continue into tomorrow when needed.

Successful forecasts are cached for up to 15 minutes, separately by town and Philippine hour/date. The briefing revalidates at the next quarter hour and when you return to the tab. Failed requests retry after a short pause. The server shares one successful Open-Meteo response per town per quarter hour. Starting a quiz uses the current interval. A snapshot is saved with the quiz and stays fixed for all rounds and players. The briefing displays its valid time, retrieval time and source. Apparent temperature is labeled “feels like”; it is not labeled as PAGASA's official heat index.

When the live forecast is unavailable, players can retry without using a quiz attempt. Only explicit offline classroom mode uses sample readings.

For a classroom demonstration without Wi-Fi, set this in `.env`:

```dotenv
POFFY_OFFLINE=true
```

Then run `php artisan optimize:clear`. Set it back to `false` to use the public APIs.

## Weather literacy and practical decisions

`QuestionService` builds up to five questions from the saved weather snapshot, one per skill: temperature, rain, planning, UV and wind. Only skills with supporting readings appear. Wet conditions, nighttime or strong gusts can change which stop appears first. The next quiz prefers titles not seen in the previous five quizzes. Answer choices are shuffled; each answer uses the one or two readings beside its question.

Questions display their supporting evidence next to the prompt and again in the review. They teach the distinction between current conditions and daily peaks, rain chance, sun exposure and wind gusts. The result journal retains these readings for later review. There is no AI API or invented live warning.

`config/weather-lessons.php` links [Open-Meteo variable definitions](https://open-meteo.com/en/docs), [WHO UV guidance](https://www.who.int/news-room/questions-and-answers/item/radiation-the-ultraviolet-(uv)-index), and PAGASA. The old `config/questions.php` and `config/lessons.php` retain the original preparedness material; new quizzes use the weather-literacy generator. Completed games keep their original questions and scores. You can resume a saved weather trail after midnight from History, or end it early and choose a new mode. Games from earlier incompatible editions lead to the latest town forecast.

Current conditions are model estimates, not station observations. Rain probability describes more than 0.1 mm of precipitation in the hour ending at the displayed time. Daily rain-plus-showers is a full-day total, not remaining rainfall. UV is distinct from temperature. These readings cannot establish or cancel a PAGASA warning, class suspension or road closure.

## Reward odds

| Reward | Rarity | Chance |
| --- | --- | --- |
| Orange Tabby | Very common | 50% |
| Black & White | Common | 30% |
| Silver Tabby | Uncommon | 15% |
| Calico | Rare | 4% |
| Lilac | Very rare | 0.99985% |
| Aaron Clerf | Extremely rare | 0.00015% |

Aaron Clerf is a human cameo, not a cat. These are game probabilities, not real coat frequencies. The drawing code uses integer weights out of 2,000,000,000 so the smallest probability is retained. No reward is drawn before completion, and reopening a result cannot draw again.

## Where the code lives

| File or folder | Purpose |
| --- | --- |
| `routes/web.php` | Pages and form submission routes |
| `app/Http/Controllers/AuthController.php` | Registration, login, logout and guest progress transfer |
| `app/Http/Controllers/GameController.php` | Starting quizzes, timers, answers, scores and completion |
| `app/Http/Controllers/HomeController.php` | Setup, collection, history and guide pages |
| `app/Http/Controllers/WeatherController.php` | Local briefing and live updates |
| `app/Models` | User, Quiz, QuizPlayer and Answer models |
| `app/Services` | Location lookup, weather requests, question generation and reward drawing |
| `config/poffy.php` | Supported places, settings and reward probabilities |
| `app/Services/QuestionService.php` | Evidence-based question variants and calculated answers |
| `config/weather-lessons.php` | Weather concepts and primary sources |
| `database/migrations` | SQLite table definitions |
| `resources/views` | Blade pages and reusable partials |
| `public/css` | Base, trail, adventure and weather layouts |
| `public/css/pixel.css` | Shared neon pixel theme, including mobile layouts |
| `scripts/create-pixel-town.py` | Optional generator for the original SVG town scenery; not needed to run the app |
| `public/js/app.js` | Party form fields, countdown and submit feedback |
| `tests/Feature` | Game, account and offline API tests |

The main data relationships are `Quiz -> QuizPlayer` and `Quiz -> Answer`. Every answer also belongs to a quiz player. Questions and weather are saved as JSON snapshots on the quiz. The browser never receives the answer key before a round's review. Ownership is checked on every game route. Form submissions use Laravel CSRF protection, and passwords use Laravel hashing.

## Check the app

```sh
php artisan test
php artisan view:cache
```

Tests use an in-memory SQLite database and mocked HTTP requests. They do not need internet access or change your normal game data. They cover guest/account progress, full solo and party quizzes, hidden party answers, timeouts, replayed submissions, ownership, daily limits, streak resets, journal-stat isolation, result recaps, study-mode timing, weather snapshot handoff, town-specific API requests, midnight rollover, invalid/stale responses, calculated answers and exact reward weights.

## Credits and scope

Weather data comes from [Open-Meteo](https://open-meteo.com/) under CC BY 4.0. Locations come from the [PSGC API](https://psgc.gitlab.io/) and [Open-Meteo geocoding / GeoNames](https://open-meteo.com/en/docs/geocoding-api).

The landing uses the existing ImageGen valley and tabby assets. The illustrated town and scout use original SVG artwork in `public/images`. Its town generator is in `scripts/create-pixel-town.py`. Reward cats use a Blade SVG component. The [Press Start 2P font](https://github.com/google/fonts/tree/main/ofl/pressstart2p) and its license are bundled in `public/fonts`.

Party mode shares one device. Deployments require PHP hosting and persistent SQLite storage.
