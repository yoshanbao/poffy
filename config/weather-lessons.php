<?php

return [
    'temperature' => [
        'label' => 'Temperature literacy',
        'fact' => 'Air temperature and apparent temperature describe different things. Apparent temperature combines temperature, humidity, wind and solar radiation into an estimate of how it feels.',
        'source' => 'Open-Meteo · weather variable definitions',
        'url' => 'https://open-meteo.com/en/docs', 'guidance' => 'https://open-meteo.com/en/docs',
    ],
    'rain' => [
        'label' => 'Rain probability & amount',
        'fact' => 'Open-Meteo reports hourly precipitation probability for more than 0.1 mm in the preceding hour. Millimetres describe the amount; percent describes likelihood.',
        'source' => 'Open-Meteo · precipitation definitions',
        'url' => 'https://open-meteo.com/en/docs', 'guidance' => 'https://open-meteo.com/en/docs',
    ],
    'planning' => [
        'label' => 'Plan with the forecast',
        'fact' => 'A forecast is a model estimate. Compare times for the activity you are planning, and check for an update before leaving.',
        'source' => 'Open-Meteo · forecast data and time intervals',
        'url' => 'https://open-meteo.com/en/docs', 'guidance' => 'https://open-meteo.com/en/docs',
    ],
    'uv' => [
        'label' => 'Sun & UV awareness',
        'fact' => 'UV measures ultraviolet radiation, not air temperature. WHO recommends sun protection at UV index 3 and above.',
        'source' => 'WHO · understanding the UV index',
        'url' => 'https://www.who.int/news-room/questions-and-answers/item/radiation-the-ultraviolet-(uv)-index',
        'guidance' => 'https://www.who.int/news-room/questions-and-answers/item/radiation-the-ultraviolet-(uv)-index',
    ],
    'wind' => [
        'label' => 'Wind & forecast limits',
        'fact' => 'Wind gusts describe short peaks. A weather-model wind value does not establish a tropical cyclone warning or a local all-clear.',
        'source' => 'Open-Meteo definitions · PAGASA cyclone information',
        'url' => 'https://open-meteo.com/en/docs',
        'guidance' => 'https://bagong.pagasa.dost.gov.ph/learning-tools/tropical-cyclones',
    ],
];
