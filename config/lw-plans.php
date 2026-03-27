<?php

return [
    'free' => [ // only one plan, do not change this key
        'id' => 'free', // do not change this id
        'enabled' => true,
        'title' => 'Start',
        'trial_days' => 0, // Sin trial, ya es gratis
        'features' => [
            // Nuevos features de conversación/tokens
            'conversations_monthly' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'Conversations (any channel)',
                'limit' => 70,
            ],
            'tokens_monthly' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'AI Tokens (DeepSeek)',
                'limit' => 150000,
            ],
            'meta_messages_daily' => [
                'limit_duration' => 'daily',
                'limit_duration_title' => 'Per Day',
                'description' => 'Meta API Messages (WhatsApp/Instagram/Messenger)',
                'limit' => 200,
            ],
            // Features nuevos de capacidades
            'external_api_tools' => [
                'type' => 'switch',
                'description' => 'External API Tools (Function Calling)',
                'limit' => 0, // disabled
            ],
            'watermark' => [
                'type' => 'switch',
                'description' => 'Watermark on Messages',
                'limit' => 1, // enabled
            ],
            'chat_history' => [
                'type' => 'switch',
                'description' => 'Chat History / Context Memory',
                'limit' => 1,
            ],
            'human_handoff' => [
                'type' => 'switch',
                'description' => 'Human Handoff Capability',
                'limit' => 0,
            ],
            'ai_agents' => [
                'description' => 'AI Agents',
                'limit' => 1,
            ],
            'ai_agent_channels' => [
                'description' => 'AI Agent Channels (WhatsApp/Instagram/Messenger)',
                'limit' => 1,
            ],
            // Features existentes (ajustados)
            'contacts' => [
                'description' => 'Contacts',
                'limit' => 10,
            ],
            'campaigns' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'Campaigns',
                'limit' => 5,
            ],
            'bot_replies' => [
                'description' => 'Bot Replies',
                'limit' => 50,
            ],
            'bot_flows' => [
                'description' => 'Bot Flows',
                'limit' => 3,
            ],
            'contact_custom_fields' => [
                'description' => 'Contact Custom Fields',
                'limit' => 5,
            ],
            'system_users' => [
                'description' => 'Team Members/Agents',
                'limit' => 1,
            ],
            'ai_chat_bot' => [
                'type' => 'switch',
                'description' => 'AI Chat Bot',
                'limit' => 1,
            ],
            'api_access' => [
                'type' => 'switch',
                'description' => 'API and Webhook Access',
                'limit' => 0,
            ],
            'ai_simulator_credits' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'AI Simulator Tokens',
                'limit' => -1, // Unlimited for free plan
            ],
        ],
        'charges' => [
            'monthly' => [
                'charge' => 0,
                'title' => 'Monthly',
                'enabled' => true,
                'price_id' => '',
            ],
            'yearly' => [
                'charge' => 0,
                'title' => 'Yearly',
                'enabled' => true,
                'price_id' => '',
            ],
        ],
    ],
    'paid' => [ // do not change this key
        'plan_1' => [
            'id' => 'plan_1',
            'enabled' => true,
            'popular' => true, // plan recomendado
            'title' => 'Pro',
            'trial_days' => 30,
            'features' => [
                // Nuevos features de conversación/tokens
                'conversations_monthly' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'Conversations (any channel)',
                    'limit' => 800,
                ],
                'tokens_monthly' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'AI Tokens (DeepSeek)',
                    'limit' => 1500000,
                ],
                'meta_messages_daily' => [
                    'limit_duration' => 'daily',
                    'limit_duration_title' => 'Per Day',
                    'description' => 'Meta API Messages (WhatsApp/Instagram/Messenger)',
                    'limit' => 2000,
                ],
                // Features nuevos de capacidades
                'external_api_tools' => [
                    'type' => 'switch',
                    'description' => 'External API Tools (Function Calling)',
                    'limit' => 1, // enabled
                ],
                'watermark' => [
                    'type' => 'switch',
                    'description' => 'Watermark on Messages',
                    'limit' => 0, // disabled
                ],
                'chat_history' => [
                    'type' => 'switch',
                    'description' => 'Chat History / Context Memory',
                    'limit' => 1, // enabled
                ],
                'human_handoff' => [
                    'type' => 'switch',
                    'description' => 'Human Handoff Capability',
                    'limit' => 1, // enabled
                ],
                'ai_agents' => [
                    'description' => 'AI Agents',
                    'limit' => -1, // unlimited
                ],
                'ai_agent_channels' => [
                    'description' => 'AI Agent Channels (WhatsApp/Instagram/Messenger)',
                    'limit' => -1, // unlimited
                ],
                // Features existentes (ajustados)
                'contacts' => [
                    'description' => 'Contacts',
                    'limit' => 500,
                ],
                'campaigns' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'Campaigns',
                    'limit' => 50,
                ],
                'bot_replies' => [
                    'description' => 'Bot Replies',
                    'limit' => -1, // unlimited
                ],
                'bot_flows' => [
                    'description' => 'Bot Flows',
                    'limit' => 50,
                ],
                'contact_custom_fields' => [
                    'description' => 'Contact Custom Fields',
                    'limit' => 20,
                ],
                'system_users' => [
                'description' => 'Team Members/Agents',
                'limit' => 5,
            ],
            'ai_chat_bot' => [
                'type' => 'switch', // on or off
                'description' => 'AI Chat Bot',
                'limit' => 1, // 0 for none and 1 for enable
            ],
            'api_access' => [
                'type' => 'switch', // on or off
                'description' => 'API and Webhook Access',
                'limit' => 0,
            ],
            'ai_simulator_credits' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'AI Simulator Tokens',
                'limit' => 50000,
            ],
            ],
            'charges' => [
                'monthly' => [
                    'title' => 'monthly',
                    'enabled' => true,
                    'price_id' => '',
                    'charge' => 29,
                ],
                'yearly' => [
                    'title' => 'yearly',
                    'enabled' => true,
                    'price_id' => '',
                    'charge' => 290,
                ],
            ],
        ],
        'plan_2' => [
            'id' => 'plan_2',
            'enabled' => true,
            'popular' => false,
            'title' => 'Enterprise',
            'trial_days' => 30,
            'features' => [
                // Nuevos features de conversación/tokens
                'conversations_monthly' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'Conversations (any channel)',
                    'limit' => -1, // unlimited
                ],
                'tokens_monthly' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'AI Tokens (DeepSeek)',
                    'limit' => 5000000,
                ],
                'meta_messages_daily' => [
                    'limit_duration' => 'daily',
                    'limit_duration_title' => 'Per Day',
                    'description' => 'Meta API Messages (WhatsApp/Instagram/Messenger)',
                    'limit' => 10000,
                ],
                // Features nuevos de capacidades
                'external_api_tools' => [
                    'type' => 'switch',
                    'description' => 'External API Tools (Function Calling)',
                    'limit' => 1, // enabled
                ],
                'watermark' => [
                    'type' => 'switch',
                    'description' => 'Watermark on Messages',
                    'limit' => 0, // disabled
                ],
                'chat_history' => [
                    'type' => 'switch',
                    'description' => 'Chat History / Context Memory',
                    'limit' => 1, // enabled
                ],
                'human_handoff' => [
                    'type' => 'switch',
                    'description' => 'Human Handoff Capability',
                    'limit' => 1, // enabled
                ],
                'ai_agents' => [
                    'description' => 'AI Agents',
                    'limit' => -1, // unlimited
                ],
                'ai_agent_channels' => [
                    'description' => 'AI Agent Channels (WhatsApp/Instagram/Messenger)',
                    'limit' => -1, // unlimited
                ],
                'contacts' => [
                    'description' => 'Contacts',
                    'limit' => -1, // unlimited
                ],
                'campaigns' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'Campaigns',
                    'limit' => -1, // unlimited
                ],
                'bot_replies' => [
                    'description' => 'Bot Replies',
                    'limit' => -1, // unlimited
                ],
                'bot_flows' => [
                    'description' => 'Bot Flows',
                    'limit' => -1, // unlimited
                ],
                'contact_custom_fields' => [
                    'description' => 'Contact Custom Fields',
                    'limit' => -1, // unlimited
                ],
                'system_users' => [
                'description' => 'Team Members/Agents',
                'limit' => -1, // unlimited
            ],
            'ai_chat_bot' => [
                'type' => 'switch', // on or off
                'description' => 'AI Chat Bot',
                'limit' => 1, // 0 for none, 1 for enable
            ],
            'api_access' => [
                'type' => 'switch', // on or off
                'description' => 'API and Webhook Access',
                'limit' => 1, // 0 for none, 1 for enable
            ],
            'ai_simulator_credits' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'AI Simulator Tokens',
                'limit' => -1, // unlimited
            ],
            ],
            'charges' => [
                'monthly' => [
                    'title' => 'monthly',
                    'enabled' => true,
                    'price_id' => '',
                    'charge' => 99,
                ],
                'yearly' => [
                    'title' => 'yearly',
                    'enabled' => true,
                    'price_id' => '',
                    'charge' => 990,
                ],
            ],
        ],
        'plan_3' => [
            'id' => 'plan_3',
            'enabled' => false,
            'popular' => false, // set plan as popular
            'title' => 'Ultimate',
            'trial_days' => 0,
            'features' => [
                'contacts' => [
                    'description' => 'Contacts',
                    'limit' => -1, // 0 for none, -1 for unlimited
                ],
                'campaigns' => [
                    'limit_duration' => 'monthly',
                    'limit_duration_title' => 'Per Month',
                    'description' => 'Campaigns',
                    'limit' => -1, // 0 for none, -1 for unlimited
                ],
                'bot_replies' => [
                    'description' => 'Bot Replies',
                    'limit' => -1, // 0 for none, -1 for unlimited
                ],
                'bot_flows' => [
                    'description' => 'Bot Flows',
                    'limit' => -1, // 0 for none, -1 for unlimited
                ],
                'contact_custom_fields' => [
                    'description' => 'Contact Custom Fields',
                    'limit' => -1, // 0 for none, -1 for unlimited
                ],
                'system_users' => [
                    'description' => 'Team Members/Agents',
                    'limit' => -1, // 0 for none, -1 for unlimited
            ],
            'ai_chat_bot' => [
                'type' => 'switch', // on or off
                'description' => 'AI Chat Bot',
                'limit' => 1, // 0 for none, 1 for enable
            ],
            'api_access' => [
                'type' => 'switch', // on or off
                'description' => 'API and Webhook Access',
                'limit' => 1, // 0 for none, 1 for enable
            ],
            'ai_simulator_credits' => [
                'limit_duration' => 'monthly',
                'limit_duration_title' => 'Per Month',
                'description' => 'AI Simulator Tokens',
                'limit' => -1, // -1 = unlimited
            ],
            ],
            'charges' => [
                'monthly' => [
                    'title' => 'monthly',
                    'enabled' => false,
                    'price_id' => '',
                    'charge' => 30,
                ],
                'yearly' => [
                    'title' => 'yearly',
                    'enabled' => false,
                    'price_id' => '',
                    'charge' => 299,
                ],
            ],
        ],
    ],
];
