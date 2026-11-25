<?php

// The first choice is correct. QuestionService shuffles all choices before play.
return [
    'heat' => [
        [
            'title' => 'An afternoon outdoors',
            'question' => 'It’s a hot afternoon. Your group can play in the shade or on a sunny court. What’s the safest plan?',
            'choices' => ['Use the shade, bring water, and take regular breaks.', 'Use the sunny court and take one long break at the end.', 'Keep the plan and drink only when very thirsty.', 'Choose the sunny court but shorten the warm-up.'],
            'explanation' => 'Shade, water and regular breaks reduce heat exposure. Move demanding activities to a cooler part of the day when possible.',
        ],
        [
            'title' => 'The walk home',
            'question' => 'You’re walking home on a hot day. The shorter route has no shade, and you have water. Which route should you take?',
            'choices' => ['Choose the shaded route, drink water and rest if needed.', 'Take the unshaded route quickly to reduce travel time.', 'Save all your water until you get home.', 'Wait in direct sunlight for the afternoon to cool down.'],
            'explanation' => 'Limit direct sun exposure and stay hydrated. A shorter route is not always the better choice in hot conditions.',
        ],
        [
            'title' => 'A picnic plan',
            'question' => 'The forecast feels like {feels}°C in {place}. Your family can choose when and where to picnic. How should you plan?',
            'choices' => ['Check the forecast and choose a cooler time with shade and drinking water.', 'Go at noon so the picnic finishes before the evening.', 'Bring an umbrella but leave drinking water at home.', 'Keep the plan because feels-like temperature does not affect comfort.'],
            'explanation' => 'Feels-like temperature describes perceived warmth. Use the forecast to plan shade, drinking water and a suitable time outdoors.',
        ],
        [
            'title' => 'Moving practice',
            'question' => 'Your team can reschedule a midday practice during a heat advisory. What should the coach do?',
            'choices' => ['Move practice to a cooler time.', 'Practice at noon and do extra drills.', 'Wear heavier uniforms during practice.', 'Skip water breaks to finish sooner.'],
            'explanation' => 'Rescheduling strenuous activity helps players avoid the hottest part of the day.',
        ],
        [
            'title' => 'A long wait',
            'question' => 'Your ride is late on a hot afternoon. An open shaded waiting area is nearby. Where should you wait?',
            'choices' => ['Wait in the shade and sip water.', 'Stand in direct sun so the ride sees you.', 'Wait inside a parked car with the engine off.', 'Walk laps in the sun while you wait.'],
            'explanation' => 'Shade and access to water reduce your heat exposure while you wait.',
        ],
        [
            'title' => 'Packing for a hot day',
            'question' => 'You’ll be outdoors most of the morning. Which items help you prepare for heat and sun?',
            'choices' => ['Drinking water, a hat and light clothing.', 'A thick jacket, gloves and a scarf.', 'An extra bag but nothing to drink.', 'A dark coat and a small snack.'],
            'explanation' => 'Water, sun protection and light clothing help you stay cooler outdoors.',
        ],
    ],
    'rain' => [
        [
            'title' => 'Ready for the school run',
            'question' => 'The briefing shows a {rain}% chance of rain. You’re walking to school. What’s a sensible way to prepare?',
            'choices' => ['Bring rain protection, protect your books and check the route.', 'Leave rain protection because a chance of rain is uncertain.', 'Put your books in an open bag for easy access.', 'Leave later and hurry if the rain begins.'],
            'explanation' => 'A rain probability is not a guarantee. Preparing rain protection and checking the route helps you handle changing conditions.',
        ],
        [
            'title' => 'A wet shortcut',
            'question' => 'Heavy rain sends water across your shortcut. A dry route is open. Which way should you go?',
            'choices' => ['Use the dry route and avoid the flowing water.', 'Follow the shortcut if other people are crossing.', 'Cross quickly before the water gets higher.', 'Use a stick to judge whether the shortcut is safe.'],
            'explanation' => 'Avoid walking through flowing floodwater. Its depth and the condition of the road beneath it can be difficult to judge.',
        ],
        [
            'title' => 'Rain at the riverside',
            'question' => 'Heavy rain starts while you’re beside a river. There’s a safe indoor space away from the bank. What should you do?',
            'choices' => ['Move to the safe venue and monitor local updates.', 'Stay by the river until its level visibly rises.', 'Move closer to a bridge to watch the water.', 'Continue the activity because the rain may stop soon.'],
            'explanation' => 'Move away from a possible flood area before access becomes difficult. Follow local updates rather than waiting for visible danger.',
        ],
        [
            'title' => 'Thunder at the court',
            'question' => 'You hear thunder during an outdoor game. A sturdy building is nearby. What should your team do?',
            'choices' => ['Stop play and move inside.', 'Finish the game before leaving.', 'Shelter under a tall tree.', 'Wait beside the metal fence.'],
            'explanation' => 'Thunder signals lightning nearby. A substantial building provides safer shelter than a tree or an open court.',
        ],
        [
            'title' => 'A change of plans',
            'question' => 'An official heavy-rain advisory covers your planned outdoor event. You have an indoor backup. What should you do?',
            'choices' => ['Switch indoors and tell everyone.', 'Wait to share any changes until it rains.', 'Move to lower ground to avoid wind.', 'Use the outdoor plan because it looks clear now.'],
            'explanation' => 'An indoor backup and an early update give everyone time to act before heavy rain arrives.',
        ],
        [
            'title' => 'Rain through the windshield',
            'question' => 'Heavy rain makes it hard to see the road. You can safely reach a designated parking area. What’s the best move?',
            'choices' => ['Pull in and wait for better visibility.', 'Speed up to get through the rain.', 'Follow the next vehicle closely.', 'Stop in the middle of your lane.'],
            'explanation' => 'Waiting off the road in a safe parking area avoids driving with poor visibility.',
        ],
    ],
    'flood' => [
        [
            'title' => 'Time to leave',
            'question' => 'Your barangay tells you to evacuate. Your family is ready and the marked route is open. What should you do?',
            'choices' => ['Leave using the designated route and follow local instructions.', 'Check another forecast before deciding whether to leave.', 'Move belongings upstairs and wait for visible flooding.', 'Wait until nearby households begin leaving.'],
            'explanation' => 'Follow the evacuation instruction while the designated route remains accessible. Do not wait for floodwater to cut off access.',
        ],
        [
            'title' => 'The road ahead',
            'question' => 'Floodwater is moving across the road. Officials have marked a dry detour. What’s the safest move?',
            'choices' => ['Turn back and use the route identified by officials.', 'Drive slowly through the water with the windows open.', 'Follow a larger vehicle across the flooded road.', 'Wait at the water edge to estimate its depth.'],
            'explanation' => 'Do not attempt to cross moving floodwater. Use the safe route identified by local authorities.',
        ],
        [
            'title' => 'After the rain stops',
            'question' => 'The rain has stopped, but your barangay’s evacuation order is still in place. When can you go home?',
            'choices' => ['Wait for local authorities to say it is safe to return.', 'Return as soon as the clouds begin clearing.', 'Return when one neighbour says the house looks fine.', 'Go back briefly to check the house before any update.'],
            'explanation' => 'The end of rainfall does not mean the flood danger has ended. Wait for the local all-clear before returning.',
        ],
        [
            'title' => 'Stay on high ground',
            'question' => 'A stream rises and cuts off your path back. You’re safe on higher ground and have phone signal. What should you do?',
            'choices' => ['Stay on high ground and contact responders.', 'Wade across at the narrowest point.', 'Move down to the stream to watch it.', 'Try crossing where others already went.'],
            'explanation' => 'Stay clear of floodwater and tell responders where you are so they can advise you safely.',
        ],
        [
            'title' => 'The flood watch',
            'question' => 'There’s a flood watch for your barangay. Your house is dry and the roads are open. What can you prepare now?',
            'choices' => ['Pack essentials and check the evacuation route.', 'Wait for water before gathering supplies.', 'Plan to take a shortcut across the river.', 'Leave your phone uncharged until needed.'],
            'explanation' => 'Know your route and keep essentials ready while you can still prepare safely.',
        ],
        [
            'title' => 'The closed bridge',
            'question' => 'Officials closed a bridge after flooding. The water looks lower now, but the barrier is still up. What should you do?',
            'choices' => ['Follow the detour and leave the barrier alone.', 'Cross on foot because the water is lower.', 'Move the barrier to check the bridge.', 'Follow someone else around the barrier.'],
            'explanation' => 'A bridge can remain unsafe after water recedes. Use the designated route until officials reopen it.',
        ],
    ],
    'typhoon' => [
        [
            'title' => 'Before the storm',
            'question' => 'Officials in {place} say to prepare for a typhoon. There’s still time to get ready. What should you do first?',
            'choices' => ['Prepare essentials, check the family plan and follow official updates.', 'Wait for strong winds before packing essential items.', 'Buy food but leave the family meeting place undecided.', 'Rely on forwarded messages for the latest warning.'],
            'explanation' => 'Prepare before hazardous weather arrives. Use PAGASA bulletins and local instructions to guide your family plan.',
        ],
        [
            'title' => 'A quiet moment',
            'question' => 'Strong typhoon winds suddenly go quiet. No all-clear has been issued. What should you do?',
            'choices' => ['Remain in the safe shelter and wait for official instructions.', 'Go outdoors to inspect the roof while it is calm.', 'Start the journey home before the wind returns.', 'Open all windows because the storm has passed.'],
            'explanation' => 'A temporary lull can occur during a typhoon. Stay sheltered until authorities confirm that it is safe.',
        ],
        [
            'title' => 'Which update to trust?',
            'question' => 'A group chat says the typhoon warning has ended. The message has no source or timestamp. What should you check?',
            'choices' => ['Check the latest PAGASA bulletin and local government instructions.', 'Forward the message first so everyone can prepare.', 'Trust it if many people have already shared it.', 'Use the game weather briefing as the official all-clear.'],
            'explanation' => 'Check the source and time of a warning. Game forecasts do not replace official PAGASA or local government instructions.',
        ],
        [
            'title' => 'Loose things outside',
            'question' => 'A typhoon is forecast for tomorrow. Winds are still calm. Your yard has loose pots and chairs. What should you do?',
            'choices' => ['Bring loose items inside while it’s safe.', 'Wait for strong winds to see what moves.', 'Put the pots on a higher ledge.', 'Leave the chairs next to a glass door.'],
            'explanation' => 'Secure loose items while conditions are safe. Strong winds can turn them into hazards.',
        ],
        [
            'title' => 'A safer room',
            'question' => 'Strong winds hit while you’re sheltering at home. A sturdy interior room is available. Where should you go?',
            'choices' => ['Move to the interior room away from windows.', 'Stand by the window to watch the storm.', 'Wait outside under the porch roof.', 'Go to a glass door for a clearer view.'],
            'explanation' => 'Moving away from windows helps protect you from broken glass and windblown debris.',
        ],
        [
            'title' => 'Choosing a meeting place',
            'question' => 'Your household is making a typhoon plan. Local officials have identified an evacuation centre. What should the plan include?',
            'choices' => ['Agree on where to meet and how to contact each other.', 'Only decide what food to buy.', 'Choose a meeting place during the storm.', 'Assume everyone knows where to go.'],
            'explanation' => 'A meeting place and contact plan help family members reconnect if separated.',
        ],
    ],
];
